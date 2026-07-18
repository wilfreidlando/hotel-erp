<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

\DB::statement("SET LOCAL app.bypass_rls = 'true'");
\App\Domain\Establishment\Models\Group::firstOrCreate(
    ['name' => 'TEST_GROUP_PERSIST'],
    ['country_code' => 'FR'],
);
echo "Inserted, count=" . \App\Domain\Establishment\Models\Group::count() . "\n";
