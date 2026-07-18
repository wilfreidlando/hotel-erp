<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

// Mimic the parent transaction wrapper from DatabaseSeeder
echo "Starting...\n";
try {
    \DB::transaction(function () {
        \DB::statement("SET LOCAL app.bypass_rls = 'true'");
        echo "Running PlatformSeeder...\n";
        (new \Database\Seeders\PlatformSeeder())->run();
        echo "PlatformSeeder OK. groups=" . \App\Domain\Establishment\Models\Group::count() . " plans=" . \App\Domain\Subscription\Models\Plan::count() . "\n";
        echo "Running IdentitySeeder...\n";
        (new \Database\Seeders\IdentitySeeder())->run();
        echo "IdentitySeeder OK. groups=" . \App\Domain\Establishment\Models\Group::count() . " estabs=" . \App\Domain\Establishment\Models\Establishment::count() . "\n";
    });
    echo "OUTER TX COMMITTED.\n";
} catch (Throwable $e) {
    echo "OUTER TX ERR: " . get_class($e) . " - " . $e->getMessage() . "\n";
    echo "  AT: " . $e->getFile() . ":" . $e->getLine() . "\n";
}
echo "groups after=" . \App\Domain\Establishment\Models\Group::count() . "\n";
echo "estabs after=" . \App\Domain\Establishment\Models\Establishment::count() . "\n";
echo "plans after=" . \App\Domain\Subscription\Models\Plan::count() . "\n";
echo "user_establishment after=" . \DB::table('user_establishment')->count() . "\n";
echo "user_roles after=" . \DB::table('user_roles')->count() . "\n";
