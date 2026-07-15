<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Configuration;

use App\Domain\Configuration\Actions\CreateCurrencyAction;
use App\Domain\Configuration\Actions\CreateDocumentTemplateAction;
use App\Domain\Configuration\Actions\CreateEmailTemplateAction;
use App\Domain\Configuration\Actions\CreateRatePeriodAction;
use App\Domain\Configuration\Actions\CreateRoleThresholdAction;
use App\Domain\Configuration\Actions\CreateWorkflowAction;
use App\Domain\Configuration\Actions\CreateTaxAction;
use App\Domain\Configuration\Actions\Inputs\CreateCurrencyInput;
use App\Domain\Configuration\Actions\Inputs\CreateDocumentTemplateInput;
use App\Domain\Configuration\Actions\Inputs\CreateEmailTemplateInput;
use App\Domain\Configuration\Actions\Inputs\CreateRatePeriodInput;
use App\Domain\Configuration\Actions\Inputs\CreateRoleThresholdInput;
use App\Domain\Configuration\Actions\Inputs\CreateTaxInput;
use App\Domain\Configuration\Actions\Inputs\CreateWorkflowInput;
use App\Domain\Configuration\Actions\UpdateTaxAction;
use App\Domain\Configuration\Actions\Inputs\UpdateTaxInput;
use App\Domain\Configuration\Models\Currency;
use App\Domain\Configuration\Models\DocumentTemplate;
use App\Domain\Configuration\Models\EmailTemplate;
use App\Domain\Configuration\Models\RatePeriod;
use App\Domain\Configuration\Models\RoleThreshold;
use App\Domain\Configuration\Models\Tax;
use App\Domain\Configuration\Models\WorkflowDefinition;
use App\Domain\Establishment\Models\Establishment;
use Tests\TestCase;

uses(\Illuminate\Foundation\Testing\RefreshDatabase::class);

describe('CreateCurrencyAction', function (): void {
    beforeEach(fn () => $this->establishment = Establishment::factory()->create());

    it('creates a currency with correct attributes', function (): void {
        $input = new CreateCurrencyInput(
            code: 'USD',
            name: 'US Dollar',
            symbol: '$',
            decimal_places: 2,
            decimal_separator: '.',
            thousands_separator: ',',
            symbol_position: 'before',
            exchange_rate_to_base: 1.100000,
            base_currency: 'EUR',
            is_base: false,
            settings: null,
            establishment_id: $this->establishment->id,
            actor_id: 'actor-1',
        );

        $currency = (new CreateCurrencyAction())->execute($input);

        expect($currency)->toBeInstanceOf(Currency::class)
            ->and($currency->code)->toBe('USD')
            ->and($currency->symbol)->toBe('$')
            ->and($currency->exchange_rate_to_base)->toBe('1.100000')
            ->and($currency->status)->toBe(Currency::STATUS_ACTIVE);
    });
});

describe('CreateRatePeriodAction', function (): void {
    beforeEach(fn () => $this->establishment = Establishment::factory()->create());

    it('creates a rate period', function (): void {
        $input = new CreateRatePeriodInput(
            name: 'Haute saison',
            code: 'HIGH_SUMMER',
            season: RatePeriod::SEASON_HIGH,
            start_date: '2026-07-01',
            end_date: '2026-08-31',
            priority: 100,
            adjustment_percent: 20.00,
            is_override: false,
            day_of_week_override: null,
            settings: null,
            establishment_id: $this->establishment->id,
            actor_id: 'actor-1',
        );

        $period = (new CreateRatePeriodAction())->execute($input);

        expect($period)->toBeInstanceOf(RatePeriod::class)
            ->and($period->name)->toBe('Haute saison')
            ->and($period->season)->toBe(RatePeriod::SEASON_HIGH)
            ->and($period->adjustment_percent)->toBe('20.00')
            ->and($period->status)->toBe(RatePeriod::STATUS_ACTIVE);
    });
});

describe('CreateDocumentTemplateAction', function (): void {
    beforeEach(fn () => $this->establishment = Establishment::factory()->create());

    it('creates a document template', function (): void {
        $input = new CreateDocumentTemplateInput(
            name: 'Facture FR',
            type: 'invoice',
            language: 'fr',
            content: '<h1>Facture {{invoice_number}}</h1>',
            format: 'html',
            is_default: true,
            variables: ['invoice_number', 'amount'],
            settings: null,
            establishment_id: $this->establishment->id,
            actor_id: 'actor-1',
        );

        $template = (new CreateDocumentTemplateAction())->execute($input);

        expect($template)->toBeInstanceOf(DocumentTemplate::class)
            ->and($template->name)->toBe('Facture FR')
            ->and($template->type)->toBe('invoice')
            ->and($template->language)->toBe('fr')
            ->and($template->is_default)->toBeTrue();
    });
});

