<?php

namespace App\Http\Controllers;

use App\Models\Jabatan;
use Illuminate\Http\Request;
use App\Models\Company; // Asumsi perlu untuk relasi atau dropdown di form
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class JabatanController extends Controller
{
    public function __construct()
    {
        // 1. Otorisasi: Pastikan user memiliki kemampuan 'manage-jabatan'
        $this->middleware(function ($request, $next) {
            if (Gate::denies('manage-jabatan')) {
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
        // View utama untuk menampilkan tabel DataTables
        return view('dashboard.dashboard-admin.jabatan.index'); 
    }


    public function getData()
    {
        // Eager Load relasi 'user' (pembuat) 
        $jabatan = Jabatan::all();

        return DataTables::of($jabatan)
            ->addIndexColumn()
            
            ->addColumn('action', function ($jabatan) {
                return '<div class="btn-group" role="group">'
                     . '<a href="' . route('manage-jabatan.edit', $jabatan->id) . '" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></a>'
                     // Sesuaikan nama fungsi JS jika perlu (misal: deleteJabatan)
                     . '<button type="button" class="btn btn-sm btn-danger" onclick="deleteJabatan(' . $jabatan->id . ', \'' . $jabatan->nama_jabatan . '\')"><i class="fas fa-trash"></i></button>'
                     . '</div>';
            })
            
            // Tambahkan kolom baru yang dibuat ke rawColumns
            ->rawColumns(['action']) 
            ->make(true);
    }

    /**
     * Show the form for creating a new resource.
     */
     public function create()
    {
        // Ambil daftar perusahaan untuk dropdown
        return view('dashboard.dashboard-admin.jabatan.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            // Asumsi ada kolom kode_jabatan
            'kode_jabatan' => 'required|string|max:20|unique:jabatans,kode_jabatan',
            'nama_jabatan' => 'required|string|max:150',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        try {
            
            Jabatan::create([
                'kode_jabatan' => $request->kode_jabatan,
                'nama_jabatan' => $request->nama_jabatan,
            ]);

            return response()->json(['success' => true, 'message' => 'Jabatan berhasil ditambahkan!']);
        } catch (\Exception $e) {
            // \Log::error('Jabatan Store Error: ' . $e->getMessage()); 
            return response()->json(['success' => false, 'message' => 'Terjadi kesalahan saat menyimpan data.'], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
     public function edit(Jabatan $manage_jabatan)
    {
        $jabatan = $manage_jabatan;
        return view('dashboard.dashboard-admin.jabatan.edit', compact('jabatan'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Jabatan $manage_jabatan)
    {
        $jabatan = $manage_jabatan;

        $validator = Validator::make($request->all(), [
            'kode_jabatan' => [
                'required',
                'string',
                'max:20',
                // Pastikan kode unik, kecuali untuk kode_jabatan itu sendiri
                Rule::unique('jabatans', 'kode_jabatan')->ignore($jabatan->id), 
            ],
            'nama_jabatan' => 'required|string|max:150',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        try {

            $jabatan->update([
                'kode_jabatan' => $request->kode_jabatan,
                'nama_jabatan' => $request->nama_jabatan,
            ]);

            return response()->json(['success' => true, 'message' => 'Jabatan berhasil diperbarui!']);
        } catch (\Exception $e) {
            // \Log::error('Jabatan Update Error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Terjadi kesalahan saat memperbarui data.'], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
     public function destroy(Jabatan $manage_jabatan)
    {
        try {
            $manage_jabatan->delete();
            return response()->json(['success' => true, 'message' => 'Jabatan berhasil dihapus!']);
        } catch (\Exception $e) {
            // \Log::error('Jabatan Delete Error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Terjadi kesalahan saat menghapus jabatan.'], 500);
        }
    }
    
}
