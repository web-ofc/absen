<?php

namespace App\Console\Commands;

use App\Jobs\SendFcmPushJob;
use App\Models\User;
use App\Services\PrayerTimeService;
use App\Support\NotificationGroups;
use Carbon\Carbon;
use Illuminate\Console\Command;

/**
 * Jalan tiap menit (scheduler): kirim push tepat saat masuk waktu sholat ke karyawan
 * beragama Islam yang punya perangkat terdaftar, sesuai lokasi & zona waktu terakhir
 * yang disinkronkan app (belum ada → Jakarta). Push saja (tidak disimpan ke daftar
 * notifikasi) dan bisa dibisukan lewat grup "Pengingat sholat".
 */
class PrayerReminderCommand extends Command
{
    protected $signature = 'prayer:remind {--at= : Simulasi jam WIB "Y-m-d H:i"} {--dry : Tampilkan saja, jangan kirim}';

    protected $description = 'Push tepat saat masuk waktu sholat';

    private const PRAYERS = ['subuh', 'dzuhur', 'ashar', 'maghrib', 'isya'];

    public function handle(PrayerTimeService $prayer): int
    {
        $utc = ($this->option('at')
            ? Carbon::createFromFormat('Y-m-d H:i', (string) $this->option('at'), 'Asia/Jakarta')
            : Carbon::now())->copy()->utc();

        $sent = 0;
        User::query()
            ->whereNotNull('karyawan_id')
            ->where(fn ($q) => $q->whereNull('is_active')->orWhere('is_active', true))
            ->whereIn('karyawan_id', fn ($q) => $q->select('id')->from('karyawans')->whereRaw('LOWER(TRIM(agama)) = ?', ['islam']))
            ->whereIn('id', fn ($q) => $q->select('user_id')->from('user_devices')->whereNotNull('fcm_token'))
            ->chunkById(100, function ($users) use ($prayer, $utc, &$sent) {
                foreach ($users as $user) {
                    if (NotificationGroups::isMuted($user, 'reminder_prayer')) {
                        continue;
                    }
                    $loc = $prayer->locationFor($user);
                    // Jam dinding di zona waktu karyawan (WIB/WITA/WIT).
                    $local = $utc->copy()->addMinutes($loc['tz']);
                    $times = $prayer->times($local, $loc['lat'], $loc['lng'], $loc['tz']);
                    foreach (self::PRAYERS as $key) {
                        if ($times[$key] !== $local->format('H:i')) {
                            continue;
                        }
                        $label = PrayerTimeService::NAMES[$key];
                        $title = "Waktunya sholat {$label}";
                        $body = "{$label} {$times[$key]} {$loc['tz_label']} untuk wilayah {$loc['name']} dan sekitarnya.";
                        if ($this->option('dry')) {
                            $this->line("{$user->name}: {$title}");
                        } else {
                            SendFcmPushJob::dispatch($user->id, $title, $body, ['category' => 'reminder_prayer', 'prayer' => $key]);
                        }
                        $sent++;
                    }
                }
            });

        $this->info("Push waktu sholat ({$utc->copy()->addHours(7)->format('H:i')} WIB): {$sent} terkirim.");

        return self::SUCCESS;
    }
}
