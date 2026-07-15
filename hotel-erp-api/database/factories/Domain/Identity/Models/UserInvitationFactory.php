<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Identity\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserInvitation;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<UserInvitation>
 */
class UserInvitationFactory extends Factory
{
    protected $model = UserInvitation::class;

    public function definition(): array
    {
        return [
            'establishment_id' => Establishment::factory(),
            'role_id' => Role::factory(),
            'email' => fake()->unique()->safeEmail(),
            'name' => fake()->name(),
            'token_hash' => hash('sha256', fake()->uuid()),
            'invited_by' => null,
            'expires_at' => Carbon::now()->addHours(72),
            'accepted_at' => null,
            'accepted_by_user_id' => null,
            'revoked_at' => null,
            'revoked_by' => null,
            'revoked_reason' => null,
            'locale' => 'fr',
            'metadata' => null,
        ];
    }

    public function accepted(?User $by = null): static
    {
        return $this->state(fn () => [
            'accepted_at' => Carbon::now(),
            'accepted_by_user_id' => $by?->id,
        ]);
    }

    public function revoked(): static
    {
        return $this->state(fn () => [
            'revoked_at' => Carbon::now(),
            'revoked_reason' => 'manual_revoke',
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn () => [
            'expires_at' => Carbon::now()->subHour(),
        ]);
    }
}
