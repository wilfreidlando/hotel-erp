<?php

declare(strict_types=1);

use App\Http\Errors\ErrorCode;
use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\CheckRole;
use App\Http\Middleware\EnsureEstablishmentActive;
use App\Http\Middleware\EnsurePlatformAdmin;
use App\Http\Middleware\EnsureTerminalActive;
use App\Http\Middleware\ScopeToCurrentEstablishment;
use App\Http\Middleware\SetRequestContext;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/*
|--------------------------------------------------------------------------
| Application bootstrap (Laravel 12)
|--------------------------------------------------------------------------
|
| Single source of truth for middleware ordering, exception → API mapping
| and console commands. Domain code lives in app/Domain — never here.
|
| Order matters (executed top-to-bottom on the request, bottom-up on
| the response):
|   1. `SetRequestContext` — correlates logs and resets any stale
|      tenancy between async jobs / Octane requests.
|   2. `ScopeToCurrentEstablishment` — binds the request-scoped
|      TenancyContext and pushes `app.current_establishment_id` into
|      PostgreSQL (drives RLS).
|
| Aliases (P0.3 — Room Category audit fix):
|   - `tenant`                     -> the global ScopeToCurrentEstablishment
|   - `establishment.active`       -> blocks requests from a suspended tenant
|   - `terminal.active`            -> blocks requests from a revoked terminal
|
*/

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'api/v1',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // `SetRequestContext` runs FIRST (global) so we get
        // structured logs and a clean per-request cycle (the context
        // service resets stale tenancy between async jobs / Octane
        // requests).
        $middleware->prepend(SetRequestContext::class);

        // ScopeToCurrentEstablishment needs the authenticated user to
        // resolve the establishment (header check + pivot fallback)
        // and therefore runs AFTER `auth:sanctum`. We add it to the
        // `api` middleware group (run by routes/api.php) right after
        // Laravel's own `SubstituteBindings` step so auth has resolved
        // before we look at `$request->user()`.
        $middleware->appendToGroup('api', ScopeToCurrentEstablishment::class);

        $middleware->alias([
            'tenant' => ScopeToCurrentEstablishment::class,
            'establishment.active' => EnsureEstablishmentActive::class,
            'terminal.active' => EnsureTerminalActive::class,
            'role' => CheckRole::class,
            'permission' => CheckPermission::class,
            'subscription.active' => \App\Http\Middleware\EnsureSubscriptionActive::class,
            'platform.admin' => EnsurePlatformAdmin::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // ADR-0005 — single error envelope for every API error.
        // Never leak raw stack traces to clients in production.
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            // ValidationException → 422 with field-level errors.
            if ($e instanceof \Illuminate\Validation\ValidationException) {
                return response()->json([
                    'data' => null,
                    'errors' => collect($e->errors())->map(
                        fn (array $msgs, string $field) => [
                            'code' => 'VALIDATION_FAILED',
                            'message' => $msgs[0] ?? 'Invalid value',
                            'field' => $field,
                        ]
                    )->values()->all(),
                    'meta' => [
                        'request_id' => $request->headers->get(
                            'X-Request-Id',
                            (string) \Illuminate\Support\Str::ulid()
                        ),
                    ],
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }

            // AuthenticationException → 401 with stable UNAUTHENTICATED code.
            // Covers: missing Authorization header, invalid/expired Sanctum
            // token, or any other unauthenticated access. We must render this
            // BEFORE the framework's default handler, otherwise it would try
            // to redirect to a `login` named route and crash with a 500
            // ("Route [login] not defined.") in an API context.
            if ($e instanceof \Illuminate\Auth\AuthenticationException
                || $e instanceof \Symfony\Component\Security\Core\Exception\AuthenticationException
                || $e instanceof \Symfony\Component\HttpKernel\Exception\UnauthorizedHttpException
            ) {
                return response()->json([
                    'data' => null,
                    'errors' => [[
                        'code' => ErrorCode::UNAUTHENTICATED->value,
                        'message' => $e->getMessage() !== '' ? $e->getMessage() : 'Unauthenticated.',
                    ]],
                    'meta' => [
                        'request_id' => $request->headers->get(
                            'X-Request-Id',
                            (string) \Illuminate\Support\Str::ulid()
                        ),
                    ],
                ], Response::HTTP_UNAUTHORIZED);
            }

            return response()->json([
                'data' => null,
                'errors' => [[
                    'code' => ErrorCode::INTERNAL_ERROR->value,
                    'message' => config('app.debug') ? $e->getMessage() : 'Une erreur est survenue.',
                ]],
                'meta' => [
                    'request_id' => $request->headers->get(
                        'X-Request-Id',
                        (string) \Illuminate\Support\Str::ulid()
                    ),
                ],
            ], Response::HTTP_INTERNAL_SERVER_ERROR);
        });
    })
    ->create();
