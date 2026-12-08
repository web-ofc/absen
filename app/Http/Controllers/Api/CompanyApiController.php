<?php
// app/Http/Controllers/Api/CompanyApiController.php (DI APLIKASI KEHADIRAN)

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Company;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * API Controller untuk aplikasi GAJI
 * Menyediakan data company via Sanctum API
 */
class CompanyApiController extends Controller
{
    /**
     * ✅ GET ALL COMPANIES WITH PAGINATION
     * GET /api/companies?page=1&per_page=50
     */
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 50);
        $perPage = min($perPage, 100); // Max 100 per page
        $search = $request->get('search', '');
        
        $query = Company::select([
            'id',
            'user_id',
            'code',
            'company_name',
            'logo',
            'ttd',
            'nama_ttd',
            'jabatan_ttd',
            'created_at',
            'updated_at'
        ]);
        
        // Apply search filter jika ada
        if (!empty($search)) {
            $query->where(function($q) use ($search) {
                $q->where('company_name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }
        
        $companies = $query->orderBy('company_name')->paginate($perPage);
        
        return response()->json([
            'success' => true,
            'data' => $companies->items(),
            'meta' => [
                'current_page' => $companies->currentPage(),
                'per_page' => $companies->perPage(),
                'total' => $companies->total(),
                'last_page' => $companies->lastPage(),
            ],
            'search' => $search
        ]);
    }
    
    /**
     * ✅ SEARCH COMPANIES
     * GET /api/companies/search?q=example&page=1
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
        
        $companies = Company::where(function($q) use ($query) {
                $q->where('company_name', 'like', "%{$query}%")
                  ->orWhere('code', 'like', "%{$query}%");
            })
            ->select([
                'id',
                'code',
                'company_name',
                'logo',
                'created_at'
            ])
            ->orderBy('company_name')
            ->paginate($perPage);
        
        return response()->json([
            'success' => true,
            'data' => $companies->items(),
            'meta' => [
                'current_page' => $companies->currentPage(),
                'per_page' => $companies->perPage(),
                'total' => $companies->total(),
                'last_page' => $companies->lastPage(),
            ]
        ]);
    }
    
    /**
     * ✅ GET SINGLE COMPANY BY ID
     * GET /api/companies/123
     */
    public function show($id)
    {
        $company = Company::find($id);
        
        if (!$company) {
            return response()->json([
                'success' => false,
                'message' => 'Company tidak ditemukan'
            ], 404);
        }
        
        return response()->json([
            'success' => true,
            'data' => $company
        ]);
    }
    
    /**
     * ✅ GET COMPANY BY CODE
     * GET /api/companies/by-code/COMP001
     */
    public function byCode($code)
    {
        $company = Company::where('code', $code)->first();
        
        if (!$company) {
            return response()->json([
                'success' => false,
                'message' => 'Company tidak ditemukan'
            ], 404);
        }
        
        return response()->json([
            'success' => true,
            'data' => $company
        ]);
    }
    
    /**
     * ✅ GET MINIMAL DATA FOR DROPDOWN
     * GET /api/companies/minimal
     */
    public function minimal()
    {
        $companies = Company::select('id', 'code', 'company_name')
            ->orderBy('company_name')
            ->limit(1000)
            ->get();
        
        return response()->json([
            'success' => true,
            'data' => $companies
        ]);
    }
    
    /**
     * ✅ GET STATISTICS
     * GET /api/companies/stats
     */
    public function stats()
    {
        $stats = [
            'total_companies' => Company::count(),
            'companies_this_month' => Company::whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)
                ->count(),
            'companies_this_year' => Company::whereYear('created_at', now()->year)
                ->count(),
        ];
        
        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }
    
    /**
     * ✅ GET COMPANY LOGO
     * GET /api/companies/123/logo
     * 
     * Return logo image file atau URL
     */
    public function logo($id)
    {
        $company = Company::find($id);
        
        if (!$company) {
            return response()->json([
                'success' => false,
                'message' => 'Company tidak ditemukan'
            ], 404);
        }
        
        if (empty($company->logo)) {
            return response()->json([
                'success' => false,
                'message' => 'Logo tidak tersedia'
            ], 404);
        }
        
        // Jika logo disimpan di storage
        if (Storage::exists($company->logo)) {
            return Storage::response($company->logo);
        }
        
        // Jika logo adalah URL
        return response()->json([
            'success' => true,
            'logo_url' => $company->logo
        ]);
    }
    
    /**
     * ✅ GET COMPANIES BY USER ID
     * GET /api/companies/by-user/1?page=1
     */
    public function byUser($userId, Request $request)
    {
        $perPage = $request->get('per_page', 50);
        $perPage = min($perPage, 100);
        
        $companies = Company::where('user_id', $userId)
            ->select([
                'id',
                'code',
                'company_name',
                'logo',
                'created_at'
            ])
            ->orderBy('company_name')
            ->paginate($perPage);
        
        return response()->json([
            'success' => true,
            'data' => $companies->items(),
            'meta' => [
                'current_page' => $companies->currentPage(),
                'per_page' => $companies->perPage(),
                'total' => $companies->total(),
                'last_page' => $companies->lastPage(),
            ],
            'user_id' => $userId
        ]);
    }
}