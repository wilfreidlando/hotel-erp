<?php

declare(strict_types=1);

use App\Domain\Identity\Exceptions\VendorStaffOperationException;
use App\Domain\Inventory\Exceptions\InsufficientStockException;
use App\Domain\Inventory\Exceptions\InventoryCountImmutabilityException;
use App\Domain\Inventory\Exceptions\StockItemNotFoundInWarehouseException;
use App\Domain\Inventory\Exceptions\StockTransferKindViolationException;
use App\Domain\Inventory\Exceptions\StockWarehouseNotConfiguredException;
use App\Domain\Purchasing\Exceptions\PurchaseOrderImmutableException;
use App\Domain\Purchasing\Exceptions\ThreeWayMatchFailedException;
use App\Domain\Subscription\Exceptions\PlanLimitReachedException;
use App\Domain\Support\Exceptions\ClosedTicketException;
use App\Domain\Support\Exceptions\InvalidStatusTransitionException;
use App\Http\Errors\ErrorCode;
use App\Http\Middleware\AddSecurityHeaders;
use App\Http\Middleware\EnsureEstablishmentActive;
use App\Http\Middleware\EnsureGroupContext;
use App\Http\Middleware\EnsurePlatformAdmin;
use App\Http\Middleware\EnsureTerminalActive;
use App\Http\Middleware\RequirePermission;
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
        // ADR-0031 — Trois portails structurellement séparés.
        // Chaque fichier de routes porte sa propre chaîne de
        // middleware (platform.admin / group.context / ScopeToCurrentEstablishment).
        // Aucun chemin transversal : un token émis sur l'un des
        // portails ne peut pas fonctionner sur un autre.
        api: [
            __DIR__.'/../routes/api.platform.php',
            __DIR__.'/../routes/api.group.php',
            __DIR__.'/../routes/api.establishment.php',
            __DIR__.'/../routes/api.php',
        ],
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        apiPrefix: 'api/v1',
    )
    // ADR-0036 — Laravel appelle lui-même `withEvents()` avec
    // `discover: true` si l'application ne le fait pas explicitement
    // (Illuminate\Foundation\Application::registerConfiguredProviders,
    // défaut Laravel 12). Ce scan automatique de `app/Listeners`
    // s'ajoutait à chaque enregistrement manuel de
    // `DomainServiceProvider::boot()` — tout listener du domaine
    // s'exécutait deux fois par événement (double écriture comptable,
    // double crédit fidélité, notifications en double…), trouvé en
    // vérification navigateur SA-É2. `DomainServiceProvider` reste
    // l'unique source de vérité du routage événementiel.
    ->withEvents(discover: false)
    ->withMiddleware(function (Middleware $middleware): void {
        // Corrigé le 21 août 2026 (blocage signalé en test navigateur
        // direct) : Laravel enregistre par défaut
        // `redirectGuestsTo(fn () => route('login'))` — cf.
        // `ApplicationBuilder::withMiddleware()`. Cette API est
        // 100% JSON, sans route nommée `login` : dès qu'une requête
        // authentifiée échoue (`auth:sanctum`) sans que le client
        // envoie explicitement `Accept: application/json` (curl brut,
        // `Authorization` mal formé, token expiré appelé sans en-tête
        // — cf. `Illuminate\Auth\Middleware\Authenticate::unauthenticated()`,
        // qui ne consulte `expectsJson()` qu'AVANT de construire la
        // redirection), le framework tente `route('login')`, qui
        // n'existe pas, et répond 500 `RouteNotFoundException` au
        // lieu d'un 401 propre. Reproduit et confirmé via
        // `storage/logs/laravel-*.log` (`Route [login] not defined.`,
        // pile dans `Authenticate->redirectTo()`, avant même d'
        // atteindre un contrôleur — indépendant de toute route
        // précise). On neutralise la redirection : jamais de
        // redirection web sur une API JSON-only, l'exception
        // `AuthenticationException` reste gérée proprement par le
        // handler `$exceptions->render()` plus bas (401, enveloppe
        // d'erreur stable).
        $middleware->redirectGuestsTo(fn () => null);

        // ADR-0047 — derrière le reverse proxy externe `nginx-proxy`,
        // sans quoi le schème détecté, l'URL générée et l'IP client
        // (audit, rate limiting) seraient faux. Sûr avec `*` ici car
        // aucun port n'est publié sur l'hôte : seul `nginx-proxy` peut
        // atteindre ce conteneur (cf. docs/operations/security.md).
        $middleware->trustProxies(
            at: '*',
            headers: Request::HEADER_X_FORWARDED_FOR
                | Request::HEADER_X_FORWARDED_HOST
                | Request::HEADER_X_FORWARDED_PORT
                | Request::HEADER_X_FORWARDED_PROTO,
        );

        // CORS for the front-end at localhost:3000 (and 3001 when
        // Next.js falls back to the next free port). The api group
        // is prepended so HandleCors runs on every API request,
        // including the preflight OPTIONS. The same allowed origins
        // are used by both the local dev workflow and the live
        // marketing site.
        $middleware->prepend(\Illuminate\Http\Middleware\HandleCors::class);

        // HOTFIX-CHECKLIST.md#c9 — security headers (CSP, HSTS,
        // X-Frame-Options, Permissions-Policy, Referrer-Policy).
        // Runs on EVERY response (including preflight OPTIONS) so
        // the headers are present in the audit report.
        $middleware->append(AddSecurityHeaders::class);

        // D-086 — Établit le contexte de requête (request ID pour
        // corrélation de logs, reset de TenancyContext entre
        // requêtes sous Octane). Doit tourner AVANT tous les
        // middlewares applicatifs pour que `request_id` soit
        // disponible dans les logs de chaque étape.
        $middleware->prepend(SetRequestContext::class);

        // ADR-0031 — Le ScopeToCurrentEstablishment n'est PLUS
        // appliqué globalement au groupe `api`. Chaque surface
        // (platform, group, establishment) déclare son propre
        // middleware, ce qui rend la frontière visible et
        // vérifiable mécaniquement.

        $middleware->alias([
            'tenant' => ScopeToCurrentEstablishment::class,
            'establishment.active' => EnsureEstablishmentActive::class,
            'terminal.active' => EnsureTerminalActive::class,
            // D-091 — alias `role` (CheckRole) et `subscription.active`
            // (EnsureSubscriptionActive) supprimés : ils étaient
            // déclarés mais jamais câblés (cf. audit 26/08 §C.2 — code
            // mort qui ment). `CheckRole` est de plus buggé (lit
            // `userRoles` sans filtre périmètre, cf. audit §C.2
            // finding #5). Si un besoin émerge plus tard, recréer
            // proprement (tester + câbler + documenter).
            'platform.admin' => EnsurePlatformAdmin::class,
            'group.context' => EnsureGroupContext::class,
            // SA-É13 : alias `vendor` (EnsureVendorRole) retiré — mort,
            // aucune route ne l'utilisait (recherche exhaustive) depuis
            // la migration de `routes/api.platform.php` vers
            // `require.permission:platform.*` (ADR-0037 §3.3).
            // ADR-0032 — moteur RBAC granulaire. Écrit avec la vague 0.9
            // mais jamais enregistré comme alias : jusqu'ici aucune route
            // ne pouvait le référencer, et l'application s'appuyait
            // uniquement sur des vérifications PermissionChecker faites
            // à la main dans chaque contrôleur RBAC. Restauré ici pour
            // les routes qui n'ont pas de contrôleur dédié (ex. tableau
            // de bord groupe) et pour rendre le périmètre vérifiable
            // au niveau de la route, pas seulement du contrôleur.
            'require.permission' => RequirePermission::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // ADR-0005 — single error envelope for every API error.
        // Never leak raw stack traces to clients in production.
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            if ($e instanceof PlanLimitReachedException) {
                return response()->json([
                    'data' => null,
                    'errors' => [[
                        'code' => ErrorCode::PLAN_LIMIT_REACHED->value,
                        'message' => $e->getMessage(),
                    ]],
                    'meta' => [
                        'request_id' => $request->headers->get(
                            'X-Request-Id',
                            (string) \Illuminate\Support\Str::ulid()
                        ),
                    ],
                ], Response::HTTP_PAYMENT_REQUIRED);
            }
            if ($e instanceof VendorStaffOperationException) {
                return response()->json([
                    'data' => null,
                    'errors' => [[
                        'code' => ErrorCode::VENDOR_STAFF_OPERATION_FAILED->value,
                        'message' => $e->getMessage(),
                    ]],
                    'meta' => [
                        'request_id' => $request->headers->get(
                            'X-Request-Id',
                            (string) \Illuminate\Support\Str::ulid()
                        ),
                    ],
                ], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            if ($e instanceof ClosedTicketException) {
                return response()->json([
                    'data' => null,
                    'errors' => [[
                        'code' => ErrorCode::SUPPORT_TICKET_CLOSED->value,
                        'message' => $e->getMessage(),
                    ]],
                    'meta' => [
                        'request_id' => $request->headers->get(
                            'X-Request-Id',
                            (string) \Illuminate\Support\Str::ulid()
                        ),
                    ],
                ], Response::HTTP_CONFLICT);
            }
            if ($e instanceof InvalidStatusTransitionException) {
                return response()->json([
                    'data' => null,
                    'errors' => [[
                        'code' => ErrorCode::SUPPORT_TICKET_INVALID_TRANSITION->value,
                        'message' => $e->getMessage(),
                    ]],
                    'meta' => [
                        'request_id' => $request->headers->get(
                            'X-Request-Id',
                            (string) \Illuminate\Support\Str::ulid()
                        ),
                    ],
                ], Response::HTTP_CONFLICT);
            }

            // Inventory + Purchasing + Folio + Reservation exceptions.
            // HOTFIX-CHECKLIST Sprint HF1 T13: added Folio, Room,
            // Reservation, POS line-transition mappings. Previously
            // these exceptions fell through to the INTERNAL_ERROR 500
            // fallback.
            $domainErrorMap = [
                InsufficientStockException::class => ErrorCode::INSUFFICIENT_STOCK,
                StockItemNotFoundInWarehouseException::class => ErrorCode::STOCK_ITEM_NOT_FOUND_IN_WAREHOUSE,
                StockWarehouseNotConfiguredException::class => ErrorCode::STOCK_WAREHOUSE_NOT_CONFIGURED,
                InventoryCountImmutabilityException::class => ErrorCode::INVENTORY_COUNT_IMMUTABLE,
                StockTransferKindViolationException::class => ErrorCode::STOCK_TRANSFER_KIND_VIOLATION,
                ThreeWayMatchFailedException::class => ErrorCode::THREE_WAY_MATCH_FAILED,
                PurchaseOrderImmutableException::class => ErrorCode::PURCHASE_ORDER_IMMUTABLE,
                // Folio
                \App\Domain\Folio\Exceptions\FolioNotBalancedException::class => ErrorCode::FOLIO_NOT_BALANCED,
                \App\Domain\Folio\Exceptions\FolioAlreadyClosedException::class => ErrorCode::FOLIO_ALREADY_CLOSED,
                // Room
                \App\Domain\Room\Exceptions\RoomNotAssignableException::class => ErrorCode::ROOM_NOT_ASSIGNABLE,
                // Chantier 24 — M2-É8
                \App\Domain\Room\Exceptions\NoAssignableReservationLineException::class => ErrorCode::ROOM_ASSIGNMENT_LINE_UNAVAILABLE,
                // Housekeeping — Chantier 24, M15-É7 (règle A10)
                \App\Domain\Housekeeping\Exceptions\SelfInspectionNotAllowedException::class => ErrorCode::HOUSEKEEPING_SELF_INSPECTION_FORBIDDEN,
                // Chantier 4 — Folio → facture
                \App\Domain\Reservation\Exceptions\UnimputedConsumptionException::class => ErrorCode::UNIMPUTED_CONSUMPTION,
                \App\Domain\Billing\Exceptions\InvoiceImmutableException::class => ErrorCode::INVOICE_IMMUTABLE,
                // Reservation
                \App\Domain\Reservation\Exceptions\GuaranteeRequiredException::class => ErrorCode::GUARANTEE_REQUIRED,
                \App\Domain\Reservation\Exceptions\GuaranteeTypeNotAllowedException::class => ErrorCode::GUARANTEE_TYPE_NOT_ALLOWED,
                \App\Domain\Reservation\Exceptions\ModificationNotAllowedException::class => ErrorCode::MODIFICATION_NOT_ALLOWED,
                \App\Domain\Billing\Exceptions\PaymentNotRefundableException::class => ErrorCode::PAYMENT_NOT_REFUNDABLE,
                \App\Domain\Billing\Exceptions\RefundMethodNotAllowedException::class => ErrorCode::REFUND_METHOD_NOT_ALLOWED,
                // ADR-0063 — M12-12 : compte débiteur au-delà de sa limite de crédit, sans dérogation tracée.
                \App\Domain\Billing\Exceptions\CreditLimitExceededException::class => ErrorCode::CREDIT_LIMIT_EXCEEDED,
                // ADR-0063 — GroupBookingPolicy.deposit_required_percent non satisfait à la création du groupe.
                \App\Domain\Reservation\Exceptions\GroupDepositRequiredException::class => ErrorCode::GROUP_DEPOSIT_REQUIRED,
                \App\Domain\Purchasing\Exceptions\WorkflowStepApprovalNotAuthorizedException::class => ErrorCode::WORKFLOW_STEP_APPROVAL_NOT_AUTHORIZED,
                \App\Domain\Reservation\Exceptions\InvalidReservationTransitionException::class => ErrorCode::INVALID_TRANSITION,
                // M9-27 — client en liste noire, sans dérogation managériale tracée.
                \App\Domain\Reservation\Exceptions\BlacklistedGuestException::class => ErrorCode::BLACKLISTED_GUEST,
                // Chantier 5, Lot 7 — `RESERVATION_UNAVAILABLE` (409)
                // existe dans `ErrorCode` depuis l'introduction de
                // `ReservationUnavailableException`, mais n'avait
                // jamais été raccordée ici : la revalidation de
                // disponibilité (M9-6/M9-7) et le rejet de transfert
                // vers une chambre indisponible (`TransferRoomAction`)
                // retombaient tous deux dans le 500 générique.
                \App\Domain\Reservation\Exceptions\ReservationUnavailableException::class => ErrorCode::RESERVATION_UNAVAILABLE,
                // POS
                \App\Domain\Pos\Exceptions\InvalidLineTransitionException::class => ErrorCode::POS_LINE_INVALID_TRANSITION,
                // Establishment (SA-É2 — validation/refus hors état pending_validation)
                \App\Domain\Establishment\Exceptions\InvalidEstablishmentValidationStateException::class => ErrorCode::INVALID_TRANSITION,
                // Chantier 16 — M1-7 (structure avant chambres)
                \App\Domain\Room\Exceptions\RoomWithoutStructureException::class => ErrorCode::ROOM_WITHOUT_STRUCTURE,
                // Chantier 16 — P1-6 (annulation + garantie obligatoires pour publier)
                \App\Domain\Rate\Exceptions\RatePlanMissingPoliciesException::class => ErrorCode::RATE_PLAN_MISSING_POLICIES,
                // Chantier 28 — M8-14/M8-15 (codes promo réellement appliqués)
                \App\Domain\Rate\Exceptions\InvalidPromoCodeException::class => ErrorCode::INVALID_PROMO_CODE,
                \App\Domain\Rate\Exceptions\PromoCodeFloorViolationException::class => ErrorCode::PROMO_CODE_BELOW_FLOOR,
            ];
            foreach ($domainErrorMap as $exceptionClass => $errorCode) {
                if ($e instanceof $exceptionClass) {
                    return response()->json([
                        'data' => null,
                        'errors' => [[
                            'code' => $errorCode->value,
                            'message' => $e->getMessage(),
                        ]],
                        'meta' => [
                            'request_id' => $request->headers->get(
                                'X-Request-Id',
                                (string) \Illuminate\Support\Str::ulid()
                            ),
                        ],
                    ], $errorCode->httpStatus());
                }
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

            // PermissionDeniedException → 403 with stable FORBIDDEN code.
            // Levée par les contrôleurs RBAC / middlewares quand
            // l'utilisateur n'a pas la permission granulaire requise.
            if ($e instanceof \App\Http\Exceptions\PermissionDeniedException) {
                return response()->json([
                    'data' => null,
                    'errors' => [[
                        'code' => ErrorCode::FORBIDDEN->value,
                        'message' => $e->getMessage(),
                    ]],
                    'meta' => [
                        'request_id' => $request->headers->get(
                            'X-Request-Id',
                            (string) \Illuminate\Support\Str::ulid()
                        ),
                    ],
                ], Response::HTTP_FORBIDDEN);
            }

            // Filet pour tout abort() (403/404/400/...) non explicitement
            // mappé ci-dessus. Sans lui, un abort(403, 'raison métier')
            // — c'est exactement le mécanisme qu'utilise
            // ScopeToCurrentEstablishment pour refuser un accès
            // inter-établissement — retombait dans le INTERNAL_ERROR 500
            // générique juste en dessous, masquant un refus
            // d'autorisation légitime derrière une erreur serveur.
            // Trouvé le 9 août 2026 en écrivant la preuve d'exécution de
            // la non-transitivité (chantier 7, V67).
            if ($e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface) {
                $code = match ($e->getStatusCode()) {
                    404 => ErrorCode::RESOURCE_NOT_FOUND,
                    422 => ErrorCode::VALIDATION_FAILED,
                    default => ErrorCode::FORBIDDEN,
                };

                return response()->json([
                    'data' => null,
                    'errors' => [[
                        'code' => $code->value,
                        'message' => $e->getMessage() !== '' ? $e->getMessage() : 'Requête refusée.',
                    ]],
                    'meta' => [
                        'request_id' => $request->headers->get(
                            'X-Request-Id',
                            (string) \Illuminate\Support\Str::ulid()
                        ),
                    ],
                ], $e->getStatusCode());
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
