<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Auth;

use App\Domain\Identity\Actions\LoginAction;
use App\Domain\Identity\Actions\Inputs\LoginInput;
use App\Domain\Identity\Enums\VendorRole;
use App\Domain\Identity\Models\User;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Identity\LoginRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Authentification du portail Plateforme (Super Admin).
 *
 * Source : ADR-0031 (Trois portails structurellement séparés) +
 * D-008 (accès éditeur limité au support tracé).
 *
 * Différences avec l'auth établissement :
 *   - accepte uniquement les comptes `is_platform_admin = true`
 *   - redirige vers le portail `/admin` après succès
 *   - le token Sanctum ne peut PAS être utilisé sur /api/v1/group/*
 *     ou /api/v1/establishment/* (séparation par middleware stack)
 *
 * Règle appliquée :
 *   - Un échec sur un portail ne doit pas confirmer l'existence
 *     d'un compte sur un autre portail (P9, D-008).
 */
final class PlatformAuthController extends Controller
{
    public function __construct(
        private readonly LoginAction $login,
    ) {}

    public function login(LoginRequest $request): JsonResponse
    {
        $payload = $request->validated();

        /** @var User|null $user */
        $user = User::query()->where('email', $payload['email'])->first();

        // Vérification précoce : doit être plateforme.
        if (! $user || ! $user->isPlatformAdmin()) {
            // Message volontairement générique — ne pas confirmer
            // l'existence du compte.
            throw ValidationException::withMessages([
                'email' => __('Identifiants invalides.'),
            ]);
        }

        $token = $this->login->execute(new LoginInput(
            email: $payload['email'],
            password: $payload['password'],
            device_name: $request->userAgent() ?? 'platform-portal',
            establishment_id: null,
            ip_address: $request->ip(),
            user_agent: $request->userAgent(),
        ));

        if (! isset($token['token'])) {
            throw ValidationException::withMessages([
                'email' => __('Identifiants invalides.'),
            ]);
        }

        return response()->json([
            'data' => [
                'token' => $token['token'],
                'portal' => 'platform',
                'user' => [
                    'id' => $user->id,
                    'email' => $user->email,
                    'is_platform_admin' => true,
                ],
            ],
            'meta' => [
                'redirect_to' => '/admin',
            ],
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        // Écart trouvé le 9 août 2026 (session parcours-portails) :
        // ce portail est stateless (Sanctum Bearer, pas de session
        // HTTP) — `Auth::guard('web')->logout()` +
        // `$request->session()` levait une exception (« Session
        // store not set on request ») et, avant même ça, ne
        // révoquait jamais le token. Le token restait valide
        // indéfiniment après déconnexion. Aligné sur le pattern
        // correct d'AuthController::logout() (établissement).
        // Voir M-EX-04 (backlog synthèse 8.5).
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['data' => ['logged_out' => true]]);
    }

    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        if (! $user->isPlatformAdmin()) {
            return response()->json([
                'data' => null,
                'errors' => [['code' => 'PLATFORM_ONLY', 'message' => 'Portail plateforme requis.']],
            ], 403);
        }

        return response()->json([
            'data' => [
                'id' => $user->id,
                'email' => $user->email,
                'portal' => 'platform',
            ],
        ]);
    }
}
