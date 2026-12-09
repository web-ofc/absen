<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\EmployeeDashboardService;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function __construct(private readonly EmployeeDashboardService $dashboardService)
    {
    }

    /**
     * GET /api/v1/mobile/home
     * 1-call payload lengkap untuk Home Dashboard + Alert Cuti Minus + Badge Menu.
     */
    public function index(Request $request)
    {
        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $this->dashboardService->buildHomePayload($request->user()),
        ]);
    }

    /**
     * GET /api/v1/mobile/daily-logs?days=7
     * Timeline aktivitas harian untuk tombol "Lihat Aktivitas 7 Hari Terakhir".
     */
    public function dailyLogs(Request $request)
    {
        $days = min(max((int) $request->query('days', 7), 1), 30);

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $this->dashboardService->getDailyLogs($request->user(), $days),
        ]);
    }

    /**
     * GET /api/v1/mobile/announcements
     * Daftar pengumuman HR yang aktif hari ini.
     */
    public function announcements(Request $request)
    {
        $limit = min(max((int) $request->query('limit', 10), 1), 30);

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => $this->dashboardService->getActiveAnnouncements($limit),
        ]);
    }
}
