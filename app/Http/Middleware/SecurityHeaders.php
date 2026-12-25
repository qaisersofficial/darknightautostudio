<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Security headers on every response.
 *
 * Public pages get a strict content policy: the site's own files, plus the one
 * inline script that marks the page as script-enabled (allowed by its hash),
 * and a frame only from Google Maps, which loads when a visitor presses its
 * button. The studio's pictures and videos come from the site's own address. The staff area (Filament and Livewire) needs inline and
 * evaluated scripts, so it gets a looser one.
 */
class SecurityHeaders
{
    /** Lets the stylesheet hide things only when the script can show them again. */
    public const JS_FLAG_SCRIPT = "document.documentElement.classList.add('js')";

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $headers = $response->headers;

        $headers->set('Content-Security-Policy', $this->isStaffArea($request) ? $this->staffPolicy() : $this->publicPolicy());
        $headers->set('X-Content-Type-Options', 'nosniff');
        // The staff pages ask for DENY, and private pages for "no-referrer"; keep those.
        if (! $headers->has('X-Frame-Options')) {
            $headers->set('X-Frame-Options', 'SAMEORIGIN');
        }
        if (! $headers->has('Referrer-Policy')) {
            $headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        }
        $headers->set('Permissions-Policy', 'accelerometer=(), camera=(), geolocation=(), gyroscope=(), magnetometer=(), microphone=(), payment=(), usb=(), interest-cohort=()');

        // Only over HTTPS, where browsers would accept it anyway. No
        // includeSubDomains: the studio's mail and other hosts share the domain.
        if ($request->isSecure()) {
            $headers->set('Strict-Transport-Security', 'max-age=31536000');
        }

        return $response;
    }

    private function isStaffArea(Request $request): bool
    {
        return $request->is('admin', 'admin/*', 'livewire', 'livewire/*', 'livewire-*', 'livewire-*/*');
    }

    private function publicPolicy(): string
    {
        $hash = base64_encode(hash('sha256', self::JS_FLAG_SCRIPT, true));

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'sha256-{$hash}'",
            "style-src 'self'",
            // Only the blog's photos (from Unsplash) still come from elsewhere; the studio's own do not.
            "img-src 'self' data: https:",
            "media-src 'self'",
            "font-src 'self'",
            "connect-src 'self'",
            'frame-src https://www.google.com',
            "form-action 'self'",
            "frame-ancestors 'self'",
            "base-uri 'self'",
            "object-src 'none'",
        ]);
    }

    private function staffPolicy(): string
    {
        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'unsafe-inline' 'unsafe-eval'",
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: blob: https:",
            "font-src 'self' data:",
            "connect-src 'self' blob: data:",
            "worker-src 'self' blob:",
            "form-action 'self'",
            "frame-ancestors 'self'",
            "base-uri 'self'",
            "object-src 'none'",
        ]);
    }
}
