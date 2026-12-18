<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\ReimbursementApiService;
use App\Support\ReimbursementAccess;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Approval reimbursement di app (sama dengan menu web Reimbursement Approval).
 * Data & persetujuan diteruskan ke API aplikasi payroll; hanya penyetuju yang boleh akses.
 */
class ReimbursementApprovalApiController extends Controller
{
    public function __construct(private readonly ReimbursementApiService $api)
    {
    }

    /** GET /api/v1/mobile/reimbursement-approvals?page=1 — daftar yang menunggu persetujuan. */
    public function index(Request $request)
    {
        if ($deny = $this->deny($request)) {
            return $deny;
        }

        $res = $this->api->getPendingReimbursements([
            'page' => max(1, (int) $request->query('page', 1)),
            'per_page' => 20,
        ], false);
        if (!($res['success'] ?? false)) {
            return $this->upstreamError($res, 'Daftar reimbursement belum bisa dimuat. Coba lagi sebentar.');
        }

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => [
                'items' => collect($res['data'] ?? [])->map(fn ($r) => [
                    'id' => $r['id'] ?? null,
                    'name' => $r['karyawan']['nama_lengkap'] ?? '-',
                    'nik' => $r['karyawan']['nik'] ?? null,
                    'company' => $r['company']['company_name'] ?? null,
                    'periode' => $r['periode_slip'] ?? null,
                    'month_label' => $this->month($r['periode_slip'] ?? null),
                    'total' => (int) ($r['total_amount'] ?? 0),
                    'item_count' => count($r['childs'] ?? []),
                    'created_at' => $r['created_at'] ?? null,
                ])->values(),
                'pagination' => $res['pagination'] ?? null,
            ],
        ]);
    }

    /** GET /api/v1/mobile/reimbursement-approvals/{id} */
    public function show(Request $request, $id)
    {
        if ($deny = $this->deny($request)) {
            return $deny;
        }

        $res = $this->api->getReimbursementDetail((int) $id, false);
        if (!($res['success'] ?? false)) {
            return $this->upstreamError($res, 'Detail reimbursement tidak ditemukan.', 404);
        }

        $h = $res['data']['header'] ?? [];
        $balance = $res['data']['balance'] ?? null;
        $total = (int) ($h['total_amount'] ?? 0);

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => [
                'id' => $h['id'] ?? (int) $id,
                'name' => $h['karyawan']['nama_lengkap'] ?? '-',
                'nik' => $h['karyawan']['nik'] ?? null,
                'company' => $h['company']['company_name'] ?? null,
                'periode' => $h['periode_slip'] ?? null,
                'month_label' => $this->month($h['periode_slip'] ?? null),
                'year_budget' => $h['year_budget'] ?? null,
                'approved' => (bool) ($h['status'] ?? false),
                'rejected' => !empty($h['rejected_at']),
                'reject_reason' => $h['reject_reason'] ?? null,
                'approver' => $h['approver']['nama_lengkap'] ?? null,
                'approved_at' => $h['approved_at'] ?? null,
                'total' => $total,
                'items' => collect($res['data']['childs'] ?? [])->map(fn ($c) => [
                    'date' => $c['tanggal'] ?? null,
                    'patient' => $c['nama_reimbursement'] ?? '-',
                    'relation' => $c['status_keluarga'] ?? null,
                    'disease' => isset($c['jenis_penyakit'])
                        ? trim((($c['jenis_penyakit']['kode'] ?? '') ? '[' . $c['jenis_penyakit']['kode'] . '] ' : '') . ($c['jenis_penyakit']['nama_penyakit'] ?? ''))
                        : null,
                    'doctor' => (int) ($c['tagihan_dokter'] ?? 0),
                    'medicine' => (int) ($c['tagihan_obat'] ?? 0),
                    'glasses' => (int) ($c['tagihan_kacamata'] ?? 0),
                    'dental' => (int) ($c['tagihan_gigi'] ?? 0),
                    'subtotal' => (int) ($c['subtotal'] ?? 0),
                    'note' => $c['note'] ?? null,
                ])->values(),
                'balance' => $balance ? [
                    'year' => $balance['year'] ?? null,
                    'budget' => (int) ($balance['budget_claim'] ?? 0),
                    'used' => (int) ($balance['total_used'] ?? 0),
                    'remaining' => (int) ($balance['sisa_budget'] ?? 0),
                    // Sama dengan web: sisa budget − total pengajuan ini.
                    'remaining_after' => (int) ($balance['sisa_budget'] ?? 0) - $total,
                ] : null,
            ],
        ]);
    }

    /** POST /api/v1/mobile/reimbursement-approvals/{id}/approve */
    public function approve(Request $request, $id)
    {
        if ($deny = $this->deny($request)) {
            return $deny;
        }

        $user = $request->user();
        $res = $this->api->approveReimbursement((int) $id, (int) $user->karyawan_id);
        if (!($res['success'] ?? false)) {
            Log::warning('Mobile approve reimbursement gagal', ['id' => $id, 'result' => $res]);

            return $this->upstreamError($res, $res['message'] ?? 'Reimbursement belum bisa disetujui.');
        }
        $this->api->clearAllCache();

        return response()->json(['success' => true, 'message' => 'Reimbursement disetujui.', 'data' => null]);
    }

    /** POST /api/v1/mobile/reimbursement-approvals/{id}/reject — body: reason (wajib). */
    public function reject(Request $request, $id)
    {
        if ($deny = $this->deny($request)) {
            return $deny;
        }
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']], [
            'reason.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $res = $this->api->rejectReimbursement((int) $id, (int) $request->user()->karyawan_id, $data['reason']);
        if (!($res['success'] ?? false)) {
            Log::warning('Mobile tolak reimbursement gagal', ['id' => $id, 'result' => $res]);
            // Payroll versi lama belum punya endpoint tolak.
            $message = (int) ($res['status'] ?? 0) === 404
                ? 'Aplikasi payroll belum mendukung penolakan. Hubungi HR.'
                : (json_decode((string) ($res['error'] ?? ''), true)['message'] ?? 'Reimbursement belum bisa ditolak. Coba lagi sebentar.');

            return $this->upstreamError($res, $message);
        }
        $this->api->clearAllCache();

        return response()->json(['success' => true, 'message' => 'Reimbursement ditolak.', 'data' => null]);
    }

    private function deny(Request $request)
    {
        return ReimbursementAccess::canApprove($request->user())
            ? null
            : response()->json(['success' => false, 'message' => 'Kamu tidak punya akses approval reimbursement.'], 403);
    }

    private function upstreamError(array $res, string $message, int $fallback = 502)
    {
        $status = (int) ($res['status'] ?? $fallback);

        return response()->json([
            'success' => false,
            'message' => $message,
        ], $status >= 400 && $status < 600 ? $status : $fallback);
    }

    private function month(?string $periode): ?string
    {
        if (!$periode || !preg_match('/^\d{4}-\d{2}/', $periode)) {
            return $periode;
        }

        return Carbon::createFromFormat('Y-m-d', substr($periode, 0, 7) . '-01')->locale('id')->translatedFormat('F Y');
    }
}
