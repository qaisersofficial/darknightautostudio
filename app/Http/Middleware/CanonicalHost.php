<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * After launch, the site answers on one address only. A visitor (or a search
 * engine) who arrives on another one, such as the onrender.com address or www,
 * is sent to the same page on the address in APP_URL. Off until
 * REDIRECT_TO_APP_URL is set, so a developer's PC and the test container work.
 */
class CanonicalHost
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('site.redirect_to_app_url') || ! $request->isMethodCacheable()) {
            return $next($request);
        }

        // Render's health check uses its own address.
        if ($request->getPathInfo() === '/up') {
            return $next($request);
        }

        $app = parse_url((string) config('app.url'));
        $host = $app['host'] ?? null;

        if ($host === null || strcasecmp($request->getHost(), $host) === 0) {
            return $next($request);
        }

        // Built from APP_URL and the path, never from the request's host.
        return new RedirectResponse(rtrim((string) config('app.url'), '/').$request->getRequestUri(), 301);
    }
}
