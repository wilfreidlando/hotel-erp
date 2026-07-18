<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Mimic the parent transaction wrapper from DatabaseSeeder
try {
    \DB::transaction(function () {
        \DB::statement("SET LOCAL app.bypass_rls = 'true'");
        (new \Database\Seeders\IdentitySeeder())->run();
    });
    echo "OK\n";
} catch (Throwable $e) {
    echo "ERR class: " . get_class($e) . "\n";
    echo "MSG: " . $e->getMessage() . "\n";
    echo "AT: " . $e->getFile() . ":" . $e->getLine() . "\n";
    // First seeder-frame
    foreach ($e->getTrace() as $t) {
        if (isset($t['file']) && str_contains($t['file'], 'database/seeders')) {
            echo "  at " . $t['file'] . ":" . $t['line'] . "\n";
        }
    }
}
echo "groups after=" . \App\Domain\Establishment\Models\Group::count() . "\n";
echo "estabs after=" . \App\Domain\Establishment\Models\Establishment::count() . "\n";
echo "user_establishment after=" . \DB::table('user_establishment')->count() . "\n";
echo "user_roles after=" . \DB::table('user_roles')->count() . "\n";
