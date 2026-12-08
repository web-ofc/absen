<?php

namespace App\Http\Controllers;

use App\Models\JenisKontrak;
use Illuminate\Support\Facades\Gate;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Validator;

class JenisKontrakController extends Controller
{
     public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('manage-jeniskontrak')) {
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
        return view('dashboard.dashboard-admin.jenis-kontrak.index');
    }

    public function getData(Request $request)
    {
        if ($request->ajax()) {
            $data = JenisKontrak::select(['id', 'kode_kontrak', 'nama_kontrak', 'hidden_fitur_cuti', 'created_at']);
            
            return DataTables::of($data)
                ->addIndexColumn()
                ->addColumn('hidden_fitur_cuti', function($row) {
                    return $row->hidden_fitur_cuti 
                        ? '<span class="badge badge-light-danger">Hidden</span>' 
                        : '<span class="badge badge-light-success">Visible</span>';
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
                ->rawColumns(['hidden_fitur_cuti', 'action'])
                ->make(true);
        }
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'kode_kontrak' => 'required|string|max:255|unique:jenis_kontraks,kode_kontrak',
            'nama_kontrak' => 'required|string|max:255',
            'hidden_fitur_cuti' => 'required|boolean',
        ], [
            'kode_kontrak.required' => 'Kode kontrak wajib diisi',
            'kode_kontrak.unique' => 'Kode kontrak sudah digunakan',
            'nama_kontrak.required' => 'Nama kontrak wajib diisi',
            'hidden_fitur_cuti.required' => 'Status fitur cuti wajib dipilih',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            JenisKontrak::create($request->all());
            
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

    public function edit($id)
    {
        try {
            $data = JenisKontrak::findOrFail($id);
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

    public function update(Request $request, $id)
    {
        $validator = Validator::make($request->all(), [
            'kode_kontrak' => 'required|string|max:255|unique:jenis_kontraks,kode_kontrak,' . $id,
            'nama_kontrak' => 'required|string|max:255',
            'hidden_fitur_cuti' => 'required|boolean',
        ], [
            'kode_kontrak.required' => 'Kode kontrak wajib diisi',
            'kode_kontrak.unique' => 'Kode kontrak sudah digunakan',
            'nama_kontrak.required' => 'Nama kontrak wajib diisi',
            'hidden_fitur_cuti.required' => 'Status fitur cuti wajib dipilih',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $jenisKontrak = JenisKontrak::findOrFail($id);
            $jenisKontrak->update($request->all());
            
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

    public function destroy($id)
    {
        try {
            $jenisKontrak = JenisKontrak::findOrFail($id);
            $jenisKontrak->delete();
            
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
