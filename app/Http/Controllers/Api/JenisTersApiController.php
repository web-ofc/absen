<?php
// app/Http/Controllers/Api/JenisTersApiController.php

namespace App\Http\Controllers\Api;

use App\Models\JenisTer;
use App\Models\JenisTers;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

/**
 * API Controller untuk aplikasi GAJI
 * Menyediakan data Jenis TER via Sanctum API (Read-Only)
 */
class JenisTersApiController extends Controller
{
    /**
     * ✅ GET ALL JENIS TER WITH PAGINATION
     * GET /api/jenis-ters?page=1&per_page=50
     */
    public function index(Request $request)
    {
        $perPage = $request->get('per_page', 50);
        $perPage = min($perPage, 100); // Max 100 per page
        $search = $request->get('search', '');
        
        $query = JenisTer::select([
            'id',
            'jenis_ter',
            'created_at',
            'updated_at'
        ]);
        
        // Apply search filter jika ada
        if (!empty($search)) {
            $query->where('jenis_ter', 'like', "%{$search}%");
        }
        
        $jenisTers = $query->orderBy('jenis_ter')->paginate($perPage);
        
        return response()->json([
            'success' => true,
            'data' => $jenisTers->items(),
            'meta' => [
                'current_page' => $jenisTers->currentPage(),
                'per_page' => $jenisTers->perPage(),
                'total' => $jenisTers->total(),
                'last_page' => $jenisTers->lastPage(),
            ],
            'search' => $search
        ]);
    }
    
    /**
     * ✅ SEARCH JENIS TER
     * GET /api/jenis-ters/search?q=TER&page=1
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
        
        $jenisTers = JenisTer::where('jenis_ter', 'like', "%{$query}%")
            ->select([
                'id',
                'jenis_ter',
                'created_at'
            ])
            ->orderBy('jenis_ter')
            ->paginate($perPage);
        
        return response()->json([
            'success' => true,
            'data' => $jenisTers->items(),
            'meta' => [
                'current_page' => $jenisTers->currentPage(),
                'per_page' => $jenisTers->perPage(),
                'total' => $jenisTers->total(),
                'last_page' => $jenisTers->lastPage(),
            ]
        ]);
    }
    
    /**
     * ✅ GET SINGLE JENIS TER BY ID
     * GET /api/jenis-ters/123
     */
    public function show($id)
    {
        $jenisTer = JenisTer::find($id);
        
        if (!$jenisTer) {
            return response()->json([
                'success' => false,
                'message' => 'Jenis TER tidak ditemukan'
            ], 404);
        }
        
        return response()->json([
            'success' => true,
            'data' => $jenisTer
        ]);
    }
    
    /**
     * ✅ GET JENIS TER BY JENIS_TER VALUE
     * GET /api/jenis-ters/by-jenis/TER A
     */
    public function byJenis($jenis)
    {
        $jenisTer = JenisTer::where('jenis_ter', $jenis)->first();
        
        if (!$jenisTer) {
            return response()->json([
                'success' => false,
                'message' => 'Jenis TER tidak ditemukan'
            ], 404);
        }
        
        return response()->json([
            'success' => true,
            'data' => $jenisTer
        ]);
    }
    
    /**
     * ✅ GET MINIMAL DATA FOR DROPDOWN
     * GET /api/jenis-ters/minimal
     */
    public function minimal()
    {
        $jenisTers = JenisTer::select('id', 'jenis_ter')
            ->orderBy('jenis_ter')
            ->get();
        
        return response()->json([
            'success' => true,
            'data' => $jenisTers
        ]);
    }
    
    /**
     * ✅ GET STATISTICS
     * GET /api/jenis-ters/stats
     */
    public function stats()
    {
        $stats = [
            'total_jenis_ter' => JenisTer::count(),
        ];
        
        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }
}