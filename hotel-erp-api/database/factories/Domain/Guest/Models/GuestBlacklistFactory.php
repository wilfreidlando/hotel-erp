<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Guest\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Guest\Models\Guest;
use App\Domain\Guest\Models\GuestBlacklist;
use App\Domain\Identity\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GuestBlacklist>
 */
class GuestBlacklistFactory extends Factory
{
    protected $model = GuestBlacklist::class;

    public function definition(): array
    {
        return [
            'establishment_id' => Establishment::factory(),
            'reason' => $this->faker->sentence(3),
            'created_by' => User::factory(),
        ];
    }

    public function forGuest(Guest $guest): static
    {
        return $this->state(['guest_id' => $guest->id]);
    }

    public function forEstablishment(Establishment $establishment): static
    {
        return $this->state(['establishment_id' => $establishment->id]);
    }
}
