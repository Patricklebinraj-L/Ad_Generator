<?php
declare(strict_types=1);

namespace SocialFlow\Services;

use PDO;
use RuntimeException;
use SocialFlow\Database;
use SocialFlow\Support\Env;
use SocialFlow\Support\Security;

final class OAuthService
{
    public static function graph(): string
    {
        return 'https://graph.facebook.com/' . Env::get('FACEBOOK_GRAPH_VERSION', 'v23.0');
    }

    public function begin(string $platform, int $userId): string
    {
        if (!in_array($platform, ['facebook', 'instagram', 'linkedin', 'buffer'], true)) {
            throw new RuntimeException('Choose a supported social platform.');
        }
        $linkedin = $platform === 'linkedin';
        $buffer = $platform === 'buffer';
        $prefix = $buffer ? 'BUFFER' : ($linkedin ? 'LINKEDIN' : 'FACEBOOK');
        $clientId = Env::get($prefix . ($linkedin || $buffer ? '_CLIENT_ID' : '_APP_ID'));
        $secret = Env::get($prefix . ($linkedin || $buffer ? '_CLIENT_SECRET' : '_APP_SECRET'));
        $uri = Env::get($prefix . '_REDIRECT_URI');
        if (!$clientId || !$secret || !$uri) throw new RuntimeException("$prefix OAuth credentials or callback URL are missing.");
        $host = parse_url($uri, PHP_URL_HOST);
        $port = parse_url($uri, PHP_URL_PORT);
        $authority = $host . ($port ? ':' . $port : '');
        $scheme = ($_SERVER['HTTPS'] ?? 'off') === 'off' ? 'http' : 'https';
        $appOrigin = parse_url(Env::get('APP_URL', ''));
        $callbackScheme = parse_url($uri, PHP_URL_SCHEME);
        $httpsProxy = ($appOrigin['scheme'] ?? '') === 'https' && ($appOrigin['host'] ?? '') === $host
            && ($appOrigin['port'] ?? null) === $port;
        if (strcasecmp($authority, $_SERVER['HTTP_HOST'] ?? '') !== 0 ||
            ($callbackScheme !== $scheme && !($callbackScheme === 'https' && $httpsProxy))) {
            throw new RuntimeException("Open SocialFlow on the same origin as the configured $prefix OAuth callback ($authority), then connect again.");
        }

        $state = bin2hex(random_bytes(24));
        $scope = match ($platform) {
            'facebook' => 'pages_show_list,pages_read_engagement,pages_manage_posts',
            'instagram' => 'pages_show_list,pages_read_engagement,instagram_basic,instagram_content_publish',
            'linkedin' => 'openid profile w_member_social',
            'buffer' => 'account:read posts:read posts:write assets:read assets:write offline_access',
        };
        $params = ['client_id' => $clientId, 'redirect_uri' => $uri, 'state' => $state, 'scope' => $scope, 'response_type' => 'code'];
        unset($_SESSION['buffer_pkce']);
        if ($buffer) {
            $verifier = rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');
            $_SESSION['buffer_pkce'] = $verifier;
            $params['code_challenge'] = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
            $params['code_challenge_method'] = 'S256';
            $params['prompt'] = 'consent';
        } elseif (!$linkedin) {
            $config = Env::get(strtoupper($platform) . '_LOGIN_CONFIG_ID');
            $params['auth_type'] = 'rerequest';
            if ($config) {
                $params['config_id'] = $config;
                unset($params['scope']);
            }
        }
        Database::connect()->prepare('INSERT INTO oauth_states(user_id,platform,state,redirect_uri) VALUES(?,?,?,?)')
            ->execute([$userId, $platform, $state, $uri]);
        $_SESSION['social_oauth_state'] = $state;
        $url = match ($platform) {
            'buffer' => 'https://auth.buffer.com/auth',
            'linkedin' => 'https://www.linkedin.com/oauth/v2/authorization',
            default => 'https://www.facebook.com/' . Env::get('FACEBOOK_GRAPH_VERSION', 'v23.0') . '/dialog/oauth',
        };
        return $url . '?' . http_build_query($params);
    }

