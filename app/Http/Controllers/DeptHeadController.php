<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\User;
use App\Models\Karyawan;
use App\Models\Attendance;
use Illuminate\Http\Request;
use App\Models\PengajuanCuti;
use App\Models\PengajuanSakit;
use Illuminate\Support\Facades\DB;
use App\Models\PengajuanWorkFromHome;
use Yajra\DataTables\Facades\DataTables;

class DeptHeadController extends Controller
{
    public function index()
    {
        return view('dashboard.dashboard-atasan.dept-head-report.index');
    }

    /**
     * Get data untuk DataTables
     */
       public function getData(Request $request)
    {
        $atasanId = auth()->user()->karyawan_id;
        
        if (!$atasanId) {
            return response()->json(['error' => 'Anda tidak memiliki akses sebagai atasan'], 403);
        }

        $dateRange = $this->getDateRange($request);
        $startDate = $dateRange['start'];
        $endDate = $dateRange['end'];

        // Ambil semua bawahan
        $bawahans = Karyawan::where('atasan_id', $atasanId)->get();

        $karyawanIds = $bawahans->pluck('id')->toArray();
        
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

        // ✅ 2. Pre-load Sakit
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

        // ✅ 3. Pre-load Cuti (SEMUA JENIS CUTI)
        $cutiData = PengajuanCuti::whereIn('karyawan_id', $karyawanIds)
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

        // ✅ 4. Pre-load Unpaid Leave (cuti_id 11 & 21, approved only)
        $unpaidLeaveData = [];
        $rawUnpaidData = PengajuanCuti::whereIn('karyawan_id', $karyawanIds)
            ->whereIn('cuti_id', [11, 21])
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

        // Hitung total unpaid per karyawan
        foreach ($rawUnpaidData as $karyawanId => $unpaidItems) {
            $totalUnpaid = 0;
            foreach ($unpaidItems as $unpaid) {
                $start = Carbon::parse($unpaid->start_date)->max($startDate);
                $end = Carbon::parse($unpaid->end_date)->min($endDate);
                $totalUnpaid += $start->diffInDays($end) + 1;
            }
            $unpaidLeaveData[$karyawanId] = $totalUnpaid;
        }

        // ✅ 5. Pre-load Attendance untuk hitung telat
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

                    // ✅ Cek override berdasarkan range tanggal absen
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

        // ✅ 6. Pre-load Izin Pulang Cepat
        $izinPulcepData = Attendance::whereIn('user_id', array_values($userIds))
            ->where('status_izin_pulcep', true)
            ->whereDate('time_out', '>=', $startDate->format('Y-m-d'))
            ->whereDate('time_out', '<=', $endDate->format('Y-m-d'))
            ->get()
            ->groupBy('user_id');

        // ✅ 7. Pre-load Lupa Checkout
        $lupaCheckoutData = DB::table('v_lupa_checkout')
            ->whereIn('user_id', array_values($userIds))
            ->whereDate('tanggal_lupa', '>=', $startDate->format('Y-m-d'))
            ->whereDate('tanggal_lupa', '<=', $endDate->format('Y-m-d'))
            ->where('is_lupa_checkout', 1)
            ->get()
            ->groupBy('user_id');

        return DataTables::of($bawahans)
            ->addIndexColumn()
            ->addColumn('nama', function($karyawan) {
                return $karyawan->nama_lengkap;
            })
            ->addColumn('hadir', function($karyawan) use ($userIds, $attendanceData, $startDate, $endDate) {
                $userId = $userIds[$karyawan->id] ?? null;
                
                $count = 0;
                if ($userId && isset($attendanceData[$userId])) {
                    $count = $attendanceData[$userId]->count();
                }
                
                $atasanId = auth()->user()->karyawan_id;
                $url = route('manage-attendanceadmin.index', [
                    'atasan_id' => $atasanId,
                    'karyawan_id' => $karyawan->id,
                    'start_date' => $startDate->format('Y-m-d'),
                    'end_date' => $endDate->format('Y-m-d')
                ]);
                
                return '
                    <div class="text-center">
                        <span class="d-block mb-2">' . $count . '</span>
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
            ->addColumn('sakit', function($karyawan) use ($sakitData, $startDate, $endDate) {
                $totalSakit = 0;
                if (isset($sakitData[$karyawan->id])) {
                    foreach ($sakitData[$karyawan->id] as $sakit) {
                        $start = Carbon::parse($sakit->start_date)->max($startDate);
                        $end = Carbon::parse($sakit->end_date)->min($endDate);
                        $totalSakit += $start->diffInDays($end) + 1;
                    }
                }
                
                $url = route('reportsakitatasan.index', [
                    'karyawan_id' => $karyawan->id,
                    'start_date' => $startDate->format('Y-m-d'),
                    'end_date' => $endDate->format('Y-m-d'),
                    'status' => 'approved'
                ]);
                
                return '
                    <div class="text-center">
                        <span class="d-block mb-2">' . $totalSakit . '</span>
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
            ->addColumn('cuti', function($karyawan) use ($cutiData, $startDate, $endDate) {
                // Hitung total cuti (SEMUA jenis cuti)
                $totalCuti = 0;
                if (isset($cutiData[$karyawan->id])) {
                    foreach ($cutiData[$karyawan->id] as $cuti) {
                        $start = Carbon::parse($cuti->start_date)->max($startDate);
                        $end = Carbon::parse($cuti->end_date)->min($endDate);
                        $totalCuti += $start->diffInDays($end) + 1;
                    }
                }
                
                // Build URL dengan filter - redirect ke approval cuti
                $url = route('approvalcuti.index', [
                    'karyawan_id' => $karyawan->id,
                    'start_date' => $startDate->format('Y-m-d'),
                    'end_date' => $endDate->format('Y-m-d'),
                    'status' => 'approved'
                ]);
                
                return '
                    <div class="text-center">
                        <span class="d-block mb-2">' . $totalCuti . '</span>
                        <a href="'.$url.'" class="btn btn-sm btn-icon btn-light-primary" title="Lihat Detail Cuti">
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
                $totalUnpaid = $unpaidLeaveData[$karyawan->id] ?? 0;
                
                // 🔥 ROUTE BARU: approval-cuti dengan filter unpaid_leave
                $url = route('approvalcuti.index', [
                    'karyawan_id' => $karyawan->id,
                    'cuti_id' => 'unpaid_leave', // Filter ID 11 & 21
                    'start_date' => $startDate->format('Y-m-d'),
                    'end_date' => $endDate->format('Y-m-d'),
                    'status' => 'approved'
                ]);

                return '
                    <div class="text-center">
                        <span class="d-block mb-2">' . $totalUnpaid . '</span>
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
            ->addColumn('terlambat', function($karyawan) use ($userIds, $lateData, $startDate, $endDate) {
                $userId = $userIds[$karyawan->id] ?? null;
                $count = isset($lateData[$userId]) ? $lateData[$userId] : 0;
                
                $url = route('manage-attendanceadmin.index', [
                    'karyawan_id' => $karyawan->id,
                    'start_date' => $startDate->format('Y-m-d'),
                    'end_date' => $endDate->format('Y-m-d'),
                    'late_only' => 'true'
                ]);
                
                return '
                    <div class="text-center">
                        <span class="d-block mb-2">' . $count . '</span>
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
            ->addColumn('izin_pulcep', function($karyawan) use ($userIds, $izinPulcepData, $startDate, $endDate) {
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
                        <span class="d-block mb-2">' . $count . '</span>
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
            ->addColumn('lupa_checkout', function($karyawan) use ($userIds, $lupaCheckoutData, $startDate, $endDate) {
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
                        <span class="d-block mb-2">' . $count . '</span>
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
            ->rawColumns(['hadir', 'sakit', 'cuti', 'terlambat', 'izin_pulcep', 'unpaid_leave', 'lupa_checkout'])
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

        $now = now();

        switch ($filter) {
            case 'this_year':
                return [
                    'start' => $now->copy()->startOfYear(),
                    'end' => $now->copy()->endOfYear()
                ];
            
            case 'last_month':
                return [
                    'start' => Carbon::now()->subMonthNoOverflow()->startOfMonth(),
                    'end' => Carbon::now()->subMonthNoOverflow()->endOfMonth()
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