describe('CreateEmailTemplateAction', function (): void {
    beforeEach(fn () => $this->establishment = Establishment::factory()->create());

    it('creates an email template', function (): void {
        $input = new CreateEmailTemplateInput(
            name: 'Confirmation',
            trigger: 'reservation_created',
            subject: 'Confirmation de réservation',
            body_text: 'Bonjour {{guest_name}}, merci.',
            body_html: '<p>Bonjour {{guest_name}}</p>',
            language: 'fr',
            from_name: 'Hôtel Test',
            from_address: 'noreply@hotel.test',
            reply_to: 'contact@hotel.test',
            variables: ['guest_name'],
            conditions: null,
            is_default: true,
            settings: null,
            establishment_id: $this->establishment->id,
            actor_id: 'actor-1',
        );

        $template = (new CreateEmailTemplateAction())->execute($input);

        expect($template)->toBeInstanceOf(EmailTemplate::class)
            ->and($template->name)->toBe('Confirmation')
            ->and($template->trigger)->toBe('reservation_created')
            ->and($template->from_address)->toBe('noreply@hotel.test');
    });
});

describe('CreateWorkflowAction', function (): void {
    beforeEach(fn () => $this->establishment = Establishment::factory()->create());

    it('creates a workflow in draft status', function (): void {
        $input = new CreateWorkflowInput(
            name: 'Approbation remboursement',
            code: 'WF_REFUND',
            entity_type: 'App\\Domain\\Reservation\\Models\\Reservation',
            trigger_event: 'amount_exceeded',
            description: 'Workflow pour les demandes de remboursement',
            conditions: [['field' => 'amount', 'operator' => 'gt', 'value' => 5000]],
            settings: null,
            establishment_id: $this->establishment->id,
            actor_id: 'actor-1',
        );

        $workflow = (new CreateWorkflowAction())->execute($input);

        expect($workflow)->toBeInstanceOf(WorkflowDefinition::class)
            ->and($workflow->name)->toBe('Approbation remboursement')
            ->and($workflow->code)->toBe('WF_REFUND')
            ->and($workflow->status)->toBe(WorkflowDefinition::STATUS_DRAFT)
            ->and($workflow->conditions[0]['value'])->toBe(5000);
    });
});

describe('CreateRoleThresholdAction', function (): void {
    beforeEach(fn () => $this->establishment = Establishment::factory()->create());

    it('creates a role threshold with approval escalation', function (): void {
        $input = new CreateRoleThresholdInput(
            role_code: 'reception',
            permission: 'approve_refund',
            resource_type: null,
            threshold_type: RoleThreshold::THRESHOLD_AMOUNT,
            threshold_value: 5000.00,
            threshold_min: 0.00,
            currency: 'EUR',
            context: RoleThreshold::CONTEXT_PER_RESERVATION,
            approval_required_above: 'manager',
            conditions: null,
            settings: null,
            establishment_id: $this->establishment->id,
            actor_id: 'actor-1',
        );

        $threshold = (new CreateRoleThresholdAction())->execute($input);

        expect($threshold)->toBeInstanceOf(RoleThreshold::class)
            ->and($threshold->role_code)->toBe('reception')
            ->and($threshold->permission)->toBe('approve_refund')
            ->and($threshold->threshold_value)->toBe('5000.0000')
            ->and($threshold->approval_required_above)->toBe('manager');
    });
});

describe('UpdateTaxAction', function (): void {
    beforeEach(fn () => $this->establishment = Establishment::factory()->create());

    it('updates tax attributes', function (): void {
        $tax = Tax::factory()->for($this->establishment)->create([
            'name' => 'TVA 18%',
            'rate' => 0.1800,
            'status' => Tax::STATUS_ACTIVE,
        ]);

        $input = new UpdateTaxInput(
            rate: 0.2000,
            status: 'inactive',
            actor_id: 'actor-2',
        );

        $updated = (new UpdateTaxAction())->execute($tax, $input);

        expect($updated->rate)->toBe('0.2000')
            ->and($updated->status)->toBe('inactive')
            ->and($updated->name)->toBe('TVA 18%'); // unchanged
    });
});
