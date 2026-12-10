<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class NotificationApiController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $perPage = min(max((int) $request->query('per_page', 20), 1), 50);

        $paginated = $user->notifications()->latest()->paginate($perPage);

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => [
                'unread_count' => $user->unreadNotifications()->count(),
                'items' => collect($paginated->items())->map(fn ($n) => [
                    'id' => $n->id,
                    'title' => $n->data['title'] ?? '',
                    'body' => $n->data['body'] ?? '',
                    'category' => $n->data['category'] ?? 'general',
                    'meta' => $n->data['meta'] ?? [],
                    'read_at' => optional($n->read_at)->toIso8601String(),
                    'created_at' => optional($n->created_at)->toIso8601String(),
                ])->all(),
            ],
            'meta' => [
                'current_page' => $paginated->currentPage(),
                'last_page' => $paginated->lastPage(),
                'total' => $paginated->total(),
            ],
        ]);
    }

    public function markRead(Request $request, string $id)
    {
        $notif = $request->user()->notifications()->where('id', $id)->first();
        if (!$notif) {
            return response()->json(['success' => false, 'message' => 'Notifikasi tidak ditemukan.'], 404);
        }

        $notif->markAsRead();

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi ditandai sudah dibaca.',
        ]);
    }

    /** Hapus satu notifikasi milik user (geser di app). */
    public function destroy(Request $request, string $id)
    {
        $deleted = $request->user()->notifications()->where('id', $id)->delete();
        if (!$deleted) {
            return response()->json(['success' => false, 'message' => 'Notifikasi tidak ditemukan.'], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi dihapus.',
        ]);
    }

    /** Hapus semua notifikasi milik user. */
    public function destroyAll(Request $request)
    {
        $count = $request->user()->notifications()->delete();

        return response()->json([
            'success' => true,
            'message' => 'Semua notifikasi dihapus.',
            'data' => ['deleted' => $count],
        ]);
    }

    public function markAllRead(Request $request)
    {
        $request->user()->unreadNotifications->markAsRead();

        return response()->json([
            'success' => true,
            'message' => 'Semua notifikasi ditandai sudah dibaca.',
        ]);
    }
}
