<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\HaadhirAppNotification;
use App\Support\NotificationGroups;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Pengaturan akun dari app: push notifikasi per grup & laporan bug.
 */
class SettingsApiController extends Controller
{
    /**
     * GET /api/v1/mobile/notification-settings
     * { groups: [{key, label, push_enabled}] }
     */
    public function notificationSettings(Request $request)
    {
        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $this->settingsPayload($request->user()),
        ]);
    }

    /**
     * PUT /api/v1/mobile/notification-settings
     * Body: { "requests": true, "hr_info": false, "reminders": true } (true = push nyala)
     */
    public function updateNotificationSettings(Request $request)
    {
        $rules = [];
        foreach (array_keys(NotificationGroups::GROUPS) as $key) {
            $rules[$key] = ['sometimes', 'boolean'];
        }
        $validated = $request->validate($rules);

        $user = $request->user();
        $muted = NotificationGroups::mutedFor($user);
        foreach ($validated as $key => $enabled) {
            $muted = $enabled
                ? array_values(array_diff($muted, [$key]))
                : array_values(array_unique([...$muted, $key]));
        }

        $user->forceFill(['push_muted_groups' => json_encode($muted)])->save();

        return response()->json([
            'success' => true,
            'message' => 'Pengaturan notifikasi disimpan.',
            'data' => $this->settingsPayload($user),
        ]);
    }

    /**
     * POST /api/v1/mobile/bug-reports (multipart)
     * title, description, screenshot (opsional, gambar ≤ 5 MB), app_version, platform, device
     */
    public function storeBugReport(Request $request)
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:3000'],
            'screenshot' => ['nullable', 'image', 'max:5120'],
            'app_version' => ['nullable', 'string', 'max:30'],
            'platform' => ['nullable', 'string', 'max:20'],
            'device' => ['nullable', 'string', 'max:120'],
        ]);

        $user = $request->user();
        $path = $request->file('screenshot')?->store('bug-reports', 'public');

        $id = DB::table('bug_reports')->insertGetId([
            'user_id' => $user->id,
            'title' => $validated['title'],
            'description' => $validated['description'],
            'screenshot' => $path,
            'app_version' => $validated['app_version'] ?? null,
            'platform' => $validated['platform'] ?? null,
            'device' => $validated['device'] ?? null,
            'status' => 'baru',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        foreach (User::where('role', 'admin')->get() as $admin) {
            try {
                $admin->notify(new HaadhirAppNotification(
                    'Ada laporan bug baru',
                    "{$user->name}: {$validated['title']}",
                    'bug_report',
                    ['id' => $id]
                ));
            } catch (\Throwable $e) {
                Log::warning('Bug report notify failed', ['error' => $e->getMessage()]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Terima kasih, laporanmu sudah kami terima.',
            'data' => ['id' => $id],
        ], 201);
    }

    private function settingsPayload(object $user): array
    {
        $muted = NotificationGroups::mutedFor($user);
        $muslim = app(\App\Services\PrayerTimeService::class)->isMuslim($user);

        return [
            'groups' => collect(NotificationGroups::GROUPS)
                // Pengingat sholat hanya relevan untuk karyawan beragama Islam.
                ->reject(fn ($label, $key) => $key === 'prayer' && !$muslim)
                ->map(fn ($label, $key) => [
                    'key' => $key,
                    'label' => $label,
                    'push_enabled' => !in_array($key, $muted, true),
                ])
                ->values()
                ->all(),
        ];
    }
}