    public function callback(string $provider, string $state, string $code, int $userId): string
    {
        if ($state === '' || !hash_equals($_SESSION['social_oauth_state'] ?? '', $state)) {
            throw new RuntimeException('Connection session expired. Start again from Social Accounts.');
        }
        unset($_SESSION['social_oauth_state']);
        $pdo = Database::connect();
        $query = $pdo->prepare('SELECT * FROM oauth_states WHERE state=? AND user_id=? AND created_at>=?');
        $query->execute([$state, $userId, gmdate('Y-m-d H:i:s', time() - 900)]);
        $session = $query->fetch();
        $platform = $session['platform'] ?? '';
        if (!$session || ($provider !== $platform && !($provider === 'facebook' && $platform === 'instagram'))) {
            throw new RuntimeException('Invalid or expired authorization. Start again from Social Accounts.');
        }
        $consume = $pdo->prepare('DELETE FROM oauth_states WHERE id=?');
        $consume->execute([$session['id']]);
        if (!$consume->rowCount()) throw new RuntimeException('This authorization was already used.');
        $verifier = $_SESSION['buffer_pkce'] ?? '';
        unset($_SESSION['buffer_pkce']);
        if ($code === '') throw new RuntimeException('Authorization was declined or cancelled. Try connecting again and grant publishing access.');
        if ($platform === 'buffer') {
            if (!$verifier) throw new RuntimeException('Buffer connection session expired. Start again from Social Accounts.');
            $token = BufferService::exchange(['grant_type'=>'authorization_code', 'code'=>$code,
                'redirect_uri'=>$session['redirect_uri'], 'code_verifier'=>$verifier]);
            $count = BufferService::connect($userId, $token['access_token'], $token);
            return "Buffer connected. $count publishing destination(s) available.";
        }

        $linkedin = $platform === 'linkedin';
        $client = Env::get($linkedin ? 'LINKEDIN_CLIENT_ID' : 'FACEBOOK_APP_ID');
        $secret = Env::get($linkedin ? 'LINKEDIN_CLIENT_SECRET' : 'FACEBOOK_APP_SECRET');
        $params = ['client_id' => $client, 'client_secret' => $secret, 'redirect_uri' => $session['redirect_uri'], 'code' => $code];
        if ($linkedin) {
            $params['grant_type'] = 'authorization_code';
            $data = ProviderHttp::request('https://www.linkedin.com/oauth/v2/accessToken', 'POST',
                ['Content-Type: application/x-www-form-urlencoded'], http_build_query($params), [$secret, $code])['data'];
        } else {
            $data = ProviderHttp::request(self::graph() . '/oauth/access_token?' . http_build_query($params), secrets: [$secret, $code])['data'];
            if (!empty($data['access_token'])) {
                $shortToken = $data['access_token'];
                $data = ProviderHttp::request(self::graph() . '/oauth/access_token?' . http_build_query([
                    'grant_type' => 'fb_exchange_token', 'client_id' => $client,
                    'client_secret' => $secret, 'fb_exchange_token' => $shortToken,
                ]), secrets: [$secret, $shortToken])['data'];
            }
        }
        $token = $data['access_token'] ?? '';
        if (!$token) throw new RuntimeException('The provider did not return an access token.');
        $expires = isset($data['expires_in']) ? gmdate('Y-m-d\TH:i:s\Z', time() + (int) $data['expires_in']) : null;
        $headers = ['Authorization: Bearer ' . $token];
        if ($linkedin) {
            $profile = ProviderHttp::request('https://api.linkedin.com/v2/userinfo', headers: $headers)['data'];
            if (empty($profile['sub'])) throw new RuntimeException('LinkedIn did not return a member profile. Enable Sign In with LinkedIn using OpenID Connect.');
            if (isset($data['scope']) && !preg_match('/\bw_member_social\b/', $data['scope'])) {
                throw new RuntimeException('LinkedIn publishing permission is missing. Enable Share on LinkedIn and reconnect.');
            }
            $accounts = [[$platform, $profile['name'] ?? 'LinkedIn Member', $profile['sub'], 'profile', $token]];
        } else {
            $accounts = $this->metaAccounts($platform, $headers);
            if (!$accounts) {
                throw new RuntimeException($platform === 'facebook'
                    ? 'No publishable Facebook Pages found. Grant page access and use an account with permission to create content.'
                    : 'No eligible Instagram account found. Link a Business or Creator account to a Facebook Page you manage and grant Instagram publishing access.');
            }
            $profile = ProviderHttp::request(self::graph() . '/me?fields=id,name', headers: $headers)['data'];
            if (empty($profile['id'])) throw new RuntimeException('Meta did not return the authorizing account.');
        }
        self::saveConnection($pdo, $userId, $platform, $profile['name'] ?? $accounts[0][1],
            $linkedin ? $profile['sub'] : $profile['id'], $token, $accounts, $linkedin ? $expires : null);
        return ucfirst($platform) . ' connected. ' . count($accounts) . ' publishing destination(s) available.';
    }

