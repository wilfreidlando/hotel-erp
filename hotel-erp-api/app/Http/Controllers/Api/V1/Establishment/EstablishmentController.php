<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Establishment;

use App\Domain\Establishment\Actions\AddHotelToGroupAction;
use App\Domain\Establishment\Actions\AddHotelToGroupInput;
use App\Domain\Establishment\Actions\CreateEstablishmentAction;
use App\Domain\Establishment\Actions\Inputs\CreateEstablishmentInput;
use App\Domain\Establishment\Actions\Inputs\UpdateEstablishmentInput;
use App\Domain\Establishment\Actions\UpdateEstablishmentAction;
use App\Domain\Establishment\Models\Establishment;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\CreateEstablishmentRequest;
use App\Http\Requests\Api\V1\Establishment\UpdateEstablishmentRequest;
use App\Http\Resources\EstablishmentResource;
use App\Http\Resources\Subscription\SubscriptionResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Support\Facades\Gate;

/**
 * Establishments API — Module 1 CRUD.
 *
 * Thin wrappers. All business logic delegated to the Actions.
 * Pattern: FormRequest → DTO → Action → Resource.
 */
final class EstablishmentController extends Controller
{
public function index(Request $request): JsonResponse
    {
        // Faille cross-tenant corrigée le 21 août 2026 (audit sécurité
        // portail groupe) : cette route ne vit QUE sous `group.context`
        // (routes/api.group.php) — elle ne filtrait par
        // `current_group_id` que si un `group_id` était explicitement
        // passé en query string ; sans lui, la requête retournait les
        // établissements de TOUS les groupes de la plateforme. On
        // filtre désormais TOUJOURS sur le contexte résolu par le
        // middleware, jamais sur une valeur fournie par le client —
        // même correctif que celui déjà appliqué à `addHotel()`
        // ci-dessous (GR-É12).
        $groupId = $request->attributes->get('current_group_id');

        Gate::authorize('viewAny', [Establishment::class, $groupId]);

        $query = Establishment::query()
            ->with(['brand', 'group'])
            ->where('group_id', $groupId)
            ->when($request->query('brand_id'), fn ($q, $bid) => $q->where('brand_id', $bid))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('country_code'), fn ($q, $c) => $q->where('country_code', $c))
            ->orderBy('name');

