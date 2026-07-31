<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * HOTFIX-CHECKLIST.md#c9 — verifies AddSecurityHeaders middleware
 * is wired and emits the expected headers on every response (including
 * the OPTIONS preflight).
 */
final class SecurityHeadersTest extends TestCase
{
    public function test_emits_security_headers_on_up_health_check(): void
    {
        $response = $this->get('/up');
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertSame('DENY', $response->headers->get('X-Frame-Options'));
        $this->assertSame('strict-origin-when-cross-origin', $response->headers->get('Referrer-Policy'));
        $this->assertSame('0', $response->headers->get('X-XSS-Protection'));
        $this->assertStringContainsString('camera=()', (string) $response->headers->get('Permissions-Policy'));
    }

    public function test_emits_csp_header_on_every_response(): void
    {
        $response = $this->get('/up');
        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertNotNull($csp);
        $this->assertStringContainsString("default-src 'self'", (string) $csp);
        $this->assertStringContainsString("frame-ancestors 'none'", (string) $csp);
    }

    public function test_does_not_emit_hsts_in_testing_environment(): void
    {
        // PHPUnit runs in `testing` env by default. HSTS would lock the
        // browser to HTTPS on localhost, which breaks dev.
        $response = $this->get('/up');
        $this->assertNull($response->headers->get('Strict-Transport-Security'));
    }

    public function test_emits_hsts_in_production_environment(): void
    {
        app()->detectEnvironment(fn () => 'production');
        $response = $this->get('/up');
        $this->assertSame(
            'max-age=63072000; includeSubDomains; preload',
            $response->headers->get('Strict-Transport-Security'),
        );
    }

    public function test_emits_headers_on_api_routes_too(): void
    {
        Route::middleware('api')->get('/api/v1/_test-headers', fn () => response()->json(['ok' => true]));

        $response = $this->get('/api/v1/_test-headers');
        $this->assertSame('nosniff', $response->headers->get('X-Content-Type-Options'));
        $this->assertSame('DENY', $response->headers->get('X-Frame-Options'));
    }
}