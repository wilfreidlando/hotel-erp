<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Integration\Models;

use App\Domain\Integration\Models\Integration;
use App\Domain\Integration\Models\IntegrationConfig;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Factory for {@see IntegrationConfig}.
 *
 * Credentials are encrypted at the cast level; the factory provides
 * plaintext and the model will encrypt them on write.
 *
 * @extends Factory<IntegrationConfig>
 */
class IntegrationConfigFactory extends Factory
{
    protected $model = IntegrationConfig::class;

    public function definition(): array
    {
        return [
            'integration_id' => Integration::factory(),
            'establishment_id' => fn (array $attr) => Integration::find($attr['integration_id'])?->establishment_id
                ?? fake()->uuid(),
            'credentials' => [
                'api_key' => fake()->sha256(),
                'secret' => fake()->password(32, 48),
            ],
            'options' => [
                'mode' => 'sandbox',
                'base_url' => fake()->url(),
            ],
        ];
    }

    public function forIntegration(Integration $integration): static
    {
        return $this->state(fn () => [
            'integration_id' => $integration->id,
            'establishment_id' => $integration->establishment_id,
        ]);
    }
}
