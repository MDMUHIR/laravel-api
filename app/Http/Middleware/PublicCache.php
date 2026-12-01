<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds shared-cache headers to public, user-independent GET responses so browsers,
 * Cloudflare/any CDN or a reverse proxy can absorb most of the traffic.
 * Usage: ->middleware('public.cache:60,300')  (max-age, stale-while-revalidate)
 */
class PublicCache
{
    public function handle(Request $request, Closure $next, int $maxAge = 60, int $swr = 300): Response
    {
        $response = $next($request);

        if ($request->isMethodCacheable() && $response->isSuccessful() && ! $request->bearerToken()) {
            $response->headers->set('Cache-Control', "public, max-age={$maxAge}, stale-while-revalidate={$swr}");
        }

        return $response;
    }
}
