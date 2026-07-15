<?php

declare(strict_types=1);

namespace App\Support\Integration\Connectors;

use App\Domain\Integration\Models\IntegrationConfig;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\RequestException;

/**
 * Connector for PayPal REST API (v2).
 *
 * Connection is tested by fetching the OAuth2 token endpoint.
 * For live mode, uses client_credentials grant; for sandbox, the sandbox endpoint.
 */
final class PayPalConnector extends IntegrationConnector
{
    private const LIVE_URL = 'https://api-m.paypal.com';
    private const SANDBOX_URL = 'https://api-m.sandbox.paypal.com';

    public function testConnection(IntegrationConfig $config): bool
    {
        $options = $this->buildHttpOptions($config);
        $baseUrl = $this->resolveBaseUrl($config);
        $clientId = data_get($config->credentials, 'client_id');
        $clientSecret = data_get($config->credentials, 'client_secret');

        if (! $clientId || ! $clientSecret) {
            throw new \App\Support\Integration\Exceptions\ConnectionFailedException(
                'PayPal client_id or client_secret is missing.'
            );
        }

        try {
            $response = Http::timeout($options['timeout'])
                ->withBasicAuth($clientId, $clientSecret)
                ->asForm()
                ->post($baseUrl . '/v1/oauth2/token', ['grant_type' => 'client_credentials']);

            if ($response->successful()) {
                return true;
            }

            throw new \App\Support\Integration\Exceptions\ConnectionFailedException(
                'PayPal token request returned ' . $response->status(),
                $response->status()
            );
        } catch (RequestException $e) {
            throw new \App\Support\Integration\Exceptions\ConnectionFailedException(
                'PayPal connection failed: ' . $e->getMessage(),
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
        $options = $this->buildHttpOptions($config);
        $baseUrl = $this->resolveBaseUrl($config);
        $clientId = data_get($config->credentials, 'client_id');
        $clientSecret = data_get($config->credentials, 'client_secret');

        // Acquire token first
        $tokenResponse = Http::timeout($options['timeout'])
            ->withBasicAuth($clientId, $clientSecret)
            ->asForm()
            ->post($baseUrl . '/v1/oauth2/token', ['grant_type' => 'client_credentials']);

        if (! $tokenResponse->successful()) {
            throw new \App\Support\Integration\Exceptions\ConnectionFailedException(
                'PayPal OAuth token acquisition failed.',
                $tokenResponse->status()
            );
        }

        $accessToken = $tokenResponse->json('access_token');

        $response = Http::timeout($options['timeout'])
            ->withToken($accessToken)
            ->post($baseUrl . '/v2/checkout/orders', $payload);

        if (! $response->successful()) {
            throw new \App\Support\Integration\Exceptions\ConnectionFailedException(
                'PayPal order creation failed: ' . $response->body(),
                $response->status()
            );
        }

        return $response->json();
    }

    public function maskedConfig(IntegrationConfig $config): array
    {
        return [
            'has_client_id' => data_get($config->credentials, 'client_id') !== null,
            'mode' => data_get($config->options, 'mode', 'sandbox'),
        ];
    }

    private function resolveBaseUrl(IntegrationConfig $config): string
    {
        $mode = data_get($config->options, 'mode', 'sandbox');

        return $mode === 'live' ? self::LIVE_URL : self::SANDBOX_URL;
    }
}
