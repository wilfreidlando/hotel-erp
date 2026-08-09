<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Identity\Models\User;
use App\Domain\Integration\Models\Integration;
use App\Domain\Integration\Models\IntegrationConfig;
use App\Domain\Integration\Models\IntegrationStatus;
use App\Domain\Integration\Models\IntegrationType;
use App\Domain\Integration\Models\IntegrationIncident;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

/**
 * @group integration
 */
describe('Integration API', function (): void {
    beforeEach(function (): void {
        $this->refreshDatabase();

        $this->user = User::factory()->create();
        $this->establishment = Establishment::factory()->create();
        $this->user->establishments()->attach($this->establishment->id, [
            'role' => 'admin',
            'active' => true,
        ]);
    });

    describe('GET /api/v1/establishment/integrations', function (): void {
        it('returns 401 for unauthenticated requests', function (): void {
            $response = getJson('/api/v1/establishment/integrations');
            $response->assertStatus(401);
        });

        it('returns empty list for establishment with no integrations', function (): void {
            Sanctum::actingAs($this->user);

            $response = getJson('/api/v1/establishment/integrations');

            $response->assertStatus(200)
                ->assertJsonPath('data', []);
        });

        it('returns integrations filtered by type', function (): void {
            Sanctum::actingAs($this->user);

            Integration::factory()
                ->count(3)
                ->create(['establishment_id' => $this->establishment->id]);
            Integration::factory()
                ->stripe()
                ->create(['establishment_id' => $this->establishment->id]);

            $response = getJson('/api/v1/establishment/integrations?type=payment_stripe');

            $response->assertStatus(200);
            $data = $response->json('data');
            expect(count($data))->toBe(1)
                ->and($data[0]['type'])->toBe('payment_stripe');
        });

        it('returns integrations filtered by status', function (): void {
            Sanctum::actingAs($this->user);

            Integration::factory()->count(2)->create([
                'establishment_id' => $this->establishment->id,
                'status' => IntegrationStatus::ACTIVE,
            ]);
            Integration::factory()->create([
                'establishment_id' => $this->establishment->id,
                'status' => IntegrationStatus::FAILED,
            ]);

            $response = getJson('/api/v1/establishment/integrations?status=active');

            $response->assertStatus(200);
            $data = $response->json('data');
            expect(count($data))->toBe(2);
        });
    });

    describe('POST /api/v1/establishment/integrations', function (): void {
        it('registers a new integration', function (): void {
            Sanctum::actingAs($this->user);

            $payload = [
                'name' => 'Stripe Production',
                'type' => 'payment_stripe',
                'description' => 'Stripe gateway for online payments',
                'credentials' => [
                    'secret_key' => 'sk_test_123',
                ],
                'options' => [
                    'mode' => 'test',
                ],
            ];

            $response = postJson('/api/v1/establishment/integrations', $payload);

            $response->assertStatus(201)
                ->assertJsonPath('data.name', 'Stripe Production')
                ->assertJsonPath('data.type', 'payment_stripe');
        });

        it('validates required name and type', function (): void {
            Sanctum::actingAs($this->user);

            $response = postJson('/api/v1/establishment/integrations', []);

            $response->assertStatus(422)
                ->assertJsonValidationErrors(['name', 'type']);
        });

        it('validates enum for type', function (): void {
            Sanctum::actingAs($this->user);

            $response = postJson('/api/v1/establishment/integrations', [
                'name' => 'Test',
                'type' => 'invalid_type',
            ]);

            $response->assertStatus(422)
                ->assertJsonValidationErrors(['type']);
        });

        it('does not expose raw credentials in response', function (): void {
            Sanctum::actingAs($this->user);

            $payload = [
                'name' => 'Salto KS',
                'type' => 'smartlock_salto',
                'credentials' => [
                    'api_key' => 'sk_live_super_secret_key',
                ],
            ];

            $response = postJson('/api/v1/establishment/integrations', $payload);

            $response->assertStatus(201);
            $json = $response->json();

            // Credentials should never appear in plain text
            expect(json_encode($json))->not->toContain('sk_live_super_secret_key');
        });
    });

    describe('GET /api/v1/establishment/integrations/{id}', function (): void {
        it('returns integration detail with masked config', function (): void {
            Sanctum::actingAs($this->user);

            $integration = Integration::factory()->active()->create([
                'establishment_id' => $this->establishment->id,
                'type' => IntegrationType::PAYMENT_STRIPE,
            ]);
            IntegrationConfig::factory()->forIntegration($integration)->create();

            $response = getJson('/api/v1/establishment/integrations/' . $integration->id);

            $response->assertStatus(200)
                ->assertJsonPath('data.id', $integration->id)
                ->assertJsonPath('data.has_config', true)
                ->assertJsonStructure([
                    'data' => [
                        'id',
                        'type',
                        'type_label',
                        'status',
                        'name',
                        'config' => ['masked_credentials', 'options'],
                    ],
                ]);
        });

        it('returns 404 for non-existent integration', function (): void {
            Sanctum::actingAs($this->user);

            $response = getJson('/api/v1/establishment/integrations/00000000-0000-0000-0000-000000000000');

            $response->assertStatus(404);
        });
    });

    describe('DELETE /api/v1/establishment/integrations/{id}', function (): void {
        it('deactivates an integration', function (): void {
            Sanctum::actingAs($this->user);

            $integration = Integration::factory()->active()->create([
                'establishment_id' => $this->establishment->id,
            ]);

            $response = deleteJson('/api/v1/establishment/integrations/' . $integration->id, [
                'reason' => 'manual',
            ]);

            $response->assertStatus(200)
                ->assertJsonPath('data.status', 'disabled');
        });
    });

    describe('POST /api/v1/establishment/integrations/{id}/test', function (): void {
        it('returns connection test result without 500', function (): void {
            Sanctum::actingAs($this->user);

            $integration = Integration::factory()->active()->create([
                'establishment_id' => $this->establishment->id,
            ]);
            IntegrationConfig::factory()->forIntegration($integration)->create();

            $response = postJson('/api/v1/establishment/integrations/' . $integration->id . '/test');

            // Either success or failure is acceptable — no 500
            $response->assertStatus(200)
                ->assertJsonStructure([
                    'data' => ['integration_id', 'success', 'message'],
                ]);
        });

        it('returns failure when integration has no config', function (): void {
            Sanctum::actingAs($this->user);

            $integration = Integration::factory()->create([
                'establishment_id' => $this->establishment->id,
            ]);

            $response = postJson('/api/v1/establishment/integrations/' . $integration->id . '/test');

            $response->assertStatus(200)
                ->assertJsonPath('data.success', false)
                ->assertJsonPath('data.message', 'Integration has no credentials configured.');
        });
    });

    describe('GET /api/v1/establishment/integrations/{id}/incidents', function (): void {
        it('returns incident log for the integration', function (): void {
            Sanctum::actingAs($this->user);

            $integration = Integration::factory()->create([
                'establishment_id' => $this->establishment->id,
            ]);
            // Unrelated integrations
            Integration::factory()->count(2)->create();

            $incident = IntegrationIncident::factory()->create([
                'integration_id' => $integration->id,
                'establishment_id' => $this->establishment->id,
            ]);

            $response = getJson('/api/v1/establishment/integrations/' . $integration->id . '/incidents');

            $response->assertStatus(200);
            $data = $response->json('data');
            expect(count($data))->toBe(1)
                ->and($data[0]['id'])->toBe($incident->id);
        });
    });
});
