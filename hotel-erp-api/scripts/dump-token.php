<?php

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// In CLI (migrations, seeders, scripts), we always bypass RLS and the
// Eloquent TenantScope. This is the CI/dev equivalent of how production
// uses the `app_admin` superuser role when running migrations.
app()->instance('tenancy.disabled', true);
\DB::statement("SET app.bypass_rls = 'true'");

$establishmentId = \App\Domain\Establishment\Models\Establishment::first()?->id;
$adminUser = \App\Domain\Identity\Models\User::where('email', 'admin@hotel-erp.local')->first();

if ($adminUser === null) {
    fwrite(STDERR, "No admin user found. Run `php artisan db:seed` first.\n");
    exit(1);
}

// Revoke any previously-issued CLI test tokens to keep the database
// tidy. Production code paths use the LoginAction instead.
\App\Domain\Identity\Models\UserSession::query()->where('user_id', $adminUser->id)->delete();

$token = $adminUser->createToken('cli-test-' . now()->timestamp)->plainTextToken;

echo json_encode([
    'establishment_id' => $establishmentId,
    'token' => $token,
    'actor_id' => $adminUser->id,
    'admin_user_count' => \App\Domain\Identity\Models\User::count(),
    'group_count' => \App\Domain\Establishment\Models\Group::count(),
    'establishment_count' => \App\Domain\Establishment\Models\Establishment::count(),
]);
