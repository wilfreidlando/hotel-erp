<?php
require_once __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(\Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();
\DB::statement("SET app.bypass_rls = 'true'");
echo "RoomCategory count (without tenancy): " . \App\Domain\RoomCategory\Models\RoomCategory::withoutTenancy()->count() . "\n";
echo "RoomCategory count (with tenancy): " . \App\Domain\RoomCategory\Models\RoomCategory::count() . "\n";
echo "Room count (with tenancy): " . \App\Domain\Room\Models\Room::count() . "\n";
echo "ReservationLine count (with tenancy): " . \App\Domain\Reservation\Models\ReservationLine::count() . "\n";
