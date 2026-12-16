<?php
// app/Http/Controllers/PayrollViewController.php (APLIKASI ABSEN - MINIMAL)

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\HaadhirAppNotification;
use App\Services\PayrollApiService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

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

    /**
     * Kirim in-app notification + FCM push ke karyawan saat slip gaji dirilis (is_released=1 & is_released_slip=1).
     * POST /api/payrolls/notify-slip-released
     */
    public function notifySlipReleased(Request $request)
    {
        if (!$request->user() || ($request->user()->role !== 'admin' && !self::isIntegrationToken($request->user()->currentAccessToken()))) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya admin atau token integrasi payroll yang diizinkan mengirim notifikasi slip gaji.',
            ], 403);
        }

        $validated = $request->validate([
            'items'               => 'required|array|min:1|max:500',
            'items.*.karyawan_id' => 'required|integer',
            'items.*.periode'     => 'required|string|max:20',
            'items.*.payroll_id'  => 'nullable|integer',
        ]);

        // Deduplikasi per karyawan_id + periode agar tidak kirim notif ganda
        $uniqueItems = [];
        foreach ($validated['items'] as $item) {
            $key = $item['karyawan_id'] . '|' . trim($item['periode']);
            if (!isset($uniqueItems[$key])) {
                $uniqueItems[$key] = [
                    'karyawan_id' => (int) $item['karyawan_id'],
                    'periode'     => trim($item['periode']),
                    'payroll_id'  => isset($item['payroll_id']) ? (int) $item['payroll_id'] : null,
                ];
            }
        }

        $karyawanIds = array_values(array_unique(array_column($uniqueItems, 'karyawan_id')));
        $usersByKaryawan = User::whereIn('karyawan_id', $karyawanIds)
            ->get()
            ->keyBy('karyawan_id');

        $notifiedCount = 0;
        $skippedNoAccount = 0;

        foreach ($uniqueItems as $item) {
            $user = $usersByKaryawan->get($item['karyawan_id']);
            if (!$user) {
                $skippedNoAccount++;
                continue;
            }

            $periodeLabel = $this->formatPeriodeLabel($item['periode']);
            $meta = array_filter([
                'periode'    => $item['periode'],
                'payroll_id' => $item['payroll_id'],
            ], fn($v) => $v !== null);

            try {
                $user->notify(new HaadhirAppNotification(
                    'Slip Gaji Tersedia',
                    "Slip gaji periode {$periodeLabel} sudah tersedia. Ketuk untuk melihat detailnya.",
                    'payroll_slip_released',
                    $meta
                ));
                $notifiedCount++;
            } catch (\Throwable $e) {
                Log::warning('Gagal mengirim notifikasi slip gaji ke user', [
                    'user_id'     => $user->id,
                    'karyawan_id' => $item['karyawan_id'],
                    'periode'     => $item['periode'],
                    'error'       => $e->getMessage(),
                ]);
            }
        }

        // Bersihkan cache payroll agar karyawan langsung melihat slip terbaru saat membuka app
        try {
            $this->payrollApi->clearAllCache();
        } catch (\Throwable $e) {
            Log::warning('Gagal clear cache payroll setelah notify slip', ['error' => $e->getMessage()]);
        }

        return response()->json([
            'success'            => true,
            'message'            => "{$notifiedCount} notifikasi slip gaji dikirim",
            'notified_count'     => $notifiedCount,
            'skipped_no_account' => $skippedNoAccount,
        ]);
    }

    /**
     * Token integrasi internal (mis. sallary-apps): token API asli (bukan sesi web), bukan token aplikasi
     * mobile, dan punya izin "*" atau "payroll:notify". Token sallary-apps milik akun ber-role user,
     * jadi cek admin saja membuat notif slip gaji selalu ditolak 403.
     */
    public static function isIntegrationToken(mixed $token): bool
    {
        if (!$token instanceof \Laravel\Sanctum\PersonalAccessToken) {
            return false;
        }
        $abilities = (array) $token->abilities;
        if (in_array('mobile', $abilities, true)) {
            return false;
        }

        return in_array('*', $abilities, true) || in_array('payroll:notify', $abilities, true);
    }

    private function formatPeriodeLabel(string $periode): string
    {
        if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $periode)) {
            $months = [
                '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
                '04' => 'April',   '05' => 'Mei',      '06' => 'Juni',
                '07' => 'Juli',    '08' => 'Agustus',  '09' => 'September',
                '10' => 'Oktober', '11' => 'November', '12' => 'Desember',
            ];
            [$year, $month] = explode('-', $periode);
            return ($months[$month] ?? $month) . ' ' . $year;
        }

        try {
            return Carbon::parse($periode)->translatedFormat('F Y');
        } catch (\Throwable $e) {
            return $periode;
        }
    }
}