<?php
declare(strict_types=1);

namespace SocialFlow\Services;

use RuntimeException;
use SocialFlow\Support\Env;
use SocialFlow\Support\Security;

final class SocialPublisher
{
    public static function imageFile(?string $path): ?string
    {
        if (!$path) return null;
        if (!preg_match('~^storage/generated-images/[a-zA-Z0-9._-]+\.(png|jpe?g|webp)$~iD', $path)) {
            throw new RuntimeException('Choose a supported image from the composer.');
        }
        $full = dirname(__DIR__, 2) . '/' . $path;
        if (!is_file($full)) throw new RuntimeException('The selected image is missing. Attach it again.');
        return $full;
    }

    public static function validateInstagramImage(string $file): void
    {
        $image = getimagesize($file);
        if (!$image || !in_array($image['mime'], ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw new RuntimeException('Choose a JPEG, PNG, or WebP image for Instagram.');
        }
        $ratio = $image[0] / $image[1];
        if ($ratio < 0.5625 || $ratio > 1.91) throw new RuntimeException('Use an Instagram image with an aspect ratio between 9:16 and 1.91:1.');
        if ($image['mime'] === 'image/jpeg' && filesize($file) <= 8 * 1024 * 1024) return;
        if (!function_exists('imagecreatefromstring')) throw new RuntimeException('Instagram requires a JPEG of up to 8 MB. Enable PHP GD to convert other images.');
    }

    public static function instagramBase(): string
    {
        $base = rtrim(Env::get('APP_URL', ''), '/');
        $host = parse_url($base, PHP_URL_HOST);
        if (parse_url($base, PHP_URL_SCHEME) !== 'https' || !$host || $host === 'localhost'
            || (filter_var($host, FILTER_VALIDATE_IP) && !filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE))) {
            throw new RuntimeException('Set APP_URL to your public HTTPS SocialFlow URL so Instagram can fetch the image.');
        }
        return $base;
    }

    public static function token(array $destination): string
    {
        if ($destination['account_status'] !== 'connected' || $destination['connection_status'] !== 'connected') {
            throw new RuntimeException('Reconnect this account or choose another destination.');
        }
        if ($destination['account_type'] === 'buffer') {
            return BufferService::token((int) $destination['connection_id'], (int) $destination['user_id']);
        }
        if ($destination['token_expires_at'] && strtotime($destination['token_expires_at']) <= time()
            && $destination['account_type'] === 'profile') {
            throw new RuntimeException('This connection expired. Reconnect it in Social Accounts.');
        }
        return Security::decrypt($destination['encrypted_access_token']) ?? throw new RuntimeException('Connection token is unavailable. Reconnect this account.');
    }

    public static function publish(array $post, array $destination): array
    {
        $token = self::token($destination);
        $headers = ['Authorization: Bearer ' . $token];
        $id = rawurlencode($destination['external_account_id']);
        $text = trim($post['content'] . "\n\n" . implode(' ', json_decode($post['hashtags'] ?? '[]', true) ?: []) . "\n" . ($post['cta'] ?? ''));
        $file = self::imageFile($post['image_path']);
        if ($destination['account_type'] === 'buffer') {
            return BufferService::publish($token, $destination['connection_external_id'], $destination['external_account_id'], $text, $file);
        }
        $graph = OAuthService::graph() . '/' . $id;
        $remote = match ($destination['platform']) {
            'facebook' => self::facebook($graph, $headers, $text, $file),
            'instagram' => self::instagram($graph, $headers, $text, $file),
            'linkedin' => self::linkedin($destination['external_account_id'], $headers, $text, $file),
            default => throw new RuntimeException('Unsupported publishing destination.'),
        };
        if (!$remote) throw new RuntimeException('The provider did not return a publishing receipt. Check the destination before rescheduling.');
        return ['id' => $remote, 'status' => 'sent'];
    }

