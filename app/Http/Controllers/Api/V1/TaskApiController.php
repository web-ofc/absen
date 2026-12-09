<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\TaskListProgress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Task list untuk app mobile. Aturan sama dengan TaskListProgressController di web:
 * karyawan mengajukan task (opsional CC rekan), atasan langsung menyetujui atau meneruskan
 * ke atasannya; menyetujui task terusan ikut menyetujui task aslinya.
 */
class TaskApiController extends Controller
{
    /**
     * GET /api/v1/mobile/tasks?status=pending|approved|all
     * Task milik sendiri atau yang meng-CC dirinya.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        if (!$user->karyawan_id) {
            return response()->json(['success' => true, 'message' => 'OK', 'data' => []]);
        }

        $q = TaskListProgress::with(['karyawan:id,nama_lengkap', 'ccKaryawan:id,nama_lengkap', 'atasan:id,nama_lengkap'])
            ->where(fn ($w) => $w->where('karyawan_id', $user->karyawan_id)->orWhere('cc_karyawan_id', $user->karyawan_id))
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('date_pengajuan');
        $this->filterStatus($q, $request);

        $items = $q->limit(100)->get()->map(fn ($t) => $this->format($t, (int) $user->karyawan_id));

        return response()->json(['success' => true, 'message' => 'OK', 'data' => $items]);
    }

    /**
     * GET /api/v1/mobile/tasks/approvals?status=pending
     * Task yang menunggu keputusan user sebagai atasan (termasuk task yang meng-CC bawahannya).
     */
    public function approvals(Request $request)
    {
        $user = $request->user();
        if (!$user->karyawan_id) {
            return response()->json(['success' => true, 'message' => 'OK', 'data' => []]);
        }

        $q = TaskListProgress::with(['karyawan:id,nama_lengkap', 'ccKaryawan:id,nama_lengkap', 'atasan:id,nama_lengkap'])
            ->where(fn ($w) => $w->where('atasan_id', $user->karyawan_id)
                ->orWhereHas('ccKaryawan', fn ($s) => $s->where('karyawans.atasan_id', $user->karyawan_id)))
            ->orderByDesc('date_pengajuan');
        $request->merge(['status' => $request->query('status', 'pending')]);
        $this->filterStatus($q, $request);

        $items = $q->limit(100)->get()->map(fn ($t) => $this->format($t, (int) $user->karyawan_id));

        return response()->json(['success' => true, 'message' => 'OK', 'data' => $items]);
    }

    /** POST /api/v1/mobile/tasks */
    public function store(Request $request)
    {
        $user = $request->user();
        if (!$user->karyawan) {
            return response()->json(['success' => false, 'message' => 'Akun belum terhubung dengan data karyawan.'], 422);
        }

        $data = $request->validate([
            'date_pengajuan' => ['required', 'date_format:Y-m-d'],
            'task_list_pending' => ['required', 'string', 'max:255'],
            'cc_karyawan_id' => ['nullable', 'integer', 'exists:karyawans,id'],
            'company' => ['nullable', 'string', 'max:50'],
        ]);

        $atasanId = $user->karyawan->atasan_id;
        if (!$atasanId || (int) $atasanId === (int) $user->karyawan_id) {
            return response()->json(['success' => false, 'message' => 'Atasan Anda belum diatur. Hubungi HR.'], 422);
        }

        $task = TaskListProgress::create($data + [
            'karyawan_id' => $user->karyawan_id,
            'atasan_id' => $atasanId,
            'status' => 'pending',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Task list berhasil ditambahkan.',
            'data' => $this->format($task->load(['karyawan:id,nama_lengkap', 'ccKaryawan:id,nama_lengkap', 'atasan:id,nama_lengkap']), (int) $user->karyawan_id),
        ], 201);
    }

    /** PUT /api/v1/mobile/tasks/{id} — hanya pemilik, hanya saat pending. */
    public function update(Request $request, int $id)
    {
        $task = TaskListProgress::findOrFail($id);
        if ($err = $this->ensureOwnerPending($request, $task)) {
            return $err;
        }

        $data = $request->validate([
            'date_pengajuan' => ['required', 'date_format:Y-m-d'],
            'task_list_pending' => ['required', 'string', 'max:255'],
            'cc_karyawan_id' => ['nullable', 'integer', 'exists:karyawans,id'],
            'company' => ['nullable', 'string', 'max:50'],
        ]);
        $task->update($data);

        return response()->json(['success' => true, 'message' => 'Task list diperbarui.']);
    }

    /** DELETE /api/v1/mobile/tasks/{id} — hanya pemilik, hanya saat pending. */
    public function destroy(Request $request, int $id)
    {
        $task = TaskListProgress::findOrFail($id);
        if ($err = $this->ensureOwnerPending($request, $task)) {
            return $err;
        }
        $task->delete();

        return response()->json(['success' => true, 'message' => 'Task list dihapus.']);
    }

