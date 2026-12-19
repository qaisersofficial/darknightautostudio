<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Public forms can't use Laravel's form token, because public pages have no
 * session. Instead, a form may only be sent from a page on this site: browsers
 * say where a request comes from, and another site can't change that.
 *
 * Modern browsers send Sec-Fetch-Site. Older ones send Origin, whose host must
 * be ours. A request with neither, such as from a script, is let through here
 * and left to the trap field and the rate limits.
 */
class RejectCrossSitePosts
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethodSafe() && ! $this->fromThisSite($request)) {
            abort(403, 'This form can only be sent from this website.');
        }

        return $next($request);
    }

    private function fromThisSite(Request $request): bool
    {
        $site = $request->headers->get('Sec-Fetch-Site');

        // "same-site" is not enough: other people's apps share onrender.com.
        if ($site !== null) {
            return $site === 'same-origin' || $site === 'none';
        }

        $origin = $request->headers->get('Origin');

        if ($origin === null) {
            return true;
        }

        $parts = parse_url($origin);

        if (! is_array($parts) || ! isset($parts['host'])) {
            return false;
        }

        $host = $parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '');

        return strcasecmp($host, $request->getHttpHost()) === 0;
    }
}
