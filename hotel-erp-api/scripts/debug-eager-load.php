<?php
/**
 * Reproduces the failing query by calling Eloquent the same way
 * the UserController does.
 */

declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// CLI bypass — we need superuser access.
app()->instance('tenancy.disabled', true);
\DB::statement("SET app.bypass_rls = 'true'");

\DB::enableQueryLog();

$user = \App\Domain\Identity\Models\User::where('email', 'admin@hotel-erp.local')->first();
echo "User id: " . $user->id . "\n";

// Direct emulation of the controller's eager-load.
$user->loadMissing(['userRoles.role']);
echo "userRoles count: " . $user->userRoles->count() . "\n";
foreach ($user->userRoles as $role) {
    echo "  role: " . ($role->role ? $role->role->slug : 'NULL') . "\n";
}

// Try with tenancy context set to the same UUID the smoke test uses.
echo "\n=== Now with tenancy context set ===\n";
$context = app(\App\Support\Tenancy\Contracts\TenancyContext::class);
$ref = new \ReflectionClass($context);
$method = $ref->getMethod('set');
$method->setAccessible(true); // doesn't matter, public
$method->invoke($context, '019f687e-1eda-719b-985a-1279c65ac4c3', null, $user->id);

\DB::statement("SET app.bypass_rls = 'true'");

// Re-fetch
$user = \App\Domain\Identity\Models\User::where('email', 'admin@hotel-erp.local')->first();
try {
    $count = $user->userRoles()->count();
    echo "userRoles count: $count\n";
} catch (\Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}

echo "\n=== Last queries ===\n";
foreach (array_slice(\DB::getQueryLog(), -8) as $entry) {
    echo "  - " . $entry['query'] . "\n    bindings: " . json_encode($entry['bindings']) . "\n";
}
