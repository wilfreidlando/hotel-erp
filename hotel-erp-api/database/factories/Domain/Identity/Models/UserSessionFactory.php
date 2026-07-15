<?php

declare(strict_types=1);

namespace Database\Factories\Domain\Identity\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserSession;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<UserSession>
 */
class UserSessionFactory extends Factory
{
    protected $model = UserSession::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'token_id' => null,
            'establishment_id' => null,
            'ip_address' => fake()->ipv4(),
            'user_agent' => fake()->userAgent(),
            'device_name' => 'factory-device',
            'platform' => 'web',
            'browser' => 'chrome',
            'is_current' => false,
            'last_activity_at' => Carbon::now(),
            'login_at' => Carbon::now(),
            'revoked_at' => null,
            'revoked_reason' => null,
            'revoked_by' => null,
            'metadata' => null,
        ];
    }

    public function forEstablishment(?Establishment $est = null): static
    {
        return $this->state(fn () => [
            'establishment_id' => $est?->id ?? Establishment::factory(),
        ]);
    }

    public function revoked(): static
    {
        return $this->state(fn () => [
            'revoked_at' => Carbon::now(),
            'revoked_reason' => 'factory_revoke',
        ]);
    }
}