    /** POST /api/v1/mobile/tasks/{id}/approve */
    public function approve(Request $request, int $id)
    {
        $user = $request->user();
        $task = TaskListProgress::findOrFail($id);

        if ((int) $task->atasan_id !== (int) $user->karyawan_id) {
            return response()->json(['success' => false, 'message' => 'Anda bukan atasan dari task ini.'], 403);
        }
        if ($task->status === 'approved') {
            return response()->json(['success' => false, 'message' => 'Task sudah disetujui sebelumnya.'], 422);
        }

        DB::transaction(function () use ($task) {
            $task->update(['status' => 'approved', 'approved_at' => now()]);
            if ($task->reference_id) {
                TaskListProgress::where('id', $task->reference_id)
                    ->where('status', 'pending')
                    ->update(['status' => 'approved', 'approved_at' => now()]);
            }
        });

        return response()->json([
            'success' => true,
            'message' => $task->reference_id ? 'Task disetujui, task asli bawahan ikut disetujui.' : 'Task disetujui.',
        ]);
    }

    /** POST /api/v1/mobile/tasks/{id}/forward — teruskan ke atasan dari atasan. */
    public function forward(Request $request, int $id)
    {
        $user = $request->user();
        $task = TaskListProgress::with('karyawan:id,nama_lengkap')->findOrFail($id);

        if ($task->status !== 'pending') {
            return response()->json(['success' => false, 'message' => 'Hanya task yang masih menunggu yang bisa diteruskan.'], 422);
        }
        if ((int) $task->atasan_id !== (int) $user->karyawan_id) {
            return response()->json(['success' => false, 'message' => 'Anda bukan atasan dari task ini.'], 403);
        }
        $nextAtasan = $user->karyawan?->atasan_id;
        if (!$nextAtasan) {
            return response()->json(['success' => false, 'message' => 'Anda tidak memiliki atasan untuk menerima task ini.'], 422);
        }
        if (TaskListProgress::where('reference_id', $task->id)->where('status', 'pending')->exists()) {
            return response()->json(['success' => false, 'message' => 'Task ini sudah diteruskan sebelumnya.'], 422);
        }

        TaskListProgress::create([
            'karyawan_id' => $user->karyawan_id,
            'atasan_id' => $nextAtasan,
            'date_pengajuan' => now()->toDateString(),
            'task_list_pending' => $task->task_list_pending . ' (Forwarded from: ' . ($task->karyawan->nama_lengkap ?? '-') . ')',
            'status' => 'pending',
            'company' => $task->company,
            'reference_id' => $task->id,
        ]);

        return response()->json(['success' => true, 'message' => 'Task diteruskan ke atasan Anda.']);
    }

    private function filterStatus($q, Request $request): void
    {
        $status = (string) $request->input('status', 'all');
        if (in_array($status, ['pending', 'approved'], true)) {
            $q->where('status', $status);
        }
    }

    private function ensureOwnerPending(Request $request, TaskListProgress $task)
    {
        if ((int) $task->karyawan_id !== (int) $request->user()->karyawan_id) {
            return response()->json(['success' => false, 'message' => 'Task ini bukan milik Anda.'], 403);
        }
        if ($task->status !== 'pending') {
            return response()->json(['success' => false, 'message' => 'Task yang sudah disetujui tidak bisa diubah.'], 422);
        }

        return null;
    }

    private function format(TaskListProgress $t, int $me): array
    {
        return [
            'id' => $t->id,
            'date_pengajuan' => $t->date_pengajuan ? \Carbon\Carbon::parse($t->date_pengajuan)->toDateString() : null,
            'task' => $t->task_list_pending,
            'company' => $t->company,
            'status' => $t->status,
            'approved_at' => $t->approved_at ? \Carbon\Carbon::parse($t->approved_at, 'Asia/Jakarta')->toIso8601String() : null,
            'is_forwarded' => (bool) $t->reference_id,
            'owner' => ['id' => $t->karyawan_id, 'nama_lengkap' => $t->karyawan->nama_lengkap ?? null],
            'cc' => $t->cc_karyawan_id ? ['id' => $t->cc_karyawan_id, 'nama_lengkap' => $t->ccKaryawan->nama_lengkap ?? null] : null,
            'atasan' => $t->atasan_id ? ['id' => $t->atasan_id, 'nama_lengkap' => $t->atasan->nama_lengkap ?? null] : null,
            'can_edit' => (int) $t->karyawan_id === $me && $t->status === 'pending',
            'can_decide' => (int) $t->atasan_id === $me && $t->status === 'pending',
        ];
    }
}
