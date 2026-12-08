<?php
// app/Http/Controllers/PayrollController.php (APLIKASI ABSEN - USER ONLY)

namespace App\Http\Controllers;

use App\Models\Karyawan;
use App\Models\Attendance;
use App\Models\PengajuanCuti;
use App\Models\PengajuanSakit;
use App\Services\PayrollApiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Gate;
use Carbon\Carbon;

class PayrollController extends Controller
{
    protected $payrollApi;
    
    public function __construct(PayrollApiService $payrollApi)
    {
        $this->payrollApi = $payrollApi;

        $this->middleware(function ($request, $next) {
            if (Gate::denies('manage-payroll')) {
                abort(403, 'Unauthorized action.');
            }

            return $next($request);
        });
    }
    
    /**
     * 🎯 MY PAYROLL - Tampilkan halaman dengan DataTables
     * GET /my-payroll
     */
    public function myPayroll(Request $request)
    {
        $user = Auth::user();
        
        if (!$user->karyawan_id) {
            return redirect()->back()->with('error', 'Anda belum terdaftar sebagai karyawan');
        }
        
        $karyawan = Karyawan::find($user->karyawan_id);
        
        if (!$karyawan) {
            return redirect()->back()->with('error', 'Data karyawan tidak ditemukan');
        }
        
        // Get available periodes untuk dropdown filter
        $periodesResult = $this->payrollApi->getPeriodes(true);
        $periodes = ($periodesResult['success'] ?? false) ? ($periodesResult['data'] ?? []) : [];
        
        return view('dashboard.dashboard-user.payroll.my-payroll', [
            'karyawan' => $karyawan,
            'periodes' => $periodes,
        ]);
    }
    
    /**
     * 🎯 DATATABLES SERVER-SIDE - Get payroll data
     * POST /api/my-payroll-datatables
     */
    public function getMyPayrollDatatables(Request $request)
    {
        $user = Auth::user();
        
        if (!$user->karyawan_id) {
            return response()->json([
                'draw' => intval($request->input('draw')),
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => []
            ]);
        }
        
        // Get all payrolls dari API
        $payrollsResult = $this->payrollApi->getPayrollsByKaryawan(
            $user->karyawan_id,
            9999, // Get all
            false
        );
        
        if (!($payrollsResult['success'] ?? false)) {
            return response()->json([
                'draw' => intval($request->input('draw')),
                'recordsTotal' => 0,
                'recordsFiltered' => 0,
                'data' => [],
                'error' => 'Gagal mengambil data dari API'
            ]);
        }
        
        $allPayrolls = collect($payrollsResult['data'] ?? [])
    ->map(fn($p) => (array) $p);

        
        // Filter by periode (dari custom filter)
        $periodeFilter = $request->input('periode');
        if ($periodeFilter) {
            $allPayrolls = $allPayrolls->where('periode', $periodeFilter);
        }
        
        // Global search (nama, periode, dll)
        $search = $request->input('search.value');
        if ($search) {
            $allPayrolls = $allPayrolls->filter(function($payroll) use ($search) {
                $searchLower = strtolower($search);
                
                // Format periode untuk pencarian (contoh: "January 2024")
                $periodeFormatted = \Carbon\Carbon::createFromFormat('Y-m-d', $payroll['periode'] . '-01')->format('F Y');
                
                // Format angka untuk pencarian
                $gajiPokokStr = number_format($payroll['gaji_pokok'] ?? 0, 0, ',', '.');
                $penerimaanStr = number_format($payroll['total_penerimaan'] ?? 0, 0, ',', '.');
                $potonganStr = number_format(abs($payroll['total_potongan'] ?? 0), 0, ',', '.');
                $gajiBersihStr = number_format($payroll['gaji_bersih'] ?? 0, 0, ',', '.');
                
                // Status
                $status = ($payroll['is_released'] ?? false) ? 'released' : 'draft';
                
                return stripos($payroll['periode'], $searchLower) !== false ||
                    stripos($periodeFormatted, $searchLower) !== false ||
                    stripos($gajiPokokStr, $searchLower) !== false ||
                    stripos($penerimaanStr, $searchLower) !== false ||
                    stripos($potonganStr, $searchLower) !== false ||
                    stripos($gajiBersihStr, $searchLower) !== false ||
                    stripos($status, $searchLower) !== false;
            });
        }
        
        // Total records
        $recordsTotal = $allPayrolls->count();
        $recordsFiltered = $recordsTotal;
        
        // Sorting
        $orderColumn = $request->input('order.0.column', 0);
        $orderDir = $request->input('order.0.dir', 'desc');
        
        $columns = ['periode', 'gaji_pokok', 'total_penerimaan', 'total_potongan', 'gaji_bersih', 'is_released'];
        $sortBy = $columns[$orderColumn] ?? 'periode';
        
        $allPayrolls = $allPayrolls->sortBy($sortBy, SORT_REGULAR, $orderDir === 'desc');
        
        // Pagination
        $start = $request->input('start', 0);
        $length = $request->input('length', 10);
        
        $paginatedPayrolls = $allPayrolls->slice($start, $length)->values();
        
        // Format data untuk DataTables
        $data = $paginatedPayrolls->map(function($payroll) {
            
            return [
                'id' => $payroll['id'],
                'periode' => $payroll['periode'],
                'periode_formatted' => \Carbon\Carbon::createFromFormat('Y-m-d', $payroll['periode'] . '-01')->format('F Y'),
                'gaji_pokok' => $payroll['gaji_pokok'] ?? 0,
                'gaji_pokok_formatted' => 'Rp ' . number_format($payroll['gaji_pokok'] ?? 0, 0, ',', '.'),
                'total_penerimaan' => $payroll['total_penerimaan'] ?? 0,
                'total_penerimaan_formatted' => 'Rp ' . number_format($payroll['total_penerimaan'] ?? 0, 0, ',', '.'),
                'total_potongan' => $payroll['total_potongan'] ?? 0,
                'total_potongan_formatted' => 'Rp ' . number_format(abs($payroll['total_potongan'] ?? 0), 0, ',', '.'),
                'gaji_bersih' => $payroll['gaji_bersih'] ?? 0,
                'gaji_bersih_formatted' => 'Rp ' . number_format($payroll['gaji_bersih'] ?? 0, 0, ',', '.'),
                'is_released' => $payroll['is_released'] ?? false,
                'status_badge' => ($payroll['is_released'] ?? false) 
                    ? '<span class="badge badge-light-success">Released</span>' 
                    : '<span class="badge badge-light-warning">Draft</span>',
                'actions' => [
                    'show_url' => route('payroll.show', [$payroll['source_table'], $payroll['id']]),
                    'download_url' => route('payroll.download', [$payroll['source_table'], $payroll['id']]),

                ]
            ];
        });
        
        return response()->json([
            'draw' => intval($request->input('draw')),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data
        ]);
    }

