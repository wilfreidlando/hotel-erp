<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Integration\Models;

use App\Domain\Integration\Models\IncidentSeverity;
use App\Domain\Integration\Models\Integration;
use App\Domain\Integration\Models\IntegrationIncident;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory for {@see IntegrationIncident}.
 *
 * @extends Factory<IntegrationIncident>
 */
class IntegrationIncidentFactory extends Factory
{
    protected $model = IntegrationIncident::class;

    public function definition(): array
    {
        return [
            'integration_id' => Integration::factory(),
            'establishment_id' => fn (array $attr) => Integration::find($attr['integration_id'])?->establishment_id
                ?? fake()->uuid(),
            'severity' => IncidentSeverity::WARNING,
            'event_type' => fake()->randomElement([
                'connection_timeout',
                'sync_failed',
                'auth_expired',
                'rate_limit_exceeded',
                'invalid_response',
            ]),
            'message' => fake()->sentence(),
            'http_code' => fake()->randomElement([401, 403, 500, 502, 503, null]),
            'provider_code' => fake()->optional()->regexify('[A-Z0-9]{8}'),
            'context' => ['request_id' => fake()->uuid()],
            'occurred_at' => fake()->dateTimeBetween('-30 days', 'now'),
            'resolved_at' => null,
        ];
    }

    public function resolved(): static
    {
        return $this->state(fn () => [
            'resolved_at' => now(),
        ]);
    }

    public function critical(): static
    {
        return $this->state(fn () => [
            'severity' => IncidentSeverity::CRITICAL,
            'event_type' => 'service_down',
            'message' => 'Service is completely unreachable.',
        ]);
    }
}
