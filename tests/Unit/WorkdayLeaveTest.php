<?php

namespace Tests\Unit;

use App\Models\WorkSchedule;
use App\Services\PengajuanCutiService;
use App\Services\WorkdayService;
use Carbon\Carbon;
use Tests\TestCase;

/** Cuti per hari kerja: rentang menembus hari libur & tanggal merah tanpa ikut dihitung. */
class WorkdayLeaveTest extends TestCase
{
    private const SENIN_JUMAT = [1, 2, 3, 4, 5];
    private const SENIN_SABTU = [1, 2, 3, 4, 5, 6];
    private const SETIAP_HARI = [1, 2, 3, 4, 5, 6, 7];

    private function plan(string $from, string $to, array $workDays, array $holidays = []): array
    {
        return WorkdayService::plan(Carbon::parse($from), Carbon::parse($to), $workDays, $holidays);
    }

    public function test_senin_jumat_melewati_akhir_pekan_dan_tanggal_merah(): void
    {
        // Kamis 24 Des – Selasa 29 Des 2026, 25 Des Natal
        $p = $this->plan('2026-12-24', '2026-12-29', self::SENIN_JUMAT, ['2026-12-25' => 'Hari Natal']);

        $this->assertSame(['2026-12-24', '2026-12-28', '2026-12-29'], $p['dates']);
        $this->assertSame([['2026-12-24', '2026-12-24'], ['2026-12-28', '2026-12-29']], $p['blocks']);
        $this->assertSame('Hari Natal', $p['skipped']['2026-12-25']);
        $this->assertSame('Libur Sabtu', $p['skipped']['2026-12-26']);
        $this->assertSame('Libur Minggu', $p['skipped']['2026-12-27']);
        $this->assertSame(6, $p['calendar_days']);
    }

    public function test_senin_sabtu_hanya_minggu_yang_libur(): void
    {
        $p = $this->plan('2026-12-18', '2026-12-22', self::SENIN_SABTU);

        $this->assertSame(['2026-12-18', '2026-12-19', '2026-12-21', '2026-12-22'], $p['dates']);
        $this->assertSame([['2026-12-18', '2026-12-19'], ['2026-12-21', '2026-12-22']], $p['blocks']);
        $this->assertSame(['2026-12-20' => 'Libur Minggu'], $p['skipped']);
    }

    public function test_shift_setiap_hari_hanya_tanggal_merah_yang_dilewati(): void
    {
        $p = $this->plan('2026-12-24', '2026-12-27', self::SETIAP_HARI, ['2026-12-25' => 'Hari Natal']);

        $this->assertSame([['2026-12-24', '2026-12-24'], ['2026-12-26', '2026-12-27']], $p['blocks']);
        $this->assertCount(3, $p['dates']);
    }

    public function test_rentang_hanya_hari_libur_tidak_punya_hari_efektif(): void
    {
        $p = $this->plan('2026-12-19', '2026-12-20', self::SENIN_JUMAT);

        $this->assertSame([], $p['dates']);
        $this->assertSame([], $p['blocks']);
    }

    public function test_parse_dan_label_hari_kerja(): void
    {
        $this->assertSame(self::SENIN_JUMAT, WorkSchedule::parseWorkDays(null));
        $this->assertSame(self::SETIAP_HARI, WorkSchedule::parseWorkDays('', true));
        $this->assertSame([1, 3, 6], WorkSchedule::parseWorkDays('6,1,3,9,x'));
        $this->assertSame('1,2,6', WorkSchedule::serializeWorkDays(['6', '2', '1', '2']));
        $this->assertNull(WorkSchedule::serializeWorkDays([]));
        $this->assertSame('Senin–Jumat', WorkSchedule::workDaysLabel(self::SENIN_JUMAT));
        $this->assertSame('Senin–Sabtu', WorkSchedule::workDaysLabel(self::SENIN_SABTU));
        $this->assertSame('Setiap hari', WorkSchedule::workDaysLabel(self::SETIAP_HARI));
        $this->assertSame('Senin, Rabu', WorkSchedule::workDaysLabel([1, 3]));
    }

