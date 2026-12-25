<?php

use App\Http\Controllers\MediaController;
use App\Http\Controllers\SeoController;
use App\Http\Middleware\AddTrailingSlash;
use App\Http\Middleware\CachePublicPage;
use App\Http\Middleware\CanonicalHost;
use App\Http\Middleware\NoIndex;
use App\Http\Middleware\RejectCrossSitePosts;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // Public pages get their own group, without the session and cookie
        // middleware of Laravel's "web" group.
        then: function (): void {
            // Uploaded photos need neither the site's redirects nor its page cache.
            Route::get('/media/{path}', MediaController::class)->where('path', 'gallery/[A-Za-z0-9]+\.(?:jpg|jpeg|png|webp)');
            // Search engine files: no slash, no cache, no session.
            Route::get('/robots.txt', [SeoController::class, 'robots']);
            Route::get('/sitemap.xml', [SeoController::class, 'sitemap']);
            // WordPress's own sitemap addresses redirected here; search engines may still ask for them.
            foreach (['/sitemap_index.xml', '/wp-sitemap.xml'] as $oldSitemap) {
                Route::get($oldSitemap, fn () => new RedirectResponse('/sitemap.xml', 301));
            }
            // The app manifest names the icons; it is served here so its type is right on any host.
            Route::get('/site.webmanifest', [SeoController::class, 'manifest']);
            Route::middleware('site')->group(__DIR__.'/../routes/site.php');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // The app is only reachable through Render's proxy, which ends HTTPS.
        // Trust it for the visitor's address and for HTTPS, never for the host
        // name: a forged one would end up in pages that are cached for everyone.
        $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);

        $middleware->prepend(CanonicalHost::class);
        $middleware->append(NoIndex::class);
        $middleware->append(SecurityHeaders::class);

        $middleware->group('site', [
            AddTrailingSlash::class,
            RejectCrossSitePosts::class,
            SubstituteBindings::class,
            CachePublicPage::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
