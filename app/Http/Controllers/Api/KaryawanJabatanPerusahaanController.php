<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\JabatanDanPerusahaanKaryawan;

class KaryawanJabatanPerusahaanController extends Controller
{
    /**
     * GET /api/karyawan-jabatan-perusahaan
     * 
     * Endpoint untuk apps gaji:
     * - Search karyawan by nama/nik
     * - Return data karyawan + jabatan terbaru + company terbaru (sebagai suggestion)
     * - company_id_terbaru = absen_company_id (dari apps absen), hanya sebagai suggest
     * 
     * Query params:
     * - q        : string (search nama / nik, optional)
     * - page     : int (default 1)
     * - per_page : int (default 15, max 100)
     */
    public function index(Request $request)
    {
        try {
            $perPage = min((int) $request->get('per_page', 15), 100);
            $search  = $request->get('q', '');

            $query = JabatanDanPerusahaanKaryawan::query()
                ->select([
                    'id',
                    'nik',
                    'nama_lengkap',
                    'email_pribadi',
                    'join_date',
                    'jabatan_id_terbaru',
                    'kode_jabatan_terbaru',
                    'nama_jabatan_terbaru',
                    'tgl_mutasi_jabatan_terakhir',
                    'company_id_terbaru',   // ini = absen_company_id (untuk suggestion)
                    'company_code_terbaru',
                    'company_name_terbaru',
                    'company_logo_terbaru',
                    'tgl_mutasi_perusahaan_terakhir',
                ]);

            if (!empty($search)) {
                $query->where(function ($q) use ($search) {
                    $q->where('nama_lengkap', 'LIKE', "%{$search}%")
                      ->orWhere('nik', 'LIKE', "%{$search}%");
                });
            }

            $query->orderBy('id', 'asc');

            $results = $query->paginate($perPage);

            // Format results - company_id_terbaru = suggestion absen_company_id
            $data = $results->getCollection()->map(function ($row) {
                return [
                    // Karyawan
                    'id'           => $row->id,   // absen_karyawan_id
                    'nik'          => $row->nik,
                    'nama_lengkap' => $row->nama_lengkap,
                    'email'        => $row->email_pribadi,
                    'join_date'    => $row->join_date,

                    // Jabatan terbaru
                    'jabatan' => [
                        'id'           => $row->jabatan_id_terbaru,
                        'kode_jabatan' => $row->kode_jabatan_terbaru,
                        'nama_jabatan' => $row->nama_jabatan_terbaru,
                        'tgl_mutasi'   => $row->tgl_mutasi_jabatan_terakhir,
                    ],

                    // Company terbaru — HANYA SUGGESTION
                    // Yang masuk database gaji tetap absen_company_id yang dipilih user
                    'company_suggestion' => [
                        'absen_company_id' => $row->company_id_terbaru,  // ✅ ini yg dipakai
                        'company_code'     => $row->company_code_terbaru,
                        'company_name'     => $row->company_name_terbaru,
                        'company_logo'     => $row->company_logo_terbaru,
                        'tgl_mutasi'       => $row->tgl_mutasi_perusahaan_terakhir,
                    ],
                ];
            });

            return response()->json([
                'success' => true,
                'message' => 'Data karyawan berhasil diambil',
                'data'    => $data,
                'pagination' => [
                    'current_page' => $results->currentPage(),
                    'per_page'     => $results->perPage(),
                    'total'        => $results->total(),
                    'last_page'    => $results->lastPage(),
                    'from'         => $results->firstItem(),
                    'to'           => $results->lastItem(),
                ],
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data karyawan',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * GET /api/karyawan-jabatan-perusahaan/{id}
     * 
     * Ambil satu karyawan by absen_karyawan_id
     * Untuk auto-fill company suggestion setelah karyawan dipilih
     */
    public function show($id)
    {
        try {
            $row = JabatanDanPerusahaanKaryawan::where('id', $id)->firstOrFail();

            return response()->json([
                'success' => true,
                'message' => 'Data karyawan ditemukan',
                'data'    => [
                    'id'           => $row->id,
                    'nik'          => $row->nik,
                    'nama_lengkap' => $row->nama_lengkap,
                    'email'        => $row->email_pribadi,
                    'join_date'    => $row->join_date,

                    'jabatan' => [
                        'id'           => $row->jabatan_id_terbaru,
                        'kode_jabatan' => $row->kode_jabatan_terbaru,
                        'nama_jabatan' => $row->nama_jabatan_terbaru,
                        'tgl_mutasi'   => $row->tgl_mutasi_jabatan_terakhir,
                    ],

                    'company_suggestion' => [
                        'absen_company_id' => $row->company_id_terbaru,
                        'company_code'     => $row->company_code_terbaru,
                        'company_name'     => $row->company_name_terbaru,
                        'company_logo'     => $row->company_logo_terbaru,
                        'tgl_mutasi'       => $row->tgl_mutasi_perusahaan_terakhir,
                    ],
                ],
            ], 200);

        } catch (\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Karyawan tidak ditemukan',
            ], 404);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil data',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }
}