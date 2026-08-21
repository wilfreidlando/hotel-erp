<?php

declare(strict_types=1);

use App\Http\Controllers\Api\V1\Identity\AuthController;
use App\Http\Controllers\Api\V1\Subscription\PlanController;
use App\Http\Controllers\Api\V1\Subscription\SubscriptionController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/*
|--------------------------------------------------------------------------
| API Routes — /api/v1/*
|--------------------------------------------------------------------------
|
| Thin controllers only (max ~30 lines, no business logic). All business
| rules live in app/Domain/<Context>/Actions/. The FormRequest → DTO →
| Action → Resource pattern is mandatory.
|
| The middleware pipeline (auth, scope, throttle) is configured here, NOT
| in the controller. Keep controller bodies ≤ 5 lines.
|
|--------------------------------------------------------------------------
| Statut de ce fichier — 21 août 2026 (audit A2 + A3)
|--------------------------------------------------------------------------
|
| Vidage terminé (A2 + A3 supprimés). La séparation des trois portails
| (ADR-0031) est portée par :
|
|   - `routes/api.platform.php`     → /api/v1/platform/*      (éditeur)
|   - `routes/api.group.php`       → /api/v1/group/* + /api/v1/group/brands/*
|                                                       (siège client)
|   - `routes/api.establishment.php` → /api/v1/establishment/*
|                                                       (exploitation)
|
| Routes restantes dans ce fichier :
|   - /auth/*       (login, mfa, password reset, invitation accept)
|   - /health       (service discovery)
|   - /subscription/* (catalogue public + mutations platform.admin)
|
*/

// Public auth endpoints — outside the auth:sanctum group.
//
// D-024 (journal-decisions.md) : il n'existe aucune page d'inscription
// publique. Toute création de groupe procède d'une invitation valide,
// nominative, à durée limitée, révocable et à usage unique — jamais
// d'un formulaire ouvert. La route `POST auth/signup` a été retirée en
// conséquence (écart 1 de D-024, traité) ; le mécanisme d'invitation
// pour un prospect sans établissement de rattachement reste à
// reconstruire (écart 2, dépend de P-É1 — périmètre groupe absent).
Route::prefix('auth')->group(function (): void {
    // HOTFIX-CHECKLIST.md#c9 — login, password reset, MFA challenge
    // and invitation acceptance are throttled to prevent brute-force
    // and account enumeration. See AppServiceProvider::configureRateLimiters
    // for the policy (5/min login, 3/h password-reset, 5/min MFA,
    // 10/min invitation-accept).
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login');
    Route::post('mfa/challenge', [AuthController::class, 'mfaChallenge'])->middleware('throttle:mfa-challenge');
    Route::post('password/request-reset', [AuthController::class, 'requestPasswordReset'])->middleware('throttle:password-reset');
    Route::post('password/reset', [AuthController::class, 'resetPassword'])->middleware('throttle:password-reset');
    Route::post('invitations/accept', [AuthController::class, 'acceptInvitation'])->middleware('throttle:invitation-accept');
});

// Authenticated sub-routes for /auth/* (refresh/me/logout/mfa).
Route::middleware(['auth:sanctum'])->prefix('auth')->group(function (): void {
    Route::post('logout', [AuthController::class, 'logout']);
    Route::post('refresh', [AuthController::class, 'refresh']);
    Route::get('me', [AuthController::class, 'me']);
    Route::post('mfa/enable', [AuthController::class, 'enableMfa']);
    Route::post('mfa/verify-setup', [AuthController::class, 'verifyMfaSetup']);
    Route::delete('mfa', [AuthController::class, 'disableMfa']);
});

Route::get('/health', fn () => response()->json([
    'data' => ['status' => 'ok', 'service' => 'hotel-erp-api'],
    'meta' => [
        'request_id' => request()->headers->get('X-Request-Id', (string) Str::ulid()),
        'server_time' => now()->toIso8601String(),
    ],
]));

// ─── Module 7 — SaaS subscription (Vol.1 §Module 7) ───────────────
// Plan catalog (super admin only) — public for the listing so the
// onboarding wizard can show the offers.
Route::prefix('subscription')->group(function (): void {
    // Lecture publique — l'assistant d'inscription et la page tarifs
    // affichent le catalogue avant login (P-É1). Écart trouvé à
    // l'audit du 11 août 2026 : les mutations ci-dessous (créer,
    // modifier, supprimer un plan) vivaient dans **le même groupe de
    // routes non protégé**, sans `auth:sanctum` ni garde
    // `platform.admin` au niveau routeur — seule la validation
    // applicative de la FormRequest s'appliquait, aucune défense en
    // profondeur. Le commentaire d'origine (« super admin only »)
    // n'était donc pas appliqué par le routeur.
    Route::get('plans', [PlanController::class, 'index']);
    Route::get('plans/{id}', [PlanController::class, 'show']);

    Route::middleware(['auth:sanctum', 'platform.admin'])->group(function (): void {
        Route::post('plans', [PlanController::class, 'store']);
        Route::patch('plans/{id}', [PlanController::class, 'update']);
        Route::delete('plans/{id}', [PlanController::class, 'destroy']);
    });

    Route::middleware(['auth:sanctum'])->group(function (): void {
        Route::get('/', [SubscriptionController::class, 'show']);
    });

    // Mutations d'administration d'abonnement (souscrire, changer de
    // plan, suspendre, réactiver, résilier) — `super admin` uniquement.
    // M7-É11 (20 août 2026) : ce groupe de routes était jusqu'ici sous
    // `auth:sanctum` seul, sans `platform.admin`. N'importe quel
    // utilisateur authentifié — y compris un compte d'exploitation d'un
    // établissement — pouvait désigner un `subscription_id` dans le corps
    // et exécuter la mutation. Voir la fiche M07 pour le détail et la
    // preuve (Chantier 19).
    Route::middleware(['auth:sanctum', 'platform.admin'])->group(function (): void {
        Route::post('/', [SubscriptionController::class, 'subscribe']);
        Route::post('change-plan', [SubscriptionController::class, 'changePlan']);
        Route::post('suspend', [SubscriptionController::class, 'suspend']);
        Route::post('reactivate', [SubscriptionController::class, 'reactivate']);
        Route::post('cancel', [SubscriptionController::class, 'cancel']);
    });
});


