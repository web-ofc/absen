<?php

namespace Tests\Unit;

use App\Services\CutiMinusToUnpaidService as S;
use PHPUnit\Framework\TestCase;

/** Saldo minus → cuti paling akhir diubah jadi Unpaid Leave secukupnya. */
class CutiMinusToUnpaidTest extends TestCase
{
    private function item(int $id, string $start, string $end, bool $half = false): array
    {
        return ['id' => $id, 'start' => $start, 'end' => $end, 'half' => $half, 'kategori' => $half ? 'Cuti Setengah Hari' : 'Cuti Tahunan'];
    }

    public function test_minus_pas_satu_pengajuan_penuh(): void
    {
        $p = S::planRows([$this->item(9, '2026-12-28', '2026-12-29'), $this->item(5, '2026-12-01', '2026-12-03')], 2);

        $this->assertSame(2.0, $p['converted']);
        $this->assertCount(1, $p['changes']);
        $this->assertSame(['2026-12-28', '2026-12-29', null], [$p['changes'][0]['unpaid_from'], $p['changes'][0]['unpaid_to'], $p['changes'][0]['split_half_date']]);
    }

    public function test_minus_satu_setengah_dari_cuti_tiga_hari_dipecah(): void
    {
        // Cuti 1–3 Des, minus 1,5: 3 Des jadi Unpaid penuh, 2 Des dipecah ½ + ½, 1 Des tetap cuti
        $p = S::planRows([$this->item(5, '2026-12-01', '2026-12-03')], 1.5);
        $c = $p['changes'][0];

        $this->assertSame(1.5, $p['converted']);
        $this->assertSame('2026-12-03', $c['unpaid_from']);
        $this->assertSame('2026-12-03', $c['unpaid_to']);
        $this->assertSame('2026-12-02', $c['split_half_date']);
        $this->assertSame(1.5, $c['unpaid_days']);
    }

    public function test_melewati_beberapa_pengajuan_dari_yang_paling_akhir(): void
    {
        $items = [
            $this->item(9, '2026-12-17', '2026-12-17', true),   // 0,5
            $this->item(8, '2026-12-08', '2026-12-08'),         // 1
            $this->item(7, '2026-12-01', '2026-12-02'),         // 2
        ];
        $p = S::planRows($items, 2.5);

        $this->assertSame(2.5, $p['converted']);
        $this->assertSame([9, 8, 7], array_column($p['changes'], 'id'));
        // Pengajuan 7: cukup 1 hari terakhir (2 Des)
        $this->assertSame(['2026-12-02', '2026-12-02', 1.0], [$p['changes'][2]['unpaid_from'], $p['changes'][2]['unpaid_to'], $p['changes'][2]['unpaid_days']]);
    }

    public function test_cuti_setengah_hari_beberapa_tanggal_hanya_sebagian(): void
    {
        $p = S::planRows([$this->item(4, '2026-12-14', '2026-12-17', true)], 1); // 4 × 0,5 = 2, butuh 1

        $this->assertSame(['2026-12-16', '2026-12-17', null], [$p['changes'][0]['unpaid_from'], $p['changes'][0]['unpaid_to'], $p['changes'][0]['split_half_date']]);
    }

    public function test_minus_dibulatkan_ke_setengah_hari_dan_cuti_tidak_cukup(): void
    {
        $p = S::planRows([$this->item(3, '2026-12-01', '2026-12-01')], 1.25);
        $this->assertSame(1.5, $p['target']);
        $this->assertSame(1.0, $p['converted']); // hanya ada 1 hari cuti disetujui

        $this->assertSame(0.0, S::planRows([], 2)['converted']);
    }
}
