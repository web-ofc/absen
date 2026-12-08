<?php

namespace App\Services;

use App\Models\PeriodeCuti;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class PeriodeCutiService
{
    private const TIMEZONE = 'Asia/Jakarta';

    /**
     * Pastikan periode cuti tahun berjalan selalu tersedia, dan mulai 1 Juli
     * otomatis membuat periode tahun berikutnya (Y+1 - Y+2) agar dashboard
     * langsung bergeser tanpa input manual HR.
     *
     * @return array<int, PeriodeCuti> Periode yang baru dibuat pada pemanggilan ini
     */
    public function ensurePeriodsExist(?Carbon $now = null, bool $force = false): array
    {
        $now = $this->resolveNow($now);
        $cacheKey = 'cuti_periods_synced_' . $now->format('Y_m_d');

        if (!$force && Cache::has($cacheKey)) {
            return [];
        }

        $created = [];
        $currentYear = (int) $now->year;

        // 1. Pastikan periode tahun berjalan ada (Y - Y+1)
        $activeCreated = $this->ensurePeriodForYear($currentYear);
        if ($activeCreated) {
            $created[] = $activeCreated;
        }

        // 2. Mulai 1 Juli (bulan >= 7), saat periode tahun lalu (Y-1) expired pada 30 Juni,
        //    otomatis buat periode tahun depan (Y+1 - Y+2)
        if ($now->month >= 7) {
            $nextCreated = $this->ensurePeriodForYear($currentYear + 1);
            if ($nextCreated) {
                $created[] = $nextCreated;
            }
        }

        if (!$force) {
            Cache::put($cacheKey, true, now()->addHours(12));
        }

        return $created;
    }

    /**
     * Pastikan periode untuk tahun awal tertentu ada di tabel periode_cutis.
     * Mengembalikan model jika baru dibuat, null jika sudah ada.
     */
    public function ensurePeriodForYear(int $startYear): ?PeriodeCuti
    {
        $existing = $this->getPeriodByYear($startYear);
        if ($existing) {
            return null;
        }

        $label = $startYear . ' - ' . ($startYear + 1);
        $startDate = Carbon::create($startYear, 1, 1, 0, 0, 0, self::TIMEZONE)->format('Y-m-d');
        $endDate = Carbon::create($startYear + 1, 6, 30, 0, 0, 0, self::TIMEZONE)->format('Y-m-d');

        $periode = PeriodeCuti::firstOrCreate(
            ['periode_tahun' => $label],
            [
                'expired_cuti_start' => $startDate,
                'expired_cuti_end' => $endDate,
            ]
        );

        if ($periode->wasRecentlyCreated) {
            Log::info("Auto-created periode cuti: {$label} ({$startDate} s/d {$endDate})");
            return $periode;
        }

        return null;
    }

    /**
     * Cari periode berdasarkan tahun awal (YYYY dari format "YYYY - YYYY").
     */
    public function getPeriodByYear(int $startYear): ?PeriodeCuti
    {
        return PeriodeCuti::whereRaw(
            "CAST(SUBSTRING_INDEX(periode_tahun, ' - ', 1) AS UNSIGNED) = ?",
            [$startYear]
        )->first();
    }

    /**
     * Periode aktif pada tahun berjalan (Y - Y+1).
     */
    public function getActivePeriod(?Carbon $now = null): ?PeriodeCuti
    {
        $now = $this->resolveNow($now);
        $this->ensurePeriodsExist($now);

        $period = $this->getPeriodByYear((int) $now->year);
        if ($period) {
            return $period;
        }

        // Fallback aman: periode terakhir yang sudah mulai berlaku
        return PeriodeCuti::where('expired_cuti_start', '<=', $now->toDateString())
            ->orderByRaw("CAST(SUBSTRING_INDEX(periode_tahun, ' - ', 1) AS UNSIGNED) DESC")
            ->first();
    }

    /**
     * Periode rollover (Y-1 - Y) yang masih aktif (belum lewat expired_cuti_end, yaitu 30 Juni).
     * Mengembalikan null pada Juli - Desember.
     */
    public function getRolloverPeriod(?Carbon $now = null): ?PeriodeCuti
    {
        $now = $this->resolveNow($now);
        $prevPeriod = $this->getPeriodByYear((int) $now->year - 1);

        if (!$prevPeriod || !$prevPeriod->expired_cuti_end) {
            return null;
        }

        if ($now->toDateString() <= Carbon::parse($prevPeriod->expired_cuti_end)->toDateString()) {
            return $prevPeriod;
        }

        return null;
    }

    /**
     * Periode mendatang (Y+1 - Y+2) yang dibuat otomatis mulai 1 Juli.
     */
    public function getUpcomingPeriod(?Carbon $now = null): ?PeriodeCuti
    {
        $now = $this->resolveNow($now);
        $this->ensurePeriodsExist($now);

        return $this->getPeriodByYear((int) $now->year + 1);
    }

    /**
     * Ambil tahun awal integer dari object/model PeriodeCuti.
     */
    public function extractStartYear(object $periode): int
    {
        return (int) trim(explode('-', (string) $periode->periode_tahun)[0]);
    }

    private function resolveNow(?Carbon $now): Carbon
    {
        return $now ? $now->copy()->timezone(self::TIMEZONE) : Carbon::now(self::TIMEZONE);
    }
}
