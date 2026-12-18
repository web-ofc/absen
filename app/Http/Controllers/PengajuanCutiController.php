<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Cuti;
use App\Models\User;
use App\Models\Karyawan;
use App\Models\PeriodeCuti;
use App\Services\PengajuanCutiService;
use App\Services\PeriodeCutiService;
use App\Services\WorkdayService;
use Illuminate\Http\Request;
use App\Models\PengajuanCuti;
use App\Models\SaldoCutisView;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Validator;

class PengajuanCutiController extends Controller
{
    private const UNPAID_LEAVE_IDS = [11, 21];

    /**
     * Cuti 90 hari kalender (libur tidak dipotong, tanggal selesai otomatis):
     * 1 = melahirkan, 19 = keguguran karyawan.
     */
    private const CALENDAR_DAY_LEAVE_IDS = [1, 19];

    public function __construct(
        private readonly PeriodeCutiService $periodeCutiService,
        private readonly PengajuanCutiService $pengajuanCutiService,
        private readonly WorkdayService $workdayService
    ) {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('manage-pengajuan-cuti')) {
                abort(403, 'Unauthorized action.');
            }

            return $next($request);
        });
    }
    
    public function index()
    {
        $isAdmin = Auth::user()->role === 'admin';

        // Hanya ambil cuti dengan ID 2 dan 3 untuk default
        $cutis = Cuti::whereIn('id', [2, 3])->get();
        
        // Semua cuti untuk filter tabel (termasuk histori Unpaid Leave)
        $allCutis = Cuti::all();

        // Daftar cuti di modal create/edit: Unpaid Leave (11, 21) disembunyikan untuk karyawan, tetap ada untuk admin
        $modalCutis = $isAdmin
            ? $allCutis
            : Cuti::whereNotIn('id', self::UNPAID_LEAVE_IDS)->get();
        
        $karyawans = Karyawan::with('user')->get();
        
        // Ambil public holidays yang aktif
        $publicHolidays = DB::table('public_holidays')
            ->where('is_active', true)
            ->select('date', 'holiday_name')
            ->get()
            ->mapWithKeys(function($holiday) {
                return [date('Y-m-d', strtotime($holiday->date)) => $holiday->holiday_name];
            })
            ->toArray();
        
        $karyawanId = Auth::user()->karyawan_id ?? Auth::user()->karyawan?->id;
        $myWorkDays = $karyawanId ? $this->workdayService->workDaysFor((int) $karyawanId) : [1, 2, 3, 4, 5];
        $calendarDayLeaveIds = self::CALENDAR_DAY_LEAVE_IDS;

        // Karyawan: halaman Cuti baru (saldo, kalender, riwayat, ajukan bertahap). ?tampilan=lama = halaman lama.
        if (!$isAdmin && request('tampilan') !== 'lama') {
            return view('dashboard.dashboard-user.cuti.index', [
                'myWorkDays' => $myWorkDays,
                'workDaysLabel' => \App\Models\WorkSchedule::workDaysLabel($myWorkDays),
                'calendarDayLeaveIds' => $calendarDayLeaveIds,
            ]);
        }

        return view('dashboard.dashboard-admin.pengajuan-cuti.index', compact('cutis', 'allCutis', 'modalCutis', 'karyawans', 'publicHolidays', 'myWorkDays', 'calendarDayLeaveIds'));
    }

    /**
     * Halaman Cuti karyawan: jenis cuti, saldo 2 periode, tanggal merah (sama dengan app mobile).
     */
    public function ringkasan(Request $request)
    {
        $data = app(\App\Http\Controllers\Api\V1\LeaveApiController::class)->formConfig($request)->getData(true)['data'];
        $karyawanId = (int) (Auth::user()->karyawan_id ?? Auth::user()->karyawan?->id);
        $data['work_days'] = $karyawanId ? $this->workdayService->workDaysFor($karyawanId) : [1, 2, 3, 4, 5];

        return response()->json(['success' => true, 'data' => $data]);
    }

    /**
     * Halaman Cuti karyawan: riwayat per pengajuan (gabungan baris satu referensi), sama dengan app mobile.
     */
    public function riwayat(Request $request)
    {
        $request->merge(['page' => max(1, (int) $request->query('page', 1)), 'per_page' => (int) $request->query('per_page', 50)]);

        $response = app(\App\Http\Controllers\Api\V1\LeaveApiController::class)->index($request);

        // Riwayat ditampilkan per bulan: beri tahu bila ada pengajuan menunggu di bulan lain.
        $karyawanId = (int) (Auth::user()->karyawan_id ?? 0);
        if ($karyawanId && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('month'))) {
            $from = Carbon::parse($request->query('month') . '-01');
            $inMonth = PengajuanCuti::where('karyawan_id', $karyawanId)->where('status', 'pending')
                ->where('start_date', '<=', $from->copy()->endOfMonth()->toDateString())
                ->where('end_date', '>=', $from->toDateString())
                ->get(['id', 'referensi_id'])->map(fn ($r) => $r->referensi_id ?: $r->id);
            $others = PengajuanCuti::where('karyawan_id', $karyawanId)->where('status', 'pending')
                ->orderBy('start_date')->get(['id', 'referensi_id', 'start_date'])
                ->unique(fn ($r) => $r->referensi_id ?: $r->id)
                ->reject(fn ($r) => $inMonth->contains($r->referensi_id ?: $r->id));

            $payload = $response->getData(true);
            $payload['data']['meta']['pending_elsewhere'] = [
                'count' => $others->count(),
                'month' => $others->isEmpty() ? null : Carbon::parse($others->first()->start_date)->format('Y-m'),
            ];
            $response->setData($payload);
        }

        return $response;
    }

    /**
     * Hari kerja karyawan untuk kalender form cuti (admin memilih karyawan lain).
     */
    public function workDays(Request $request)
    {
        $user = Auth::user();
        $karyawanId = $user->role === 'admin' && $request->filled('karyawan_id')
            ? (int) $request->karyawan_id
            : (int) ($user->karyawan_id ?? $user->karyawan?->id);

        $days = $karyawanId ? $this->workdayService->workDaysFor($karyawanId) : [1, 2, 3, 4, 5];

        return response()->json([
            'work_days' => $days,
            'label' => \App\Models\WorkSchedule::workDaysLabel($days),
        ]);
    }

    /**
     * Rencana hari efektif: null bila jenis cuti dihitung per hari kalender.
     */
    private function workPlan(int $karyawanId, ?Cuti $cuti, Carbon $start, Carbon $end): ?array
    {
        if (!$cuti || in_array((int) $cuti->id, self::CALENDAR_DAY_LEAVE_IDS, true)) {
            return null;
        }

        return $this->workdayService->planFor($karyawanId, $start, $end);
    }

    /**
     * Validasi rentang terhadap hari efektif. Mengembalikan pesan galat atau null.
     */
    private function workPlanError(?array $plan, ?Cuti $cuti, bool $isAdmin, string $start, string $end): ?string
    {
        if ($cuti && (int) $cuti->is_half_day === 1 && !$isAdmin && $start !== $end) {
            return 'Cuti setengah hari hanya bisa diajukan untuk 1 tanggal.';
        }
        if ($plan !== null && count($plan['dates']) === 0) {
            return 'Tanggal yang dipilih semuanya hari libur atau tanggal merah. Pilih minimal satu hari kerja.';
        }
        if ($plan !== null && $cuti && !$isAdmin && (int) $cuti->max_hari > 0 && count($plan['dates']) > (int) $cuti->max_hari) {
            return sprintf('%s maksimal %d hari kerja per pengajuan. Kamu memilih %d hari kerja.', $cuti->kategori_cuti, (int) $cuti->max_hari, count($plan['dates']));
        }

        return null;
    }

    private function workPlanNote(?array $plan): string
    {
        if ($plan === null) {
            return '';
        }
        $note = ' ' . count($plan['dates']) . ' hari kerja';
        if ($plan['skipped']) {
            $note .= ', ' . count($plan['skipped']) . ' hari libur/tanggal merah tidak dihitung';
        }

        return $note . '.';
    }

    /**
     * Pengajuan yang tidak memotong saldo, dipecah per blok hari efektif.
     */
    private function nonSaldoRecords(array $data, ?array $plan): array
    {
        $data['cuti_dipakai'] = null;
        $data['periodecuti_id'] = null;

        if ($plan === null) {
            return [$data];
        }

        return array_map(
            fn ($block) => array_merge($data, ['start_date' => $block[0], 'end_date' => $block[1]]),
            $plan['blocks']
        );
    }

        public function checkBundlePending(Request $request)
    {
        try {
            $user = Auth::user();
            $isAdmin = $user->role === 'admin';

            // Tentukan karyawan_id yang dicek
            if ($isAdmin) {
                // Admin: cek berdasarkan karyawan_id yang dipilih (jika ada)
                // Untuk saat modal belum dibuka, cek semua atau skip
                // Kita return false dulu, validasi per-karyawan dilakukan saat submit
                return response()->json(['has_bundle_pending' => false]);
            }

            // Untuk user biasa: cek karyawan sendiri
            $karyawan = $user->karyawan;
            if (!$karyawan) {
                return response()->json(['has_bundle_pending' => false]);
            }

            // Cari bundle pending yang memakai 2 periode (rollover + periode aktif).
            // Bundle yang terpecah karena hari libur/tanggal merah (1 periode) tidak menghalangi.
            $bundlePending = PengajuanCuti::select('referensi_id')
                ->where('karyawan_id', $karyawan->id)
                ->where('status', 'pending')
                ->whereNotNull('referensi_id')
                ->groupBy('referensi_id')
                ->havingRaw('COUNT(DISTINCT periodecuti_id) > 1')
                ->first();

            if ($bundlePending) {
                // Ambil detail bundle untuk ditampilkan ke user
                $bundleDetail = PengajuanCuti::with('cuti')
                    ->where('referensi_id', $bundlePending->referensi_id)
                    ->orderBy('start_date', 'asc')
                    ->get();

                $startDate = \Carbon\Carbon::parse($bundleDetail->min('start_date'))->translatedFormat('j F Y');
                $endDate = \Carbon\Carbon::parse($bundleDetail->max('end_date'))->translatedFormat('j F Y');

                return response()->json([
                    'has_bundle_pending' => true,
                    'referensi_id' => $bundlePending->referensi_id,
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'bundle_count' => $bundleDetail->count(),
                ]);
            }

            return response()->json(['has_bundle_pending' => false]);

        } catch (\Exception $e) {
            \Log::error('checkBundlePending error: ' . $e->getMessage());
            return response()->json(['has_bundle_pending' => false]);
        }
    }

    public function getData(Request $request)
    {
        $isAdmin = Auth::user()->role === 'admin';
        
        // ✅ STEP 1: Subquery untuk GROUP BY referensi_id
        $subquery = PengajuanCuti::select([
            'referensi_id',
            DB::raw('MIN(id) as first_id'),
            DB::raw('MIN(karyawan_id) as karyawan_id'),
            DB::raw('MIN(cuti_id) as cuti_id'),
            DB::raw('MIN(status) as status'),
            DB::raw('MIN(alasan_cuti) as alasan_cuti'),
            DB::raw('MIN(note_approval) as note_approval'),
            DB::raw('MIN(approved_at) as approved_at'),
            DB::raw('MIN(created_by_id) as created_by_id'),
            DB::raw('MIN(updated_by_id) as updated_by_id'),
            DB::raw('MIN(created_at) as created_at'),
            DB::raw('MIN(updated_at) as updated_at'),
            DB::raw('MIN(start_date) as start_date'),
            DB::raw('MAX(end_date) as end_date'),
            DB::raw('COUNT(*) as bundle_count'),
            DB::raw('MIN(undangan_nikah) as undangan_nikah') // ✅ TAMBAH INI
        ])
        ->groupBy('referensi_id');

        // User biasa hanya lihat data dirinya
        if (!$isAdmin) {
            $subquery->where('karyawan_id', Auth::user()->karyawan->id);
        }

        // Filter berdasarkan karyawan (admin only)
        if ($request->filled('karyawan_id')) {
            $subquery->where('karyawan_id', $request->karyawan_id);
        }

        // Filter berdasarkan kategori cuti
        // Filter berdasarkan kategori cuti
        if ($request->filled('cuti_id')) {
            if ($request->cuti_id === 'cuti_tahunan') {
                $subquery->whereIn('cuti_id', [2, 3]);
            } elseif ($request->cuti_id === 'unpaid_leave') {
                $subquery->whereIn('cuti_id', [11, 21]); // ✅ GABUNG ID 11 & 21
            } else {
                $subquery->where('cuti_id', $request->cuti_id);
            }
        }

        // Filter berdasarkan status
        if ($request->filled('status')) {
            $subquery->where('status', $request->status);
        }

        // Filter berdasarkan range tanggal (pakai HAVING karena pakai agregat)
        if ($request->filled('start_date')) {
            $subquery->havingRaw('MIN(start_date) >= ?', [$request->start_date]);
        }

        if ($request->filled('end_date')) {
            $subquery->havingRaw('MAX(end_date) <= ?', [$request->end_date]);
        }

        // ✅ STEP 2: Execute subquery
        $grouped = $subquery->get();

        // ✅ STEP 3: Load relations secara batch (optimized)
        $karyawanIds = $grouped->pluck('karyawan_id')->unique()->filter()->toArray();
        $cutiIds = $grouped->pluck('cuti_id')->unique()->filter()->toArray();
        $createdByIds = $grouped->pluck('created_by_id')->unique()->filter()->toArray();
        $updatedByIds = $grouped->pluck('updated_by_id')->unique()->filter()->toArray();
        $userIds = array_unique(array_merge($createdByIds, $updatedByIds));

        // Eager load relations dalam 3 query
        $karyawans = \App\Models\Karyawan::whereIn('id', $karyawanIds)
            ->select('id', 'nama_lengkap')
            ->get()
            ->keyBy('id');
        
        $cutis = \App\Models\Cuti::whereIn('id', $cutiIds)
            ->select('id', 'kategori_cuti', 'is_half_day')
            ->get()
            ->keyBy('id');
        
        $users = \App\Models\User::whereIn('id', $userIds)
            ->select('id', 'name')
            ->get()
            ->keyBy('id');

        // ✅ STEP 4: Search filter (di collection, karena sudah di-group)
        if ($request->filled('search_value')) {
            $search = strtolower($request->search_value);
            $grouped = $grouped->filter(function($row) use ($search, $karyawans) {
                $karyawan = $karyawans->get($row->karyawan_id);
                $namaKaryawan = $karyawan ? strtolower($karyawan->nama_lengkap) : '';
                $alasanCuti = strtolower($row->alasan_cuti ?? '');
                $noteApproval = strtolower($row->note_approval ?? '');
                
                return str_contains($namaKaryawan, $search) ||
                    str_contains($alasanCuti, $search) ||
                    str_contains($noteApproval, $search);
            });
        }

        // ✅ STEP 5: Sort - Pending selalu di atas
        $grouped = $grouped->sort(function($a, $b) {
            // 1. Pending selalu menang
            if ($a->status === 'pending' && $b->status !== 'pending') return -1;
            if ($a->status !== 'pending' && $b->status === 'pending') return 1;
            
            // 2. Kalo sama-sama pending atau sama-sama bukan pending, sort by created_at desc
            return $b->created_at <=> $a->created_at;
        })->values();
        // ✅ STEP 6: Transform ke bundle objects
        $bundledRecords = $grouped->map(function($row) use ($karyawans, $cutis, $users, $isAdmin) {
        return (object)[
            'id' => $row->first_id,
            'referensi_id' => $row->referensi_id,
            'karyawan_id' => $row->karyawan_id,
            'karyawan' => $karyawans->get($row->karyawan_id),
            'cuti' => $cutis->get($row->cuti_id),
            'start_date' => $row->start_date,
            'end_date' => $row->end_date,
            'status' => $row->status,
            'alasan_cuti' => $row->alasan_cuti,
            'note_approval' => $row->note_approval,
            'approved_at' => $row->approved_at,
            'created_by_id' => $row->created_by_id,
            'updated_by_id' => $row->updated_by_id,
            'createdBy' => $users->get($row->created_by_id),
            'updatedBy' => $users->get($row->updated_by_id),
            'created_at' => $row->created_at,
            'updated_at' => $row->updated_at,
            'bundle_count' => $row->bundle_count,
            'is_admin' => $isAdmin,
            'undangan_nikah' => $row->undangan_nikah, // ✅ TAMBAH INI
        ];
    })->values(); // Reset keys

        return DataTables::of($bundledRecords)
            ->addIndexColumn()
            ->addColumn('nama_karyawan', fn($row) => $row->karyawan->nama_lengkap ?? '-')
            ->addColumn('kategori_cuti', function($row) {
                if ($row->bundle_count > 1) {
                    return '<span class="badge badge-light-primary">Cuti Tahunan (' . $row->bundle_count . ' record)</span>';
                }
                return $row->cuti->kategori_cuti ?? '-';
            })
           ->addColumn('start_date', function($row) {
                return $row->start_date ? \Carbon\Carbon::parse($row->start_date)->translatedFormat('j F Y') : '-';
            })
            ->addColumn('end_date', function($row) {
                return $row->end_date ? \Carbon\Carbon::parse($row->end_date)->translatedFormat('j F Y') : '-';
            })
            ->addColumn('jumlah_hari', function ($row) {
                // ✅ Query bundle items hanya untuk bundle
                if ($row->bundle_count > 1) {
                    $bundleItems = PengajuanCuti::select('start_date', 'end_date', 'cuti_id')
                        ->where('referensi_id', $row->referensi_id)
                        ->get();
                    
                    // Load cuti relation untuk bundle items
                    $cutiIds = $bundleItems->pluck('cuti_id')->unique()->toArray();
                    $cutis = \App\Models\Cuti::whereIn('id', $cutiIds)
                        ->select('id', 'is_half_day')
                        ->get()
                        ->keyBy('id');
                    
                    $totalHari = $bundleItems->sum(function($item) use ($cutis) {
                        $cuti = $cutis->get($item->cuti_id);
                        $start = \Carbon\Carbon::parse($item->start_date);
                        $end = \Carbon\Carbon::parse($item->end_date);
                        $days = $this->pengajuanCutiService->countCalendarDays($start, $end);
                        
                        if ($cuti && $cuti->is_half_day == 1) {
                            return $days * 0.5;
                        }
                        return $days;
                    });
                } else {
                    // Single record
                    $start = \Carbon\Carbon::parse($row->start_date);
                    $end = \Carbon\Carbon::parse($row->end_date);
                    $totalHari = $this->pengajuanCutiService->countCalendarDays($start, $end);
                    
                    if ($row->cuti && $row->cuti->is_half_day == 1) {
                        $totalHari = $totalHari * 0.5;
                    }
                }
                
                return '<span class="badge badge-light-info fw-bold">' . $totalHari . ' hari</span>';
            })
            ->addColumn('status_badge', function ($row) {
                $color = match ($row->status) {
                    'approved' => 'success',
                    'reject' => 'danger',
                    default => 'warning',
                };
                $text = match ($row->status) {
                    'approved' => 'Approved',
                    'reject' => 'Rejected',
                    default => 'Pending',
                };
                return '<span class="badge badge-light-' . $color . '">' . $text . '</span>';
            })
            ->addColumn('cuti_dipakai', function($row) {
                if ($row->bundle_count > 1) {
                    $cutiDipakai = PengajuanCuti::where('referensi_id', $row->referensi_id)
                        ->pluck('cuti_dipakai')
                        ->filter()
                        ->implode(', ');
                    return $cutiDipakai ?: '-';
                }
                
                // Single record - get dari detail
                $record = PengajuanCuti::find($row->id);
                return $record->cuti_dipakai ?: '-';
            })
            ->addColumn('undangan_nikah', function($row) {
                if ($row->undangan_nikah) {
                    return '<a href="/storage/' . $row->undangan_nikah . '" target="_blank" class="btn btn-sm btn-light-primary">
                        <i class="ki-duotone ki-file fs-3">
                            <span class="path1"></span>
                            <span class="path2"></span>
                        </i>
                        Lihat File
                    </a>';
                }
                return '-';
            })
            ->addColumn('action', function ($row) {
                if (!$row->is_admin) {
                    if ($row->status === 'pending') {
                        if ($row->bundle_count > 1) {
                            return '<button class="btn btn-icon btn-light-danger btn-sm deleteBtn" data-referensi-id="' . $row->referensi_id . '" title="Hapus">
                                        <i class="ki-duotone ki-trash fs-3">
                                            <span class="path1"></span>
                                            <span class="path2"></span>
                                            <span class="path3"></span>
                                            <span class="path4"></span>
                                            <span class="path5"></span>
                                        </i>
                                    </button>';
                        } else {
                            return '
                                <div class="d-flex justify-content-end gap-2">
                                    <button class="btn btn-icon btn-light-primary btn-sm editBtn" data-id="' . $row->id . '" title="Edit">
                                        <i class="ki-duotone ki-pencil fs-3">
                                            <span class="path1"></span>
                                            <span class="path2"></span>
                                        </i>
                                    </button>
                                    <button class="btn btn-icon btn-light-danger btn-sm deleteBtn" data-referensi-id="' . $row->referensi_id . '" title="Hapus">
                                        <i class="ki-duotone ki-trash fs-3">
                                            <span class="path1"></span>
                                            <span class="path2"></span>
                                            <span class="path3"></span>
                                            <span class="path4"></span>
                                            <span class="path5"></span>
                                        </i>
                                    </button>
                                </div>
                            ';
                        }
                    } else {
                        $badges = [
                            'approved' => 'success',
                            'reject' => 'danger',
                        ];
                        $text = [
                            'approved' => 'Approved',
                            'reject' => 'Rejected',
                        ];
                        $color = $badges[$row->status] ?? 'secondary';
                        $label = $text[$row->status] ?? 'Processed';
                        
                        return '<span class="badge badge-light-' . $color . '">' . $label . '</span>';
                    }
                }
                
                if ($row->bundle_count > 1) {
                    return '
                        <div class="d-flex justify-content-end gap-2">
                            <button class="btn btn-icon btn-light-info btn-sm expandBtn me-2" data-referensi-id="' . $row->referensi_id . '" title="Detail">
                                <i class="ki-duotone ki-down fs-3">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                            </button>
                            <button class="btn btn-icon btn-light-danger btn-sm deleteBtn" data-referensi-id="' . $row->referensi_id . '" title="Hapus">
                                <i class="ki-duotone ki-trash fs-3">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                    <span class="path3"></span>
                                    <span class="path4"></span>
                                    <span class="path5"></span>
                                </i>
                            </button>
                        </div>
                    ';
                } else {
                    return '
                        <div class="d-flex justify-content-end gap-2">
                            <button class="btn btn-icon btn-light-primary btn-sm editBtn" data-id="' . $row->id . '" title="Edit">
                                <i class="ki-duotone ki-pencil fs-3">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                            </button>
                            <button class="btn btn-icon btn-light-danger btn-sm deleteBtn" data-referensi-id="' . $row->referensi_id . '" title="Hapus">
                                <i class="ki-duotone ki-trash fs-3">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                    <span class="path3"></span>
                                    <span class="path4"></span>
                                    <span class="path5"></span>
                                </i>
                            </button>
                        </div>
                    ';
                }
            })
            ->addColumn('created_by', function($row){
                return $row->createdBy ? $row->createdBy->name : '-';
            })
            ->addColumn('updated_by', function($row){
                return $row->updatedBy ? $row->updatedBy->name : '-';
            })
            ->rawColumns(['status_badge', 'action', 'jumlah_hari', 'kategori_cuti', 'undangan_nikah'])
            ->make(true);
    }
    public function getDetail(Request $request)
    {
        try {
            $referensiId = $request->query('referensi_id'); // Gunakan query() bukan input()
            
            \Log::info('getDetail called', [
                'referensi_id' => $referensiId,
                'request_all' => $request->all()
            ]);
            
            if (!$referensiId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Referensi ID tidak ditemukan.'
                ], 400);
            }
            
            // Cari SEMUA record dengan referensi_id yang sama
            $records = PengajuanCuti::where('referensi_id', $referensiId)
                ->with(['cuti', 'periodeCuti'])
                ->orderBy('start_date', 'asc')
                ->get();
            
            \Log::info('Records found', ['count' => $records->count(), 'referensi_id' => $referensiId]);
            
            if ($records->isEmpty()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Data tidak ditemukan.'
                ], 404);
            }
            
            // Hanya return detail jika lebih dari 1 record (bundle)
            if ($records->count() <= 1) {
                return response()->json([
                    'success' => false,
                    'message' => 'Ini bukan bundle (hanya 1 record).'
                ], 400);
            }
            
            $data = $records->map(function($item) {
                $start = \Carbon\Carbon::parse($item->start_date);
                $end = \Carbon\Carbon::parse($item->end_date);
                $days = $this->pengajuanCutiService->countCalendarDays($start, $end);
                
                if ($item->cuti && $item->cuti->is_half_day == 1) {
                    $days = $days * 0.5;
                }
                
                return [
                    'id' => $item->id,
                    'kategori_cuti' => $item->cuti ? $item->cuti->kategori_cuti : '-',
                    'start_date_formatted' => $start->format('d/m/Y'),
                    'end_date_formatted' => $end->format('d/m/Y'),
                    'jumlah_hari' => $days,
                    'periode' => $item->periodeCuti ? $item->periodeCuti->periode_tahun : '-',
                    'cuti_dipakai' => $item->cuti_dipakai ?: '-'
                ];
            });
            
            return response()->json([
                'success' => true,
                'data' => $data,
                'total_records' => $records->count()
            ]);
            
        } catch (\Exception $e) {
            \Log::error('Error getDetail: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }
    // ============================================ START REPORT CUTI BAWAHAN ========================================================
    public function approvalCutiIndex(Request $request)
    {
        $filter = $request->input('filter');
        $status = $request->input('status');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $karyawanId = $request->input('karyawan_id'); // 🔥 TAMBAH INI
         $cutiId = $request->input('cuti_id'); // 🔥 TAMBAH INI
        
        return view('dashboard.dashboard-user.approval-cuti.index', compact(
            'filter', 
            'status', 
            'startDate', 
            'endDate',
            'cutiId', // 🔥 TAMBAH INI
            'karyawanId' // 🔥 TAMBAH INI
        ));
    }
    public function getDataApprovalCuti(Request $request)
    {
        $user = Auth::user();
        $karyawan = $user->karyawan;

        if (!$karyawan) {
            return DataTables::of([])->make(true);
        }

        

        $query = PengajuanCuti::with(['karyawan.user', 'cuti'])
            ->where('atasan_id', $karyawan->id);

            // Filter berdasarkan karyawan_id spesifik
        if ($request->has('karyawan_id') && $request->karyawan_id != '') {
            $query->where('karyawan_id', $request->karyawan_id);
        }

        // 🔥 TAMBAH INI - Filter berdasarkan cuti_id
        if ($request->has('cuti_id') && $request->cuti_id != '') {
            if ($request->cuti_id === 'unpaid_leave') {
                // Filter khusus ID 11 & 21
                $query->whereIn('cuti_id', [11, 21]);
            }
            // Kalau nanti lu mau handle filter lain, tambahin elseif disini
        }

        // Filter berdasarkan status
        if ($request->has('status') && $request->status != '') {
            $query->where('status', $request->status);
        }


        // Filter berdasarkan preset time range
        if ($request->has('filter') && $request->filter != '') {
            $startDate = $this->getStartDateFromFilter($request->filter);
            if ($startDate) {
                $query->where('start_date', '>=', $startDate);
            }
        }

        // Filter berdasarkan custom date range
        if ($request->has('start_date') && $request->start_date != '') {
            $query->whereDate('start_date', '>=', $request->start_date);
        }
        
        if ($request->has('end_date') && $request->end_date != '') {
            $query->whereDate('start_date', '<=', $request->end_date);
        }

        // Urutan
        $query->orderByRaw("
            CASE 
                WHEN status = 'pending' THEN 1
                WHEN status = 'approved' THEN 2
                WHEN status = 'rejected' THEN 3
                ELSE 4
            END
        ")->orderBy('created_at', 'desc');

        // Ambil semua data dulu
        $allRecords = $query->get();

        // ✅ GROUP BY REFERENSI_ID
        $bundledRecords = collect();
        $processedReferensi = [];

        foreach ($allRecords as $record) {
            $referensiId = $record->referensi_id;
            
            // Skip jika referensi_id ini sudah diproses
            if (in_array($referensiId, $processedReferensi)) {
                continue;
            }
            
            // Ambil semua record dengan referensi_id yang sama
            $bundleItems = $allRecords->where('referensi_id', $referensiId);
            
            // Buat bundle object
            $bundle = (object)[
                'id' => $bundleItems->first()->id,
                'referensi_id' => $referensiId,
                'karyawan_id' => $bundleItems->first()->karyawan_id,
                'karyawan' => $bundleItems->first()->karyawan,
                'cuti' => $bundleItems->first()->cuti,
                'start_date' => $bundleItems->min('start_date'),
                'end_date' => $bundleItems->max('end_date'),
                'status' => $bundleItems->first()->status,
                'alasan_cuti' => $bundleItems->first()->alasan_cuti,
                'note_approval' => $bundleItems->first()->note_approval,
                'approved_at' => $bundleItems->first()->approved_at,
                'bundle_count' => $bundleItems->count(),
                'bundle_items' => $bundleItems,
                'cuti_dipakai_combined' => $bundleItems->pluck('cuti_dipakai')->filter()->implode(', ')
            ];
            
            $bundledRecords->push($bundle);
            $processedReferensi[] = $referensiId;
        }

        return DataTables::of($bundledRecords)
            ->addIndexColumn()
            ->addColumn('nama_karyawan', fn($row) => $row->karyawan->nama_lengkap ?? '-')
            ->addColumn('kategori_cuti', function($row) {
                // Tampilkan "Bundle" jika lebih dari 1 record
                if ($row->bundle_count > 1) {
                    return '<span class="badge badge-light-primary">Bundle (' . $row->bundle_count . ' record)</span>';
                }
                return $row->cuti->kategori_cuti ?? '-';
            })
            ->addColumn('tanggal', function($row) {
                $start = date('d M Y', strtotime($row->start_date));
                $end = date('d M Y', strtotime($row->end_date));
                return $start . ' s/d ' . $end;
            })
            ->addColumn('jumlah_hari', function ($row) {
                // Hitung total hari dari semua bundle items
                $totalHari = $row->bundle_items->sum(function($item) {
                    $start = \Carbon\Carbon::parse($item->start_date);
                    $end = \Carbon\Carbon::parse($item->end_date);
                    $days = $this->pengajuanCutiService->countCalendarDays($start, $end);
                    
                    if ($item->cuti && $item->cuti->is_half_day == 1) {
                        return $days * 0.5;
                    }
                    return $days;
                });
                
                return '<span class="badge badge-light-info fw-bold">' . $totalHari . ' hari</span>';
            })
            ->addColumn('status_badge', function ($row) {
                $badges = [
                    'pending' => '<span class="badge badge-light-warning">Menunggu</span>',
                    'approved' => '<span class="badge badge-light-success">Disetujui</span>',
                    'reject' => '<span class="badge badge-light-danger">Ditolak</span>',
                ];
                return $badges[$row->status] ?? '<span class="badge badge-light-secondary">Unknown</span>';
            })
            ->addColumn('note_approval', function ($row) {
                if ($row->note_approval) {
                    return '<div class="text-gray-700">' . nl2br(htmlspecialchars($row->note_approval)) . '</div>';
                }
                return '<span class="text-muted fst-italic">Tidak ada catatan</span>';
            })
            ->addColumn('alasan_cuti', fn($row) => $row->alasan_cuti ?: '-')
            ->rawColumns(['jumlah_hari', 'status_badge', 'note_approval', 'kategori_cuti'])
            ->make(true);
    }
    public function getSaldoCuti($karyawanId)
    {
        $periodeAktif = $this->periodeCutiService->getActivePeriod();
        
        if (!$periodeAktif) {
            return response()->json([
                'success' => false,
                'message' => 'Periode cuti belum dibuat'
            ], 404);
        }
        
        $saldo = SaldoCutisView::where('karyawan_id', $karyawanId)
            ->where('periode_cuti_id', $periodeAktif->id)
            ->first();
        
        if (!$saldo) {
            return response()->json([
                'success' => false,
                'message' => 'Data saldo tidak ditemukan'
            ], 404);
        }

        $sisaRollover = 0;
        $periodeRollover = $this->periodeCutiService->getRolloverPeriod();
        if ($periodeRollover) {
            $saldoRollover = SaldoCutisView::where('karyawan_id', $karyawanId)
                ->where('periode_cuti_id', $periodeRollover->id)
                ->first();
            $sisaRollover = $saldoRollover ? max(0, (float) $saldoRollover->sisa_cuti) : 0;
        }
        
        return response()->json([
            'success' => true,
            'data' => [
                'periode_tahun' => $saldo->periode_tahun,
                'sisa_cuti' => (float) $saldo->sisa_cuti,
                'sisa_rollover' => $sisaRollover,
            ]
        ]);
    }

    private function getStartDateFromFilter($filter)
    {
        return match($filter) {
            '1_day' => now()->subDay(),
            '7_days' => now()->subDays(7),
            '1_month' => now()->subMonth(),
            '2_months' => now()->subMonths(2),
            '3_months' => now()->subMonths(3),
            default => null,
        };
    }

    // ============================================ END REPORT CUTI BAWAHAN ========================================================

    // ============================================ START REPORT CUTI PENDING BAWAHAN ==============================================

    public function getDataApprovalCutiPendingBawahan(Request $request)
    {
        $user = Auth::user();
        $karyawan = $user->karyawan;

        if (!$karyawan) {
            return DataTables::of([])->make(true);
        }

        $query = PengajuanCuti::with(['karyawan.user', 'cuti'])
            ->where('atasan_id', $karyawan->id)
            ->where('status', 'pending');

        $query->orderByRaw("
            CASE 
                WHEN status = 'pending' THEN 1
                WHEN status = 'approved' THEN 2
                WHEN status = 'rejected' THEN 3
                ELSE 4
            END
        ")->orderBy('created_at', 'desc');

        // Ambil semua data
        $allRecords = $query->get();

        // ✅ GROUP BY REFERENSI_ID (seperti di getData())
        $bundledRecords = collect();
        $processedReferensi = [];

        foreach ($allRecords as $record) {
            $referensiId = $record->referensi_id;
            
            // Skip jika referensi_id ini sudah diproses
            if (in_array($referensiId, $processedReferensi)) {
                continue;
            }
            
            // Ambil semua record dengan referensi_id yang sama
            $bundleItems = $allRecords->where('referensi_id', $referensiId);
            
            // Buat bundle object
            $bundle = (object)[
                'id' => $bundleItems->first()->id,
                'referensi_id' => $referensiId,
                'karyawan_id' => $bundleItems->first()->karyawan_id,
                'karyawan' => $bundleItems->first()->karyawan,
                'cuti' => $bundleItems->first()->cuti,
                'start_date' => $bundleItems->min('start_date'),
                'end_date' => $bundleItems->max('end_date'),
                'status' => $bundleItems->first()->status,
                'alasan_cuti' => $bundleItems->first()->alasan_cuti,
                'note_approval' => $bundleItems->first()->note_approval,
                'approved_at' => $bundleItems->first()->approved_at,
                'bundle_count' => $bundleItems->count(),
                'bundle_items' => $bundleItems,
                'cuti_dipakai_combined' => $bundleItems->pluck('cuti_dipakai')->filter()->implode(', ')
            ];
            
            $bundledRecords->push($bundle);
            $processedReferensi[] = $referensiId;
        }

        return DataTables::of($bundledRecords)
            ->addIndexColumn()
            ->addColumn('nama_karyawan', fn($row) => $row->karyawan->nama_lengkap ?? '-')
            ->addColumn('kategori_cuti', function($row) {
                // Tampilkan "Bundle" jika lebih dari 1 record
                if ($row->bundle_count > 1) {
                    return '<span class="badge badge-light-primary">Bundle (' . $row->bundle_count . ' record)</span>';
                }
                return $row->cuti->kategori_cuti ?? '-';
            })
            ->addColumn('tanggal', function($row) {
                $start = date('d M Y', strtotime($row->start_date));
                $end = date('d M Y', strtotime($row->end_date));
                return $start . ' s/d ' . $end;
            })
            ->addColumn('jumlah_hari', function ($row) {
                // Hitung total hari dari semua bundle items
                $totalHari = $row->bundle_items->sum(function($item) {
                    $start = \Carbon\Carbon::parse($item->start_date);
                    $end = \Carbon\Carbon::parse($item->end_date);
                    $days = $this->pengajuanCutiService->countCalendarDays($start, $end);
                    
                    if ($item->cuti && $item->cuti->is_half_day == 1) {
                        return $days * 0.5;
                    }
                    return $days;
                });
                
                return '<span class="badge badge-light-info fw-bold">' . $totalHari . ' hari</span>';
            })
            ->addColumn('status_badge', function ($row) {
                $badges = [
                    'pending' => '<span class="badge badge-light-warning">Menunggu</span>',
                    'approved' => '<span class="badge badge-light-success">Disetujui</span>',
                    'reject' => '<span class="badge badge-light-danger">Ditolak</span>',
                ];
                return $badges[$row->status] ?? '<span class="badge badge-light-secondary">Unknown</span>';
            })
            ->addColumn('note_approval', function ($row) {
                if ($row->note_approval) {
                    return '<div class="text-gray-700">' . nl2br(htmlspecialchars($row->note_approval)) . '</div>';
                }
                return '<span class="text-muted fst-italic">Tidak ada catatan</span>';
            })
            ->addColumn('alasan_cuti', fn($row) => $row->alasan_cuti ?: '-')
            ->addColumn('action', function ($row) {
                if ($row->status === 'pending') {
                    $startFormatted = date('d M Y', strtotime($row->start_date));
                    $endFormatted = date('d M Y', strtotime($row->end_date));
                    $days = $row->bundle_items->sum(function ($item) {
                        $s = \Carbon\Carbon::parse($item->start_date);
                        $e = \Carbon\Carbon::parse($item->end_date);
                        $d = $this->pengajuanCutiService->countCalendarDays($s, $e);
                        return ($item->cuti && $item->cuti->is_half_day == 1) ? $d * 0.5 : $d;
                    });
                    
                    return '
                        <button class="btn btn-icon btn-light-success btn-sm approveBtn" 
                            data-id="' . $row->id . '"
                            data-karyawan-id="' . $row->karyawan_id . '"
                            data-nama="' . ($row->karyawan->nama_lengkap ?? '-') . '"
                            data-kategori="' . ($row->cuti->kategori_cuti ?? '-') . '"
                            data-start="' . $startFormatted . '"
                            data-end="' . $endFormatted . '"
                            data-hari="' . $days . '"
                            data-alasan="' . htmlspecialchars($row->alasan_cuti) . '"
                            title="Proses Persetujuan">
                            <i class="ki-duotone ki-check-circle fs-2">
                                <span class="path1"></span>
                                <span class="path2"></span>
                            </i>
                        </button>
                    ';
                }
                
                return '<span class="badge badge-light-secondary">Sudah Diproses</span>';
            })
            ->rawColumns(['jumlah_hari', 'status_badge', 'action', 'note_approval', 'kategori_cuti'])
            ->make(true);
    }
    // ============================================ END REPORT CUTI PENDING BAWAHAN ==============================================

   public function approve(Request $request, $id)
{
    $validator = Validator::make($request->all(), [
        'status' => 'required|in:approved,reject',
        'note_approval' => 'nullable|string|max:255'
    ]);

    if ($validator->fails()) {
        return response()->json([
            'success' => false,
            'errors' => $validator->errors()
        ], 422);
    }

    try {
        $cuti = PengajuanCuti::with('cuti')->findOrFail($id);
        $user = Auth::user();
        
        // Pastikan hanya atasan yang boleh approve
        if ($cuti->atasan_id !== $user->karyawan->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses untuk menyetujui pengajuan ini.'
            ], 403);
        }

        // ✅ AMBIL SEMUA RECORD DALAM BUNDLE (null-safe jika record lama belum punya referensi_id)
        $referensiId = $cuti->referensi_id;
        $recordsToUpdate = !empty($referensiId)
            ? PengajuanCuti::with('cuti')->where('referensi_id', $referensiId)->get()
            : collect([$cuti]);

        if ($recordsToUpdate->isEmpty()) {
            $recordsToUpdate = collect([$cuti]);
        }

        // ✅ VALIDASI: Cek log bentrok di SELURUH tanggal bundle (kecuali half day)
        if ($request->status === 'approved') {
            $dates = [];
            foreach ($recordsToUpdate as $record) {
                $isRecordHalfDay = optional($record->cuti)->is_half_day == 1;
                if ($isRecordHalfDay) {
                    continue;
                }

                $startDate = Carbon::parse($record->start_date)->startOfDay();
                $endDate = Carbon::parse($record->end_date)->startOfDay();

                for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
                    $dates[] = $date->format('Y-m-d');
                }
            }

            $dates = array_values(array_unique($dates));

            if (!empty($dates)) {
                $bundleIds = $recordsToUpdate->pluck('id')->all();

                $existingLogs = DB::table('v_daily_attendance_log')
                    ->where('karyawan_id', $cuti->karyawan_id)
                    ->whereIn('tanggal', $dates)
                    ->where(function ($query) use ($bundleIds) {
                        // Exclude semua record cuti milik bundle yang sedang diproses
                        $query->whereNotIn('tipe_log', ['cuti'])
                            ->orWhere(function ($q) use ($bundleIds) {
                                $q->where('tipe_log', 'cuti')
                                    ->whereNotIn('reference_id', $bundleIds);
                            });
                    })
                    ->get();

                if ($existingLogs->isNotEmpty()) {
                    $conflictDetails = $existingLogs->groupBy('tanggal')->map(function ($logs, $tanggal) {
                        $tipeNames = [
                            'attendance' => 'Absen',
                            'cuti' => 'Cuti',
                            'sakit' => 'Sakit',
                            'wfh' => 'WFH'
                        ];

                        $tipeLog = $logs->pluck('tipe_log')->unique()->map(function ($tipe) use ($tipeNames) {
                            return $tipeNames[$tipe] ?? $tipe;
                        })->join(', ');

                        return Carbon::parse($tanggal)->format('d/m/Y') . ' (' . $tipeLog . ')';
                    })->values()->join(', ');

                    return response()->json([
                        'success' => false,
                        'message' => "Tidak dapat menyetujui pengajuan. Karyawan sudah memiliki log kehadiran pada tanggal: {$conflictDetails}"
                    ], 400);
                }
            }
        }

        // ✅ UPDATE SEMUA RECORD dengan referensi_id yang sama
        foreach ($recordsToUpdate as $record) {
            $record->update([
                'status' => $request->status,
                'note_approval' => $request->note_approval,
                'approved_at' => now(),
                'updated_by_id' => Auth::id()
            ]);
        }

        $statusText = $request->status === 'approved' ? 'disetujui' : 'ditolak';
        $recordCount = $recordsToUpdate->count();
        
        return response()->json([
            'success' => true,
            'message' => "Pengajuan cuti berhasil {$statusText} ({$recordCount} record)."
        ]);

    } catch (\Exception $e) {
        \Log::error('Error approve cuti: ' . $e->getMessage(), [
            'trace' => $e->getTraceAsString()
        ]);
        
        return response()->json([
            'success' => false,
            'message' => 'Terjadi kesalahan: ' . $e->getMessage()
        ], 500);
    }
}
 public function show($id)
{
}

public function checkSaldoCuti(Request $request)
{
    try {
        $user = Auth::user();

        // Admin skip
        if ($user->role === 'admin') {
            return response()->json(['over_budget' => false, 'saldo_info' => null]);
        }

        $karyawan = $user->karyawan;
        if (!$karyawan) {
            return response()->json(['over_budget' => false, 'saldo_info' => null]);
        }

        $periodeAktif = $this->periodeCutiService->getActivePeriod();
        if (!$periodeAktif) {
            return response()->json(['over_budget' => false, 'saldo_info' => null]);
        }

        $saldo = DB::table('saldo_cutis_view')
            ->where('karyawan_id', $karyawan->id)
            ->where('periode_cuti_id', $periodeAktif->id)
            ->first();

        if (!$saldo) {
            return response()->json(['over_budget' => false, 'saldo_info' => null]);
        }

        $tahunSekarang = $this->periodeCutiService->extractStartYear($periodeAktif);
        $sisaCuti = (float) ($saldo->sisa_cuti ?? 0);

        // Tidak ada lagi blokir over_budget: karyawan bebas mengajukan cuti tahunan hingga minus.
        // Tetap kirim info saldo untuk ditampilkan sebagai notice informatif (non-blocking) jika <= 0.
        return response()->json([
            'over_budget' => false,
            'is_minus_or_empty' => $sisaCuti <= 0,
            'saldo_info' => [
                'jatah_tahunan'   => (float) ($saldo->jatah_tahunan ?? 0),
                'jatah_berjalan'  => (float) ($saldo->jatah_berjalan ?? 0),
                'additional_cuti' => (float) ($saldo->additional_cuti ?? 0),
                'cuti_terpakai'   => (float) ($saldo->cuti_terpakai ?? 0),
                'sisa_cuti'       => $sisaCuti,
                'periode_tahun'   => $periodeAktif->periode_tahun,
                'tahun_sekarang'  => $tahunSekarang,
            ]
        ]);

    } catch (\Exception $e) {
        \Log::error('checkSaldoCuti error: ' . $e->getMessage());
        return response()->json(['over_budget' => false, 'saldo_info' => null]);
    }
}


public function store(Request $request)
{
    $user = Auth::user();
    $isAdmin = $user->role === 'admin';

    // === VALIDASI DASAR ===
    $rules = [
        'start_date' => 'required|date',
        'end_date'   => 'required|date|after_or_equal:start_date',
        'alasan_cuti' => 'required|string|max:255',
        'cuti_id'    => 'required|exists:cutis,id',
    ];

    if (in_array($request->cuti_id, [7, 17])) {
        $rules['undangan_nikah'] = 'required|file|mimes:pdf,jpg,jpeg,png|max:2048';
    }

    if ($isAdmin) {
        $rules['karyawan_id'] = 'required|exists:karyawans,id';
        $rules['status']      = 'nullable|in:pending,approved,reject';
    }

    $validator = Validator::make($request->all(), $rules);
    if ($validator->fails()) {
        return response()->json([
            'success' => false,
            'errors'  => $validator->errors()
        ], 422);
    }

    if (!$isAdmin && in_array((int) $request->cuti_id, self::UNPAID_LEAVE_IDS, true)) {
        return response()->json([
            'success' => false,
            'message' => 'Kategori Unpaid Leave tidak tersedia untuk pengajuan karyawan. Silakan gunakan Cuti Tahunan.'
        ], 422);
    }

    try {
        $data = $request->only(['alasan_cuti', 'cuti_id']);
        $data['start_date']     = Carbon::parse($request->start_date)->format('Y-m-d');
        $data['end_date']       = Carbon::parse($request->end_date)->format('Y-m-d');
        if (!$isAdmin && in_array((int) $request->cuti_id, self::CALENDAR_DAY_LEAVE_IDS, true)) {
            $data['end_date'] = Carbon::parse($data['start_date'])->addDays(89)->format('Y-m-d');
            $request->merge(['end_date' => $data['end_date']]);
        }
        $data['status']         = $isAdmin ? ($request->status ?? 'pending') : 'pending';
        $data['created_by_id']  = Auth::id();

        // === TENTUKAN KARYAWAN ===
        if ($isAdmin) {
            $data['karyawan_id'] = $request->karyawan_id;
            $karyawan            = Karyawan::find($request->karyawan_id);
            $data['atasan_id']   = $karyawan->atasan_id ?? null;
        } else {
            $karyawan            = $user->karyawan;
            $data['karyawan_id'] = $karyawan->id;
            $data['atasan_id']   = $karyawan->atasan_id ?? null;
        }

        if ($overlap = $this->pengajuanCutiService->findOverlap((int) $data['karyawan_id'], $data['start_date'], $data['end_date'])) {
            return response()->json(['success' => false, 'message' => $overlap], 422);
        }

        $cuti = \App\Models\Cuti::find($request->cuti_id);
        $plan = $this->workPlan((int) $data['karyawan_id'], $cuti, Carbon::parse($data['start_date']), Carbon::parse($data['end_date']));
        if ($planError = $this->workPlanError($plan, $cuti, $isAdmin, $data['start_date'], $data['end_date'])) {
            return response()->json(['success' => false, 'message' => $planError], 422);
        }

        // === VALIDASI DAILY LOG (HANYA UNTUK APPROVED) ===
        if ($isAdmin && $request->status === 'approved') {
            $isHalfDay = $cuti && $cuti->is_half_day == 1;

            if (!$isHalfDay) {
                $startDate = Carbon::parse($request->start_date);
                $endDate   = Carbon::parse($request->end_date);
                $dates     = [];

                for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
                    $dates[] = $date->format('Y-m-d');
                }
                if ($plan !== null) {
                    $dates = $plan['dates'];
                }

                $existingLogs = DB::table('v_daily_attendance_log')
                    ->where('karyawan_id', $data['karyawan_id'])
                    ->whereIn('tanggal', $dates)
                    ->get();

                if ($existingLogs->isNotEmpty()) {
                    $conflictDetails = $existingLogs->groupBy('tanggal')->map(function ($logs, $tanggal) {
                        $tipeNames = [
                            'attendance' => 'Absen',
                            'cuti'       => 'Cuti',
                            'sakit'      => 'Sakit',
                            'wfh'        => 'WFH'
                        ];
                        $tipeLog = $logs->pluck('tipe_log')->unique()->map(fn($t) => $tipeNames[$t] ?? $t)->join(', ');
                        return Carbon::parse($tanggal)->format('d/m/Y') . ' (' . $tipeLog . ')';
                    })->values()->join(', ');

                    return response()->json([
                        'success' => false,
                        'message' => "Tidak dapat menyetujui pengajuan. Karyawan sudah memiliki log kehadiran pada tanggal: {$conflictDetails}"
                    ], 400);
                }
            }

            $data['approved_at'] = now();
        }

        $data['note_approval'] = $request->note_approval ?? null;
        // Handle upload file undangan nikah
        if (in_array($request->cuti_id, [7, 17]) && $request->hasFile('undangan_nikah')) {
            $file = $request->file('undangan_nikah');
            $fileName = 'undangan_nikah_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $filePath = $file->storeAs('undangan_nikah', $fileName, 'public');
            $data['undangan_nikah'] = $filePath;
        }

        // === HITUNG & ALOKASIKAN PENGAJUAN CUTI VIA SERVICE ===
        if ($cuti && $cuti->status_saldo == 1) {
            $start = Carbon::parse($request->start_date);
            $end = Carbon::parse($request->end_date);

            $records = $this->pengajuanCutiService->buildAllocationRecords(
                (int) $data['karyawan_id'],
                $start,
                $end,
                $cuti,
                $data,
                workDates: $plan['dates'] ?? null
            );

            DB::transaction(function () use ($records) {
                $this->pengajuanCutiService->createBundle($records);
            });

            return response()->json([
                'success' => true,
                'message' => 'Pengajuan cuti berhasil ditambahkan.' . $this->workPlanNote($plan),
            ]);
        } else {
            // Cuti tidak memotong saldo (misal: cuti nikah, unpaid leave admin, dll)
            DB::transaction(function () use ($data, $plan) {
                $this->pengajuanCutiService->createBundle($this->nonSaldoRecords($data, $plan));
            });

            return response()->json([
                'success' => true,
                'message' => 'Pengajuan cuti berhasil ditambahkan.' . $this->workPlanNote($plan),
            ]);
        }

    } catch (InvalidArgumentException $e) {
        return response()->json([
            'success' => false,
            'message' => $e->getMessage()
        ], 400);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Terjadi kesalahan: ' . $e->getMessage()
        ], 500);
    }
}




        public function edit($id)
    {
        $data = PengajuanCuti::findOrFail($id);
        
        // Format date-only (tanpa jam) untuk frontend
        if ($data->start_date) {
            $data->start_date = date('Y-m-d', strtotime($data->start_date));
        }
        if ($data->end_date) {
            $data->end_date = date('Y-m-d', strtotime($data->end_date));
        }
        
        return response()->json($data);
    }

   public function update(Request $request, $id)
{
    $pengajuan = PengajuanCuti::with('cuti')->findOrFail($id);
    $user = Auth::user();
    $isAdmin = $user->role === 'admin';

    // ✅ CEK: Apakah ini bundle? (null-safe untuk record lama dengan referensi_id NULL)
    $isBundleRecord = !empty($pengajuan->referensi_id)
        && PengajuanCuti::where('referensi_id', $pengajuan->referensi_id)->count() > 1;

    if ($isBundleRecord) {
        return response()->json([
            'success' => false,
            'message' => 'Pengajuan bundle tidak bisa diedit. Silakan hapus dan buat pengajuan baru.'
        ], 403);
    }

    // === VALIDASI ===
    $rules = [
        'start_date'  => 'required|date',
        'end_date'    => 'required|date|after_or_equal:start_date',
        'alasan_cuti' => 'required|string|max:255',
        'cuti_id'     => 'required|exists:cutis,id',
    ];

    if (in_array($request->cuti_id, [7, 17])) {
        $rules['undangan_nikah'] = 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048';
    }

    if ($isAdmin) {
        $rules['karyawan_id'] = 'required|exists:karyawans,id';
        $rules['status']      = 'nullable|in:pending,approved,reject';
    }

    $validator = Validator::make($request->all(), $rules);
    if ($validator->fails()) {
        return response()->json([
            'success' => false,
            'errors'  => $validator->errors()
        ], 422);
    }

    if (!$isAdmin && in_array((int) $request->cuti_id, self::UNPAID_LEAVE_IDS, true)) {
        return response()->json([
            'success' => false,
            'message' => 'Kategori Unpaid Leave tidak tersedia untuk pengajuan karyawan. Silakan gunakan Cuti Tahunan.'
        ], 422);
    }

    try {
        $data = $request->only(['alasan_cuti', 'cuti_id']);
        $data['start_date']    = Carbon::parse($request->start_date)->format('Y-m-d');
        $data['end_date']      = Carbon::parse($request->end_date)->format('Y-m-d');
        if (!$isAdmin && in_array((int) $request->cuti_id, self::CALENDAR_DAY_LEAVE_IDS, true)) {
            $data['end_date'] = Carbon::parse($data['start_date'])->addDays(89)->format('Y-m-d');
            $request->merge(['end_date' => $data['end_date']]);
        }
        $data['updated_by_id'] = Auth::id();
        $data['created_by_id'] = $pengajuan->created_by_id; // preserve created_by

        // === TENTUKAN KARYAWAN ===
        if ($isAdmin) {
            $data['karyawan_id'] = $request->karyawan_id;
            $karyawan = Karyawan::find($request->karyawan_id);
            $data['atasan_id'] = $karyawan->atasan_id ?? null;
            $data['status']    = $request->status ?? $pengajuan->status;
            $data['note_approval'] = $request->note_approval ?? $pengajuan->note_approval;
        } else {
            $karyawan = $user->karyawan;
            $data['karyawan_id'] = $karyawan->id;
            $data['atasan_id']   = $karyawan->atasan_id ?? null;
            $data['status']      = $pengajuan->status; // user biasa tidak bisa ubah status
            $data['note_approval'] = $pengajuan->note_approval;
        }

        if (in_array($data['status'], ['pending', 'approved'], true)
            && ($overlap = $this->pengajuanCutiService->findOverlap((int) $data['karyawan_id'], $data['start_date'], $data['end_date'], (int) $pengajuan->id))) {
            return response()->json(['success' => false, 'message' => $overlap], 422);
        }

        $karyawanId = $data['karyawan_id'];
        $cuti = \App\Models\Cuti::find($request->cuti_id);
        $plan = $this->workPlan((int) $karyawanId, $cuti, Carbon::parse($data['start_date']), Carbon::parse($data['end_date']));
        if ($planError = $this->workPlanError($plan, $cuti, $isAdmin, $data['start_date'], $data['end_date'])) {
            return response()->json(['success' => false, 'message' => $planError], 422);
        }

        // === VALIDASI DAILY LOG (HANYA UNTUK APPROVED) ===
        if ($data['status'] === 'approved') {
            $isHalfDay = $cuti && $cuti->is_half_day == 1;

            if (!$isHalfDay) {
                $startDate = Carbon::parse($request->start_date);
                $endDate   = Carbon::parse($request->end_date);
                $dates     = [];

                for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
                    $dates[] = $date->format('Y-m-d');
                }
                if ($plan !== null) {
                    $dates = $plan['dates'];
                }

                $existingLogs = DB::table('v_daily_attendance_log')
                    ->where('karyawan_id', $karyawanId)
                    ->whereIn('tanggal', $dates)
                    ->where(function ($query) use ($pengajuan) {
                        $query->where('tipe_log', '!=', 'cuti')
                            ->orWhere(function ($q) use ($pengajuan) {
                                $q->where('tipe_log', 'cuti')
                                    ->where('reference_id', '!=', $pengajuan->id);
                            });
                    })
                    ->get();

                if ($existingLogs->isNotEmpty()) {
                    $conflictDetails = $existingLogs->groupBy('tanggal')->map(function ($logs, $tanggal) {
                        $tipeNames = ['attendance' => 'Absen', 'cuti' => 'Cuti', 'sakit' => 'Sakit', 'wfh' => 'WFH'];
                        $tipeLog = $logs->pluck('tipe_log')->unique()
                            ->map(fn($t) => $tipeNames[$t] ?? $t)->join(', ');
                        return Carbon::parse($tanggal)->format('d/m/Y') . ' (' . $tipeLog . ')';
                    })->values()->join(', ');

                    return response()->json([
                        'success' => false,
                        'message' => "Tidak dapat menyetujui pengajuan. Karyawan sudah memiliki log kehadiran pada tanggal: {$conflictDetails}"
                    ], 400);
                }
            }

            $data['approved_at'] = now();
        } else {
            $data['approved_at'] = null;
        }

        // === HANDLE FILE UNDANGAN NIKAH ===
        $undanganNikahPath = $pengajuan->undangan_nikah; // default: keep file lama

        if (in_array($request->cuti_id, [7, 17]) && $request->hasFile('undangan_nikah')) {
            if ($pengajuan->undangan_nikah && Storage::disk('public')->exists($pengajuan->undangan_nikah)) {
                Storage::disk('public')->delete($pengajuan->undangan_nikah);
            }
            $file     = $request->file('undangan_nikah');
            $fileName = 'undangan_nikah_' . time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $undanganNikahPath = $file->storeAs('undangan_nikah', $fileName, 'public');
        } elseif (!in_array($request->cuti_id, [7, 17])) {
            if ($pengajuan->undangan_nikah && Storage::disk('public')->exists($pengajuan->undangan_nikah)) {
                Storage::disk('public')->delete($pengajuan->undangan_nikah);
            }
            $undanganNikahPath = null;
        }

        $data['undangan_nikah'] = $undanganNikahPath;
        $pengajuanIdLama = $pengajuan->id;
        $referensiIdLama = $pengajuan->referensi_id;

        if ($cuti && $cuti->status_saldo == 1) {
            $start = Carbon::parse($request->start_date);
            $end   = Carbon::parse($request->end_date);

            // Hapus record lama (by ID, aman walau referensi_id NULL) dan insert ulang atomik
            DB::transaction(function () use ($pengajuanIdLama, $referensiIdLama, $karyawanId, $start, $end, $cuti, $data, $plan) {
                PengajuanCuti::where('id', $pengajuanIdLama)->delete();

                $allocated = $this->pengajuanCutiService->buildAllocationRecords(
                    (int) $karyawanId,
                    $start,
                    $end,
                    $cuti,
                    $data,
                    $referensiIdLama,
                    workDates: $plan['dates'] ?? null
                );

                $this->pengajuanCutiService->createBundle($allocated);
            });

            return response()->json(['success' => true, 'message' => 'Pengajuan cuti berhasil diperbarui.' . $this->workPlanNote($plan)]);
        } else {
            DB::transaction(function () use ($pengajuanIdLama, $data, $plan) {
                PengajuanCuti::where('id', $pengajuanIdLama)->delete();

                $this->pengajuanCutiService->createBundle($this->nonSaldoRecords($data, $plan));
            });

            return response()->json([
                'success' => true,
                'message' => 'Pengajuan cuti berhasil diperbarui.' . $this->workPlanNote($plan),
            ]);
        }

    } catch (InvalidArgumentException $e) {
        return response()->json([
            'success' => false,
            'message' => $e->getMessage()
        ], 400);
    } catch (\Exception $e) {
        \Log::error('Error update cuti: ' . $e->getMessage(), [
            'trace' => $e->getTraceAsString()
        ]);

        return response()->json([
            'success' => false,
            'message' => 'Terjadi kesalahan: ' . $e->getMessage()
        ], 500);
    }
}


