<?php
// app/Http/Controllers/Api/RangeBrutoApiController.php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RangeBruto;
use Illuminate\Http\Request;

/**
 * API Controller untuk aplikasi GAJI
 * Menyediakan data Range Bruto via Sanctum API (Read-Only)
 */
class RangeBrutoApiController extends Controller
{
    /**
     * ✅ GET ALL RANGE BRUTO WITH PAGINATION
     * GET /api/range-brutos?page=1&per_page=50
     */
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 50);
        $perPage = min($perPage, 100); // Max 100 per page
        $search = $request->get('search', '');
        $jenisTerId = $request->get('jenis_ter_id');
        
        $query = RangeBruto::with('jenisTer:id,jenis_ter')
            ->select([
                'id',
                'jenis_ter_id',
                'min_bruto',
                'max_bruto',
                'ter',
                'created_at',
                'updated_at'
            ]);
        
        // Filter by jenis_ter_id jika ada
        if (!empty($jenisTerId)) {
            $query->where('jenis_ter_id', $jenisTerId);
        }
        
        // Apply search filter jika ada
        if (!empty($search)) {
            $query->where(function($q) use ($search) {
                $q->where('min_bruto', 'like', "%{$search}%")
                  ->orWhere('max_bruto', 'like', "%{$search}%")
                  ->orWhere('ter', 'like', "%{$search}%");
            });
        }
        
        $rangeBrutos = $query->orderBy('jenis_ter_id')
                            ->orderBy('min_bruto')
                            ->paginate($perPage);
        
        return response()->json([
            'success' => true,
            'data' => $rangeBrutos->items(),
            'meta' => [
                'current_page' => $rangeBrutos->currentPage(),
                'per_page' => $rangeBrutos->perPage(),
                'total' => $rangeBrutos->total(),
                'last_page' => $rangeBrutos->lastPage(),
            ],
            'filters' => [
                'search' => $search,
                'jenis_ter_id' => $jenisTerId
            ]
        ]);
    }
    
    /**
     * ✅ SEARCH RANGE BRUTO
     * GET /api/range-brutos/search?q=5000000&page=1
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
        
        $rangeBrutos = RangeBruto::with('jenisTer:id,jenis_ter')
            ->where(function($q) use ($query) {
                $q->where('min_bruto', 'like', "%{$query}%")
                  ->orWhere('max_bruto', 'like', "%{$query}%")
                  ->orWhere('ter', 'like', "%{$query}%");
            })
            ->select([
                'id',
                'jenis_ter_id',
                'min_bruto',
                'max_bruto',
                'ter',
                'created_at'
            ])
            ->orderBy('min_bruto')
            ->paginate($perPage);
        
        return response()->json([
            'success' => true,
            'data' => $rangeBrutos->items(),
            'meta' => [
                'current_page' => $rangeBrutos->currentPage(),
                'per_page' => $rangeBrutos->perPage(),
                'total' => $rangeBrutos->total(),
                'last_page' => $rangeBrutos->lastPage(),
            ]
        ]);
    }
    
    /**
     * ✅ GET SINGLE RANGE BRUTO BY ID
     * GET /api/range-brutos/123
     */
    public function show($id)
    {
        $rangeBruto = RangeBruto::with('jenisTer')->find($id);
        
        if (!$rangeBruto) {
            return response()->json([
                'success' => false,
                'message' => 'Range Bruto tidak ditemukan'
            ], 404);
        }
        
        return response()->json([
            'success' => true,
            'data' => $rangeBruto
        ]);
    }
    
    /**
     * ✅ GET RANGE BRUTO BY JENIS TER ID
     * GET /api/range-brutos/by-jenis-ter/1
     */
    public function byJenisTer($jenisTerId)
    {
        $rangeBrutos = RangeBruto::with('jenisTer:id,jenis_ter')
            ->where('jenis_ter_id', $jenisTerId)
            ->select([
                'id',
                'jenis_ter_id',
                'min_bruto',
                'max_bruto',
                'ter',
                'created_at'
            ])
            ->orderBy('min_bruto')
            ->get();
        
        if ($rangeBrutos->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Range Bruto tidak ditemukan untuk Jenis TER ini'
            ], 404);
        }
        
        return response()->json([
            'success' => true,
            'data' => $rangeBrutos,
            'total' => $rangeBrutos->count()
        ]);
    }
    
    /**
     * ✅ FIND TER BY BRUTO AMOUNT
     * GET /api/range-brutos/find-ter?jenis_ter_id=1&bruto=5000000
     */
    public function findTer(Request $request)
    {
        $jenisTerId = $request->get('jenis_ter_id');
        $bruto = $request->get('bruto');
        
        if (empty($jenisTerId) || empty($bruto)) {
            return response()->json([
                'success' => false,
                'message' => 'jenis_ter_id dan bruto parameter required'
            ], 400);
        }
        
        $rangeBruto = RangeBruto::with('jenisTer')
            ->where('jenis_ter_id', $jenisTerId)
            ->where('min_bruto', '<=', $bruto)
            ->where(function($q) use ($bruto) {
                $q->where('max_bruto', '>=', $bruto)
                  ->orWhereNull('max_bruto');
            })
            ->first();
        
        if (!$rangeBruto) {
            return response()->json([
                'success' => false,
                'message' => 'TER tidak ditemukan untuk bruto ini'
            ], 404);
        }
        
        return response()->json([
            'success' => true,
            'data' => $rangeBruto,
            'input' => [
                'jenis_ter_id' => $jenisTerId,
                'bruto' => $bruto
            ]
        ]);
    }
    
    /**
     * ✅ GET MINIMAL DATA FOR DROPDOWN
     * GET /api/range-brutos/minimal?jenis_ter_id=1
     */
    public function minimal(Request $request)
    {
        $jenisTerId = $request->get('jenis_ter_id');
        
        $query = RangeBruto::select('id', 'jenis_ter_id', 'min_bruto', 'max_bruto', 'ter');
        
        if (!empty($jenisTerId)) {
            $query->where('jenis_ter_id', $jenisTerId);
        }
        
        $rangeBrutos = $query->orderBy('min_bruto')->get();
        
        return response()->json([
            'success' => true,
            'data' => $rangeBrutos
        ]);
    }
    
    /**
     * ✅ GET STATISTICS
     * GET /api/range-brutos/stats
     */
    public function stats()
    {
        $stats = [
            'total_range_bruto' => RangeBruto::count(),
            'by_jenis_ter' => RangeBruto::selectRaw('jenis_ter_id, COUNT(*) as count')
                ->with('jenisTer:id,jenis_ter')
                ->groupBy('jenis_ter_id')
                ->get()
                ->map(function($item) {
                    return [
                        'jenis_ter_id' => $item->jenis_ter_id,
                        'jenis_ter' => $item->jenisTer->jenis_ter ?? null,
                        'count' => $item->count
                    ];
                }),
            'avg_ter' => round(RangeBruto::avg('ter'), 2),
            'min_ter' => RangeBruto::min('ter'),
            'max_ter' => RangeBruto::max('ter'),
        ];
        
        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }
}