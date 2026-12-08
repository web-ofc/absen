<?php
// app/Services/PayrollApiService.php (DI APLIKASI ABSENSI)

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class PayrollApiService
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
            Log::warning('Payroll API configuration missing');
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
            $cacheKey = 'payroll_api_' . md5($url . json_encode($data));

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
                $cacheKey = 'payroll_api_' . md5($url . json_encode($data));
                Cache::put($cacheKey, $result, $cacheTTL);
            }

            return $result;
        }
        
        // ✅ LOG: Error response
        Log::error('❌ Payroll API Error Response', [
            'url' => $url,
            'status' => $response->status(),
            'body' => $response->body(),
            'headers' => $response->headers()
        ]);
        
        return [
            'success' => false,
            'message' => 'Payroll API Error: ' . $response->status(),
            'error' => $response->body(),
            'status' => $response->status()
        ];
        
    } catch (\Exception $e) {
        // ✅ LOG: Exception
        Log::error('💥 Payroll API Exception', [
            'endpoint' => $endpoint,
            'url' => $url ?? 'unknown',
            'error' => $e->getMessage(),
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString()
        ]);
        
        return [
            'success' => false,
            'message' => 'Payroll API Exception: ' . $e->getMessage(),
            'error' => $e->getMessage()
        ];
    }
}
    
    /**
     * ✅ GET ALL PAYROLLS WITH FILTERS
     * @param array $filters ['page', 'per_page', 'periode', 'karyawan_id', 'company_id', 'search']
     */
    public function getPayrolls(array $filters = [], $useCache = false)
    {
        $query = http_build_query($filters);
        $endpoint = "payrolls" . ($query ? "?{$query}" : "");
        
        return $this->makeRequest('get', $endpoint, [], $useCache, 300);
    }
    
    /**
     * ✅ GET SINGLE PAYROLL BY ID
     */
    public function getPayroll($id, $useCache = false)
    {
        return $this->makeRequest('get', "payrolls/{$id}", [], $useCache, 300);
    }
    
    /**
     * ✅ GET PAYROLLS BY KARYAWAN ID
     */
    public function getPayrollsByKaryawan($karyawanId, $perPage = 50, $useCache = false)
{
    \Log::info('PayrollApiService: getPayrollsByKaryawan', [
        'karyawan_id' => $karyawanId,
        'per_page' => $perPage,
        'base_url' => $this->baseUrl
    ]);
    
    $query = http_build_query(['per_page' => $perPage]);
    $endpoint = "payrolls/by-karyawan/{$karyawanId}?{$query}";
    
    $result = $this->makeRequest('get', $endpoint, [], $useCache, 300);
    
    \Log::info('API Response', [
        'endpoint' => $endpoint,
        'success' => $result['success'] ?? false,
        'data_count' => isset($result['data']) ? count($result['data']) : 0
    ]);
    
    return $result;
}
    /**
     * ✅ GET PAYROLLS BY COMPANY ID
     */
    public function getPayrollsByCompany($companyId, array $filters = [], $useCache = false)
    {
        $query = http_build_query($filters);
        $endpoint = "payrolls/by-company/{$companyId}" . ($query ? "?{$query}" : "");
        
        return $this->makeRequest('get', $endpoint, [], $useCache, 300);
    }
    
    /**
     * ✅ GET PAYROLLS BY PERIODE
     */
    public function getPayrollsByPeriode($periode, array $filters = [], $useCache = false)
    {
        $query = http_build_query($filters);
        $endpoint = "payrolls/by-periode/{$periode}" . ($query ? "?{$query}" : "");
        
        return $this->makeRequest('get', $endpoint, [], $useCache, 300);
    }
    
    /**
     * ✅ GET AVAILABLE PERIODES
     */
    public function getPeriodes($useCache = true)
    {
        return $this->makeRequest('get', 'payrolls/periodes', [], $useCache, 600);
    }
    
    /**
     * ✅ CHECK IF PAYROLL EXISTS
     */
    public function checkPayrollExists($periode, $karyawanId, $useCache = false)
    {
        $query = http_build_query([
            'periode' => $periode,
            'karyawan_id' => $karyawanId
        ]);
        
        return $this->makeRequest('get', "payrolls/check?{$query}", [], $useCache);
    }
    
    /**
     * ✅ GET SUMMARY BY PERIODE
     */
    public function getSummaryByPeriode($periode, $useCache = false)
    {
        return $this->makeRequest('get', "payrolls/summary/{$periode}", [], $useCache, 300);
    }
    
    /**
     * ✅ GET BULK PAYROLLS BY MULTIPLE KARYAWAN IDS
     * Untuk performance optimization
     */
    public function getBulkPayrolls(array $karyawanIds, $periode = null, $useCache = false)
    {
        $filters = ['per_page' => 9999];
        
        if ($periode) {
            $filters['periode'] = $periode;
        }
        
        $result = $this->getPayrolls($filters, $useCache);
        
        if ($result['success'] ?? false) {
            // Filter by karyawan_ids
            $filtered = collect($result['data'])->whereIn('karyawan_id', $karyawanIds)->values()->all();
            
            return [
                'success' => true,
                'data' => $filtered,
                'total' => count($filtered)
            ];
        }
        
        return $result;
    }

    public function getPayrollBySource($source, $id, $useCache = false)
{
    return $this->makeRequest('get', "payrolls/{$source}/{$id}", [], $useCache, 300);
}

    
    /**
     * ✅ SEARCH PAYROLLS
     */
    public function searchPayrolls($search, $page = 1, $perPage = 50, $useCache = false)
    {
        $filters = [
            'search' => $search,
            'page' => $page,
            'per_page' => $perPage
        ];
        
        return $this->getPayrolls($filters, $useCache);
    }
    
    /**
     * ✅ CREATE NEW PAYROLL (Optional - jika aplikasi absensi perlu create)
     */
    public function createPayroll(array $data)
    {
        return $this->makeRequest('post', 'payrolls', $data);
    }
    
    /**
     * ✅ UPDATE PAYROLL (Optional)
     */
    public function updatePayroll($id, array $data)
    {
        return $this->makeRequest('put', "payrolls/{$id}", $data);
    }
    
    /**
     * ✅ DELETE PAYROLL (Optional)
     */
    public function deletePayroll($id)
    {
        return $this->makeRequest('delete', "payrolls/{$id}");
    }
    
    /**
     * ✅ BULK DELETE PAYROLLS (Optional)
     */
    public function bulkDeletePayrolls(array $ids)
    {
        return $this->makeRequest('post', 'payrolls/bulk-delete', ['ids' => $ids]);
    }
    
    /**
     * Clear cache untuk specific karyawan
     */
    public function clearKaryawanPayrollCache($karyawanId)
    {
        $pattern = "payroll_api_*by-karyawan/{$karyawanId}*";
        // Implement cache clearing logic based on your cache driver
        Cache::flush(); // Or use more specific cache key pattern
    }
    
    /**
     * Clear all payroll cache
     */
    public function clearAllCache()
    {
        // Clear all payroll related cache
        $keys = [
            'payroll_api_*payrolls*',
            'payroll_api_*periodes*'
        ];
        
        Cache::flush(); // Or implement specific key clearing
    }
}