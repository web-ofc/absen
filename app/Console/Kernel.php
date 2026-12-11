<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Otomatis cek & buat periode cuti baru (termasuk auto-create tahun berikutnya tiap 1 Juli)
        $schedule->command('cuti:sync-periode')->dailyAt('00:05')->timezone('Asia/Jakarta');

        // Push tepat saat masuk waktu sholat, sesuai lokasi karyawan (butuh cron `schedule:run` tiap menit)
        $schedule->command('prayer:remind')->everyMinute()->withoutOverlapping();

        // Push pengingat absen masuk (10 menit sebelum jam masuk) & pulang (5 menit sebelum perkiraan pulang)
        $schedule->command('attendance:remind')->everyMinute()->withoutOverlapping();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');

        require base_path('routes/console.php');
    }
}
