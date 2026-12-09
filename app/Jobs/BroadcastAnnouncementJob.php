<?php

namespace App\Jobs;

use App\Models\Announcement;
use App\Models\User;
use App\Notifications\HaadhirAppNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Mengirim notifikasi in-app + FCM push untuk pengumuman HR ke seluruh karyawan aktif
 * di background queue agar simpan pengumuman di web admin tetap instan.
 */
class BroadcastAnnouncementJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public function __construct(public readonly int $announcementId)
    {
    }

    public function handle(): void
    {
        $announcement = Announcement::find($this->announcementId);
        if (!$announcement || !$announcement->is_active) {
            return;
        }

        $plainBody = trim(preg_replace('/\s+/', ' ', strip_tags((string) $announcement->description)));
        $body = $plainBody !== ''
            ? Str::limit($plainBody, 160)
            : 'Ada pengumuman baru dari HR. Ketuk untuk membaca selengkapnya.';

        $meta = [
            'type' => 'announcement',
            'id' => (string) $announcement->id,
            'announcement_id' => (string) $announcement->id,
        ];

        User::query()
            ->where('is_active', 1)
            ->select(['id', 'name', 'email'])
            ->chunkById(100, function ($users) use ($announcement, $body, $meta) {
                foreach ($users as $user) {
                    try {
                        $user->notify(new HaadhirAppNotification(
                            $announcement->title,
                            $body,
                            'announcement',
                            $meta
                        ));
                    } catch (\Throwable $e) {
                        Log::warning('Announcement notify user failed', [
                            'user_id' => $user->id,
                            'announcement_id' => $announcement->id,
                            'error' => $e->getMessage(),
                        ]);
                    }
                }
            });
    }
}
