<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Owner data fix (Sprint 6B-1.3).
 *
 * Inserts the minimum data an owner needs to log in and use the
 * backoffice:
 *   - Sunrise Hospitality group (if missing)
 *   - Hôtel Sunrise Étoile establishment (if missing)
 *   - The owner user owner@hotel-erp.local (bcrypt of "owner")
 *   - The reception user reception@hotel-erp.local (bcrypt of "reception")
 *   - The legacy user_establishment pivots
 *   - The two user_roles per owner (group_admin + establishment_admin)
 *   - The receptionist role for the reception user
 *   - A BAR rate plan + 2 room categories (Standard, Deluxe) + 6 rooms
 *
 * Idempotent: re-running is safe. ALL operations run inside one
 * DB::transaction so the RLS bypass (SET LOCAL) is in scope.
 *
 * Run with:
 *   docker exec hotel-erp-api php artisan owner:fix-data
 */
class FixOwnerDataCommand extends Command
{
    protected $signature = 'owner:fix-data';
    protected $description = 'Insert the missing owner/reception users + pivots + roles (Sprint 6B-1.3).';

    public function handle(): int
    {
        DB::statement("SET app.bypass_rls = 'true'");

        DB::beginTransaction();
        try {
            // 1. Group
            $group = DB::table('groups')->where('name', 'Sunrise Hospitality')->first();
            if (! $group) {
                $groupId = (string) Str::uuid();
                DB::table('groups')->insert([
                    'id' => $groupId,
                    'name' => 'Sunrise Hospitality',
                    'legal_name' => 'Sunrise Hospitality SAS',
                    'country_code' => 'FR',
                    'status' => 'active',
                    'settings' => null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $group = (object) ['id' => $groupId];
            }
            $groupId = $group->id;
            $this->info("Group: $groupId");

            // 2. Establishment
            $est = DB::table('establishments')->where('name', 'Hôtel Sunrise Étoile')->where('group_id', $groupId)->first();
            if (! $est) {
                $estId = (string) Str::uuid();
                DB::table('establishments')->insert([
                    'id' => $estId,
                    'group_id' => $groupId,
                    'name' => 'Hôtel Sunrise Étoile',
                    'country_code' => 'FR',
                    'timezone' => 'Europe/Paris',
                    'currency' => 'EUR',
                    'star_rating' => 4,
                    'category' => 'RESORT',
                    'status' => 'active',
                    'check_in_time' => '15:00',
                    'check_out_time' => '11:00',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                $est = (object) ['id' => $estId];
            }
            $estId = $est->id;
            $this->info("Establishment: $estId");

            // 3. Owner + reception users
            $this->upsertUser(
                email: 'owner@hotel-erp.local',
                name: 'Hélène Martin',
                password: 'Demo1234!',
                isPlatformAdmin: false,
                vendorRole: null,
            );
            $this->upsertUser(
                email: 'reception@hotel-erp.local',
                name: 'Réceptionniste Demo',
                password: 'Demo1234!',
                isPlatformAdmin: false,
                vendorRole: null,
            );

            $owner = DB::table('users')->where('email', 'owner@hotel-erp.local')->first();
            $reception = DB::table('users')->where('email', 'reception@hotel-erp.local')->first();

            // 4. user_establishment pivots
            $this->upsertPivot($owner->id, $estId, 'owner');
            $this->upsertPivot($reception->id, $estId, 'receptionist');
            $this->info("Pivots OK");

            // 5. user_roles
            $this->upsertUserRole($owner->id, 'group_admin', $estId);
            $this->upsertUserRole($owner->id, 'establishment_admin', $estId);
            $this->upsertUserRole($reception->id, 'receptionist', $estId);
            $this->info("Roles OK");

            // 6. Rate plan
            $this->upsertRatePlan($estId);
            $this->info("Rate plan OK");

            // 7. Room categories + rooms
            $stdCatId = $this->upsertRoomCategory($estId, 'Standard', 'Chambre standard confortable', 2, 120.00, ['city']);
            $dlxCatId = $this->upsertRoomCategory($estId, 'Deluxe', 'Chambre deluxe avec vue', 3, 220.00, ['sea']);
            $this->seedRooms($estId, $stdCatId, $dlxCatId);
            $this->info("Rooms OK");

        } catch (\Throwable $e) {
            $this->error("FAILED: " . $e->getMessage());
            return self::FAILURE;
        } finally {
            DB::statement("RESET app.bypass_rls");
        }

        $this->newLine();
        $this->info("--- POST-RUN STATE ---");
        $this->line("groups:                  " . DB::table('groups')->count());
        $this->line("establishments:          " . DB::table('establishments')->count());
        $this->line("user_establishment:      " . DB::table('user_establishment')->count());
        $this->line("user_roles:              " . DB::table('user_roles')->count());
        $this->line("plans:                   " . DB::table('plans')->count());
        $this->line("users:                   " . DB::table('users')->count());
        $this->line("rate_plans:              " . DB::table('rate_plans')->count());
        $this->line("room_categories:         " . DB::table('room_categories')->count());
        $this->line("rooms:                   " . DB::table('rooms')->count());

        return self::SUCCESS;
    }

    private function upsertUser(string $email, string $name, string $password, bool $isPlatformAdmin, ?string $vendorRole): void
    {
        $existing = DB::table('users')->where('email', $email)->first();
        if ($existing) {
            $this->info("User $email already exists (id={$existing->id})");
            return;
        }
        DB::table('users')->insert([
            'id' => (string) Str::uuid(),
            'email' => $email,
            'name' => $name,
            'password' => Hash::make($password),
            'locale' => 'fr',
            'is_platform_admin' => $isPlatformAdmin,
            'vendor_role' => $vendorRole,
            'mfa_enabled' => false,
            'email_verified_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->info("User $email created");
    }

    private function upsertPivot(string $userId, string $estId, string $role): void
    {
        $exists = DB::table('user_establishment')
            ->where('user_id', $userId)
            ->where('establishment_id', $estId)
            ->exists();
        if ($exists) {
            return;
        }
        DB::table('user_establishment')->insert([
            'user_id' => $userId,
            'establishment_id' => $estId,
            'role' => $role,
            'department_id' => null,
            'active' => true,
            'joined_at' => now(),
            'left_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function upsertUserRole(string $userId, string $roleSlug, string $estId): void
    {
        $roleId = DB::table('roles')->where('slug', $roleSlug)->value('id');
        if (! $roleId) {
            $this->warn("Role $roleSlug not found, skipping");
            return;
        }
        $exists = DB::table('user_roles')
            ->where('user_id', $userId)
            ->where('role_id', $roleId)
            ->where('establishment_id', $estId)
            ->exists();
        if ($exists) {
            return;
        }
        DB::table('user_roles')->insert([
            'id' => (string) Str::uuid(),
            'user_id' => $userId,
            'role_id' => $roleId,
            'establishment_id' => $estId,
            'department_id' => null,
            'granted_by' => null,
            'granted_at' => now(),
            'expires_at' => null,
            'revoked_at' => null,
            'revoked_by' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function upsertRatePlan(string $estId): void
    {
        $exists = DB::table('rate_plans')
            ->where('code', 'BAR')
            ->where('establishment_id', $estId)
            ->exists();
        if ($exists) {
            return;
        }
        DB::table('rate_plans')->insert([
            'id' => (string) Str::uuid(),
            'establishment_id' => $estId,
            'code' => 'BAR',
            'name' => 'Best Available Rate',
            'description' => 'Plan tarifaire par défaut',
            'type' => 'BAR',
            'base_rate' => 120.00,
            'currency' => 'EUR',
            'is_public' => true,
            'is_sellable_on_ota' => true,
            'is_active' => true,
            'valid_from' => now()->toDateString(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function upsertRoomCategory(
        string $estId,
        string $name,
        string $description,
        int $capacity,
        float $baseRate,
        array $viewTypes,
    ): string {
        $existing = DB::table('room_categories')
            ->where('establishment_id', $estId)
            ->where('name', $name)
            ->first();
        if ($existing) {
            return $existing->id;
        }
        $id = (string) Str::uuid();
        DB::table('room_categories')->insert([
            'id' => $id,
            'establishment_id' => $estId,
            'name' => $name,
            'description' => $description,
            'standard_capacity' => $capacity,
            'base_rate' => $baseRate,
            'currency' => 'EUR',
            'status' => 'active',
            'max_occupancy' => $capacity,
            'max_adults' => $capacity,
            'max_children' => max(1, $capacity - 1),
            'view_types' => json_encode($viewTypes),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        return $id;
    }

    private function seedRooms(string $estId, string $stdCatId, string $dlxCatId): void
    {
        DB::table('rooms')->where('establishment_id', $estId)->delete();
        foreach (['101' => [1, $stdCatId, 2, 'DOUBLE', 'city'], '102' => [1, $stdCatId, 2, 'DOUBLE', 'city'], '103' => [1, $stdCatId, 2, 'DOUBLE', 'city'],
                 '201' => [2, $dlxCatId, 3, 'KING', 'sea'], '202' => [2, $dlxCatId, 3, 'KING', 'sea'], '203' => [2, $dlxCatId, 3, 'KING', 'sea']] as $number => [$floor, $catId, $cap, $bed, $view]) {
            DB::table('rooms')->insert([
                'id' => (string) Str::uuid(),
                'establishment_id' => $estId,
                'room_category_id' => $catId,
                'number' => $number,
                'floor' => $floor,
                'max_occupancy' => $cap,
                'bed_type' => $bed,
                'status' => 'vacant_clean',
                'view_type' => $view,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }
}
