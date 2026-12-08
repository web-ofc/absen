<?php

namespace App\Exports;

use App\Models\SaldoCutisView;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;

class SaldoCutiExport implements FromCollection, WithHeadings
{
    protected $periodeCutiId;
    protected $atasanId;
    protected $statusSaldo;

    public function __construct($periodeCutiId = null, $atasanId = null, $statusSaldo = null)
    {
        $this->periodeCutiId = $periodeCutiId;
        $this->atasanId = $atasanId;
        $this->statusSaldo = $statusSaldo;

        ini_set('max_execution_time', 300);
        ini_set('memory_limit', '1024M');
    }

    public function collection()
    {
        $query = SaldoCutisView::with(['karyawan', 'periodeCuti']);

        if ($this->periodeCutiId) {
            $query->where('periode_cuti_id', $this->periodeCutiId);
        }

        if ($this->statusSaldo) {
            match ($this->statusSaldo) {
                'minus' => $query->where('sisa_cuti', '<', 0),
                'habis' => $query->where('sisa_cuti', '=', 0),
                'tersedia' => $query->where('sisa_cuti', '>', 0),
                default => null,
            };
        }

        if ($this->atasanId) {
            $query->whereHas('karyawan', function ($q) {
                $q->where('atasan_id', $this->atasanId);
            });
        }

        $data = $query->orderBy('karyawan_id')->cursor();

        $result = collect();
        $no = 1;
        $fmt = fn ($val) => rtrim(rtrim(number_format((float) $val, 1, '.', ''), '0'), '.');

        foreach ($data as $row) {
            $bonus = (float) ($row->bonus_masa_kerja ?? 0);
            if ($bonus >= 2) {
                $masaKerja = '10+ Tahun';
            } elseif ($bonus >= 1) {
                $masaKerja = '5+ Tahun';
            } else {
                $masaKerja = '< 5 Tahun';
            }

            $statusPeriodeLabel = match ($row->status_periode) {
                'aktif' => 'Aktif',
                'rollover' => 'Rollover',
                'belum_aktif' => 'Belum Aktif',
                'expired' => 'Expired',
                default => (string) $row->status_periode,
            };

            $sisa = (float) $row->sisa_cuti;
            if ($row->status_periode === 'belum_aktif') {
                $statusSaldo = 'Belum Aktif';
            } elseif ($sisa < 0) {
                $statusSaldo = 'Minus (' . $fmt($sisa) . ')';
            } elseif ($sisa == 0.0) {
                $statusSaldo = 'Habis';
            } elseif ($sisa <= 3) {
                $statusSaldo = 'Terbatas';
            } else {
                $statusSaldo = 'Cukup';
            }

            $result->push([
                $no++,
                $row->karyawan->nik ?? '-',
                $row->karyawan->nama_lengkap ?? '-',
                $row->start_date_cuti ?? '-',
                $masaKerja,
                $row->periode_tahun ?? ($row->periodeCuti->periode_tahun ?? '-'),
                $statusPeriodeLabel,
                $fmt($row->jatah_tahunan),
                $fmt($row->jatah_berjalan),
                $fmt($row->additional_cuti ?? 0),
                $fmt($row->cuti_terpakai),
                $fmt($row->balance_cuti),
                $fmt($row->sisa_cuti),
                $statusSaldo,
            ]);
        }

        return $result;
    }

    public function headings(): array
    {
        return [
            'No',
            'NIK',
            'Nama Karyawan',
            'Start Date Cuti',
            'Masa Kerja',
            'Periode',
            'Status Periode',
            'Jatah Tahunan',
            'Jatah s/d Bulan Ini',
            'Additional (Bonus)',
            'Terpakai',
            'Balance HR',
            'Sisa Cuti',
            'Status Saldo',
        ];
    }
}
