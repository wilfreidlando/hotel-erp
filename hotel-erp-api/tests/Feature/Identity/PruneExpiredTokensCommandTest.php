<?php

declare(strict_types=1);

use App\Domain\Identity\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

use function Pest\test;

uses(\Tests\TestCase::class, RefreshDatabase::class);

/**
 * D-086 — Tests de la commande `tokens:prune-expired`.
 *
 * Vérifie que :
 *   1. un token expiré depuis >24h est supprimé
 *   2. un token expiré depuis <24h est conservé (cutoff)
 *   3. un token sans expires_at n'est jamais touché
 *   4. un token encore valide n'est pas touché
 *   5. l'exécution est idempotente
 */
test('deletes tokens expired more than cutoff hours ago', function (): void {
    $user = User::factory()->create([
        'email' => 'prune@example.com',
        'password' => Hash::make('Good-pass-1234!'),
    ]);

    $expired = $user->createToken('test', ['*'], Carbon::now()->subDays(2));
    $freshExpired = $user->createToken('test', ['*'], Carbon::now()->subHours(2));
    $noExpiry = $user->createToken('test', ['*'], null);
    $future = $user->createToken('test', ['*'], Carbon::now()->addDays(5));

    $this->artisan('tokens:prune-expired', ['--hours' => 24])
        ->expectsOutputToContain('2 token')
        ->assertSuccessful();

    $this->assertDatabaseMissing('personal_access_tokens', ['id' => $expired->accessToken->id]);
    $this->assertDatabaseHas('personal_access_tokens', ['id' => $freshExpired->accessToken->id]);
    $this->assertDatabaseHas('personal_access_tokens', ['id' => $noExpiry->accessToken->id]);
    $this->assertDatabaseHas('personal_access_tokens', ['id' => $future->accessToken->id]);
});

test('is idempotent', function (): void {
    $user = User::factory()->create();
    $user->createToken('test', ['*'], Carbon::now()->subDays(2));

    Artisan::call('tokens:prune-expired', ['--hours' => 24]);
    $first = PersonalAccessToken::query()->count();

    Artisan::call('tokens:prune-expired', ['--hours' => 24]);
    $second = PersonalAccessToken::query()->count();

    expect($second)->toBe($first);
});

test('does nothing when no expired token', function (): void {
    $user = User::factory()->create();
    $user->createToken('test', ['*'], Carbon::now()->addDays(1));
    $user->createToken('test', ['*'], null);

    $this->artisan('tokens:prune-expired')
        ->expectsOutputToContain('Aucun token expiré')
        ->assertSuccessful();
});
