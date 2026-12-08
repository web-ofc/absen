<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Token aplikasi mobile (ability "mobile") hanya berlaku untuk /api/v1/*.
 * Endpoint API lain berisi data seluruh karyawan dan dipakai integrasi internal.
 */
class BlockMobileTokenOutsideMobileApi
{
    public function handle(Request $request, Closure $next)
    {
        if (!$request->is('api/v1/*') && $request->bearerToken()) {
            $token = PersonalAccessToken::findToken($request->bearerToken());

            if ($token && in_array('mobile', (array) $token->abilities, true)) {
                return response()->json(['success' => false, 'message' => 'Akses ditolak.'], 403);
            }
        }

        return $next($request);
    }
}
