<?php
declare(strict_types=1);

namespace SocialFlow\Services;

use RuntimeException;
use SocialFlow\Database;
use SocialFlow\Support\Env;
use SocialFlow\Support\Security;

final class BufferService
{
    private static function graphql(string $token, string $query, array $variables = []): array
    {
        $result = ProviderHttp::json('https://api.buffer.com', 'POST', ['Authorization: Bearer ' . $token],
            ['query' => $query, 'variables' => (object) $variables])['data'];
        if (!empty($result['errors']) || !isset($result['data'])) {
            throw new RuntimeException('Buffer rejected the API request. Check your key, permissions, and Buffer account.');
        }
        return $result['data'];
    }

    public static function exchange(array $fields): array
    {
        $secret = Env::get('BUFFER_CLIENT_SECRET');
        $fields += ['client_id'=>Env::get('BUFFER_CLIENT_ID'), 'client_secret'=>$secret];
        $data = ProviderHttp::request('https://auth.buffer.com/token', 'POST', ['Content-Type: application/x-www-form-urlencoded'],
            http_build_query($fields), [$secret, $fields['code'] ?? null, $fields['code_verifier'] ?? null, $fields['refresh_token'] ?? null])['data'];
        if (empty($data['access_token'])) throw new RuntimeException('Buffer did not return an access token.');
        return $data;
    }

    public static function connect(int $uid, string $token, array $grant = []): int
    {
        if (!preg_match('/^[!-~]{12,1024}$/D', $token)) throw new RuntimeException('Enter a valid Buffer API key.');
        $result = self::graphql($token, '{ account { organizations { id name } } }');
        $groups = [];
        foreach ($result['account']['organizations'] ?? [] as $organization) {
            $channels = self::graphql($token, 'query ($id: OrganizationId!) {
                channels(input: {organizationId: $id}) { id name service isDisconnected isLocked isQueuePaused }
            }', ['id' => $organization['id']]);
            $accounts = [];
            foreach ($channels['channels'] ?? [] as $channel) {
                if ($channel['isDisconnected'] || $channel['isLocked'] || $channel['isQueuePaused'] || !in_array($channel['service'], ['facebook', 'instagram', 'linkedin'], true)) continue;
                $accounts[] = [$channel['service'], $channel['name'], $channel['id'], 'buffer', $token];
            }
            if ($accounts) $groups[] = [$organization, $accounts];
        }
        if (!$groups) throw new RuntimeException('Connect a Facebook, Instagram, or LinkedIn channel in Buffer first.');
        $count = 0;
        $refresh = Security::encrypt($grant['refresh_token'] ?? null);
        $expires = isset($grant['expires_in']) ? gmdate('Y-m-d\TH:i:s\Z', time() + (int) $grant['expires_in']) : null;
        foreach ($groups as [$organization, $accounts]) {
            OAuthService::saveConnection(Database::connect(), $uid, 'buffer', $organization['name'], $organization['id'], $token, $accounts, $expires, $refresh);
            $count += count($accounts);
        }
        return $count;
    }

    public static function token(int $connectionId, int $uid): string
    {
        $db = Database::connect();
        $select = $db->prepare("SELECT access_token,refresh_token,token_expires_at FROM social_connections
            WHERE id=? AND user_id=? AND platform='buffer' AND status='connected'");
        $select->execute([$connectionId,$uid]);
        $connection = $select->fetch();
        $token = self::validToken($connection);
        if ($token) return $token;

        $db->beginTransaction();
        try {
            PostSchedule::lockUser($db,$uid);
            $select->execute([$connectionId,$uid]);
            $connection = $select->fetch();
            $token = self::validToken($connection);
            if (!$token) {
                $refresh = Security::decrypt($connection['refresh_token'] ?? null);
                if (!$refresh) throw new RuntimeException('Reconnect Buffer in Social Accounts.');
                $data = self::exchange(['grant_type'=>'refresh_token','refresh_token'=>$refresh]);
                $expires = isset($data['expires_in']) ? gmdate('Y-m-d\TH:i:s\Z', time() + (int) $data['expires_in']) : null;
                // All organizations granted in the same consent flow share the rotating refresh token.
                $db->prepare("UPDATE social_connections SET access_token=?,refresh_token=?,token_expires_at=?
                    WHERE user_id=? AND platform='buffer' AND status='connected' AND refresh_token=?")
                    ->execute([Security::encrypt($data['access_token']), Security::encrypt($data['refresh_token'] ?? $refresh),
                        $expires,$uid,$connection['refresh_token']]);
                $token = $data['access_token'];
            }
            $db->commit();
            return $token;
        } catch (\Throwable $error) {
            $db->rollBack();
            throw $error;
        }
    }

    private static function validToken(array|false $connection): ?string
    {
        if (!$connection || ($connection['token_expires_at'] && strtotime($connection['token_expires_at']) <= time() + 60)) return null;
        return Security::decrypt($connection['access_token']);
    }

    public static function publish(string $token, string $organization, string $channel, string $text, ?string $file): array
    {
        $assets = [];
        if ($file) {
            $type = mime_content_type($file);
            $extension = match ($type) {
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/webp' => 'webp',
                default => throw new RuntimeException('Use a JPEG, PNG, or WebP image for Buffer.'),
            };
            $data = ProviderHttp::request('https://uploads.buffer.com/uploads', 'POST', [
                'Authorization: Bearer ' . $token, 'Tus-Resumable: 1.0.0',
                'Content-Type: application/offset+octet-stream', 'Upload-Length: ' . filesize($file),
                'Upload-Metadata: filename ' . base64_encode('post.' . $extension) . ',organizationId ' . base64_encode($organization),
            ], file_get_contents($file))['data'];
            if (empty($data['id']) || ($data['status'] ?? '') !== 'ready') throw new RuntimeException('Buffer could not prepare the image.');
            $assets[] = ['image' => ['id' => $data['id']]];
        }
        $result = self::graphql($token, 'mutation ($input: CreatePostInput!) {
            createPost(input: $input) {
                ... on PostActionSuccess { post { id status } }
                ... on MutationError { message }
            }
        }', ['input' => ['channelId' => $channel, 'text' => $text, 'assets' => $assets,
            'schedulingType' => 'automatic', 'mode' => 'shareNow', 'needsApproval' => false]]);
        if (empty($result['createPost']['post']['id'])) {
            throw new RuntimeException('Buffer declined the post. Check channel eligibility, posting limits, and content in Buffer.');
        }
        return $result['createPost']['post'];
    }

    public static function status(string $token, string $id): string
    {
        $data = self::graphql($token, 'query ($id: PostId!) { post(input: {id: $id}) { status } }', ['id' => $id]);
        return $data['post']['status'] ?? 'unknown';
    }
}
