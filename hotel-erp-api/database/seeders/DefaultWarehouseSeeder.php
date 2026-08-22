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
            // Chantier 9 (M34-1 : « cuisine, bar, housekeeping,
            // technique, minibar ») — ces deux magasins manquaient à
            // l'appel. Sans eux, `StockConsumptionService::resolveTargetWarehouse()`
            // ne trouve jamais de cible pour un décrément minibar ou
            // housekeeping, quel que soit l'état du code appelant.
            WarehouseKind::MINIBAR_STOCK,
            WarehouseKind::HOUSEKEEPING,
        ];

        // Bypass RLS for the duration of the seeding query.
        // HOTFIX Sprint A2 — use SET (session-level) instead of SET
        // LOCAL because seeders do not always run inside a wrapping
        // transaction. SET LOCAL outside a tx emits a WARNING and
        // does nothing — the subsequent inserts hit RLS and fail.
        // We restore the previous value in the finally block.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement("SET app.bypass_rls = 'true'");
        }
        try {
            $this->seedWarehouses($defaultKinds);
        } finally {
            if (DB::getDriverName() === 'pgsql') {
                DB::statement("RESET app.bypass_rls");
            }
        }
    }

    private function seedWarehouses(array $defaultKinds): void
    {
        // (Body moved into this private helper so the try/finally
        // above wraps the actual inserts.)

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
                            WarehouseKind::MINIBAR_STOCK => 'Stock minibar',
                            WarehouseKind::HOUSEKEEPING => 'Housekeeping',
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
