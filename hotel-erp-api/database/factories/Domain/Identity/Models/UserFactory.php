<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Identity\Models;

use App\Domain\Identity\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * Factory for {@see User}.
 *
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password = null;

    protected $model = User::class;

    public function definition(): array
    {
        return [
            'email' => fake()->unique()->safeEmail(),
            'name' => fake()->name(),
            'password' => static::$password ??= Hash::make('password'),
            'locale' => fake()->randomElement(['fr', 'en', 'es']),
            'is_platform_admin' => false,
            'mfa_enabled' => false,
            'email_verified_at' => now(),
        ];
    }

    /**
     * Mark the user as a platform admin (cross-tenant access).
     */
    public function platformAdmin(): static
    {
        return $this->state(fn () => ['is_platform_admin' => true]);
    }

    /**
     * Mark the user as having MFA enabled.
     */
    public function withMfa(): static
    {
        return $this->state(fn () => ['mfa_enabled' => true]);
    }

    /**
     * Mark the user as unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn () => ['email_verified_at' => null]);
    }
}
