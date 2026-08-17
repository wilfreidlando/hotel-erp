<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Domain\Establishment\Models\UserEstablishment;
use App\Domain\Identity\Models\User;
use App\Support\Tenancy\Contracts\TenancyContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Multi-tenant isolation middleware (ADR-0002).
 *
 * Resolves the current `establishment_id` for the request and binds
 * it to the request-scoped {@see TenancyContext} so the Eloquent
 * global scope + the PostgreSQL Row-Level Security policy enforce
 * isolation consistently.
 *
 * ─── Resolution strategy ───────────────────────────────────────────
 *
 *  1. STRATEGY 1 — HEADER (preferred for SaaS back-office):
 *     Read `X-Establishment-Id`. Validate it is a valid UUID. Then
 *     verify the authenticated user has an active `user_establishment`
 *     pivot row for that establishment. If yes, use it. If no, 403.
 *
 *  2. STRATEGY 2 — PIVOT FALLBACK (single-tenant users):
 *     If no header is sent, look up the user's active
 *     `user_establishment` rows.
 *       - exactly one  → use it
 *       - zero         → 403 (no access)
 *       - multiple     → 400 (ambiguous — ask the client to send the
 *                                  X-Establishment-Id header)
 *
 * On success the middleware:
 *   - sets `$request->attributes->set('current_establishment_id', $id)`
 *     for downstream code that reads the request attribute directly,
 *   - calls `TenancyContext::set(...)` so {@see \App\Support\Tenancy\BelongsToTenant}
 *     picks the value up on the next Eloquent query,
 *   - issues `SELECT set_config('app.current_establishment_id', ?, true)`
 *     on the Postgres connection so the RLS policies see the same value.
 *
 * PSR-15 / Laravel-12 compatible: signature
 *   `public function handle(Request $request, Closure $next): Response`.
 */
final class ScopeToCurrentEstablishment
{
    private const HEADER_NAME = 'X-Establishment-Id';

    private const REQUEST_ATTRIBUTE = 'current_establishment_id';

    private const UUID_REGEX = '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i';

    public function handle(Request $request, Closure $next): Response
    {
        /** @var TenancyContext $context */
        $context = app(TenancyContext::class);

        $user = $request->user();
        $establishmentId = $this->resolve($request, $user);

        // Always set the context — even with null establishment_id, so
        // the Eloquent global scope and any controller-level reads see
        // a consistent value. terminalId / userId are preserved from
        // whatever SetRequestContext or an earlier middleware put in.
        $context->set(
            establishmentId: $establishmentId,
            terminalId: $context->currentTerminalId(),
            userId: $context->currentUserId(),
        );

        if ($establishmentId !== null) {
            // Mirror the resolved value on the request for code paths
            // that prefer to read the attribute over the TenancyContext
            // (e.g. legacy controllers, audit log enrichment).
            $request->attributes->set(self::REQUEST_ATTRIBUTE, $establishmentId);

            // Push the same value into the Postgres session so the
            // RLS policies on every operational table see it.
            //
            // Écart trouvé le 9 août 2026 (session parcours-portails,
            // M-EX-11 — la conséquence la plus large de toute la
            // session) : `is_local = true` (le 3ᵉ argument de
            // `set_config`, comme `SET LOCAL`) ne survit qu'à la
            // TRANSACTION Postgres courante. Cette méthode ne tourne
            // dans aucune transaction explicite — en autocommit,
            // chaque requête Eloquent qui suit (celle du contrôleur,
            // dans `$next($request)`) est SA PROPRE transaction
            // implicite : la valeur pourtant "juste posée" ne
            // survivait pas jusqu'à la première requête utile, et
            // retombait qui plus est sur `''` (chaîne vide) plutôt
            // que sur l'état "non défini", faisant échouer tout
            // cast `current_setting(...)::uuid` rencontré ensuite
            // (reproduit en direct pendant cette session). C'est
            // très probablement la cause du plus gros des échecs
            // silencieux attribués jusqu'ici à d'autres causes sur
            // les routes établissement. `is_local = false` (SET de
            // session) : correct tant que la connexion PDO n'est
            // pas persistante entre requêtes (vérifié :
            // config/database.php ne définit aucun
            // PDO::ATTR_PERSISTENT pour `pgsql`).
            \DB::statement(
                "SELECT set_config('app.current_establishment_id', ?, false)",
                [$establishmentId]
            );
        }

        return $next($request);
    }

