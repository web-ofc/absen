<?php

namespace App\Http\Controllers\Api\V1;

use App\Events\LeaveRequestUpdated;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\IzinPulangCepat;
use App\Models\OutsideZone;
use App\Models\PengajuanCuti;
use App\Models\User;
use App\Notifications\HaadhirAppNotification;
use App\Services\PengajuanCutiService;
use App\Services\PeriodeCutiService;
use App\Services\UserContextCacheService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ApprovalApiController extends Controller
{
    private const TZ = 'Asia/Jakarta';

    public function __construct(
        private readonly PeriodeCutiService $periodeCutiService,
        private readonly PengajuanCutiService $pengajuanCutiService
    ) {
    }

    /**
     * GET /api/v1/mobile/approvals/summary
     */
    public function summary(Request $request)
    {
        if ($err = $this->ensureSupervisor($request->user())) {
            return $err;
        }

        $atasanId = (int) $request->user()->karyawan_id;
        $today = Carbon::now(self::TZ)->toDateString();

        $pendingCuti = DB::table('pengajuan_cutis')
            ->where('atasan_id', $atasanId)
            ->where('status', 'pending')
            ->selectRaw('COUNT(DISTINCT COALESCE(referensi_id, id)) as cnt')
            ->value('cnt');

        $pendingIpc = DB::table('izin_pulang_cepats')
            ->where('atasan_id', $atasanId)
            ->where('status', 'pending')
            ->count();

        $pendingOutside = DB::table('outside_zones')
            ->where('atasan_id', $atasanId)
            ->where('status', 'pending')
            ->count();

        $subordinateIds = DB::table('karyawans')
            ->where('atasan_id', $atasanId)
            ->where('status_resign', 0)
            ->pluck('id');

        $teamUserIds = $subordinateIds->isNotEmpty()
            ? DB::table('users')->whereIn('karyawan_id', $subordinateIds)->pluck('id')
            : collect();

        $presentToday = $teamUserIds->isNotEmpty()
            ? Attendance::whereIn('user_id', $teamUserIds)
                ->whereBetween('time_in', [Carbon::parse($today, self::TZ)->startOfDay(), Carbon::parse($today, self::TZ)->endOfDay()])
                ->distinct('user_id')
                ->count('user_id')
            : 0;

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => [
                'pending_cuti' => (int) $pendingCuti,
                'pending_ipc' => (int) $pendingIpc,
                'pending_outside_zone' => (int) $pendingOutside,
                'total_pending' => (int) $pendingCuti + (int) $pendingIpc + (int) $pendingOutside,
                'team_size' => $subordinateIds->count(),
                'team_present_today' => $presentToday,
            ],
        ]);
    }

    /**
     * GET /api/v1/mobile/approvals/leave?status=pending
     */
    public function listLeaveApprovals(Request $request)
    {
        if ($err = $this->ensureSupervisor($request->user())) {
            return $err;
        }

        $atasanId = (int) $request->user()->karyawan_id;
        $status = (string) $request->query('status', 'pending');

        $query = PengajuanCuti::with(['karyawan:id,nik,nama_lengkap', 'cuti:id,kategori_cuti,is_half_day', 'periodecuti:id,periode_tahun'])
            ->where('atasan_id', $atasanId)
            ->orderByDesc('created_at');

        if ($status !== 'all' && in_array($status, ['pending', 'approved', 'reject'], true)) {
            $query->where('status', $status);
        }

        $rows = $query->limit(100)->get();

        // Ambil sisa cuti periode aktif semua bawahan sekaligus (1 query, anti N+1!)
        $periodeAktif = $this->periodeCutiService->getActivePeriod();
        $karyawanIds = $rows->pluck('karyawan_id')->filter()->unique()->values()->all();
        $saldoMap = ($periodeAktif && !empty($karyawanIds))
            ? DB::table('saldo_cutis_view')
                ->where('periode_cuti_id', $periodeAktif->id)
                ->whereIn('karyawan_id', $karyawanIds)
                ->get(['karyawan_id', 'sisa_cuti', 'jatah_berjalan', 'additional_cuti'])
                ->keyBy('karyawan_id')
            : collect();

        $grouped = $rows->groupBy(fn ($r) => $r->referensi_id ? (string) $r->referensi_id : ('single-' . $r->id))
            ->map(function ($group) use ($saldoMap) {
                $sorted = $group->sortBy('start_date')->values();
                $first = $sorted->first();
                $last = $sorted->last();
                $saldo = $saldoMap->get($first->karyawan_id);

                $totalDays = $sorted->sum(function ($item) {
                    $d = $this->pengajuanCutiService->countCalendarDays(
                        Carbon::parse($item->start_date),
                        Carbon::parse($item->end_date)
                    );
                    return ($item->cuti && $item->cuti->is_half_day) ? $d * 0.5 : (float) $d;
                });

                return [
                    'referensi_id' => $first->referensi_id ? (string) $first->referensi_id : ('single-' . $first->id),
                    'karyawan' => [
                        'id' => $first->karyawan_id,
                        'nik' => $first->karyawan->nik ?? null,
                        'nama_lengkap' => $first->karyawan->nama_lengkap ?? '-',
                    ],
                    'saldo_aktif' => $saldo ? [
                        'sisa_cuti' => (float) $saldo->sisa_cuti,
                        'jatah_berjalan' => (float) $saldo->jatah_berjalan,
                        'additional_cuti' => (float) ($saldo->additional_cuti ?? 0),
                    ] : null,
                    'kategori_cuti' => $first->cuti->kategori_cuti ?? '-',
                    'start_date' => $first->start_date,
                    'end_date' => $last->end_date,
                    'total_hari' => round($totalDays, 1),
                    'alasan_cuti' => $first->alasan_cuti,
                    'status' => $first->status,
                    'is_split' => $sorted->count() > 1,
                    'created_at' => optional($first->created_at)->toIso8601String(),
                ];
            })
            ->values();

        return response()->json(['success' => true, 'message' => 'OK', 'data' => $grouped]);
    }

    /**
     * POST /api/v1/mobile/approvals/leave/{referensi}/decision
     */
    public function decideLeave(Request $request, string $referensi)
    {
        if ($err = $this->ensureSupervisor($request->user())) {
            return $err;
        }

        $validated = $request->validate([
            'action' => ['required', 'in:approve,reject'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ]);

        $user = $request->user();
        $atasanId = (int) $user->karyawan_id;
        $newStatus = $validated['action'] === 'approve' ? 'approved' : 'reject';

        $query = PengajuanCuti::where('status', 'pending');
        if ($user->role !== 'admin') {
            $query->where('atasan_id', $atasanId);
        }
        if (str_starts_with($referensi, 'single-')) {
            $query->where('id', (int) str_replace('single-', '', $referensi));
        } else {
            $query->where('referensi_id', (int) $referensi);
        }

        $rows = $query->get();
        if ($rows->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Pengajuan cuti pending tidak ditemukan.'], 404);
        }

        $first = $rows->first();

        if ($newStatus === 'approved' && ($conflict = $this->leaveDateConflict($rows))) {
            return response()->json([
                'success' => false,
                'message' => "Tidak dapat menyetujui pengajuan. Karyawan sudah memiliki log kehadiran pada tanggal: {$conflict}",
            ], 422);
        }

        DB::transaction(function () use ($rows, $newStatus, $validated, $user) {
            PengajuanCuti::whereIn('id', $rows->pluck('id'))->update([
                'status' => $newStatus,
                'note_approval' => $validated['catatan'] ?? null,
                'approved_at' => now(),
                'updated_by_id' => $user->id,
            ]);
        });

        UserContextCacheService::forgetForKaryawan((int) $first->karyawan_id);
        UserContextCacheService::forgetForKaryawan($atasanId);

        // Broadcast realtime + kirim notifikasi ke karyawan pemohon
        try {
            $empUser = User::where('karyawan_id', $first->karyawan_id)->first();
            LeaveRequestUpdated::dispatch($empUser?->id, $atasanId, [
                'action' => $newStatus,
                'referensi_id' => $referensi,
                'karyawan_id' => $first->karyawan_id,
                'status' => $newStatus,
            ]);

            if ($empUser) {
                $label = $newStatus === 'approved' ? 'Disetujui' : 'Ditolak';
                $empUser->notify(new HaadhirAppNotification(
                    "Pengajuan Cuti {$label}",
                    "Pengajuan cuti Anda ({$first->start_date} s/d {$rows->last()->end_date}) telah {$label} oleh {$user->name}.",
                    'leave_' . $newStatus,
                    ['referensi_id' => $referensi, 'status' => $newStatus]
                ));
            }
        } catch (\Throwable $e) {
            Log::warning('Leave decision notify failed', ['error' => $e->getMessage()]);
        }

        return response()->json([
            'success' => true,
            'message' => $newStatus === 'approved' ? 'Pengajuan cuti disetujui.' : 'Pengajuan cuti ditolak.',
            'data' => ['referensi_id' => $referensi, 'status' => $newStatus],
        ]);
    }

    /**
     * GET /api/v1/mobile/approvals/early-leaves?status=pending
     */
    public function listEarlyLeaveApprovals(Request $request)
    {
        if ($err = $this->ensureSupervisor($request->user())) {
            return $err;
        }

        $atasanId = (int) $request->user()->karyawan_id;
        $status = (string) $request->query('status', 'pending');

        $query = IzinPulangCepat::with('karyawan:id,nik,nama_lengkap')
            ->where('atasan_id', $atasanId)
            ->orderByDesc('created_at');

        if ($status !== 'all' && in_array($status, ['pending', 'approved', 'reject'], true)) {
            $query->where('status', $status);
        }

        $items = $query->limit(50)->get()->map(fn ($r) => [
            'id' => $r->id,
            'karyawan' => [
                'id' => $r->karyawan_id,
                'nik' => $r->karyawan->nik ?? null,
                'nama_lengkap' => $r->karyawan->nama_lengkap ?? '-',
            ],
            'date' => $r->date,
            'alasan' => $r->alasan,
            'status' => $r->status,
            'created_at' => optional($r->created_at)->toIso8601String(),
        ]);

        return response()->json(['success' => true, 'message' => 'OK', 'data' => $items]);
    }

    /**
     * POST /api/v1/mobile/approvals/early-leaves/{id}/decision
     */
    public function decideEarlyLeave(Request $request, int $id)
    {
        if ($err = $this->ensureSupervisor($request->user())) {
            return $err;
        }

        $validated = $request->validate(['action' => ['required', 'in:approve,reject']]);
        $user = $request->user();
        $newStatus = $validated['action'] === 'approve' ? 'approved' : 'reject';

        $row = IzinPulangCepat::where('id', $id)
            ->when($user->role !== 'admin', fn ($q) => $q->where('atasan_id', $user->karyawan_id))
            ->where('status', 'pending')
            ->first();

        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Pengajuan IPC pending tidak ditemukan.'], 404);
        }

        $row->update(['status' => $newStatus, 'approved_at' => now(), 'updated_by_id' => $user->id]);
        UserContextCacheService::forgetForKaryawan((int) $row->karyawan_id);
        UserContextCacheService::forgetForKaryawan((int) $user->karyawan_id);
        $this->notifyEmployee((int) $row->karyawan_id, 'Izin Pulang Cepat ' . ($newStatus === 'approved' ? 'Disetujui' : 'Ditolak'), "Pengajuan IPC tanggal {$row->date} telah diproses oleh {$user->name}.", 'ipc_' . $newStatus, ['id' => $row->id]);

        return response()->json(['success' => true, 'message' => 'Status IPC berhasil diperbarui.', 'data' => ['id' => $row->id, 'status' => $newStatus]]);
    }

    /**
     * GET /api/v1/mobile/approvals/outside-zones?status=pending
     */
    public function listOutsideZoneApprovals(Request $request)
    {
        if ($err = $this->ensureSupervisor($request->user())) {
            return $err;
        }

        $atasanId = (int) $request->user()->karyawan_id;
        $status = (string) $request->query('status', 'pending');

        $query = OutsideZone::with('karyawan:id,nik,nama_lengkap')
            ->where('atasan_id', $atasanId)
            ->orderByDesc('created_at');

        if ($status !== 'all' && in_array($status, ['pending', 'approved', 'reject'], true)) {
            $query->where('status', $status);
        }

        $items = $query->limit(50)->get()->map(fn ($r) => [
            'id' => $r->id,
            'karyawan' => [
                'id' => $r->karyawan_id,
                'nik' => $r->karyawan->nik ?? null,
                'nama_lengkap' => $r->karyawan->nama_lengkap ?? '-',
            ],
            'start_date' => $r->start_date,
            'end_date' => $r->end_date,
            'alasan' => $r->alasan,
            'status' => $r->status,
            'created_at' => optional($r->created_at)->toIso8601String(),
        ]);

        return response()->json(['success' => true, 'message' => 'OK', 'data' => $items]);
    }

    /**
     * POST /api/v1/mobile/approvals/outside-zones/{id}/decision
     */
    public function decideOutsideZone(Request $request, int $id)
    {
        if ($err = $this->ensureSupervisor($request->user())) {
            return $err;
        }

        $validated = $request->validate(['action' => ['required', 'in:approve,reject']]);
        $user = $request->user();
        $newStatus = $validated['action'] === 'approve' ? 'approved' : 'reject';

        $row = OutsideZone::where('id', $id)
            ->when($user->role !== 'admin', fn ($q) => $q->where('atasan_id', $user->karyawan_id))
            ->where('status', 'pending')
            ->first();

        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Pengajuan lokasi luar kantor pending tidak ditemukan.'], 404);
        }

        $row->update(['status' => $newStatus, 'approved_at' => now(), 'updated_by_id' => $user->id]);
        UserContextCacheService::forgetForKaryawan((int) $row->karyawan_id);
        UserContextCacheService::forgetForKaryawan((int) $user->karyawan_id);
        $this->notifyEmployee((int) $row->karyawan_id, 'Lokasi Luar Kantor ' . ($newStatus === 'approved' ? 'Disetujui' : 'Ditolak'), "Pengajuan lokasi luar kantor ({$row->start_date} s/d {$row->end_date}) telah diproses oleh {$user->name}.", 'outside_zone_' . $newStatus, ['id' => $row->id]);

        return response()->json(['success' => true, 'message' => 'Status lokasi luar kantor berhasil diperbarui.', 'data' => ['id' => $row->id, 'status' => $newStatus]]);
    }

    /**
     * GET /api/v1/mobile/team/attendance?date=2026-12-08
     */
    public function teamAttendance(Request $request)
    {
        if ($err = $this->ensureSupervisor($request->user())) {
            return $err;
        }

        $atasanId = (int) $request->user()->karyawan_id;
        $dateStr = (string) $request->query('date', Carbon::now(self::TZ)->toDateString());
        $dayStart = Carbon::parse($dateStr, self::TZ)->startOfDay();
        $dayEnd = Carbon::parse($dateStr, self::TZ)->endOfDay();

        $members = DB::table('karyawans as k')
            ->leftJoin('users as u', 'u.karyawan_id', '=', 'k.id')
            ->where('k.atasan_id', $atasanId)
            ->where('k.status_resign', 0)
            ->orderBy('k.nama_lengkap')
            ->get(['k.id as karyawan_id', 'k.nik', 'k.nama_lengkap', 'u.id as user_id', 'u.photo']);

        $userIds = $members->pluck('user_id')->filter()->values()->all();
        $karyawanIds = $members->pluck('karyawan_id')->values()->all();

        $attMap = !empty($userIds)
            ? Attendance::whereIn('user_id', $userIds)
                ->whereBetween('time_in', [$dayStart, $dayEnd])
                ->get(['user_id', 'time_in', 'time_out'])
                ->keyBy('user_id')
            : collect();

        $cutiIds = !empty($karyawanIds)
            ? DB::table('pengajuan_cutis')
                ->whereIn('karyawan_id', $karyawanIds)
                ->where('status', 'approved')
                ->where('start_date', '<=', $dateStr)
                ->where('end_date', '>=', $dateStr)
                ->pluck('karyawan_id')
                ->flip()
            : collect();

        $sakitIds = !empty($karyawanIds)
            ? DB::table('pengajuan_sakits')
                ->whereIn('karyawan_id', $karyawanIds)
                ->where('status', 'approved')
                ->where('start_date', '<=', $dateStr)
                ->where('end_date', '>=', $dateStr)
                ->pluck('karyawan_id')
                ->flip()
            : collect();

        $wfhIds = !empty($karyawanIds)
            ? DB::table('pengajuan_work_from_homes')
                ->whereIn('karyawan_id', $karyawanIds)
                ->where('date', $dateStr)
                ->pluck('karyawan_id')
                ->flip()
            : collect();

        $counts = ['hadir' => 0, 'cuti' => 0, 'sakit' => 0, 'wfh' => 0, 'belum_absen' => 0];
        $list = $members->map(function ($m) use ($attMap, $cutiIds, $sakitIds, $wfhIds, &$counts) {
            $att = $m->user_id ? $attMap->get($m->user_id) : null;
            if ($att) {
                $status = 'hadir';
            } elseif ($wfhIds->has($m->karyawan_id)) {
                $status = 'wfh';
            } elseif ($cutiIds->has($m->karyawan_id)) {
                $status = 'cuti';
            } elseif ($sakitIds->has($m->karyawan_id)) {
                $status = 'sakit';
            } else {
                $status = 'belum_absen';
            }
            $counts[$status]++;

            return [
                'karyawan_id' => $m->karyawan_id,
                'nik' => $m->nik,
                'nama_lengkap' => $m->nama_lengkap,
                'status' => $status,
                'time_in' => $att && $att->time_in ? Carbon::parse($att->time_in, self::TZ)->format('H:i') : null,
                'time_out' => $att && $att->time_out ? Carbon::parse($att->time_out, self::TZ)->format('H:i') : null,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => [
                'date' => $dateStr,
                'summary' => $counts,
                'members' => $list,
            ],
        ]);
    }

    private function ensureSupervisor(User $user)
    {
        if ($user->role === 'admin') {
            return null;
        }
        if (!$user->karyawan_id) {
            return response()->json(['success' => false, 'message' => 'Akses khusus atasan.'], 403);
        }
        $hasTeam = DB::table('karyawans')->where('atasan_id', $user->karyawan_id)->exists();
        if (!$hasTeam) {
            return response()->json(['success' => false, 'message' => 'Akses khusus atasan yang memiliki tim.'], 403);
        }
        return null;
    }

    private function notifyEmployee(int $karyawanId, string $title, string $body, string $category, array $meta): void
    {
        try {
            $empUser = User::where('karyawan_id', $karyawanId)->first();
            if ($empUser) {
                $empUser->notify(new HaadhirAppNotification($title, $body, $category, $meta));
            }
        } catch (\Throwable $e) {
            Log::warning('Notify employee failed', ['error' => $e->getMessage()]);
        }
    }

    /**
     * Aturan sama dengan approval di web: tanggal cuti penuh tidak boleh sudah punya
     * absen, sakit, WFH, atau cuti lain yang sudah disetujui.
     */
    private function leaveDateConflict($rows): ?string
    {
        $rows->loadMissing('cuti:id,is_half_day');
        $dates = [];

        foreach ($rows as $row) {
            if (optional($row->cuti)->is_half_day == 1) {
                continue;
            }
            for ($date = Carbon::parse($row->start_date)->startOfDay(); $date->lte(Carbon::parse($row->end_date)->startOfDay()); $date->addDay()) {
                $dates[] = $date->format('Y-m-d');
            }
        }

        if (!$dates) {
            return null;
        }

        $logs = DB::table('v_daily_attendance_log')
            ->where('karyawan_id', $rows->first()->karyawan_id)
            ->whereIn('tanggal', array_unique($dates))
            ->where(fn ($q) => $q->where('tipe_log', '!=', 'cuti')->orWhereNotIn('reference_id', $rows->pluck('id')->all()))
            ->get(['tanggal', 'tipe_log']);

        $labels = ['attendance' => 'Absen', 'cuti' => 'Cuti', 'sakit' => 'Sakit', 'wfh' => 'WFH'];

        return $logs->groupBy('tanggal')
            ->map(fn ($items, $tanggal) => Carbon::parse($tanggal)->format('d/m/Y')
                . ' (' . $items->pluck('tipe_log')->unique()->map(fn ($t) => $labels[$t] ?? $t)->join(', ') . ')')
            ->values()
            ->join(', ') ?: null;
    }
}
