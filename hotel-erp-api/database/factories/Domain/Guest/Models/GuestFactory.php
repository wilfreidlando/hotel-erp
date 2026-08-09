<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Guest\Models;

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
            // establishment_id est porté par chaque fiche client
            // (P1 + M24-1). Le test qui appelle ce factory doit
            // le préciser via ->for($establishment) ou en
            // paramètre de create().
            'establishment_id' => \App\Domain\Establishment\Models\Establishment::factory(),
            'external_id' => null,
            'first_name' => $this->faker->firstName(),
            'last_name' => $this->faker->lastName(),
            'email' => $this->faker->unique()->safeEmail(),
            'phone' => $this->faker->e164PhoneNumber(),
            'nationality' => 'CMR',
            'language' => 'fr',
            'vip_status' => null,
            'blacklist_status' => null,
        ];
    }

    public function forEstablishment(\App\Domain\Establishment\Models\Establishment $e): static
    {
        return $this->state(['establishment_id' => $e->id]);
    }
}