    /**
     * Resolve the establishment_id for the current request.
     *
     * Returns a non-empty UUID string on success. Aborts the request
     * with the appropriate HTTP status code on any failure mode
     * (invalid header, no access, ambiguous pivot, …).
     *
     * Returns null when no user is on the request — this is the
     * expected case for the globally-appended middleware order, where
     * ScopeToCurrentEstablishment runs BEFORE `auth:sanctum`. In that
     * configuration we cannot resolve anything yet; the
     * authentication middleware that follows will 401 protected
     * routes and public routes will simply continue with a null
     * tenant context (the {@see \App\Support\Tenancy\TenantScope} and
     * the Postgres RLS policies fail closed on null context).
     */
    private function resolve(Request $request, mixed $user): ?string
    {
        if (! $user instanceof User) {
            return null;
        }

        $rawHeader = $request->headers->get(self::HEADER_NAME);

        if ($rawHeader !== null && $rawHeader !== '') {
            return $this->resolveFromHeader($rawHeader, $user);
        }

        return $this->resolveFromPivot($user);
    }

    /**
     * Strategy 1 — header-based resolution.
     *
     * Validates the header is a well-formed UUID, then confirms the
     * user has an active membership on that establishment.
     *
     * D-045 (11 août 2026) : le bypass `is_platform_admin` qui vivait
     * ici a été retiré. L'éditeur n'a plus aucun mécanisme d'accès à
     * l'exploitation d'un établissement, encadré ou non — même un
     * compte plateforme doit détenir une ligne `user_establishment`
     * active pour lire ou écrire sur un établissement, exactement
     * comme n'importe quel autre utilisateur. Si un établissement a
     * besoin d'aide, c'est lui qui crée un compte temporaire et en
     * transmet les accès — voir D-045.
     */
    private function resolveFromHeader(string $header, User $user): string
    {
        $candidate = trim($header);

        if ($candidate === '' || ! self::isValidUuid($candidate)) {
            abort(400, 'Invalid X-Establishment-Id header — must be a valid UUID.');
        }

        // Écart trouvé le 9 août 2026 (session parcours-portails,
        // M-EX-10 — même famille que M-EX-05/06/08 côté groupe) :
        // à ce stade, aucun `current_establishment_id` de session
        // n'est encore posé — c'est justement ce que cette méthode
        // doit résoudre. Sans bypass, la RLS sur `user_establishment`
        // bloque la lecture du rattachement de l'utilisateur à
        // lui-même : `No establishment access for this user.` même
        // pour un utilisateur réellement rattaché. Un utilisateur
        // doit toujours pouvoir lire SES PROPRES rattachements.
        $hasAccess = \DB::transaction(function () use ($user, $candidate): bool {
            if (\DB::getDriverName() === 'pgsql') {
                \DB::statement("SET LOCAL app.bypass_rls = 'true'");
            }

            return UserEstablishment::query()
                ->where('user_id', $user->getKey())
                ->where('establishment_id', $candidate)
                ->where('active', true)
                ->whereNull('left_at')
                ->exists();
        });

        if (! $hasAccess) {
            abort(403, 'You do not have access to the requested establishment.');
        }

        return $candidate;
    }

    /**
     * Strategy 2 — pivot-fallback resolution.
     *
     * If the user has exactly one active membership we can infer
     * their establishment unambiguously. If they have several we
     * refuse to guess and ask the client to send the header.
     */
    private function resolveFromPivot(User $user): string
    {
        // Voir M-EX-10 ci-dessus — même bypass, même raison.
        $establishmentIds = \DB::transaction(function () use ($user): array {
            if (\DB::getDriverName() === 'pgsql') {
                \DB::statement("SET LOCAL app.bypass_rls = 'true'");
            }

            return UserEstablishment::query()
                ->where('user_id', $user->getKey())
                ->where('active', true)
                ->whereNull('left_at')
                ->pluck('establishment_id')
                ->all();
        });

        $count = count($establishmentIds);

        if ($count === 0) {
            abort(403, 'No establishment access for this user.');
        }

        if ($count > 1) {
            abort(400, 'Multiple establishments — please specify X-Establishment-Id header.');
        }

        $establishmentId = (string) $establishmentIds[0];

        if ($establishmentId === '') {
            abort(403, 'No establishment access for this user.');
        }

        return $establishmentId;
    }

    private static function isValidUuid(string $value): bool
    {
        return (bool) preg_match(self::UUID_REGEX, $value);
    }
}
