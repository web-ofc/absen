<?php
// app/Services/ReimbursementApiService.php (DI APLIKASI ABSENSI)

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ReimbursementApiService
{
    protected $baseUrl;
    protected $token;
    protected $timeout;
    
    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('services.payroll.url'), '/');
        $this->token = config('services.payroll.token');
        $this->timeout = (int) config('services.payroll.timeout', 12);

        if (empty($this->baseUrl) || empty($this->token)) {
            Log::warning('Reimbursement API configuration missing');
        }
    }

    /**
     * Base HTTP request dengan error handling
     */
    private function makeRequest($method, $endpoint, $data = [], $useCache = false, $cacheTTL = 300)
    {
        try {
            $url = "{$this->baseUrl}/{$endpoint}";

            // Cek cache jika enabled
            if ($useCache && strtoupper($method) === 'GET') {
                $cacheKey = 'reimbursement_api_' . md5($url . json_encode($data));

                $cached = Cache::get($cacheKey);
                if ($cached !== null) {
                    return $cached;
                }
            }

            // Make HTTP request dengan connectTimeout pendek agar tidak menahan render
            $response = Http::connectTimeout(4)
                ->timeout($this->timeout)
                ->withToken($this->token)
                ->withHeaders([
                    'Accept' => 'application/json',
                    'Content-Type' => 'application/json'
                ])
                ->{strtolower($method)}($url, $data);

            if ($response->successful()) {
                $result = $response->json();

                // Cache successful GET requests
                if ($useCache && strtoupper($method) === 'GET') {
                    $cacheKey = 'reimbursement_api_' . md5($url . json_encode($data));
                    Cache::put($cacheKey, $result, $cacheTTL);
                }

                return $result;
            }
            
            // ✅ LOG: Error response
            Log::error('❌ Reimbursement API Error Response', [
                'url' => $url,
                'status' => $response->status(),
                'body' => $response->body(),
                'headers' => $response->headers()
            ]);
            
            return [
                'success' => false,
                'message' => 'Reimbursement API Error: ' . $response->status(),
                'error' => $response->body(),
                'status' => $response->status()
            ];
            
        } catch (\Exception $e) {
            // ✅ LOG: Exception
            Log::error('💥 Reimbursement API Exception', [
                'endpoint' => $endpoint,
                'url' => $url ?? 'unknown',
                'error' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return [
                'success' => false,
                'message' => 'Reimbursement API Exception: ' . $e->getMessage(),
                'error' => $e->getMessage()
            ];
        }
    }
    
    /**
     * ✅ GET PENDING REIMBURSEMENTS (status = 0)
     * @param array $filters ['page', 'per_page', 'karyawan_id', 'company_id', 'periode_slip', 'year_budget']
     */
    public function getPendingReimbursements(array $filters = [], $useCache = false)
    {
        $query = http_build_query($filters);
        $endpoint = "reimbursements/pending" . ($query ? "?{$query}" : "");
        
        Log::info('ReimbursementApiService: getPendingReimbursements', [
            'filters' => $filters,
            'endpoint' => $endpoint
        ]);
        
        return $this->makeRequest('get', $endpoint, [], $useCache, 300);
    }

    /**
     * ✅ GET PENDING COUNT ONLY (lightweight)
     * Cache 5 menit untuk mengurangi API calls
     */
    public function getPendingCount($useCache = true)
    {
        if ($useCache) {
            $cacheKey = 'reimbursement_pending_count';
            
            return Cache::remember($cacheKey, 300, function () {
                $summary = $this->getSummary([], false);
                
                if (isset($summary['success']) && $summary['success'] === true) {
                    return $summary['data']['pending']['count'] ?? 0;
                }
                
                return 0;
            });
        }
        
        $summary = $this->getSummary([], false);
        return $summary['data']['pending']['count'] ?? 0;
    }
    
    /**
     * ✅ GET SINGLE REIMBURSEMENT DETAIL BY ID
     */
    public function getReimbursementDetail($id, $useCache = false)
    {
        Log::info('ReimbursementApiService: getReimbursementDetail', [
            'id' => $id,
            'base_url' => $this->baseUrl
        ]);
        
        $result = $this->makeRequest('get', "reimbursements/{$id}", [], $useCache, 300);
        
        Log::info('API Response', [
            'endpoint' => "reimbursements/{$id}",
            'success' => $result['success'] ?? false,
            'has_data' => isset($result['data'])
        ]);
        
        return $result;
    }
    
    /**
     * ✅ APPROVE REIMBURSEMENT (update status = 1)
     * @param int $id
     * @param int $approvedId - karyawan_id yang approve
     */
    public function approveReimbursement($id, $approvedId)
    {
        Log::info('ReimbursementApiService: approveReimbursement', [
            'id' => $id,
            'approved_id' => $approvedId
        ]);
        
        $data = [
            'approved_id' => $approvedId
        ];
        
        $result = $this->makeRequest('put', "reimbursements/{$id}/approve", $data);
        
        Log::info('Approve Result', [
            'id' => $id,
            'success' => $result['success'] ?? false,
            'message' => $result['message'] ?? 'no-message'
        ]);
        
        return $result;
    }
    
    /**
     * Tolak reimbursement yang masih menunggu.
     */
    public function rejectReimbursement(int $id, int $rejectedId, string $reason): array
    {
        return $this->makeRequest('put', "reimbursements/{$id}/reject", [
            'rejected_id' => $rejectedId,
            'reason' => $reason,
        ]);
    }

    /**
     * ✅ GET SUMMARY STATISTICS
     * @param array $filters ['karyawan_id', 'company_id', 'year_budget', 'periode_slip']
     */
    public function getSummary(array $filters = [], $useCache = false)
    {
        $query = http_build_query($filters);
        $endpoint = "reimbursements/summary" . ($query ? "?{$query}" : "");
        
        Log::info('ReimbursementApiService: getSummary', [
            'filters' => $filters,
            'endpoint' => $endpoint
        ]);
        
        return $this->makeRequest('get', $endpoint, [], $useCache, 300);
    }
    
    /**
     * ✅ GET REIMBURSEMENTS BY KARYAWAN ID
     * Untuk get all reimbursement history specific karyawan
     */
    public function getReimbursementsByKaryawan($karyawanId, $perPage = 50, $useCache = false)
    {
        Log::info('ReimbursementApiService: getReimbursementsByKaryawan', [
            'karyawan_id' => $karyawanId,
            'per_page' => $perPage,
            'base_url' => $this->baseUrl
        ]);
        
        $filters = [
            'karyawan_id' => $karyawanId,
            'per_page' => $perPage
        ];
        
        // Get pending (status = 0) untuk karyawan ini
        $result = $this->getPendingReimbursements($filters, $useCache);
        
        Log::info('API Response', [
            'karyawan_id' => $karyawanId,
            'success' => $result['success'] ?? false,
            'data_count' => isset($result['data']) ? count($result['data']) : 0
        ]);
        
        return $result;
    }
    
    /**
     * ✅ GET REIMBURSEMENTS BY COMPANY ID
     */
    public function getReimbursementsByCompany($companyId, array $filters = [], $useCache = false)
    {
        $filters['company_id'] = $companyId;
        
        Log::info('ReimbursementApiService: getReimbursementsByCompany', [
            'company_id' => $companyId,
            'filters' => $filters
        ]);
        
        return $this->getPendingReimbursements($filters, $useCache);
    }
    
    /**
     * ✅ GET REIMBURSEMENTS BY PERIODE
     */
    public function getReimbursementsByPeriode($periode, array $filters = [], $useCache = false)
    {
        $filters['periode_slip'] = $periode;
        
        Log::info('ReimbursementApiService: getReimbursementsByPeriode', [
            'periode' => $periode,
            'filters' => $filters
        ]);
        
        return $this->getPendingReimbursements($filters, $useCache);
    }
    
    /**
     * ✅ GET REIMBURSEMENTS BY YEAR BUDGET
     */
    public function getReimbursementsByYear($year, array $filters = [], $useCache = false)
    {
        $filters['year_budget'] = $year;
        
        Log::info('ReimbursementApiService: getReimbursementsByYear', [
            'year' => $year,
            'filters' => $filters
        ]);
        
        return $this->getPendingReimbursements($filters, $useCache);
    }
    
    /**
     * ✅ SEARCH REIMBURSEMENTS
     */
    public function searchReimbursements($search, $page = 1, $perPage = 50, $useCache = false)
    {
        $filters = [
            'search' => $search,
            'page' => $page,
            'per_page' => $perPage
        ];
        
        return $this->getPendingReimbursements($filters, $useCache);
    }
    
    /**
     * Clear cache untuk specific karyawan
     */
    public function clearKaryawanReimbursementCache($karyawanId)
    {
        $pattern = "reimbursement_api_*karyawan_id={$karyawanId}*";
        // Implement cache clearing logic based on your cache driver
        Cache::flush(); // Or use more specific cache key pattern
        
        Log::info('Cache cleared for karyawan', [
            'karyawan_id' => $karyawanId
        ]);
    }
    
    /**
     * Clear all reimbursement cache
     */
    public function clearAllCache()
    {
        // Clear all reimbursement related cache
        Cache::flush(); // Or implement specific key clearing
        
        Log::info('All reimbursement cache cleared');
    }
    
    /**
     * Check if API is reachable
     */
    public function healthCheck()
    {
        try {
            $response = Http::timeout(5)
                ->withToken($this->token)
                ->get($this->baseUrl . '/reimbursements/pending?per_page=1');
            
            return [
                'status' => $response->successful() ? 'ok' : 'error',
                'code' => $response->status(),
                'message' => $response->successful() ? 'API is reachable' : 'API error'
            ];
        } catch (\Exception $e) {
            return [
                'status' => 'error',
                'code' => 0,
                'message' => $e->getMessage()
            ];
        }
    }
}