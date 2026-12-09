<?php

namespace App\Services;

use App\Models\UserDevice;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Push notification ke HP via Firebase Cloud Messaging HTTP v1 (API lama "server key" sudah dimatikan Google).
 *
 * Tanpa paket composer tambahan: JWT RS256 ditandatangani dengan ext-openssl, access token OAuth di-cache 50 menit.
 *
 * .env (file service account disimpan di server, tidak pernah di-commit):
 *   FCM_ENABLED=true
 *   FCM_CREDENTIALS_PATH=/path/ke/firebase-service-account.json   (atau relatif ke base_path)
 *   FCM_PROJECT_ID=opsional, default diambil dari file kredensial
 *
 * Bila belum dikonfigurasi, pengiriman dilewati dengan rapi (notifikasi database & realtime tetap jalan).
 */
class FcmPushService
{
    private const OAUTH_TOKEN_URL = 'https://oauth2.googleapis.com/token';
    private const FCM_SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    /** Harus sama dengan channel notifikasi Android di app Haadhir. */
    public const ANDROID_CHANNEL = 'haadhir_alerts';

    public function sendToUser(int $userId, string $title, string $body, array $data = []): int
    {
        if (!config('services.fcm.enabled')) {
            return 0;
        }

        $creds = $this->loadCredentials();
        if (!$creds) {
            Log::debug('FCM skipped: credentials not configured');
            return 0;
        }

        $tokens = UserDevice::where('user_id', $userId)
            ->whereNotNull('fcm_token')
            ->where('fcm_token', '!=', '')
            ->pluck('fcm_token')
            ->unique()
            ->values();
        if ($tokens->isEmpty()) {
            return 0;
        }

        $projectId = (string) (config('services.fcm.project_id') ?: ($creds['project_id'] ?? ''));
        $accessToken = $this->accessToken($creds);
        if ($projectId === '' || !$accessToken) {
            return 0;
        }

        // Payload data FCM hanya menerima string => string.
        $stringData = [];
        foreach ($data as $k => $v) {
            if ($v !== null) {
                $stringData[(string) $k] = is_scalar($v) ? (string) $v : (string) json_encode($v);
            }
        }

        $endpoint = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";
        $sent = 0;
        $invalid = [];

        foreach ($tokens as $token) {
            try {
                $res = Http::withToken($accessToken)->connectTimeout(3)->timeout(8)->post($endpoint, [
                    'message' => [
                        'token' => $token,
                        'notification' => ['title' => $title, 'body' => $body],
                        'data' => (object) $stringData,
                        'android' => [
                            'priority' => 'HIGH',
                            'notification' => ['channel_id' => self::ANDROID_CHANNEL, 'sound' => 'default'],
                        ],
                        'apns' => [
                            'headers' => ['apns-priority' => '10'],
                            'payload' => ['aps' => ['sound' => 'default']],
                        ],
                    ],
                ]);

                if ($res->successful()) {
                    $sent++;
                    continue;
                }

                $status = (string) $res->json('error.status', '');
                $code = (string) $res->json('error.details.0.errorCode', '');
                if (in_array($code, ['UNREGISTERED', 'INVALID_ARGUMENT'], true) || in_array($status, ['NOT_FOUND', 'UNREGISTERED'], true)) {
                    $invalid[] = $token;
                } else {
                    Log::warning('FCM push failed', ['user_id' => $userId, 'http' => $res->status(), 'status' => $status]);
                }
            } catch (\Throwable $e) {
                Log::warning('FCM push failed', ['user_id' => $userId, 'error' => $e->getMessage()]);
            }
        }

        // Token HP yang sudah uninstall / kedaluwarsa dikosongkan; baris perangkat (sesi login) tetap.
        if ($invalid) {
            UserDevice::whereIn('fcm_token', $invalid)->update(['fcm_token' => null]);
        }

        return $sent;
    }

    public function isConfigured(): bool
    {
        return (bool) config('services.fcm.enabled') && $this->loadCredentials() !== null;
    }

    private function loadCredentials(): ?array
    {
        $path = trim((string) config('services.fcm.credentials_path', ''));
        if ($path === '') {
            return null;
        }
        if (!is_file($path)) {
            $path = base_path($path);
            if (!is_file($path)) {
                return null;
            }
        }

        $json = json_decode((string) @file_get_contents($path), true);

        return is_array($json) && !empty($json['client_email']) && !empty($json['private_key']) ? $json : null;
    }

    private function accessToken(array $creds): ?string
    {
        $key = 'fcm_oauth_token:' . sha1((string) $creds['client_email']);
        if ($cached = Cache::get($key)) {
            return $cached;
        }

        $now = time();
        $input = $this->b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT'])) . '.' . $this->b64(json_encode([
            'iss' => $creds['client_email'],
            'scope' => self::FCM_SCOPE,
            'aud' => self::OAUTH_TOKEN_URL,
            'iat' => $now,
            'exp' => $now + 3600,
        ]));

        $pkey = openssl_pkey_get_private((string) $creds['private_key']);
        if (!$pkey || !openssl_sign($input, $signature, $pkey, OPENSSL_ALGO_SHA256)) {
            Log::warning('FCM: gagal menandatangani JWT service account');
            return null;
        }

        try {
            $res = Http::asForm()->timeout(8)->post(self::OAUTH_TOKEN_URL, [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => $input . '.' . $this->b64($signature),
            ]);
            $token = $res->successful() ? (string) $res->json('access_token', '') : '';
            if ($token === '') {
                Log::warning('FCM: gagal menukar OAuth token', ['http' => $res->status()]);
                return null;
            }
        } catch (\Throwable $e) {
            Log::warning('FCM: gagal menukar OAuth token', ['error' => $e->getMessage()]);
            return null;
        }

        // Token gagal tidak di-cache, supaya percobaan berikutnya bisa langsung pulih.
        Cache::put($key, $token, now()->addMinutes(50));

        return $token;
    }

    private function b64(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
