<?php

namespace App\Http\Middleware;

use App\Events\HaadhirRealtimeEvent;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware 1-pintu untuk memicu event realtime otomatis setelah mutasi data
 * berhasil (2xx/3xx) di Web maupun Mobile API tanpa harus edit banyak controller.
 */
class EmitRealtime
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        try {
            $this->maybeEmit($request, $response);
        } catch (\Throwable $e) {
            // Jangan pernah menggagalkan request utama jika Soketi/queue sedang bermasalah.
            Log::warning('EmitRealtime skipped due to error', [
                'path' => $request->path(),
                'error' => $e->getMessage(),
            ]);
        }

        return $response;
    }

    private function maybeEmit(Request $request, Response $response): void
    {
        if (!config('realtime.enabled', false)) {
            return;
        }

        $driver = config('broadcasting.default', 'null');
        if (in_array($driver, ['null', ''], true)) {
            return;
        }

        $method = strtoupper($request->method());
        if (!in_array($method, config('realtime.mutating_methods', ['POST', 'PUT', 'PATCH', 'DELETE']), true)) {
            return;
        }

        $status = $response->getStatusCode();
        if ($status < 200 || $status >= 400) {
            return;
        }

        $path = ltrim($request->path(), '/');
        foreach (config('realtime.ignore_paths', []) as $ignored) {
            if (Str::is($ignored, $path)) {
                return;
            }
        }

        $matched = null;
        foreach (config('realtime.routes', []) as $pattern => $rule) {
            if (Str::is($pattern, $path)) {
                $matched = $rule;
                break;
            }
        }

        if (!$matched) {
            return;
        }

        $user = $request->user();
        $targets = $matched['targets'] ?? [];
        $channelDefs = $this->resolveChannels($targets, $user);

        if (empty($channelDefs)) {
            return;
        }

        event(new HaadhirRealtimeEvent(
            $matched['domain'],
            $method,
            $channelDefs,
            [
                'actor_user_id' => $user?->id,
                'actor_karyawan_id' => $user?->karyawan_id,
                'path' => $path,
            ]
        ));
    }

    /**
     * @param  array<int, string>  $targets
     * @return array<int, array{type: string, name: string}>
     */
    private function resolveChannels(array $targets, $user): array
    {
        $channels = [];
        $seen = [];

        $push = static function (string $type, string $name) use (&$channels, &$seen): void {
            $key = $type . ':' . $name;
            if (!isset($seen[$key])) {
                $seen[$key] = true;
                $channels[] = ['type' => $type, 'name' => $name];
            }
        };

        foreach ($targets as $target) {
            if ($target === 'user' && $user?->id) {
                $push('private', 'user.' . $user->id);
            } elseif ($target === 'atasan' && $user?->karyawan_id) {
                $atasanId = DB::table('karyawans')
                    ->where('id', $user->karyawan_id)
                    ->value('atasan_id');
                if ($atasanId) {
                    $push('private', 'atasan.' . $atasanId);
                }
            } elseif ($target === 'admin') {
                $push('private', 'admin.attendance');
            } elseif ($target === 'global') {
                $push('public', 'haadhir.announcements');
            }
        }

        return $channels;
    }
}
