<?php
declare(strict_types=1);

require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

\DB::enableQueryLog();
\DB::statement("SET app.bypass_rls = 'true'");

$userId = '019f687e-1e41-72f5-8a74-a71f66ad391c';
$establishmentId = '019f687e-1eda-719b-985a-1279c65ac4c3';

echo "=== Step 1: query WITHOUT tenancy context ===\n";
$rows = \App\Domain\Identity\Models\UserRole::query()
    ->where('user_id', $userId)
    ->count();
echo "Count = $rows\n";

echo "\n=== Step 2: query with tenancy context set (SQL-set) ===\n";
\DB::statement("SET app.current_establishment_id = '" . $establishmentId . "'");
echo "Set app.current_establishment_id = $establishmentId\n";

try {
    $rows = \App\Domain\Identity\Models\UserRole::query()
        ->where('user_id', $userId)
        ->count();
    echo "Count = $rows\n";
} catch (\Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}

echo "\n=== Step 3: same query WITHOUT setting context (raw SQL set bypass only) ===\n";
\DB::statement("SET app.bypass_rls = 'true'");
try {
    $rows = \App\Domain\Identity\Models\UserRole::query()
        ->where('user_id', $userId)
        ->count();
    echo "Count = $rows\n";
} catch (\Throwable $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}

echo "\n=== Query log (last 5) ===\n";
$log = \DB::getQueryLog();
foreach (array_slice($log, -5) as $entry) {
    echo " - " . $entry['query'] . "\n";
}
