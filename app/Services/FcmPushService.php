<?php

namespace App\Services;

use App\Models\DeviceToken;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FcmPushService
{
    private const SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';
    private const CACHE_KEY = 'kiloneed_fcm_oauth_access_token';

    /**
     * Send a high-priority FCM v1 push notification to all registered devices for a user.
     */
    public function sendToUser(int $userId, string $title, string $body, array $data = []): void
    {
        $tokens = DeviceToken::where('user_id', $userId)->pluck('token')->all();
        if (empty($tokens)) {
            return;
        }

        $credentials = $this->loadCredentials();
        if (!$credentials || empty($credentials['project_id'])) {
            return;
        }

        $accessToken = $this->getAccessToken($credentials);
        if (!$accessToken) {
            return;
        }

        $projectId = $credentials['project_id'];
        $url = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";

        // FCM requires all data values to be strings
        $stringData = [];
        foreach ($data as $k => $v) {
            if ($v !== null) {
                $stringData[(string) $k] = is_scalar($v) ? (string) $v : json_encode($v);
            }
        }

        foreach ($tokens as $token) {
            try {
                $payload = [
                    'message' => [
                        'token' => $token,
                        'notification' => [
                            'title' => $title,
                            'body' => $body,
                        ],
                        'data' => $stringData,
                        'android' => [
                            'priority' => 'HIGH',
                            'notification' => [
                                'channel_id' => 'kiloneed_messages',
                                'sound' => 'default',
                                'notification_priority' => 'PRIORITY_MAX',
                                'default_sound' => true,
                                'default_vibrate_timings' => true,
                            ],
                        ],
                    ],
                ];

                $response = Http::withToken($accessToken)
                    ->timeout(5)
                    ->post($url, $payload);

                if (!$response->successful()) {
                    $status = $response->status();
                    $errorBody = $response->body();

                    // Remove stale / unregistered device tokens automatically
                    if (
                        $status === 404 ||
                        str_contains($errorBody, 'UNREGISTERED') ||
                        str_contains($errorBody, 'registration-token-not-registered')
                    ) {
                        DeviceToken::where('token', $token)->delete();
                    } else {
                        Log::warning("FCM push failed (HTTP {$status}): {$errorBody}");
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('FCM push exception: ' . $e->getMessage());
            }
        }
    }

    /**
     * Load Firebase service account JSON from env (base64 or raw JSON) or local storage file.
     */
    public function loadCredentials(): ?array
    {
        $b64 = env('FIREBASE_CREDENTIALS_BASE64');
        if (is_string($b64) && trim($b64) !== '') {
            $decoded = base64_decode(trim($b64), true);
            if ($decoded !== false) {
                $json = json_decode($decoded, true);
                if (is_array($json) && !empty($json['private_key']) && !empty($json['client_email'])) {
                    return $json;
                }
            }
        }

        $raw = env('FIREBASE_CREDENTIALS_JSON');
        if (is_string($raw) && trim($raw) !== '') {
            $json = json_decode($raw, true);
            if (is_array($json) && !empty($json['private_key']) && !empty($json['client_email'])) {
                return $json;
            }
        }

        $path = storage_path('app/firebase-service-account.json');
        if (is_file($path)) {
            $json = json_decode((string) file_get_contents($path), true);
            if (is_array($json) && !empty($json['private_key']) && !empty($json['client_email'])) {
                return $json;
            }
        }

        return null;
    }

    /**
     * Mint a Google OAuth2 access token using the service account RSA private key (cached 50 min).
     */
    public function getAccessToken(array $credentials): ?string
    {
        try {
            $cached = Cache::store('file')->get(self::CACHE_KEY);
            if (is_string($cached) && $cached !== '') {
                return $cached;
            }
        } catch (\Throwable) {
            // Fall through and fetch fresh token
        }

        $now = time();
        $header = $this->base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
        $claims = $this->base64UrlEncode(json_encode([
            'iss' => $credentials['client_email'],
            'sub' => $credentials['client_email'],
            'aud' => $credentials['token_uri'] ?? 'https://oauth2.googleapis.com/token',
            'scope' => self::SCOPE,
            'iat' => $now,
            'exp' => $now + 3600,
        ]));

        $unsignedJwt = "{$header}.{$claims}";
        $privateKey = str_replace('\n', "\n", (string) $credentials['private_key']);

        $signature = '';
        $ok = openssl_sign($unsignedJwt, $signature, $privateKey, OPENSSL_ALGO_SHA256);
        if (!$ok) {
            Log::error('FCM: openssl_sign failed while minting OAuth JWT.');
            return null;
        }

        $jwt = $unsignedJwt . '.' . $this->base64UrlEncode($signature);

        try {
            $res = Http::asForm()
                ->timeout(8)
                ->post($credentials['token_uri'] ?? 'https://oauth2.googleapis.com/token', [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $jwt,
                ]);

            if (!$res->successful()) {
                Log::error('FCM OAuth token exchange failed: ' . $res->body());
                return null;
            }

            $token = $res->json('access_token');
            if (!is_string($token) || $token === '') {
                return null;
            }

            try {
                Cache::store('file')->put(self::CACHE_KEY, $token, 3000); // 50 minutes
            } catch (\Throwable) {
                // ignore cache write failure
            }

            return $token;
        } catch (\Throwable $e) {
            Log::error('FCM OAuth token request exception: ' . $e->getMessage());
            return null;
        }
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
