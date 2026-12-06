<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require_once dirname(__DIR__) . '/app/bootstrap.php';

use SocialFlow\Database;
use SocialFlow\Services\BufferService;
use SocialFlow\Services\PostSchedule;
use SocialFlow\Services\SocialPublisher;
use SocialFlow\Support\Security;

$db = Database::connect();
$mode = $argv[1] ?? 'run';
if ($mode === 'loop') {
    while (true) {
        $started = time();
        dispatchSchedules($db);
        publishPosts($db);
        sleep(max(1, 60 - (time() - $started)));
    }
}
if (in_array($mode, ['run', 'dispatch'], true)) dispatchSchedules($db);
if (in_array($mode, ['run', 'publish'], true)) publishPosts($db);
if ($mode === 'cleanup') {
    $db->prepare('DELETE FROM oauth_states WHERE created_at < ?')->execute([gmdate('Y-m-d H:i:s', time() - 1800)]);
    $db->prepare('DELETE FROM job_logs WHERE created_at < ?')->execute([gmdate('Y-m-d H:i:s', time() - 2592000)]);
} elseif ($mode === 'generate') {
    echo "AI generation is handled by the composer.\n";
} elseif (!in_array($mode, ['run', 'dispatch', 'publish'], true)) {
    fwrite(STDERR, "Usage: php worker.php run|loop|dispatch|publish|generate|cleanup\n");
    exit(2);
}

function utc(int $offset = 0): string
{
    return gmdate('Y-m-d\TH:i:s\Z', time() + $offset);
}

