<?php

declare(strict_types=1);

namespace Tests\Feature\Middleware;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\UserEstablishment;
use App\Domain\Identity\Models\User;
use App\Http\Middleware\ScopeToCurrentEstablishment;
use App\Support\Tenancy\Contracts\TenancyContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

/**
 * Feature tests for {@see ScopeToCurrentEstablishment} (P0 fix).
 *
 * The middleware is exercised through a direct `handle()` invocation
 * on a synthetic {@see Request} rather than via the HTTP kernel. This
 * isolates the resolution logic from the global middleware ordering,
 * the auth pipeline and the test route registration — the middleware
 * must not depend on any of these.
 *
 * Coverage (per the P0 spec):
 *   - No header, no pivot           → 403
 *   - No header, 1 pivot            → uses pivot's establishment_id
 *   - No header, multiple pivots    → 400
 *   - Header with valid UUID, access → set
 *   - Header with valid UUID, no access → 403
 *   - Header with invalid UUID      → 400
 */
final class ScopeToCurrentEstablishmentTest extends TestCase
{
    use RefreshDatabase;

    private const HEADER = 'X-Establishment-Id';

    private User $user;

    private TenancyContext $context;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->context = app(TenancyContext::class);
    }

    /**
     * Build a minimal authenticated request, optionally carrying an
     * X-Establishment-Id header. The user is injected through the
     * request's user resolver, which is exactly how Laravel's auth
     * middleware surfaces the authenticated principal.
     */
    private function makeRequest(?string $headerValue = null): Request
    {
        $request = Request::create('/api/_test/tenant-probe', 'GET');
        if ($headerValue !== null) {
            $request->headers->set(self::HEADER, $headerValue);
        }
        $request->setUserResolver(static fn (): User => $this->user);

        return $request;
    }

    /**
     * Drive the middleware once against a request, normalising both
     * the success path (200 from the inner closure) and the failure
     * path (HttpException → Response with the proper status code) so
     * the assertions stay declarative.
     */
    private function callMiddleware(Request $request): Response
    {
        /** @var ScopeToCurrentEstablishment $middleware */
        $middleware = app(ScopeToCurrentEstablishment::class);

        try {
            return $middleware->handle(
                $request,
                static fn (): Response => new Response('ok', 200)
            );
        } catch (HttpException $e) {
            return new Response($e->getMessage(), $e->getStatusCode());
        }
    }

    // ─── No header (pivot fallback) ──────────────────────────────────────

    #[Test]
    public function no_header_no_pivot_returns_403(): void
    {
        $response = $this->callMiddleware($this->makeRequest());

        $this->assertSame(403, $response->getStatusCode());
    }

    #[Test]
    public function no_header_with_single_pivot_uses_pivot(): void
    {
        $establishment = Establishment::factory()->create();
        UserEstablishment::factory()->create([
            'user_id' => $this->user->id,
            'establishment_id' => $establishment->id,
            'active' => true,
            'left_at' => null,
        ]);

        $response = $this->callMiddleware($this->makeRequest());

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(
            $establishment->id,
            $this->context->currentEstablishmentId()
        );
    }

    #[Test]
    public function no_header_with_multiple_pivots_returns_400(): void
    {
        $e1 = Establishment::factory()->create();
        $e2 = Establishment::factory()->create();
        UserEstablishment::factory()->create([
            'user_id' => $this->user->id,
            'establishment_id' => $e1->id,
            'active' => true,
            'left_at' => null,
        ]);
        UserEstablishment::factory()->create([
            'user_id' => $this->user->id,
            'establishment_id' => $e2->id,
            'active' => true,
            'left_at' => null,
        ]);

        $response = $this->callMiddleware($this->makeRequest());

        $this->assertSame(400, $response->getStatusCode());
    }

    // ─── Header (preferred strategy) ────────────────────────────────────

    #[Test]
    public function header_with_valid_uuid_user_has_access(): void
    {
        $establishment = Establishment::factory()->create();
        UserEstablishment::factory()->create([
            'user_id' => $this->user->id,
            'establishment_id' => $establishment->id,
            'active' => true,
            'left_at' => null,
        ]);

        $response = $this->callMiddleware($this->makeRequest($establishment->id));

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame(
            $establishment->id,
            $this->context->currentEstablishmentId()
        );
    }

    #[Test]
    public function header_with_valid_uuid_user_has_no_access_returns_403(): void
    {
        $establishment = Establishment::factory()->create();
        // No pivot created — the user has no access to this establishment.

        $response = $this->callMiddleware($this->makeRequest($establishment->id));

        $this->assertSame(403, $response->getStatusCode());
    }

    #[Test]
    public function header_with_invalid_uuid_returns_400(): void
    {
        $response = $this->callMiddleware($this->makeRequest('not-a-uuid'));

        $this->assertSame(400, $response->getStatusCode());
    }
}
