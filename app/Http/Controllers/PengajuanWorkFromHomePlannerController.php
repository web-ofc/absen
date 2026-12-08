<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\Karyawan;
use Illuminate\Http\Request;
use App\Models\PengajuanSakit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\Facades\DataTables;
use App\Models\PengajuanWorkFromHomePlanner;
use Illuminate\Validation\Rule; // Tambahkan ini
use Illuminate\Support\Facades\Validator; // Tambahkan ini


class PengajuanWorkFromHomePlannerController extends Controller
{
    

     public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('pengajuan-work-from-home-planners')) {
                abort(403, 'Unauthorized action.');
            }

            return $next($request);
        });
    }
    /**
     * Display a listing of the resource.
     */
   public function index()
{
    $user = Auth::user();

    if ($user->role === 'admin') {
        // Admin -> semua karyawan
        $karyawans = Karyawan::with('user')->orderBy('nama_lengkap')->get();
    } else {
        // User -> hanya bawahan
        $karyawan = $user->karyawan; // ambil relasi dari user, bukan query manual

        if (!$karyawan) {
            return abort(403, 'Data karyawan tidak ditemukan untuk user ini.');
        }

        $karyawans = Karyawan::where('atasan_id', $karyawan->id)
            ->orderBy('nama_lengkap')
            ->get();
    }

    return view('dashboard.dashboard-admin.pengajuan-wfh-planner.index', compact('karyawans'));
}


  /**
 * Get data for DataTables dengan filter tanggal
 */
public function getData(Request $request)
{
    $user = Auth::user();
    $query = PengajuanWorkFromHomePlanner::with('karyawan.user');

    // 🔒 Filter jika bukan admin
    if ($user->role !== 'admin') {
        $karyawan = $user->karyawan;

        if ($karyawan) {
            $bawahanIds = Karyawan::where('atasan_id', $karyawan->id)->pluck('id')->toArray();
            $ids = array_merge([$karyawan->id], $bawahanIds);
            $query->whereIn('karyawan_id', $ids);
        } else {
            $query->whereNull('id');
        }
    }

    // 📅 Filter Tanggal
    $filterType = $request->input('filter_type');
    
    if ($filterType === 'single' && $request->filled('single_date')) {
        // Filter berdasarkan single date pada start_date
        $singleDate = $request->input('single_date');
        $query->whereDate('start_date', $singleDate);
    } elseif ($filterType === 'range' && $request->filled('start_date_filter') && $request->filled('end_date_filter')) {
        // Filter berdasarkan range date pada start_date
        $startDateFilter = $request->input('start_date_filter');
        $endDateFilter = $request->input('end_date_filter');
        $query->whereBetween('start_date', [$startDateFilter, $endDateFilter]);
    }

    return DataTables::of($query)
        ->addIndexColumn()
        ->addColumn('nama_karyawan', fn($row) => $row->karyawan->nama_lengkap ?? '-')
        ->addColumn('periode', fn($row) => date('d M Y', strtotime($row->start_date)) . ' s/d ' . date('d M Y', strtotime($row->end_date)))
        ->addColumn('jumlah_hari', function ($row) {
            $start = Carbon::parse($row->start_date);
            $end = Carbon::parse($row->end_date);
            $days = $start->diffInDays($end) + 1;
            return '<span class="badge badge-light-info fw-semibold px-3 py-2">
                        <i class="ki-duotone ki-calendar fs-6 me-1"></i>' . $days . ' hari
                    </span>';
        })
        ->addColumn('action', function ($row) {
            return '
                <div class="d-flex justify-content-end">
                    <button class="btn btn-sm btn-icon btn-light-primary me-2 editBtn" 
                        data-id="' . $row->id . '" title="Edit">
                        <i class="ki-outline ki-pencil fs-3"></i>
                    </button>
                    <button class="btn btn-sm btn-icon btn-light-danger deleteBtn" 
                        data-id="' . $row->id . '" title="Hapus">
                        <i class="ki-outline ki-trash fs-3"></i>
                    </button>
                </div>
            ';
        })
        ->rawColumns(['jumlah_hari', 'action'])
        ->make(true);
}

/**
 * Get calendar data untuk FullCalendar
 */
