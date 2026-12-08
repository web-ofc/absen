<?php

namespace App\Exports;

use App\Models\Attendance;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Illuminate\Support\Carbon;

class AttendanceExport implements FromCollection, WithHeadings
{
    protected $filters;

    public function __construct($filters)
    {
        $this->filters = $filters;
        
        // Set execution time dan memory limit
        ini_set('max_execution_time', 300); // 5 menit
        ini_set('memory_limit', '1024M');
    }

    public function collection()
    {
        $query = Attendance::with(['user', 'user.karyawan.atasan', 'user.workSchedule']);
        
        // Filter berdasarkan atasan
        if (!empty($this->filters['atasan_id'])) {
            $query->whereHas('user.karyawan', function($q) {
                $q->where('atasan_id', $this->filters['atasan_id']);
            });
        }
        
        // Filter berdasarkan karyawan_id spesifik
        if (!empty($this->filters['karyawan_id'])) {
            $query->whereHas('user', function($q) {
                $q->where('karyawan_id', $this->filters['karyawan_id']);
            });
        }
        
        // Filter berdasarkan tanggal mulai
        if (!empty($this->filters['start_date'])) {
            $query->whereDate('time_in', '>=', $this->filters['start_date']);
        }
        
        // Filter berdasarkan tanggal selesai
        if (!empty($this->filters['end_date'])) {
            $query->whereDate('time_in', '<=', $this->filters['end_date']);
        }
        
        // Filter berdasarkan status
        if (!empty($this->filters['status'])) {
            if ($this->filters['status'] === 'completed') {
                $query->whereNotNull('time_out');
            } elseif ($this->filters['status'] === 'checkin_only') {
                $query->whereNull('time_out');
            }
        }
        
        // Gunakan cursor untuk memory efficiency
        $attendances = $query->orderBy('time_in', 'desc')->cursor();
        
        $data = collect();
        $no = 1;
        
        foreach ($attendances as $attendance) {
            $user = $attendance->user;
            
            // Hitung durasi
            $duration = '-';
            if ($attendance->time_in && $attendance->time_out) {
                $timeIn = Carbon::parse($attendance->time_in);
                $timeOut = Carbon::parse($attendance->time_out);
                $diff = $timeIn->diff($timeOut);

                $parts = [];
                if ($diff->d > 0) {
                    $parts[] = $diff->d . ' hari';
                }
                if ($diff->h > 0) {
                    $parts[] = $diff->h . ' jam';
                }
                if ($diff->i > 0) {
                    $parts[] = $diff->i . ' menit';
                }
                
                $duration = implode(' ', $parts);
            }
            
            // Status
            $status = $attendance->time_out ? 'Completed' : 'Check-in Only';
            
            // Schedule Info
            $scheduleInfo = '-';
            if ($user->can_anytime) {
                $scheduleInfo = 'Bebas Waktu';
            } elseif ($user->workSchedule) {
                $schedule = $user->workSchedule;
                $startTime = date('H:i', strtotime($schedule->start_time));
                $endTime = date('H:i', strtotime($schedule->end_time));
                
                $crossMidnightNote = '';
                if ($schedule->cross_midnight && $schedule->end_time_next_day > 0) {
                    $crossMidnightNote = ' (+' . $schedule->end_time_next_day . ' hari)';
                }
                
                $shiftType = $schedule->is_shift ? 'Shift' : 'Regular';
                $scheduleInfo = $schedule->name . ' (' . $shiftType . ') - ' . $startTime . ' s/d ' . $endTime . $crossMidnightNote;
            } else {
                $scheduleInfo = 'Tidak Ada Jadwal';
            }
            
            // Late Status
            $lateStatus = '-';
            if ($user->can_anytime || !$user->workSchedule || !$attendance->time_in) {
                $lateStatus = '-';
            } else {
                $schedule = $user->workSchedule;
                $timeIn = Carbon::parse($attendance->time_in);
                $scheduleDate = $timeIn->toDateString();
                $scheduleStart = Carbon::parse($scheduleDate . ' ' . $schedule->start_time, 'Asia/Jakarta');
                
                if ($timeIn->gt($scheduleStart)) {
                    $minutesLate = $timeIn->diffInMinutes($scheduleStart);
                    $hours = floor($minutesLate / 60);
                    $minutes = $minutesLate % 60;
                    
                    $lateText = [];
                    if ($hours > 0) {
                        $lateText[] = $hours . ' jam';
                    }
                    if ($minutes > 0) {
                        $lateText[] = $minutes . ' menit';
                    }
                    
                    $lateStatus = 'Terlambat ' . implode(' ', $lateText);
                } elseif ($timeIn->lt($scheduleStart)) {
                    $lateStatus = 'Lebih Awal';
                } else {
                    $lateStatus = 'Tepat Waktu';
                }
            }
            
            $data->push([
                $no++,
                $user->name ?? '-',
                $user->karyawan->atasan->nama_lengkap ?? '-',
                $attendance->time_in ? Carbon::parse($attendance->time_in)->format('d/m/Y') : '-',
                $attendance->time_in ? Carbon::parse($attendance->time_in)->format('H:i:s') : '-',
                $attendance->time_out ? Carbon::parse($attendance->time_out)->format('H:i:s') : '-',
                $duration,
                $status,
                $scheduleInfo,
                $lateStatus,
                $attendance->note_late ?? '-', // ✅ TAMBAH INI
            ]);
        }
        
        return $data;
    }

    public function headings(): array
    {
        return [
            'No',
            'User',
            'Atasan',
            'Tanggal',
            'Check In',
            'Check Out',
            'Durasi',
            'Status',
            'Jadwal Kerja',
            'Status Keterlambatan',
            'Note Late'
        ];
    }
}