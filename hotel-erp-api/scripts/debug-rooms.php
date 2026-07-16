<?php
require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

// Simulate request context
app()->instance('tenancy.disabled', true);
\DB::statement("SET app.bypass_rls = 'true'");

$cat = \App\Domain\RoomCategory\Models\RoomCategory::first();
echo "First category id = " . ($cat?->id ?? 'NULL') . "\n";

$rooms = \App\Domain\Room\Models\Room::count();
echo "Room count (without tenancy): " . $rooms . "\n";

if ($cat) {
    $roomsByCat = \App\Domain\Room\Models\Room::where('room_category_id', $cat->id)->count();
    echo "Rooms in first category: " . $roomsByCat . "\n";
}

// Now with tenancy context set
$context = app(\App\Support\Tenancy\Contracts\TenancyContext::class);
$establishment = \App\Domain\Establishment\Models\Establishment::first();
echo "Establishment id = " . $establishment->id . "\n";

$ref = new \ReflectionClass($context);
$prop = $ref->getProperty('establishmentId');
$prop->setAccessible(true);
$prop->setValue($context, $establishment->id);
echo "Set context to establishment_id={$establishment->id}\n";

// Unset tenancy.disabled
app()->forgetInstance('tenancy.disabled');
app()->instance('tenancy.disabled', false);

try {
    $count = \App\Domain\Room\Models\Room::where('room_category_id', $cat->id)->count();
    echo "With tenancy set, Room::where count = " . $count . "\n";
} catch (\Throwable $e) {
    echo "With tenancy set ERROR: " . $e->getMessage() . "\n";
}
