<?php

declare(strict_types=1);

namespace App\Support\Integration\Connectors;

use App\Domain\Integration\Models\IntegrationConfig;

/**
 * Contract for a connector that talks to a third-party integration.
 *
 * Each connector is responsible for:
 *   - `testConnection()` — ping the remote service and return true/false
 *   - `send()` — dispatch a structured payload to the remote API
 *   - `maskedConfig()` — return safe-to-expose config fields for the UI
 *
 * Connectors are resolved from the container using the integration type
 * as a binding key (e.g. `IntegrationConnector::class . ':payment_stripe'`).
 */
abstract class IntegrationConnector
{
    /**
     * Test connectivity to the remote service.
     *
     * @throws \App\Support\Integration\Exceptions\ConnectionFailedException
     */
    abstract public function testConnection(IntegrationConfig $config): bool;

    /**
     * Send a structured command to the remote service.
     *
     * @param array<string, mixed> $payload
     * @throws \App\Support\Integration\Exceptions\ConnectionFailedException
     * @return array<string, mixed>
     */
    abstract public function send(IntegrationConfig $config, array $payload): array;

    /**
     * Return a UI-safe subset of the credentials config.
     * Override to expose non-sensitive metadata (e.g. last 4 digits of a key).
     *
     * @return array<string, mixed>
     */
    public function maskedConfig(IntegrationConfig $config): array
    {
        return [];
    }

    /**
     * Build the HTTP client options (timeout, headers, base URL) for this connector.
     *
     * @return array<string, mixed>
     */
    protected function buildHttpOptions(IntegrationConfig $config): array
    {
        $options = data_get($config->options, 'http_options', []);

        return array_merge([
            'timeout' => $options['timeout'] ?? 15,
            'connect_timeout' => $options['connect_timeout'] ?? 5,
        ], $options);
    }
}
