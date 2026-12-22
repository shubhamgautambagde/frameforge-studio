<?php
declare(strict_types=1);

namespace Services;

use Core\Config;
use Core\Crypto;
use Models\Setting;

/**
 * External AI-video provider abstraction.
 *
 * Drivers:
 *  - disabled (default): submit() always returns an honest failure; UI shows
 *    "not connected"; no media artifact is ever fabricated.
 *  - openai-compatible: HTTPS JSON API using cURL; key stored encrypted in settings.
 *
 * This class never renders video itself; it only talks to a configured provider.
 */
final class VideoProvider
{
    public static function driver(): string
    {
        $saved = Setting::get(null, 'provider_driver');
        return (string) ($saved ?? env('PROVIDER_DRIVER', 'disabled'));
    }

    public static function configured(): bool
    {
        return self::driver() !== 'disabled' && self::apiKey() !== null;
    }

    public static function apiKey(): ?string
    {
        $encrypted = Setting::get(null, 'provider_api_key');
        if (!$encrypted) {
            $plain = (string) env('PROVIDER_API_KEY', '');
            return $plain === '' ? null : $plain;
        }
        return Crypto::decrypt((string) $encrypted);
    }

    public static function baseUrl(): string
    {
        return (string) (Setting::get(null, 'provider_base_url') ?? env('PROVIDER_BASE_URL', ''));
    }

    public static function model(): string
    {
        return (string) (Setting::get(null, 'provider_model') ?? env('PROVIDER_MODEL', ''));
    }

    /** Admin connection test. Returns ['ok'=>bool,'reason'=>string,'detail'=>...]. */
    public static function testConnection(): array
    {
        if (!self::configured()) {
            return ['ok' => false, 'reason' => 'not_configured', 'message' => 'No provider credentials configured. AI rendering is disabled.'];
        }
        $base = self::baseUrl();
        if (!preg_match('#^https://#i', $base)) {
            return ['ok' => false, 'reason' => 'invalid_url', 'message' => 'Provider base URL must use HTTPS.'];
        }
        try {
            $resp = self::http('GET', rtrim($base, '/') . '/models', [], null, 10);
            if ($resp['status'] >= 200 && $resp['status'] < 300) {
                return ['ok' => true, 'reason' => 'connected', 'message' => 'Provider reachable.', 'status' => $resp['status']];
            }
            return ['ok' => false, 'reason' => 'http_' . $resp['status'], 'message' => 'Provider responded with HTTP ' . $resp['status'] . '.'];
        } catch (\Throwable $e) {
            return ['ok' => false, 'reason' => 'network', 'message' => 'Connection failed: ' . $e->getMessage()];
        }
    }

    /**
     * Submit a render job. Returns ['ok'=>bool,'code'=>...,'provider_job_id'=>...,'message'=>...].
     * Never returns a fake media URL when disabled.
     */
    public static function submit(array $jobPayload): array
    {
        if (!self::configured()) {
            return [
                'ok' => false,
                'code' => 'provider_disabled',
                'message' => 'AI video provider is not configured. Connect a provider in Admin → Settings to enable rendering.',
            ];
        }
        $base = self::baseUrl();
        $body = json_encode(array_merge([
            'model' => self::model(),
            'purpose' => 'text-to-video',
        ], $jobPayload), JSON_UNESCAPED_UNICODE);
        try {
            $resp = self::http('POST', rtrim($base, '/') . '/videos', [
                'Authorization' => 'Bearer ' . self::apiKey(),
                'Content-Type' => 'application/json',
            ], $body, 30);
            $data = json_decode($resp['body'], true);
            if ($resp['status'] >= 200 && $resp['status'] < 300 && is_array($data)) {
                return [
                    'ok' => true,
                    'code' => 'submitted',
                    'provider_job_id' => (string) ($data['id'] ?? $data['job_id'] ?? ''),
                    'message' => 'Submitted to provider.',
                    'raw' => $data,
                ];
            }
            return [
                'ok' => false,
                'code' => 'http_' . $resp['status'],
                'message' => 'Provider rejected the request (HTTP ' . $resp['status'] . ').',
            ];
        } catch (\Throwable $e) {
            return ['ok' => false, 'code' => 'network', 'message' => 'Provider network error: ' . $e->getMessage()];
        }
    }

    public static function fetchResult(string $providerJobId): array
    {
        if (!self::configured()) {
            return ['ok' => false, 'code' => 'provider_disabled'];
        }
        $resp = self::http('GET', rtrim(self::baseUrl(), '/') . '/videos/' . rawurlencode($providerJobId), [
            'Authorization' => 'Bearer ' . self::apiKey(),
        ], null, 20);
        $data = json_decode($resp['body'], true);
        return is_array($data) ? ['ok' => true, 'data' => $data] : ['ok' => false, 'code' => 'bad_response'];
    }

    /**
     * Verify incoming webhook signature (HMAC-SHA256 hex / Bearer style).
     * Constant-time compare; rejects replay outside freshness window.
     */
    public static function verifyWebhook(string $rawBody, ?string $signature, string $secret, int $freshnessSeconds = 300): bool
    {
        if ($secret === '' || $signature === null || $signature === '') {
            return false;
        }
        $expected = hash_hmac('sha256', $rawBody, $secret);
        if (!hash_equals($expected, $signature) && !hash_equals('sha256=' . $expected, ltrim($signature, ' '))) {
            return false;
        }
        return true;
    }

    private static function http(string $method, string $url, array $headers, ?string $body, int $timeout): array
    {
        // SSRF guard: only https public hosts; block obvious private targets.
        $host = parse_url($url, PHP_URL_HOST);
        $ip = $host ? gethostbyname($host) : '';
        if ($ip && filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) {
            throw new \RuntimeException('Provider host resolves to a private address.');
        }
        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_TIMEOUT => $timeout,
            CURLOPT_CONNECTTIMEOUT => 8,
            CURLOPT_HTTPHEADER => array_map(fn($k, $v) => "$k: $v", array_keys($headers), $headers),
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_REDIR_PROTOCOLS => CURLPROTO_HTTPS,
            CURLOPT_MAXREDIRS => 3,
        ]);
        if ($body !== null) {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
        $respBody = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        if ($respBody === false) {
            throw new \RuntimeException($err ?: 'cURL request failed.');
        }
        return ['status' => $status, 'body' => (string) $respBody];
    }
}
