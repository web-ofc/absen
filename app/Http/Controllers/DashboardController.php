<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\User;
use App\Models\Company;
use App\Models\Geozone;
use App\Models\Jabatan;
use App\Models\ViewCOC;
use App\Models\ViewSKO;
use App\Models\DailyLog;
use App\Models\Karyawan;
use App\Models\Dailyrent;
use App\Models\Attendance;
use App\Models\TableFTLCOC;
use App\Models\TableFTLSKO;
use App\Models\LupaCheckout;
use App\Models\WorkSchedule;
use Illuminate\Http\Request;
use App\Models\CalonKaryawan;
use App\Models\MutasiJabatan;
use App\Models\PengajuanCuti;
use App\Models\PengajuanSakit;
use App\Models\KontrakKaryawan;
use App\Models\DailyrentFullFill;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Models\PengajuanWorkFromHome;
use App\Models\TrackFinanceDailyrent;
use App\Models\KontrakKaryawanTerakhir;

class DashboardController extends Controller
{
     public function __construct()
    {
        $this->middleware('auth');
    }

    public function adminDashboard()
{
    if (!in_array(Auth::user()->role, ['admin'])) {
        abort(403, 'Unauthorized action.');
    }

    $today = Carbon::today();
    $todayStart = $today->copy()->startOfDay();
    $todayEnd = $today->copy()->endOfDay();
    $todayStr = $today->toDateString();
    $currentMonth = Carbon::now()->startOfMonth();
    $currentMonthEnd = Carbon::now()->endOfMonth();

    // 1. OVERVIEW CARDS - Statistik Utama
    $stats = [
        'total_users' => User::where('role', 'user')->count(),
        'active_users' => User::where('role', 'user')->where('is_active', true)->count(),
        'total_geozones' => Geozone::where('is_active', true)->count(),
        'total_schedules' => WorkSchedule::where('is_active', true)->count(),
        'total_companies' => Company::count(),
        'total_positions' => Jabatan::count(),
    ];

    // 2. TODAY'S ATTENDANCE STATS (sargable range query memakai idx_att_time_in)
    $todayStats = [
        'present_today' => Attendance::whereBetween('time_in', [$todayStart, $todayEnd])->distinct('user_id')->count('user_id'),
        'late_today' => $this->getLateAttendanceToday(),
        'not_checkout' => Attendance::whereBetween('time_in', [$todayStart, $todayEnd])->whereNull('time_out')->count(),
        'early_checkout' => $this->getEarlyCheckoutToday(),
        'on_leave' => PengajuanCuti::where('start_date', '<=', $todayStr)
            ->where('end_date', '>=', $todayStr)
            ->where('status', 'approved')
            ->count(),
        'sick_leave' => PengajuanSakit::where('start_date', '<=', $todayStr)
            ->where('end_date', '>=', $todayStr)
            ->where('status', 'approved')
            ->count(),
        'wfh_today' => PengajuanWorkFromHome::where('date', $todayStr)->count(),
    ];

    // 3. PENDING APPROVALS - Yang butuh action admin (tanpa dobel query)
    $pendingCutiCount = PengajuanCuti::where('status', 'pending')->count();
    $pendingSakitCount = PengajuanSakit::where('status', 'pending')->count();
    $pendingWfhCount = PengajuanWorkFromHome::count();
    $pendingApprovals = [
        'pending_cuti' => $pendingCutiCount,
        'pending_sakit' => $pendingSakitCount,
        'pending_wfh' => $pendingWfhCount,
        'total_pending' => $pendingCutiCount + $pendingSakitCount + $pendingWfhCount,
    ];

    // 4. CONTRACT EXPIRY ALERTS - Kontrak yang akan habis
    $contractExpiring = KontrakKaryawan::with('karyawan')
        ->whereBetween('end_date_kontrak', [
            Carbon::now(),
            Carbon::now()->addDays(30)
        ])
        ->orderBy('end_date_kontrak', 'asc')
        ->limit(5)
        ->get();

    // 5. RECENT ATTENDANCES
    $recentAttendances = Attendance::with(['user.karyawan'])
        ->orderBy('time_in', 'desc')
        ->limit(10)
        ->get();

    // 6. TOP PERFORMERS - Berdasarkan kehadiran bulan ini
    $topPerformers = User::where('role', 'user')
        ->withCount(['attendances' => function ($query) use ($currentMonth) {
            $query->where('created_at', '>=', $currentMonth);
        }])
        ->orderBy('attendances_count', 'desc')
        ->limit(5)
        ->get();

    // 7. ATTENDANCE TREND - 7 hari terakhir (1 query GROUP BY menggantikan 7 query loop)
    $trendStart = $today->copy()->subDays(6)->startOfDay();
    $trendCounts = Attendance::selectRaw('DATE(time_in) as tgl, COUNT(DISTINCT user_id) as cnt')
        ->whereBetween('time_in', [$trendStart, $todayEnd])
        ->groupByRaw('DATE(time_in)')
        ->pluck('cnt', 'tgl');

    $attendanceTrend = [];
    for ($i = 6; $i >= 0; $i--) {
        $date = $today->copy()->subDays($i);
        $attendanceTrend[] = [
            'date' => $date->format('d M'),
            'count' => (int) ($trendCounts[$date->toDateString()] ?? 0),
        ];
    }

    // 8. MONTHLY COMPARISON - Bulan ini vs bulan lalu
    $lastMonth = Carbon::now()->subMonth()->startOfMonth();
    $lastMonthEnd = Carbon::now()->subMonth()->endOfMonth();

    $monthlyComparison = [
        'this_month' => Attendance::whereBetween('time_in', [$currentMonth, Carbon::now()])
            ->distinct('user_id')
            ->count('user_id'),
        'last_month' => Attendance::whereBetween('time_in', [$lastMonth, $lastMonthEnd])
            ->distinct('user_id')
            ->count('user_id'),
    ];
    $monthlyComparison['percentage'] = $monthlyComparison['last_month'] > 0
        ? (($monthlyComparison['this_month'] - $monthlyComparison['last_month']) / $monthlyComparison['last_month']) * 100
        : 0;

    // 9. LEAVE STATISTICS - Statistik cuti bulan ini (sargable range)
    $leaveStats = [
        'approved_cuti' => PengajuanCuti::where('status', 'approved')
            ->whereBetween('created_at', [$currentMonth, $currentMonthEnd])
            ->count(),
        'approved_sakit' => PengajuanSakit::where('status', 'approved')
            ->whereBetween('created_at', [$currentMonth, $currentMonthEnd])
            ->count(),
        'approved_wfh' => PengajuanWorkFromHome::whereBetween('created_at', [$currentMonth, $currentMonthEnd])
            ->count(),
    ];

    // 11. GEOZONE USAGE STATS
    $geozoneStats = Geozone::withCount('users')
        ->where('is_active', true)
        ->orderBy('users_count', 'desc')
        ->limit(5)
        ->get();



    $birthdaysThisMonth = Karyawan::whereRaw('MONTH(STR_TO_DATE(SUBSTRING_INDEX(tempat_tanggal_lahir, ",", -1), "%Y-%m-%d")) = ?', [Carbon::now()->month])
        ->orderByRaw('DAY(STR_TO_DATE(SUBSTRING_INDEX(tempat_tanggal_lahir, ",", -1), "%Y-%m-%d")) ASC')
        ->limit(5)
        ->get()
        ->map(function($karyawan) {
            // Extract tanggal lahir dari format "Depok, 2025-11-18"
            $parts = explode(',', $karyawan->tempat_tanggal_lahir);
            $tanggalLahir = trim(end($parts));
            $karyawan->tanggal_lahir_only = Carbon::parse($tanggalLahir);

            // Cek apakah hari ulang tahun sudah lewat di bulan ini
            $birthdayThisYear = Carbon::parse($tanggalLahir)->setYear(Carbon::now()->year);
            $karyawan->is_birthday_passed = $birthdayThisYear->lt(Carbon::today());
            $karyawan->is_birthday_today = $birthdayThisYear->isToday();

            return $karyawan;
        });

    return view('dashboard.dashboard-admin.dashboard', [
        'title' => 'Dashboard Admin',
        'stats' => $stats,
        'todayStats' => $todayStats,
        'pendingApprovals' => $pendingApprovals,
        'contractExpiring' => $contractExpiring,
        'recentAttendances' => $recentAttendances,
        'topPerformers' => $topPerformers,
        'attendanceTrend' => $attendanceTrend,
        'monthlyComparison' => $monthlyComparison,
        'leaveStats' => $leaveStats,
        'geozoneStats' => $geozoneStats,
        'birthdaysThisMonth' => $birthdaysThisMonth,
    ]);
}
    private function getLateAttendanceToday()
    {
        $today = Carbon::today();
        $lateCount = 0;

        $attendances = Attendance::with('user.workSchedule')
            ->whereDate('time_in', $today)
            ->get();

        foreach ($attendances as $attendance) {
            if ($attendance->user && $attendance->user->workSchedule && $attendance->time_in) {
                $checkInTime = Carbon::parse($attendance->time_in)->format('H:i:s');
                if ($checkInTime > $attendance->user->workSchedule->start_time) {
                    $lateCount++;
                }
            }
        }

        return $lateCount;
    }

