<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Actions\Inputs;

final readonly class CreateStockItemInput
{
    public function __construct(
        public string $establishment_id,
        public string $sku,
        public string $name,
        public string $kind,
        public string $unit = 'UNIT',
        public ?string $category_id = null,
        public ?string $default_warehouse_id = null,
        public ?string $default_supplier_id = null,
        public ?string $tax_id = null,
        public ?string $description = null,
        public ?string $barcode = null,
        public string $cost_price = '0',
        public ?string $sale_price = null,
        public string $tax_rate = '0',
        public string $min_stock = '0',
        public ?string $max_stock = null,
        public string $reorder_qty = '0',
        public string $valuation_method = 'AVG_COST',
        public bool $is_perishable = false,
        public ?string $default_expiry_date = null,
        public bool $track_lots = false,
        public ?array $allergens = null,
        public bool $is_active = true,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            establishment_id: $data['establishment_id'],
            sku: $data['sku'],
            name: $data['name'],
            kind: $data['kind'],
            unit: $data['unit'] ?? 'UNIT',
            category_id: $data['category_id'] ?? null,
            default_warehouse_id: $data['default_warehouse_id'] ?? null,
            default_supplier_id: $data['default_supplier_id'] ?? null,
            tax_id: $data['tax_id'] ?? null,
            description: $data['description'] ?? null,
            barcode: $data['barcode'] ?? null,
            cost_price: (string) ($data['cost_price'] ?? '0'),
            sale_price: isset($data['sale_price']) ? (string) $data['sale_price'] : null,
            tax_rate: (string) ($data['tax_rate'] ?? '0'),
            min_stock: (string) ($data['min_stock'] ?? '0'),
            max_stock: isset($data['max_stock']) ? (string) $data['max_stock'] : null,
            reorder_qty: (string) ($data['reorder_qty'] ?? '0'),
            valuation_method: $data['valuation_method'] ?? 'AVG_COST',
            is_perishable: (bool) ($data['is_perishable'] ?? false),
            default_expiry_date: isset($data['default_expiry_date']) && $data['default_expiry_date'] !== ''
                ? (string) $data['default_expiry_date']
                : null,
            track_lots: (bool) ($data['track_lots'] ?? false),
            allergens: $data['allergens'] ?? null,
            is_active: (bool) ($data['is_active'] ?? true),
        );
    }
}