    private function metaAccounts(string $platform, array $headers): array
    {
        $permissionData = ProviderHttp::request(self::graph() . '/me/permissions', headers: $headers)['data']['data'] ?? [];
        $granted = array_column(array_filter($permissionData, fn($item) => $item['status'] === 'granted'), 'permission');
        $required = $platform === 'facebook' ? ['pages_show_list', 'pages_read_engagement', 'pages_manage_posts']
            : ['pages_show_list', 'pages_read_engagement', 'instagram_basic', 'instagram_content_publish'];
        $missing = array_diff($required, $granted);
        if ($missing) throw new RuntimeException('Grant these Meta permissions and reconnect: ' . implode(', ', $missing));

        $accounts = [];
        $cursor = null;
        $fields = 'id,name,access_token,tasks' . ($platform === 'instagram' ? ',instagram_business_account{id,username}' : '');
        do {
            $query = http_build_query(array_filter(['fields' => $fields, 'limit' => 100, 'after' => $cursor]));
            $result = ProviderHttp::request(self::graph() . '/me/accounts?' . $query, headers: $headers)['data'];
            foreach ($result['data'] ?? [] as $page) {
                if (empty($page['access_token']) || !array_intersect($page['tasks'] ?? [], ['CREATE_CONTENT', 'MANAGE', 'PROFILE_PLUS_CREATE_CONTENT', 'PROFILE_PLUS_MANAGE'])) continue;
                if ($platform === 'facebook') {
                    $accounts[] = [$platform, $page['name'], $page['id'], 'page', $page['access_token']];
                } elseif (!empty($page['instagram_business_account']['id'])) {
                    $ig = $page['instagram_business_account'];
                    $accounts[] = [$platform, $ig['username'] ?? $page['name'], $ig['id'], 'professional', $page['access_token']];
                }
            }
            $cursor = !empty($result['paging']['next']) ? ($result['paging']['cursors']['after'] ?? null) : null;
        } while ($cursor);
        return $accounts;
    }

    public static function saveConnection(PDO $pdo, int $uid, string $provider, string $name, string $identity, string $token, array $accounts, ?string $expires = null, ?string $encryptedRefresh = null): void
    {
        $pdo->beginTransaction();
        try {
            $pdo->prepare('UPDATE users SET id=id WHERE id=?')->execute([$uid]);
            $find = $pdo->prepare('SELECT id FROM social_connections WHERE user_id=? AND platform=? AND external_id=? ORDER BY id DESC LIMIT 1');
            $find->execute([$uid, $provider, $identity]);
            $connection = $find->fetchColumn();
            if (!$connection) {
                $pdo->prepare('INSERT INTO social_connections(user_id,platform,external_id) VALUES(?,?,?)')->execute([$uid, $provider, $identity]);
                $connection = $pdo->lastInsertId();
            }
            $pdo->prepare("UPDATE social_connections SET access_token=?,refresh_token=?,token_expires_at=?,connected_name=?,status='connected' WHERE id=?")
                ->execute([Security::encrypt($token), $encryptedRefresh, $expires, $name, $connection]);
            $pdo->prepare("UPDATE social_accounts SET status='disconnected',encrypted_access_token=NULL WHERE connection_id=?")->execute([$connection]);
            foreach ($accounts as [$platform, $label, $external, $type, $accountToken]) {
                $find = $pdo->prepare('SELECT id FROM social_accounts WHERE user_id=? AND platform=? AND external_account_id=? AND account_type=? ORDER BY id DESC LIMIT 1');
                $find->execute([$uid, $platform, $external, $type]);
                $account = $find->fetchColumn();
                if (!$account) {
                    $pdo->prepare('INSERT INTO social_accounts(connection_id,user_id,platform,external_account_id,account_type) VALUES(?,?,?,?,?)')
                        ->execute([$connection, $uid, $platform, $external, $type]);
                    $account = $pdo->lastInsertId();
                }
                $pdo->prepare("UPDATE social_accounts SET connection_id=?,account_name=?,encrypted_access_token=?,status='connected' WHERE id=?")
                    ->execute([$connection, $label, Security::encrypt($accountToken), $account]);
            }
            $pdo->prepare("UPDATE social_connections SET status='disconnected',access_token=NULL,refresh_token=NULL
                WHERE user_id=? AND status='connected' AND id NOT IN
                (SELECT connection_id FROM social_accounts WHERE user_id=? AND status='connected')")
                ->execute([$uid, $uid]);
            $pdo->commit();
        } catch (\Throwable $error) {
            $pdo->rollBack();
            throw $error;
        }
    }
}
