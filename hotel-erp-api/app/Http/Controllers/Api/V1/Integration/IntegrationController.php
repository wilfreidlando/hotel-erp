<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Integration;

use App\Domain\Integration\Actions\DeactivateIntegrationAction;
use App\Domain\Integration\Actions\Inputs\RegisterIntegrationInput;
use App\Domain\Integration\Actions\RegisterIntegrationAction;
use App\Domain\Integration\Actions\TestConnectionAction;
use App\Domain\Integration\Models\Integration;
use App\Domain\Integration\Models\IntegrationApiCredential;
use App\Domain\Integration\Models\IntegrationHealthCheck;
use App\Domain\Integration\Models\IntegrationIncident;
use App\Domain\Integration\Models\IntegrationWebhook;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Integration\CreateWebhookRequest;
use App\Http\Requests\Api\V1\Integration\RegisterIntegrationRequest;
use App\Http\Requests\Api\V1\Integration\SetCredentialRequest;
use App\Http\Requests\Api\V1\Integration\UpdateIntegrationRequest;
use App\Http\Resources\Integration\IntegrationDetailResource;
use App\Http\Resources\Integration\IntegrationIncidentResource;
use App\Http\Resources\Integration\IntegrationResource;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/**
 * Integrations API — Module 5.
 *
 * Thin wrappers only. Pattern: FormRequest → DTO → Action → Resource.
 */
final class IntegrationController extends Controller
{
/**
     * GET /api/v1/integrations
     *
     * Returns the catalogue of registered integrations for the current establishment.
     * Use ?type=payment_stripe to filter.
     */
    public function index(Request $request): JsonResponse
    {
        $query = Integration::query()
            ->with('config')
            ->when($request->query('type'), fn ($q, $t) => $q->where('type', $t))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->orderBy('name');

        return IntegrationResource::collection($query->cursorPaginate(50))->response();
    }

    /**
     * GET /api/v1/integrations/{id}
     *
     * Returns integration detail including masked credentials.
     */
    public function show(Integration $integration): JsonResponse
    {
        Gate::authorize('view', $integration);
        $integration->loadMissing('config');

        return (new IntegrationDetailResource($integration))->response();
    }

    /**
     * POST /api/v1/integrations
     *
     * Registers a new integration (or re-registers an existing one).
     */
    public function store(RegisterIntegrationRequest $request, RegisterIntegrationAction $action): JsonResponse
    {
        $input = RegisterIntegrationInput::fromRequest($request);

        $integration = $action->execute($input);
        $integration->loadMissing('config');

        return (new IntegrationDetailResource($integration))->response()->setStatusCode(201);
    }

    /**
     * PUT/PATCH /api/v1/integrations/{id}
     *
     * Updates the integration configuration.
     */
    public function update(UpdateIntegrationRequest $request, Integration $integration, RegisterIntegrationAction $action): JsonResponse
    {
        Gate::authorize('update', $integration);

        $data = $request->validated();

        $input = new RegisterIntegrationInput(
            name: $data['name'] ?? $integration->name,
            type: $integration->type->value,
            description: $data['description'] ?? $integration->description,
            endpoint_url: $data['endpoint_url'] ?? $integration->endpoint_url,
            credentials: $data['credentials'] ?? null,
            options: $data['options'] ?? null,
            metadata: $data['metadata'] ?? null,
        );

        // Override establishment_id to the existing one (no re-type allowed)
        $integration = $action->execute($input);
        $integration->loadMissing('config');

        return (new IntegrationDetailResource($integration))->response();
    }

    /**
     * DELETE /api/v1/integrations/{id}
     *
     * Deactivates (soft-disable) the integration.
     */
    public function destroy(Request $request, Integration $integration, DeactivateIntegrationAction $action): JsonResponse
    {
        Gate::authorize('delete', $integration);

        $reason = $request->string('reason', 'manual')->toString();
        $integration = $action->execute($integration, $reason);

        return response()->json(['data' => new IntegrationResource($integration)]);
    }

