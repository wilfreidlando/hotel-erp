<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "=== HOTEL OWNER ===\n";
$u = \App\Domain\Identity\Models\User::where('email', 'owner@hotel-erp.local')->first();
if ($u) {
    echo "email: " . $u->email . "\n";
    echo "vendor_role: " . ($u->vendor_role?->value ?? 'none') . "\n";
    echo "establishments: ";
    foreach ($u->establishments as $e) {
        echo $e->name . " / pivot.role=" . $e->pivot->role . " | ";
    }
} else {
    echo "NOT FOUND\n";
}
echo "\n\n=== PLATFORM STAFF ===\n";
foreach (\App\Domain\Identity\Models\User::where('is_platform_admin', true)->get() as $u) {
    echo $u->email . " / " . ($u->vendor_role?->value ?? 'no role') . "\n";
}
echo "\n=== PLANS (public) ===\n";
foreach (\App\Domain\Subscription\Models\Plan::where('is_public', true)->orderBy('sort_order')->get() as $p) {
    echo $p->code . " | " . $p->name . " | " . $p->price . " EUR | trial " . $p->trial_days . "j\n";
}
echo "\n=== TENANTS ===\n";
foreach (\App\Domain\Establishment\Models\Group::all() as $g) {
    $count = $g->establishments()->count();
    echo $g->name . " ($count hotels)\n";
    foreach ($g->establishments as $e) {
        echo "  - " . $e->name . " (" . $e->country_code . ", " . $e->currency . ")\n";
    }
}
