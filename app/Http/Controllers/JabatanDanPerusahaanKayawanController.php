<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use App\Models\User;
use App\Models\Attendance;
use Illuminate\Http\Request;
use App\Models\HistoryMutasiJabatan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use App\Models\HistoryMutasiPerusahaan;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\Facades\DataTables;
use App\Models\JabatanDanPerusahaanKaryawan;
use Illuminate\Validation\Rule; // Tambahkan ini
use Illuminate\Support\Facades\Validator; // Tambahkan ini
use Illuminate\Support\Facades\DB; // Digunakan untuk transaksi database


class JabatanDanPerusahaanKayawanController extends Controller
{
     public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('manage-jabatan-perusahaan-karyawan')) {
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
        return view('dashboard.dashboard-admin.jabatan-company-karyawan.index');
    }

    /**
     * Get data for DataTables serverside
     */
    public function getData(Request $request)
{
    if ($request->ajax()) {
        $user = Auth::user();

        // Query awal
        $data = JabatanDanPerusahaanKaryawan::select('*');

        // Jika bukan admin, filter hanya data miliknya
        if ($user->role !== 'admin') {
            $data->where('id', $user->karyawan_id);
        }


        return DataTables::eloquent($data)
            ->addIndexColumn()
            ->addColumn('action', function($row){
                $btn = '<div class="btn-group" role="group">';
                $btn .= '<a href="'.route('manage-jabatanperusahaankaryawan.show', $row->id).'" class="btn btn-icon btn-light-primary btn-sm me-1" title="Detail">
                            <i class="ki-duotone ki-eye fs-2">
                                <span class="path1"></span>
                                <span class="path2"></span>
                                <span class="path3"></span>
                            </i>
                        </a>';
                $btn .= '</div>';
                return $btn;
            })
            ->addColumn('status_jabatan', function($row){
                if($row->nama_jabatan_terbaru) {
                    return '<span class="badge badge-light-success">'.e($row->nama_jabatan_terbaru).'</span>';
                }
                return '<span class="badge badge-light-warning">Belum Ada Jabatan</span>';
            })
            ->addColumn('status_perusahaan', function($row){
                if($row->company_name_terbaru) {
                    return '<span class="badge badge-light-primary">'.e($row->company_name_terbaru).'</span>';
                }
                return '<span class="badge badge-light-warning">Belum Ada Perusahaan</span>';
            })
            ->addColumn('join_date_formatted', function($row){
                if (!$row->join_date) return '-';
                try {
                    return \Carbon\Carbon::parse($row->join_date)->format('d M Y');
                } catch (\Exception $e) {
                    return '-';
                }
            })
            ->addColumn('tgl_mutasi_jabatan', function($row){
                if (!$row->tgl_mutasi_jabatan_terakhir) return '-';
                try {
                    return \Carbon\Carbon::parse($row->tgl_mutasi_jabatan_terakhir)->format('d M Y');
                } catch (\Exception $e) {
                    return '-';
                }
            })
            ->addColumn('tgl_mutasi_perusahaan', function($row){
                if (!$row->tgl_mutasi_perusahaan_terakhir) return '-';
                try {
                    return \Carbon\Carbon::parse($row->tgl_mutasi_perusahaan_terakhir)->format('d M Y');
                } catch (\Exception $e) {
                    return '-';
                }
            })
            ->rawColumns(['action', 'status_jabatan', 'status_perusahaan'])
            ->make(true);
    }

    return response()->json(['error' => 'Invalid request'], 400);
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
        $karyawan = JabatanDanPerusahaanKaryawan::findOrFail($id);
        
        // Ambil history mutasi jabatan
        $historyJabatan = HistoryMutasiJabatan::where('karyawan_id', $id)
            ->orderBy('tgl_mutasi', 'desc')
            ->get();
        
        // Ambil history mutasi perusahaan
        $historyPerusahaan = HistoryMutasiPerusahaan::where('karyawan_id', $id)
            ->orderBy('tgl_mutasi', 'desc')
            ->get();
        
        return view('dashboard.dashboard-admin.jabatan-company-karyawan.show', compact('karyawan', 'historyJabatan', 'historyPerusahaan'));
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
