<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Inventory\Enums\StockItemKind;
use App\Domain\Inventory\Enums\Unit;
use App\Domain\Inventory\Enums\WarehouseKind;
use App\Domain\Inventory\Models\StockItem;
use App\Domain\Inventory\Models\StockWarehouse;
use App\Domain\Purchasing\Models\Supplier;
use App\Support\Ids\UuidV7;
use Illuminate\Database\Seeder;

/**
 * Demo fixture seeder: creates a small catalog of stock items + suppliers
 * for each establishment so the inventory dashboard has non-zero data.
 */
class InventoryPurchasingDemoSeeder extends Seeder
{
    public function run(): void
    {
        Establishment::query()->each(function (Establishment $est): void {
            $kitchen = StockWarehouse::query()
                ->where('establishment_id', $est->id)
                ->where('kind', WarehouseKind::KITCHEN->value)
                ->first();
            $bar = StockWarehouse::query()
                ->where('establishment_id', $est->id)
                ->where('kind', WarehouseKind::BAR->value)
                ->first();

            if ($kitchen === null || $bar === null) {
                return;
            }

            // Stock items
            $items = [
                ['sku' => 'BOIS-COCA-33', 'name' => 'Coca-Cola 33cl', 'kind' => 'BEVERAGE', 'unit' => 'BOTTLE', 'cost' => 0.80, 'wh' => $bar->id],
                ['sku' => 'BOIS-RHUM-DIP', 'name' => 'Rhum Diplomatico', 'kind' => 'BEVERAGE', 'unit' => 'BOTTLE', 'cost' => 22.0, 'wh' => $bar->id],
                ['sku' => 'BOIS-PERRIER', 'name' => 'Perrier 33cl', 'kind' => 'BEVERAGE', 'unit' => 'BOTTLE', 'cost' => 0.55, 'wh' => $bar->id],
                ['sku' => 'FOOD-SALMON-KG', 'name' => 'Saumon frais kg', 'kind' => 'FOOD', 'unit' => 'KG', 'cost' => 18.0, 'wh' => $kitchen->id],
                ['sku' => 'FOOD-PASTA-KG', 'name' => 'Linguine Barilla kg', 'kind' => 'FOOD', 'unit' => 'KG', 'cost' => 2.0, 'wh' => $kitchen->id],
                ['sku' => 'FOOD-BUTTER', 'name' => 'Beurre demi-sel 250g', 'kind' => 'FOOD', 'unit' => 'UNIT', 'cost' => 3.5, 'wh' => $kitchen->id],
                ['sku' => 'CONS-NAPKINS', 'name' => 'Serviettes papier (100)', 'kind' => 'CONSUMABLE', 'unit' => 'CASE', 'cost' => 8.0, 'wh' => $kitchen->id],
                ['sku' => 'TECH-FILTER-A', 'name' => 'Filtre HVAC type A', 'kind' => 'SPARE_PART', 'unit' => 'UNIT', 'cost' => 35.0, 'wh' => $kitchen->id],
            ];

            foreach ($items as $it) {
                StockItem::firstOrCreate(
                    ['establishment_id' => $est->id, 'sku' => $it['sku']],
                    [
                        'id' => UuidV7::generate(),
                        'name' => $it['name'],
                        'kind' => $it['kind'],
                        'unit' => $it['unit'],
                        'default_warehouse_id' => $it['wh'],
                        'cost_price' => $it['cost'],
                        'sale_price' => $it['cost'] * 3,
                        'tax_rate' => 0.20,
                        'min_stock' => 5,
                        'max_stock' => 100,
                        'reorder_qty' => 20,
                        'valuation_method' => 'AVG_COST',
                        'is_active' => true,
                    ],
                );
            }

            // Suppliers
            $suppliers = [
                ['code' => 'METRO-CASH', 'name' => 'Metro Cash & Carry', 'tax_id' => 'FR12345678901'],
                ['code' => 'BRAKE-FR', 'name' => 'Brake France', 'tax_id' => 'FR98765432101'],
                ['code' => 'TRANSGOURMET', 'name' => 'Transgourmet', 'tax_id' => 'FR45678912301'],
                ['code' => 'CAVE-LOIRE', 'name' => 'Cave de Loire', 'tax_id' => 'FR78912345601'],
            ];

            foreach ($suppliers as $sup) {
                Supplier::firstOrCreate(
                    ['establishment_id' => $est->id, 'code' => $sup['code']],
                    [
                        'id' => UuidV7::generate(),
                        'name' => $sup['name'],
                        'legal_name' => $sup['name'],
                        'tax_id' => $sup['tax_id'],
                        'contact_name' => 'Service commercial',
                        'email' => strtolower(str_replace(' ', '', $sup['code'])) . '@example.com',
                        'phone' => '+33 1 23 45 67 89',
                        'payment_terms_days' => 30,
                        'currency' => 'EUR',
                        'preferred_language' => 'fr',
                        'is_active' => true,
                    ],
                );
            }
        });
    }
}
