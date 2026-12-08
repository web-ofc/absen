<?php

namespace App\Exports;

use App\Models\TaskListProgress;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class TaskListProgressExport implements FromQuery, WithHeadings, WithMapping, WithStyles, ShouldAutoSize
{
    protected $startDate;
    protected $endDate;
    protected $type;
    
    public function __construct($startDate, $endDate, $type = 'my_tasks')
    {
        $this->startDate = Carbon::parse($startDate)->startOfDay()->format('Y-m-d');
        $this->endDate = Carbon::parse($endDate)->endOfDay()->format('Y-m-d');
        $this->type = $type;
    }
    
    public function query()
    {
        $user = Auth::user();
        $isAdmin = $user->role === 'admin';
        
        $query = TaskListProgress::query()
            ->with([
                'karyawan:id,nama_lengkap,nik',
                'ccKaryawan:id,nama_lengkap,nik',
                'atasan:id,nama_lengkap,nik'
            ])
            // Filter berdasarkan approved_at (date only)
            ->whereDate('approved_at', '>=', $this->startDate)
            ->whereDate('approved_at', '<=', $this->endDate);
        
        // Filter berdasarkan tipe export
        if ($this->type === 'pending_approval') {
            $query->where(function($q) use ($user) {
                $q->where('atasan_id', $user->karyawan_id)
                  ->orWhereHas('ccKaryawan', function($subQ) use ($user) {
                      $subQ->where('atasan_id', $user->karyawan_id);
                  });
            });
        } else {
            if (!$isAdmin && $user->karyawan) {
                $query->where(function($q) use ($user) {
                    $q->where('karyawan_id', $user->karyawan_id)
                      ->orWhere('cc_karyawan_id', $user->karyawan_id);
                });
            }
        }
        
        return $query->orderBy('approved_at', 'desc');
    }
    
    public function headings(): array
    {
        return [
            'No',
            'Karyawan',
            'NIK Karyawan',
            'Atasan',
            'CC Karyawan',
            'Company',
            'Tanggal Pengajuan',
            'Task Pending',
            'Status',
            'Approved At',
        ];
    }
    
    public function map($task): array
    {
        static $no = 0;
        $no++;
        
        return [
            $no,
            $task->karyawan ? $task->karyawan->nama_lengkap : '-',
            $task->karyawan ? $task->karyawan->nik : '-',
            $task->atasan ? $task->atasan->nama_lengkap . ' (' . $task->atasan->nik . ')' : '-',
            $task->ccKaryawan ? $task->ccKaryawan->nama_lengkap . ' (' . $task->ccKaryawan->nik . ')' : '-',
            $task->company ?? '-',
            $this->formatDate($task->date_pengajuan),
            $task->task_list_pending ?? '-',
            $task->status === 'approved' ? 'Approved' : 'Pending',
            $this->formatDate($task->approved_at),
        ];
    }
    
    private function formatDate($date)
    {
        if (!$date) return '-';
        
        try {
            return Carbon::parse($date)->format('d/m/Y');
        } catch (\Exception $e) {
            return '-';
        }
    }
    
    public function styles(Worksheet $sheet)
    {
        $sheet->getStyle('A1:J1')->applyFromArray([
            'font' => [
                'bold' => true,
                'color' => ['rgb' => 'FFFFFF'],
            ],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '4472C4'],
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => '000000'],
                ],
            ],
        ]);
        
        $highestRow = $sheet->getHighestRow();
        $sheet->getStyle('A1:J' . $highestRow)->applyFromArray([
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color' => ['rgb' => 'CCCCCC'],
                ],
            ],
        ]);
        
        return [];
    }
}