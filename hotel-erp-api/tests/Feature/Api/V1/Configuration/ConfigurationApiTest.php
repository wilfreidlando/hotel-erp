<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1\Configuration;

use App\Domain\Configuration\Models\Currency;
use App\Domain\Configuration\Models\DocumentTemplate;
use App\Domain\Configuration\Models\EmailTemplate;
use App\Domain\Configuration\Models\RatePeriod;
use App\Domain\Configuration\Models\RoleThreshold;
use App\Domain\Configuration\Models\SmsTemplate;
use App\Domain\Configuration\Models\Tax;
use App\Domain\Configuration\Models\WorkflowDefinition;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Identity\Models\User;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

/**
 * Shared fixture for all configuration API tests.
 */
function actingAsAdmin(): void
{
    Sanctum::actingAs(test()->user);
}

describe('Tax API', function (): void {
    beforeEach(function (): void {
        $this->group = Group::factory()->create();
        $this->establishment = Establishment::factory()->for($this->group)->create();
        $this->user = User::factory()->create();

        $this->user->establishments()->attach($this->establishment->id, [
            'role' => 'admin',
            'active' => true,
        ]);
    });

    it('lists taxes for the current establishment', function (): void {
        Tax::factory()->count(3)->for($this->establishment)->create();
        Tax::factory()->count(2)->create(); // other establishment

        actingAsAdmin();

        $response = $this->withHeader('X-Establishment-Id', $this->establishment->id)
            ->getJson('/api/v1/establishment/configuration/taxes');

        $response->assertStatus(200)->assertJsonCount(3, 'data');
    });

    it('creates a tax', function (): void {
        actingAsAdmin();

        $response = $this->withHeader('X-Establishment-Id', $this->establishment->id)
            ->postJson('/api/v1/establishment/configuration/taxes', [
                'name' => 'TVA 20%',
                'code' => 'VAT20',
                'type' => 'vat',
                'rate' => 0.2000,
                'applies_to' => 'total',
                'is_inclusive' => false,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.name', 'TVA 20%')
            ->assertJsonPath('data.code', 'VAT20');

        $this->assertDatabaseHas('taxes', [
            'name' => 'TVA 20%',
            'code' => 'VAT20',
            'establishment_id' => $this->establishment->id,
        ]);
    });

    it('patches an existing tax', function (): void {
        $tax = Tax::factory()->for($this->establishment)->create(['rate' => 0.1800]);

        actingAsAdmin();

        $response = $this->withHeader('X-Establishment-Id', $this->establishment->id)
            ->patchJson("/api/v1/establishment/configuration/taxes/{$tax->id}", [
                'rate' => 0.2200,
                'status' => 'inactive',
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.rate', '0.2200')
            ->assertJsonPath('data.status', 'inactive');
    });

    it('deletes a tax', function (): void {
        $tax = Tax::factory()->for($this->establishment)->create();

        actingAsAdmin();

        $response = $this->withHeader('X-Establishment-Id', $this->establishment->id)
            ->deleteJson("/api/v1/establishment/configuration/taxes/{$tax->id}");

        $response->assertStatus(204);
        $this->assertSoftDeleted('taxes', ['id' => $tax->id]);
    });

    it('returns 404 for non-existent tax', function (): void {
        actingAsAdmin();

        $response = $this->withHeader('X-Establishment-Id', $this->establishment->id)
            ->getJson('/api/v1/establishment/configuration/taxes/00000000-0000-0000-0000-000000000000');

        $response->assertStatus(404);
    });
});

describe('Currency API', function (): void {
    beforeEach(function (): void {
        $this->group = Group::factory()->create();
        $this->establishment = Establishment::factory()->for($this->group)->create();
        $this->user = User::factory()->create();

        $this->user->establishments()->attach($this->establishment->id, [
            'role' => 'admin',
            'active' => true,
        ]);
    });

    it('creates a currency', function (): void {
        actingAsAdmin();

        $response = $this->withHeader('X-Establishment-Id', $this->establishment->id)
            ->postJson('/api/v1/establishment/configuration/currencies', [
                'code' => 'USD',
                'name' => 'US Dollar',
                'symbol' => '$',
                'decimal_places' => 2,
                'is_base' => false,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.code', 'USD')
            ->assertJsonPath('data.symbol', '$');

        $this->assertDatabaseHas('currencies', [
            'code' => 'USD',
            'establishment_id' => $this->establishment->id,
        ]);
    });

    it('patches a currency', function (): void {
        $currency = Currency::factory()->for($this->establishment)->create(['is_base' => false]);

        actingAsAdmin();

        $response = $this->withHeader('X-Establishment-Id', $this->establishment->id)
            ->patchJson("/api/v1/establishment/configuration/currencies/{$currency->id}", [
                'is_base' => true,
            ]);

        $response->assertStatus(200)->assertJsonPath('data.is_base', true);
    });
});

describe('RatePeriod API', function (): void {
    beforeEach(function (): void {
        $this->group = Group::factory()->create();
        $this->establishment = Establishment::factory()->for($this->group)->create();
        $this->user = User::factory()->create();

        $this->user->establishments()->attach($this->establishment->id, [
            'role' => 'admin',
            'active' => true,
        ]);
    });

    it('creates a rate period', function (): void {
        actingAsAdmin();

        $response = $this->withHeader('X-Establishment-Id', $this->establishment->id)
            ->postJson('/api/v1/establishment/configuration/rate-periods', [
                'name' => 'Haute saison',
                'code' => 'HIGH_SUMMER',
                'season' => 'high',
                'start_date' => '2026-07-01',
                'end_date' => '2026-08-31',
                'adjustment_percent' => 20.00,
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.name', 'Haute saison')
            ->assertJsonPath('data.season', 'high');

        $this->assertDatabaseHas('rate_periods', [
            'code' => 'HIGH_SUMMER',
            'establishment_id' => $this->establishment->id,
        ]);
    });
});

describe('DocumentTemplate API', function (): void {
    beforeEach(function (): void {
        $this->group = Group::factory()->create();
        $this->establishment = Establishment::factory()->for($this->group)->create();
        $this->user = User::factory()->create();

        $this->user->establishments()->attach($this->establishment->id, [
            'role' => 'admin',
            'active' => true,
        ]);
    });

    it('creates a document template', function (): void {
        actingAsAdmin();

        $response = $this->withHeader('X-Establishment-Id', $this->establishment->id)
            ->postJson('/api/v1/establishment/configuration/document-templates', [
                'name' => 'Facture FR',
                'type' => 'invoice',
                'language' => 'fr',
                'content' => '<h1>Facture</h1>',
                'format' => 'html',
                'is_default' => true,
                'variables' => ['guest_name', 'amount'],
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.name', 'Facture FR')
            ->assertJsonPath('data.type', 'invoice');

        $this->assertDatabaseHas('document_templates', [
            'name' => 'Facture FR',
            'type' => 'invoice',
            'establishment_id' => $this->establishment->id,
        ]);
    });
});

describe('EmailTemplate API', function (): void {
    beforeEach(function (): void {
        $this->group = Group::factory()->create();
        $this->establishment = Establishment::factory()->for($this->group)->create();
        $this->user = User::factory()->create();

        $this->user->establishments()->attach($this->establishment->id, [
            'role' => 'admin',
            'active' => true,
        ]);
    });

    it('creates an email template', function (): void {
        actingAsAdmin();

        $response = $this->withHeader('X-Establishment-Id', $this->establishment->id)
            ->postJson('/api/v1/establishment/configuration/email-templates', [
                'name' => 'Confirmation réservation',
                'trigger' => 'reservation_created',
                'subject' => 'Confirmation de réservation',
                'body_text' => 'Bonjour {{guest_name}}, merci.',
                'body_html' => '<p>Bonjour {{guest_name}}</p>',
                'language' => 'fr',
                'from_name' => 'Hôtel Test',
                'from_address' => 'noreply@hotel.test',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.name', 'Confirmation réservation')
            ->assertJsonPath('data.trigger', 'reservation_created');

        $this->assertDatabaseHas('email_templates', [
            'name' => 'Confirmation réservation',
            'establishment_id' => $this->establishment->id,
        ]);
    });
});

describe('Workflow API', function (): void {
    beforeEach(function (): void {
        $this->group = Group::factory()->create();
        $this->establishment = Establishment::factory()->for($this->group)->create();
        $this->user = User::factory()->create();

        $this->user->establishments()->attach($this->establishment->id, [
            'role' => 'admin',
            'active' => true,
        ]);
    });

    it('lists workflow definitions', function (): void {
        WorkflowDefinition::factory()->count(2)->for($this->establishment)->create();

        actingAsAdmin();

        $response = $this->withHeader('X-Establishment-Id', $this->establishment->id)
            ->getJson('/api/v1/establishment/configuration/workflows');

        $response->assertStatus(200)->assertJsonCount(2, 'data');
    });

    it('creates a workflow definition', function (): void {
        actingAsAdmin();

        $response = $this->withHeader('X-Establishment-Id', $this->establishment->id)
            ->postJson('/api/v1/establishment/configuration/workflows', [
                'name' => 'Approbation remboursement',
                'code' => 'WF_REFUND',
                'entity_type' => 'App\\Domain\\Reservation\\Models\\Reservation',
                'trigger_event' => 'amount_exceeded',
                'description' => 'Workflow de validation',
                'conditions' => [['field' => 'amount', 'operator' => 'gt', 'value' => 5000]],
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.name', 'Approbation remboursement')
            ->assertJsonPath('data.code', 'WF_REFUND')
            ->assertJsonPath('data.status', 'draft');

        $this->assertDatabaseHas('workflow_definitions', [
            'code' => 'WF_REFUND',
            'establishment_id' => $this->establishment->id,
        ]);
    });

    it('evaluates workflow conditions and triggers step', function (): void {
        $workflow = WorkflowDefinition::factory()
            ->for($this->establishment)
            ->active()
            ->refundApproval()
            ->create();

        actingAsAdmin();

        $response = $this->withHeader('X-Establishment-Id', $this->establishment->id)
            ->postJson("/api/v1/establishment/configuration/workflows/{$workflow->id}/evaluate", [
                'context' => ['amount' => 5000],
            ]);

        $response->assertStatus(200)
            ->assertJsonPath('data.workflow_id', $workflow->id)
            ->assertJsonPath('data.triggered', true);
    });

    it('patches a workflow definition', function (): void {
        $workflow = WorkflowDefinition::factory()
            ->for($this->establishment)
            ->create(['status' => WorkflowDefinition::STATUS_DRAFT]);

        actingAsAdmin();

        $response = $this->withHeader('X-Establishment-Id', $this->establishment->id)
            ->patchJson("/api/v1/establishment/configuration/workflows/{$workflow->id}", [
                'status' => 'active',
            ]);

        $response->assertStatus(200)->assertJsonPath('data.status', 'active');
    });

    it('deletes a workflow', function (): void {
        $workflow = WorkflowDefinition::factory()->for($this->establishment)->create();

        actingAsAdmin();

        $response = $this->withHeader('X-Establishment-Id', $this->establishment->id)
            ->deleteJson("/api/v1/establishment/configuration/workflows/{$workflow->id}");

        $response->assertStatus(204);
        $this->assertSoftDeleted('workflow_definitions', ['id' => $workflow->id]);
    });
});

describe('RoleThreshold API', function (): void {
    beforeEach(function (): void {
        $this->group = Group::factory()->create();
        $this->establishment = Establishment::factory()->for($this->group)->create();
        $this->user = User::factory()->create();

        $this->user->establishments()->attach($this->establishment->id, [
            'role' => 'admin',
            'active' => true,
        ]);
    });

    it('creates a role threshold', function (): void {
        actingAsAdmin();

        $response = $this->withHeader('X-Establishment-Id', $this->establishment->id)
            ->postJson('/api/v1/establishment/configuration/role-thresholds', [
                'role_code' => 'reception',
                'permission' => 'approve_refund',
                'threshold_type' => 'amount',
                'threshold_value' => 5000.00,
                'currency' => 'EUR',
                'context' => 'per_reservation',
                'approval_required_above' => 'manager',
            ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.role_code', 'reception')
            ->assertJsonPath('data.threshold_value', '5000.0000');

        $this->assertDatabaseHas('role_thresholds', [
            'role_code' => 'reception',
            'establishment_id' => $this->establishment->id,
        ]);
    });
});
