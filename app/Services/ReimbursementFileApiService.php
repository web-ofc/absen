<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ReimbursementFileApiService
{
    protected string $baseUrl;
    protected string $token;
    protected int $timeout;

    public function __construct()
    {
        $this->baseUrl  = rtrim(config('services.payroll.url'), '/');
        $this->token    = (string) config('services.payroll.token');
        $this->timeout  = (int) config('services.payroll.timeout', 30);

        if (empty($this->baseUrl) || empty($this->token)) {
            Log::warning('Payroll API configuration missing');
        }
    }

    private function makeRequest(string $method, string $endpoint, array $params = [], bool $useCache = false, int $cacheTTL = 300): array
    {
        $method = strtolower($method);
        $url = "{$this->baseUrl}/{$endpoint}";

        try {
            Log::info('🚀 Reimbursement File API Request', [
                'method' => strtoupper($method),
                'url' => $url,
                'params' => $params,
                'use_cache' => $useCache
            ]);

            if ($useCache && strtoupper($method) === 'GET') {
                $cacheKey = 'reimbursement_api_' . md5($url . json_encode($params));
                $cached = Cache::get($cacheKey);
                if ($cached !== null) {
                    Log::info('✅ Cache HIT', ['cache_key' => $cacheKey]);
                    return $cached;
                }
            }

            $http = Http::timeout($this->timeout)
                ->withToken($this->token)
                ->acceptJson();

            // GET -> query params
            $response = $http->{$method}($url, $params);

            Log::info('📥 API Response Received', [
                'url' => $url,
                'status' => $response->status(),
                'successful' => $response->successful()
            ]);

            if (!$response->successful()) {
                Log::error('❌ Reimbursement API Error', [
                    'url' => $url,
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);

                return [
                    'success' => false,
                    'message' => 'API Error: ' . $response->status(),
                    'error' => $response->json() ?? $response->body(),
                    'status' => $response->status()
                ];
            }

            $result = $response->json() ?? [];

            if ($useCache && strtoupper($method) === 'GET') {
                $cacheKey = 'reimbursement_api_' . md5($url . json_encode($params));
                Cache::put($cacheKey, $result, $cacheTTL);
            }

            return $result;

        } catch (\Throwable $e) {
            Log::error('💥 Reimbursement API Exception', [
                'endpoint' => $endpoint,
                'error' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'API Exception: ' . $e->getMessage(),
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * ✅ GET FILES BY KARYAWAN (filter year, paging, search, order)
     */
    public function getFilesByKaryawan(
        int $karyawanId,
        ?int $year = null,
        int $perPage = 10,
        int $page = 1,
        ?string $search = null,
        string $orderBy = 'created_at',
        string $orderDir = 'desc',
        bool $useCache = false
    ): array {
        $year = $year ?? now()->year;

        // enforce payroll API constraints
        $perPage = max(1, min($perPage, 100));
        $page = max(1, $page);

        $orderByAllowed = ['id','year','created_at','file'];
        if (!in_array($orderBy, $orderByAllowed, true)) $orderBy = 'created_at';
        $orderDir = strtolower($orderDir) === 'asc' ? 'asc' : 'desc';

        $params = [
            'year' => (int) $year,
            'per_page' => (int) $perPage,
            'page' => (int) $page,
            'order_by' => $orderBy,
            'order_dir' => $orderDir,
        ];

        if (!empty($search)) {
            $params['search'] = $search;
        }

        $endpoint = "reimbursement-files/by-karyawan/{$karyawanId}";

        return $this->makeRequest('get', $endpoint, $params, $useCache, 120);
    }

    public function getAvailableYears(int $karyawanId, bool $useCache = true): array
    {
        $endpoint = "reimbursement-files/years/{$karyawanId}";
        return $this->makeRequest('get', $endpoint, [], $useCache, 600);
    }

    public function clearKaryawanCache(int $karyawanId): void
    {
        Cache::flush();
    }
}