    /**
     * POST /api/v1/integrations/{id}/test
     *
     * Runs a connection test without persisting state.
     * Returns {success, message}.
     */
    public function test(Integration $integration, TestConnectionAction $action): JsonResponse
    {
        Gate::authorize('test', $integration);

        $result = $action->execute($integration);

        return response()->json([
            'data' => [
                'integration_id' => $integration->id,
                'success' => $result['success'],
                'message' => $result['message'],
            ],
        ]);
    }

    /**
     * GET /api/v1/integrations/{id}/incidents
     *
     * Returns the incident log for this integration.
     */
    public function incidents(Integration $integration): JsonResponse
    {
        Gate::authorize('view', $integration);

        $incidents = $integration->incidents()
            ->orderByDesc('occurred_at')
            ->cursorPaginate(50);

        return IntegrationIncidentResource::collection($incidents)->response();
    }

    // ─── Health checks (Vol.1 "déclenche une alerte et un mode dégradé") ─

    /**
     * GET /api/v1/integrations/{id}/health
     */
    public function health(Integration $integration): JsonResponse
    {
        Gate::authorize('view', $integration);

        $checks = $integration->healthChecks()
            ->orderByDesc('checked_at')
            ->limit(50)
            ->get();

        return response()->json(['data' => $checks]);
    }

    // ─── Credentials (encrypted at rest) ───────────────────────────────

    /**
     * PUT /api/v1/integrations/{id}/credentials/{key_name}
     */
    public function setCredential(SetCredentialRequest $request, Integration $integration, string $keyName): JsonResponse
    {
        Gate::authorize('update', $integration);

        $cred = IntegrationApiCredential::updateOrCreate(
            [
                'integration_id' => $integration->id,
                'establishment_id' => $integration->establishment_id,
                'key_name' => $keyName,
            ],
            [
                'value' => $request->validated('value'),
                'expires_at' => $request->validated('expires_at'),
                'last_rotated_at' => now(),
            ]
        );

        return response()->json(['data' => $cred->only(['id', 'key_name', 'expires_at', 'last_rotated_at'])]);
    }

    /**
     * DELETE /api/v1/integrations/{id}/credentials/{key_name}
     */
    public function deleteCredential(Integration $integration, string $keyName): JsonResponse
    {
        Gate::authorize('update', $integration);
        IntegrationApiCredential::where('integration_id', $integration->id)
            ->where('key_name', $keyName)
            ->delete();
        return response()->json(null, 204);
    }

    // ─── Webhooks (outbound) ─────────────────────────────────────────────

    /**
     * GET /api/v1/integrations/{id}/webhooks
     */
    public function listWebhooks(Integration $integration): JsonResponse
    {
        Gate::authorize('view', $integration);
        return response()->json(['data' => $integration->webhooks()->get()]);
    }

    /**
     * POST /api/v1/integrations/{id}/webhooks
     */
    public function createWebhook(CreateWebhookRequest $request, Integration $integration): JsonResponse
    {
        Gate::authorize('update', $integration);
        $data = $request->validated();
        $data['integration_id'] = $integration->id;
        $data['establishment_id'] = $integration->establishment_id;
        $data['secret'] = $data['secret'] ?? Str::random(48);
        $webhook = IntegrationWebhook::create($data);
        return response()->json(['data' => $webhook], 201);
    }

    /**
     * DELETE /api/v1/integrations/{id}/webhooks/{webhook_id}
     */
    public function deleteWebhook(Integration $integration, string $webhookId): JsonResponse
    {
        Gate::authorize('update', $integration);
        $webhook = IntegrationWebhook::where('id', $webhookId)
            ->where('integration_id', $integration->id)
            ->firstOrFail();
        $webhook->delete();
        return response()->json(null, 204);
    }
}
