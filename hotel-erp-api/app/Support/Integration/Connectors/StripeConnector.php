<?php

declare(strict_types=1);

namespace App\Support\Integration\Connectors;

use App\Domain\Integration\Models\IntegrationConfig;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\RequestException;

/**
 * Connector for Stripe Payment Gateway.
 *
 * Uses the Stripe REST API (v1). Connection is tested by calling
 * /v1/balance and checking the HTTP 200 response.
 */
final class StripeConnector extends IntegrationConnector
{
    private const BASE_URL = 'https://api.stripe.com/v1';

    public function testConnection(IntegrationConfig $config): bool
    {
        $secretKey = data_get($config->credentials, 'secret_key');

        if (! $secretKey) {
            throw new \App\Support\Integration\Exceptions\ConnectionFailedException(
                'Stripe secret key is missing.'
            );
        }

        try {
            $response = Http::withBasicAuth($secretKey, '')
                ->timeout($this->buildHttpOptions($config)['timeout'])
                ->get(self::BASE_URL . '/balance');

            if ($response->successful()) {
                return true;
            }

            throw new \App\Support\Integration\Exceptions\ConnectionFailedException(
                'Stripe API returned ' . $response->status(),
                $response->status()
            );
        } catch (RequestException $e) {
            throw new \App\Support\Integration\Exceptions\ConnectionFailedException(
                'Stripe connection failed: ' . $e->getMessage(),
                $e->response?->status()
            );
        }
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function send(IntegrationConfig $config, array $payload): array
    {
        $secretKey = data_get($config->credentials, 'secret_key');

        $response = Http::withBasicAuth($secretKey, '')
            ->timeout($this->buildHttpOptions($config)['timeout'])
            ->post(self::BASE_URL . '/charges', $payload);

        if (! $response->successful()) {
            throw new \App\Support\Integration\Exceptions\ConnectionFailedException(
                'Stripe charge failed: ' . $response->body(),
                $response->status()
            );
        }

        return $response->json();
    }

    public function maskedConfig(IntegrationConfig $config): array
    {
        $key = data_get($config->credentials, 'secret_key', '');

        return [
            'has_secret_key' => $key !== '',
            'key_fingerprint' => $key ? substr($key, 0, 8) . '****' : null,
            'webhook_enabled' => data_get($config->credentials, 'webhook_secret') !== null,
        ];
    }
}
