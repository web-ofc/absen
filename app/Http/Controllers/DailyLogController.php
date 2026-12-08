<?php

namespace App\Http\Controllers;

use App\Models\DailyLog;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;
class DailyLogController extends Controller
{
    
     public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('manage-dailylog')) {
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
        return view('dashboard.dashboard-admin.dailylog.index');
    }

        public function getData(Request $request)
{
    $query = DailyLog::with(['karyawan']);

    // Filter by karyawan_id (jika ada request)
    if ($request->has('karyawan_id') && $request->karyawan_id != '') {
        $query->where('karyawan_id', $request->karyawan_id);
    }

    // Filter by date range
    if ($request->has('start_date') && $request->start_date != '') {
        $query->where('tanggal', '>=', $request->start_date);
    }

    if ($request->has('end_date') && $request->end_date != '') {
        $query->where('tanggal', '<=', $request->end_date);
    }

    // Filter by status kehadiran
    if ($request->has('status_kehadiran') && $request->status_kehadiran != '') {
        $query->where('status_kehadiran', $request->status_kehadiran);
    }

    // Filter by tipe_log
    if ($request->has('tipe_log') && $request->tipe_log != '') {
        $query->where('tipe_log', $request->tipe_log);
    }

    return DataTables::of($query)
        ->addIndexColumn()
        ->addColumn('nama_karyawan', function ($row) {
            return $row->karyawan->nama_lengkap ?? '-';
        })
        ->addColumn('nik_display', function ($row) {
            return $row->karyawan->nik ?? '-';
        })
        ->addColumn('nama_lengkap', function ($row) {
            return $row->karyawan->nama_lengkap ?? '-';
        })
        ->addColumn('tanggal_formatted', function ($row) {
            return Carbon::parse($row->tanggal)->format('d M Y');
        })
        ->addColumn('tipe_log_badge', function ($row) {
            $colors = [
                'attendance' => 'primary',
                'cuti' => 'info',
                'Cuti - Cuti Tahunan' => 'info',
            ];
            $color = $colors[$row->tipe_log] ?? 'secondary';
            return '<span class="badge badge-light-' . $color . '">' . $row->tipe_log . '</span>';
        })
        ->addColumn('status_badge', function ($row) {
            $colors = [
                'Hadir' => 'success',
                'Cuti - Cuti Tahunan' => 'info',
            ];
            $color = $colors[$row->status_kehadiran] ?? 'secondary';
            return '<span class="badge badge-light-' . $color . '">' . $row->status_kehadiran . '</span>';
        })
        ->addColumn('keterangan_display', function ($row) {
            if (!$row->keterangan) {
                return '-';
            }
            
            $keterangan = $row->keterangan;
            
            if (strpos($keterangan, 'Check in:') !== false) {
                return '<span class="text-success"><i class="ki-duotone ki-entrance-right fs-5 me-1"><span class="path1"></span><span class="path2"></span></i>' . $keterangan . '</span>';
            } elseif (strpos($keterangan, 'Check Out:') !== false || strpos($keterangan, 'Check out:') !== false) {
                return '<span class="text-danger"><i class="ki-duotone ki-entrance-left fs-5 me-1"><span class="path1"></span><span class="path2"></span></i>' . $keterangan . '</span>';
            }
            
            return $keterangan;
        })
        ->addColumn('reference_display', function ($row) {
            return $row->reference_id ?? '-';
        })
        ->editColumn('created_at', function ($row) {
            return Carbon::parse($row->created_at)->format('d M Y H:i');
        })
        ->rawColumns(['tipe_log_badge', 'status_badge', 'keterangan_display'])
        ->make(true);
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
    public function show(DailyLog $dailyLog)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(DailyLog $dailyLog)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, DailyLog $dailyLog)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(DailyLog $dailyLog)
    {
        //
    }
}
