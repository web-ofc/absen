<?php

namespace App\Http\Controllers;

use App\Models\Company;
use App\Models\Karyawan;
use Illuminate\Http\Request;
use App\Models\HistoryMutasiJabatan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Yajra\DataTables\Facades\DataTables;
use Illuminate\Validation\Rule; // Tambahkan ini
use Illuminate\Support\Facades\Validator; // Tambahkan ini

class CompanyController extends Controller
{

    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('manage-companies')) {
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
        return view('dashboard.dashboard-admin.companies.index');
    }

    /**
     * Mendapatkan data untuk Yajra Datatables.
     */
     public function getData()
    {
        // 1. Eager Load relasi 'user' untuk menghindari N+1 problem
        $companies = Company::with(['user']);


        return DataTables::of($companies)
            ->addIndexColumn()
            
            // Kolom baru untuk Nama User Pembuat
            ->addColumn('user_name', function ($company) {
                if ($company->user) {
                    // Menggunakan badge-info atau warna lain sesuai preferensi Anda
                    return '<span class="badge bg-info text-light">' . e($company->user->name) . '</span>';
                }
                return '<span class="badge bg-secondary">-</span>';
            })

            // SETELAH:
            ->addColumn('nama_ttd_display', function ($company) {
                return '<span class="">' . e($company->nama_ttd) . '</span>';
            })
            ->addColumn('jabatan_ttd_display', function ($company) {
                return '<span class="">' . e($company->jabatan_ttd) . '</span>';
            })
            ->addColumn('logo_thumbnail', function ($company) {
                 if ($company->logo && $company->logo !== 'default_logo.png') {
                    // Pastikan path ke asset/storage sudah benar
                    return '<img src="' . asset('storage/' . $company->logo) . '" class="img-thumbnail" width="50">';
                }
                return '-';
            })

            ->addColumn('ttd_thumbnail', function ($company) {
                 if ($company->ttd && $company->ttd !== '') {
                    // Pastikan path ke asset/storage sudah benar
                    return '<img src="' . asset('storage/' . $company->ttd) . '" class="img-thumbnail" width="50">';
                }
                return '-';
            })
            
            ->addColumn('action', function ($company) {
                return '<div class="btn-group" role="group">'
                     . '<a href="' . route('manage-companies.edit', $company->id) . '" class="btn btn-sm btn-warning"><i class="fas fa-edit"></i></a>'
                     . '<button type="button" class="btn btn-sm btn-danger" onclick="deleteCompany(' . $company->id . ', \'' . $company->company_name . '\')"><i class="fas fa-trash"></i></button>'
                     . '</div>';
            })
            
            // 'user_name' ditambahkan ke kolom yang bisa diakses
             // Tambahkan 'jabatan_ttd_display'
            ->rawColumns(['logo_thumbnail','ttd_thumbnail', 'action','user_name', 'nama_ttd_display', 'jabatan_ttd_display'])
            ->make(true);
    }

        public function getKaryawanJabatan($id)
    {
        try {
            $jabatan = HistoryMutasiJabatan::where('karyawan_id', $id)
                ->orderBy('tgl_mutasi', 'desc')
                ->first();
            
            if ($jabatan) {
                return response()->json([
                    'success' => true,
                    'jabatan' => $jabatan->nama_jabatan_baru ?? 'Tidak ada jabatan'
                ]);
            }
            
            return response()->json([
                'success' => false,
                'jabatan' => 'Jabatan tidak ditemukan'
            ], 404);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'jabatan' => 'Error mengambil jabatan'
            ], 500);
        }
    }
    
    /**
     * Show the form for creating a new resource.
     */
        public function create()
    {
        $karyawans = Karyawan::orderBy('nama_lengkap')->get();
        return view('dashboard.dashboard-admin.companies.create', compact('karyawans'));
    }
    /**
     * Store a newly created resource in storage.
     */
    // ... di dalam CompanyController
        public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'code' => 'required|string|max:20|unique:companies,code',
            'company_name' => 'required|string|max:150',
            'nama_ttd_id' => 'required|exists:karyawans,id',
            'jabatan_ttd' => 'required|string|max:150', // PASTIKAN INI ADA
            'logo' => 'nullable|image|max:2048',
            'ttd' => 'nullable|image|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false, 
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors() // TAMBAHKAN INI
            ], 422);
        }

        try {
            $logoPath = null;
            if ($request->hasFile('logo')) {
                $logoPath = $request->file('logo')->store('logos', 'public');
            }

            $ttdPath = null;
            if ($request->hasFile('ttd')) {
                $ttdPath = $request->file('ttd')->store('ttds', 'public');
            }

            $currentUserId = Auth::id();
            
            // ✅ AMBIL KARYAWAN UNTUK MENDAPATKAN NAMA
            $karyawan = Karyawan::findOrFail($request->nama_ttd_id);
            
            Company::create([
                'user_id' => $currentUserId,
                'code' => $request->code,
                'nama_ttd' => $karyawan->nama_lengkap,  // SIMPAN NAMA
                'jabatan_ttd' => $request->jabatan_ttd, // SIMPAN JABATAN
                'company_name' => $request->company_name,
                'logo' => $logoPath ?? 'default_logo.png',
                'ttd' => $ttdPath ?? '',
            ]);

            return response()->json([
                'success' => true, 
                'message' => 'Perusahaan berhasil ditambahkan!'
            ]);
            
        } catch (\Exception $e) {
            // ✅ TAMBAHKAN DETAIL ERROR
            \Log::error('Company Store Error: ' . $e->getMessage());
            \Log::error('Stack Trace: ' . $e->getTraceAsString());
            
            return response()->json([
                'success' => false, 
                'message' => 'Terjadi kesalahan saat menyimpan data.',
                'error' => $e->getMessage(), // UNTUK DEBUGGING (HAPUS DI PRODUCTION)
                'line' => $e->getLine()      // UNTUK DEBUGGING (HAPUS DI PRODUCTION)
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     * Tidak diimplementasikan karena tidak diminta, tetapi bisa ditambahkan jika perlu.
     */
    public function show(Company $manage_company)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     */
        public function edit(Company $manage_company)
    {
        $company = $manage_company;
        $karyawans = Karyawan::orderBy('nama_lengkap')->get();
        return view('dashboard.dashboard-admin.companies.edit', compact('company', 'karyawans'));
    }
    /**
     * Update the specified resource in storage.
     */
    // ... di dalam CompanyController
        public function update(Request $request, Company $manage_company)
    {
        $company = $manage_company;

        $validator = Validator::make($request->all(), [
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('companies', 'code')->ignore($company->id),
            ],
            'nama_ttd_id' => 'required|exists:karyawans,id',
            'jabatan_ttd' => 'required|string|max:150',
            'company_name' => 'required|string|max:150',
            'logo' => 'nullable|image|max:2048',
            'ttd' => 'nullable|image|max:2048',  // TAMBAHKAN INI
        ]);
        

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        try {
            $logoPath = $company->logo;
            $ttdPath = $company->ttd;  // TAMBAHKAN INI
            $currentUserId = Auth::id();

            if ($request->hasFile('logo')) {
                if ($company->logo && Storage::disk('public')->exists($company->logo) && $company->logo !== 'default_logo.png') {
                    Storage::disk('public')->delete($company->logo);
                }
                $logoPath = $request->file('logo')->store('logos', 'public');
            }

            // TAMBAHKAN HANDLING TTD INI
            if ($request->hasFile('ttd')) {
                if ($company->ttd && Storage::disk('public')->exists($company->ttd) && $company->ttd !== '') {
                    Storage::disk('public')->delete($company->ttd);
                }
                $ttdPath = $request->file('ttd')->store('ttds', 'public');
            }

            $karyawan = Karyawan::findOrFail($request->nama_ttd_id);


            $company->update([
                'user_id' => $currentUserId, 
                'code' => $request->code,
                'nama_ttd' => $karyawan->nama_lengkap,
                'jabatan_ttd' => $request->jabatan_ttd,
                'logo' => $logoPath,
                'ttd' => $ttdPath,  // TAMBAHKAN INI
            ]);

            return response()->json(['success' => true, 'message' => 'Perusahaan berhasil diperbarui!']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Terjadi kesalahan saat memperbarui data.'], 500);
        }
    }
    /**
     * Remove the specified resource from storage.
     */
        public function destroy(Company $manage_company)
    {
        try {
            // Hapus logo dari storage
            if ($manage_company->logo && Storage::disk('public')->exists($manage_company->logo) && $manage_company->logo !== 'default_logo.png') {
                Storage::disk('public')->delete($manage_company->logo);
            }
            
            // TAMBAHKAN PENGHAPUSAN TTD INI
            if ($manage_company->ttd && Storage::disk('public')->exists($manage_company->ttd) && $manage_company->ttd !== '') {
                Storage::disk('public')->delete($manage_company->ttd);
            }
            
            $manage_company->delete();
            return response()->json(['success' => true, 'message' => 'Perusahaan berhasil dihapus!']);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Terjadi kesalahan saat menghapus perusahaan.'], 500);
        }
    }
}
