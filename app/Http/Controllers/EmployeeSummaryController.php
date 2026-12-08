<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Carbon\Carbon;
use App\Models\User;
use App\Models\Karyawan;
use App\Models\Attendance;
use App\Models\PengajuanCuti;
use App\Models\PengajuanSakit;
use Illuminate\Support\Facades\DB;
use Yajra\DataTables\Facades\DataTables;



class EmployeeSummaryController extends Controller
{
         public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('manage-empolyee-summary')) {
                abort(403, 'Unauthorized action.');
            }

            return $next($request);
        });
    }
   public function index()
    {
        $isAdmin = auth()->user()->role === 'admin';
        return view('dashboard.dashboard-admin.dashboard-summary.index', compact('isAdmin'));
    }

    /**
     * Get data untuk DataTables
     */
    public function getData(Request $request)
    {
        $isAdmin = auth()->user()->role === 'admin';
        $dateRange = $this->getDateRange($request);
        $startDate = $dateRange['start'];
        $endDate = $dateRange['end'];

        // Query karyawan berdasarkan role
        if ($isAdmin) {
            // Admin: Ambil semua karyawan
            $karyawans = Karyawan::query();
        } else {
            // User: Hanya karyawan yang login
            $userKaryawanId = auth()->user()->karyawan_id;
            
            if (!$userKaryawanId) {
                return response()->json(['error' => 'Anda tidak memiliki data karyawan'], 403);
            }
            
            $karyawans = Karyawan::where('id', $userKaryawanId);
        }

        $karyawans = $karyawans->get();
        
        // 🔥 Search filter
        if ($request->filled('search_value')) {
            $search = $request->search_value;
            $karyawans = $karyawans->filter(function($karyawan) use ($search) {
                return stripos($karyawan->nama_lengkap, $search) !== false || 
                    stripos($karyawan->nik, $search) !== false;
            });
        }
        
        $karyawanIds = $karyawans->pluck('id')->toArray();
        
        // Ambil user_id dari tabel users berdasarkan karyawan_id
        $userIds = DB::table('users')
            ->whereIn('karyawan_id', $karyawanIds)
            ->pluck('id', 'karyawan_id') // key: karyawan_id, value: user_id
            ->toArray();

        // ✅ 1. Pre-load Attendance
        $attendanceData = Attendance::whereIn('user_id', array_values($userIds))
            ->whereDate('time_in', '>=', $startDate->format('Y-m-d'))
            ->whereDate('time_in', '<=', $endDate->format('Y-m-d'))
            ->get()
            ->groupBy('user_id');

        // ✅ 2. Pre-load Sakit (approved only)
        $sakitData = PengajuanSakit::whereIn('karyawan_id', $karyawanIds)
            ->where('status', 'approved')
            ->where(function($q) use ($startDate, $endDate) {
                $q->whereBetween('start_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
                ->orWhereBetween('end_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
                ->orWhere(function($q2) use ($startDate, $endDate) {
                    $q2->where('start_date', '<=', $startDate->format('Y-m-d'))
                        ->where('end_date', '>=', $endDate->format('Y-m-d'));
                });
            })
            ->get()
            ->groupBy('karyawan_id');

        // ✅ 3. Pre-load Cuti Tahunan (cuti_id 2 & 3, approved only)
        $cutiTahunanData = PengajuanCuti::whereIn('karyawan_id', $karyawanIds)
            ->whereIn('cuti_id', [2, 3])
            ->where('status', 'approved')
            ->where(function($q) use ($startDate, $endDate) {
                $q->whereBetween('start_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
                ->orWhereBetween('end_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
                ->orWhere(function($q2) use ($startDate, $endDate) {
                    $q2->where('start_date', '<=', $startDate->format('Y-m-d'))
                        ->where('end_date', '>=', $endDate->format('Y-m-d'));
                });
            })
            ->get()
            ->groupBy('karyawan_id');

        // ✅ 4. Pre-load Unpaid Leave (cuti_id 11 & 21, approved only) - HITUNG LANGSUNG
        $unpaidLeaveData = [];
        $rawUnpaidData = PengajuanCuti::whereIn('karyawan_id', $karyawanIds)
            ->whereIn('cuti_id', [11, 21]) // ✅ TAMBAH ID 21
            ->where('status', 'approved')
            ->where(function($q) use ($startDate, $endDate) {
                $q->whereBetween('start_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
                ->orWhereBetween('end_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
                ->orWhere(function($q2) use ($startDate, $endDate) {
                    $q2->where('start_date', '<=', $startDate->format('Y-m-d'))
                        ->where('end_date', '>=', $endDate->format('Y-m-d'));
                });
            })
            ->get()
            ->groupBy('karyawan_id');

        // Hitung total unpaid per karyawan (ID 11 & 21 SAMA-SAMA COUNT FULL DAY)
        foreach ($rawUnpaidData as $karyawanId => $unpaidItems) {
            $totalUnpaid = 0;
            foreach ($unpaidItems as $unpaid) {
                $start = Carbon::parse($unpaid->start_date)->max($startDate);
                $end = Carbon::parse($unpaid->end_date)->min($endDate);
                $totalUnpaid += $start->diffInDays($end) + 1; // ✅ SELALU FULL DAY (gak peduli id 11 atau 21)
            }
            $unpaidLeaveData[$karyawanId] = $totalUnpaid;
        }

        // ✅ 5. Pre-load Attendance untuk hitung telat (user dengan work_schedule) 🔥 BARU
        // ✅ 5. Pre-load Late dengan support schedule_overrides
        $lateData = [];
        $usersWithSchedule = DB::table('users')
            ->whereIn('karyawan_id', $karyawanIds)
            ->whereNotNull('work_schedule_id')
            ->where('can_anytime', false)
            ->get();

        // Pre-load semua overrides sekalian (hindari query di dalam loop)
        $allOverrides = DB::table('schedule_overrides')->get();

        foreach ($usersWithSchedule as $user) {
            $lateCount = 0;
            $userId = $user->id;
            
            if (isset($attendanceData[$userId])) {
                $schedule = DB::table('work_schedules')->find($user->work_schedule_id);
                
                foreach ($attendanceData[$userId] as $attendance) {
                    $timeIn = Carbon::parse($attendance->time_in);
                    $scheduleDate = $timeIn->toDateString();

                    // ✅ Cek override aktif untuk tanggal absen ini
                    $override = $allOverrides->first(function($o) use ($user, $scheduleDate) {
                        return $o->work_schedule_id === $user->work_schedule_id
                            && $scheduleDate >= $o->start_date
                            && $scheduleDate <= $o->end_date;
                    });

                    $effectiveStartTime = $override
                        ? $override->override_start_time
                        : $schedule->start_time;

                    $scheduleStart = Carbon::parse($scheduleDate . ' ' . $effectiveStartTime, 'Asia/Jakarta');
                    
                    if ($timeIn->gt($scheduleStart)) {
                        $lateCount++;
                    }
                }
            }
            
            $lateData[$userId] = $lateCount;
        }

        // ✅ 6. Pre-load Izin Pulang Cepat 🔥 BARU
        $izinPulcepData = Attendance::whereIn('user_id', array_values($userIds))
            ->where('status_izin_pulcep', true)
            ->whereDate('time_out', '>=', $startDate->format('Y-m-d'))
            ->whereDate('time_out', '<=', $endDate->format('Y-m-d'))
            ->get()
            ->groupBy('user_id');

        // ✅ 7. Pre-load Lupa Checkout 🔥 BARU
        $lupaCheckoutData = DB::table('v_lupa_checkout')
            ->whereIn('user_id', array_values($userIds))
            ->whereDate('tanggal_lupa', '>=', $startDate->format('Y-m-d'))
            ->whereDate('tanggal_lupa', '<=', $endDate->format('Y-m-d'))
            ->where('is_lupa_checkout', 1)
            ->get()
            ->groupBy('user_id');

        return DataTables::of($karyawans)
            ->addIndexColumn()
            ->addColumn('nama', function($karyawan) {
                return $karyawan->nama_lengkap;
            })
            ->addColumn('nik', function($karyawan) {
                return $karyawan->nik ?? '-';
            })
            ->addColumn('hadir', function($karyawan) use ($userIds, $attendanceData, $startDate, $endDate, $isAdmin) {
                $userId = $userIds[$karyawan->id] ?? null;
                
                $count = 0;
                if ($userId && isset($attendanceData[$userId])) {
                    $count = $attendanceData[$userId]->count();
                }
                
                // Build URL - ikutin pattern DeptHead
                if ($isAdmin) {
                    // Admin: Bisa lihat semua karyawan
                    $url = route('manage-attendanceadmin.index', [
                        'karyawan_id' => $karyawan->id,
                        'start_date' => $startDate->format('Y-m-d'),
                        'end_date' => $endDate->format('Y-m-d')
                    ]);
                } else {
                    // User: Lihat data sendiri
                    $url = route('manage-attendanceadmin.index', [
                        'karyawan_id' => $karyawan->id,
                        'start_date' => $startDate->format('Y-m-d'),
                        'end_date' => $endDate->format('Y-m-d')
                    ]);
                }
                
                return '
                    <div class="text-center">
                        <span class="badge badge-light-success fs-7 fw-bold mb-2">' . $count . '</span>
                        <br>
                        <a href="'.$url.'" class="btn btn-sm btn-icon btn-light-primary" title="Lihat Detail Kehadiran">
                            <i class="ki-duotone ki-eye fs-2">
                                <span class="path1"></span>
                                <span class="path2"></span>
                                <span class="path3"></span>
                            </i>
                        </a>
                    </div>
                ';
            })
            ->addColumn('sakit', function($karyawan) use ($sakitData, $startDate, $endDate, $isAdmin) {
                $totalSakit = 0;
                if (isset($sakitData[$karyawan->id])) {
                    foreach ($sakitData[$karyawan->id] as $sakit) {
                        $start = Carbon::parse($sakit->start_date)->max($startDate);
                        $end = Carbon::parse($sakit->end_date)->min($endDate);
                        $totalSakit += $start->diffInDays($end) + 1;
                    }
                }
                
                // Build URL - ikutin pattern DeptHead (redirect ke reportsakitatasan)
                $url = route('reportsakitatasan.index', [
                    'karyawan_id' => $karyawan->id,
                    'start_date' => $startDate->format('Y-m-d'),
                    'end_date' => $endDate->format('Y-m-d'),
                    'status' => 'approved'
                ]);
                
                return '
                    <div class="text-center">
                        <span class="badge badge-light-warning fs-7 fw-bold mb-2">' . $totalSakit . '</span>
                        <br>
                        <a href="'.$url.'" class="btn btn-sm btn-icon btn-light-info" title="Lihat Detail Sakit">
                            <i class="ki-duotone ki-eye fs-2">
                                <span class="path1"></span>
                                <span class="path2"></span>
                                <span class="path3"></span>
                            </i>
                        </a>
                    </div>
                ';
            })
            ->addColumn('cuti_tahunan', function($karyawan) use ($cutiTahunanData, $startDate, $endDate) {
                $totalCuti = 0;
                if (isset($cutiTahunanData[$karyawan->id])) {
                    foreach ($cutiTahunanData[$karyawan->id] as $cuti) {
                        $start = Carbon::parse($cuti->start_date)->max($startDate);
                        $end = Carbon::parse($cuti->end_date)->min($endDate);
                        $totalCuti += $start->diffInDays($end) + 1;
                    }
                }
                
                // Build URL - redirect ke pengajuan cuti dengan filter cuti_tahunan
                $url = route('manage-pengajuancuti.index', [
                    'karyawan_id' => $karyawan->id,
                    'cuti_id' => 'cuti_tahunan',
                    'start_date' => $startDate->format('Y-m-d'),
                    'end_date' => $endDate->format('Y-m-d'),
                    'status' => 'approved'
                ]);
                
                return '
                    <div class="text-center">
                        <span class="badge badge-light-primary fs-7 fw-bold mb-2">' . $totalCuti . '</span>
                        <br>
                        <a href="'.$url.'" class="btn btn-sm btn-icon btn-light-primary" title="Detail Cuti Tahunan">
                            <i class="ki-duotone ki-eye fs-2">
                                <span class="path1"></span>
                                <span class="path2"></span>
                                <span class="path3"></span>
                            </i>
                        </a>
                    </div>
                ';
            })
            ->addColumn('unpaid_leave', function($karyawan) use ($unpaidLeaveData, $startDate, $endDate) {
                $totalUnpaid = $unpaidLeaveData[$karyawan->id] ?? 0; // ✅ Langsung ambil angka, bukan loop
                
                // Build URL - redirect ke pengajuan cuti dengan filter unpaid_leave
                $url = route('manage-pengajuancuti.index', [
                    'karyawan_id' => $karyawan->id,
                    'cuti_id' => 'unpaid_leave',
                    'start_date' => $startDate->format('Y-m-d'),
                    'end_date' => $endDate->format('Y-m-d'),
                    'status' => 'approved'
                ]);

                return '
                    <div class="text-center">
                        <span class="badge badge-light-danger fs-7 fw-bold mb-2">' . $totalUnpaid . '</span>
                        <br>
                        <a href="'.$url.'" class="btn btn-sm btn-icon btn-light-danger" title="Detail Unpaid Leave">
                            <i class="ki-duotone ki-eye fs-2">
                                <span class="path1"></span>
                                <span class="path2"></span>
                                <span class="path3"></span>
                            </i>
                        </a>
                    </div>
                ';
            })
            ->addColumn('terlambat', function($karyawan) use ($userIds, $lateData, $startDate, $endDate) { // 🔥 KOLOM BARU
                $userId = $userIds[$karyawan->id] ?? null;
                $count = isset($lateData[$userId]) ? $lateData[$userId] : 0;
                
                // Build URL dengan filter
                $url = route('manage-attendanceadmin.index', [
                    'karyawan_id' => $karyawan->id,
                    'start_date' => $startDate->format('Y-m-d'),
                    'end_date' => $endDate->format('Y-m-d'),
                    'late_only' => 'true'
                ]);
                
                return '
                    <div class="text-center">
                        <span class="badge badge-light-danger fs-7 fw-bold mb-2">' . $count . '</span>
                        <br>
                        <a href="'.$url.'" class="btn btn-sm btn-icon btn-light-danger" title="Lihat Detail Keterlambatan">
                            <i class="ki-duotone ki-eye fs-2">
                                <span class="path1"></span>
                                <span class="path2"></span>
                                <span class="path3"></span>
                            </i>
                        </a>
                    </div>
                ';
            })
            ->addColumn('izin_pulcep', function($karyawan) use ($userIds, $izinPulcepData, $startDate, $endDate) { // 🔥 KOLOM BARU
                $userId = $userIds[$karyawan->id] ?? null;
                
                $count = 0;
                if ($userId && isset($izinPulcepData[$userId])) {
                    $count = $izinPulcepData[$userId]->count();
                }
                
                $url = route('manage-attendanceadmin.index', [
                    'karyawan_id' => $karyawan->id,
                    'start_date' => $startDate->format('Y-m-d'),
                    'end_date' => $endDate->format('Y-m-d'),
                    'izin_pulcep' => 'true'
                ]);
                
                return '
                    <div class="text-center">
                        <span class="badge badge-light-warning fs-7 fw-bold mb-2">' . $count . '</span>
                        <br>
                        <a href="'.$url.'" class="btn btn-sm btn-icon btn-light-warning" title="Lihat Detail Izin Pulang Cepat">
                            <i class="ki-duotone ki-eye fs-2">
                                <span class="path1"></span>
                                <span class="path2"></span>
                                <span class="path3"></span>
                            </i>
                        </a>
                    </div>
                ';
            })
            ->addColumn('lupa_checkout', function($karyawan) use ($userIds, $lupaCheckoutData, $startDate, $endDate) { // 🔥 KOLOM BARU
                $userId = $userIds[$karyawan->id] ?? null;
                
                $count = 0;
                if ($userId && isset($lupaCheckoutData[$userId])) {
                    $count = $lupaCheckoutData[$userId]->count();
                }
                
                $url = route('manage-lupacheckout.index', [
                    'karyawan_id' => $karyawan->id,
                    'start_date' => $startDate->format('Y-m-d'),
                    'end_date' => $endDate->format('Y-m-d')
                ]);
                
                return '
                    <div class="text-center">
                        <span class="badge badge-light-danger fs-7 fw-bold mb-2">' . $count . '</span>
                        <br>
                        <a href="'.$url.'" class="btn btn-sm btn-icon btn-light-danger" title="Lihat Detail Lupa Checkout">
                            <i class="ki-duotone ki-eye fs-2">
                                <span class="path1"></span>
                                <span class="path2"></span>
                                <span class="path3"></span>
                            </i>
                        </a>
                    </div>
                ';
            })
            ->rawColumns(['hadir', 'sakit', 'cuti_tahunan', 'unpaid_leave', 'terlambat', 'izin_pulcep', 'lupa_checkout']) // 🔥 TAMBAH 3 kolom baru
            ->make(true);
    }

    /**
     * Get date range based on filter
     */
    private function getDateRange(Request $request)
    {
        $filter = $request->get('filter', 'this_month');
        $customStart = $request->get('custom_start');
        $customEnd = $request->get('custom_end');

        $now = Carbon::now();

        switch ($filter) {
            case 'this_year':
                return [
                    'start' => $now->copy()->startOfYear(),
                    'end' => $now->copy()->endOfYear()
                ];
            
            case 'last_month':
                return [
                    'start' => $now->copy()->subMonthNoOverflow()->startOfMonth(),
                    'end' => $now->copy()->subMonthNoOverflow()->endOfMonth()
                ];
            
            case 'this_month':
                return [
                    'start' => $now->copy()->startOfMonth(),
                    'end' => $now->copy()->endOfMonth()
                ];
            
            case 'last_7_days':
                return [
                    'start' => $now->copy()->subDays(6)->startOfDay(),
                    'end' => $now->copy()->endOfDay()
                ];
            
            case 'custom':
                if ($customStart && $customEnd) {
                    return [
                        'start' => Carbon::parse($customStart)->startOfDay(),
                        'end' => Carbon::parse($customEnd)->endOfDay()
                    ];
                }
                // Default ke bulan ini jika custom tidak valid
                return [
                    'start' => $now->copy()->startOfMonth(),
                    'end' => $now->copy()->endOfMonth()
                ];
            
            default:
                return [
                    'start' => $now->copy()->startOfMonth(),
                    'end' => $now->copy()->endOfMonth()
                ];
        }
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}
