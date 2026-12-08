<?php

namespace App\Http\Controllers;

use App\Models\Karyawan;
use App\Models\DataKeluarga;
use Illuminate\Http\Request;
use App\Models\RiwayatPendidikan;
use Illuminate\Support\Facades\Auth;

class RiwayatPendidikanController extends Controller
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
            'pendidikan.*.jenjang_pendidikan' => 'required',
            'pendidikan.*.nama_sekolah' => 'required|string|max:150',
            'pendidikan.*.periode' => 'nullable|string|max:50',
            'pendidikan.*.jurusan' => 'nullable|string|max:100',
            'pendidikan.*.peringkat' => 'nullable|string|max:50',
        ]);

         foreach ($validated['pendidikan'] as $data) {
            $data['created_by_id'] = Auth::id(); // 🟢 Tambahkan di sini
            $karyawan->riwayatPendidikan()->create($data);
        }

        return redirect()->back()->with('success', 'Riwayat pendidikan berhasil ditambahkan');
    }
    /**
     * Display the specified resource.
     */
    public function show(RiwayatPendidikan $riwayatPendidikan)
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
            $riwayatPendidikan = RiwayatPendidikan::findOrFail($id);
        } else {
            // Jika user biasa, hanya bisa akses data miliknya sendiri
            $riwayatPendidikan = RiwayatPendidikan::where('karyawan_id', Auth::user()->karyawan->id)
                                        ->findOrFail($id);
        }
        
        return response()->json($riwayatPendidikan);
    }

    /**
     * Update the specified resource in storage.
     */
        public function update(Request $request, $id)
    {
        // Aturan validasi dasar
        $rules = [
            'jenjang_pendidikan' => 'required',
            'nama_sekolah' => 'required|string|max:150',
            'periode' => 'nullable|string|max:50',
            'jurusan' => 'nullable|string|max:100',
            'peringkat' => 'nullable|string|max:50',
        ];

        // Tambahkan aturan karyawan_id jika admin
        if (Auth::user()->role === 'admin') {
            $rules['karyawan_id'] = 'required|exists:karyawans,id';
        }

        $validated = $request->validate($rules);

        // Ambil data berdasarkan role
        if (Auth::user()->role === 'admin') {
            $riwayatPendidikan = RiwayatPendidikan::findOrFail($id);
        } else {
            $riwayatPendidikan = RiwayatPendidikan::where('karyawan_id', Auth::user()->karyawan->id)
                                                ->findOrFail($id);
            // Lock karyawan_id agar tidak berubah
            $validated['karyawan_id'] = Auth::user()->karyawan->id;
        }

        // Update data
        $validated['updated_by_id'] = Auth::id();
        $riwayatPendidikan->update($validated);

        return redirect()->back()->with('success', 'Riwayat pendidikan berhasil diperbarui');
    }


    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $riwayatPendidikan = RiwayatPendidikan::findOrFail($id);
        $riwayatPendidikan->delete();

        return redirect()->back()->with('success', 'Riwayat pendidikan berhasil dihapus');
    }
}