    /**
     * 
     * @param int $karyawanId
     * @param string $periode Format: YYYY-MM (contoh: 2024-12)
     * @return object|null
     */
    private function getPtkpForPeriode($karyawanId, $periode)
    {
        // Extract tahun dari periode
        $tahun = Carbon::createFromFormat('Y-m', $periode)->year;
        
        // Get PTKP history untuk tahun ini
        $ptkpHistory = DB::table('karyawan_ptkp_histories as kph')
            ->join('list_ptkps as lp', 'kph.ptkp_id', '=', 'lp.id')
            ->where('kph.karyawan_id', $karyawanId)
            ->where('kph.tahun', $tahun)
            ->select(
                'lp.kriteria',
                'lp.status',
                'lp.besaran_ptkp'
            )
            ->first();
        
        return $ptkpHistory;
    }
    
    /**
     * 🎯 DETAIL PAYROLL SINGLE
     * GET /payroll/{id}
     */
    public function show($source,$id)
    {
        $user = Auth::user();
        
        $payrollResult = $this->payrollApi->getPayrollBySource($source, $id, false);

        
        if (!($payrollResult['success'] ?? false)) {
            return redirect()->back()->with('error', 'Payroll tidak ditemukan');
        }
        
        $payroll = $payrollResult['data'];
        
        // Security: pastikan payroll ini milik user yang login
        if ($payroll['karyawan_id'] != $user->karyawan_id) {
            abort(403, 'Anda tidak memiliki akses ke payroll ini');
        }
        
        // ✅ GET KARYAWAN DATA FROM LOCAL DB (untuk nama_bank, no_rek, no_npwp, dll)
        $karyawanLocal = Karyawan::find($user->karyawan_id);
        
        // ✅ GET JABATAN & PERUSAHAAN FROM VIEW
        $jabatanPerusahaan = DB::table('v_karyawan_jabatan_and_perusahaan_new')
            ->where('id', $user->karyawan_id)
            ->first();
        
        // ✅ CALCULATE ATTENDANCE DATA untuk periode ini
        $attendanceData = $this->calculateAttendanceForPeriode(
            $user->karyawan_id, 
            $payroll['periode']
        );

        $ptkpData = $this->getPtkpForPeriode(
            $user->karyawan_id, 
            $payroll['periode']
        );

        
        return view('dashboard.dashboard-user.payroll.detail', [
            'payroll' => $payroll,
            'karyawan' => $karyawanLocal,
            'jabatanPerusahaan' => $jabatanPerusahaan, // ✅ PASS jabatan & perusahaan
            'attendance' => $attendanceData,
            'ptkp' => $ptkpData 
        ]);
    }
    
