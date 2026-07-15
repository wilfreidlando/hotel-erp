<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Establishment\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\UserEstablishment;
use App\Domain\Identity\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<UserEstablishment>
 */
class UserEstablishmentFactory extends Factory
{
    protected $model = UserEstablishment::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'establishment_id' => Establishment::factory(),
            'role' => fake()->randomElement(['admin', 'manager', 'reception', 'housekeeping', 'accountant']),
            'department_id' => null,
            'active' => true,
            'joined_at' => now(),
            'left_at' => null,
        ];
    }

    /**
     * Configure the factory for an admin role.
     */
    public function admin(): static
    {
        return $this->state(fn () => ['role' => 'admin', 'active' => true]);
    }

    /**
     * Configure the factory for a manager role.
     */
    public function manager(): static
    {
        return $this->state(fn () => ['role' => 'manager', 'active' => true]);
    }

    /**
     * Mark the membership as inactive.
     */
    public function inactive(): static
    {
        return $this->state(fn () => ['active' => false, 'left_at' => now()]);
    }
}