    private static function facebook(string $graph, array $headers, string $text, ?string $file): ?string
    {
        $data = $file
            ? ProviderHttp::request($graph . '/photos', 'POST', $headers, ['caption' => $text,
                'source' => new \CURLFile($file, mime_content_type($file) ?: 'application/octet-stream')])['data']
            : self::graphForm($graph . '/feed', $headers, ['message' => $text]);
        return $data['post_id'] ?? $data['id'] ?? null;
    }

    private static function instagram(string $graph, array $headers, string $text, ?string $file): ?string
    {
        if (!$file) throw new RuntimeException('Instagram requires an image.');
        $base = self::instagramBase();
        self::validateInstagramImage($file);
        if (mime_content_type($file) !== 'image/jpeg' || filesize($file) > 8 * 1024 * 1024) {
            $image = imagecreatefromstring(file_get_contents($file));
            if (!$image) throw new RuntimeException('The Instagram image could not be decoded.');
            $file = dirname($file) . '/instagram-' . bin2hex(random_bytes(16)) . '.jpg';
            if (!imagejpeg($image, $file, 88) || filesize($file) > 8 * 1024 * 1024) {
                if (is_file($file)) unlink($file);
                throw new RuntimeException('Could not convert the image to a JPEG under 8 MB.');
            }
            $converted = $file;
        }
        try {
            $container = self::graphForm($graph . '/media', $headers,
                ['image_url' => $base . '/media.php?file=' . rawurlencode(basename($file)), 'caption' => $text])['id'] ?? null;
            if (!$container) throw new RuntimeException('Instagram did not create a media container.');
            for ($attempt = 0; $attempt < 6; ++$attempt) {
                $state = ProviderHttp::request(OAuthService::graph() . '/' . rawurlencode($container) . '?fields=status_code', headers: $headers)['data']['status_code'] ?? '';
                if ($state === 'FINISHED') {
                    return self::graphForm($graph . '/media_publish', $headers, ['creation_id' => $container])['id'] ?? null;
                }
                if ($state !== 'IN_PROGRESS') throw new RuntimeException('Instagram could not process the image. Check its format and public media URL.');
                sleep(3);
            }
            throw new RuntimeException('Instagram did not finish preparing the image in time.');
        } finally {
            if (isset($converted)) unlink($converted);
        }
    }

    private static function graphForm(string $url, array $headers, array $fields): array
    {
        return ProviderHttp::request($url, 'POST', [...$headers, 'Content-Type: application/x-www-form-urlencoded'], http_build_query($fields))['data'];
    }

    private static function linkedin(string $member, array $headers, string $text, ?string $file): ?string
    {
        $headers[] = 'Linkedin-Version: ' . Env::get('LINKEDIN_API_VERSION', '202610');
        $headers[] = 'X-Restli-Protocol-Version: 2.0.0';
        $author = 'urn:li:person:' . $member;
        $post = ['author' => $author, 'commentary' => $text, 'visibility' => 'PUBLIC',
            'distribution' => ['feedDistribution' => 'MAIN_FEED', 'targetEntities' => [], 'thirdPartyDistributionChannels' => []],
            'lifecycleState' => 'PUBLISHED', 'isReshareDisabledByAuthor' => false];
        if ($file) {
            $upload = ProviderHttp::json('https://api.linkedin.com/rest/images?action=initializeUpload', 'POST', $headers,
                ['initializeUploadRequest' => ['owner' => $author]])['data']['value'] ?? [];
            $url = $upload['uploadUrl'] ?? '';
            if (!in_array(parse_url($url, PHP_URL_HOST), ['www.linkedin.com', 'media.licdn.com'], true) || empty($upload['image'])) {
                throw new RuntimeException('LinkedIn did not return a valid image upload URL.');
            }
            ProviderHttp::request($url, 'PUT', [$headers[0], 'Content-Type: application/octet-stream'], file_get_contents($file));
            $post['content'] = ['media' => ['id' => $upload['image']]];
        }
        return ProviderHttp::json('https://api.linkedin.com/rest/posts', 'POST', $headers, $post)['headers']['x-restli-id'] ?? null;
    }
}