    /**
     * 🎯 DOWNLOAD SLIP GAJI (PDF)
     * GET /payroll/{id}/download
     */
    public function downloadSlip($source, $id)
    {
        $user = Auth::user();
        
        $payrollResult = $this->payrollApi->getPayrollBySource($source, $id, false);

        
        if (!($payrollResult['success'] ?? false)) {
            return redirect()->back()->with('error', 'Payroll tidak ditemukan');
        }
        
        $payroll = $payrollResult['data'];
        
        // Security check
        if ($payroll['karyawan_id'] != $user->karyawan_id) {
            abort(403, 'Anda tidak memiliki akses ke payroll ini');
        }
        
        // ✅ GET KARYAWAN DATA FROM LOCAL DB (untuk nama_bank, no_rek, no_npwp, dll)
        $karyawanLocal = Karyawan::find($user->karyawan_id);
        
        // ✅ GET JABATAN & PERUSAHAAN FROM VIEW
        $jabatanPerusahaan = DB::table('v_karyawan_jabatan_and_perusahaan_new')
            ->where('id', $user->karyawan_id)
            ->first();
        
        // ✅ CALCULATE ATTENDANCE DATA untuk periode ini
        $attendanceData = $this->calculateAttendanceForPeriode(
            $user->karyawan_id, 
            $payroll['periode']
        );

        $ptkpData = $this->getPtkpForPeriode(
            $user->karyawan_id, 
            $payroll['periode']
        );
        
        // Generate PDF dengan attendance data
        $pdf = Pdf::loadView('dashboard.dashboard-user.payroll.slip-pdf', [
            'payroll' => $payroll,
            'karyawan' => $karyawanLocal,
            'jabatanPerusahaan' => $jabatanPerusahaan, // ✅ PASS jabatan & perusahaan
            'attendance' => $attendanceData,
            'ptkp' => $ptkpData 
        ]);
        
        $pdf->setPaper('a4', 'portrait');
        
        $filename = "slip-gaji-{$payroll['periode']}-" . 
                   ($payroll['karyawan']['nik'] ?? 'unknown') . ".pdf";
        
        return $pdf->download($filename);
    }
    
