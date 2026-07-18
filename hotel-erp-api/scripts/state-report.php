<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "groups:                 " . \App\Domain\Establishment\Models\Group::count() . "\n";
echo "estabs:                 " . \App\Domain\Establishment\Models\Establishment::count() . "\n";
echo "users:                  " . \App\Domain\Identity\Models\User::count() . "\n";
echo "plans:                  " . \App\Domain\Subscription\Models\Plan::count() . "\n";
echo "departments:            " . \App\Domain\Establishment\Models\Department::count() . "\n";
echo "rooms:                  " . \App\Domain\Room\Models\Room::count() . "\n";
echo "rate_plans:             " . \App\Domain\Rate\Models\RatePlan::count() . "\n";
echo "user_estab:             " . \DB::table('user_establishment')->count() . "\n";
echo "user_roles:             " . \DB::table('user_roles')->count() . "\n";

echo "\n--- USERS ---\n";
foreach (\App\Domain\Identity\Models\User::all() as $u) {
    echo "  {$u->email} / platform=" . ($u->is_platform_admin ? 'Y' : 'N') . " / vendor=" . ($u->vendor_role?->value ?? '-') . "\n";
}

echo "\n--- GROUPS ---\n";
foreach (\App\Domain\Establishment\Models\Group::all() as $g) {
    echo "  {$g->name} ({$g->id})\n";
}

echo "\n--- ESTABLISHMENTS ---\n";
foreach (\App\Domain\Establishment\Models\Establishment::all() as $e) {
    echo "  {$e->name} ({$e->id}) group={$e->group_id}\n";
}
