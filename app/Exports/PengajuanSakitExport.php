<?php

namespace App\Exports;

use App\Models\PengajuanSakit;
use Illuminate\Contracts\Queue\ShouldQueue;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use Carbon\Carbon;

class PengajuanSakitExport implements
    FromQuery,
    WithHeadings,
    WithMapping,
    WithStyles,
    WithColumnWidths,
    WithTitle,
    ShouldAutoSize
{
    protected array $filters;
    protected int $rowNumber = 0;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function query()
    {
        $query = PengajuanSakit::query()
            ->with([
                'karyawan:id,nama_lengkap,nik',
                'atasan:id,nama_lengkap',
                'createdBy:id,name',
                'updatedBy:id,name',
            ])
            ->select([
                'id', 'karyawan_id', 'atasan_id',
                'start_date', 'end_date', 'status',
                'approved_at', 'catatan_approval',
                'upload', 'tanggal_terima_fisik',
                'created_by_id', 'updated_by_id',
                'created_at', 'updated_at',
            ]);

        // Filter karyawan
        if (!empty($this->filters['karyawan_id'])) {
            $query->where('karyawan_id', $this->filters['karyawan_id']);
        }

        // Filter status
        if (!empty($this->filters['status'])) {
            $query->where('status', $this->filters['status']);
        }

        // Filter atasan
        if (!empty($this->filters['atasan_id'])) {
            $query->where('atasan_id', $this->filters['atasan_id']);
        }

        // Filter tanggal
        if (!empty($this->filters['start_date'])) {
            $query->whereDate('start_date', '>=', $this->filters['start_date']);
        }

        if (!empty($this->filters['end_date'])) {
            $query->whereDate('end_date', '<=', $this->filters['end_date']);
        }

        // Filter dokumen
        if (isset($this->filters['has_upload']) && $this->filters['has_upload'] !== '') {
            if ($this->filters['has_upload'] == '1') {
                $query->whereNotNull('upload');
            } else {
                $query->whereNull('upload');
            }
        }

        // Filter terima fisik
        if (isset($this->filters['has_terima_fisik']) && $this->filters['has_terima_fisik'] !== '') {
            if ($this->filters['has_terima_fisik'] == '1') {
                $query->whereNotNull('tanggal_terima_fisik');
            } else {
                $query->whereNull('tanggal_terima_fisik');
            }
        }

        return $query->orderByRaw("
            CASE
                WHEN status = 'pending'  THEN 1
                WHEN status = 'approved' THEN 2
                WHEN status = 'rejected' THEN 3
                ELSE 4
            END
        ")->orderBy('created_at', 'desc');
    }

    public function headings(): array
    {
        return [
            'No',
            'NIK',
            'Nama Karyawan',
            'Nama Atasan',
            'Tanggal Mulai',
            'Tanggal Selesai',
            'Durasi (Hari)',
            'Status',
            'Tanggal Approval',
            'Catatan Approval',
            'Dokumen',
            'Tanggal Terima Fisik',
            'Dibuat Oleh',
            'Diupdate Oleh',
            'Dibuat Pada',
            'Diupdate Pada',
        ];
    }

    public function map($row): array
    {
        $this->rowNumber++;

        $durasi = Carbon::parse($row->start_date)
            ->diffInDays(Carbon::parse($row->end_date)) + 1;

        $statusLabel = [
            'pending'  => 'Pending',
            'approved' => 'Approved',
            'rejected' => 'Rejected',
        ][$row->status] ?? $row->status;

        return [
            $this->rowNumber,
            $row->karyawan->nik          ?? '-',
            $row->karyawan->nama_lengkap ?? '-',
            $row->atasan->nama_lengkap   ?? '-',
            $row->start_date
                ? Carbon::parse($row->start_date)->format('d/m/Y')
                : '-',
            $row->end_date
                ? Carbon::parse($row->end_date)->format('d/m/Y')
                : '-',
            $durasi,
            $statusLabel,
            $row->approved_at
                ? Carbon::parse($row->approved_at)->format('d/m/Y H:i')
                : '-',
            $row->catatan_approval ?? '-',
            $row->upload ? url('storage/' . $row->upload) : 'Belum Upload',
            $row->tanggal_terima_fisik
                ? Carbon::parse($row->tanggal_terima_fisik)->format('d/m/Y')
                : 'Belum Diterima',
            $row->createdBy->name ?? '-',
            $row->updatedBy->name ?? '-',
            $row->created_at
                ? Carbon::parse($row->created_at)->format('d/m/Y H:i')
                : '-',
            $row->updated_at
                ? Carbon::parse($row->updated_at)->format('d/m/Y H:i')
                : '-',
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            // Header row — biru gelap, teks putih, bold, center
            1 => [
                'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF'], 'size' => 11],
                'fill' => [
                    'fillType'   => Fill::FILL_SOLID,
                    'startColor' => ['argb' => 'FF1F4E79'],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical'   => Alignment::VERTICAL_CENTER,
                ],
            ],
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 5,   // No
            'B' => 15,  // NIK
            'C' => 25,  // Nama Karyawan
            'D' => 25,  // Nama Atasan
            'E' => 15,  // Tanggal Mulai
            'F' => 15,  // Tanggal Selesai
            'G' => 14,  // Durasi
            'H' => 12,  // Status
            'I' => 20,  // Tanggal Approval
            'J' => 30,  // Catatan
            'K' => 15,  // Dokumen
            'L' => 20,  // Tanggal Terima Fisik
            'M' => 20,  // Dibuat Oleh
            'N' => 20,  // Diupdate Oleh
            'O' => 20,  // Dibuat Pada
            'P' => 20,  // Diupdate Pada
        ];
    }

    public function title(): string
    {
        return 'Pengajuan Sakit';
    }
}