    private function getEarlyCheckoutToday()
    {
        $today = Carbon::today();
        $earlyCount = 0;

        $attendances = Attendance::with('user.workSchedule')
            ->whereDate('time_out', $today)
            ->get();

        foreach ($attendances as $attendance) {
            if ($attendance->user && $attendance->user->workSchedule && $attendance->time_out) {
                $checkOutTime = Carbon::parse($attendance->time_out)->format('H:i:s');
                if ($checkOutTime < $attendance->user->workSchedule->end_time) {
                    $earlyCount++;
                }
            }
        }

        return $earlyCount;
    }

    private function getAverageWorkHours()
    {
        $currentMonth = Carbon::now()->startOfMonth();

        $attendances = Attendance::where('created_at', '>=', $currentMonth)
            ->whereNotNull('time_in')
            ->whereNotNull('time_out')
            ->get();

        if ($attendances->count() == 0) {
            return '0 jam';
        }

        $totalMinutes = 0;
        foreach ($attendances as $attendance) {
            $timeIn = Carbon::parse($attendance->time_in);
            $timeOut = Carbon::parse($attendance->time_out);
            $totalMinutes += $timeIn->diffInMinutes($timeOut);
        }

        $avgMinutes = $totalMinutes / $attendances->count();
        $hours = floor($avgMinutes / 60);
        $minutes = $avgMinutes % 60;

        return $hours . ' jam ' . round($minutes) . ' menit';
    }


