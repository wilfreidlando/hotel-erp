<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Guest\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Guest\Models\Guest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Guest>
 */
class GuestFactory extends Factory
{
    protected $model = Guest::class;

    public function definition(): array
    {
        return [
            'establishment_id' => Establishment::factory(),
            'external_id' => null,
            'first_name' => $this->faker->firstName(),
            'last_name' => $this->faker->lastName(),
            'email' => $this->faker->unique()->safeEmail(),
            'phone' => $this->faker->e164PhoneNumber(),
            'nationality' => 'CMR',
            'language' => 'fr',
            'vip_status' => null,
        ];
    }

    public function forEstablishment(Establishment $e): static
    {
        return $this->state(['establishment_id' => $e->id]);
    }
}