        return EstablishmentResource::collection($query->cursorPaginate(50))->response();
    }

    public function show(Request $request, string $id): JsonResponse
    {
        // Même correctif que `index()` : l'établissement doit
        // appartenir au groupe du contexte courant, sinon 404 (jamais
        // 403 — on ne confirme pas l'existence d'un établissement
        // d'un autre groupe).
        $groupId = $request->attributes->get('current_group_id');

        $establishment = Establishment::with(['brand', 'group', 'departments'])
            ->withCount(['departments', 'terminals', 'members'])
            ->where('group_id', $groupId)
            ->findOrFail($id);

        Gate::authorize('view', $establishment);

        return (new EstablishmentResource($establishment))->response();
    }

    public function store(CreateEstablishmentRequest $request, CreateEstablishmentAction $action): JsonResponse
    {
        // Corrigé le 21 août 2026 : la policy exigeait `isPlatformAdmin()`
        // — réservé au staff éditeur, jamais vrai pour un responsable
        // de groupe réel, qui recevait donc systématiquement un 403 sur
        // le bouton « Ajouter ». On autorise désormais contre le
        // contexte groupe résolu par le middleware (`current_group_id`),
        // avec la permission catalogue `group.establishment.create`.
        //
        // Note : ce chemin (`POST /group/establishments`) n'est PAS le
        // chemin fonctionnel recommandé — voir `addHotel()` ci-dessous,
        // qui vérifie en plus le quota d'établissements de la
        // souscription (GR-3, GR-4, M7-3, M7-13). Il reste exposé et
        // doit donc être correctement gardé.
        $groupId = $request->attributes->get('current_group_id');

        Gate::authorize('create', [Establishment::class, $groupId]);

        $input = CreateEstablishmentInput::fromRequest($request);
        $establishment = $action->execute($input);

        return (new EstablishmentResource($establishment))->response()->setStatusCode(201);
    }

    /**
     * POST /api/v1/establishments/add-hotel
     *
     * Chain-friendly endpoint: adds a new hotel to the caller's
     * group and auto-provisions a trial subscription for it.
     * Used by `/onboarding` and the `+ Ajouter un hôtel` button
     * on `/establishments`.
     *
     * Response: 201 with `{ data: { establishment, subscription,
     * plan }, meta: { group_id, plan_code, trial_ends_at } }`.
     *
     * Failure modes:
     *   - 403 — caller is not a group_admin on the target group
     *   - 422 — payload validation failed
     *   - 402 — `PlanLimitReachedException` (group has exhausted
     *     the current plan's `included_establishments`)
     */
    public function addHotel(
        \App\Http\Requests\Api\V1\Establishment\AddHotelToGroupRequest $request,
        AddHotelToGroupAction $action,
    ): JsonResponse {
        $user = $request->user();
        $data = $request->validated();

        // Le groupe ciblé est TOUJOURS celui du contexte de la requête
        // (posé par le middleware `group.context`, cf.
        // `EnsureGroupContext`) — jamais un identifiant fourni par le
        // client. Corrigé le 21 août 2026 (GR-É12) : lire `group_id`
        // depuis le payload permettait à un responsable de groupe
        // authentifié de viser le groupe d'un tiers.
        $groupId = (string) $request->attributes->get('current_group_id');

        $result = $action->execute(new AddHotelToGroupInput(
            group_id: $groupId,
            name: $data['name'],
            legal_name: $data['legal_name'] ?? null,
            tax_id: $data['tax_id'] ?? null,
            country_code: $data['country_code'],
            currency: $data['currency'],
            timezone: $data['timezone'] ?? null,
            star_rating: $data['star_rating'] ?? null,
            category: $data['category'] ?? null,
            brand_id: $data['brand_id'] ?? null,
            address: $data['address'] ?? null,
            coordinates: $data['coordinates'] ?? null,
            check_in_time: $data['check_in_time'] ?? null,
            check_out_time: $data['check_out_time'] ?? null,
            settings: $data['settings'] ?? null,
            preferred_plan_code: $data['plan_code'] ?? null,
            actor_id: (string) $user->getAuthIdentifier(),
        ));

        return response()->json([
            'data' => [
                'establishment' => (new EstablishmentResource($result->establishment))->resolve($request),
                'subscription' => (new SubscriptionResource($result->subscription))->resolve($request),
                'plan' => [
                    'id' => $result->plan->id,
                    'code' => $result->plan->code,
                    'name' => $result->plan->name,
                    'trial_days' => $result->plan->trial_days,
                    'included_establishments' => $result->plan->included_establishments,
                ],
            ],
            'meta' => [
                'request_id' => $request->headers->get(
                    'X-Request-Id',
                    (string) \Illuminate\Support\Str::ulid()
                ),
                'group_id' => $result->group->id,
                'plan_code' => $result->plan->code,
                'trial_ends_at' => $result->subscription->trial_ends_at?->toIso8601String(),
            ],
        ], 201);
    }

    public function update(UpdateEstablishmentRequest $request, string $id, UpdateEstablishmentAction $action): JsonResponse
    {
        // Même correctif que `show()` : jamais d'établissement d'un
        // autre groupe atteignable, même en connaissant son id.
        $groupId = $request->attributes->get('current_group_id');
        $establishment = Establishment::where('group_id', $groupId)->findOrFail($id);

        Gate::authorize('update', $establishment);

        $input = UpdateEstablishmentInput::fromRequest($request);
        $updated = $action->execute($establishment, $input);

        return (new EstablishmentResource($updated))->response();
    }

    public function destroy(Request $request, string $id): JsonResponse
    {
        $groupId = $request->attributes->get('current_group_id');
        $establishment = Establishment::where('group_id', $groupId)->findOrFail($id);

        Gate::authorize('delete', $establishment);

        $establishment->delete();

        return response()->json(null, 204);
    }
}
