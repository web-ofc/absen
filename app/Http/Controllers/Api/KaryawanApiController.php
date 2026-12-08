<?php
// app/Http/Controllers/Api/KaryawanApiController.php (DI APLIKASI ABSEN - FIXED)

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Karyawan;
use Illuminate\Http\Request;

/**
 * API Controller untuk aplikasi GAJI
 * Menyediakan data karyawan via Sanctum API
 */
class KaryawanApiController extends Controller
{
    /**
     * ✅ GET KARYAWAN WITH PAGINATION + SEARCH
     * GET /api/karyawan?page=1&per_page=50&search=john
     * 
     * Response format:
     * {
     *   "success": true,
     *   "data": [...],
     *   "meta": {
     *     "current_page": 1,
     *     "per_page": 50,
     *     "total": 5000,
     *     "last_page": 100
     *   }
     * }
     */
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 50);
        $perPage = min($perPage, 100); // Max 100 per page
        $search = $request->get('search', '');
        
        $query = Karyawan::select([
                'id',
                'nik',
                'nama_lengkap',
                'email_pribadi',
                'telp_pribadi',
                'join_date',
                'tempat_tanggal_lahir',
                'jenis_kelamin',
                'status_pernikahan',
                'alamat',
                'no_ktp',
                'status_resign',
                'file_pas_foto',
                'file_ktp',
                'file_kk',
                'file_ijazah',
                'file_npwp',
                'file_skck',
            ]);
        
        // ✅ Apply search filter jika ada
        if (!empty($search)) {
            $query->where(function($q) use ($search) {
                $q->where('nama_lengkap', 'like', "%{$search}%")
                  ->orWhere('nik', 'like', "%{$search}%")
                  ->orWhere('email_pribadi', 'like', "%{$search}%")
                  ->orWhere('telp_pribadi', 'like', "%{$search}%")
                  ->orWhere('no_ktp', 'like', "%{$search}%");
            });
        }
        
        $karyawan = $query->orderBy('nama_lengkap')->paginate($perPage);
        
        return response()->json([
            'success' => true,
            'data' => $karyawan->items(),
            'meta' => [
                'current_page' => $karyawan->currentPage(),
                'per_page' => $karyawan->perPage(),
                'total' => $karyawan->total(),
                'last_page' => $karyawan->lastPage(),
            ],
            'search' => $search
        ]);
    }
    
    /**
     * ✅ SEARCH KARYAWAN (dedicated endpoint)
     * GET /api/karyawan/search?q=john&page=1&per_page=20
     */
    public function search(Request $request)
    {
        $query = $request->get('q');
        $perPage = $request->get('per_page', 20);
        $perPage = min($perPage, 100);
        
        if (empty($query)) {
            return response()->json([
                'success' => false,
                'message' => 'Query parameter required'
            ], 400);
        }
        
        $karyawan = Karyawan::where('status_resign', false)
            ->where(function($q) use ($query) {
                $q->where('nama_lengkap', 'like', "%{$query}%")
                  ->orWhere('nik', 'like', "%{$query}%")
                  ->orWhere('email_pribadi', 'like', "%{$query}%")
                  ->orWhere('telp_pribadi', 'like', "%{$query}%")
                  ->orWhere('no_ktp', 'like', "%{$query}%");
            })
            ->select([
                'id',
                'nik',
                'nama_lengkap',
                'email_pribadi',
                'telp_pribadi',
                'join_date',
                'status_resign',
                'file_pas_foto'
            ])
            ->orderBy('nama_lengkap')
            ->paginate($perPage);
        
        return response()->json([
            'success' => true,
            'data' => $karyawan->items(),
            'meta' => [
                'current_page' => $karyawan->currentPage(),
                'per_page' => $karyawan->perPage(),
                'total' => $karyawan->total(),
                'last_page' => $karyawan->lastPage(),
            ]
        ]);
    }
    
    /**
     * ✅ GET SINGLE KARYAWAN BY ID
     * GET /api/karyawan/123
     * 
     * Return SEMUA kolom untuk detail
     */
    public function show($id)
    {
        $karyawan = Karyawan::where('status_resign', false)
            ->find($id);
        
        if (!$karyawan) {
            return response()->json([
                'success' => false,
                'message' => 'Karyawan tidak ditemukan'
            ], 404);
        }
        
        return response()->json([
            'success' => true,
            'data' => $karyawan
        ]);
    }
    
    /**
     * ✅ GET MINIMAL DATA (tanpa pagination)
     * GET /api/karyawan/active-minimal
     * 
     * Return minimal fields untuk dropdown/select
     * Max 5000 records (reasonable limit)
     */
    public function activeMinimal()
    {
        $karyawan = Karyawan::where('status_resign', false)
            ->select('id', 'nik', 'nama_lengkap')
            ->orderBy('nama_lengkap')
            ->limit(5000) // Safety limit
            ->get();
        
        return response()->json([
            'success' => true,
            'data' => $karyawan
        ]);
    }
    
    /**
     * ✅ GET KARYAWAN BY STATUS PERNIKAHAN
     * GET /api/karyawan/by-status-pernikahan/menikah?page=1&per_page=20
     */
    public function byStatusPernikahan($status, Request $request)
    {
        $perPage = $request->get('per_page', 50);
        $perPage = min($perPage, 100);
        
        // Validasi status
        $validStatus = ['belum menikah', 'menikah', 'janda/duda'];
        if (!in_array($status, $validStatus)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid status pernikahan'
            ], 400);
        }
        
        $karyawan = Karyawan::where('status_resign', false)
            ->where('status_pernikahan', $status)
            ->select([
                'id',
                'nik',
                'nama_lengkap',
                'email_pribadi',
                'telp_pribadi',
                'status_pernikahan',
                'join_date',
                'file_pas_foto'
            ])
            ->orderBy('nama_lengkap')
            ->paginate($perPage);
        
        return response()->json([
            'success' => true,
            'data' => $karyawan->items(),
            'meta' => [
                'current_page' => $karyawan->currentPage(),
                'per_page' => $karyawan->perPage(),
                'total' => $karyawan->total(),
                'last_page' => $karyawan->lastPage(),
            ],
            'status_pernikahan' => $status
        ]);
    }
    
    /**
     * ✅ GET STATISTICS
     * GET /api/karyawan/stats
     * 
     * Return summary tanpa load semua data
     */
    public function stats()
    {
        $stats = [
            'total_aktif' => Karyawan::where('status_resign', false)->count(),
            'total_resign' => Karyawan::where('status_resign', true)->count(),
            'by_jenis_kelamin' => [
                'laki_laki' => Karyawan::where('status_resign', false)
                    ->where('jenis_kelamin', 'L')
                    ->count(),
                'perempuan' => Karyawan::where('status_resign', false)
                    ->where('jenis_kelamin', 'P')
                    ->count(),
            ],
            'by_status_pernikahan' => [
                'belum_menikah' => Karyawan::where('status_resign', false)
                    ->where('status_pernikahan', 'belum menikah')
                    ->count(),
                'menikah' => Karyawan::where('status_resign', false)
                    ->where('status_pernikahan', 'menikah')
                    ->count(),
                'janda_duda' => Karyawan::where('status_resign', false)
                    ->where('status_pernikahan', 'janda/duda')
                    ->count(),
            ],
            'by_agama' => Karyawan::where('status_resign', false)
                ->groupBy('agama')
                ->selectRaw('agama, count(*) as total')
                ->pluck('total', 'agama')
        ];
        
        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }
    
    /**
     * ✅ GET KARYAWAN YANG JOIN DI BULAN/TAHUN TERTENTU
     * GET /api/karyawan/joined-in/2024-01?page=1
     * GET /api/karyawan/joined-in/2024?page=1 (semua di tahun 2024)
     */
    public function joinedIn($period, Request $request)
    {
        $perPage = $request->get('per_page', 50);
        $perPage = min($perPage, 100);
        
        $query = Karyawan::where('status_resign', false);
        
        // Format: YYYY-MM atau YYYY
        if (strlen($period) === 7) {
            // Bulan specific: 2024-01
            $query->whereRaw('DATE_FORMAT(join_date, "%Y-%m") = ?', [$period]);
        } elseif (strlen($period) === 4) {
            // Tahun: 2024
            $query->whereYear('join_date', $period);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'Invalid period format. Use YYYY or YYYY-MM'
            ], 400);
        }
        
        $karyawan = $query->select([
                'id',
                'nik',
                'nama_lengkap',
                'email_pribadi',
                'join_date',
                'file_pas_foto'
            ])
            ->orderBy('join_date', 'desc')
            ->paginate($perPage);
        
        return response()->json([
            'success' => true,
            'data' => $karyawan->items(),
            'meta' => [
                'current_page' => $karyawan->currentPage(),
                'per_page' => $karyawan->perPage(),
                'total' => $karyawan->total(),
                'last_page' => $karyawan->lastPage(),
            ],
            'period' => $period
        ]);
    }
}