<?php

declare(strict_types=1);

namespace App\Domain\Integration\Actions;

use App\Domain\Integration\Actions\Inputs\RegisterIntegrationInput;
use App\Domain\Integration\Events\IntegrationConnected;
use App\Domain\Integration\Models\Integration;
use App\Domain\Integration\Models\IntegrationConfig;
use App\Domain\Integration\Models\IntegrationStatus;
use App\Domain\Integration\Models\IntegrationType;
use App\Domain\Support\BaseAction;
use App\Support\Integration\Exceptions\ConnectionFailedException;
use App\Support\Integration\IntegrationDispatcher;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Registers (or re-registers) an integration for an establishment.
 *
 * Flow:
 *   - Validate the type is known.
 *   - Open a transaction.
 *   - Upsert the Integration record (pending status).
 *   - Upsert the IntegrationConfig (credentials encrypted at cast level).
 *   - Attempt a connection test; transition to ACTIVE on success, FAILED on error.
 *   - Emit IntegrationConnected (or IntegrationFailed is emitted by the caller
 *     via the TestConnectionAction if needed).
 *   - Return the Integration model.
 */
final class RegisterIntegrationAction extends BaseAction
{
    public function __construct(
        private readonly IntegrationDispatcher $dispatcher,
    ) {}

    /**
     * @throws InvalidArgumentException
     * @throws ConnectionFailedException
     */
    public function execute(RegisterIntegrationInput $input): Integration
    {
        $type = IntegrationType::tryFrom($input->type);

        if (! $type) {
            throw new InvalidArgumentException(
                'Unknown integration type: ' . $input->type
            );
        }

        return $this->transaction(function () use ($input, $type) {
            // Upsert the Integration record.
            // @audit-grant-id: ADR-0033 §2.5 (cas "audit plateforme / onboarding
            // établissement") — RegisterIntegrationAction est appelée par la
            // procédure de provisionnement d'un nouvel établissement,
            // AVANT que le contexte tenant ne soit posé. Le withoutTenancy()
            // est donc légitime : l'`establishment_id` est fourni
            // explicitement dans la clé d'upsert ci-dessous.
            $integration = Integration::withoutTenancy()
                ->updateOrCreate(
                    [
                        'establishment_id' => $input->establishment_id,
                        'type' => $type,
                    ],
                    [
                        'name' => $input->name,
                        'description' => $input->description,
                        'endpoint_url' => $input->endpoint_url,
                        'metadata' => $input->metadata,
                        'status' => IntegrationStatus::PENDING,
                    ]
                );

            // Upsert the config
            if ($input->credentials !== null) {
                IntegrationConfig::updateOrCreate(
                    ['integration_id' => $integration->id],
                    [
                        'establishment_id' => $input->establishment_id,
                        'credentials' => $input->credentials,
                        'options' => $input->options,
                    ]
                );

                // Attempt connection test after saving config
                try {
                    $this->dispatcher->testConnection($integration);
                    $integration->markActive();
                } catch (ConnectionFailedException) {
                    $integration->markFailed();
                }
            }

            if ($integration->status === IntegrationStatus::ACTIVE) {
                $this->emit(new IntegrationConnected($integration));
            }

            // Reload the relation
            $integration->refresh();

            return $integration;
        });
    }
}
