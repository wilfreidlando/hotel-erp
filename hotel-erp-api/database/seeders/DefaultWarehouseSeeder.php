<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Inventory\Enums\WarehouseKind;
use App\Domain\Inventory\Models\StockWarehouse;
use App\Support\Ids\UuidV7;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeds the mandatory warehouses for every establishment.
 * ADR-0027 §3 — every establishment MUST have at least KITCHEN + BAR.
 *
 * Runs OUTSIDE the tenant scope: seeders operate at platform
 * level. We use `withoutTenancy()` so the global RLS doesn't hide
 * the multi-tenant list.
 */
class DefaultWarehouseSeeder extends Seeder
{
    public function run(): void
    {
        $defaultKinds = [
            WarehouseKind::KITCHEN,
            WarehouseKind::BAR,
            WarehouseKind::TECHNIQUE,
            WarehouseKind::ECONOMAT,
        ];

        // Bypass RLS for the duration of the seeding query.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("SET LOCAL app.bypass_rls = 'true'");
        }

        Establishment::withoutTenancy()->chunk(100, function ($establishments) use ($defaultKinds): void {
            foreach ($establishments as $est) {
                foreach ($defaultKinds as $kind) {
                    $existing = StockWarehouse::withoutTenancy()
                        ->where('establishment_id', $est->id)
                        ->where('kind', $kind->value)
                        ->first();
                    if ($existing !== null) {
                        continue;
                    }
                    StockWarehouse::withoutTenancy()->create([
                        'id' => UuidV7::generate(),
                        'establishment_id' => $est->id,
                        'code' => $kind->value . '-MAIN',
                        'name' => match ($kind) {
                            WarehouseKind::KITCHEN => 'Cuisine principale',
                            WarehouseKind::BAR => 'Bar principal',
                            WarehouseKind::TECHNIQUE => 'Stock technique',
                            WarehouseKind::ECONOMAT => 'Économat',
                            default => $kind->value,
                        },
                        'kind' => $kind->value,
                        'is_active' => true,
                    ]);
                }
            }
        });
    }
}
