<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Identity\Models\User;
use App\Domain\Rate\Models\RatePlan;
use App\Domain\Room\Models\Room;
use App\Domain\Room\Models\RoomStatus;
use App\Domain\RoomCategory\Models\RoomCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Comprehensive dev fixture seed.
 *
 * Seeds the full data chain needed by the smoke tests:
 *
 *   1. A platform admin (admin@hotel-erp.local / admin)
 *   2. A group (Sunrise Hospitality)
 *   3. An establishment (Hôtel Sunrise Étoile)
 *   4. 5 departments (RECEPTION, HOUSEKEEPING, FN_B, MAINTENANCE, COMPTABILITE)
 *   5. 1 terminal (Reception Desk 1)
 *   6. 2 room categories (Standard + Deluxe)
 *   7. 6 physical rooms (3 standard, 3 deluxe)
 *   8. 1 rate plan (BAR — best available rate) with daily rates
 *
 * Re-runnable: every entry uses `firstOrCreate` / `updateOrCreate` so
 * subsequent runs are idempotent.
 *
 * MUST run inside a transaction with `app.bypass_rls = true` (set by
 * the seeder orchestration in DatabaseSeeder).
 */
class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $group = Group::firstOrCreate(
            ['name' => 'Sunrise Hospitality'],
            ['country_code' => 'FR', 'legal_name' => 'Sunrise Hospitality SAS'],
        );

        $establishment = Establishment::firstOrCreate(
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

        // The admin user (the PlatformSeeder is authoritative; we
        // only re-create the row here so `migrate:fresh` on a fresh
        // volume still works even if the seeders run in isolation).
        // Password is 9+ chars to satisfy the frontend login form
        // minLength=8 validation (see PlatformSeeder for context).
        User::firstOrCreate(
            ['email' => 'admin@hotel-erp.local'],
            [
                'name' => 'Platform Admin',
                'password' => Hash::make('Demo1234!'),
                'is_platform_admin' => true,
                'email_verified_at' => now(),
                'locale' => 'fr',
            ],
        );

        // Demo reception user (non-admin)
        User::firstOrCreate(
            ['email' => 'reception@hotel-erp.local'],
            [
                'name' => 'Réceptionniste Demo',
                'password' => Hash::make('Demo1234!'),
                'is_platform_admin' => false,
                'email_verified_at' => now(),
                'locale' => 'fr',
            ],
        );

        // Departments
        $departments = [
            ['RECEPTION', 'Réception'],
            ['HOUSEKEEPING', 'Étage / Gouvernante'],
            ['FN_B', 'Restauration & Bar'],
            ['MAINTENANCE', 'Service technique'],
            ['COMPTABILITE', 'Comptabilité'],
        ];
        foreach ($departments as [$code, $name]) {
            \App\Domain\Establishment\Models\Department::firstOrCreate(
                ['establishment_id' => $establishment->id, 'code' => $code],
                [
                    'name' => $name,
                    'is_operational' => in_array($code, ['RECEPTION', 'HOUSEKEEPING', 'FN_B', 'MAINTENANCE'], true),
                ],
            );
        }

        $reception = \App\Domain\Establishment\Models\Department::where('establishment_id', $establishment->id)
            ->where('code', 'RECEPTION')->first();

        // Terminal (device_id must be globally unique per Postgres
        // uniqueness constraint). Use the establishment id prefix to
        // avoid collisions across re-seeds.
        \App\Domain\Establishment\Models\Terminal::firstOrCreate(
            ['establishment_id' => $establishment->id, 'device_id' => 'test-device-' . substr($establishment->id, 0, 8)],
            [
                'department_id' => $reception?->id,
                'name' => 'Reception Desk 1',
                'type' => 'reception',
                'platform' => 'web',
                'status' => 'active',
                'capabilities' => ['checkin', 'checkout', 'view_reservations'],
            ],
        );

        // Room categories — column list mirrors the actual schema
        // (base table + `2026_07_14_000007_extend_room_categories_with_pricing_and_views`).
        // We do not seed `currency` (lives on the rate plan, not on the
        // category) nor `commercial_description` (out of MVP scope).
        $standard = RoomCategory::firstOrCreate(
            ['establishment_id' => $establishment->id, 'name' => 'Standard'],
            [
                'description' => 'Chambre standard confortable',
                'standard_capacity' => 2,
                'max_occupancy' => 2,
                'max_adults' => 2,
                'max_children' => 1,
                'base_rate' => '120.00',
                'extra_person_rate' => '30.00',
                'child_rate' => '15.00',
                'bed_type' => 'double',
                'default_view' => 'city',
                'view_types' => json_encode(['city']),
                'status' => 'active',
            ],
        );

        $deluxe = RoomCategory::firstOrCreate(
            ['establishment_id' => $establishment->id, 'name' => 'Deluxe'],
            [
                'description' => 'Chambre deluxe avec vue',
                'standard_capacity' => 2,
                'max_occupancy' => 3,
                'max_adults' => 3,
                'max_children' => 2,
                'base_rate' => '220.00',
                'extra_person_rate' => '45.00',
                'child_rate' => '20.00',
                'bed_type' => 'king',
                'default_view' => 'sea',
                'view_types' => json_encode(['sea', 'city']),
                'status' => 'active',
            ],
        );

        // Physical rooms
        $roomTemplates = [
            ['101', 'STD', $standard->id, 'DOUBLE', 'city'],
            ['102', 'STD', $standard->id, 'DOUBLE', 'city'],
            ['103', 'STD', $standard->id, 'DOUBLE', 'city'],
            ['201', 'DLX', $deluxe->id, 'KING', 'sea'],
            ['202', 'DLX', $deluxe->id, 'KING', 'sea'],
            ['203', 'DLX', $deluxe->id, 'KING', 'sea'],
        ];
        foreach ($roomTemplates as [$number, $code, $categoryId, $bedType, $viewType]) {
            Room::firstOrCreate(
                ['establishment_id' => $establishment->id, 'number' => $number],
                [
                    'room_category_id' => $categoryId,
                    'floor' => (int) substr($number, 0, 1),
                    'building' => 'Bâtiment A',
                    'max_occupancy' => $code === 'DLX' ? 3 : 2,
                    'bed_type' => $bedType,
                    'status' => RoomStatus::VACANT_CLEAN->value,
                    'smoking_policy' => 'non_smoking',
                    'view_type' => $viewType,
                    'area_sqm' => $code === 'DLX' ? 28.5 : 18.0,
                ],
            );
        }

        // Rate plan (BAR — best available rate). Schema columns
        // (per `2026_07_14_170000_create_rate_plans_table.php`):
        // code, name, type, base_rate, currency, valid_from/valid_to,
        // is_active, sort_order.
            $ratePlan = RatePlan::firstOrCreate(
                ['establishment_id' => $establishment->id, 'code' => 'BAR'],
                [
                    'name' => 'Best Available Rate',
                    'type' => 'BAR',
                    'base_rate' => 120.00,
                    'currency' => 'EUR',
                    'valid_from' => Carbon::today()->toDateString(),
                    'valid_to' => null,
                    'is_active' => true,
                ],
            );

        // Rate plan × room category pivot (real schema columns).
        // The pivot table `rate_plan_room_categories` exists in the
        // schema but no Eloquent model exists yet — use raw DB inserts
        // for now. A `RatePlanRoomCategory` model is on the roadmap
        // (see ADR-0013, Wave A ticket #5).
        foreach ([$standard, $deluxe] as $cat) {
            \DB::table('rate_plan_room_categories')->insertOrIgnore([
                'id' => (string) Str::uuid(),
                'rate_plan_id' => $ratePlan->id,
                'room_category_id' => $cat->id,
                'establishment_id' => $establishment->id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Daily rates for the next 365 days. Real schema columns:
        // rate_plan_id, room_category_id, date, rate, available_rooms,
        // closed_to_arrival, closed_to_departure.
        $start = Carbon::today();
        $end = Carbon::today()->addDays(365);
        $baseRates = [
            $standard->id => 120.0,
            $deluxe->id => 220.0,
        ];
        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            foreach ([$standard, $deluxe] as $cat) {
                $rate = (float) $baseRates[$cat->id];
                \App\Domain\Rate\Models\DailyRate::firstOrCreate(
                    [
                        'rate_plan_id' => $ratePlan->id,
                        'room_category_id' => $cat->id,
                        'rate_date' => $d->toDateString(),
                    ],
                    [
                        'establishment_id' => $establishment->id,
                        'price' => $rate,
                        'currency' => 'EUR',
                        'metadata' => json_encode([]),
                    ],
                );
            }
        }
    }
}
