<?php

declare(strict_types=1);

namespace App\Support\Integration\Connectors;

use App\Domain\Integration\Models\IntegrationConfig;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\RequestException;

/**
 * Connector for Onity Online (cloud PMS integration).
 *
 * Onity provides a REST API for guest room management and key issuance.
 * Connection is tested via a health endpoint (or the login endpoint for older versions).
 *
 * @see https://www.onity.com/online
 */
final class OnityConnector extends IntegrationConnector
{
    public function testConnection(IntegrationConfig $config): bool
    {
        $options = $this->buildHttpOptions($config);
        $baseUrl = $this->resolveBaseUrl($config);
        $username = data_get($config->credentials, 'username');
        $password = data_get($config->credentials, 'password');

        if (! $username || ! $password) {
            throw new \App\Support\Integration\Exceptions\ConnectionFailedException(
                'Onity username or password is missing.'
            );
        }

        try {
            // Attempt a simple GET on the health or auth endpoint
            $response = Http::timeout($options['timeout'])
                ->withHeaders([
                    'Accept' => 'application/json',
                ])
                ->get($baseUrl . '/api/health');

            if ($response->successful()) {
                return true;
            }

            throw new \App\Support\Integration\Exceptions\ConnectionFailedException(
                'Onity API returned ' . $response->status(),
                $response->status()
            );
        } catch (RequestException $e) {
            throw new \App\Support\Integration\Exceptions\ConnectionFailedException(
                'Onity connection failed: ' . $e->getMessage(),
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

        $headers = ['Accept' => 'application/json'];

        if ($apiKey) {
            $headers['X-Api-Key'] = $apiKey;
        }

        $response = Http::timeout($options['timeout'])
            ->withHeaders($headers)
            ->post($baseUrl . '/api/rooms/key', $payload);

        if (! $response->successful()) {
            throw new \App\Support\Integration\Exceptions\ConnectionFailedException(
                'Onity key command failed: ' . $response->body(),
                $response->status()
            );
        }

        return $response->json();
    }

    public function maskedConfig(IntegrationConfig $config): array
    {
        return [
            'has_username' => data_get($config->credentials, 'username') !== null,
            'has_api_key' => data_get($config->credentials, 'api_key') !== null,
            'base_url' => $this->resolveBaseUrl($config),
        ];
    }

    private function resolveBaseUrl(IntegrationConfig $config): string
    {
        return rtrim(
            data_get($config->options, 'base_url')
            ?? data_get($config->metadata, 'endpoint_url')
            ?? 'https://api.onityonline.com',
            '/'
        );
    }
}
