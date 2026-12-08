<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Config;
use Throwable;

class FirebaseCloudMessagingService
{
    protected string $projectId;
    protected string $accessToken;
    protected string $baseUrl = 'https://fcm.googleapis.com/v1/projects';

    public function __construct()
    {
        $this->projectId = (string) (config('services.firebase.project_id') ?? '');
    }

    /**
     * Cek apakah FCM terkonfigurasi dengan benar.
     */
    public function isConfigured(): bool
    {
        return (bool) config('services.firebase.enabled', false) &&
               filled($this->projectId) &&
               filled(config('services.firebase.private_key')) &&
               filled(config('services.firebase.client_email'));
    }

    /**
     * Mendapatkan access token OAuth2 dari Google (service account).
     * Untuk development, token dapat diisi manual di environment.
     */
    protected function getAccessToken(): string
    {
        if (filled(config('services.firebase.access_token'))) {
            return config('services.firebase.access_token');
        }

        // Jika tidak ada access token manual, coba dapatkan dari Google OAuth
        // Ini memerlukan google/apiclient service account
        $privateKey = config('services.firebase.private_key');
        $clientEmail = config('services.firebase.client_email');

        if (! filled($privateKey) || ! filled($clientEmail)) {
            Log::warning('FCM service account not configured');

            return '';
        }

        try {
            $jwt = $this->createJwt($clientEmail, $privateKey);
            $response = Http::connectTimeout(4)->timeout(10)->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $jwt,
            ]);

            if ($response->successful()) {
                $data = $response->json();
                return $data['access_token'] ?? '';
            }

            Log::error('FCM OAuth error: '.$response->status(), [
                'response' => $response->body(),
            ]);
        } catch (Throwable $e) {
            Log::error('FCM OAuth exception: '.$e->getMessage());
        }

        return '';
    }

    /**
     * Buat JWT untuk Google OAuth service account.
     */
    protected function createJwt(string $clientEmail, string $privateKey): string
    {
        $now = time();
        $payload = [
            'iss' => $clientEmail,
            'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
            'aud' => 'https://oauth2.googleapis.com/token',
            'iat' => $now,
            'exp' => $now + 3600,
        ];

        $header = ['alg' => 'RS256', 'typ' => 'JWT'];

        return $this->base64UrlEncode(json_encode($header)).'.'.
               $this->base64UrlEncode(json_encode($payload)).'.'.
               $this->sign($this->base64UrlEncode(json_encode($header)).'.'.
                   $this->base64UrlEncode(json_encode($payload)), $privateKey);
    }

    protected function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    protected function sign(string $data, string $privateKey): string
    {
        $normalizedKey = str_replace('\n', "\n", $privateKey);
        $privateKeyResource = openssl_get_privatekey($normalizedKey);
        if (! $privateKeyResource) {
            return '';
        }

        $signature = '';
        openssl_sign($data, $signature, $privateKeyResource, OPENSSL_ALGO_SHA256);

        return $this->base64UrlEncode($signature);
    }

    /**
     * Kirim push notification ke satu atau lebih FCM token.
     *
     * @param  array<string>  $tokens  Daftar FCM registration token
     * @param  string  $title  Judul notifikasi
     * @param  string  $body  Isi notifikasi
     * @param  string|null  $image  URL gambar notifikasi (opsional)
     * @param  array<string, mixed>  $data  Data tambahan (data payload)
     * @param  string|null  $clickAction  URL yang dibuka saat notifikasi diklik
     * @return array{success: int, failed: int, errors: array<string>}
     */
    public function sendToTokens(
        array $tokens,
        string $title,
        string $body,
        ?string $image = null,
        array $data = [],
        ?string $clickAction = null,
    ): array {
        if (! $this->isConfigured()) {
            Log::warning('FCM belum dikonfigurasi. Notifikasi push tidak dikirim.');

            return [
                'success' => 0,
                'failed' => count($tokens),
                'errors' => array_fill(0, count($tokens), 'FCM not configured'),
            ];
        }

        $accessToken = $this->getAccessToken();
        if (blank($accessToken)) {
            Log::error('FCM access token tidak tersedia');

            return [
                'success' => 0,
                'failed' => count($tokens),
                'errors' => array_fill(0, count($tokens), 'Access token unavailable'),
            ];
        }

        $success = 0;
        $failed = 0;
        $errors = [];

        // FCM HTTP v1 API mengirim satu token per request
        foreach ($tokens as $token) {
            if (blank($token)) {
                $failed++;
                $errors[] = 'Empty token';
                continue;
            }

            $targetUrl = $clickAction ?: url('/');
            $notificationPayload = [
                'title' => $title,
                'body' => $body,
            ];
            if (filled($image)) {
                $notificationPayload['image'] = $image;
            }

            $stringData = [];
            foreach (array_merge([
                'click_action' => $targetUrl,
                'url' => $targetUrl,
                'title' => $title,
                'body' => $body,
            ], $data) as $key => $value) {
                $stringData[(string) $key] = is_scalar($value) || $value === null
                    ? (string) ($value ?? '')
                    : (string) json_encode($value);
            }

            $message = [
                'message' => [
                    'token' => $token,
                    'notification' => $notificationPayload,
                    'data' => $stringData,
                    'webpush' => [
                        'headers' => [
                            'Urgency' => 'high',
                            'TTL' => '86400',
                        ],
                        'notification' => [
                            'title' => $title,
                            'body' => $body,
                            'icon' => url('/sigap.ico'),
                            'badge' => url('/sigap.ico'),
                            'requireInteraction' => true,
                        ],
                        'fcm_options' => [
                            'link' => $targetUrl,
                        ],
                    ],
                    'android' => [
                        'priority' => 'high',
                        'notification' => [
                            'sound' => 'default',
                            'channel_id' => 'sigap_channel',
                        ],
                    ],
                    'apns' => [
                        'payload' => [
                            'aps' => [
                                'sound' => 'default',
                                'badge' => 1,
                            ],
                        ],
                    ],
                ],
            ];

            try {
                $response = Http::connectTimeout(4)->timeout(10)->withToken($accessToken)
                    ->post("{$this->baseUrl}/{$this->projectId}/messages:send", $message);

                if ($response->successful()) {
                    $success++;
                } else {
                    $failed++;
                    $bodyText = $response->body();
                    $errors[] = $response->status().': '.$bodyText;

                    // Jika token tidak valid (unregistered), tandai nonaktif
                    if ($response->status() === 404 || str_contains($bodyText, 'UNREGISTERED')) {
                        \App\Models\FcmToken::where('token', $token)
                            ->update(['is_active' => false]);
                    }
                }
            } catch (Throwable $e) {
                $failed++;
                $errors[] = $e->getMessage();
            }
        }

        Log::info('FCM push notification sent', [
            'success' => $success,
            'failed' => $failed,
            'title' => $title,
        ]);

        return [
            'success' => $success,
            'failed' => $failed,
            'errors' => $errors,
        ];
    }

    /**
     * Kirim notifikasi ke semua token aktif milik seorang user.
     */
    public function sendToUser(int $userId, string $title, string $body, array $data = [], ?string $clickAction = null): array
    {
        $tokens = \App\Models\FcmToken::forUser($userId)
            ->pluck('token')
            ->filter()
            ->toArray();

        if (empty($tokens)) {
            return ['success' => 0, 'failed' => 0, 'errors' => []];
        }

        return $this->sendToTokens($tokens, $title, $body, null, $data, $clickAction);
    }
}