    public function calonKaryawanDashboard()
    {
        if (!in_array(Auth::user()->role, ['calon_karyawan'])) {
            abort(403, 'Unauthorized action.');
        }

        $user = Auth::user();

        // Cek apakah user sudah punya data calon karyawan
        $calonKaryawan = CalonKaryawan::where('created_by_id', $user->id)->first();

        return view('dashboard.dashboard-calon-karyawan.calon-karyawan-data.index', compact('calonKaryawan'));
    }

    public function UserDashboard()
    {
        if (!in_array(Auth::user()->role, ['user'])) {
            abort(403, 'Unauthorized action.');
        }

        $user = Auth::user();
        $karyawanId = $user->karyawan_id;
        $now = Carbon::now('Asia/Jakarta');

        // Rentang bulan ini
        $startOfMonth = $now->copy()->startOfMonth()->format('Y-m-d');
        $endOfMonth = $now->copy()->endOfMonth()->format('Y-m-d');
        $currentMonth = $now->month;
        $currentYear = $now->year;
        $monthStartDt = $now->copy()->startOfMonth()->startOfDay();
        $monthEndDt = $now->copy()->endOfMonth()->endOfDay();
        $todayStartDt = $now->copy()->startOfDay();
        $todayEndDt = $now->copy()->endOfDay();

        // ✅ OPTIMASI: Sargable range queries agar composite index idx_att_user_time_in terpakai penuh
        $results = [
            // Last attendance
            'lastAttendance' => Attendance::where('user_id', $user->id)
                ->latest('time_in')
                ->first(['id', 'time_in', 'time_out']),

            // Hadir bulan ini
            'hadir' => Attendance::where('user_id', $user->id)
                ->whereBetween('time_in', [$monthStartDt, $monthEndDt])
                ->count(),

            // Daily logs (ambil langsung, tidak perlu unique di controller)
            'dailyLogs' => DailyLog::where('karyawan_id', $karyawanId)
                ->where('tanggal', '>=', $now->copy()->subDays(6)->format('Y-m-d'))
                ->orderBy('tanggal', 'desc')
                ->limit(7)
                ->get(['tanggal', 'tipe_log', 'status_kehadiran', 'keterangan']),

            // ✅ TAMBAH: Ambil work schedule jika ada
            'workSchedule' => $user->work_schedule_id
                ? DB::table('work_schedules')
                    ->where('id', $user->work_schedule_id)
                    ->where('is_active', true)
                    ->first(['id', 'name', 'start_time', 'end_time', 'is_shift', 'cross_midnight'])
                : null,
        ];

        // ✅ TAMBAH: Hitung late status untuk attendance hari ini
        $lateStatus = null;
        $todayAttendance = Attendance::where('user_id', $user->id)
            ->whereBetween('time_in', [$todayStartDt, $todayEndDt])
            ->first(['time_in']);
        // ✅ Cek override aktif untuk hari ini
        $todayOverride = $user->work_schedule_id
            ? DB::table('schedule_overrides')
                ->where('work_schedule_id', $user->work_schedule_id)
                ->where('start_date', '<=', $now->toDateString())
                ->where('end_date', '>=', $now->toDateString())
                ->where('is_active', true)
                ->first()
            : null;

        if ($todayAttendance && $results['workSchedule'] && !$user->can_anytime) {
            $isHalfDayCutiToday = DB::table('pengajuan_cutis as pc')
                ->join('cutis as c', 'pc.cuti_id', '=', 'c.id')
                ->where('pc.karyawan_id', $karyawanId)
                ->where('pc.status', 'approved')
                ->where('c.is_half_day', 1)
                ->where('pc.start_date', '<=', $now->toDateString())
                ->where('pc.end_date', '>=', $now->toDateString())
                ->exists();

            // ✅ JIKA SEDANG CUTI SETENGAH HARI, TIDAK HITUNG LATE
            if (!$isHalfDayCutiToday) {
                $schedule = $results['workSchedule'];
                $timeIn = Carbon::parse($todayAttendance->time_in);
                  // ✅ Pakai override jika ada, fallback ke start_time asli
                $effectiveStartTime = $todayOverride
                    ? $todayOverride->override_start_time
                    : $schedule->start_time;

                $scheduleStart = Carbon::parse($now->toDateString() . ' ' . $effectiveStartTime, 'Asia/Jakarta');

                if ($timeIn->gt($scheduleStart)) {
                    // Terlambat
                    $minutesLate = $timeIn->diffInMinutes($scheduleStart);
                    $hours = floor($minutesLate / 60);
                    $minutes = $minutesLate % 60;

                    $lateText = '';
                    if ($hours > 0) {
                        $lateText .= $hours . ' jam ';
                    }
                    if ($minutes > 0) {
                        $lateText .= $minutes . ' menit';
                    }

                    $lateStatus = [
                        'status' => 'late',
                        'text' => 'Terlambat ' . trim($lateText),
                        'minutes' => $minutesLate
                    ];
                } elseif ($timeIn->lt($scheduleStart)) {
                    // Lebih awal
                    $lateStatus = [
                        'status' => 'early',
                        'text' => 'Lebih Awal',
                        'minutes' => 0
                    ];
                } else {
                    // Tepat waktu
                    $lateStatus = [
                        'status' => 'ontime',
                        'text' => 'Tepat Waktu',
                        'minutes' => 0
                    ];
                }
            }
            // ✅ JIKA CUTI SETENGAH HARI, $lateStatus TETAP NULL (badge tidak muncul)
        }

        // ✅ OPTIMASI: Gunakan raw query untuk performa lebih baik
        $stats = DB::select("
            SELECT
                -- Sakit
                COALESCE(SUM(
                    CASE
                        WHEN ps.status = 'approved' THEN
                            DATEDIFF(
                                LEAST(ps.end_date, ?),
                                GREATEST(ps.start_date, ?)
                            ) + 1
                        ELSE 0
                    END
                ), 0) as total_sakit,

                -- Cuti
                COALESCE((
                    SELECT SUM(
                        DATEDIFF(
                            LEAST(pc.end_date, ?),
                            GREATEST(pc.start_date, ?)
                        ) + 1
                    )
                    FROM pengajuan_cutis pc
                    WHERE pc.karyawan_id = ?
                    AND pc.status = 'approved'
                    AND (
                        (pc.start_date BETWEEN ? AND ?)
                        OR (pc.end_date BETWEEN ? AND ?)
                        OR (pc.start_date <= ? AND pc.end_date >= ?)
                    )
                ), 0) as total_cuti,

                -- Late (dengan support schedule_overrides)
                COALESCE((
                    SELECT COUNT(*)
                    FROM attendances a
                    INNER JOIN work_schedules ws ON ws.id = ?
                    LEFT JOIN schedule_overrides so ON so.work_schedule_id = ws.id
                        AND so.is_active = 1
                        AND DATE(a.time_in) BETWEEN so.start_date AND so.end_date
                    LEFT JOIN pengajuan_cutis pc ON pc.karyawan_id = ?
                        AND pc.status = 'approved'
                        AND DATE(a.time_in) BETWEEN pc.start_date AND pc.end_date
                    LEFT JOIN cutis c ON pc.cuti_id = c.id AND c.is_half_day = 1
                    WHERE a.user_id = ?
                    AND MONTH(a.time_in) = ?
                    AND YEAR(a.time_in) = ?
                    AND TIME(a.time_in) > COALESCE(so.override_start_time, ws.start_time)
                    AND ? = 0
                    AND ? IS NOT NULL
                    AND c.id IS NULL
                ), 0) as total_late,

                -- Lupa Checkout
                COALESCE((
                    SELECT COUNT(*)
                    FROM v_lupa_checkout
                    WHERE user_id = ?
                    AND bulan = ?
                    AND tahun = ?
                    AND is_lupa_checkout = 1
                ), 0) as total_lupa_checkout

            FROM pengajuan_sakits ps
            WHERE ps.karyawan_id = ?
            AND ps.status = 'approved'
            AND (
                (ps.start_date BETWEEN ? AND ?)
                OR (ps.end_date BETWEEN ? AND ?)
                OR (ps.start_date <= ? AND ps.end_date >= ?)
            )
        ", [
            // Sakit params
            $endOfMonth, $startOfMonth,
            // Cuti params
            $endOfMonth, $startOfMonth, $karyawanId,
            $startOfMonth, $endOfMonth, $startOfMonth, $endOfMonth,
            $startOfMonth, $endOfMonth,
            // Late params
            $user->work_schedule_id ?? 0,
            $karyawanId,  // tambah ini untuk LEFT JOIN pengajuan_cutis
            $user->id,
            $currentMonth,
            $currentYear,
            $user->can_anytime ? 1 : 0,
            $user->work_schedule_id,
            // Lupa Checkout params
            $user->id,
            $currentMonth,
            $currentYear,
            // Sakit WHERE params
            $karyawanId, $startOfMonth, $endOfMonth,
            $startOfMonth, $endOfMonth, $startOfMonth, $endOfMonth
        ]);

