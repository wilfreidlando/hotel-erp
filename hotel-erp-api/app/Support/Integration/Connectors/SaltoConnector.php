<?php

declare(strict_types=1);

namespace App\Support\Integration\Connectors;

use App\Domain\Integration\Models\IntegrationConfig;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\RequestException;

/**
 * Connector for Salto KS (Know Before You Go) cloud platform.
 *
 * Communication is over HTTPS REST. Connection is tested by fetching
 * the installation info endpoint. Supports both cloud and on-premise
 * deployments via a configurable base URL.
 *
 * @see https://documentations.salto.io/ks
 */
final class SaltoConnector extends IntegrationConnector
{
    public function testConnection(IntegrationConfig $config): bool
    {
        $options = $this->buildHttpOptions($config);
        $baseUrl = $this->resolveBaseUrl($config);
        $apiKey = data_get($config->credentials, 'api_key');

        if (! $apiKey) {
            throw new \App\Support\Integration\Exceptions\ConnectionFailedException(
                'Salto API key is missing.'
            );
        }

        try {
            $response = Http::timeout($options['timeout'])
                ->withHeaders([
                    'Authorization' => 'Bearer ' . $apiKey,
                    'Accept' => 'application/json',
                ])
                ->get($baseUrl . '/api/installations');

            if ($response->successful()) {
                return true;
            }

            throw new \App\Support\Integration\Exceptions\ConnectionFailedException(
                'Salto API returned ' . $response->status(),
                $response->status()
            );
        } catch (RequestException $e) {
            throw new \App\Support\Integration\Exceptions\ConnectionFailedException(
                'Salto connection failed: ' . $e->getMessage(),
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
        $apiKey = data_get($config->credentials, 'api_key');

        $response = Http::timeout($options['timeout'])
            ->withHeaders([
                'Authorization' => 'Bearer ' . $apiKey,
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ])
            ->post($baseUrl . '/api/access_points/command', $payload);

        if (! $response->successful()) {
            throw new \App\Support\Integration\Exceptions\ConnectionFailedException(
                'Salto command failed: ' . $response->body(),
                $response->status()
            );
        }

        return $response->json();
    }

    public function maskedConfig(IntegrationConfig $config): array
    {
        $apiKey = data_get($config->credentials, 'api_key', '');

        return [
            'has_api_key' => $apiKey !== '',
            'key_prefix' => $apiKey ? substr($apiKey, 0, 6) . '****' : null,
            'base_url' => $this->resolveBaseUrl($config),
        ];
    }

    private function resolveBaseUrl(IntegrationConfig $config): string
    {
        $url = data_get($config->options, 'base_url')
            ?? data_get($config->metadata, 'endpoint_url')
            ?? 'https://cloud.saltoks.com';

        return rtrim($url, '/');
    }
}
