<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\User;
use App\Models\Karyawan;
use Illuminate\Http\Request;
use App\Models\PengajuanCuti;
use App\Models\PengajuanSakit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Validation\Rule; 
use Illuminate\Support\Facades\Validator; 
use App\Exports\PengajuanSakitExport;
use App\Services\WorkdayService;
use Maatwebsite\Excel\Facades\Excel;

class PengajuanSakitController extends Controller
{
    
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('manage-pengajuan-sakit')) {
                abort(403, 'Unauthorized action.');
            }

            return $next($request);
        });
    }
    public function index()
    {
        $isAdmin = Auth::user()->role === 'admin';

        // Karyawan: halaman Sakit baru (kalender, riwayat per bulan, form rentang). ?tampilan=lama = halaman lama.
        if (!$isAdmin && request('tampilan') !== 'lama') {
            $workdays = app(WorkdayService::class);
            $workDays = $workdays->workDaysFor((int) (Auth::user()->karyawan_id ?? 0));

            return view('dashboard.dashboard-user.sakit.index', [
                'workDays' => $workDays,
                'workDaysLabel' => \App\Models\WorkSchedule::workDaysLabel($workDays),
                'holidays' => (object) $workdays->holidaysBetween(now()->subYear(), now()->addYear()),
            ]);
        }

        return view('dashboard.dashboard-admin.pengajuan-sakit.index', compact('isAdmin'));
    }

    /**
     * Riwayat sakit karyawan yang login untuk satu bulan (?month=YYYY-MM).
     */
    public function riwayat(Request $request)
    {
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('month'))
            ? Carbon::parse($request->query('month') . '-01')
            : now()->startOfMonth();
        $karyawanId = (int) (Auth::user()->karyawan_id ?? 0);
        $from = $month->toDateString();
        $to = $month->copy()->endOfMonth()->toDateString();

        $rows = PengajuanSakit::where('karyawan_id', $karyawanId)
            ->where('start_date', '<=', $to)->where('end_date', '>=', $from)
            ->orderByDesc('start_date')->orderByDesc('id')->get();
        $elsewhere = PengajuanSakit::where('karyawan_id', $karyawanId)->where('status', 'pending')
            ->where(fn ($q) => $q->where('start_date', '>', $to)->orWhere('end_date', '<', $from))
            ->orderBy('start_date')->get(['id', 'start_date']);

        return response()->json(['success' => true, 'data' => [
            'items' => $rows->map(fn ($r) => [
                'id' => $r->id,
                'start_date' => Carbon::parse($r->start_date)->toDateString(),
                'end_date' => Carbon::parse($r->end_date)->toDateString(),
                'dates' => $r->countedDates(),
                'status' => $r->status,
                'catatan' => $r->catatan_approval,
                'upload_url' => $r->upload ? Storage::disk('public')->url($r->upload) : null,
                'terima_fisik' => $r->tanggal_terima_fisik ? Carbon::parse($r->tanggal_terima_fisik)->toDateString() : null,
            ])->values(),
            'pending_elsewhere' => [
                'count' => $elsewhere->count(),
                'month' => $elsewhere->isEmpty() ? null : Carbon::parse($elsewhere->first()->start_date)->format('Y-m'),
            ],
        ]]);
    }

    /**
     * Hari kerja dalam rentang; bila seluruhnya libur, semua hari kalender (sama dengan model).
     *
     * @return list<string>
     */
    private function countedDatesFor(int $karyawanId, $start, $end): array
    {
        $plan = app(WorkdayService::class)->planFor($karyawanId, Carbon::parse($start), Carbon::parse($end));

        return $plan['dates'] ?: PengajuanSakit::datesOf(null, $start, $end);
    }

    /**
     * Cek pengajuan karyawan: minimal satu hari kerja & tidak bertabrakan dengan cuti/sakit lain.
     */
    private function employeeRangeError(int $karyawanId, $start, $end, ?int $excludeId = null): ?string
    {
        $start = Carbon::parse($start);
        $end = Carbon::parse($end);
        if (!app(WorkdayService::class)->planFor($karyawanId, $start, $end)['dates']) {
            return 'Tanggal yang dipilih semuanya hari libur atau tanggal merah. Pilih minimal satu hari kerja.';
        }

        return app(\App\Services\PengajuanCutiService::class)
            ->findOverlap($karyawanId, $start->toDateString(), $end->toDateString(), null, $excludeId);
    }

        public function getData(Request $request)
    {
        $query = PengajuanSakit::with(['karyawan', 'atasan']);

        if (Auth::user()->role !== 'admin') {
            $karyawanId = Auth::user()->karyawan->id ?? null;
            if ($karyawanId) {
                $query->where('karyawan_id', $karyawanId);
            }
        }

        if ($request->filled('karyawan_id')) {
            $query->where('karyawan_id', $request->karyawan_id);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('atasan_id')) {
            $query->where('atasan_id', $request->atasan_id);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('start_date', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('end_date', '<=', $request->end_date);
        }

        if ($request->filled('has_upload')) {
            if ($request->has_upload == '1') {
                $query->whereNotNull('upload');
            } elseif ($request->has_upload == '0') {
                $query->whereNull('upload');
            }
        }

        if ($request->filled('search_value')) {
            $search = $request->search_value;
            $query->where(function($q) use ($search) {
                $q->whereHas('karyawan', function($kq) use ($search) {
                    $kq->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%");
                })
                ->orWhere('catatan_approval', 'like', "%{$search}%");
            });
        }

        // === Tambahkan ini untuk urutan ===
        $query->orderByRaw("
            CASE 
                WHEN status = 'pending' THEN 1
                WHEN status = 'approved' THEN 2
                WHEN status = 'rejected' THEN 3
                ELSE 4
            END
        ")->orderBy('created_at', 'desc');
        // =================================

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('user_name', function ($row) {
                return $row->karyawan ? $row->karyawan->nama_lengkap : '-';
            })
            ->addColumn('periode', function ($row) {
                return date('d M Y', strtotime($row->start_date)) . ' - ' . date('d M Y', strtotime($row->end_date));
            })
            ->addColumn('durasi', function ($row) {
                $days = count($row->countedDates());
                return '<span class="badge badge-light-info fw-bold">' . $days . ' hari</span>';
            })
            ->addColumn('status', function ($row) {
                $badges = [
                    'pending' => '<span class="badge badge-warning">Pending</span>',
                    'approved' => '<span class="badge badge-success">Approved</span>',
                    'rejected' => '<span class="badge badge-danger">Rejected</span>',
                ];
                return $badges[$row->status] ?? '-';
            })
            ->addColumn('approved_by_name', function ($row) {
                return $row->atasan ? $row->atasan->nama_lengkap : '-';
            })
            ->addColumn('upload', function ($row) {
                if ($row->upload) {
                    return '<a href="' . Storage::url($row->upload) . '" target="_blank" class="btn btn-sm btn-light-primary">
                                <i class="fas fa-file-download"></i> Download
                            </a>';
                }
                return '<span class="badge badge-light-danger">Belum Upload</span>';
            })
            ->addColumn('action', function ($row) {
                $isAdmin = Auth::user()->role === 'admin';
                $authUser = Auth::user();

                $authKaryawanId = $authUser->karyawan->id ?? null;
                $isOwner = $row->karyawan_id === $authKaryawanId;

                $btn = '<div class="btn-group" role="group">';

                $btn .= '<button type="button" class="btn btn-sm btn-light-primary btn-show" data-id="' . $row->id . '" title="Detail">
                            <i class="fas fa-eye"></i>
                        </button>';

                if ($isAdmin && $row->status === 'pending') {
                    $btn .= '<button type="button" class="btn btn-sm btn-light-success btn-approve" data-id="' . $row->id . '" title="Approve/Reject">
                                <i class="fas fa-check-circle"></i>
                            </button>';
                }

                // ✅ UBAH: Admin bisa edit kapan saja, User hanya bisa edit jika pending
                if ($isAdmin || ($row->status === 'pending' && $isOwner)) {
                    $btn .= '<button type="button" class="btn btn-sm btn-light-warning btn-edit" data-id="' . $row->id . '" title="Edit">
                                <i class="fas fa-edit"></i>
                            </button>';
                }

                // ✅ UBAH: Admin bisa hapus kapan saja, User hanya bisa hapus jika pending
                if ($isAdmin || ($row->status === 'pending' && $isOwner)) {
                    $btn .= '<button type="button" class="btn btn-sm btn-light-danger btn-delete" data-id="' . $row->id . '" title="Delete">
                                <i class="fas fa-trash"></i>
                            </button>';
                }

                $btn .= '</div>';
                return $btn;
            })
            ->addColumn('created_by', function($row){
                return $row->createdBy ? $row->createdBy->name : '-';
            })
            ->addColumn('updated_by', function($row){
                return $row->updatedBy ? $row->updatedBy->name : '-';
            })
            ->rawColumns(['status', 'approved_by_name', 'upload', 'action', 'durasi'])
            ->make(true);
    }

    public function export(Request $request)
    {
        // Hanya admin yang boleh export
        if (Auth::user()->role !== 'admin') {
            abort(403, 'Unauthorized action.');
        }

        $filters = $request->only([
            'karyawan_id',
            'status',
            'atasan_id',
            'start_date',
            'end_date',
            'has_upload',
            'has_terima_fisik',
        ]);

        $filename = 'pengajuan-sakit-' . now()->format('Ymd-His') . '.xlsx';

        return Excel::download(new PengajuanSakitExport($filters), $filename);
    }


        public function reportSakitAtasanIndex(Request $request) // 🔥 Tambah Request
    {
        $user = Auth::user();
        $karyawans = Karyawan::orderBy('nama_lengkap')->get();
        
        // 🔥 TAMBAH INI - Ambil parameter dari URL
        $karyawanId = $request->input('karyawan_id');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');
        $status = $request->input('status');

        return view('dashboard.dashboard-user.approval-sakit.index', compact(
            'user', 
            'karyawans',
            'karyawanId',    // 🔥 BARU
            'startDate',      // 🔥 BARU
            'endDate',        // 🔥 BARU
            'status'          // 🔥 BARU
        ));
    }

        public function getDataReportSakitAtasan(Request $request) // 🔥 Tambah Request
    {
        $user = Auth::user();
        
        \Log::info('User Karyawan ID: ' . $user->karyawan_id);
        
        $query = PengajuanSakit::with(['karyawan', 'atasan']);

        // Jika user adalah atasan, tampilkan sakit dari bawahan saja
        if ($user->karyawan && $user->karyawan->is_atasan) {
            $bawahanIds = Karyawan::where('atasan_id', $user->karyawan_id)
                                ->pluck('id')
                                ->toArray();
            
            \Log::info('Bawahan IDs: ', $bawahanIds);
            
            $query->whereIn('karyawan_id', $bawahanIds);
        }
        
        // 🔥 TAMBAH INI - Filter berdasarkan karyawan_id spesifik
        if ($request->filled('karyawan_id')) {
            $query->where('karyawan_id', $request->karyawan_id);
        }
        
        // 🔥 TAMBAH INI - Filter berdasarkan status
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        
        // 🔥 TAMBAH INI - Filter berdasarkan start_date (overlap detection)
        if ($request->filled('start_date')) {
            $query->where(function($q) use ($request) {
                $q->whereDate('start_date', '>=', $request->start_date)
                ->orWhereDate('end_date', '>=', $request->start_date);
            });
        }
        
        // 🔥 TAMBAH INI - Filter berdasarkan end_date (overlap detection)
        if ($request->filled('end_date')) {
            $query->where(function($q) use ($request) {
                $q->whereDate('start_date', '<=', $request->end_date)
                ->orWhereDate('end_date', '<=', $request->end_date);
            });
        }
        
        // Filter yang udah ada (dari form filter di view)
        if ($request->filled('search_value')) {
            $search = $request->search_value;
            $query->where(function($q) use ($search) {
                $q->whereHas('karyawan', function($subQuery) use ($search) {
                    $subQuery->where('nama_lengkap', 'like', "%{$search}%");
                })
                ->orWhere('catatan_approval', 'like', "%{$search}%");
            });
        }
        
        // Filter atasan (jika ada di form)
        if ($request->filled('atasan_id')) {
            $query->where('atasan_id', $request->atasan_id);
        }
        
        // Filter dokumen
        if ($request->filled('has_upload')) {
            if ($request->has_upload == '1') {
                $query->whereNotNull('upload');
            } else {
                $query->whereNull('upload');
            }
        }

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('user_name', function ($row) {
                return $row->karyawan ? $row->karyawan->nama_lengkap : '-';
            })
            ->addColumn('periode', function ($row) {
                return date('d M Y', strtotime($row->start_date)) . ' - ' . date('d M Y', strtotime($row->end_date));
            })
            ->addColumn('durasi', function ($row) {
                $days = count($row->countedDates());
                return '<span class="badge badge-light-info fw-bold">' . $days . ' hari</span>';
            })
            ->addColumn('status', function ($row) {
                $badges = [
                    'pending' => '<span class="badge badge-warning">Pending</span>',
                    'approved' => '<span class="badge badge-success">Approved</span>',
                    'rejected' => '<span class="badge badge-danger">Rejected</span>',
                ];
                return $badges[$row->status] ?? '-';
            })
            ->addColumn('approved_by_name', function ($row) {
                return $row->atasan ? $row->atasan->nama_lengkap : '-';
            })
            ->addColumn('upload', function ($row) {
                if ($row->upload) {
                    return '<a href="' . Storage::url($row->upload) . '" target="_blank" class="btn btn-sm btn-light-primary">
                                <i class="fas fa-file-download"></i> Download
                            </a>';
                }
                return '<span class="badge badge-light-danger">Belum Upload</span>';
            })
            ->addColumn('created_by', function($row){
                return $row->createdBy ? $row->createdBy->name : '-';
            })
            ->addColumn('updated_by', function($row){
                return $row->updatedBy ? $row->updatedBy->name : '-';
            })
            ->rawColumns(['status', 'approved_by_name', 'upload', 'durasi'])
            ->make(true);
    }



    public function create()
    {
    }

    public function approve(Request $request, $id)
    {
        if (Auth::user()->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses untuk menyetujui pengajuan'
            ], 403);
        }

        $pengajuan = PengajuanSakit::findOrFail($id);

        if ($pengajuan->status !== 'pending') {
            return response()->json([
                'success' => false,
                'message' => 'Pengajuan ini sudah diproses sebelumnya'
            ], 400);
        }

        $request->validate([
            'status' => 'required|in:approved,rejected',
            'catatan_approval' => 'nullable|string|max:500'
        ]);

        if ($request->status === 'approved') {
            $dates = $pengajuan->countedDates();

            $existingLogs = DB::table('v_daily_attendance_log')
                ->where('karyawan_id', $pengajuan->karyawan_id)
                ->whereIn('tanggal', $dates)
                ->whereNotIn('tipe_log', ['sakit'])
                ->orWhere(function($query) use ($pengajuan, $dates) {
                    $query->where('karyawan_id', $pengajuan->karyawan_id)
                        ->whereIn('tanggal', $dates)
                        ->where('tipe_log', 'sakit')
                        ->where('reference_id', '!=', $pengajuan->id);
                })
                ->get();

            if ($existingLogs->isNotEmpty()) {
                $conflictDetails = $existingLogs->groupBy('tanggal')->map(function($logs, $tanggal) {
                    $tipeNames = [
                        'attendance' => 'Absen',
                        'cuti' => 'Cuti',
                        'sakit' => 'Sakit',
                        'wfh' => 'WFH'
                    ];
                    
                    $tipeLog = $logs->pluck('tipe_log')->unique()->map(function($tipe) use ($tipeNames) {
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

        $pengajuan->update([
            'status' => $request->status,
            'catatan_approval' => $request->catatan_approval,
            'approved_at' => now(),
            'updated_by_id' => Auth::id(),
        ]);

        // ✅ JIKA REJECTED: Buat pengajuan cuti otomatis
        if ($request->status === 'rejected') {
            $this->createCutiFromRejectedSakit($pengajuan, $request->catatan_approval);
        }

        return response()->json([
            'success' => true,
            'message' => $request->status === 'approved' ? 'Pengajuan berhasil disetujui' : 'Pengajuan berhasil ditolak dan otomatis dibuatkan pengajuan cuti'
        ]);
    }

    /**
     * Halaman Terima Fisik Dokumen Sakit
     */
    public function indexTerimaFisik()
    {
        $isAdmin = Auth::user()->role === 'admin';
        return view('dashboard.dashboard-admin.pengajuan-sakit.terima-fisik', compact('isAdmin'));
    }

    /**
     * Get data untuk DataTables Terima Fisik (hanya status approved)
     */
    public function getDataTerimaFisik(Request $request)
    {
        // ✅ Query hanya yang approved
        $query = PengajuanSakit::with(['karyawan', 'atasan'])
            ->where('status', 'approved'); // Filter hanya approved

        // Filter tambahan
        if ($request->filled('karyawan_id')) {
            $query->where('karyawan_id', $request->karyawan_id);
        }

        if ($request->filled('atasan_id')) {
            $query->where('atasan_id', $request->atasan_id);
        }

        if ($request->filled('start_date')) {
            $query->whereDate('start_date', '>=', $request->start_date);
        }

        if ($request->filled('end_date')) {
            $query->whereDate('end_date', '<=', $request->end_date);
        }

        // Filter berdasarkan sudah terima fisik atau belum
        if ($request->filled('has_terima_fisik')) {
            if ($request->has_terima_fisik == '1') {
                $query->whereNotNull('tanggal_terima_fisik');
            } elseif ($request->has_terima_fisik == '0') {
                $query->whereNull('tanggal_terima_fisik');
            }
        }

        if ($request->filled('search_value')) {
            $search = $request->search_value;
            $query->where(function($q) use ($search) {
                $q->whereHas('karyawan', function($kq) use ($search) {
                    $kq->where('nama_lengkap', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%");
                });
            });
        }

        // Urutan: yang belum terima fisik duluan
        $query->orderByRaw("
            CASE 
                WHEN tanggal_terima_fisik IS NULL THEN 1
                ELSE 2
            END
        ")->orderBy('approved_at', 'desc');

        return DataTables::of($query)
            ->addIndexColumn()
            ->addColumn('user_name', function ($row) {
                return $row->karyawan ? $row->karyawan->nama_lengkap : '-';
            })
            ->addColumn('periode', function ($row) {
                return date('d M Y', strtotime($row->start_date)) . ' - ' . date('d M Y', strtotime($row->end_date));
            })
            ->addColumn('durasi', function ($row) {
                $days = count($row->countedDates());
                return '<span class="badge badge-light-info fw-bold">' . $days . ' hari</span>';
            })
            ->addColumn('approved_by_name', function ($row) {
                return $row->atasan ? $row->atasan->nama_lengkap : '-';
            })
            ->addColumn('approved_at', function ($row) {
                return $row->approved_at ? \Carbon\Carbon::parse($row->approved_at)->format('d M Y H:i') : '-';
            })
            ->addColumn('tanggal_terima_fisik', function ($row) {
                $inputId = 'tanggal_terima_fisik_' . $row->id;
                $currentDate = $row->tanggal_terima_fisik ? date('Y-m-d', strtotime($row->tanggal_terima_fisik)) : '';
                
                // Semua user bisa edit tanggal terima fisik
                return '
                    <div class="d-flex align-items-center gap-2">
                        <input type="date" 
                            id="' . $inputId . '" 
                            class="form-control form-control-sm form-control-solid tanggal-terima-fisik-input" 
                            value="' . $currentDate . '" 
                            data-pengajuan-id="' . $row->id . '"
                            data-original-value="' . $currentDate . '"
                            style="min-width: 150px;">
                    </div>
                ';
            })
            ->addColumn('upload', function ($row) {
                if ($row->upload) {
                    return '<a href="' . Storage::url($row->upload) . '" target="_blank" class="btn btn-sm btn-light-primary">
                                <i class="fas fa-file-download"></i> Download
                            </a>';
                }
                return '<span class="badge badge-light-danger">Belum Upload</span>';
            })
            ->addColumn('created_by', function($row){
                return $row->createdBy ? $row->createdBy->name : '-';
            })
            ->addColumn('updated_by', function($row){
                return $row->updatedBy ? $row->updatedBy->name : '-';
            })
            ->addColumn('status_terima', function ($row) {
                if ($row->tanggal_terima_fisik) {
                    return '<span class="badge badge-success">
                                <i class="fas fa-check-circle me-1"></i>Sudah Diterima
                            </span>';
                }
                return '<span class="badge badge-warning">
                            <i class="fas fa-clock me-1"></i>Belum Diterima
                        </span>';
            })
            ->rawColumns(['durasi', 'tanggal_terima_fisik', 'upload','status_terima'])
            ->make(true);
    }

    /**
     * Update tanggal terima fisik via AJAX
     */
    public function updateTanggalTerimaFisik(Request $request, $id)
    {
        try {
            $request->validate([
                'tanggal_terima_fisik' => 'nullable|date'
            ]);

            $pengajuan = PengajuanSakit::findOrFail($id);
            
            // Cek apakah status approved
            if ($pengajuan->status !== 'approved') {
                return response()->json([
                    'success' => false,
                    'message' => 'Hanya pengajuan yang sudah approved yang bisa diupdate tanggal terima fisik'
                ], 400);
            }

            $pengajuan->tanggal_terima_fisik = $request->tanggal_terima_fisik;
            $pengajuan->updated_by_id = auth()->id();
            $pengajuan->save();

            return response()->json([
                'success' => true,
                'message' => 'Tanggal terima fisik berhasil disimpan'
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Tanggal tidak valid',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menyimpan tanggal: ' . $e->getMessage()
            ], 500);
        }
    }
    
    public function store(Request $request)
    {
        $isAdmin = Auth::user()->role === 'admin';

        $rules = [
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'upload' => 'required|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ];

        if ($isAdmin) {
            $rules['karyawan_id'] = 'required|exists:karyawans,id';
            $rules['status'] = 'nullable|in:pending,approved,rejected';
        }

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $data = $request->only(['start_date', 'end_date', 'status', 'catatan_approval']);

            if ($isAdmin) {
                $karyawan = Karyawan::find($request->karyawan_id);
                if ($karyawan) {
                    $data['karyawan_id'] = $karyawan->id;
                    $data['atasan_id'] = $karyawan->atasan_id;
                }
                $data['status'] = $request->status ?? 'pending';
                
                if ($request->status === 'approved') {
                    $dates = $this->countedDatesFor((int) $request->karyawan_id, $request->start_date, $request->end_date);

                    $existingLogs = DB::table('v_daily_attendance_log')
                        ->where('karyawan_id', $request->karyawan_id)
                        ->whereIn('tanggal', $dates)
                        ->get();

                    if ($existingLogs->isNotEmpty()) {
                        $conflictDetails = $existingLogs->groupBy('tanggal')->map(function($logs, $tanggal) {
                            $tipeNames = [
                                'attendance' => 'Absen',
                                'cuti' => 'Cuti',
                                'sakit' => 'Sakit',
                                'wfh' => 'WFH'
                            ];
                            
                            $tipeLog = $logs->pluck('tipe_log')->unique()->map(function($tipe) use ($tipeNames) {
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
                
                if (in_array($request->status, ['approved', 'rejected'])) {
                    $data['approved_at'] = now();
                }
            } else {
                $user = Auth::user()->load('karyawan');
                $data['karyawan_id'] = $user->karyawan->id ?? null;
                $data['atasan_id'] = $user->karyawan->atasan_id ?? null;
                $data['status'] = 'pending';
                if (!$data['karyawan_id']) {
                    return response()->json(['success' => false, 'message' => 'Akun belum terhubung dengan data karyawan.'], 422);
                }
                if ($error = $this->employeeRangeError((int) $data['karyawan_id'], $request->start_date, $request->end_date)) {
                    return response()->json(['success' => false, 'message' => $error], 422);
                }
            }

            if ($request->hasFile('upload')) {
                $file = $request->file('upload');
                $filename = time() . '_' . $file->getClientOriginalName();
                $data['upload'] = $file->storeAs('pengajuan-sakit', $filename, 'public');
            }

            $data['created_by_id'] = Auth::id();
            $pengajuan = PengajuanSakit::create($data);

            // ✅ JIKA LANGSUNG REJECTED SAAT STORE: Buat pengajuan cuti otomatis
            if ($isAdmin && $request->status === 'rejected') {
                $this->createCutiFromRejectedSakit($pengajuan, $request->catatan_approval);
            }

            $message = 'Pengajuan sakit berhasil ditambahkan';
            if ($isAdmin && $request->status === 'rejected') {
                $message .= ' dan otomatis dibuatkan pengajuan cuti';
            }

            return response()->json([
                'success' => true,
                'message' => $message
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    public function show($id)
    {
        $pengajuan = PengajuanSakit::with(['karyawan', 'atasan'])->findOrFail($id);
        
        if (Auth::user()->role !== 'admin') {
            $karyawanId = Auth::user()->karyawan->id ?? null;
            if ($pengajuan->karyawan_id !== $karyawanId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses'
                ], 403);
            }
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $pengajuan->id,
                'karyawan' => $pengajuan->karyawan,
                'atasan' => $pengajuan->atasan,
                'start_date' => $pengajuan->start_date,
                'end_date' => $pengajuan->end_date,
                'status' => $pengajuan->status,
                'approved_at' => $pengajuan->approved_at,
                'catatan_approval' => $pengajuan->catatan_approval,
                'upload' => $pengajuan->upload
            ]
        ]);
    }

    public function edit($id)
    {
        $pengajuan = PengajuanSakit::with(['karyawan', 'atasan'])->findOrFail($id);

        if (Auth::user()->role !== 'admin') {
            $karyawanId = Auth::user()->karyawan->id ?? null;
            if ($pengajuan->karyawan_id !== $karyawanId) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak memiliki akses'
                ], 403);
            }
        }

        return response()->json([
            'success' => true,
            'data' => $pengajuan
        ]);
    }

    public function update(Request $request, $id)
    {
        $isAdmin = Auth::user()->role === 'admin';
        $pengajuan = PengajuanSakit::findOrFail($id);

        if (
            !$isAdmin && (
                $pengajuan->karyawan_id !== (Auth::user()->karyawan->id ?? null) ||
                $pengajuan->status !== 'pending'
            )
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses'
            ], 403);
        }

        $rules = [
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'upload' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ];

        if ($isAdmin) {
            $rules['karyawan_id'] = 'required|exists:karyawans,id';
            $rules['status'] = 'nullable|in:pending,approved,rejected';
        }

        $validator = Validator::make($request->all(), $rules, [
            'start_date.required' => 'Tanggal mulai harus diisi',
            'end_date.required' => 'Tanggal selesai harus diisi',
            'end_date.after_or_equal' => 'Tanggal selesai harus sama atau setelah tanggal mulai',
            'upload.mimes' => 'File harus berformat PDF, JPG, JPEG, atau PNG',
            'upload.max' => 'Ukuran file maksimal 2MB',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $data = $request->only(['start_date', 'end_date', 'catatan_approval']);
            $statusSebelumnya = $pengajuan->status;

            if ($isAdmin) {
                $karyawan = Karyawan::find($request->karyawan_id);
                if ($karyawan) {
                    $data['karyawan_id'] = $karyawan->id;
                    $data['atasan_id'] = $karyawan->atasan_id;
                }

                $data['status'] = $request->status ?? $pengajuan->status;

                $statusBerubahJadiApproved = ($request->status === 'approved' && !in_array($pengajuan->status, ['approved', 'rejected']));
                $tanggalBerubah = ($request->start_date != $pengajuan->start_date || $request->end_date != $pengajuan->end_date);
                $karyawanBerubah = ($request->karyawan_id != $pengajuan->karyawan_id);
                $statusTetapApproved = (in_array($request->status, ['approved', 'rejected']) && in_array($pengajuan->status, ['approved', 'rejected']));
                
                if ($request->status === 'approved' && ($statusBerubahJadiApproved || ($statusTetapApproved && ($tanggalBerubah || $karyawanBerubah)))) {
                    $dates = $this->countedDatesFor((int) $request->karyawan_id, $request->start_date, $request->end_date);

                    $existingLogs = DB::table('v_daily_attendance_log')
                        ->where('karyawan_id', $request->karyawan_id)
                        ->whereIn('tanggal', $dates)
                        ->where(function($query) use ($pengajuan) {
                            $query->where('tipe_log', '!=', 'sakit')
                                  ->orWhere(function($q) use ($pengajuan) {
                                      $q->where('tipe_log', 'sakit')
                                        ->where('reference_id', '!=', $pengajuan->id);
                                  });
                        })
                        ->get();

                    if ($existingLogs->isNotEmpty()) {
                        $conflictDetails = $existingLogs->groupBy('tanggal')->map(function($logs, $tanggal) {
                            $tipeNames = [
                                'attendance' => 'Absen',
                                'cuti' => 'Cuti',
                                'sakit' => 'Sakit',
                                'wfh' => 'WFH'
                            ];
                            
                            $tipeLog = $logs->pluck('tipe_log')->unique()->map(function($tipe) use ($tipeNames) {
                                return $tipeNames[$tipe] ?? $tipe;
                            })->join(', ');
                            
                            return Carbon::parse($tanggal)->format('d/m/Y') . ' (' . $tipeLog . ')';
                        })->values()->join(', ');

                        return response()->json([
                            'success' => false,
                            'message' => "Tidak dapat menyetujui pengajuan. Karyawan sudah memiliki log kehadiran pada tanggal: {$conflictDetails}"
                        ], 400);
                    }

                    $data['approved_at'] = now();
                } elseif (
                    in_array($request->status, ['approved', 'rejected']) &&
                    $pengajuan->status === 'pending'
                ) {
                    $data['approved_at'] = now();
                }
            } else {
                $user = Auth::user()->load('karyawan');
                $data['karyawan_id'] = $user->karyawan->id ?? $pengajuan->karyawan_id;
                $data['atasan_id'] = $user->karyawan->atasan_id ?? $pengajuan->atasan_id;
                $data['status'] = 'pending';
                if ($error = $this->employeeRangeError((int) $data['karyawan_id'], $request->start_date, $request->end_date, (int) $pengajuan->id)) {
                    return response()->json(['success' => false, 'message' => $error], 422);
                }
            }

            if ($request->hasFile('upload')) {
                if ($pengajuan->upload) {
                    Storage::disk('public')->delete($pengajuan->upload);
                }
                $file = $request->file('upload');
                $filename = time() . '_' . $file->getClientOriginalName();
                $data['upload'] = $file->storeAs('pengajuan-sakit', $filename, 'public');
            }

            $data['updated_by_id'] = Auth::id();
            $pengajuan->update($data);

            // ✅ JIKA STATUS BERUBAH JADI REJECTED: Buat pengajuan cuti otomatis
            if ($isAdmin && $request->status === 'rejected' && $statusSebelumnya !== 'rejected') {
                $this->createCutiFromRejectedSakit($pengajuan, $request->catatan_approval);
            }

            $message = 'Pengajuan sakit berhasil diperbarui';
            if ($isAdmin && $request->status === 'rejected' && $statusSebelumnya !== 'rejected') {
                $message .= ' dan otomatis dibuatkan pengajuan cuti';
            }

            return response()->json([
                'success' => true,
                'message' => $message
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    public function destroy($id)
    {
        $pengajuan = PengajuanSakit::findOrFail($id);

        // Karyawan hanya boleh menghapus pengajuannya sendiri yang masih menunggu.
        if (Auth::user()->role !== 'admin' && (
            (int) $pengajuan->karyawan_id !== (int) (Auth::user()->karyawan->id ?? 0) || $pengajuan->status !== 'pending'
        )) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya pengajuan milikmu yang masih menunggu yang bisa dibatalkan.'
            ], 403);
        }

        try {
            if ($pengajuan->upload) {
                Storage::disk('public')->delete($pengajuan->upload);
            }
            
            $pengajuan->delete();
            
            return response()->json([
                'success' => true,
                'message' => 'Pengajuan berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    // ✅ HELPER METHOD: Buat pengajuan cuti otomatis dari sakit yang direject
private function createCutiFromRejectedSakit($pengajuanSakit, $catatanApproval = null)
{
    try {
        $alasanCuti = 'Sakit ditolak oleh HR Admin';
        if ($catatanApproval) {
            $alasanCuti .= ' - ' . $catatanApproval;
        }

        $karyawanId = (int) $pengajuanSakit->karyawan_id;
        $start = Carbon::parse($pengajuanSakit->start_date);
        $end = Carbon::parse($pengajuanSakit->end_date);
        $cuti = \App\Models\Cuti::find(2); // Default Cuti Tahunan

        if (!$cuti) {
            \Log::error('Master cuti ID 2 tidak ditemukan saat konversi sakit ditolak.');
            return;
        }

        $baseData = [
            'karyawan_id' => $karyawanId,
            'atasan_id' => $pengajuanSakit->atasan_id,
            'cuti_id' => $cuti->id,
            'alasan_cuti' => $alasanCuti,
            'status' => 'pending',
            'created_by_id' => Auth::id(),
        ];

        $cutiService = app(\App\Services\PengajuanCutiService::class);
        $records = $cutiService->buildAllocationRecords(
            $karyawanId,
            $start,
            $end,
            $cuti,
            $baseData,
            null,
            true, // auto-split jika sakit lintas batas 1 Juli
            true, // tetap buat walau karyawan belum punya baris saldo_cutis_view
            workDates: $pengajuanSakit->countedDates() // libur & tanggal merah tidak memotong saldo
        );

        DB::transaction(function () use ($cutiService, $records) {
            $cutiService->createBundle($records);
        });

        $recordCount = count($records);
        \Log::info("Berhasil membuat {$recordCount} record pengajuan cuti otomatis dari sakit reject (ID: {$pengajuanSakit->id})");

    } catch (\Exception $e) {
        \Log::error('Gagal membuat pengajuan cuti otomatis: ' . $e->getMessage(), [
            'trace' => $e->getTraceAsString()
        ]);
    }
}
}