        $sakit = $karyawanId ? PengajuanSakit::approvedDays((int) $karyawanId, $startOfMonth, $endOfMonth) : 0;
        $cuti = $stats[0]->total_cuti ?? 0;
        $totalLate = $stats[0]->total_late ?? 0;
        $totalLupaCheckout = $stats[0]->total_lupa_checkout ?? 0;

        // ✅ Sisa cuti berbasis saldo_cutis_view baru + auto-create periode 1 Juli
        $periodeCutiService = app(\App\Services\PeriodeCutiService::class);
        $periodeCutiService->ensurePeriodsExist($now);

        $periodeAktif = $periodeCutiService->getActivePeriod($now);
        $periodeRollover = $periodeCutiService->getRolloverPeriod($now);
        $periodeUpcoming = $periodeCutiService->getUpcomingPeriod($now);

        $sisaCutiTahunIni = 0.0;
        $periodeTahun = $periodeAktif ? (string) $periodeCutiService->extractStartYear($periodeAktif) : null;
        $rolloverCuti = 0.0;
        $rolloverPeriode = $periodeRollover ? $periodeCutiService->extractStartYear($periodeRollover) : null;
        $totalSisaCuti = 0.0;
        $showFiturCuti = true;

        $saldoMap = collect();
        if ($karyawanId) {
            $periodIds = collect([$periodeAktif?->id, $periodeRollover?->id, $periodeUpcoming?->id])
                ->filter()
                ->values()
                ->all();

            if (!empty($periodIds)) {
                $saldoMap = DB::table('saldo_cutis_view')
                    ->where('karyawan_id', $karyawanId)
                    ->whereIn('periode_cuti_id', $periodIds)
                    ->get()
                    ->keyBy('periode_cuti_id');
            }
        }