function dispatchSchedules(PDO $db): void
{
    $query = $db->prepare("SELECT id,user_id FROM content_schedules WHERE status='active' AND next_run_at<=? ORDER BY next_run_at LIMIT 30");
    $query->execute([utc()]);
    $count = 0;
    foreach ($query->fetchAll() as $candidate) {
        $db->beginTransaction();
        try {
            PostSchedule::lockUser($db, (int) $candidate['user_id']);
            $read = $db->prepare("SELECT cs.* FROM content_schedules cs JOIN posts p ON p.id=cs.post_id AND p.user_id=cs.user_id
                WHERE cs.id=? AND cs.status='active' AND cs.next_run_at<=?
                AND NOT EXISTS (SELECT 1 FROM publishing_jobs pj WHERE pj.post_id=cs.post_id AND pj.status IN ('pending','processing'))");
            $read->execute([$candidate['id'], utc()]);
            $schedule = $read->fetch();
            if (!$schedule) {
                $db->commit();
                continue;
            }
            $db->prepare("INSERT INTO schedule_occurrences(schedule_id,post_id,occurrence_at,status) VALUES(?,?,?,'queued')")
                ->execute([$schedule['id'], $schedule['post_id'], $schedule['next_run_at']]);
            $payload = json_encode(['occurrence_id' => (int) $db->lastInsertId()]);
            $db->prepare("INSERT INTO publishing_jobs(user_id,post_id,payload,status,run_at) VALUES(?,?,?,'pending',?)")
                ->execute([$schedule['user_id'], $schedule['post_id'], $payload, $schedule['next_run_at']]);

            // After downtime, publish the oldest due occurrence once and skip missed repeats.
            $next = nextOccurrence($schedule);
            while ($next && $next <= utc()) {
                $schedule['next_run_at'] = $next;
                $next = nextOccurrence($schedule);
            }
            $db->prepare('UPDATE content_schedules SET status=?,next_run_at=? WHERE id=?')
                ->execute([$next ? 'active' : 'completed', $next, $schedule['id']]);
            $db->commit();
            ++$count;
        } catch (Throwable $error) {
            $db->rollBack();
            Security::log("Schedule {$candidate['id']}: " . $error->getMessage());
        }
    }
    echo "Dispatched $count occurrence(s).\n";
}

function publishPosts(PDO $db): void
{
    $query = $db->prepare("SELECT * FROM publishing_jobs WHERE (status='pending' AND run_at<=?)
        OR (status='processing' AND locked_at<?) ORDER BY run_at LIMIT 50");
    $query->execute([utc(), utc(-1800)]);
    $count = 0;
    foreach ($query->fetchAll() as $candidate) {
        try {
            $job = claimJob($db, $candidate);
            if (!$job) continue;
            deliverJob($db, $job);
            ++$count;
        } catch (Throwable $error) {
            if ($db->inTransaction()) $db->rollBack();
            Security::log("Publishing job {$candidate['id']}: " . $error->getMessage());
        }
    }
    echo "Processed $count publishing job(s).\n";
}

function claimJob(PDO $db, array $candidate): ?array
{
    $db->beginTransaction();
    PostSchedule::lockUser($db, (int) $candidate['user_id']);
    $read = $db->prepare('SELECT * FROM publishing_jobs WHERE id=?');
    $read->execute([$candidate['id']]);
    $job = $read->fetch();
    $stale = $job && $job['status'] === 'processing' && $job['locked_at'] < utc(-1800);
    if (!$job || (!$stale && ($job['status'] !== 'pending' || $job['run_at'] > utc()))) {
        $db->commit();
        return null;
    }
    $busy = $db->prepare("SELECT id FROM publishing_jobs WHERE post_id=? AND id<>?
        AND (status='processing' OR (status='pending' AND locked_at IS NOT NULL))");
    $busy->execute([$job['post_id'], $job['id']]);
    if (!$stale && $busy->fetch()) {
        $db->commit();
        return null;
    }

    $payload = json_decode($job['payload'] ?? '', true) ?: [];
    if (!empty($payload['occurrence_id']) && !$job['locked_at']) {
        $read = $db->prepare('SELECT cs.status FROM schedule_occurrences so JOIN content_schedules cs ON cs.id=so.schedule_id WHERE so.id=? AND cs.user_id=?');
        $read->execute([$payload['occurrence_id'], $job['user_id']]);
        $status = $read->fetchColumn();
        if ($status === 'paused') {
            $db->prepare('UPDATE publishing_jobs SET run_at=? WHERE id=?')->execute([utc(60), $job['id']]);
            $db->commit();
            return null;
        }
        if (!$status || $status === 'cancelled') {
            $db->prepare("UPDATE publishing_jobs SET status='cancelled' WHERE id=?")->execute([$job['id']]);
            $db->commit();
            return null;
        }
    }
    $db->prepare("UPDATE publishing_jobs SET status='processing',locked_at=? WHERE id=?")->execute([utc(), $job['id']]);
    $db->commit();
    $job['stale'] = $stale;
    return $job;
}

function deliverJob(PDO $db, array $job): void
{
    $payload = json_decode($job['payload'] ?? '', true) ?: [];
    $results = $payload['results'] ?? [];
    $read = $db->prepare('SELECT * FROM posts WHERE id=? AND user_id=?');
    $read->execute([$job['post_id'], $job['user_id']]);
    $post = $read->fetch();
    $read = $db->prepare('SELECT pd.*,sa.connection_id,sa.external_account_id,sa.account_type,sa.encrypted_access_token,
        sa.status AS account_status,sc.status AS connection_status,sc.token_expires_at,sc.external_id AS connection_external_id
        FROM post_destinations pd LEFT JOIN social_accounts sa ON sa.id=pd.account_id AND sa.user_id=pd.user_id AND sa.platform=pd.platform
        LEFT JOIN social_connections sc ON sc.id=sa.connection_id AND sc.user_id=sa.user_id WHERE pd.post_id=? AND pd.user_id=?');
    $read->execute([$job['post_id'], $job['user_id']]);
    $destinations = $read->fetchAll();
    $success = $failed = $waiting = 0;
    $write = $db->prepare('UPDATE post_destinations SET status=?,external_post_id=?,error_message=? WHERE id=?');
    $heartbeat = $db->prepare('UPDATE publishing_jobs SET payload=?,locked_at=? WHERE id=?');
    foreach ($post ? $destinations : [] as $destination) {
        $id = $destination['id'];
        $result = $results[$id] ?? null;
        if (!$result && $job['stale']) {
            $result = ['status'=>'failed', 'error'=>'Publishing was interrupted. Check the social account before rescheduling.'];
        }
        if (!$result) {
            try {
                $remote = SocialPublisher::publish($post, $destination);
                $result = ['id'=>$remote['id'], 'status'=>'submitted', 'submitted_at'=>time()];
                applyRemoteStatus($result, $remote['status']);
            } catch (Throwable $error) {
                $result = ['status'=>'failed', 'error'=>$error->getMessage()];
            }
        } elseif ($result['status'] === 'submitted') {
            try {
                $remoteStatus = BufferService::status(SocialPublisher::token($destination), $result['id']);
                applyRemoteStatus($result, $remoteStatus);
            } catch (Throwable $error) {
                $result['error'] = $error->getMessage();
            }
            if ($result['status'] === 'submitted' && time() - $result['submitted_at'] > 1800) {
                $result['status'] = 'failed';
                $result['error'] = 'Buffer delivery could not be confirmed. Check the post in Buffer before rescheduling.';
            }
        }
        $results[$id] = $result;
        $payload['results'] = $results;
        $heartbeat->execute([json_encode($payload, JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR), utc(), $job['id']]);
        $write->execute([$result['status'], $result['id'] ?? null, $result['error'] ?? null, $id]);
        if ($result['status'] === 'published') ++$success;
        elseif ($result['status'] === 'submitted') ++$waiting;
        else ++$failed;
    }
    if ($waiting) {
        $db->prepare("UPDATE publishing_jobs SET status='pending',run_at=? WHERE id=?")->execute([utc(60), $job['id']]);
        return;
    }
    $status = $failed && $success ? 'partial' : ($success ? 'published' : 'failed');
    $message = $destinations && $post ? "Published to $success destination(s). Failed on $failed destination(s)."
        : 'The post or its publishing destinations could not be found.';
    $db->beginTransaction();
    PostSchedule::lockUser($db, (int) $job['user_id']);
    if (!empty($payload['occurrence_id'])) {
        $db->prepare('UPDATE schedule_occurrences SET status=? WHERE id=?')->execute([$status, $payload['occurrence_id']]);
    }
    $read = $db->prepare("SELECT next_run_at FROM content_schedules WHERE post_id=? AND user_id=? AND status IN ('active','paused') ORDER BY id DESC LIMIT 1");
    $read->execute([$job['post_id'],$job['user_id']]);
    $next = $read->fetchColumn();
    $db->prepare('UPDATE posts SET status=?,scheduled_at=COALESCE(?,scheduled_at) WHERE id=? AND user_id=?')
        ->execute([$next ? 'scheduled' : $status, $next ?: null, $job['post_id'],$job['user_id']]);
    $db->prepare('UPDATE publishing_jobs SET status=?,attempts=attempts+1,locked_at=NULL,last_error=? WHERE id=?')
        ->execute([$status === 'published' ? 'completed' : $status, $status === 'published' ? null : $message, $job['id']]);
    $db->prepare('INSERT INTO notifications(user_id,title,message,type) VALUES(?,?,?,?)')->execute([
        $job['user_id'], match ($status) {'published'=>'Post published', 'partial'=>'Post partially published', default=>'Publishing failed'},
        $message, $status === 'published' ? 'success' : 'warning',
    ]);
    $db->commit();
}

function applyRemoteStatus(array &$result, string $status): void
{
    if ($status === 'sent') {
        $result['status'] = 'published';
        unset($result['error']);
    } elseif (in_array($status, ['error', 'needs_approval', 'draft'], true)) {
        $result['status'] = 'failed';
        $result['error'] = 'Buffer did not publish automatically. Check the post and channel in Buffer.';
    }
}

function nextOccurrence(array $schedule): ?string
{
    $timezone = new DateTimeZone($schedule['timezone'] ?: 'UTC');
    $current = (new DateTimeImmutable($schedule['next_run_at']))->setTimezone($timezone);
    $anchor = (new DateTimeImmutable($schedule['start_at']))->setTimezone($timezone);
    $interval = max(1, (int) $schedule['interval_value']);
    $next = match ($schedule['frequency']) {
        'daily' => $current->modify("+$interval day"),
        'weekly' => $current->modify("+$interval week"),
        'monthly' => $current->modify('first day of this month')->modify("+$interval month"),
        'custom_days' => $current->modify('+1 day'),
        default => null,
    };
    if (!$next) return null;
    if ($schedule['frequency'] === 'monthly') {
        $next = $next->setDate((int) $next->format('Y'), (int) $next->format('m'), min((int) $anchor->format('j'), (int) $next->format('t')));
    }
    if ($schedule['frequency'] === 'custom_days') {
        $weekdays = array_map('intval', json_decode($schedule['weekdays'] ?? '', true) ?: []);
        if (!$weekdays) return null;
        while (!in_array((int) $next->format('N'), $weekdays, true)) $next = $next->modify('+1 day');
    }
    $next = $next->setTime((int) $anchor->format('H'), (int) $anchor->format('i'), (int) $anchor->format('s'));
    $next = $next->setTimezone(new DateTimeZone('UTC'))->format('Y-m-d\TH:i:s\Z');
    if (!empty($schedule['end_at']) && $next > $schedule['end_at']) return null;
    return $next;
}
