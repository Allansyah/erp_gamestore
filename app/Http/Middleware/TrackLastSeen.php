<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Catat "terakhir aktif" user login untuk status online di chat.
 * Hemat: memakai nilai yang sudah termuat di model user; query UPDATE hanya bila data > 60 detik.
 */
class TrackLastSeen
{
    public const WRITE_EVERY_SECONDS = 60;

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $user = $request->user();
        if ($user && (! $user->last_seen_at || $user->last_seen_at->lt(now()->subSeconds(self::WRITE_EVERY_SECONDS)))) {
            // Tanpa event model & tanpa menyentuh updated_at / activity log
            DB::table('users')->where('id', $user->id)->update(['last_seen_at' => now()]);
        }

        return $response;
    }
}
