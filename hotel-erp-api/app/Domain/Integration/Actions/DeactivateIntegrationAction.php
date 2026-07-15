<?php

declare(strict_types=1);

namespace App\Domain\Integration\Actions;

use App\Domain\Integration\Events\IntegrationDeactivated;
use App\Domain\Integration\Models\Integration;
use App\Domain\Support\BaseAction;

/**
 * Deactivates a registered integration (soft disable).
 *
 * Flow:
 *   - Transition status to DISABLED.
 *   - Emit IntegrationDeactivated.
 *   - Return the updated model.
 */
final class DeactivateIntegrationAction extends BaseAction
{
    public function execute(Integration $integration, string $reason = 'manual'): Integration
    {
        return $this->transaction(function () use ($integration, $reason) {
            $integration->disable();

            $this->emit(new IntegrationDeactivated($integration, $reason));

            return $integration;
        });
    }
}
