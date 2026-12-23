<?php

namespace App\Services;

use App\Models\DevicePushToken;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FcmPushService
{
    public function enabled(): bool
    {
        return $this->credentials() !== null;
    }

    public function sendToToken(DevicePushToken $device, array $payload): void
    {
        if ($device->platform !== 'android') {
            return;
        }

        $credentials = $this->credentials();
        if ($credentials === null) {
            return;
        }

        $accessToken = $this->accessToken($credentials);
        if ($accessToken === null) {
            return;
        }

        $title = (string) ($payload['title'] ?? 'M-DELIGHT SINGER STORES');
        $body = (string) ($payload['body'] ?? '');
        $url = (string) data_get($payload, 'data.url', '/');
        $tag = (string) ($payload['tag'] ?? 'default');

        $message = [
            'token' => $device->token,
            'notification' => [
                'title' => $title,
                'body' => $body,
            ],
            'data' => array_filter([
                'url' => $url,
                'tag' => $tag,
                'title' => $title,
                'body' => $body,
                'order_id' => (string) (data_get($payload, 'data.order_id') ?: $this->orderIdFrom($tag, $url) ?: ''),
            ], fn ($value) => $value !== null && $value !== ''),
            'android' => [
                'priority' => 'high',
                'notification' => [
                    'channel_id' => 'mdelight_orders',
                    'sound' => 'default',
                    'tag' => $tag,
                    'notification_priority' => 'PRIORITY_HIGH',
                    'visibility' => 'PUBLIC',
                    'default_vibrate_timings' => true,
                ],
            ],
        ];

        if (! empty($payload['image'])) {
            $message['notification']['image'] = (string) $payload['image'];
            $message['android']['notification']['image'] = (string) $payload['image'];
        }

        $projectId = $credentials['project_id'];
        $response = Http::withToken($accessToken)
            ->acceptJson()
            ->post("https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send", [
                'message' => $message,
            ]);

        if ($response->successful()) {
            return;
        }

        $errorCode = (string) data_get($response->json(), 'error.details.0.errorCode', '');
        $status = (string) data_get($response->json(), 'error.status', '');

        if (in_array($errorCode, ['UNREGISTERED', 'INVALID_ARGUMENT'], true) || $status === 'NOT_FOUND') {
            $device->delete();
            return;
        }

        Log::warning('FCM send failed', [
            'status' => $response->status(),
            'body' => $response->json(),
        ]);
    }

    /**
     * @return array{project_id: string, client_email: string, private_key: string}|null
     */
    protected function credentials(): ?array
    {
        $path = (string) config('services.fcm.credentials');
        if ($path === '') {
            return null;
        }

        if (! str_starts_with($path, DIRECTORY_SEPARATOR) && ! preg_match('/^[A-Za-z]:[\\\\\\/]/', $path)) {
            $path = base_path($path);
        }

        if (! is_file($path)) {
            return null;
        }

        $json = json_decode((string) file_get_contents($path), true);
        if (! is_array($json)) {
            return null;
        }

        $projectId = (string) (config('services.fcm.project_id') ?: ($json['project_id'] ?? ''));
        $clientEmail = (string) ($json['client_email'] ?? '');
        $privateKey = (string) ($json['private_key'] ?? '');

        if ($projectId === '' || $clientEmail === '' || $privateKey === '') {
            return null;
        }

        return [
            'project_id' => $projectId,
            'client_email' => $clientEmail,
            'private_key' => $privateKey,
        ];
    }

    /**
     * @param  array{project_id: string, client_email: string, private_key: string}  $credentials
     */
    protected function accessToken(array $credentials): ?string
    {
        $cacheKey = 'fcm.access_token.'.sha1($credentials['client_email']);

        $cached = Cache::get($cacheKey);
        if (is_string($cached) && $cached !== '') {
            return $cached;
        }

        $now = time();
        $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = $this->base64UrlEncode(json_encode([
            'iss' => $credentials['client_email'],
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600,
        ]));

        $unsigned = $header.'.'.$claims;
        $signature = '';
        $ok = openssl_sign($unsigned, $signature, $credentials['private_key'], OPENSSL_ALGO_SHA256);
        if (! $ok) {
            Log::warning('FCM JWT signing failed');
            return null;
        }

        $jwt = $unsigned.'.'.$this->base64UrlEncode($signature);

        $response = Http::asForm()->post('https://oauth2.googleapis.com/token', [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $jwt,
        ]);

        $token = (string) $response->json('access_token');
        if (! $response->successful() || $token === '') {
            Log::warning('FCM access token request failed', [
                'status' => $response->status(),
                'body' => $response->json(),
            ]);
            return null;
        }

        $ttl = max(60, ((int) $response->json('expires_in', 3600)) - 60);
        Cache::put($cacheKey, $token, $ttl);

        return $token;
    }

    protected function orderIdFrom(string $tag, string $url): ?string
    {
        if (preg_match('/(?:^|-)order-(\d+)$/i', $tag, $matches) === 1) {
            return $matches[1];
        }

        if (preg_match('#/(?:admin/|my/)?orders/(\d+)#', $url, $matches) === 1) {
            return $matches[1];
        }

        return null;
    }

    protected function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
