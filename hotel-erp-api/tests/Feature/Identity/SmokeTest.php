<?php

declare(strict_types=1);

namespace Tests\Feature\Identity;

use App\Domain\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

/**
 * Smoke test for m4-http tests — verifies the test DB is reachable
 * and RefreshDatabase works against the Postgres test instance.
 *
 * This file will be replaced by AuthApiTest / UserApiTest etc. in
 * the m4-http-tests deliverable. It exists only to validate the
 * setup (DB + phpunit.xml + test framework).
 */
final class SmokeTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_can_create_and_fetch_a_user(): void
    {
        $user = User::factory()->create([
            'name' => 'Smoke User',
            'email' => 'smoke@example.com',
        ]);

        $this->assertDatabaseHas('users', ['email' => 'smoke@example.com']);

        $found = User::query()->find($user->id);
        $this->assertSame('Smoke User', $found->name);
    }
}
