<?php
// app/Http/Controllers/ReimbursementApprovalController.php (APLIKASI ABSENSI)

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use App\Services\ReimbursementApiService;

class ReimbursementApprovalController extends Controller
{
    protected $reimbursementApi;
    
    public function __construct(ReimbursementApiService $reimbursementApi)
    {
        $this->reimbursementApi = $reimbursementApi;
        
        // Middleware: Only authenticated users
        $this->middleware('auth');
    }
    
    /**
     * 🎯 INDEX - Display approval page
     * GET /reimbursement-approval
     * ✅ ONLY karyawan_id = 6 can access
     */
    public function index()
    {
        $user = Auth::user();
        
        // ✅ Check if user has karyawan_id
        if (!$user->karyawan_id) {
            abort(403, 'Anda belum terdaftar sebagai karyawan');
        }
        
        // ✅ AUTHORIZATION: Only karyawan_id = 6 can access
        if ($user->karyawan_id != 6) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini');
        }
        
        return view('dashboard.dashboard-user.reimbursement-approval.index');
    }
    
    /**
     * 🎯 GET PENDING REIMBURSEMENTS
     * GET /reimbursement-approval/pending
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getPendingReimbursements(Request $request)
    {
        try {
            $user = Auth::user();
            
            if (!$user->karyawan_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'User tidak memiliki karyawan_id',
                    'data' => [],
                    'pagination' => [
                        'current_page' => 1,
                        'per_page' => 15,
                        'total' => 0,
                        'last_page' => 1
                    ]
                ], 403);
            }
            
            // Build filters
            $filters = [
                'page' => $request->get('page', 1),
                'per_page' => $request->get('per_page', 15),
            ];
            
            // Optional filters
            if ($request->filled('karyawan_id')) {
                $filters['karyawan_id'] = $request->karyawan_id;
            }
            
            if ($request->filled('company_id')) {
                $filters['company_id'] = $request->company_id;
            }
            
            if ($request->filled('periode_slip')) {
                $filters['periode_slip'] = $request->periode_slip;
            }
            
            if ($request->filled('year_budget')) {
                $filters['year_budget'] = $request->year_budget;
            }
            
            Log::info('Getting pending reimbursements', [
                'user_id' => $user->id,
                'karyawan_id' => $user->karyawan_id,
                'filters' => $filters
            ]);
            
            // Call API
            $result = $this->reimbursementApi->getPendingReimbursements($filters, false);
            
            if (!($result['success'] ?? false)) {
                Log::warning('Failed to get pending reimbursements', [
                    'result' => $result
                ]);
                
                return response()->json([
                    'success' => false,
                    'message' => $result['message'] ?? 'Gagal mengambil data dari API Gaji',
                    'data' => [],
                    'pagination' => [
                        'current_page' => 1,
                        'per_page' => 15,
                        'total' => 0,
                        'last_page' => 1
                    ]
                ], 500);
            }
            
            return response()->json($result);
            
        } catch (\Exception $e) {
            Log::error('Exception in getPendingReimbursements', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan sistem',
                'error' => $e->getMessage(),
                'data' => [],
                'pagination' => [
                    'current_page' => 1,
                    'per_page' => 15,
                    'total' => 0,
                    'last_page' => 1
                ]
            ], 500);
        }
    }
    
    /**
     * 🎯 GET DETAIL REIMBURSEMENT
     * GET /reimbursement-approval/{id}
     * 
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function getDetail($id)
    {
        try {
            $user = Auth::user();
            
            if (!$user->karyawan_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'User tidak memiliki karyawan_id'
                ], 403);
            }
            
            Log::info('Getting reimbursement detail', [
                'id' => $id,
                'user_id' => $user->id,
                'karyawan_id' => $user->karyawan_id
            ]);
            
            // Call API
            $result = $this->reimbursementApi->getReimbursementDetail($id, false);
            
            if (!($result['success'] ?? false)) {
                Log::warning('Failed to get reimbursement detail', [
                    'id' => $id,
                    'result' => $result
                ]);
                
                return response()->json([
                    'success' => false,
                    'message' => $result['message'] ?? 'Data reimbursement tidak ditemukan'
                ], 404);
            }
            
            return response()->json($result);
            
        } catch (\Exception $e) {
            Log::error('Exception in getDetail', [
                'id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil detail',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * 🎯 APPROVE REIMBURSEMENT
     * PUT /reimbursement-approval/{id}/approve
     * 
     * @param Request $request
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function approve(Request $request, $id)
    {
        try {
            $user = Auth::user();
            
            if (!$user->karyawan_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'User tidak memiliki karyawan_id'
                ], 403);
            }
            
            // Approved by = karyawan_id dari user yang login
            $approvedId = $user->karyawan_id;
            
            Log::info('Approving reimbursement', [
                'id' => $id,
                'user_id' => $user->id,
                'approved_id' => $approvedId,
                'user_name' => $user->name
            ]);
            
            // Call API to approve
            $result = $this->reimbursementApi->approveReimbursement($id, $approvedId);
            
            if (!($result['success'] ?? false)) {
                Log::warning('Failed to approve reimbursement', [
                    'id' => $id,
                    'result' => $result
                ]);
                
                return response()->json([
                    'success' => false,
                    'message' => $result['message'] ?? 'Gagal approve reimbursement'
                ], $result['status'] ?? 500);
            }
            
            // Clear cache setelah approve
            $this->reimbursementApi->clearAllCache();
            
            Log::info('Reimbursement approved successfully', [
                'id' => $id,
                'approved_by_user_id' => $user->id,
                'approved_by_karyawan_id' => $approvedId
            ]);
            
            return response()->json($result);
            
        } catch (\Exception $e) {
            Log::error('Exception in approve', [
                'id' => $id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat approve',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    
    /**
     * 🎯 GET SUMMARY STATISTICS
     * GET /reimbursement-approval/summary/stats
     * 
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function getSummary(Request $request)
    {
        try {
            $user = Auth::user();
            
            if (!$user->karyawan_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'User tidak memiliki karyawan_id',
                    'data' => [
                        'pending' => ['count' => 0, 'total_amount' => 0, 'formatted_total' => 'Rp 0'],
                        'approved' => ['count' => 0, 'total_amount' => 0, 'formatted_total' => 'Rp 0'],
                        'total' => ['count' => 0, 'total_amount' => 0, 'formatted_total' => 'Rp 0']
                    ]
                ], 403);
            }
            
            // Build filters
            $filters = [];
            
            if ($request->filled('karyawan_id')) {
                $filters['karyawan_id'] = $request->karyawan_id;
            }
            
            if ($request->filled('company_id')) {
                $filters['company_id'] = $request->company_id;
            }
            
            if ($request->filled('periode_slip')) {
                $filters['periode_slip'] = $request->periode_slip;
            }
            
            if ($request->filled('year_budget')) {
                $filters['year_budget'] = $request->year_budget;
            }
            
            Log::info('Getting summary statistics', [
                'user_id' => $user->id,
                'filters' => $filters
            ]);
            
            // Call API
            $result = $this->reimbursementApi->getSummary($filters, false);
            
            if (!($result['success'] ?? false)) {
                Log::warning('Failed to get summary', [
                    'result' => $result
                ]);
                
                return response()->json([
                    'success' => false,
                    'message' => $result['message'] ?? 'Gagal mengambil summary',
                    'data' => [
                        'pending' => ['count' => 0, 'total_amount' => 0, 'formatted_total' => 'Rp 0'],
                        'approved' => ['count' => 0, 'total_amount' => 0, 'formatted_total' => 'Rp 0'],
                        'total' => ['count' => 0, 'total_amount' => 0, 'formatted_total' => 'Rp 0']
                    ]
                ], 500);
            }
            
            return response()->json($result);
            
        } catch (\Exception $e) {
            Log::error('Exception in getSummary', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat mengambil summary',
                'data' => [
                    'pending' => ['count' => 0, 'total_amount' => 0, 'formatted_total' => 'Rp 0'],
                    'approved' => ['count' => 0, 'total_amount' => 0, 'formatted_total' => 'Rp 0'],
                    'total' => ['count' => 0, 'total_amount' => 0, 'formatted_total' => 'Rp 0']
                ]
            ], 500);
        }
    }
    
    /**
     * 🎯 HEALTH CHECK - Test API connection
     * GET /reimbursement-approval/health
     * 
     * @return \Illuminate\Http\JsonResponse
     */
    public function healthCheck()
    {
        try {
            $result = $this->reimbursementApi->healthCheck();
            
            return response()->json([
                'success' => $result['status'] === 'ok',
                'api_status' => $result['status'],
                'message' => $result['message'],
                'code' => $result['code']
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'api_status' => 'error',
                'message' => $e->getMessage(),
                'code' => 0
            ], 500);
        }
    }
}