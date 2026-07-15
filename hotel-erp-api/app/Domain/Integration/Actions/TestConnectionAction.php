<?php

declare(strict_types=1);

namespace App\Domain\Integration\Actions;

use App\Domain\Integration\Events\IntegrationConnected;
use App\Domain\Integration\Events\IntegrationFailed;
use App\Domain\Integration\Models\Integration;
use App\Domain\Support\BaseAction;
use App\Support\Integration\Exceptions\ConnectionFailedException;
use App\Support\Integration\IntegrationDispatcher;

/**
 * Tests the connection to a registered integration.
 *
 * Does NOT modify the integration status persistently — the controller
 * or event listener decides whether to call {@see MarkIntegrationActiveAction}
 * or {@see LogIncidentAction} based on the result.
 *
 * @return array{success: bool, message: string, response: array<string, mixed>|null}
 */
final class TestConnectionAction extends BaseAction
{
    public function __construct(
        private readonly IntegrationDispatcher $dispatcher,
    ) {}

    /**
     * @throws ConnectionFailedException
     */
    public function execute(Integration $integration): array
    {
        $startedAt = microtime(true);

        try {
            $this->dispatcher->testConnection($integration);
            $latencyMs = (int) ((microtime(true) - $startedAt) * 1000);

            $this->recordHealthCheck($integration, [
                'status' => $latencyMs > 3000 ? \App\Domain\Integration\Models\IntegrationHealthCheck::STATUS_SLOW : \App\Domain\Integration\Models\IntegrationHealthCheck::STATUS_OK,
                'latency_ms' => $latencyMs,
                'http_status' => 200,
                'error_message' => null,
            ]);

            return [
                'success' => true,
                'message' => 'Connexion réussie.',
                'response' => null,
            ];
        } catch (ConnectionFailedException $e) {
            $latencyMs = (int) ((microtime(true) - $startedAt) * 1000);

            $this->recordHealthCheck($integration, [
                'status' => \App\Domain\Integration\Models\IntegrationHealthCheck::STATUS_ERROR,
                'latency_ms' => $latencyMs,
                'http_status' => null,
                'error_message' => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => $e->getMessage(),
                'response' => null,
            ];
        }
    }

    private function recordHealthCheck(Integration $integration, array $data): void
    {
        \App\Domain\Integration\Models\IntegrationHealthCheck::create(array_merge([
            'integration_id' => $integration->id,
            'establishment_id' => $integration->establishment_id,
            'checked_at' => now(),
        ], $data));
    }
}
