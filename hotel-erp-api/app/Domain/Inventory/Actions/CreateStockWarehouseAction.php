<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Actions;

use App\Domain\Inventory\Actions\Inputs\CreateStockWarehouseInput;
use App\Domain\Inventory\Enums\WarehouseKind;
use App\Domain\Inventory\Models\StockWarehouse;
use App\Domain\Support\BaseAction;
use App\Support\Ids\UuidV7;
use RuntimeException;

/**
 * ADR-0027 — Creates a new stock warehouse for an establishment.
 * Enforces establishment_id matches tenancy context.
 */
final class CreateStockWarehouseAction extends BaseAction
{
    public function execute(CreateStockWarehouseInput $input): StockWarehouse
    {
        return $this->transaction(function () use ($input): StockWarehouse {
            // Validate kind
            WarehouseKind::from($input->kind);

            // Enforce unique code per establishment
            $existing = StockWarehouse::query()
                ->where('establishment_id', $input->establishment_id)
                ->where('code', $input->code)
                ->withTrashed()
                ->first();
            if ($existing !== null) {
                throw new RuntimeException(
                    "Warehouse code '{$input->code}' already exists in this establishment."
                );
            }

            return StockWarehouse::create([
                'establishment_id' => $input->establishment_id,
                'code' => $input->code,
                'name' => $input->name,
                'kind' => $input->kind,
                'address' => $input->address,
                'is_active' => $input->is_active,
            ]);
        });
    }
}
