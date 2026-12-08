<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\DailyLog;
use App\Models\Karyawan;
use Illuminate\Http\Request;
use App\Models\PengajuanCuti;
use Yajra\DataTables\DataTables;
use Illuminate\Support\Facades\DB;

class DashboardAtasanController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        $karyawan = Karyawan::where('id', $user->karyawan_id)->first();
        
        if (!$karyawan) {
            return redirect()->back()->with('error', 'Data karyawan tidak ditemukan');
        }
        
        $filter = $request->input('filter', '7_days');
        $startDate = $this->getStartDate($filter);
        
        $bawahanIds = $karyawan->bawahan()->pluck('id')->toArray();

        $queryCuti = PengajuanCuti::whereIn('karyawan_id', $bawahanIds)
                                 ->where('atasan_id', $karyawan->id);
        
        if ($startDate) {
            $queryCuti->where('created_at', '>=', $startDate);
        }
        
        $totalPengajuan = $queryCuti->count();
        $totalPending = (clone $queryCuti)->where('status', 'pending')->count();
        $totalApproved = (clone $queryCuti)->where('status', 'approved')->count();
        $totalRejected = (clone $queryCuti)->where('status', 'reject')->count();

        return view('dashboard.dashboard-atasan.index', compact(
            'totalPengajuan',
            'totalPending',
            'totalApproved',
            'totalRejected',
            'filter'
        ));
    }
    
    /**
     * Method untuk DataTables Server-Side
     */
  public function getDailyLogs(Request $request)
{
    $user = auth()->user();
    $karyawan = Karyawan::where('id', $user->karyawan_id)->first();
    
    if (!$karyawan) {
        return response()->json(['error' => 'Data karyawan tidak ditemukan'], 404);
    }
    
    // Ambil ID semua bawahan
    $bawahanIds = $karyawan->bawahan()->pluck('id')->toArray();
    
    // Filter periode
    $dayFilter = $request->input('day_filter', 'today');
    $logStartDate = $this->getStartDate($dayFilter);
    $today = Carbon::now()->endOfDay();
    
    $query = DB::table('v_daily_attendance_log as log')
    ->whereIn('log.karyawan_id', $bawahanIds)
    ->whereBetween('log.tanggal', [
        $logStartDate->format('Y-m-d'),
        $today->format('Y-m-d')
    ])
    ->leftJoin('attendances as a', function($join) {
        $join->whereColumn('a.id', '=', 'log.reference_id')
             ->where('log.tipe_log', '=', 'attendance')
             ->whereRaw('DATE(a.time_in) = log.tanggal');
    })
    ->leftJoin('users as u', 'log.karyawan_id', '=', 'u.karyawan_id')
    // ✅ JOIN work_schedules tetap ada
    ->leftJoin('work_schedules as ws', 'u.work_schedule_id', '=', 'ws.id')
    // ✅ JOIN schedule_overrides tambahan
    ->leftJoin('schedule_overrides as so', function($join) {
        $join->on('so.work_schedule_id', '=', 'u.work_schedule_id')
             ->whereRaw('log.tanggal >= so.start_date')
             ->whereRaw('log.tanggal <= so.end_date');
    })
    ->select(
        'log.karyawan_id',
        'log.nik',
        'log.nama_lengkap',
        'log.tanggal',
        'log.tipe_log',
        'log.reference_id',
        'log.status_kehadiran',
        'log.keterangan',
        'log.created_at',
        'a.time_in',
        'a.time_out',
        'u.can_anytime',
        'u.work_schedule_id',
        'ws.start_time',
        'ws.end_time',
        'ws.name as schedule_name',
        'so.override_start_time',
        'so.override_end_time',
        'so.reason as override_reason'
    )
    ->orderBy('log.tanggal', 'desc');
    return DataTables::of($query)
        ->addColumn('avatar', function($log) {
            $initial = substr($log->nama_lengkap, 0, 1);
            return '<div class="symbol symbol-35px me-3">
                        <div class="symbol-label fs-2 fw-semibold bg-light-primary text-primary">' . strtoupper($initial) . '</div>
                    </div>';
        })
        ->addColumn('nama_tanggal', function($log) {
            $tanggal = Carbon::parse($log->tanggal)->format('d M Y');
            
            // Badge schedule type dengan jam kerja
            $scheduleBadge = '';
            if ($log->can_anytime) {
                $scheduleBadge = '<span class="badge badge-success badge-sm mt-1">
                                    <i class="ki-duotone ki-time fs-7 me-1">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                    Flexible Schedule
                                  </span>';
            } elseif ($log->schedule_name && $log->start_time) {
                // ✅ Pakai override jika ada
                $startTime = Carbon::parse($log->override_start_time ?? $log->start_time)->format('H:i');
                $endTime = Carbon::parse($log->override_end_time ?? $log->end_time)->format('H:i');
                $displayName = $log->override_reason ?? $log->schedule_name;
                $badgeColor = $log->override_reason ? 'badge-warning' : 'badge-primary';
                $badgeColorLight = $log->override_reason ? 'badge-light-warning' : 'badge-light-primary';

                $scheduleBadge = '<span class="badge ' . $badgeColor . ' badge-sm mt-1">
                                    <i class="ki-duotone ki-calendar fs-7 me-1">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                    ' . e($displayName) . '
                                </span>
                                <span class="badge ' . $badgeColorLight . ' badge-sm mt-1">
                                    <i class="ki-duotone ki-time fs-7 me-1">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                    ' . $startTime . ' - ' . $endTime . '
                                </span>';
            } else {
                $scheduleBadge = '<span class="badge badge-secondary badge-sm mt-1">No Schedule</span>';
            }
            
            return '<div class="d-flex flex-column">
                        <a href="#" class="text-gray-900 fw-bold fs-6">' . e($log->nama_lengkap) . '</a>
                        <span class="text-muted fw-semibold fs-7">' . $tanggal . '</span>
                        <div class="d-flex gap-1 flex-wrap mt-1">' . $scheduleBadge . '</div>
                    </div>';
        })
        ->addColumn('status_badge', function($log) {
            $badgeClass = 'badge-light';
            
            if ($log->tipe_log == 'attendance' && str_contains($log->status_kehadiran, 'Hadir')) {
                $badgeClass = 'badge-light-success';
            } elseif ($log->tipe_log == 'cuti' || str_contains($log->status_kehadiran, 'Sakit')) {
                $badgeClass = 'badge-light-danger';
            } elseif ($log->tipe_log == 'wfh') {
                $badgeClass = 'badge-light-info';
            }
            
            return '<span class="badge ' . $badgeClass . ' fw-bold p-2">' . e($log->status_kehadiran) . '</span>';
        })
        // ✅ KOLOM BARU: Jam Check-In
        ->addColumn('check_in_time', function($log) {
            if ($log->tipe_log !== 'attendance' || !$log->time_in) {
                return '<span class="text-muted fs-7">-</span>';
            }
            
            $timeIn = Carbon::parse($log->time_in)->format('H:i:s');
            
            return '<div class="d-flex flex-column">
                        <span class="text-gray-800 fw-bold fs-8 ">' . $timeIn . '</span>
                    </div>';
        })
        ->addColumn('late_status', function($log) {
            if ($log->tipe_log !== 'attendance' || !$log->time_in) {
                return '<span class="text-muted fs-8">-</span>';
            }
            
            if ($log->can_anytime || !$log->start_time) {
                return '<span class="badge badge-light-info fs-8 my-2">Flexible</span>';
            }
            
            $timeIn = Carbon::parse($log->time_in);
            $scheduleDate = $timeIn->toDateString();

            // ✅ Pakai override jika ada, fallback ke start_time asli
            $effectiveStartTime = $log->override_start_time ?? $log->start_time;
            $scheduleStart = Carbon::parse($scheduleDate . ' ' . $effectiveStartTime, 'Asia/Jakarta');
            
            if ($timeIn->gt($scheduleStart)) {
                $minutesLate = $timeIn->diffInMinutes($scheduleStart);
                $hours = floor($minutesLate / 60);
                $minutes = $minutesLate % 60;
                
                $lateText = '';
                if ($hours > 0) $lateText .= $hours . ' jam ';
                if ($minutes > 0) $lateText .= $minutes . ' menit';
                
                return '<span class="badge badge-light-danger fs-8">Terlambat ' . trim($lateText) . '</span>';
            } elseif ($timeIn->lt($scheduleStart)) {
                return '<span class="badge badge-light-success fs-8">Lebih Awal</span>';
            } else {
                return '<span class="badge badge-light-success fs-8 my-2">Tepat Waktu</span>';
            }
        })
        ->filter(function ($query) use ($request) {
            if ($request->has('search') && $request->search['value'] != '') {
                $search = $request->search['value'];
                $query->where('log.nama_lengkap', 'like', "%{$search}%");
            }
        })
        ->rawColumns(['avatar', 'nama_tanggal', 'status_badge', 'check_in_time', 'late_status'])
        ->make(true);
}

    /**
     * Method untuk DataTables Server-Side - Karyawan Alpha (Tidak Hadir)
     */
  public function getDailyLogsAlpha(Request $request)
{
    $user = auth()->user();
    
    // Hanya hari ini
    $today = Carbon::now()->format('Y-m-d');
    
    // ✅ Tentukan karyawan mana yang akan dicek berdasarkan role
    if ($user->role === 'admin') {
        // Admin: Ambil SEMUA karyawan dengan info user & schedule
        $karyawanList = Karyawan::select('karyawans.id', 'karyawans.nama_lengkap')
            ->leftJoin('users', 'users.karyawan_id', '=', 'karyawans.id')
            ->leftJoin('work_schedules', 'users.work_schedule_id', '=', 'work_schedules.id')
            ->addSelect([
                'users.can_anytime',
                'work_schedules.name as schedule_name',
                'work_schedules.start_time',
                'work_schedules.end_time'
            ])
            ->get();
    } else {
        // Atasan: Ambil hanya bawahan dengan info user & schedule
        $karyawan = Karyawan::where('id', $user->karyawan_id)->first();
        
        if (!$karyawan) {
            return response()->json(['error' => 'Data karyawan tidak ditemukan'], 404);
        }
        
        $bawahanIds = $karyawan->bawahan()->pluck('id')->toArray();
        $karyawanList = Karyawan::select('karyawans.id', 'karyawans.nama_lengkap')
            ->leftJoin('users', 'users.karyawan_id', '=', 'karyawans.id')
            ->leftJoin('work_schedules', 'users.work_schedule_id', '=', 'work_schedules.id')
            ->addSelect([
                'users.can_anytime',
                'work_schedules.name as schedule_name',
                'work_schedules.start_time',
                'work_schedules.end_time'
            ])
            ->whereIn('karyawans.id', $bawahanIds)
            ->get();
    }
    
    // Build data alpha
    $alphaData = [];
    
    foreach ($karyawanList as $kary) {
        // Cek apakah ada attendance
        $hasAttendance = DB::table('attendances as a')
            ->join('users as u', 'a.user_id', '=', 'u.id')
            ->where('u.karyawan_id', $kary->id)
            ->whereDate('a.time_in', $today)
            ->exists();
        
        if ($hasAttendance) continue;
        
        // Cek apakah ada cuti
        $hasCuti = DB::table('pengajuan_cutis')
            ->where('karyawan_id', $kary->id)
            ->where('status', 'approved')
            ->where('start_date', '<=', $today)
            ->where('end_date', '>=', $today)
            ->exists();
        
        if ($hasCuti) continue;
        
        // Cek apakah ada sakit
        $hasSakit = DB::table('pengajuan_sakits')
            ->where('karyawan_id', $kary->id)
            ->where('status', 'approved')
            ->where('start_date', '<=', $today)
            ->where('end_date', '>=', $today)
            ->exists();
        
        if ($hasSakit) continue;
        
        // Cek apakah ada WFH
        $hasWFH = DB::table('pengajuan_work_from_homes')
            ->where('karyawan_id', $kary->id)
            ->where('date', $today)
            ->exists();
        
        if ($hasWFH) continue;
        
        // Jika tidak ada semua, berarti alpha
        $alphaData[] = [
            'karyawan_id' => $kary->id,
            'nama_lengkap' => $kary->nama_lengkap,
            'tanggal' => $today,
            'can_anytime' => $kary->can_anytime,
            'schedule_name' => $kary->schedule_name,
            'start_time' => $kary->start_time,
            'end_time' => $kary->end_time,
        ];
    }
    
    // Convert ke collection untuk DataTables
    $collection = collect($alphaData);
    
    // Filter search
    if ($request->has('search') && $request->search['value'] != '') {
        $search = $request->search['value'];
        $collection = $collection->filter(function($item) use ($search) {
            return stripos($item['nama_lengkap'], $search) !== false;
        });
    }
    
    // Sort by name asc
    $collection = $collection->sortBy('nama_lengkap')->values();
    
    // Pagination
    $page = $request->input('start', 0) / $request->input('length', 10);
    $perPage = $request->input('length', 10);
    $total = $collection->count();
    
    $paginatedData = $collection->slice($page * $perPage, $perPage)->values();
    
    return response()->json([
        'draw' => intval($request->input('draw')),
        'recordsTotal' => $total,
        'recordsFiltered' => $total,
        'data' => $paginatedData->map(function($row) {
            // Avatar dengan initial saja
            $initial = substr($row['nama_lengkap'], 0, 1);
            $avatar = '<div class="symbol symbol-35px me-3">
                        <div class="symbol-label fs-2 fw-semibold bg-light-danger text-danger">' . strtoupper($initial) . '</div>
                    </div>';
            
            // ✅ Badge schedule type dengan jam kerja
            $scheduleBadge = '';
            if ($row['can_anytime']) {
                $scheduleBadge = '<span class="badge badge-success badge-sm mt-1">
                                    Flexible Schedule
                                  </span>';
            } elseif ($row['schedule_name'] && $row['start_time']) {
                // Format jam kerja
                $startTime = Carbon::parse($row['start_time'])->format('H:i');
                $endTime = $row['end_time'] ? Carbon::parse($row['end_time'])->format('H:i') : '-';
                
                $scheduleBadge = '<span class="badge badge-primary badge-sm mt-1">
                                    <i class="ki-duotone ki-calendar fs-7 me-1">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                    ' . e($row['schedule_name']) . '
                                  </span>
                                  <span class="badge badge-light-primary badge-sm mt-1">
                                    <i class="ki-duotone ki-time fs-7 me-1">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                    ' . $startTime . ' - ' . $endTime . '
                                  </span>';
            } else {
                $scheduleBadge = '<span class="badge badge-secondary badge-sm mt-1">No Schedule</span>';
            }
            
            // Nama & Tanggal
            $tanggal = \Carbon\Carbon::parse($row['tanggal'])->format('d M Y');
            $nama_tanggal = '<div class="d-flex flex-column">
                        <a href="#" class="text-gray-900 fw-bold fs-6">' . e($row['nama_lengkap']) . '</a>
                        <span class="text-muted fw-semibold fs-7">' . $tanggal . '</span>
                        <div class="d-flex gap-1 flex-wrap mt-1">' . $scheduleBadge . '</div>
                    </div>';
            
            // Badge
            $status_badge = '<span class="badge badge-light-danger fw-bold p-2">Belum Checkin</span>';
            
            return [
                'avatar' => $avatar,
                'nama_tanggal' => $nama_tanggal,
                'status_badge' => $status_badge
            ];
        })
    ]);
}
    
    
    /**
     * Hitung start date berdasarkan filter
     */
        private function getStartDate($filter)
    {
        switch ($filter) {
            case 'today':
                return Carbon::now()->startOfDay(); // Hari ini jam 00:00:00
            case '1_day':
                return Carbon::now()->subDay()->startOfDay(); // Kemarin jam 00:00:00
            case '7_days':
                return Carbon::now()->subDays(7)->startOfDay(); // 7 hari lalu jam 00:00:00
            case '1_month':
                return Carbon::now()->subMonth()->startOfDay(); // 1 bulan lalu jam 00:00:00
            case '2_months':
                return Carbon::now()->subMonths(2)->startOfDay();
            case '3_months':
                return Carbon::now()->subMonths(3)->startOfDay();
            default:
                return Carbon::now()->startOfDay(); // Default = hari ini
        }
    }
}
