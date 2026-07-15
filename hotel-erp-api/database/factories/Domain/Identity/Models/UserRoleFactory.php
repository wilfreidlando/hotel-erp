<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Identity\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserRole;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<UserRole>
 */
class UserRoleFactory extends Factory
{
    protected $model = UserRole::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'role_id' => Role::factory(),
            'establishment_id' => Establishment::factory(),
            'department_id' => null,
            'granted_by' => null,
            'granted_at' => Carbon::now(),
            'expires_at' => null,
            'revoked_at' => null,
            'revoked_by' => null,
            'revoked_reason' => null,
            'metadata' => null,
        ];
    }

    public function revoked(): static
    {
        return $this->state(fn () => [
            'revoked_at' => Carbon::now(),
            'revoked_by' => User::factory(),
        ]);
    }

    public function expired(): static
    {
        return $this->state(fn () => [
            'expires_at' => Carbon::now()->subDay(),
        ]);
    }

    public function forRoleSlug(string $slug): static
    {
        return $this->state(fn () => [
            'role_id' => Role::factory()->slug($slug),
        ]);
    }
}
