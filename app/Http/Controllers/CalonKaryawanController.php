<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CalonKaryawan;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
class CalonKaryawanController extends Controller
{
         public function __construct()
    {
        $this->middleware(function ($request, $next) {
            if (Gate::denies('calon-karyawan')) {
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
        
        // Cek apakah user sudah punya data calon karyawan
        $calonKaryawan = CalonKaryawan::where('created_by_id', $user->id)->first();
        
        // Return view dengan data (null jika belum ada)
        return view('dashboard.dashboard-calon-karyawan.calon-karyawan-data.index', compact('calonKaryawan'));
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
        $user = Auth::user();
        
        // Validation rules
        $rules = [
            'nama_lengkap' => 'required|string|max:150',
            'email_pribadi' => 'nullable|email|max:100|unique:calon_karyawans,email_pribadi,' . ($request->id ?? 'NULL') . ',id',
            'tempat_lahir' => 'nullable|string|max:100',
            'tanggal_lahir' => 'nullable|date',
            'alamat' => 'nullable|string',
            'telp_pribadi' => 'nullable|string|max:20',
            'alamat_tinggal_ortu' => 'nullable|string',
            'agama' => 'nullable|in:Islam,Kristen,Katolik,Hindu,Buddha,Konghucu,Lainnya',
            'no_ktp' => 'required|string|size:16|unique:calon_karyawans,no_ktp,' . ($request->id ?? 'NULL') . ',id',
            'gol_darah' => 'nullable|in:A,B,AB,O,A+,A-,B+,B-,AB+,AB-,O+,O-',
            'kewarganegaraan' => 'nullable|string|max:50',
            'hobby' => 'nullable|string|max:100',
            'status_pernikahan' => 'required|in:belum menikah,menikah,janda/duda',
            'nama_bank' => 'nullable|string|max:255',
            'no_rek' => 'nullable|string|max:255',
            'no_npwp' => 'required|string',
            'jenis_kelamin' => 'nullable|in:L,P',
            
            // File validation
            'file_npwp' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'file_skck' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'file_ktp' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'file_kk' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'file_ijazah' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
            'file_pas_foto' => 'nullable|file|mimes:jpg,jpeg,png|max:2048',
        ];

        $validated = $request->validate($rules);

        // Gabungkan tempat dan tanggal lahir
        if ($request->tempat_lahir && $request->tanggal_lahir) {
            $validated['tempat_tanggal_lahir'] = $request->tempat_lahir . ', ' . $request->tanggal_lahir;
        }
        
        // Remove individual fields
        unset($validated['tempat_lahir'], $validated['tanggal_lahir']);

        // Cek apakah data sudah ada
        $calonKaryawan = CalonKaryawan::where('created_by_id', $user->id)->first();

        // Handle file uploads
        $fileFields = ['file_npwp', 'file_skck', 'file_ktp', 'file_kk', 'file_ijazah', 'file_pas_foto'];
        
        foreach ($fileFields as $field) {
            if ($request->hasFile($field)) {
                // Delete old file if exists
                if ($calonKaryawan && $calonKaryawan->$field) {
                    Storage::disk('public')->delete($calonKaryawan->$field);
                }
                
                // Upload new file
                $validated[$field] = $request->file($field)->store('calon-karyawan-documents', 'public');
            }
        }

        if ($calonKaryawan) {
            // UPDATE existing data
            $validated['updated_by_id'] = $user->id;
            $calonKaryawan->update($validated);
            
            return redirect()->route('manage-calonkaryawan.index')
                ->with('success', 'Data berhasil diperbarui!')
                ->with('alert_type', 'update');
        } else {
            // CREATE new data
            $validated['created_by_id'] = $user->id;
            $validated['updated_by_id'] = $user->id;
            
            CalonKaryawan::create($validated);
            
            return redirect()->route('manage-calonkaryawan.index')
                ->with('success', 'Data berhasil disimpan!')
                ->with('alert_type', 'create');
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
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $user = Auth::user();
        
        $calonKaryawan = CalonKaryawan::where('id', $id)
            ->where('created_by_id', $user->id)
            ->firstOrFail();
        
        // Delete all uploaded files
        $fileFields = ['file_npwp', 'file_skck', 'file_ktp', 'file_kk', 'file_ijazah', 'file_pas_foto'];
        
        foreach ($fileFields as $field) {
            if ($calonKaryawan->$field) {
                Storage::disk('public')->delete($calonKaryawan->$field);
            }
        }
        
        $calonKaryawan->delete();
        
        return redirect()->route('manage-calonkaryawan.index')
            ->with('success', 'Data berhasil dihapus!');
    }
}
