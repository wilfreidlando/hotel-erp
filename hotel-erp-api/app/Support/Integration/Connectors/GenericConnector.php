<?php

declare(strict_types=1);

namespace App\Support\Integration\Connectors;

use App\Domain\Integration\Models\IntegrationConfig;
use Illuminate\Support\Facades\Http;
use Illuminate\Http\Client\RequestException;

/**
 * Generic HTTP connector for IPTV, PMS External, or any REST/WEBHOOK-based integration.
 *
 * This connector works with any service that exposes a standard REST API.
 * For IPTV: you provide the base URL and an API key; connection is tested via a GET /status ping.
 * For Generic: same pattern, configurable HTTP method and path.
 */
final class GenericConnector extends IntegrationConnector
{
    public function testConnection(IntegrationConfig $config): bool
    {
        $options = $this->buildHttpOptions($config);
        $baseUrl = data_get($config->options, 'base_url')
            ?? data_get($config->metadata, 'endpoint_url')
            ?? '';
        $apiKey = data_get($config->credentials, 'api_key');
        $httpMethod = strtolower(data_get($config->options, 'test_method', 'get'));
        $testPath = data_get($config->options, 'test_path', '/health');

        if (! $baseUrl) {
            throw new \App\Support\Integration\Exceptions\ConnectionFailedException(
                'Generic integration: base_url is not configured.'
            );
        }

        $url = rtrim($baseUrl, '/') . '/' . ltrim($testPath, '/');
        $headers = [
            'Accept' => 'application/json',
        ];

        if ($apiKey) {
            $authHeader = data_get($config->options, 'auth_header', 'Authorization');
            $authPrefix = data_get($config->options, 'auth_prefix', 'Bearer ');
            $headers[$authHeader] = $authPrefix . $apiKey;
        }

        try {
            $response = Http::timeout($options['timeout'])
                ->withHeaders($headers)
                ->{ $httpMethod }($url);

            if ($response->successful()) {
                return true;
            }

            throw new \App\Support\Integration\Exceptions\ConnectionFailedException(
                'Generic integration returned ' . $response->status(),
                $response->status()
            );
        } catch (RequestException $e) {
            throw new \App\Support\Integration\Exceptions\ConnectionFailedException(
                'Generic integration connection failed: ' . $e->getMessage(),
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
        $baseUrl = data_get($config->options, 'base_url') ?? '';
        $path = data_get($config->options, 'send_path', '/webhook');
        $apiKey = data_get($config->credentials, 'api_key');
        $method = strtolower(data_get($config->options, 'send_method', 'post'));

        $url = rtrim($baseUrl, '/') . '/' . ltrim($path, '/');
        $headers = ['Accept' => 'application/json'];

        if ($apiKey) {
            $authHeader = data_get($config->options, 'auth_header', 'Authorization');
            $authPrefix = data_get($config->options, 'auth_prefix', 'Bearer ');
            $headers[$authHeader] = $authPrefix . $apiKey;
        }

        $response = Http::timeout($options['timeout'])
            ->withHeaders($headers)
            ->{ $method }($url, $payload);

        if (! $response->successful()) {
            throw new \App\Support\Integration\Exceptions\ConnectionFailedException(
                'Generic integration send failed: ' . $response->body(),
                $response->status()
            );
        }

        return $response->json();
    }

    public function maskedConfig(IntegrationConfig $config): array
    {
        return [
            'has_api_key' => data_get($config->credentials, 'api_key') !== null,
            'base_url' => data_get($config->options, 'base_url') ?? null,
            'mode' => data_get($config->options, 'mode', 'generic'),
        ];
    }
}
