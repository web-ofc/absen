<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

/**
 * Alamat WebSocket (Soketi) untuk app. Key Pusher memang publik (sama dengan yang
 * dipasang di halaman web), secret tidak pernah dikirim.
 */
class RealtimeConfigApiController extends Controller
{
    public function show(Request $request)
    {
        $key = (string) config('realtime.app_key', '');
        $enabled = (bool) config('realtime.enabled', false) && $key !== '';

        $wsUrl = null;
        if ($enabled) {
            $base = config('realtime.ws_url');
            if (!$base) {
                $scheme = $request->isSecure() ? 'wss' : 'ws';
                $base = $scheme . '://' . $request->getHttpHost() . rtrim((string) config('realtime.ws_path', '/ws'), '/');
            }
            $wsUrl = rtrim($base, '/') . '/app/' . $key . '?protocol=7&client=haadhir-mobile&version=1.0';
        }

        return response()->json([
            'success' => true,
            'message' => 'OK',
            'data' => [
                'enabled' => $enabled,
                'ws_url' => $wsUrl,
                'fallback_poll_seconds' => 30,
            ],
        ]);
    }
}