    private function invokePrivate(string $method, array $args)
    {
        $service = app(PengajuanCutiService::class);
        $ref = new \ReflectionMethod($service, $method);
        $ref->setAccessible(true);

        return $ref->invokeArgs($service, $args);
    }

    public function test_record_alokasi_dipecah_per_blok_dengan_satu_cuti_dipakai_per_blok(): void
    {
        $dates = ['2026-12-24', '2026-12-28', '2026-12-29'];
        $records = [[
            'karyawan_id' => 5,
            'cuti_id' => 2,
            'periodecuti_id' => 10,
            'cuti_dipakai' => '3 hari dari periode 2026',
            'start_date' => '2026-12-24 00:00:00',
            'end_date' => '2026-12-29 00:00:00',
        ]];

        $rows = $this->invokePrivate('toWorkBlocks', [$records, $dates]);

        $this->assertCount(2, $rows);
        $this->assertSame(['2026-12-24', '2026-12-24', '1 hari dari periode 2026'], [$rows[0]['start_date'], $rows[0]['end_date'], $rows[0]['cuti_dipakai']]);
        $this->assertSame(['2026-12-28', '2026-12-29', '2 hari dari periode 2026'], [$rows[1]['start_date'], $rows[1]['end_date'], $rows[1]['cuti_dipakai']]);
        $this->assertSame(10, $rows[1]['periodecuti_id']);
    }

    public function test_split_rollover_menghitung_hari_efektif(): void
    {
        // Rollover tersisa 2 hari: hari efektif ke-2 adalah Senin 28 (24 Kamis, 25–27 libur)
        $dates = ['2026-12-24', '2026-12-28', '2026-12-29'];
        $start = Carbon::parse('2026-12-24');

        $this->assertSame('2026-12-28', $this->invokePrivate('nthDay', [$start, 2, $dates])->format('Y-m-d'));
        $this->assertSame('2026-12-28', $this->invokePrivate('nextDay', [Carbon::parse('2026-12-24'), $dates])->format('Y-m-d'));
        // Tanpa daftar hari efektif tetap per hari kalender (perilaku lama)
        $this->assertSame('2026-12-25', $this->invokePrivate('nthDay', [$start, 2, null])->format('Y-m-d'));
    }

    public function test_cuti_setengah_hari_dua_blok(): void
    {
        $rows = $this->invokePrivate('toWorkBlocks', [[[
            'cuti_id' => 3,
            'cuti_dipakai' => '1 hari dari periode 2026',
            'start_date' => '2026-12-24',
            'end_date' => '2026-12-28',
        ]], ['2026-12-24', '2026-12-28']]);

        $this->assertSame(['0.5 hari dari periode 2026', '0.5 hari dari periode 2026'], array_column($rows, 'cuti_dipakai'));
    }

    public function test_prioritas_hari_kerja_user_lalu_jadwal_lalu_senin_jumat(): void
    {
        $jadwalSabtu = (new WorkSchedule())->forceFill(['work_days' => '1,2,3,4,5,6', 'is_shift' => 0]);

        // Hari kerja khusus karyawan menang
        $this->assertSame([1, 2, 3, 4, 5, 6, 7], WorkdayService::resolveWorkDays('1,2,3,4,5,6,7', $jadwalSabtu));
        // Kosong → ikut jadwal
        $this->assertSame(self::SENIN_SABTU, WorkdayService::resolveWorkDays(null, $jadwalSabtu));
        $this->assertSame(self::SENIN_SABTU, WorkdayService::resolveWorkDays('', $jadwalSabtu));
        // Fleksibel tanpa jadwal → Senin–Jumat, kecuali diatur khusus
        $this->assertSame(self::SENIN_JUMAT, WorkdayService::resolveWorkDays(null, null));
        $this->assertSame(self::SENIN_SABTU, WorkdayService::resolveWorkDays('1,2,3,4,5,6', null));
    }
}
