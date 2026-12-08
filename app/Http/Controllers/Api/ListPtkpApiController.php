<?php
// app/Http/Controllers/Api/ListPtkpApiController.php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ListPtkp;
use Illuminate\Http\Request;

/**
 * API Controller untuk aplikasi GAJI
 * Menyediakan data List PTKP via Sanctum API (Read-Only)
 */
class ListPtkpApiController extends Controller
{
    /**
     * ✅ GET ALL PTKP WITH PAGINATION
     * GET /api/ptkp?page=1&per_page=50
     */
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 50);
        $perPage = min($perPage, 100); // Max 100 per page
        $search = $request->get('search', '');
        
        $query = ListPtkp::select([
            'id',
            'kriteria',
            'status',
            'besaran_ptkp',
            'created_at',
            'updated_at',
            'jenis_ter_id'
        ]);
        
        // Apply search filter jika ada
        if (!empty($search)) {
            $query->where(function($q) use ($search) {
                $q->where('kriteria', 'like', "%{$search}%")
                  ->orWhere('status', 'like', "%{$search}%");
            });
        }
        
        $ptkps = $query->orderBy('kriteria')->paginate($perPage);
        
        return response()->json([
            'success' => true,
            'data' => $ptkps->items(),
            'meta' => [
                'current_page' => $ptkps->currentPage(),
                'per_page' => $ptkps->perPage(),
                'total' => $ptkps->total(),
                'last_page' => $ptkps->lastPage(),
            ],
            'search' => $search
        ]);
    }
    
    /**
     * ✅ SEARCH PTKP
     * GET /api/ptkp/search?q=TK&page=1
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
        
        $ptkps = ListPtkp::where(function($q) use ($query) {
                $q->where('kriteria', 'like', "%{$query}%")
                  ->orWhere('status', 'like', "%{$query}%");
            })
            ->select([
                'id',
                'kriteria',
                'status',
                'besaran_ptkp',
                'jenis_ter_id',
                'created_at'
            ])
            ->orderBy('kriteria')
            ->paginate($perPage);
        
        return response()->json([
            'success' => true,
            'data' => $ptkps->items(),
            'meta' => [
                'current_page' => $ptkps->currentPage(),
                'per_page' => $ptkps->perPage(),
                'total' => $ptkps->total(),
                'last_page' => $ptkps->lastPage(),
            ]
        ]);
    }
    
    /**
     * ✅ GET SINGLE PTKP BY ID
     * GET /api/ptkp/123
     */
    public function show($id)
    {
        $ptkp = ListPtkp::find($id);
        
        if (!$ptkp) {
            return response()->json([
                'success' => false,
                'message' => 'PTKP tidak ditemukan'
            ], 404);
        }
        
        return response()->json([
            'success' => true,
            'data' => $ptkp
        ]);
    }
    
    /**
     * ✅ GET PTKP BY KRITERIA
     * GET /api/ptkp/by-kriteria/TK/0
     */
    public function byKriteria($kriteria)
    {
        $ptkp = ListPtkp::where('kriteria', $kriteria)->first();
        
        if (!$ptkp) {
            return response()->json([
                'success' => false,
                'message' => 'PTKP tidak ditemukan'
            ], 404);
        }
        
        return response()->json([
            'success' => true,
            'data' => $ptkp
        ]);
    }
    
    /**
     * ✅ GET PTKP BY STATUS
     * GET /api/ptkp/by-status/K
     */
    public function byStatus($status)
    {
        $ptkps = ListPtkp::where('status', $status)
            ->select([
                'id',
                'kriteria',
                'status',
                'besaran_ptkp',
                'jenis_ter_id',
                'created_at'
            ])
            ->orderBy('kriteria')
            ->get();
        
        return response()->json([
            'success' => true,
            'data' => $ptkps,
            'total' => $ptkps->count()
        ]);
    }
    
    /**
     * ✅ GET MINIMAL DATA FOR DROPDOWN
     * GET /api/ptkp/minimal
     */
    public function minimal()
    {
        $ptkps = ListPtkp::select('id', 'kriteria', 'status', 'besaran_ptkp','jenis_ter_id')
            ->orderBy('kriteria')
            ->get();
        
        return response()->json([
            'success' => true,
            'data' => $ptkps
        ]);
    }
    
    /**
     * ✅ GET ALL UNIQUE STATUS
     * GET /api/ptkp/statuses
     */
    public function statuses()
    {
        $statuses = ListPtkp::select('status')
            ->distinct()
            ->whereNotNull('status')
            ->orderBy('status')
            ->pluck('status');
        
        return response()->json([
            'success' => true,
            'data' => $statuses
        ]);
    }
    
    /**
     * ✅ GET STATISTICS
     * GET /api/ptkp/stats
     */
    public function stats()
    {
        $stats = [
            'total_ptkp' => ListPtkp::count(),
            'by_status' => ListPtkp::selectRaw('status, COUNT(*) as count')
                ->groupBy('status')
                ->get()
                ->pluck('count', 'status'),
        ];
        
        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }
}