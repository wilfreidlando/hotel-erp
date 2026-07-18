<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

// Test: does the data persist within the SAME exec, just AFTER the seeder?
echo "=== before migrate:fresh --seed ===\n";
echo "groups: " . DB::table('groups')->count() . "\n";

// Run the migrate:fresh --seed command
echo "\n=== running migrate:fresh --seed ===\n";
Artisan::call('migrate:fresh', ['--seed' => true, '--force' => true]);
echo Artisan::output();

// Now check the data INSIDE THE SAME EXEC (same connection, same transaction context)
echo "\n=== immediately after ===\n";
echo "groups: " . DB::table('groups')->count() . "\n";
echo "users: " . DB::table('users')->count() . "\n";
echo "user_establishment: " . DB::table('user_establishment')->count() . "\n";
echo "rooms: " . DB::table('rooms')->count() . "\n";