public function getCalendarData(Request $request)
{
    $user = Auth::user();
    $query = PengajuanWorkFromHomePlanner::with('karyawan');

    // 🔒 Filter jika bukan admin
    if ($user->role !== 'admin') {
        $karyawan = $user->karyawan;

        if ($karyawan) {
            $bawahanIds = Karyawan::where('atasan_id', $karyawan->id)->pluck('id')->toArray();
            $ids = array_merge([$karyawan->id], $bawahanIds);
            $query->whereIn('karyawan_id', $ids);
        } else {
            $query->whereNull('id');
        }
    }

    $events = $query->get()->map(function ($item) {
        // Generate random color based on karyawan_id
        $colors = ['#009ef7', '#50cd89', '#f1416c', '#ffc700', '#7239ea', '#f6c000'];
        $colorIndex = $item->karyawan_id % count($colors);

        return [
            'id' => $item->id,
            'title' => $item->karyawan->nama_lengkap ?? 'WFH',
            'start' => $item->start_date,
            'end' => Carbon::parse($item->end_date)->addDay()->format('Y-m-d'), // FullCalendar end is exclusive
            'backgroundColor' => $colors[$colorIndex],
            'borderColor' => $colors[$colorIndex],
            'textColor' => '#ffffff',
            'extendedProps' => [
                'karyawan_id' => $item->karyawan_id,
                'jumlah_hari' => Carbon::parse($item->start_date)->diffInDays(Carbon::parse($item->end_date)) + 1
            ]
        ];
    });

    return response()->json($events);
}

    

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
{
    $user = Auth::user();
    $isAdmin = $user->role === 'admin';

    $validator = Validator::make($request->all(), [
        'karyawan_id' => 'required|exists:karyawans,id',
        'start_date' => 'required|date|date_format:Y-m-d',
        'end_date' => 'required|date|date_format:Y-m-d|after_or_equal:start_date',
    ], [
        'karyawan_id.required' => 'Karyawan harus dipilih',
        'karyawan_id.exists' => 'Karyawan tidak ditemukan',
        'start_date.required' => 'Tanggal mulai harus diisi',
        'end_date.required' => 'Tanggal selesai harus diisi',
        'end_date.after_or_equal' => 'Tanggal selesai harus setelah atau sama dengan tanggal mulai',
    ]);

    if ($validator->fails()) {
        return response()->json([
            'success' => false,
            'errors' => $validator->errors()
        ], 422);
    }

    try {
        // Validasi bawahan untuk non-admin
        if (!$isAdmin) {
            // Ambil karyawan_id dari user yang sedang login
            if (!$user->karyawan_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'User tidak terhubung dengan data karyawan.'
                ], 404);
            }

            // Ambil daftar ID bawahan dari karyawan yang login
            $bawahanIds = Karyawan::where('atasan_id', $user->karyawan_id)
                ->pluck('id')
                ->toArray();

            // Cek apakah karyawan_id yang dipilih adalah bawahan user
            if (!in_array($request->karyawan_id, $bawahanIds)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak berhak membuat WFH untuk karyawan ini.'
                ], 403);
            }
        }

        PengajuanWorkFromHomePlanner::create([
            'karyawan_id' => $request->karyawan_id,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan WFH Planner berhasil ditambahkan.'
        ]);

    } catch (\Exception $e) {
        \Log::error('Error store WFH Planner: ' . $e->getMessage());
        
        return response()->json([
            'success' => false,
            'message' => 'Terjadi kesalahan: ' . $e->getMessage()
        ], 500);
    }
}

        public function edit($id)
    {
        $data = PengajuanWorkFromHomePlanner::findOrFail($id);

        return response()->json([
            'id' => $data->id,
            'karyawan_id' => $data->karyawan_id,
            'start_date' => $data->start_date ? $data->start_date->format('Y-m-d') : null,
            'end_date' => $data->end_date ? $data->end_date->format('Y-m-d') : null,
        ]);
    }


    public function update(Request $request, $id)
{
    try {
        $pengajuan = PengajuanWorkFromHomePlanner::findOrFail($id);
        $user = Auth::user();
        $isAdmin = $user->role === 'admin';

        $validator = Validator::make($request->all(), [
            'karyawan_id' => 'required|exists:karyawans,id',
            'start_date' => 'required|date|date_format:Y-m-d',
            'end_date' => 'required|date|date_format:Y-m-d|after_or_equal:start_date',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        // Validasi bawahan untuk non-admin
        if (!$isAdmin) {
            // Ambil karyawan_id dari user yang sedang login
            if (!$user->karyawan_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'User tidak terhubung dengan data karyawan.'
                ], 404);
            }

            // Ambil daftar ID bawahan dari karyawan yang login
            $bawahanIds = Karyawan::where('atasan_id', $user->karyawan_id)
                ->pluck('id')
                ->toArray();

            // Cek apakah pengajuan ini milik bawahan user
            if (!in_array($pengajuan->karyawan_id, $bawahanIds)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak berhak mengubah data ini.'
                ], 403);
            }

            // Cek apakah karyawan_id baru juga bawahan user (jika diubah)
            if ($request->karyawan_id != $pengajuan->karyawan_id && !in_array($request->karyawan_id, $bawahanIds)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Anda tidak berhak memindahkan WFH ke karyawan ini.'
                ], 403);
            }
        }

        $pengajuan->update([
            'karyawan_id' => $request->karyawan_id,
            'start_date' => $request->start_date,
            'end_date' => $request->end_date,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pengajuan WFH Planner berhasil diperbarui.'
        ]);

    } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
        return response()->json([
            'success' => false,
            'message' => 'Data tidak ditemukan.'
        ], 404);
    } catch (\Exception $e) {
        \Log::error('Error update WFH Planner: ' . $e->getMessage());
        
        return response()->json([
            'success' => false,
            'message' => 'Terjadi kesalahan: ' . $e->getMessage()
        ], 500);
    }
}

    public function destroy($id)
    {
        try {
            $pengajuan = PengajuanWorkFromHomePlanner::findOrFail($id);
            $pengajuan->delete();

            return response()->json([
                'success' => true,
                'message' => 'Pengajuan WFH Planner berhasil dihapus.'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }
}
