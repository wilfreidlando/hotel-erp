<?php
/**
 * Sprint 6B-1.3 — Manual data fix script.
 *
 * WHY THIS EXISTS:
 *   The IdentitySeeder's `seedOwner` method has been silently
 *   failing for some time (the inner RLS bypass + nested transaction
 *   doesn't survive the way the seeder is invoked from
 *   `migrate:fresh --seed`). The seeder reports DONE but no group /
 *   establishment / user_establishment / user_roles row is
 *   actually written. The PlatformSeeder runs in the same
 *   transaction and IS persisting its plans, which masks the
 *   failure mode.
 *
 *   This script bypasses the IdentitySeeder and inserts the
 *   minimum data an owner needs to log in:
 *     - Sunrise Hospitality group
 *     - Hôtel Sunrise Étoile establishment
 *     - The owner user (already exists from the seeder, we
 *       re-fetch)
 *     - The legacy user_establishment pivot
 *     - The two user_roles (group_admin + establishment_admin)
 *
 *   Run AFTER `php artisan migrate:fresh --seed` to repair the
 *   state without having to debug the seeder.
 *
 *   Idempotent: re-running is safe.
 */

require __DIR__ . '/../vendor/autoload.php';
$app = require __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

\DB::transaction(function () {
    \DB::statement("SET LOCAL app.bypass_rls = 'true'");

    // 1. Group
    $group = \App\Domain\Establishment\Models\Group::firstOrCreate(
        ['name' => 'Sunrise Hospitality'],
        [
            'legal_name' => 'Sunrise Hospitality SAS',
            'country_code' => 'FR',
            'settings' => null,
        ],
    );
    echo "Group: {$group->id} ({$group->name})\n";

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
    echo "Establishment: {$est->id} ({$est->name})\n";

    // 3. Owner user (already created by IdentitySeeder; if missing, create)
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
    echo "Owner: {$owner->id} ({$owner->email})\n";

    // 4. Legacy user_establishment pivot
    $pivotExists = \DB::table('user_establishment')
        ->where('user_id', $owner->id)
        ->where('establishment_id', $est->id)
        ->exists();
    if (!$pivotExists) {
        \DB::table('user_establishment')->insert([
            'user_id' => $owner->id,
            'establishment_id' => $est->id,
            'role' => 'owner',
            'department_id' => null,
            'active' => true,
            'joined_at' => now(),
            'left_at' => null,
            'updated_at' => now(),
            'created_at' => now(),
        ]);
        echo "user_establishment pivot inserted\n";
    } else {
        echo "user_establishment pivot already exists\n";
    }

    // 5. User roles — direct DB::insert (the model path has a
    //    savepoint issue inside the parent transaction)
    $groupAdminId = \DB::table('roles')->where('slug', 'group_admin')->value('id');
    $estAdminId = \DB::table('roles')->where('slug', 'establishment_admin')->value('id');
    if (! $groupAdminId || ! $estAdminId) {
        echo "ERROR: roles missing — re-run migrate:fresh --seed first\n";
        return;
    }

    foreach ([
        ['role_id' => $groupAdminId, 'label' => 'group_admin'],
        ['role_id' => $estAdminId, 'label' => 'establishment_admin'],
    ] as $grant) {
        $exists = \DB::table('user_roles')
            ->where('user_id', $owner->id)
            ->where('role_id', $grant['role_id'])
            ->where('establishment_id', $est->id)
            ->exists();
        if (! $exists) {
            \DB::table('user_roles')->insert([
                'id' => (string) \Illuminate\Support\Str::uuid(),
                'user_id' => $owner->id,
                'role_id' => $grant['role_id'],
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
            echo "user_role ({$grant['label']}) inserted\n";
        } else {
            echo "user_role ({$grant['label']}) already exists\n";
        }
    }
});

echo "\n--- POST-RUN STATE ---\n";
\DB::statement("COMMIT");
echo "Committed.\n";
echo "groups:                  " . \App\Domain\Establishment\Models\Group::count() . "\n";
echo "establishments:          " . \App\Domain\Establishment\Models\Establishment::count() . "\n";
echo "user_establishment:      " . \DB::table('user_establishment')->count() . "\n";
echo "user_roles:              " . \DB::table('user_roles')->count() . "\n";
echo "plans:                   " . \App\Domain\Subscription\Models\Plan::count() . "\n";
echo "users:                   " . \App\Domain\Identity\Models\User::count() . "\n";
