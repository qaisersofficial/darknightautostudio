<?php

namespace App\Http\Middleware;

use App\Support\PageCache;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Serves finished HTML from the cache, so a cached page never touches the
 * database.
 */
class CachePublicPage
{
    /** Parameters added by ads and share links, which never change a page. */
    private const TRACKING_PARAMETERS = ['fbclid', 'gclid', 'msclkid', 'utm_campaign', 'utm_content', 'utm_medium', 'utm_source', 'utm_term'];

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->cacheable($request)) {
            return $next($request);
        }

        $key = 'page:'.$request->getPathInfo();
        $html = PageCache::store()->get($key);

        if (is_string($html)) {
            return $this->publicHeaders(response($html));
        }

        $response = $next($request);

        if ($response->getStatusCode() !== 200) {
            return $response;
        }

        if ($request->isMethod('GET')) {
            PageCache::store()->put($key, $response->getContent(), config('site.page_cache_seconds'));
        }

        return $this->publicHeaders($response);
    }

    private function cacheable(Request $request): bool
    {
        return config('site.cache_pages')
            && $request->isMethodCacheable()
            && array_diff(array_keys($request->query()), self::TRACKING_PARAMETERS) === [];
    }

    /** Browsers check back every time, so an edit in the admin shows at once. */
    private function publicHeaders(Response $response): Response
    {
        $response->headers->set('Cache-Control', 'public, max-age=0, must-revalidate');

        return $response;
    }
}
