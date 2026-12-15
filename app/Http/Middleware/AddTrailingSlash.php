<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Every WordPress address ends in a slash, and the version without one
 * redirects to it. Laravel matches both, so this keeps one address per page.
 */
class AddTrailingSlash
{
    public function handle(Request $request, Closure $next): Response
    {
        $path = $request->getPathInfo();

        if ($request->isMethodCacheable() && $path !== '/' && ! str_ends_with($path, '/')) {
            $query = $request->getQueryString();

            // A path, never a full address: the host comes from the request and
            // can't be trusted. Laravel's redirect() would strip the slash again.
            return new RedirectResponse($path.'/'.($query === null ? '' : '?'.$query), 301);
        }

        return $next($request);
    }
}
