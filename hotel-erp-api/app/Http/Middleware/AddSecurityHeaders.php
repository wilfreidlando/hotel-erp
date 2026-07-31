<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * HOTFIX-CHECKLIST.md#c9 — Security headers.
 *
 * Adds the minimum HTTP response headers required for a SaaS PMS to
 * pass a security audit (OWASP Top 10 + CSP Level 2). Each header is
 * justified — never add a header "just in case" (some, like HSTS,
 * actively break HTTP-only dev environments).
 *
 * Headers applied:
 *   - X-Content-Type-Options: nosniff      → block MIME sniffing
 *   - X-Frame-Options: DENY               → block clickjacking
 *   - Referrer-Policy: strict-origin-when-cross-origin
 *   - Permissions-Policy: camera/mic/geolocation disabled
 *   - Strict-Transport-Security (HSTS)    → only in staging/production
 *   - Content-Security-Policy (CSP)       → restricts script/style sources
 *   - X-XSS-Protection: 0                 → legacy header, modern browsers
 *                                          ignore it; explicitly disable
 *                                          to avoid confusion in audits
 *
 * Stage-aware: HSTS is only sent in staging/production because it
 * would otherwise lock the browser to HTTPS on localhost.
 */
final class AddSecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Universal headers (dev + staging + production).
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('X-XSS-Protection', '0');
        $response->headers->set(
            'Permissions-Policy',
            'accelerometer=(), camera=(), geolocation=(), gyroscope=(), magnetometer=(), microphone=(), payment=(), usb=()',
        );

        // HSTS only in staging/production — see method docblock.
        if (app()->environment('staging', 'production')) {
            $response->headers->set(
                'Strict-Transport-Security',
                'max-age=63072000; includeSubDomains; preload',
            );
        }

        // CSP — relax in dev (Vite HMR, Tailwind dev tools) and tighten
        // in staging/production. We keep the same directives but allow
        // unsafe-inline / unsafe-eval for dev convenience.
        $environment = app()->environment();
        $scriptSrc = "'self'".($environment !== 'production' ? " 'unsafe-inline' 'unsafe-eval'" : '');
        $styleSrc = "'self'".($environment !== 'production' ? " 'unsafe-inline'" : '');
        $connectSrc = "'self' https://api.hotel-erp.com wss://reverb.hotel-erp.com"
            .($environment !== 'production' ? ' ws://localhost:* http://localhost:*' : '');

        $csp = sprintf(
            "default-src 'self'; script-src %s; style-src %s; img-src 'self' data: https: blob:; font-src 'self' data: https://fonts.gstatic.com; connect-src %s; frame-ancestors 'none'; form-action 'self'; base-uri 'self';",
            $scriptSrc,
            $styleSrc,
            $connectSrc,
        );
        $response->headers->set('Content-Security-Policy', $csp);

        return $response;
    }
}
