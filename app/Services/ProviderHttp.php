<?php
declare(strict_types=1);

namespace SocialFlow\Services;

use RuntimeException;

final class ProviderHttp
{
    public static function request(string $url, string $method = 'GET', array $headers = [], mixed $body = null, array $secrets = []): array
    {
        $responseHeaders = [];
        $curl = curl_init($url);
        curl_setopt_array($curl, [
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_HEADERFUNCTION => static function ($curl, string $line) use (&$responseHeaders): int {
                if (str_contains($line, ':')) {
                    [$name, $value] = explode(':', $line, 2);
                    $responseHeaders[strtolower($name)] = trim($value);
                }
                return strlen($line);
            },
        ]);
        if ($body !== null) curl_setopt($curl, CURLOPT_POSTFIELDS, $body);
        $raw = curl_exec($curl);
        $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
        $transportError = curl_errno($curl);
        curl_close($curl);
        $data = json_decode((string) $raw, true);
        if ($transportError || $status < 200 || $status >= 300) {
            $message = $data['error']['message'] ?? $data['error_description'] ?? $data['message'] ?? '';
            $message = is_string($message) ? $message : '';
            foreach ($headers as $header) {
                if (str_starts_with($header, 'Authorization: Bearer ')) $secrets[] = substr($header, 22);
            }
            foreach (array_filter($secrets) as $secret) {
                $message = str_replace([$secret, rawurlencode($secret)], '[redacted]', $message);
            }
            $message = preg_replace('~https?://[^\s]+~i', '[URL]', $message);
            $detail = $transportError ? "network error {$transportError}" : "HTTP {$status}";
            throw new RuntimeException("Provider request failed ({$detail}). " . substr($message, 0, 600));
        }
        return ['data' => is_array($data) ? $data : [], 'headers' => $responseHeaders];
    }

    public static function json(string $url, string $method, array $headers, array $body): array
    {
        return self::request($url, $method, [...$headers, 'Content-Type: application/json'], json_encode($body, JSON_THROW_ON_ERROR));
    }
}