        $saldoAktif = $periodeAktif ? $saldoMap->get($periodeAktif->id) : null;
        $saldoRollover = $periodeRollover ? $saldoMap->get($periodeRollover->id) : null;
        $saldoUpcoming = $periodeUpcoming ? $saldoMap->get($periodeUpcoming->id) : null;

        $sisaCutiTahunIni = $saldoAktif ? (float) $saldoAktif->sisa_cuti : 0.0;
        $rolloverCuti = $saldoRollover ? (float) $saldoRollover->sisa_cuti : 0.0;

        // 2 Kartu Dashboard User:
        // - Jan–Jun: Kartu 1 = Rollover (Y-1), Kartu 2 = Aktif (Y)
        // - Jul–Des: Kartu 1 = Aktif (Y), Kartu 2 = Periode Berikutnya (Y+1, Belum Aktif = 0)
        $cutiCards = [];
        $minusCutiAlerts = collect();

        // Rollover tampil selama masih berlaku menurut expired_cuti_end (HR bisa memperpanjang
        // lewat 30 Juni, mis. s/d 30 Des), bukan hanya Jan–Jun.
        if ($now->month <= 6 || $periodeRollover) {
            // Fase rollover masih berlaku (Rollover + Aktif)
            $rolloverEndLabel = $periodeRollover && $periodeRollover->expired_cuti_end
                ? Carbon::parse($periodeRollover->expired_cuti_end)->translatedFormat('d M Y')
                : '30 Jun ' . $now->year;

            $cutiCards[] = [
                'title' => 'Sisa Cuti Tahun Lalu',
                'value' => $rolloverCuti,
                'jatah_berjalan' => $saldoRollover ? (float) ($saldoRollover->jatah_berjalan ?? 0) : 0.0,
                'additional' => $saldoRollover ? (float) ($saldoRollover->additional_cuti ?? 0) : 0.0,
                'badge' => $periodeRollover
                    ? 'Periode ' . $periodeRollover->periode_tahun . ' (s/d ' . $rolloverEndLabel . ')'
                    : 'Rollover',
                'theme' => $rolloverCuti < 0 ? 'danger' : 'warning',
                'is_minus' => $rolloverCuti < 0,
                'is_upcoming' => false,
            ];

            $cutiCards[] = [
                'title' => 'Sisa Cuti Tahun Ini',
                'value' => $sisaCutiTahunIni,
                'jatah_berjalan' => $saldoAktif ? (float) ($saldoAktif->jatah_berjalan ?? 0) : 0.0,
                'additional' => $saldoAktif ? (float) ($saldoAktif->additional_cuti ?? 0) : 0.0,
                'badge' => $periodeAktif ? 'Periode ' . $periodeAktif->periode_tahun : 'Periode Aktif',
                'theme' => $sisaCutiTahunIni < 0 ? 'danger' : 'primary',
                'is_minus' => $sisaCutiTahunIni < 0,
                'is_upcoming' => false,
            ];

            // Minus tahun lalu TIDAK diakumulasikan mengurangi jatah tahun ini
            $totalSisaCuti = max(0.0, $rolloverCuti) + $sisaCutiTahunIni;

            if ($saldoRollover && (float) $saldoRollover->sisa_cuti < 0) {
                $minusCutiAlerts->push($saldoRollover);
            }
            if ($saldoAktif && (float) $saldoAktif->sisa_cuti < 0) {
                $minusCutiAlerts->push($saldoAktif);
            }
        } else {
            // Fase Jul - Des (Aktif + Periode Berikutnya Belum Aktif)
            $cutiCards[] = [
                'title' => 'Sisa Cuti Tahun Ini',
                'value' => $sisaCutiTahunIni,
                'jatah_berjalan' => $saldoAktif ? (float) ($saldoAktif->jatah_berjalan ?? 0) : 0.0,
                'additional' => $saldoAktif ? (float) ($saldoAktif->additional_cuti ?? 0) : 0.0,
                'badge' => $periodeAktif ? 'Periode ' . $periodeAktif->periode_tahun : 'Periode Aktif',
                'theme' => $sisaCutiTahunIni < 0 ? 'danger' : 'primary',
                'is_minus' => $sisaCutiTahunIni < 0,
                'is_upcoming' => false,
            ];

            $cutiCards[] = [
                'title' => 'Periode Berikutnya',
                'value' => 0.0,
                'jatah_berjalan' => 0.0,
                'additional' => 0.0,
                'bonus_upcoming' => $saldoAktif ? (float) ($saldoAktif->bonus_masa_kerja ?? 0) : 0.0,
                'badge' => $periodeUpcoming
                    ? 'Periode ' . $periodeUpcoming->periode_tahun . ' (Belum Aktif)'
                    : 'Periode ' . ($now->year + 1) . ' - ' . ($now->year + 2) . ' (Belum Aktif)',
                'theme' => 'secondary',
                'is_minus' => false,
                'is_upcoming' => true,
            ];

            // Murni periode aktif, tidak akumulasi periode tahun depan
            $totalSisaCuti = $sisaCutiTahunIni;

            if ($saldoAktif && (float) $saldoAktif->sisa_cuti < 0) {
                $minusCutiAlerts->push($saldoAktif);
            }
        }

