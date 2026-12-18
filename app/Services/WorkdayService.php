<?php

namespace App\Services;

use App\Models\PublicHoliday;
use App\Models\User;
use App\Models\WorkSchedule;
use Carbon\Carbon;

/**
 * Hari efektif pengajuan (cuti/izin/sakit): tanggal di dalam rentang yang merupakan hari kerja
 * karyawan (work_schedules.work_days) dan bukan tanggal merah aktif (public_holidays).
 * Rentang boleh menembus hari libur; hari libur tidak ikut dihitung dan tidak disimpan.
 */
class WorkdayService
{
    /**
     * Hari kerja karyawan (ISO 1 = Senin ... 7 = Minggu).
     * Urutan: hari kerja khusus di user → hari kerja jadwal kerjanya → Senin–Jumat (fleksibel tanpa jadwal).
     *
     * @return list<int>
     */
    public function workDaysFor(int $karyawanId): array
    {
        $user = User::where('karyawan_id', $karyawanId)->with('workSchedule')->first();

        return self::resolveWorkDays($user?->work_days, $user?->workSchedule);
    }

    /**
     * @return list<int>
     */
    public static function resolveWorkDays(?string $userWorkDays, ?WorkSchedule $schedule): array
    {
        if (WorkSchedule::serializeWorkDays(explode(',', (string) $userWorkDays)) !== null) {
            return WorkSchedule::parseWorkDays($userWorkDays);
        }

        return $schedule ? $schedule->workDayList() : WorkSchedule::parseWorkDays(null);
    }

    /**
     * Tanggal merah aktif dalam rentang: ['Y-m-d' => 'Nama libur'].
     *
     * @return array<string, string>
     */
    public function holidaysBetween(Carbon $from, Carbon $to): array
    {
        return PublicHoliday::where('is_active', 1)
            ->whereBetween('date', [$from->format('Y-m-d'), $to->format('Y-m-d')])
            ->orderBy('date')
            ->get(['date', 'holiday_name'])
            ->mapWithKeys(fn ($h) => [Carbon::parse($h->date)->format('Y-m-d') => (string) $h->holiday_name])
            ->all();
    }

    /**
     * Rencana hari efektif untuk satu karyawan.
     */
    public function planFor(int $karyawanId, Carbon $start, Carbon $end): array
    {
        return self::plan($start, $end, $this->workDaysFor($karyawanId), $this->holidaysBetween($start, $end));
    }

    /**
     * Hitung hari efektif (tanpa DB, mudah dites).
     *
     * @param  list<int>              $workDays  ISO 1..7
     * @param  array<string, string>  $holidays  ['Y-m-d' => nama]
     * @return array{dates: list<string>, skipped: array<string, string>, blocks: list<array{0: string, 1: string}>, calendar_days: int}
     */
    public static function plan(Carbon $start, Carbon $end, array $workDays, array $holidays): array
    {
        $dates = [];
        $skipped = [];
        $cursor = $start->copy()->startOfDay();
        $last = $end->copy()->startOfDay();
        $calendarDays = 0;

        while ($cursor->lte($last)) {
            $key = $cursor->format('Y-m-d');
            $calendarDays++;
            if (isset($holidays[$key])) {
                $skipped[$key] = $holidays[$key];
            } elseif (!in_array($cursor->dayOfWeekIso, $workDays, true)) {
                $skipped[$key] = 'Libur ' . WorkSchedule::DAY_NAMES[$cursor->dayOfWeekIso];
            } else {
                $dates[] = $key;
            }
            $cursor->addDay();
        }

        return [
            'dates' => $dates,
            'skipped' => $skipped,
            'blocks' => self::blocks($dates),
            'calendar_days' => $calendarDays,
        ];
    }

    /**
     * Kelompokkan tanggal menjadi blok berurutan: [['2026-12-15','2026-12-16'], ['2026-12-19','2026-12-19']].
     *
     * @param  list<string>  $dates  urut naik, format Y-m-d
     * @return list<array{0: string, 1: string}>
     */
    public static function blocks(array $dates): array
    {
        $blocks = [];
        $blockStart = null;
        $prev = null;

        foreach ($dates as $date) {
            if ($prev !== null && Carbon::parse($prev)->addDay()->format('Y-m-d') === $date) {
                $prev = $date;
                continue;
            }
            if ($blockStart !== null) {
                $blocks[] = [$blockStart, $prev];
            }
            $blockStart = $date;
            $prev = $date;
        }

        if ($blockStart !== null) {
            $blocks[] = [$blockStart, $prev];
        }

        return $blocks;
    }
}
