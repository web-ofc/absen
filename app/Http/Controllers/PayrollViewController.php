<?php
// app/Http/Controllers/PayrollViewController.php (APLIKASI ABSEN - MINIMAL)

namespace App\Http\Controllers;

use App\Services\PayrollApiService;
use Illuminate\Http\Request;

class PayrollViewController extends Controller
{
    protected $payrollApi;
    
    public function __construct(PayrollApiService $payrollApi)
    {
        $this->payrollApi = $payrollApi;
    }
    
    /**
     * 🎯 GET PAYROLLS BY KARYAWAN
     * GET /api/payrolls/by-karyawan/{karyawan_id}?per_page=50
     */
    public function byKaryawan($karyawanId, Request $request)
    {
        $user = $request->user();
        if (!$user || ($user->role !== 'admin' && (int) $user->karyawan_id !== (int) $karyawanId)) {
            return response()->json([
                'success' => false,
                'message' => 'Akses ditolak.',
            ], 403);
        }

        $perPage = min(max((int) $request->get('per_page', 50), 1), 200);

        $result = $this->payrollApi->getPayrollsByKaryawan($karyawanId, $perPage, false);

        return response()->json($result);
    }

    /**
     * 🎯 GET SINGLE PAYROLL
     * GET /api/payrolls/{id}
     */
    public function show($id, Request $request)
    {
        $user = $request->user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated.'], 401);
        }

        $result = $this->payrollApi->getPayroll($id, false);

        if ($user->role !== 'admin') {
            $ownerKaryawanId = data_get($result, 'data.karyawan_id');
            if ($ownerKaryawanId && (int) $ownerKaryawanId !== (int) $user->karyawan_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'Akses ditolak.',
                ], 403);
            }
        }

        return response()->json($result);
    }

    /**
     * 🎯 GET AVAILABLE PERIODES
     * GET /api/payrolls/periodes
     */
    public function getPeriodes()
    {
        $result = $this->payrollApi->getPeriodes(true);

        return response()->json($result);
    }

    /**
     * 🎯 CLEAR CACHE
     * POST /api/payrolls/clear-cache
     */
    public function clearCache(Request $request)
    {
        if (!$request->user() || $request->user()->role !== 'admin') {
            return response()->json([
                'success' => false,
                'message' => 'Hanya admin yang diizinkan menghapus cache payroll.',
            ], 403);
        }

        $this->payrollApi->clearAllCache();

        return response()->json([
            'success' => true,
            'message' => 'Cache payroll berhasil dihapus'
        ]);
    }
}