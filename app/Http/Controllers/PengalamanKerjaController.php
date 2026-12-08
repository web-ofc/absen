<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use Illuminate\Http\Request;
use App\Models\PengalamanKerja;
use Illuminate\Support\Facades\Auth;

class PengalamanKerjaController extends Controller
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
        
        
        $validated = $request->validate([
            'pengalaman.*.nama_perusahaan' => 'required|string|max:150',
            'pengalaman.*.periode_kerja' => 'required|string|max:50',
            'pengalaman.*.alamat_perusahaan' => 'nullable|string',
            'pengalaman.*.no_telp_perusahaan' => 'nullable|string|max:20',
            'pengalaman.*.jabatan_awal' => 'required|string|max:100',
            'pengalaman.*.jabatan_akhir' => 'required|string|max:100',
            'pengalaman.*.alasan_berhenti' => 'nullable|string',
            'pengalaman.*.gaji_terakhir' => 'nullable|numeric|min:0',
        ]);

        foreach ($validated['pengalaman'] as $data) {
             $data['created_by_id'] = Auth::id(); // 🟢 Tambahkan di sini
            $karyawan->pengalamanKerja()->create($data);
        }

         return redirect()->back()->with('success', 'Pengalaman Kerja berhasil ditambahkan');

    }

    /**
     * Display the specified resource.
     */
    public function show(PengalamanKerja $pengalamanKerja)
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
            $pengalamanKerja = PengalamanKerja::findOrFail($id);
        } else {
            // Jika user biasa, hanya bisa akses data miliknya sendiri
            $pengalamanKerja = PengalamanKerja::where('karyawan_id', Auth::user()->karyawan->id)
                                        ->findOrFail($id);
        }
        return response()->json($pengalamanKerja);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        $rules = [
            'nama_perusahaan' => 'required|string|max:150',
            'periode_kerja' => 'required|string|max:50',
            'alamat_perusahaan' => 'nullable|string',
            'no_telp_perusahaan' => 'nullable|string|max:20',
            'jabatan_awal' => 'required|string|max:100',
            'jabatan_akhir' => 'required|string|max:100',
            'alasan_berhenti' => 'nullable|string',
            'gaji_terakhir' => 'nullable|numeric|min:0',
        ];

         // Tambahkan aturan karyawan_id jika admin
        if (Auth::user()->role === 'admin') {
            $rules['karyawan_id'] = 'required|exists:karyawans,id';
        }

        $validated = $request->validate($rules);

        // Ambil data berdasarkan role
        if (Auth::user()->role === 'admin') {
            $pengalamanKerja = PengalamanKerja::findOrFail($id);
        } else {
            $pengalamanKerja = PengalamanKerja::where('karyawan_id', Auth::user()->karyawan->id)
                                                ->findOrFail($id);
            // Lock karyawan_id agar tidak berubah
            $validated['karyawan_id'] = Auth::user()->karyawan->id;
        }

        // Update data
        $validated['updated_by_id'] = Auth::id();
        $pengalamanKerja->update($validated);

        return redirect()->back()->with('success', 'Pengalaman kerja berhasil diperbarui');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $pengalamanKerja = PengalamanKerja::findOrFail($id);
        $pengalamanKerja->delete();

        return redirect()->back()->with('success', 'Pengalaman kerja berhasil dihapus');
    }
}