        // ✅ OPTIMASI: Kontrak info - query lebih sederhana
        $kontrakInfo = null;

        $kontrak = DB::table('v_kontrak_karyawan_terakhir as vk')
            ->leftJoin('jenis_kontraks as jk', 'vk.jenis_kontrak_id', '=', 'jk.id')
            ->where('vk.karyawan_id', $karyawanId)
            ->first([
                'vk.no_kontrak',
                'vk.start_date_kontrak',
                'vk.end_date_kontrak',
                'vk.status_kontrak',
                'jk.nama_kontrak',
                'jk.kode_kontrak',
                'jk.hidden_fitur_cuti'
            ]);

        if ($kontrak) {
            $showFiturCuti = !($kontrak->hidden_fitur_cuti ?? false);

            $endDate = $kontrak->end_date_kontrak ? Carbon::parse($kontrak->end_date_kontrak) : null;
            $daysLeft = $endDate ? $now->diffInDays($endDate, false) : null;

            $kontrakInfo = [
                'jenis_kontrak' => $kontrak->nama_kontrak ?? 'Tidak Ada Kontrak',
                'kode_kontrak' => $kontrak->kode_kontrak,
                'no_kontrak' => $kontrak->no_kontrak,
                'start_date' => $kontrak->start_date_kontrak,
                'end_date' => $kontrak->end_date_kontrak,
                'end_date_formatted' => $endDate ? $endDate->format('d M Y') : null,
                'is_permanent' => empty($kontrak->end_date_kontrak),
                'days_until_expired' => $daysLeft,
                'is_warning' => $daysLeft !== null && $daysLeft >= 0 && $daysLeft <= 30,
                'status_kontrak' => $kontrak->status_kontrak ?? 'Tidak Diketahui',
            ];
        }

