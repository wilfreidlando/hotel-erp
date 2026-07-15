<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Identity\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Seeds a minimal dev environment: a platform admin, a group, an
 * establishment, and a few departments + a terminal — enough to
 * exercise the API locally and run the test suite.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Platform admin — used to onboard the first group/establishment
        User::firstOrCreate(
            ['email' => 'admin@hotel-erp.local'],
            [
                'name' => 'Platform Admin',
                'password' => Hash::make('admin'),
                'is_platform_admin' => true,
                'email_verified_at' => now(),
                'locale' => 'fr',
            ],
        );

        $group = Group::factory()->create([
            'name' => 'Sunrise Hospitality',
            'country_code' => 'FR',
        ]);

        $establishment = Establishment::factory()->create([
            'group_id' => $group->id,
            'name' => 'Hôtel Sunrise Étoile',
            'country_code' => 'FR',
            'timezone' => 'Europe/Paris',
            'currency' => 'EUR',
        ]);

        // Standard departments
        foreach (['RECEPTION', 'HOUSEKEEPING', 'FN_B', 'MAINTENANCE', 'COMPTABILITE'] as $code) {
            \App\Domain\Establishment\Models\Department::create([
                'establishment_id' => $establishment->id,
                'code' => $code,
                'name' => match ($code) {
                    'RECEPTION' => 'Réception',
                    'HOUSEKEEPING' => 'Étage / Gouvernante',
                    'FN_B' => 'Restauration & Bar',
                    'MAINTENANCE' => 'Service technique',
                    'COMPTABILITE' => 'Comptabilité',
                },
                'is_operational' => in_array($code, ['RECEPTION', 'HOUSEKEEPING', 'FN_B', 'MAINTENANCE'], true),
            ]);
        }

        // A test terminal
        \App\Domain\Establishment\Models\Terminal::create([
            'establishment_id' => $establishment->id,
            'name' => 'Reception Desk 1',
            'type' => 'reception',
            'device_id' => 'test-device-001',
            'platform' => 'web',
            'status' => 'active',
            'capabilities' => ['checkin', 'checkout', 'view_reservations'],
        ]);
    }
}
