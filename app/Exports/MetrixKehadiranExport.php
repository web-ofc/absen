<?php

namespace App\Exports;

use App\Models\User;
use App\Models\Attendance;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Illuminate\Support\Carbon;

class MetrixKehadiranExport implements FromCollection, WithHeadings
{
    protected $month;
    protected $year;

    public function __construct($month, $year)
    {
        $this->month = $month;
        $this->year = $year;
        
        ini_set('max_execution_time', 300);
        ini_set('memory_limit', '1024M');
    }

    public function collection()
    {
        $startDate = Carbon::create($this->year, $this->month, 1)->startOfDay();
        $endDate = Carbon::create($this->year, $this->month, 1)->endOfMonth()->endOfDay();
        $daysInMonth = $startDate->daysInMonth;
        
        // Pre-load public holidays
        $publicHolidays = \App\Models\PublicHoliday::where('is_active', true)
            ->whereBetween('date', [$startDate, $endDate])
            ->pluck('date')
            ->map(function($date) {
                return Carbon::parse($date)->format('Y-m-d');
            })
            ->toArray();
        
        $users = User::with('karyawan')->whereNotNull('karyawan_id')->cursor();
        
        // Pre-load semua data
        $userIds = User::whereNotNull('karyawan_id')->pluck('id')->toArray();
        $karyawanIds = User::whereNotNull('karyawan_id')->pluck('karyawan_id')->filter()->toArray();
        
        $attendanceData = Attendance::whereIn('user_id', $userIds)
            ->whereBetween('time_in', [$startDate, $endDate])
            ->get()
            ->groupBy(function($item) {
                return $item->user_id . '_' . Carbon::parse($item->time_in)->format('Y-m-d');
            });
        
        $sakitData = \App\Models\PengajuanSakit::whereIn('karyawan_id', $karyawanIds)
            ->where('status', 'approved')
            ->where(function($q) use ($startDate, $endDate) {
                $q->whereBetween('start_date', [$startDate, $endDate])
                  ->orWhereBetween('end_date', [$startDate, $endDate])
                  ->orWhere(function($q2) use ($startDate, $endDate) {
                      $q2->where('start_date', '<=', $startDate)
                         ->where('end_date', '>=', $endDate);
                  });
            })
            ->get()
            ->groupBy('karyawan_id');
        
        $cutiData = \App\Models\PengajuanCuti::whereIn('karyawan_id', $karyawanIds)
            ->where('status', 'approved')
            ->where(function($q) use ($startDate, $endDate) {
                $q->whereBetween('start_date', [$startDate, $endDate])
                  ->orWhereBetween('end_date', [$startDate, $endDate])
                  ->orWhere(function($q2) use ($startDate, $endDate) {
                      $q2->where('start_date', '<=', $startDate)
                         ->where('end_date', '>=', $endDate);
                  });
            })
            ->with('cuti')
            ->get()
            ->groupBy('karyawan_id');
        
        $wfhData = \App\Models\PengajuanWorkFromHome::whereIn('karyawan_id', $karyawanIds)
            ->whereBetween('date', [$startDate, $endDate])
            ->get()
            ->groupBy(function($item) {
                return $item->karyawan_id . '_' . Carbon::parse($item->date)->format('Y-m-d');
            });
        
        $data = collect();
        $no = 1;
        
        foreach ($users as $user) {
            $row = [
                $no++,
                $user->karyawan->nik ?? '-',
                $user->karyawan->nama_lengkap ?? $user->name,
            ];
            
            // Pre-calculate sakit dates
            $sakitDates = [];
            if (isset($sakitData[$user->karyawan_id])) {
                foreach ($sakitData[$user->karyawan_id] as $sakit) {
                    $start = Carbon::parse($sakit->start_date)->max($startDate);
                    $end = Carbon::parse($sakit->end_date)->min($endDate);
                    $current = $start->copy();
                    while ($current->lte($end)) {
                        $sakitDates[$current->format('Y-m-d')] = true;
                        $current->addDay();
                    }
                }
            }
            
            // ✅ Pre-calculate cuti dates dengan AKUMULASI per tanggal
            $cutiFullDates = [];
            $cutiHalfDates = [];
            
            if (isset($cutiData[$user->karyawan_id])) {
                foreach ($cutiData[$user->karyawan_id] as $cuti) {
                    $isHalfDay = optional($cuti->cuti)->is_half_day == 1;
                    $start = Carbon::parse($cuti->start_date)->max($startDate);
                    $end = Carbon::parse($cuti->end_date)->min($endDate);
                    $current = $start->copy();
                    
                    while ($current->lte($end)) {
                        $dateStr = $current->format('Y-m-d');
                        
                        if ($isHalfDay) {
                            if (!isset($cutiHalfDates[$dateStr])) {
                                $cutiHalfDates[$dateStr] = 0.5;
                            } else {
                                $cutiHalfDates[$dateStr] += 0.5;
                            }
                            
                            // ✅ Jika sudah 1 hari penuh (2 x 0.5), pindahkan ke cutiFullDates
                            if ($cutiHalfDates[$dateStr] >= 1) {
                                $cutiFullDates[$dateStr] = true;
                                unset($cutiHalfDates[$dateStr]);
                            }
                        } else {
                            $cutiFullDates[$dateStr] = true;
                        }
                        $current->addDay();
                    }
                }
            }
            
            // Inisialisasi counter
            $totalHadir = 0;
            $totalMasukSaja = 0;
            $totalSakit = 0;
            $totalCutiFull = 0;
            $totalCutiHalfHadir = 0;
            $totalCutiHalfMasuk = 0;
            $totalCutiHalfAlpha = 0;
            $totalWfh = 0;
            $totalLibur = 0;
            $totalWeekendOff = 0;
            $totalAlpha = 0;
            
            // Status per tanggal dengan HIERARKI yang sama seperti getData
            for ($day = 1; $day <= $daysInMonth; $day++) {
                $date = Carbon::create($this->year, $this->month, $day);
                $dateStr = $date->format('Y-m-d');
                
                $isPublicHoliday = in_array($dateStr, $publicHolidays);
                $isWeekend = $date->isWeekend();
                $isFuture = $date->isFuture();
                
                $attendanceKey = $user->id . '_' . $dateStr;
                $attendance = $attendanceData->has($attendanceKey) ? $attendanceData->get($attendanceKey)->first() : null;
                $isSakit = isset($sakitDates[$dateStr]);
                $isCutiFull = isset($cutiFullDates[$dateStr]);
                $isCutiHalf = isset($cutiHalfDates[$dateStr]);
                $wfhKey = $user->karyawan_id . '_' . $dateStr;
                $isWfh = $wfhData->has($wfhKey);
                
                $status = '';
                
                // ✅ HIERARKI SAMA PERSIS dengan getData
                if ($isPublicHoliday) {
                    // 1. Libur Nasional (prioritas tertinggi)
                    $status = 'Libur';
                    $totalLibur++;
                } elseif ($isSakit) {
                    // 2. Sakit
                    $status = $isFuture ? 'Sakit (Mendatang)' : 'Sakit';
                    $totalSakit++;
                } elseif ($isCutiHalf) {
                    // 3. Cuti Setengah Hari
                    if ($attendance && $attendance->time_out) {
                        $status = 'Cuti ½ + Hadir';
                        $totalCutiHalfHadir++;
                    } elseif ($attendance && !$attendance->time_out) {
                        $status = 'Cuti ½ + Masuk';
                        $totalCutiHalfMasuk++;
                    } elseif ($isFuture) {
                        $status = 'Cuti ½ (Mendatang)';
                    } else {
                        $status = 'Cuti ½ + Alpha';
                        $totalCutiHalfAlpha++;
                    }
                } elseif ($isCutiFull) {
                    // 4. Cuti Full Day
                    $status = $isFuture ? 'Cuti (Mendatang)' : 'Cuti';
                    $totalCutiFull++;
                } elseif ($isWfh) {
                    // 5. WFH
                    $status = $isFuture ? 'WFH (Mendatang)' : 'WFH';
                    $totalWfh++;
                } elseif ($attendance) {
                    // 6 & 7. Hadir / Masuk Saja
                    if ($attendance->time_out) {
                        $timeIn = Carbon::parse($attendance->time_in)->format('H:i');
                        $timeOut = Carbon::parse($attendance->time_out)->format('H:i');
                        $status = "Hadir ($timeIn-$timeOut)";
                        $totalHadir++;
                    } else {
                        $timeIn = Carbon::parse($attendance->time_in)->format('H:i');
                        $status = "Masuk ($timeIn)";
                        $totalMasukSaja++;
                    }
                } elseif ($isFuture) {
                    // Tanggal mendatang
                    if ($isWeekend) {
                        $status = 'Weekend (Mendatang)';
                    } else {
                        $status = 'Mendatang';
                    }
                } elseif ($isWeekend) {
                    // ✅ 8. OFF (Sabtu-Minggu) - Prioritas di atas Alpha
                    $status = 'Off (Weekend)';
                    $totalWeekendOff++;
                } else {
                    // ✅ 9. ALPHA (Senin-Jumat tanpa kegiatan) - Prioritas paling bawah
                    $status = 'Alpha';
                    $totalAlpha++;
                }
                
                $row[] = $status;
            }
            
            // ✅ Summary columns - SAMA dengan getData
            // Masuk saja TIDAK dihitung hari kerja
            $totalHariKerja = $totalHadir + $totalSakit + $totalCutiFull + $totalWfh + 
                             $totalCutiHalfHadir + $totalCutiHalfMasuk + $totalCutiHalfAlpha;
            
            $row[] = $totalHariKerja;
            $row[] = $totalHadir;
            $row[] = $totalMasukSaja;
            $row[] = $totalSakit;
            $row[] = $totalCutiFull;
            $row[] = $totalCutiHalfHadir;
            $row[] = $totalCutiHalfMasuk;
            $row[] = $totalCutiHalfAlpha;
            $row[] = $totalWfh;
            $row[] = $totalLibur;
            $row[] = $totalWeekendOff; // ✅ TAMBAHAN: Weekend Off
            $row[] = $totalAlpha;
            
            $data->push($row);
        }
        
        return $data;
    }

    public function headings(): array
    {
        $daysInMonth = Carbon::create($this->year, $this->month, 1)->daysInMonth;
        
        $headings = ['No', 'NIK', 'Nama Karyawan'];
        
        // Tambahkan kolom tanggal
        for ($day = 1; $day <= $daysInMonth; $day++) {
            $date = Carbon::create($this->year, $this->month, $day);
            $headings[] = $date->format('d/m') . ' (' . $date->locale('id')->isoFormat('dd') . ')';
        }
        
        // ✅ Header summary SAMA dengan getData
        $headings[] = 'Total Hari Kerja';
        $headings[] = 'Hadir';
        $headings[] = 'Masuk Saja';
        $headings[] = 'Sakit';
        $headings[] = 'Cuti';
        $headings[] = 'Cuti ½ + Hadir';
        $headings[] = 'Cuti ½ + Masuk';
        $headings[] = 'Cuti ½ + Alpha';
        $headings[] = 'WFH';
        $headings[] = 'Libur';
        $headings[] = 'Off (Weekend)'; // ✅ TAMBAHAN
        $headings[] = 'Alpha';
        
        return $headings;
    }
}