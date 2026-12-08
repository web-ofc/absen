<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use App\Models\ListPtkp;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Models\KaryawanPtkpHistory;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Validator;

class KaryawanPtkpHistoryController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('karyawan-ptkphistories')) {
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
        $karyawans = Karyawan::where('status_resign', false)
            ->orderBy('nama_lengkap')
            ->get();
        $ptkps = ListPtkp::orderBy('kriteria')->get();
        
        return view('dashboard.dashboard-admin.ptkp-history.index', compact('karyawans', 'ptkps'));
    }

        public function getData(Request $request)
    {
        if ($request->ajax()) {
            $data = KaryawanPtkpHistory::with(['karyawan', 'ptkp', 'updatedBy'])
                ->select('karyawan_ptkp_histories.*'); // Pake * aja atau spesifik table name
            
            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('karyawan_nama', function($row) {
                    return $row->karyawan ? $row->karyawan->nama_lengkap : '-';
                })
                ->addColumn('karyawan_nik', function($row) {
                    return $row->karyawan ? $row->karyawan->nik : '-';
                })
                ->addColumn('ptkp_kriteria', function($row) {
                    return $row->ptkp ? $row->ptkp->kriteria : '-';
                })
                ->addColumn('ptkp_status', function($row) {
                    return $row->ptkp ? $row->ptkp->status : '-';
                })
                ->addColumn('besaran_ptkp', function($row) {
                    return $row->ptkp ? 'Rp ' . number_format($row->ptkp->besaran_ptkp, 0, ',', '.') : '-';
                })
                ->addColumn('updated_by', function($row) {
                    return $row->updatedBy ? $row->updatedBy->name : '-';
                })
                ->addColumn('action', function($row) {
                    $editBtn = '<button type="button" class="btn btn-icon btn-bg-light btn-active-color-primary btn-sm me-1 btn-edit" data-id="'.$row->id.'">
                                    <i class="ki-duotone ki-pencil fs-2">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                </button>';
                    
                    $deleteBtn = '<button type="button" class="btn btn-icon btn-bg-light btn-active-color-danger btn-sm btn-delete" data-id="'.$row->id.'">
                                    <i class="ki-duotone ki-trash fs-2">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                        <span class="path3"></span>
                                        <span class="path4"></span>
                                        <span class="path5"></span>
                                    </i>
                                </button>';
                    
                    return $editBtn . $deleteBtn;
                })
                ->rawColumns(['action'])
                ->make(true);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
        public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'karyawan_id' => [
                'required',
                'exists:karyawans,id',
                Rule::unique('karyawan_ptkp_histories', 'karyawan_id')
                    ->where('tahun', $request->tahun)
            ],
            'ptkp_id' => 'required|exists:list_ptkps,id',
            'tahun' => 'required|integer|min:2000|max:2100',
        ], [
            'karyawan_id.required' => 'Karyawan wajib dipilih',
            'karyawan_id.exists' => 'Karyawan tidak ditemukan',
            'karyawan_id.unique' => 'Data PTKP untuk karyawan ini pada tahun tersebut sudah ada',
            'ptkp_id.required' => 'PTKP wajib dipilih',
            'ptkp_id.exists' => 'PTKP tidak ditemukan',
            'tahun.required' => 'Tahun wajib diisi',
            'tahun.integer' => 'Tahun harus berupa angka',
            'tahun.min' => 'Tahun minimal 2000',
            'tahun.max' => 'Tahun maksimal 2100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            KaryawanPtkpHistory::create([
                'karyawan_id' => $request->karyawan_id,
                'ptkp_id' => $request->ptkp_id,
                'tahun' => $request->tahun,
                'updated_by_id' => Auth::id(),
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Data berhasil disimpan'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        try {
            $data = KaryawanPtkpHistory::with(['karyawan', 'ptkp'])->findOrFail($id);
            return response()->json([
                'success' => true,
                'data' => $data
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak ditemukan'
            ], 404);
        }
    }

    /**
     * Update the specified resource in storage.
     */
        public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'karyawan_id' => [
                'required',
                'exists:karyawans,id',
                Rule::unique('karyawan_ptkp_histories', 'karyawan_id')
                    ->where('tahun', $request->tahun)
                    ->ignore($id)
            ],
            'ptkp_id' => 'required|exists:list_ptkps,id',
            'tahun' => 'required|integer|min:2000|max:2100',
        ], [
            'karyawan_id.required' => 'Karyawan wajib dipilih',
            'karyawan_id.exists' => 'Karyawan tidak ditemukan',
            'karyawan_id.unique' => 'Data PTKP untuk karyawan ini pada tahun tersebut sudah ada',
            'ptkp_id.required' => 'PTKP wajib dipilih',
            'ptkp_id.exists' => 'PTKP tidak ditemukan',
            'tahun.required' => 'Tahun wajib diisi',
            'tahun.integer' => 'Tahun harus berupa angka',
            'tahun.min' => 'Tahun minimal 2000',
            'tahun.max' => 'Tahun maksimal 2100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $history = KaryawanPtkpHistory::findOrFail($id);

            $history->update([
                'karyawan_id' => $request->karyawan_id,
                'ptkp_id' => $request->ptkp_id,
                'tahun' => $request->tahun,
                'updated_by_id' => Auth::id(),
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Data berhasil diupdate'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        try {
            $history = KaryawanPtkpHistory::findOrFail($id);
            $history->delete();
            
            return response()->json([
                'success' => true,
                'message' => 'Data berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }
}