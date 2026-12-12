<?php

namespace App\Http\Controllers;

use App\Support\NotificationLinks;
use Illuminate\Http\Request;

/**
 * Pusat notifikasi web: membaca tabel `notifications` yang sama dengan app,
 * jadi status dibaca/terhapus tersinkron dua arah.
 */
class WebNotificationController extends Controller
{
    public function index(Request $request)
    {
        $notifications = $request->user()->notifications()->latest()->paginate(20);

        return view('notifications.index', compact('notifications'));
    }

    /** Tandai dibaca lalu buka halaman terkait. */
    public function open(Request $request, string $id)
    {
        $n = $request->user()->notifications()->whereKey($id)->firstOrFail();
        $n->markAsRead();

        return redirect()->to(NotificationLinks::urlFor((string) ($n->data['category'] ?? '')));
    }

    public function markAllRead(Request $request)
    {
        $request->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('success', 'Semua notifikasi ditandai sudah dibaca.');
    }

    public function destroy(Request $request, string $id)
    {
        $request->user()->notifications()->whereKey($id)->delete();

        return back()->with('success', 'Notifikasi dihapus.');
    }
}