    /**
     * ✅ CALCULATE ATTENDANCE DATA FOR SPECIFIC PERIODE
     * 
     * @param int $karyawanId
     * @param string $periode Format: YYYY-MM (contoh: 2024-12)
     * @return array
     */
    private function calculateAttendanceForPeriode($karyawanId, $periode)
    {
        // Parse periode (YYYY-MM) ke start & end date
        $startDate = \Carbon\Carbon::parse($periode . '-01')->startOfMonth();
        $endDate   = \Carbon\Carbon::parse($periode . '-01')->endOfMonth();
        
        // Get user_id dari karyawan_id
        $userId = DB::table('users')
            ->where('karyawan_id', $karyawanId)
            ->value('id');
        
        if (!$userId) {
            return $this->getEmptyAttendanceData();
        }
        
        // ========================================
        // 1. HADIR (HDR)
        // ========================================
        $hadir = Attendance::where('user_id', $userId)
            ->whereDate('time_in', '>=', $startDate->format('Y-m-d'))
            ->whereDate('time_in', '<=', $endDate->format('Y-m-d'))
            ->count();
        
        // ========================================
        // 2. SAKIT (SKT) - Approved only
        // ========================================
        $sakitData = PengajuanSakit::where('karyawan_id', $karyawanId)
            ->where('status', 'approved')
            ->where(function($q) use ($startDate, $endDate) {
                $q->whereBetween('start_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
                  ->orWhereBetween('end_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
                  ->orWhere(function($q2) use ($startDate, $endDate) {
                      $q2->where('start_date', '<=', $startDate->format('Y-m-d'))
                         ->where('end_date', '>=', $endDate->format('Y-m-d'));
                  });
            })
            ->get();
        
        $sakit = 0;
        foreach ($sakitData as $item) {
            $start = Carbon::parse($item->start_date)->max($startDate);
            $end = Carbon::parse($item->end_date)->min($endDate);
            $sakit += $start->diffInDays($end) + 1;
        }
        
        // ========================================
        // 3. SEMUA JENIS CUTI (CTI) - Approved only
        // ========================================
        $cutiData = PengajuanCuti::where('karyawan_id', $karyawanId)
            ->where('status', 'approved')
            ->where(function($q) use ($startDate, $endDate) {
                $q->whereBetween('start_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
                  ->orWhereBetween('end_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
                  ->orWhere(function($q2) use ($startDate, $endDate) {
                      $q2->where('start_date', '<=', $startDate->format('Y-m-d'))
                         ->where('end_date', '>=', $endDate->format('Y-m-d'));
                  });
            })
            ->get();
        
        $cutiTahunan = 0; // cuti_id 2, 3
        $unpaidLeave = 0; // cuti_id 11, 21
        $cutiLainnya = 0; // selain 2,3,11,21
        
        foreach ($cutiData as $item) {
            $start = Carbon::parse($item->start_date)->max($startDate);
            $end = Carbon::parse($item->end_date)->min($endDate);
            $days = $start->diffInDays($end) + 1;
            
            // Kategorisasi berdasarkan cuti_id
            if (in_array($item->cuti_id, [2, 3])) {
                $cutiTahunan += $days;
            } elseif (in_array($item->cuti_id, [11, 21])) {
                $unpaidLeave += $days;
            } else {
                $cutiLainnya += $days;
            }
        }
        
        // Total semua cuti
        $totalCuti = $cutiTahunan + $unpaidLeave + $cutiLainnya;
        
        // ========================================
        // 4. TERLAMBAT (LTE) - Late (EXCLUDE CUTI SETENGAH HARI)
        // ========================================
        $late = 0;

        $userDetail = DB::table('users')->find($userId);

        if ($userDetail && $userDetail->work_schedule_id && !$userDetail->can_anytime) {
            $schedule = DB::table('work_schedules')->find($userDetail->work_schedule_id);
            
            if ($schedule) {
                // ✅ Pre-load semua overrides untuk schedule ini dalam periode
                $overrides = DB::table('schedule_overrides')
                    ->where('work_schedule_id', $userDetail->work_schedule_id)
                    ->get();

                // ✅ Cuti setengah hari
                $halfDayCutiDates = DB::table('pengajuan_cutis as pc')
                    ->join('cutis as c', 'pc.cuti_id', '=', 'c.id')
                    ->where('pc.karyawan_id', $karyawanId)
                    ->where('pc.status', 'approved')
                    ->where('c.is_half_day', 1)
                    ->where(function($q) use ($startDate, $endDate) {
                        $q->whereBetween('pc.start_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
                        ->orWhereBetween('pc.end_date', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')])
                        ->orWhere(function($q2) use ($startDate, $endDate) {
                            $q2->where('pc.start_date', '<=', $startDate->format('Y-m-d'))
                                ->where('pc.end_date', '>=', $endDate->format('Y-m-d'));
                        });
                    })
                    ->get(['pc.start_date', 'pc.end_date']);
                
                $excludedDates = [];
                foreach ($halfDayCutiDates as $cuti) {
                    $start = Carbon::parse($cuti->start_date)->max($startDate);
                    $end = Carbon::parse($cuti->end_date)->min($endDate);
                    while ($start->lte($end)) {
                        $excludedDates[] = $start->format('Y-m-d');
                        $start->addDay();
                    }
                }
                
                $attendances = Attendance::where('user_id', $userId)
                    ->whereDate('time_in', '>=', $startDate->format('Y-m-d'))
                    ->whereDate('time_in', '<=', $endDate->format('Y-m-d'))
                    ->get();
                
                foreach ($attendances as $attendance) {
                    $timeIn = Carbon::parse($attendance->time_in);
                    $scheduleDate = $timeIn->toDateString();
                    
                    if (in_array($scheduleDate, $excludedDates)) continue;

                    // ✅ Cek override berdasarkan range tanggal absen
                    $override = $overrides->first(function($o) use ($scheduleDate) {
                        return $scheduleDate >= $o->start_date
                            && $scheduleDate <= $o->end_date;
                    });

                    $effectiveStartTime = $override
                        ? $override->override_start_time
                        : $schedule->start_time;

                    $scheduleStart = Carbon::parse($scheduleDate . ' ' . $effectiveStartTime, 'Asia/Jakarta');
                    
                    if ($timeIn->gt($scheduleStart)) {
                        $late++;
                    }
                }
            }
        }
        
        // ========================================
        // 5. IZIN PULANG CEPAT (IPC)
        // ========================================
        $izinPulcep = Attendance::where('user_id', $userId)
            ->where('status_izin_pulcep', true)
            ->whereDate('time_out', '>=', $startDate->format('Y-m-d'))
            ->whereDate('time_out', '<=', $endDate->format('Y-m-d'))
            ->count();
        
        // ========================================
        // 6. LUPA CHECKOUT (LPA)
        // ========================================
        $lupaCheckout = DB::table('v_lupa_checkout')
            ->where('user_id', $userId)
            ->whereDate('tanggal_lupa', '>=', $startDate->format('Y-m-d'))
            ->whereDate('tanggal_lupa', '<=', $endDate->format('Y-m-d'))
            ->where('is_lupa_checkout', 1)
            ->count();
        
        // ========================================
        // 7. ALPHA (ALP) - Weekday tanpa kegiatan apapun
        // ========================================
        $totalAlpha = 0;
        $current = $startDate->copy();

        while ($current->lte($endDate)) {
            $dateStr = $current->format('Y-m-d');
            $isWeekend = $current->isWeekend();
            $isHoliday = DB::table('public_holidays')
                ->where('date', $dateStr)
                ->where('is_active', true)
                ->exists();
            
            // Skip jika weekend atau libur nasional
            if ($isWeekend || $isHoliday) {
                $current->addDay();
                continue;
            }
            
            // Cek apakah ada attendance
            $hasAttendance = Attendance::where('user_id', $userId)
                ->whereDate('time_in', $dateStr)
                ->exists();
            
            // Cek apakah ada sakit
            $isSakit = PengajuanSakit::where('karyawan_id', $karyawanId)
                ->where('status', 'approved')
                ->where('start_date', '<=', $dateStr)
                ->where('end_date', '>=', $dateStr)
                ->exists();
            
            // Cek apakah ada cuti
            $isCuti = PengajuanCuti::where('karyawan_id', $karyawanId)
                ->where('status', 'approved')
                ->where('start_date', '<=', $dateStr)
                ->where('end_date', '>=', $dateStr)
                ->exists();
            
            // Jika tidak ada kegiatan apapun = ALPHA
            if (!$hasAttendance && !$isSakit && !$isCuti) {
                $totalAlpha++;
            }
            
            $current->addDay();
        }
        // ========================================
        // RETURN SEMUA DATA
        // ========================================
        return [
            'hadir' => $hadir,
            'sakit' => $sakit,
            'cuti_tahunan' => $cutiTahunan,
            'cuti_lainnya' => $cutiLainnya,
            'total_cuti' => $totalCuti, // semua jenis cuti
            'unpaid_leave' => $unpaidLeave,
            'late' => $late,
            'izin_pulcep' => $izinPulcep,
            'lupa_checkout' => $lupaCheckout,
            'alpha' => $totalAlpha, // ✅ TAMBAH INI
            
            // Metadata tambahan
            'periode' => $periode,
            'start_date' => $startDate->format('Y-m-d'),
            'end_date' => $endDate->format('Y-m-d'),
            'total_hari_kerja' => $startDate->diffInDays($endDate) + 1, // opsional
        ];
    }
    
    /**
     * ✅ EMPTY ATTENDANCE DATA (jika user tidak ditemukan)
     */
    private function getEmptyAttendanceData()
    {
        return [
            'hadir' => 0,
            'sakit' => 0,
            'cuti_tahunan' => 0,
            'cuti_lainnya' => 0,
            'total_cuti' => 0,
            'unpaid_leave' => 0,
            'late' => 0,
            'izin_pulcep' => 0,
            'lupa_checkout' => 0,
            'alpha' => 0, // ✅ TAMBAH INI
            'periode' => '-',
            'start_date' => null,
            'end_date' => null,
            'total_hari_kerja' => 0,
        ];
    }
}