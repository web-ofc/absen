<?php

namespace Tests\Unit;

use App\Models\PengajuanSakit;
use PHPUnit\Framework\TestCase;

/** Hari sakit dihitung dari hari kerja yang dicatat saat diajukan; data lama per hari kalender. */
class SakitHariKerjaTest extends TestCase
{
    public function test_pakai_hari_kerja_yang_tercatat_dan_dibatasi_bulan(): void
    {
        // Rabu 30 Des 2026 – Senin 4 Jan 2027; 1 Jan tanggal merah, 2–3 Jan akhir pekan
        $efektif = '2026-12-30,2026-12-31,2027-01-04';

        $this->assertCount(3, PengajuanSakit::datesOf($efektif, '2026-12-30', '2027-01-04'));
        $this->assertSame(['2026-12-30', '2026-12-31'], PengajuanSakit::datesOf($efektif, '2026-12-30', '2027-01-04', '2026-12-01', '2026-12-31'));
        $this->assertSame(['2027-01-04'], PengajuanSakit::datesOf($efektif, '2026-12-30', '2027-01-04', '2027-01-01', '2027-01-31'));
    }

    public function test_data_lama_tanpa_catatan_tetap_hari_kalender(): void
    {
        $this->assertCount(6, PengajuanSakit::datesOf(null, '2026-12-30', '2027-01-04'));
        $this->assertCount(4, PengajuanSakit::datesOf(null, '2026-12-30', '2027-01-04', '2027-01-01', '2027-01-31'));
        $this->assertSame(['2026-12-16'], PengajuanSakit::datesOf(null, '2026-12-16', '2026-12-16'));
    }
}
