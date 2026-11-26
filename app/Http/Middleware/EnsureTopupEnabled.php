<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blokir endpoint top-up selama config('topup.enabled') = false (TOP-00).
 */
class EnsureTopupEnabled
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('topup.enabled')) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['message' => 'Top-up belum tersedia.'], 503);
            }

            return redirect()->route('topup')->with('error', 'Top-up belum tersedia.');
        }

        return $next($request);
    }
}
