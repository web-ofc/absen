<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\karyawansWithoutUser;
use Illuminate\Http\Request;

class KaryawansWithoutUserController extends Controller
{
    /**
     * GET /api/karyawan-without-user
     *
     * Return karyawan yang belum punya akun user di apps absen.
     * Dipakai apps gaji untuk sinkronasi — id karyawan absen
     * akan disimpan ke kolom absen_karyawan_id di tabel karyawans apps gaji.
     *
     * Query params:
     * - q        : string  (search nama / nik, optional)
     * - page     : int     (default 1)
     * - per_page : int     (default 15, max 100)
     */
    public function index(Request $request)
    {
        try {
            $perPage = min((int) $request->get('per_page', 15), 100);
            $search  = $request->get('q', '');

            $query = karyawansWithoutUser::query()
                ->select([
                    'id',           // ← ini yang akan jadi absen_karyawan_id di apps gaji
                    'nik',
                    'nama_lengkap',
                    'email_pribadi',
                    'telp_pribadi',
                    'join_date',
                    'jenis_kelamin',
                    'status_pernikahan',
                    'tempat_tanggal_lahir',
                    'alamat',
                    'no_ktp',
                    'status_resign',
                    'created_at',
                    'updated_at',
                ])
                ->orderBy('nama_lengkap');

            if (!empty($search)) {
                $query->where(function ($q) use ($search) {
                    $q->where('nama_lengkap', 'LIKE', "%{$search}%")
                      ->orWhere('nik', 'LIKE', "%{$search}%");
                });
            }

            $paginator = $query->paginate($perPage);

            return response()->json([
                'success' => true,
                'message' => 'Data karyawan tanpa user berhasil diambil',
                'data'    => $paginator->items(),
                'pagination' => [
                    'current_page' => $paginator->currentPage(),
                    'per_page'     => $paginator->perPage(),
                    'total'        => $paginator->total(),
                    'last_page'    => $paginator->lastPage(),
                    'from'         => $paginator->firstItem(),
                    'to'           => $paginator->lastItem(),
                ],
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * GET /api/karyawan-without-user/{id}
     *
     * Ambil satu karyawan by id (karyawans.id di apps absen)
     */
    public function show(int $id)
    {
        try {
            $karyawan = karyawansWithoutUser::findOrFail($id);

            return response()->json([
                'success' => true,
                'message' => 'Data karyawan ditemukan',
                'data'    => [
                    'id'                  => $karyawan->id,
                    'nik'                 => $karyawan->nik,
                    'nama_lengkap'        => $karyawan->nama_lengkap,
                    'email_pribadi'       => $karyawan->email_pribadi,
                    'telp_pribadi'        => $karyawan->telp_pribadi,
                    'join_date'           => $karyawan->join_date,
                    'jenis_kelamin'       => $karyawan->jenis_kelamin,
                    'status_pernikahan'   => $karyawan->status_pernikahan,
                    'tempat_tanggal_lahir'=> $karyawan->tempat_tanggal_lahir,
                    'alamat'              => $karyawan->alamat,
                    'no_ktp'              => $karyawan->no_ktp,
                    'status_resign'       => $karyawan->status_resign,
                ],
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Karyawan tidak ditemukan',
            ], 404);
        }
    }
}