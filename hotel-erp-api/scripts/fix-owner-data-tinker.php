<?php
/**
 * Owner data fix using Laravel's artisan command.
 *
 * This bypasses the broken IdentitySeeder and uses Laravel's
 * own connection + Eloquent (which handles RLS bypass correctly
 * because it goes through the connection pool, not raw psql).
 *
 * Run with:
 *   docker compose -f docker-compose.api.yml exec -T -w /var/www/html api \
 *     php artisan tinker --execute="require 'scripts/fix-owner-data-tinker.php';"
 *
 * The whole thing runs inside ONE DB::transaction() so the
 * `SET LOCAL app.bypass_rls = 'true'` is visible to every
 * statement in the transaction.
 */

use Illuminate\Support\Facades\DB;

DB::transaction(function () {
    DB::statement("SET LOCAL app.bypass_rls = 'true'");

// 1. Group
$group = \App\Domain\Establishment\Models\Group::firstOrCreate(
    ['name' => 'Sunrise Hospitality'],
    [
        'legal_name' => 'Sunrise Hospitality SAS',
        'country_code' => 'FR',
        'status' => 'active',
    ],
);
echo "Group: {$group->id}\n";

// 2. Establishment
$est = \App\Domain\Establishment\Models\Establishment::firstOrCreate(
    ['name' => 'Hôtel Sunrise Étoile', 'group_id' => $group->id],
    [
        'country_code' => 'FR',
        'timezone' => 'Europe/Paris',
        'currency' => 'EUR',
        'star_rating' => 4,
        'category' => 'RESORT',
        'status' => 'active',
    ],
);
echo "Est: {$est->id}\n";

// 3. Owner user (force-delete any existing, including soft-deleted,
//    then create with fixed UUID)
\App\Domain\Identity\Models\User::withTrashed()
    ->whereIn('email', ['owner@hotel-erp.local', 'reception@hotel-erp.local'])
    ->forceDelete();
$owner = new \App\Domain\Identity\Models\User();
$owner->id = '00000000-0000-0000-0000-00000000b001';
$owner->email = 'owner@hotel-erp.local';
$owner->name = 'Hélène Martin';
$owner->password = bcrypt('owner');
$owner->locale = 'fr';
$owner->is_platform_admin = false;
$owner->email_verified_at = now();
$owner->save();

$reception = new \App\Domain\Identity\Models\User();
$reception->id = '00000000-0000-0000-0000-00000000b002';
$reception->email = 'reception@hotel-erp.local';
$reception->name = 'Réceptionniste Demo';
$reception->password = bcrypt('reception');
$reception->locale = 'fr';
$reception->is_platform_admin = false;
$reception->email_verified_at = now();
$reception->save();
echo "Owner: {$owner->id}\n";
echo "Reception: {$reception->id}\n";

// 4. user_establishment
DB::table('user_establishment')->insert([
    ['user_id' => $owner->id, 'establishment_id' => $est->id, 'role' => 'owner', 'active' => true, 'joined_at' => now(), 'created_at' => now(), 'updated_at' => now()],
    ['user_id' => $reception->id, 'establishment_id' => $est->id, 'role' => 'receptionist', 'active' => true, 'joined_at' => now(), 'created_at' => now(), 'updated_at' => now()],
]);
echo "Pivots OK\n";

// 5. user_roles
$groupAdmin = \App\Domain\Identity\Models\Role::where('slug', 'group_admin')->first();
$estAdmin = \App\Domain\Identity\Models\Role::where('slug', 'establishment_admin')->first();
$recepRole = \App\Domain\Identity\Models\Role::where('slug', 'receptionist')->first();

DB::table('user_roles')->insert([
    ['id' => \Illuminate\Support\Str::uuid()->toString(), 'user_id' => $owner->id, 'role_id' => $groupAdmin->id, 'establishment_id' => $est->id, 'granted_at' => now(), 'created_at' => now(), 'updated_at' => now()],
    ['id' => \Illuminate\Support\Str::uuid()->toString(), 'user_id' => $owner->id, 'role_id' => $estAdmin->id, 'establishment_id' => $est->id, 'granted_at' => now(), 'created_at' => now(), 'updated_at' => now()],
    ['id' => \Illuminate\Support\Str::uuid()->toString(), 'user_id' => $reception->id, 'role_id' => $recepRole->id, 'establishment_id' => $est->id, 'granted_at' => now(), 'created_at' => now(), 'updated_at' => now()],
]);
echo "Roles OK\n";

// 6. Rate plan (model has fillable on a limited set — use DB::table
// to avoid the MassAssignmentException on description / is_public)
$exists = DB::table('rate_plans')
    ->where('code', 'BAR')
    ->where('establishment_id', $est->id)
    ->exists();
if (! $exists) {
    DB::table('rate_plans')->insert([
        'id' => \Illuminate\Support\Str::uuid()->toString(),
        'establishment_id' => $est->id,
        'code' => 'BAR',
        'name' => 'Best Available Rate',
        'description' => 'Plan tarifaire par défaut',
        'type' => 'BAR',
        'currency' => 'EUR',
        'is_public' => true,
        'is_sellable_on_ota' => true,
        'is_active' => true,
        'valid_from' => now()->toDateString(),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}
echo "Rate plan OK\n";

// 7. Room categories (use raw DB to avoid fillable issues)
foreach ([
    ['name' => 'Standard', 'desc' => 'Chambre standard confortable', 'cap' => 2, 'rate' => 120.00, 'view' => 'city'],
    ['name' => 'Deluxe', 'desc' => 'Chambre deluxe avec vue', 'cap' => 3, 'rate' => 220.00, 'view' => 'sea'],
] as $c) {
    $exists = DB::table('room_categories')
        ->where('establishment_id', $est->id)
        ->where('name', $c['name'])
        ->exists();
    if (! $exists) {
        DB::table('room_categories')->insert([
            'id' => \Illuminate\Support\Str::uuid()->toString(),
            'establishment_id' => $est->id,
            'name' => $c['name'],
            'description' => $c['desc'],
            'standard_capacity' => $c['cap'],
            'base_rate' => $c['rate'],
            'currency' => 'EUR',
            'status' => 'active',
            'max_occupancy' => $c['cap'],
            'max_adults' => $c['cap'],
            'max_children' => $c['cap'] - 1,
            'view_types' => json_encode([$c['view']]),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
echo "Room categories OK\n";

// 8. Rooms (delete first to avoid unique constraint)
$stdCat = DB::table('room_categories')->where('establishment_id', $est->id)->where('name', 'Standard')->first();
$dlxCat = DB::table('room_categories')->where('establishment_id', $est->id)->where('name', 'Deluxe')->first();
DB::table('rooms')->where('establishment_id', $est->id)->delete();
foreach (['101', '102', '103'] as $n) {
    DB::table('rooms')->insert([
        'id' => \Illuminate\Support\Str::uuid()->toString(),
        'establishment_id' => $est->id,
        'room_category_id' => $stdCat->id,
        'number' => $n,
        'floor' => 1,
        'max_occupancy' => 2,
        'bed_type' => 'DOUBLE',
        'status' => 'vacant_clean',
        'view_type' => 'city',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}
foreach (['201', '202', '203'] as $n) {
    DB::table('rooms')->insert([
        'id' => \Illuminate\Support\Str::uuid()->toString(),
        'establishment_id' => $est->id,
        'room_category_id' => $dlxCat->id,
        'number' => $n,
        'floor' => 2,
        'max_occupancy' => 3,
        'bed_type' => 'KING',
        'status' => 'vacant_clean',
        'view_type' => 'sea',
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}
echo "Rooms OK\n";

echo "\n--- DONE ---\n";
}); // end DB::transaction

echo "groups:                  " . \App\Domain\Establishment\Models\Group::count() . "\n";
echo "establishments:          " . \App\Domain\Establishment\Models\Establishment::count() . "\n";
echo "user_establishment:      " . DB::table('user_establishment')->count() . "\n";
echo "user_roles:              " . DB::table('user_roles')->count() . "\n";
echo "plans:                   " . \App\Domain\Subscription\Models\Plan::count() . "\n";
echo "users:                   " . \App\Domain\Identity\Models\User::count() . "\n";
echo "rate_plans:              " . \App\Domain\Rate\Models\RatePlan::count() . "\n";
echo "room_categories:         " . \App\Domain\RoomCategory\Models\RoomCategory::count() . "\n";
echo "rooms:                   " . \App\Domain\Room\Models\Room::count() . "\n";
