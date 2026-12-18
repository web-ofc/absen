<?php

namespace App\Http\Controllers;

use App\Models\Cuti;
use Illuminate\Http\Request;
use App\Models\PengajuanSakit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Validation\Rule; // Tambahkan ini
use Illuminate\Support\Facades\Validator; // Tambahkan ini


class CutiController extends Controller
{
    
     public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('manage-cutis')) {
                abort(403, 'Unauthorized action.');
            }

            return $next($request);
        });
    }
    /** ================= INDEX (TAMPIL TABEL) ================= */
    public function index()
    {
        return view('dashboard.dashboard-admin.cutikategori.index');
    }

    /** ================= DATATABLES SERVER SIDE ================= */
   
    public function getData(Request $request)
    {
        $query = Cuti::query();

        return DataTables::of($query)
            ->addColumn('status_saldo_label', function ($row) {
                return $row->status_saldo 
                    ? '<span class="badge badge-light-success">Dipotong</span>' 
                    : '<span class="badge badge-light-secondary">Tidak Dipotong</span>';
            })
            ->addColumn('is_half_day', function ($row) {
                return $row->is_half_day 
                    ? '<span class="badge badge-light-success">Aktif</span>' 
                    : '<span class="badge badge-light-secondary">Tidak Aktif</span>';
            })
            ->addColumn('actions', function ($row) {
                return '
                    <div class="d-flex justify-content-end gap-2">
                        <button class="btn btn-icon btn-light-warning btn-sm btn-edit" data-id="' . $row->id . '" title="Edit">
                            <i class="ki-duotone ki-pencil fs-3">
                                <span class="path1"></span>
                                <span class="path2"></span>
                            </i>
                        </button>
                        <button class="btn btn-icon btn-light-danger btn-sm btn-delete" data-id="' . $row->id . '" title="Hapus">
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
            })
            ->rawColumns(['status_saldo_label', 'actions', 'is_half_day'])
            ->make(true);
    }

    /** ================= STORE ================= */
    public function store(Request $request)
    {
        $rules = [
            'kategori_cuti' => 'required|string|max:255',
            'status_saldo' => 'required|boolean',
            'is_half_day' => 'required|boolean',
            'deskripsi' => 'nullable|string|max:255',
            'max_hari' => 'nullable|integer|min:1|max:365',
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        Cuti::create($request->only(['kategori_cuti', 'status_saldo', 'is_half_day', 'deskripsi', 'max_hari']));

        return response()->json(['success' => true, 'message' => 'Kategori cuti berhasil ditambahkan.']);
    }

    /** ================= EDIT ================= */
    public function edit($id)
    {
        $cuti = Cuti::findOrFail($id);
        return response()->json($cuti);
    }

    /** ================= UPDATE ================= */
    public function update(Request $request, $id)
    {
        $rules = [
            'kategori_cuti' => 'required|string|max:255',
            'status_saldo' => 'required|boolean',
            'is_half_day' => 'required|boolean',
            'deskripsi' => 'nullable|string|max:255',
            'max_hari' => 'nullable|integer|min:1|max:365',
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $cuti = Cuti::findOrFail($id);
        $cuti->update($request->only(['kategori_cuti', 'status_saldo', 'is_half_day', 'deskripsi', 'max_hari']));

        return response()->json(['success' => true, 'message' => 'Kategori cuti berhasil diperbarui.']);
    }

    /** ================= DESTROY ================= */
    public function destroy($id)
    {
        $cuti = Cuti::findOrFail($id);
        $cuti->delete();

        return response()->json(['success' => true, 'message' => 'Kategori cuti berhasil dihapus.']);
    }
}