        $showPopupCutiMinus = $showFiturCuti && $minusCutiAlerts->isNotEmpty();

        // ✅ TAMBAH: Info jadwal absen user
        $scheduleInfo = [
            'type' => $user->can_anytime ? 'flexible' : 'scheduled',
            'can_anytime' => $user->can_anytime,
            'work_schedule' => $results['workSchedule'],
            'schedule_name' => $results['workSchedule']->name ?? null,
            'work_hours' => null,
        ];

        // Format jam kerja jika ada schedule
        if (!$user->can_anytime && $results['workSchedule']) {
            $schedule = $results['workSchedule'];
            $startTime = Carbon::parse($schedule->start_time)->format('H:i');
            $endTime = Carbon::parse($schedule->end_time)->format('H:i');

            $scheduleInfo['work_hours'] = $startTime . ' - ' . $endTime;

            if ($schedule->cross_midnight) {
                $scheduleInfo['work_hours'] .= ' (lintas hari)';
            }
        }


        // ✅ TAMBAH: Cek ulang tahun
        $isBirthday = false;
        $birthdayMessage = null;

        if ($karyawanId) {
            $karyawan = DB::table('karyawans')
                ->where('id', $karyawanId)
                ->first(['tempat_tanggal_lahir', 'nama_lengkap']);

            if ($karyawan && $karyawan->tempat_tanggal_lahir) {
                // Extract tanggal dari format "Depok, 2025-11-18"
                $parts = explode(', ', $karyawan->tempat_tanggal_lahir);

                if (count($parts) == 2) {
                    $tanggalLahir = trim($parts[1]); // Ambil "2025-11-18"

                    try {
                        $birthday = Carbon::parse($tanggalLahir);
                        $today = Carbon::now('Asia/Jakarta');

                        // Cek apakah hari ini ulang tahun (tanggal & bulan sama)
                        if ($birthday->month == $today->month && $birthday->day == $today->day) {
                            $isBirthday = true;
                            $age = $today->year - $birthday->year;
                            $birthdayMessage = [
                                'name' => $karyawan->nama_lengkap,
                                'age' => $age
                            ];
                        }
                    } catch (\Exception $e) {
                        // Ignore jika format tanggal salah
                    }
                }
            }
        }

