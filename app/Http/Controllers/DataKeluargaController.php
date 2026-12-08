<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use App\Models\DataKeluarga;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DataKeluargaController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        //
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

    // --- Jika Admin, maka ambil karyawan_id dari input ---
    if ($user->role === 'admin') {
        $karyawan = Karyawan::findOrFail($request->karyawan_id);
    } else {
        // --- Jika User biasa, ambil dari relasi dirinya sendiri ---
        if (!$user->karyawan) {
            return redirect()->back()->with('error', 'Silakan lengkapi data Karyawan utama Anda terlebih dahulu.');
        }
        $karyawan = $user->karyawan;

    }

    // --- Validasi ---
    $validated = $request->validate([
        'keluarga.*.hub_keluarga' => 'required|string|max:50',
        'keluarga.*.name' => 'required|string|max:150',
        'keluarga.*.jenis_kelamin' => 'required|in:Laki-laki,Perempuan',
        'keluarga.*.tempat_tanggal_lahir' => 'nullable|string|max:150',
        'keluarga.*.pendidikan' => 'nullable|string|max:100',
        'keluarga.*.pekerjaan' => 'nullable|string|max:100',
    ]);

    // --- Simpan Data ---
    foreach ($validated['keluarga'] as $keluarga) {
        $keluarga['created_by_id'] = Auth::id(); // 🟢 Tambahkan di sini
        $karyawan->dataKeluarga()->create($keluarga);
    }

    return redirect()->back()->with('success', 'Data keluarga berhasil ditambahkan');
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
        // Jika admin, bisa akses semua data
        if (Auth::user()->role === 'admin') {
            $dataKeluarga = DataKeluarga::findOrFail($id);
        } else {
            // Jika user biasa, hanya bisa akses data miliknya sendiri
            $dataKeluarga = DataKeluarga::where('karyawan_id', Auth::user()->karyawan->id)
                                        ->findOrFail($id);
        }
        
        return response()->json($dataKeluarga);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        // Validation rules berbeda untuk admin dan user
        $rules = [
            'hub_keluarga' => 'required|string|max:50',
            'name' => 'required|string|max:150',
            'jenis_kelamin' => 'required|in:Laki-laki,Perempuan',
            'tempat_tanggal_lahir' => 'nullable|string|max:150',
            'pendidikan' => 'nullable|string|max:100',
            'pekerjaan' => 'nullable|string|max:100',
        ];

        // Admin harus memilih karyawan_id
        if (Auth::user()->role === 'admin') {
            $rules['karyawan_id'] = 'required|exists:karyawans,id';
        }

        $validated = $request->validate($rules);

        // Jika admin, bisa update semua data
        if (Auth::user()->role === 'admin') {
            $dataKeluarga = DataKeluarga::findOrFail($id);
        } else {
            // Jika user biasa, hanya bisa update data miliknya sendiri
            $dataKeluarga = DataKeluarga::where('karyawan_id', Auth::user()->karyawan->id)
                                        ->findOrFail($id);
            
            // Pastikan karyawan_id tidak berubah (untuk keamanan)
            $validated['karyawan_id'] = Auth::user()->karyawan->id;
        }

        $validated['updated_by_id'] = Auth::id();
        $dataKeluarga->update($validated);

        return redirect()->back()->with('success', 'Data keluarga berhasil diperbarui');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $dataKeluarga = DataKeluarga::findOrFail($id);
        $dataKeluarga->delete();

        return redirect()->back()->with('success', 'Data keluarga berhasil dihapus');
    }
}
