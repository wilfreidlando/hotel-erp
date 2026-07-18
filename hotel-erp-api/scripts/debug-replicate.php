<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

\DB::transaction(function () {
    \DB::statement("SET LOCAL app.bypass_rls = 'true'");

    // First: clear any existing user_roles for this test
    \DB::table('user_roles')->truncate();

    // Replicate the IdentitySeeder::seedOwner flow step by step
    $group = \App\Domain\Establishment\Models\Group::firstOrCreate(
        ['name' => 'Sunrise Hospitality'],
        ['country_code' => 'FR', 'legal_name' => 'Sunrise Hospitality SAS'],
    );
    echo "Group created: " . $group->id . "\n";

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
    echo "Establishment created: " . $est->id . "\n";

    $owner = \App\Domain\Identity\Models\User::firstOrCreate(
        ['email' => 'owner@hotel-erp.local'],
        [
            'name' => 'Hélène Martin',
            'password' => \Illuminate\Support\Facades\Hash::make('owner'),
            'is_platform_admin' => false,
            'email_verified_at' => now(),
            'locale' => 'fr',
        ],
    );
    echo "Owner: " . $owner->id . "\n";

    // Legacy pivot
    \DB::table('user_establishment')->updateOrInsert(
        ['user_id' => $owner->id, 'establishment_id' => $est->id],
        [
            'role' => 'owner',
            'department_id' => null,
            'active' => true,
            'joined_at' => now(),
            'left_at' => null,
            'updated_at' => now(),
            'created_at' => now(),
        ],
    );
    echo "User_establishment created.\n";

    // Direct DB query for roles
    $groupAdminId = \DB::table('roles')->where('slug', 'group_admin')->value('id');
    $estAdminId = \DB::table('roles')->where('slug', 'establishment_admin')->value('id');
    echo "group_admin id=" . $groupAdminId . "\n";
    echo "establishment_admin id=" . $estAdminId . "\n";

    if ($groupAdminId === $estAdminId) {
        echo "ERROR: same role id for both!\n";
    }

    // Direct insert
    echo "Inserting user_roles with (user=$owner->id, role=$groupAdminId, estab=$est->id)...\n";
    try {
        \DB::table('user_roles')->insert([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'user_id' => $owner->id,
            'role_id' => $groupAdminId,
            'establishment_id' => $est->id,
            'department_id' => null,
            'granted_by' => null,
            'granted_at' => now(),
            'expires_at' => null,
            'revoked_at' => null,
            'revoked_by' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        echo "Insert group_admin OK.\n";
    } catch (\Throwable $e) {
        echo "Insert group_admin FAILED: " . $e->getMessage() . "\n";
    }

    echo "Inserting user_roles with (user=$owner->id, role=$estAdminId, estab=$est->id)...\n";
    try {
        \DB::table('user_roles')->insert([
            'id' => (string) \Illuminate\Support\Str::uuid(),
            'user_id' => $owner->id,
            'role_id' => $estAdminId,
            'establishment_id' => $est->id,
            'department_id' => null,
            'granted_by' => null,
            'granted_at' => now(),
            'expires_at' => null,
            'revoked_at' => null,
            'revoked_by' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        echo "Insert establishment_admin OK.\n";
    } catch (\Throwable $e) {
        echo "Insert establishment_admin FAILED: " . $e->getMessage() . "\n";
    }

    echo "user_roles count=" . \DB::table('user_roles')->count() . "\n";
});
echo "TX COMMITTED\n";
echo "FINAL: groups=" . \App\Domain\Establishment\Models\Group::count() . "\n";
echo "FINAL: user_roles=" . \DB::table('user_roles')->count() . "\n";