        $announcements = \App\Models\Announcement::active()
            ->orderBy('created_at', 'desc')
            ->get();





        return view('dashboard.dashboard-user.dashboard', [
            "title" => "Dashboard",
            "lastAttendance" => $results['lastAttendance'],
            "lateStatus" => $lateStatus,
            "hadir" => $results['hadir'],
            "sakit" => (int)$sakit,
            "cuti" => (int)$cuti,
            "sisaCutiTahunIni" => $sisaCutiTahunIni,
            "rolloverCuti" => $rolloverCuti,
            "totalSisaCuti" => $totalSisaCuti,
            "totalLate" => $totalLate,
            "totalLupaCheckout" => $totalLupaCheckout,
            "periodeTahun" => $periodeTahun,
            "dailyLogs" => $results['dailyLogs'],
            "kontrakInfo" => $kontrakInfo,
            "showFiturCuti" => $showFiturCuti,
            "rolloverPeriode" => $rolloverPeriode,
            "scheduleInfo" => $scheduleInfo,
            "isBirthday" => $isBirthday,
            "birthdayMessage" => $birthdayMessage,
            "announcements" => $announcements,
            "cutiCards" => $cutiCards,
            "minusCutiAlerts" => $minusCutiAlerts,
            "showPopupCutiMinus" => $showPopupCutiMinus,
        ]);
    }

}
