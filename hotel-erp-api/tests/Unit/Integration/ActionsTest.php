<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Integration\Models\Integration;
use App\Domain\Integration\Models\IntegrationConfig;
use App\Domain\Integration\Models\IntegrationStatus;
use App\Domain\Integration\Models\IntegrationType;
use App\Domain\Integration\Actions\DeactivateIntegrationAction;
use App\Domain\Integration\Actions\LogIncidentAction;
use App\Domain\Integration\Models\IncidentSeverity;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

/**
 * @group integration
 */
describe('Integration Actions', function (): void {
    describe('LogIncidentAction', function (): void {
        it('creates an incident and marks integration failed on ERROR severity', function (): void {
            Event::fake();

            $integration = Integration::factory()->active()->create();
            IntegrationConfig::factory()->forIntegration($integration)->create();

            $action = new LogIncidentAction();
            $incident = $action->execute(
                integration: $integration,
                severity: IncidentSeverity::ERROR,
                eventType: 'connection_timeout',
                message: 'Connection timed out after 15s.',
                httpCode: null,
            );

            expect($incident->event_type)->toBe('connection_timeout')
                ->and($incident->message)->toBe('Connection timed out after 15s.')
                ->and($incident->severity)->toBe(IncidentSeverity::ERROR)
                ->and($incident->integration_id)->toBe($integration->id);

            $integration->refresh();
            expect($integration->status)->toBe(IntegrationStatus::FAILED);
        });

        it('does not mark integration failed on WARNING severity', function (): void {
            $integration = Integration::factory()->active()->create();
            IntegrationConfig::factory()->forIntegration($integration)->create();

            $action = new LogIncidentAction();
            $action->execute(
                integration: $integration,
                severity: IncidentSeverity::WARNING,
                eventType: 'retry_succeeded',
                message: 'Retry succeeded on second attempt.',
            );

            $integration->refresh();
            expect($integration->status)->toBe(IntegrationStatus::ACTIVE);
        });
    });

    describe('DeactivateIntegrationAction', function (): void {
        it('transitions integration to DISABLED and emits event', function (): void {
            Event::fake();

            $integration = Integration::factory()->active()->create();

            $action = new DeactivateIntegrationAction();
            $result = $action->execute($integration, 'manual');

            expect($result->status)->toBe(IntegrationStatus::DISABLED)
                ->and($result->isUsable())->toBeFalse();

            Event::assertDispatched(\App\Domain\Integration\Events\IntegrationDeactivated::class);
        });
    });
});
