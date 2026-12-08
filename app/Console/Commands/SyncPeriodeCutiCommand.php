<?php

namespace App\Console\Commands;

use App\Services\PeriodeCutiService;
use Carbon\Carbon;
use Illuminate\Console\Command;

class SyncPeriodeCutiCommand extends Command
{
    protected $signature = 'cuti:sync-periode {--date= : Simulasi tanggal YYYY-MM-DD (opsional)}';

    protected $description = 'Otomatis membuat periode cuti tahun berjalan dan periode tahun berikutnya mulai 1 Juli';

    public function handle(PeriodeCutiService $periodeService): int
    {
        $now = $this->option('date')
            ? Carbon::parse($this->option('date'), 'Asia/Jakarta')
            : Carbon::now('Asia/Jakarta');

        $created = $periodeService->ensurePeriodsExist($now, true);

        if (empty($created)) {
            $this->info('Semua periode cuti yang diperlukan sudah tersedia (tanggal acuan: ' . $now->format('Y-m-d') . ').');
            return self::SUCCESS;
        }

        foreach ($created as $periode) {
            $this->info("Berhasil membuat periode cuti baru: {$periode->periode_tahun} ({$periode->expired_cuti_start} s/d {$periode->expired_cuti_end})");
        }

        return self::SUCCESS;
    }
}
