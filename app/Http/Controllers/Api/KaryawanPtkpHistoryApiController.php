<?php
// app/Http/Controllers/Api/KaryawanPtkpHistoryApiController.php (APLIKASI ABSEN - SIMPLIFIED)

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KaryawanPtkpHistory;
use Illuminate\Http\Request;

/**
 * API Controller untuk aplikasi GAJI
 * Menyediakan data Karyawan PTKP History via Sanctum API (Read-Only)
 * SIMPLIFIED VERSION - Untuk SYNC Purpose Only
 */
class KaryawanPtkpHistoryApiController extends Controller
{
    /**
     * ✅ GET ALL PTKP HISTORY WITH PAGINATION
     * GET /api/ptkp-history?page=1&per_page=100
     * 
     * Ini CUKUP untuk sync all data seperti karyawan
     */
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 50);
        $perPage = min($perPage, 100); // Max 100 per page
        
        $query = KaryawanPtkpHistory::with([
                'karyawan:id,nik,nama_lengkap', 
                'ptkp:id,kriteria,status,besaran_ptkp'
            ])
            ->select([
                'id',
                'karyawan_id',
                'ptkp_id',
                'tahun',
                'updated_by_id',
                'created_at',
                'updated_at'
            ]);
        
        $histories = $query->orderBy('id', 'asc')->paginate($perPage);

        
        return response()->json([
            'success' => true,
            'data' => $histories->items(),
            'meta' => [
                'current_page' => $histories->currentPage(),
                'per_page' => $histories->perPage(),
                'total' => $histories->total(),
                'last_page' => $histories->lastPage(),
            ]
        ]);
    }
    
    /**
     * ✅ GET SINGLE PTKP HISTORY BY ID
     * GET /api/ptkp-history/{id}
     * 
     * Opsional - untuk debugging/verify
     */
    public function show($id)
    {
        $history = KaryawanPtkpHistory::with([
                'karyawan', 
                'ptkp', 
                'updatedBy'
            ])->find($id);
        
        if (!$history) {
            return response()->json([
                'success' => false,
                'message' => 'PTKP History tidak ditemukan'
            ], 404);
        }
        
        return response()->json([
            'success' => true,
            'data' => $history
        ]);
    }
}