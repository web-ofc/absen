<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\EmergencyInformation;
use Illuminate\Support\Facades\Auth;

class EmergencyInformationController extends Controller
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
        $karyawanId = null; // Variabel untuk menyimpan ID Karyawan yang akan disimpan

        // 1. Tentukan ID Karyawan berdasarkan Role pengguna
        if ($user->role === 'admin') {
            // Jika Admin, wajib ada karyawan_id dari input form
            $request->validate([
                'karyawan_id' => 'required|exists:karyawans,id', // Validasi input karyawan_id
            ]);
            $karyawanId = $request->karyawan_id;

        } else {
            // Jika User biasa, ambil karyawan_id dari relasi Auth::user()
            // Asumsikan relasi 'karyawan' ada di model User
            if (!$user->karyawan) {
                return redirect()->back()->with('error', 'Data karyawan Anda belum lengkap. Tidak dapat menambahkan kontak darurat.');
            }
            $karyawanId = $user->karyawan->id;
        }

        // 2. Validasi data form
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'relationship' => 'required|string|max:50',
            'alamat' => 'nullable|string',
            'telp' => 'required|string|max:20',
            // Note: karyawan_id sudah divalidasi/ditetapkan di atas
        ]);

        // 3. Simpan data ke database
        EmergencyInformation::create([
            'karyawan_id' => $karyawanId, // Menggunakan karyawan_id yang sudah ditentukan
            'name' => $validated['name'],
            'relationship' => $validated['relationship'],
            'alamat' => $validated['alamat'],
            'telp' => $validated['telp'],
            'created_by_id' => Auth::id(), // ✅ Tambah ini
        ]);

        return redirect()->back()->with('success', 'Kontak darurat berhasil ditambahkan');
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
        // Cek apakah user sudah terhubung ke data karyawan
        if (Auth::user()->role !== 'admin' && !Auth::user()->karyawan) {
            // Lemparkan 404 jika user biasa belum punya data karyawan
            abort(404, 'Data Karyawan Anda tidak ditemukan.'); 
        }
        
        // Jika admin, bisa akses semua data
        if (Auth::user()->role === 'admin') {
            $emergencyInformation = EmergencyInformation::findOrFail($id);
        } else {
            // Jika user biasa, hanya bisa akses data miliknya sendiri
            $karyawanId = Auth::user()->karyawan->id;

            $emergencyInformation = EmergencyInformation::where('karyawan_id', $karyawanId)
                                                        ->findOrFail($id);
        }

        return response()->json($emergencyInformation);
    }
    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        // Cek apakah user sudah terhubung ke data karyawan
        if (Auth::user()->role !== 'admin' && !Auth::user()->karyawan) {
            return redirect()->back()->with('error', 'Data Karyawan Anda tidak ditemukan. Update dibatalkan.')->status(403);
        }
        
        // Aturan validasi dasar
        $rules = [
            'name' => 'required|string|max:150',
            'relationship' => 'required|string|max:50',
            'alamat' => 'nullable|string',
            'telp' => 'required|string|max:20',
        ];

        // Jika admin, tambahkan aturan untuk karyawan_id
        if (Auth::user()->role === 'admin') {
            $rules['karyawan_id'] = 'required|exists:karyawans,id';
        }

        $validated = $request->validate($rules);

        // 1. Ambil data yang akan diperbarui dengan otorisasi
        if (Auth::user()->role === 'admin') {
            // Admin bisa update semua data
            $emergencyInformation = EmergencyInformation::findOrFail($id);
            
        } else {
            // User biasa hanya bisa update data yang terikat pada karyawan_id-nya
            $karyawanId = Auth::user()->karyawan->id;
            
            $emergencyInformation = EmergencyInformation::where('karyawan_id', $karyawanId)
                                                        ->findOrFail($id);

            // Pastikan karyawan_id yang tersimpan tidak berubah saat user biasa mengupdate
            $validated['karyawan_id'] = $karyawanId;
        }
        
        // 2. Lakukan proses update
        $validated['updated_by_id'] = Auth::id(); // ✅ Tambah ini
        $emergencyInformation->update($validated);

        return redirect()->back()->with('success', 'Kontak darurat berhasil diperbarui');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $emergencyInformation = EmergencyInformation::findOrFail($id);
        $emergencyInformation->delete();

        return redirect()->back()->with('success', 'Kontak darurat berhasil dihapus');
    }
}