// Tambah method baru di PengajuanCutiController

public function deleteByReferensi(Request $request)
{
    try {
        $referensiId = $request->referensi_id;
        
        if (!$referensiId) {
            return response()->json([
                'success' => false,
                'message' => 'Referensi ID tidak ditemukan.'
            ], 400);
        }

        $user = Auth::user();
        $isAdmin = $user->role === 'admin';

        $query = PengajuanCuti::where('referensi_id', $referensiId);

        if (!$isAdmin) {
            // Karyawan biasa hanya boleh hapus pengajuan miliknya sendiri yang masih pending
            $karyawanId = $user->karyawan->id ?? 0;
            $query->where('karyawan_id', $karyawanId)
                  ->where('status', 'pending');
        }
        
        // Hapus semua record dengan referensi_id yang sama
        $deleted = $query->delete();
        
        if ($deleted > 0) {
            return response()->json([
                'success' => true,
                'message' => "Berhasil menghapus {$deleted} record pengajuan cuti."
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => $isAdmin
                    ? 'Data tidak ditemukan.'
                    : 'Pengajuan tidak ditemukan atau sudah diproses (hanya pengajuan pending milik Anda yang dapat dihapus).'
            ], 404);
        }
        
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'message' => 'Terjadi kesalahan: ' . $e->getMessage()
        ], 500);
    }
}
    
}
