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
        // Dicari sebelum request diproses supaya data yang dihapus masih ketemu
        $owners = $this->ownerKaryawanIds($request);

        $response = $next($request);

        try {
            $this->maybeEmit($request, $response, $owners);
        } catch (\Throwable $e) {
            // Jangan pernah menggagalkan request utama jika Soketi/queue sedang bermasalah.
            Log::warning('EmitRealtime skipped due to error', [
                'path' => $request->path(),
                'error' => $e->getMessage(),
            ]);
        }

        return $response;
    }

    private function maybeEmit(Request $request, Response $response, array $owners): void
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

        \App\Services\UserContextCacheService::forgetAll();

        $user = $request->user();
        $targets = $matched['targets'] ?? [];
        $channelDefs = $this->resolveChannels($targets, $user);

        $channelDefs = array_values(array_unique(
            array_merge($channelDefs, $this->ownerChannels($owners)),
            SORT_REGULAR
        ));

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
     * Karyawan pemilik data yang sedang diubah (mis. pengaju cuti yang di-approve).
     *
     * @return array<int, int>
     */
    private function ownerKaryawanIds(Request $request): array
    {
        if (!config('realtime.enabled', false) || $request->isMethod('GET') || $request->isMethod('HEAD')) {
            return [];
        }

        try {
            $ids = [];
            $input = $request->input('karyawan_id');
            if (is_numeric($input)) {
                $ids[] = (int) $input;
            }

            $table = config('realtime.owner_tables', [])[$request->segment(1)] ?? null;
            if ($table) {
                $recordId = collect($request->segments())->first(fn ($s) => ctype_digit($s));
                if ($recordId) {
                    $ids[] = (int) DB::table($table)->where('id', $recordId)->value('karyawan_id');
                }
                if ($table === 'pengajuan_cutis' && $request->filled('referensi_id')) {
                    $ids[] = (int) DB::table($table)
                        ->where('referensi_id', $request->input('referensi_id'))
                        ->value('karyawan_id');
                }
            }

            return array_values(array_unique(array_filter($ids)));
        } catch (\Throwable $e) {
            Log::warning('EmitRealtime owner lookup failed', ['error' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * @param  array<int, int>  $karyawanIds
     * @return array<int, array{type: string, name: string}>
     */
    private function ownerChannels(array $karyawanIds): array
    {
        if (!$karyawanIds) {
            return [];
        }

        $channels = [];
        foreach (DB::table('users')->whereIn('karyawan_id', $karyawanIds)->pluck('id') as $userId) {
            $channels[] = ['type' => 'private', 'name' => 'user.' . $userId];
        }
        foreach (DB::table('karyawans')->whereIn('id', $karyawanIds)->whereNotNull('atasan_id')->pluck('atasan_id') as $atasanId) {
            $channels[] = ['type' => 'private', 'name' => 'atasan.' . $atasanId];
        }

        return $channels;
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
