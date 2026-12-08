<?php

namespace App\Http\Controllers;

use App\Models\ListPtkp;
use App\Models\JenisTer;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Validator;

class ListPtkpController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('manage-ptkp')) {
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
        $jenisTers = JenisTer::orderBy('jenis_ter')->get();
        
        return view('dashboard.dashboard-admin.ptkp.index', compact('jenisTers'));
    }

    public function getData(Request $request)
    {
        if ($request->ajax()) {
            $data = ListPtkp::with('jenisTer')
                ->select('list_ptkps.*');
            
            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('jenis_ter', function($row) {
                    return $row->jenisTer ? $row->jenisTer->jenis_ter : '-';
                })
                ->addColumn('besaran_ptkp_formatted', function($row) {
                    return 'Rp ' . number_format($row->besaran_ptkp, 0, ',', '.');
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
            'kriteria' => 'required|string|max:255',
            'status' => 'required|string|max:255',
            'besaran_ptkp' => 'required|numeric|min:0',
            'jenis_ter_id' => 'required|exists:jenis_ters,id',
        ], [
            'kriteria.required' => 'Kriteria wajib diisi',
            'status.required' => 'Status wajib diisi',
            'besaran_ptkp.required' => 'Besaran PTKP wajib diisi',
            'besaran_ptkp.numeric' => 'Besaran PTKP harus berupa angka',
            'besaran_ptkp.min' => 'Besaran PTKP tidak boleh kurang dari 0',
            'jenis_ter_id.required' => 'Jenis TER wajib dipilih',
            'jenis_ter_id.exists' => 'Jenis TER tidak ditemukan',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            ListPtkp::create([
                'kriteria' => $request->kriteria,
                'status' => $request->status,
                'besaran_ptkp' => $request->besaran_ptkp,
                'jenis_ter_id' => $request->jenis_ter_id,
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
            $data = ListPtkp::with('jenisTer')->findOrFail($id);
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
            'kriteria' => 'required|string|max:255',
            'status' => 'required|string|max:255',
            'besaran_ptkp' => 'required|numeric|min:0',
            'jenis_ter_id' => 'required|exists:jenis_ters,id',
        ], [
            'kriteria.required' => 'Kriteria wajib diisi',
            'status.required' => 'Status wajib diisi',
            'besaran_ptkp.required' => 'Besaran PTKP wajib diisi',
            'besaran_ptkp.numeric' => 'Besaran PTKP harus berupa angka',
            'besaran_ptkp.min' => 'Besaran PTKP tidak boleh kurang dari 0',
            'jenis_ter_id.required' => 'Jenis TER wajib dipilih',
            'jenis_ter_id.exists' => 'Jenis TER tidak ditemukan',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $ptkp = ListPtkp::findOrFail($id);
            $ptkp->update([
                'kriteria' => $request->kriteria,
                'status' => $request->status,
                'besaran_ptkp' => $request->besaran_ptkp,
                'jenis_ter_id' => $request->jenis_ter_id,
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
            $ptkp = ListPtkp::findOrFail($id);
            $ptkp->delete();
            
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