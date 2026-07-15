<?php

declare(strict_types=1);

namespace App\Support\Integration;

use App\Domain\Integration\Models\Integration;
use App\Domain\Integration\Models\IntegrationConfig;
use App\Domain\Integration\Models\IntegrationType;
use App\Support\Integration\Connectors\GenericConnector;
use App\Support\Integration\Connectors\IntegrationConnector;
use App\Support\Integration\Connectors\OnityConnector;
use App\Support\Integration\Connectors\PayPalConnector;
use App\Support\Integration\Connectors\SaltoConnector;
use App\Support\Integration\Connectors\StripeConnector;
use App\Support\Integration\Exceptions\ConnectionFailedException;
use InvalidArgumentException;

/**
 * Resolves and dispatches integration commands to the appropriate connector.
 *
 * Inspired by the NotificationDispatcher pattern (ADR-0006): a single entry
 * point that resolves the correct driver (connector) by type, then delegates
 * the actual work to that connector.
 *
 * Usage:
 *   $dispatcher->send($integration, $payload);        // generic command
 *   $dispatcher->testConnection($integration);       // ping health
 *
 * Connectors are resolved from the container as singletons per type so
 * that connection pooling / token caches are reused across requests.
 */
class IntegrationDispatcher
{
    /**
     * Map each integration type to its connector class.
     *
     * @var array<IntegrationType::*, class-string<IntegrationConnector>>
     */
    private const CONNECTOR_MAP = [
        IntegrationType::PAYMENT_STRIPE => StripeConnector::class,
        IntegrationType::PAYMENT_PAYPAL => PayPalConnector::class,
        IntegrationType::SMARTLOCK_SALTO => SaltoConnector::class,
        IntegrationType::SMARTLOCK_ONITY => OnityConnector::class,
        IntegrationType::IPTV => GenericConnector::class,
        IntegrationType::PMS_EXTERNAL => GenericConnector::class,
        IntegrationType::GENERIC => GenericConnector::class,
    ];

    /**
     * Test the connectivity of an integration's registered credentials.
     *
     * @throws ConnectionFailedException
     */
    public function testConnection(Integration $integration): bool
    {
        $connector = $this->resolve($integration->type);
        $config = $integration->config;

        if (! $config) {
            throw new ConnectionFailedException('Integration has no credentials configured.');
        }

        return $connector->testConnection($config);
    }

    /**
     * Dispatch a structured payload to the remote integration.
     *
     * @param Integration $integration
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     * @throws ConnectionFailedException
     */
    public function send(Integration $integration, array $payload): array
    {
        $connector = $this->resolve($integration->type);
        $config = $integration->config;

        if (! $config) {
            throw new ConnectionFailedException('Integration has no credentials configured.');
        }

        return $connector->send($config, $payload);
    }

    /**
     * Return the connector instance for the given integration type.
     *
     * @param IntegrationType $type
     * @return IntegrationConnector
     */
    public function resolve(IntegrationType $type): IntegrationConnector
    {
        $class = self::CONNECTOR_MAP[$type->value]
            ?? throw new InvalidArgumentException(
                'No connector registered for integration type: ' . $type->value
            );

        return app($class);
    }

    /**
     * Return UI-safe masked config for the given integration.
     *
     * @return array<string, mixed>
     */
    public function maskedConfig(Integration $integration): array
    {
        $config = $integration->config;

        if (! $config) {
            return [];
        }

        return $this->resolve($integration->type)->maskedConfig($config);
    }
}
