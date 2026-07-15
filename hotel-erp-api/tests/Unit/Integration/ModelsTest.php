<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Integration\Models\Integration;
use App\Domain\Integration\Models\IntegrationConfig;
use App\Domain\Integration\Models\IntegrationStatus;
use App\Domain\Integration\Models\IntegrationType;
use App\Domain\Integration\Models\IncidentSeverity;
use App\Domain\Integration\Models\IntegrationIncident;
use App\Domain\Integration\Actions\LogIncidentAction;
use App\Domain\Integration\Actions\DeactivateIntegrationAction;
use App\Domain\Integration\Actions\TestConnectionAction;
use App\Domain\Support\Integration\Exceptions\ConnectionFailedException;
use App\Support\Integration\IntegrationDispatcher;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

/**
 * @group integration
 */
describe('Integration Models', function (): void {
    describe('Integration', function (): void {
        it('has correct fillable attributes', function (): void {
            $integration = new Integration();
            expect($integration->getFillable())->toContain('type', 'status', 'name');
        });

        it('casts type to enum', function (): void {
            $integration = new Integration();
            $integration->type = IntegrationType::PAYMENT_STRIPE;
            expect($integration->type)->toBeInstanceOf(IntegrationType::class)
                ->and($integration->type)->toBe(IntegrationType::PAYMENT_STRIPE);
        });

        it('casts status to enum', function (): void {
            $integration = new Integration();
            $integration->status = IntegrationStatus::ACTIVE;
            expect($integration->status)->toBeInstanceOf(IntegrationStatus::class)
                ->and($integration->status)->toBe(IntegrationStatus::ACTIVE);
        });

        it('isUsable returns true only for ACTIVE status', function (): void {
            $integration = new Integration();

            $integration->status = IntegrationStatus::ACTIVE;
            expect($integration->isUsable())->toBeTrue();

            foreach ([IntegrationStatus::PENDING, IntegrationStatus::DISABLED, IntegrationStatus::FAILED] as $status) {
                $integration->status = $status;
                expect($integration->isUsable())->toBeFalse();
            }
        });

        it('markActive transitions status and sets last_tested_at', function (): void {
            $integration = Integration::factory()->make(['status' => IntegrationStatus::PENDING]);
            $integration->markActive();

            expect($integration->status)->toBe(IntegrationStatus::ACTIVE)
                ->and($integration->last_tested_at)->not->toBeNull();
        });

        it('markFailed transitions status to FAILED', function (): void {
            $integration = Integration::factory()->make(['status' => IntegrationStatus::ACTIVE]);
            $integration->markFailed();

            expect($integration->status)->toBe(IntegrationStatus::FAILED)
                ->and($integration->last_tested_at)->not->toBeNull();
        });
    });

    describe('IntegrationConfig', function (): void {
        it('casts credentials as encrypted array', function (): void {
            $config = new IntegrationConfig();
            // The encrypted:array cast is set in the model; verify the cast is declared
            $casts = $config->getCasts();
            expect($casts)->toHaveKey('credentials', 'encrypted:array');
        });

        it('maskedCredentials returns asterisks for all keys', function (): void {
            $config = new IntegrationConfig();
            $config->setRelation('integration', new Integration());
            $config->setRawAttributes([
                'credentials' => json_encode([
                    'api_key' => 'sk_live_123',
                    'secret' => 'super_secret',
                ]),
            ], true);

            // Access credentials through the cast
            $masked = $config->maskedCredentials();

            expect($masked)->toBe(['api_key' => '********', 'secret' => '********']);
        });
    });

    describe('IntegrationIncident', function (): void {
        it('casts severity to enum', function (): void {
            $incident = new IntegrationIncident();
            $incident->severity = IncidentSeverity::CRITICAL;
            expect($incident->severity)->toBeInstanceOf(IncidentSeverity::class)
                ->and($incident->severity)->toBe(IncidentSeverity::CRITICAL);
        });

        it('resolve sets resolved_at timestamp', function (): void {
            $incident = IntegrationIncident::factory()->make(['resolved_at' => null]);
            $incident->resolve();

            expect($incident->resolved_at)->not->toBeNull();
        });

        it('isResolved returns correct value', function (): void {
            $resolved = IntegrationIncident::factory()->make(['resolved_at' => now()]);
            $unresolved = IntegrationIncident::factory()->make(['resolved_at' => null]);

            expect($resolved->isResolved())->toBeTrue()
                ->and($unresolved->isResolved())->toBeFalse();
        });
    });

    describe('IntegrationType enum', function (): void {
        it('has expected values', function (): void {
            expect(IntegrationType::cases())->toHaveCount(7);
        });

        it('label() returns human-readable string', function (): void {
            expect(IntegrationType::PAYMENT_STRIPE->label())->toBe('Stripe')
                ->and(IntegrationType::SMARTLOCK_SALTO->label())->toBe('Salto KS')
                ->and(IntegrationType::IPTV->label())->toBe('IPTV');
        });

        it('category() groups by type', function (): void {
            expect(IntegrationType::PAYMENT_STRIPE->category())->toBe('payment')
                ->and(IntegrationType::SMARTLOCK_SALTO->category())->toBe('smartlock')
                ->and(IntegrationType::IPTV->category())->toBe('iptv');
        });
    });

    describe('IntegrationStatus enum', function (): void {
        it('isUsable() returns true only for ACTIVE', function (): void {
            expect(IntegrationStatus::ACTIVE->isUsable())->toBeTrue()
                ->and(IntegrationStatus::PENDING->isUsable())->toBeFalse()
                ->and(IntegrationStatus::DISABLED->isUsable())->toBeFalse()
                ->and(IntegrationStatus::FAILED->isUsable())->toBeFalse();
        });
    });
});
