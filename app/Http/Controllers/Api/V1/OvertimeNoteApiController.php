<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Catatan lembur pribadi: hanya untuk pengingat karyawan, tidak diproses ke mana pun.
 */
class OvertimeNoteApiController extends Controller
{
    private const TZ = 'Asia/Jakarta';

    /** GET /api/v1/mobile/overtime-notes?month=2026-12 */
    public function index(Request $request)
    {
        try {
            $month = Carbon::createFromFormat('Y-m', (string) $request->query('month', Carbon::now(self::TZ)->format('Y-m')), self::TZ);
        } catch (\Throwable) {
            $month = Carbon::now(self::TZ);
        }

        $items = DB::table('overtime_notes')
            ->where('user_id', $request->user()->id)
            ->whereBetween('date', [$month->copy()->startOfMonth()->toDateString(), $month->copy()->endOfMonth()->toDateString()])
            ->orderByDesc('date')
            ->orderByDesc('start_time')
            ->get(['id', 'date', 'start_time', 'end_time', 'note'])
            ->map(fn ($r) => $this->format($r));

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => [
                'month' => $month->format('Y-m'),
                'total_minutes' => $items->sum('minutes'),
                'items' => $items->values(),
            ],
        ]);
    }

    /** POST /api/v1/mobile/overtime-notes */
    public function store(Request $request)
    {
        $data = $this->validated($request);
        $id = DB::table('overtime_notes')->insertGetId($data + [
            'user_id' => $request->user()->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $this->show($request, $id, 201, 'Catatan lembur disimpan.');
    }

    /** PUT /api/v1/mobile/overtime-notes/{id} */
    public function update(Request $request, int $id)
    {
        $data = $this->validated($request);
        $updated = DB::table('overtime_notes')
            ->where('id', $id)
            ->where('user_id', $request->user()->id)
            ->update($data + ['updated_at' => now()]);

        if (!$updated && !$this->owned($request, $id)) {
            return response()->json(['success' => false, 'message' => 'Catatan tidak ditemukan.'], 404);
        }

        return $this->show($request, $id, 200, 'Catatan lembur diperbarui.');
    }

    /** DELETE /api/v1/mobile/overtime-notes/{id} */
    public function destroy(Request $request, int $id)
    {
        $deleted = DB::table('overtime_notes')
            ->where('id', $id)
            ->where('user_id', $request->user()->id)
            ->delete();

        return $deleted
            ? response()->json(['success' => true, 'message' => 'Catatan lembur dihapus.'])
            : response()->json(['success' => false, 'message' => 'Catatan tidak ditemukan.'], 404);
    }

    private function validated(Request $request): array
    {
        $v = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        return [
            'date' => $v['date'],
            'start_time' => $v['start_time'] ?? null,
            'end_time' => $v['end_time'] ?? null,
            'note' => isset($v['note']) ? trim($v['note']) : null,
        ];
    }

    private function owned(Request $request, int $id): bool
    {
        return DB::table('overtime_notes')->where('id', $id)->where('user_id', $request->user()->id)->exists();
    }

    private function show(Request $request, int $id, int $status, string $message)
    {
        $row = DB::table('overtime_notes')
            ->where('id', $id)
            ->where('user_id', $request->user()->id)
            ->first(['id', 'date', 'start_time', 'end_time', 'note']);

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $row ? $this->format($row) : null,
        ], $status);
    }

    /** Durasi dihitung dari jam mulai–selesai (lewat tengah malam dianggap hari berikutnya). */
    private function format(object $r): array
    {
        $minutes = null;
        if ($r->start_time && $r->end_time) {
            $start = Carbon::parse($r->date . ' ' . $r->start_time, self::TZ);
            $end = Carbon::parse($r->date . ' ' . $r->end_time, self::TZ);
            if ($end->lte($start)) {
                $end->addDay();
            }
            $minutes = (int) $start->diffInMinutes($end);
        }

        return [
            'id' => $r->id,
            'date' => $r->date,
            'start_time' => $r->start_time ? substr($r->start_time, 0, 5) : null,
            'end_time' => $r->end_time ? substr($r->end_time, 0, 5) : null,
            'minutes' => $minutes,
            'note' => $r->note,
        ];
    }
}
