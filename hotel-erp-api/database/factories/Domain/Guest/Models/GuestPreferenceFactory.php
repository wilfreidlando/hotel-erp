<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Guest\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Guest\Models\Guest;
use App\Domain\Guest\Models\GuestPreference;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GuestPreference>
 */
class GuestPreferenceFactory extends Factory
{
    protected $model = GuestPreference::class;

    public function definition(): array
    {
        return [
            'establishment_id' => Establishment::factory(),
            'category' => GuestPreference::CATEGORY_OTHER,
            'key' => $this->faker->unique()->word(),
            'value' => $this->faker->sentence(3),
            'origin' => GuestPreference::ORIGIN_DECLARED,
            'confidence_score' => 1.0,
        ];
    }

    public function forGuest(Guest $guest): static
    {
        return $this->state([
            'guest_id' => $guest->id,
            'establishment_id' => $guest->establishment_id,
        ]);
    }

    public function forEstablishment(Establishment $establishment): static
    {
        return $this->state(['establishment_id' => $establishment->id]);
    }
}
