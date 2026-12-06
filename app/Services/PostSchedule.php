<?php
declare(strict_types=1);

namespace SocialFlow\Services;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use PDO;

final class PostSchedule
{
    public static function utc(mixed $value, bool $future = true): string
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}(?:\.\d{3})?Z$/D', $value)) {
            throw new InvalidArgumentException('Choose a valid publishing date and time.');
        }
        $value = substr($value, 0, 19) . 'Z';
        $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i:s\Z', $value, new DateTimeZone('UTC'));
        if (!$date || $date->format('Y-m-d\TH:i:s\Z') !== $value || ($future && $date->getTimestamp() <= time())) {
            throw new InvalidArgumentException('Choose a publishing date and time in the future.');
        }
        return $value;
    }

    public static function destinations(PDO $db, int $uid, int $id): array
    {
        $query = $db->prepare('SELECT pd.*, sa.account_name, sa.account_type, sa.status AS account_status
            FROM post_destinations pd LEFT JOIN social_accounts sa ON sa.id=pd.account_id AND sa.user_id=pd.user_id
            WHERE pd.post_id=? AND pd.user_id=? ORDER BY pd.id');
        $query->execute([$id, $uid]);
        return $query->fetchAll();
    }

    public static function save(PDO $db, int $uid, ?int $id, array $input): int
    {
        $db->beginTransaction();
        try {
            self::lockUser($db, $uid);
            $post = $id ? self::editablePost($db, $uid, $id) : [];
            $status = $input['status'] ?? $post['status'] ?? 'draft';
            $recurrence = null;
            if ($id) {
                $existing = $db->prepare("SELECT * FROM content_schedules WHERE post_id=? AND user_id=? AND status IN ('active','paused') ORDER BY id DESC LIMIT 1");
                $existing->execute([$id,$uid]);
                $recurrence = $existing->fetch() ?: null;
            }
            $frequency = array_key_exists('frequency', $input) ? $input['frequency'] : ($recurrence['frequency'] ?? null);
            if ($frequency === 'once') $frequency = null;
            if (!in_array($status, ['draft', 'scheduled'], true) || ($frequency && !in_array($frequency, ['daily', 'weekly', 'monthly', 'custom_days'], true))) {
                throw new InvalidArgumentException('Choose a valid publishing mode.');
            }
            $content = trim((string) ($input['content'] ?? $post['content'] ?? ''));
            if ($content === '') throw new InvalidArgumentException('Write a caption before saving.');
            $timezone = $input['timezone'] ?? $post['timezone'] ?? 'UTC';
            if (!in_array($timezone, timezone_identifiers_list(DateTimeZone::ALL_WITH_BC), true)) {
                throw new InvalidArgumentException('Choose a valid timezone.');
            }
            $date = $status === 'scheduled' ? self::utc($input['scheduled_at'] ?? $recurrence['next_run_at'] ?? $post['scheduled_at'] ?? null) : null;
            $path = array_key_exists('image_path', $input) ? $input['image_path'] : ($post['image_path'] ?? null);
            $previous = $id ? self::destinations($db, $uid, $id) : [];
            $requested = $input['destinations'] ?? array_column($previous, 'account_id');
            if (!is_array($requested)) throw new InvalidArgumentException('Choose valid publishing destinations.');
            $ids = array_unique(array_map('intval', $requested));
            $accounts = [];
            $accountQuery = $db->prepare("SELECT sa.id,sa.platform,sa.account_type,sc.token_expires_at FROM social_accounts sa
                JOIN social_connections sc ON sc.id=sa.connection_id AND sc.user_id=sa.user_id
                WHERE sa.id=? AND sa.user_id=? AND sa.status='connected' AND sc.status='connected' AND sa.encrypted_access_token IS NOT NULL");
            foreach ($ids as $accountId) {
                $accountQuery->execute([$accountId, $uid]);
                $account = $accountQuery->fetch();
                if (!$account || ($account['account_type'] === 'profile' && $account['token_expires_at'] && strtotime($account['token_expires_at']) <= time())) {
                    throw new InvalidArgumentException('A selected destination is unavailable. Reconnect it or choose a different account.');
                }
                $accounts[] = $account;
            }
            if ($status === 'scheduled') {
                if (!$accounts) throw new InvalidArgumentException('Choose at least one connected publishing destination.');
                try {
                    $file = SocialPublisher::imageFile($path);
                    foreach ($accounts as $account) {
                        if ($account['platform'] !== 'instagram') continue;
                        if (!$file) throw new InvalidArgumentException('Instagram requires an image.');
                        if ($account['account_type'] !== 'buffer') {
                            SocialPublisher::instagramBase();
                            SocialPublisher::validateInstagramImage($file);
                        }
                    }
                } catch (\RuntimeException $error) {
                    throw new InvalidArgumentException($error->getMessage());
                }
            }
            $fields = [
                'title' => $input['title'] ?? $post['title'] ?? null,
                'topic' => $input['topic'] ?? $post['topic'] ?? null,
                'content' => $content,
                'hashtags' => isset($input['hashtags']) ? json_encode(array_values(array_filter((array) $input['hashtags'], 'is_string'))) : ($post['hashtags'] ?? '[]'),
                'cta' => $input['cta'] ?? $post['cta'] ?? null,
                'image_path' => $path,
                'image_prompt' => $input['image_prompt'] ?? $post['image_prompt'] ?? null,
                'ai_provider' => $input['provider'] ?? $post['ai_provider'] ?? null,
                'ai_model' => $input['model'] ?? $post['ai_model'] ?? null,
                'status' => $status,
                'scheduled_at' => $date,
                'timezone' => $timezone,
                'campaign' => $input['campaign'] ?? $post['campaign'] ?? null,
                'objective' => $input['objective'] ?? $post['objective'] ?? null,
                'tone' => $input['tone'] ?? $post['tone'] ?? null,
            ];
            $names = array_keys($fields);
            if ($id) {
                $set = implode('=?,', $names) . '=?';
                $db->prepare("UPDATE posts SET $set WHERE id=? AND user_id=?")->execute([...array_values($fields), $id, $uid]);
                $db->prepare('DELETE FROM post_destinations WHERE post_id=? AND user_id=?')->execute([$id, $uid]);
                self::cancelPending($db, $uid, $id);
            } else {
                $columns = implode(',', $names);
                $values = implode(',', array_fill(0, count($names), '?'));
                $db->prepare("INSERT INTO posts(user_id,$columns) VALUES(?,$values)")->execute([$uid, ...array_values($fields)]);
                $id = (int) $db->lastInsertId();
            }
            $insert = $db->prepare("INSERT INTO post_destinations(post_id,user_id,account_id,platform,status) VALUES(?,?,?,?,'pending')");
            foreach ($accounts as $account) $insert->execute([$id, $uid, $account['id'], $account['platform']]);
            if ($status === 'scheduled' && $frequency) {
                $endTime = $input['end_at'] ?? $recurrence['end_at'] ?? null;
                $end = $endTime ? self::utc($endTime, false) : null;
                $anchor = $date;
                if (!empty($recurrence['next_run_at']) && $recurrence['frequency'] === $frequency && $recurrence['timezone'] === $timezone
                    && self::utc($recurrence['next_run_at'], false) === $date) {
                    $anchor = $recurrence['start_at'];
                }
                if ($end && $end < $date) throw new InvalidArgumentException('The schedule end must follow its start.');
                $weekdays = array_values(array_intersect([1,2,3,4,5,6,7], array_map('intval', (array) ($input['weekdays'] ?? json_decode($recurrence['weekdays'] ?? '[]', true)))));
                if ($frequency === 'custom_days' && !$weekdays) throw new InvalidArgumentException('Choose at least one weekday.');
                $db->prepare("INSERT INTO content_schedules(user_id,post_id,name,frequency,timezone,start_at,next_run_at,end_at,weekdays,interval_value,status)
                    VALUES(?,?,?,?,?,?,?,?,?,?,?)")
                    ->execute([$uid, $id, mb_substr($input['name'] ?? ($fields['title'] ?: 'Recurring post'), 0, 190),
                        $frequency, $timezone, $anchor, $date, $end, json_encode($weekdays),
                        min(365, max(1, (int) ($input['interval'] ?? $recurrence['interval_value'] ?? 1))),
                        ($input['paused'] ?? (($recurrence['status'] ?? '') === 'paused')) ? 'paused' : 'active']);
            } elseif ($status === 'scheduled') {
                $db->prepare("INSERT INTO publishing_jobs(user_id,post_id,status,run_at) VALUES(?,?,'pending',?)")->execute([$uid, $id, $date]);
            }
            $db->commit();
            return $id;
        } catch (\Throwable $error) {
            $db->rollBack();
            throw $error;
        }
    }

    public static function lockUser(PDO $db, int $uid): void
    {
        $db->prepare('UPDATE users SET id=id WHERE id=?')->execute([$uid]);
    }

    public static function editablePost(PDO $db, int $uid, int $id): array
    {
        $query = $db->prepare('SELECT * FROM posts WHERE id=? AND user_id=?');
        $query->execute([$id, $uid]);
        $post = $query->fetch();
        if (!$post) throw new InvalidArgumentException('Post not found.');
        $query = $db->prepare("SELECT id FROM publishing_jobs WHERE post_id=? AND user_id=?
            AND (status='processing' OR (status='pending' AND locked_at IS NOT NULL))");
        $query->execute([$id, $uid]);
        if ($query->fetch()) throw new InvalidArgumentException('Publishing is in progress. Wait for the result before making changes.');
        return $post;
    }

    public static function cancelPending(PDO $db, int $uid, int $id): void
    {
        $query = $db->prepare("SELECT id FROM content_schedules WHERE post_id=? AND user_id=?");
        $query->execute([$id, $uid]);
        $cancel = $db->prepare("UPDATE schedule_occurrences SET status='cancelled' WHERE schedule_id=? AND status='queued'");
        foreach ($query->fetchAll(PDO::FETCH_COLUMN) as $schedule) $cancel->execute([$schedule]);
        $db->prepare("UPDATE content_schedules SET status='cancelled', next_run_at=NULL WHERE post_id=? AND user_id=? AND status IN ('active','paused')")
            ->execute([$id, $uid]);
        $db->prepare("DELETE FROM publishing_jobs WHERE post_id=? AND user_id=? AND status='pending'")->execute([$id, $uid]);
    }
}
