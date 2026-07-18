<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "groups=" . \App\Domain\Establishment\Models\Group::count() . PHP_EOL;
echo "estabs=" . \App\Domain\Establishment\Models\Establishment::count() . PHP_EOL;
echo "user_establishment rows=" . \DB::table('user_establishment')->count() . PHP_EOL;
echo "user_roles rows=" . \DB::table('user_roles')->count() . PHP_EOL;
echo "plans rows=" . \App\Domain\Subscription\Models\Plan::count() . PHP_EOL;
foreach (\App\Domain\Subscription\Models\Plan::all() as $p) {
    echo "  - " . $p->code . " / is_public=" . ($p->is_public ? 'true' : 'false') . " / sort_order=" . ($p->sort_order ?? 'null') . PHP_EOL;
}
