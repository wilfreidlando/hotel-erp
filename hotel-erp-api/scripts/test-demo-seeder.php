<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Artisan;

echo "=== running DemoDataSeeder only ===\n";
try {
    Artisan::call('db:seed', ['--class' => 'Database\\Seeders\\DemoDataSeeder', '--force' => true]);
    echo Artisan::output();
} catch (\Throwable $e) {
    echo "ERR: " . $e->getMessage() . "\n";
    echo "FILE: " . $e->getFile() . ":" . $e->getLine() . "\n";
}

echo "\n=== counts after ===\n";
echo "departments: " . \Illuminate\Support\Facades\DB::table('departments')->count() . "\n";
echo "terminals:   " . \Illuminate\Support\Facades\DB::table('terminals')->count() . "\n";
echo "room_categories: " . \Illuminate\Support\Facades\DB::table('room_categories')->count() . "\n";
echo "rooms: " . \Illuminate\Support\Facades\DB::table('rooms')->count() . "\n";
echo "rate_plans: " . \Illuminate\Support\Facades\DB::table('rate_plans')->count() . "\n";
echo "daily_rates: " . \Illuminate\Support\Facades\DB::table('daily_rates')->count() . "\n";
