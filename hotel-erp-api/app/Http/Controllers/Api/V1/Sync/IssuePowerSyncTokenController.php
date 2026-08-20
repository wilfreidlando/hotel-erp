<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Sync;

use App\Domain\Establishment\Models\UserEstablishment;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Sync\IssuePowerSyncTokenRequest;
use App\Support\Tenancy\Contracts\TenancyContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;

/**
 * POST /api/v1/sync/token
 *
 * Issues a short-lived JWT that the PowerSync web client can present
 * to the PowerSync service to open a sync stream. The JWT carries
 * the establishment_id (and optionally the terminal_id) so the
 * PowerSync bucket definitions can scope rows per-tenant.
 *
 * The endpoint sits behind `auth:sanctum` — only an already-logged-in
 * user (back-office or terminal) can mint a PowerSync token. This
 * keeps the sync service's trust boundary tight: the only way in
 * is to authenticate against our API first.
 *
 * Signing: HS256 with the secret in `config('powersync.jwt_secret')`.
 * We avoid requiring `firebase/php-jwt` at runtime by doing the
 * JWT construction inline with `hash_hmac` + `base64url_encode`.
 * That keeps the endpoint self-contained and prevents a missing
 * Composer dependency from breaking the sync bootstrap.
 */
final class IssuePowerSyncTokenController extends Controller
{
    public function issue(IssuePowerSyncTokenRequest $request, TenancyContext $tenancy): JsonResponse
    {
        $user = $request->user();
        if ($user === null) {
            // Belt-and-suspenders — the route is already behind
            // auth:sanctum, so this branch should be unreachable.
            abort(401, 'Unauthenticated.');
        }

        // Resolve the establishment: prefer the one already bound to
        // the request (set by ScopeToCurrentEstablishment), fall
        // back to the user's first active membership.
        $establishmentId = $tenancy->currentEstablishmentId();
        if ($establishmentId === null) {
            $pivot = UserEstablishment::query()
                ->where('user_id', $user->getAuthIdentifier())
                ->where('active', true)
                ->whereNull('left_at')
                ->orderBy('created_at')
                ->first();
            $establishmentId = $pivot?->establishment_id;
        }

        if ($establishmentId === null) {
            // The user has no establishment access — a sync stream
            // is meaningless.
            abort(403, 'No establishment bound to the current user.');
        }

        $terminalId = $request->headers->get('X-Terminal-Id');

        $now = Carbon::now()->timestamp;
        $ttl = (int) config('powersync.jwt_ttl_seconds', 3600);

        $payload = [
            'sub' => (string) $user->getAuthIdentifier(),
            'aud' => (string) config('powersync.audience', 'powersync'),
            'iss' => (string) config('app.url'),
            'iat' => $now,
            'nbf' => $now,
            'exp' => $now + $ttl,
            'establishment_id' => $establishmentId,
        ];
        if ($terminalId !== null && $terminalId !== '') {
            $payload['terminal_id'] = $terminalId;
        }

        $secret = (string) config('powersync.jwt_secret');
        if ($secret === '') {
            Log::error('IssuePowerSyncTokenController: POWERSYNC_JWT_SECRET is not set.');
            abort(500, 'PowerSync signing key is not configured.');
        }

        $token = self::signHs256($payload, $secret);

        return response()->json([
            'data' => [
                'token' => $token,
                'expires_at' => Carbon::now()->addSeconds($ttl)->toIso8601String(),
                'establishment_id' => $establishmentId,
                'audience' => $payload['aud'],
            ],
        ]);
    }

    /**
     * Build a compact JWS (HS256) without a third-party library.
     *
     * The shape follows RFC 7519: `header.payload.signature`, both
     * header and payload JSON-Web-Token base64url-encoded, signature
     * = HMAC-SHA256 of the `header.payload` string.
     *
     * @param  array<string, mixed>  $payload
     */
    private static function signHs256(array $payload, string $secret): string
    {
        // `kid` doit matcher la clé statique déclarée dans le
        // `client_auth.jwks.keys[].kid` du service PowerSync — sans lui,
        // la vérification JWKS échoue silencieusement dès qu'il y a plus
        // d'une clé déclarée (ADR-0047, câblage infra du 18 août 2026).
        $header = ['typ' => 'JWT', 'alg' => 'HS256', 'kid' => 'hotel-erp-api-hs256'];
        $headerB64 = self::base64UrlEncode((string) json_encode($header, JSON_UNESCAPED_SLASHES));
        $payloadB64 = self::base64UrlEncode((string) json_encode($payload, JSON_UNESCAPED_SLASHES));
        $signingInput = $headerB64 . '.' . $payloadB64;
        $signature = hash_hmac('sha256', $signingInput, $secret, true);
        return $signingInput . '.' . self::base64UrlEncode($signature);
    }

    private static function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }
}
