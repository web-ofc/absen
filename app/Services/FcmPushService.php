<?php

namespace App\Services;

use App\Models\UserDevice;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Pengirim push notification mobile via Firebase Cloud Messaging (FCM).
 * Dirancang aman berjalan di queue worker: jika FCM belum dikonfigurasi,
 * skip dengan rapi tanpa melempar error yang mengganggu request utama.
 */
class FcmPushService
{
    public function sendToUser(int $userId, string $title, string $body, array $data = []): int
    {
        if (!config('services.fcm.enabled')) {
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

        $sent = 0;
        $serverKey = config('services.fcm.server_key');
        $projectId = config('services.fcm.project_id');

        if (!$serverKey && !$projectId) {
            Log::debug('FCM skipped: credentials not configured');
            return 0;
        }

        $stringData = [];
        foreach ($data as $k => $v) {
            $stringData[(string) $k] = is_scalar($v) ? (string) $v : json_encode($v);
        }

        foreach ($tokens as $token) {
            try {
                if ($serverKey) {
                    $res = Http::connectTimeout(3)
                        ->timeout(8)
                        ->withHeaders([
                            'Authorization' => 'key=' . $serverKey,
                            'Content-Type' => 'application/json',
                        ])
                        ->post('https://fcm.googleapis.com/fcm/send', [
                            'to' => $token,
                            'notification' => [
                                'title' => $title,
                                'body' => $body,
                                'sound' => 'default',
                            ],
                            'data' => $stringData,
                            'priority' => 'high',
                        ]);

                    if ($res->successful()) {
                        $sent++;
                    }
                }
            } catch (\Throwable $e) {
                Log::warning('FCM push failed', [
                    'user_id' => $userId,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $sent;
    }
}
