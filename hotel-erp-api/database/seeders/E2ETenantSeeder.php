<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Establishment\Models\Brand;
use App\Domain\Establishment\Models\Department;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Identity\Models\Role;
use App\Domain\Identity\Models\User;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationLine;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use App\Domain\RoomCategory\Models\RoomCategory;
use App\Support\Ids\UuidV7;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * E2E test seeder — Sprint F1-T6 + F5-T3.
 *
 * Creates TWO distinct establishments ("Hotel Alpha" + "Hotel Beta")
 * with TWO distinct managers (managerA + managerB). The smoke Playwright
 * tests use this data to verify:
 *
 *   1. userA can list reservations in their own tenant (alpha)
 *   2. userA CANNOT read userB's tenant (beta) — 404 from RLS
 *   3. userA CANNOT modify userB's reservation — 403/404
 *   4. userA CAN modify their own reservation — 200
 *
 * Run with:
 *   php artisan db:seed --class=E2ETenantSeeder
 *
 * Idempotent: firstOrCreate everywhere.
 */
class E2ETenantSeeder extends Seeder
{
    public function run(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("SET app.bypass_rls = 'true'");
        }
        try {
            [$alpha, $managerA] = $this->seedTenant(
                groupName: 'E2E Alpha Group',
                establishmentName: 'Hotel Alpha E2E',
                establishmentCode: 'E2E-ALPHA',
                userEmail: 'managera@hotel-erp.local',
                userName: 'Manager Alpha',
            );

            [$beta, $managerB] = $this->seedTenant(
                groupName: 'E2E Beta Group',
                establishmentName: 'Hotel Beta E2E',
                establishmentCode: 'E2E-BETA',
                userEmail: 'managerb@hotel-erp.local',
                userName: 'Manager Beta',
            );

            $this->seedReservations($alpha, $managerA, $beta, $managerB);

            $this->command->info('E2ETenantSeeder: 2 tenants seeded.');
            $this->command->info('  - managera@hotel-erp.local (Demo1234!) — Hotel Alpha');
            $this->command->info('  - managerb@hotel-erp.local (Demo1234!) — Hotel Beta');
        } finally {
            if (DB::getDriverName() === 'pgsql') {
                DB::statement("RESET app.bypass_rls");
            }
        }
    }

    private function seedTenant(
        string $groupName,
        string $establishmentName,
        string $establishmentCode,
        string $userEmail,
        string $userName,
    ): array {
        // Brand + Group + Establishment.
        $brand = Brand::firstOrCreate(['name' => "Brand {$establishmentName}"]);
        $group = Group::firstOrCreate(['name' => $groupName]);
        $establishment = Establishment::firstOrCreate(
            ['code' => $establishmentCode],
            [
                'brand_id' => $group->brand_id ?? $brand->id,
                'name' => $establishmentName,
                'currency' => 'EUR',
                'country_code' => 'FR',
                'timezone' => 'Europe/Paris',
                'locale' => 'fr',
                'is_active' => true,
            ],
        );

        // Room category.
        $category = RoomCategory::firstOrCreate(
            ['establishment_id' => $establishment->id, 'code' => 'STD'],
            [
                'name' => 'Standard',
                'max_occupancy' => 2,
                'base_price' => 100.00,
                'bed_type' => 'queen',
                'is_active' => true,
            ],
        );

        // A few rooms.
        for ($i = 101; $i <= 105; $i++) {
            Room::firstOrCreate(
                ['establishment_id' => $establishment->id, 'number' => (string) $i],
                [
                    'room_category_id' => $category->id,
                    'status' => RoomStatus::VACANT_CLEAN,
                    'floor' => 1,
                    'is_pmr_accessible' => false,
                    'lamport_seq' => 0,
                ],
            );
        }

        // Department (used by reservation.reference prefix).
        Department::firstOrCreate(
            ['establishment_id' => $establishment->id, 'code' => 'REC'],
            ['name' => 'Réception', 'is_active' => true],
        );

        // User (manager) + role.
        $role = Role::firstOrCreate(['code' => 'MANAGER'], [
            'name' => 'Manager',
            'description' => 'Tenant manager (E2E)',
        ]);
        $user = User::firstOrCreate(['email' => $userEmail], [
            'name' => $userName,
            'password' => Hash::make('Demo1234!'),
            'locale' => 'fr',
            'is_active' => true,
            'is_platform_admin' => false,
        ]);
        $user->roles()->syncWithoutDetaching([$role->id]);
        $user->establishments()->syncWithoutDetaching([
            $establishment->id => ['role_code' => 'MANAGER', 'is_default' => true],
        ]);

        return [$establishment, $user];
    }

    private function seedReservations(
        Establishment $alpha,
        User $managerA,
        Establishment $beta,
        User $managerB,
    ): void {
        $now = now();

        // Alpha: 1 CONFIRMED reservation (will appear for userA).
        $lineAlpha = ReservationLine::firstOrCreate(
            ['establishment_id' => $alpha->id, 'reservation_id' => Reservation::where('reference', 'E2E-A-001')->value('id') ?? '00000000-0000-0000-0000-000000000000'],
            [],
        );

        $reservationAlpha = Reservation::firstOrCreate(
            ['reference' => 'E2E-A-001'],
            [
                'establishment_id' => $alpha->id,
                'guest_id' => UuidV7::generate(),
                'guest_full_name' => 'Guest Alpha E2E',
                'status' => 'CONFIRMED',
                'channel' => 'DIRECT',
                'check_in_date' => $now->toDateString(),
                'check_out_date' => $now->copy()->addDays(2)->toDateString(),
                'nights' => 2,
                'adults' => 2,
                'children' => 0,
                'infants' => 0,
                'currency' => 'EUR',
                'total_amount' => 200,
                'tax_amount' => 20,
                'nightly_rate' => 100,
                'line_total' => 200,
                'lamport_seq' => 0,
            ],
        );
        ReservationLine::firstOrCreate(
            ['establishment_id' => $alpha->id, 'reservation_id' => $reservationAlpha->id],
            [
                'check_in_date' => $reservationAlpha->check_in_date,
                'check_out_date' => $reservationAlpha->check_out_date,
                'nights' => 2,
                'adults' => 2,
                'children' => 0,
                'infants' => 0,
                'nightly_rate' => 100,
                'line_total' => 200,
                'status' => 'CONFIRMED',
                'lamport_seq' => 0,
            ],
        );

        // Beta: 1 CONFIRMED reservation (will appear only for userB).
        $reservationBeta = Reservation::firstOrCreate(
            ['reference' => 'E2E-B-001'],
            [
                'establishment_id' => $beta->id,
                'guest_id' => UuidV7::generate(),
                'guest_full_name' => 'Guest Beta E2E',
                'status' => 'CONFIRMED',
                'channel' => 'DIRECT',
                'check_in_date' => $now->toDateString(),
                'check_out_date' => $now->copy()->addDays(2)->toDateString(),
                'nights' => 2,
                'adults' => 2,
                'children' => 0,
                'infants' => 0,
                'currency' => 'EUR',
                'total_amount' => 200,
                'tax_amount' => 20,
                'nightly_rate' => 100,
                'line_total' => 200,
                'lamport_seq' => 0,
            ],
        );
        ReservationLine::firstOrCreate(
            ['establishment_id' => $beta->id, 'reservation_id' => $reservationBeta->id],
            [
                'check_in_date' => $reservationBeta->check_in_date,
                'check_out_date' => $reservationBeta->check_out_date,
                'nights' => 2,
                'adults' => 2,
                'children' => 0,
                'infants' => 0,
                'nightly_rate' => 100,
                'line_total' => 200,
                'status' => 'CONFIRMED',
                'lamport_seq' => 0,
            ],
        );
    }
}
