<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Actions;

use App\Domain\Inventory\Enums\StockItemKind;
use App\Domain\Inventory\Models\StockItemCategory;
use App\Domain\Support\BaseAction;
use App\Support\Ids\UuidV7;
use RuntimeException;

/**
 * Audit M34 Lot H — CRUD for `stock_item_categories`.
 *
 * Hierarchical: a category can have a parent. The depth is capped at
 * two levels by convention (parent + child) so dashboards don't have
 * to handle arbitrary recursion. The action rejects a third level.
 */
final class CreateStockItemCategoryAction extends BaseAction
{
    public function execute(
        string $establishmentId,
        string $code,
        string $name,
        StockItemKind $kind,
        ?string $parentId = null,
    ): StockItemCategory {
        return $this->transaction(function () use (
            $establishmentId,
            $code,
            $name,
            $kind,
            $parentId,
        ): StockItemCategory {
            // Code uniqueness per establishment.
            $existing = StockItemCategory::query()
                ->where('establishment_id', $establishmentId)
                ->where('code', $code)
                ->withTrashed()
                ->first();
            if ($existing !== null) {
                throw new RuntimeException(
                    "Category code '{$code}' already exists in this establishment.",
                );
            }

            // Cap depth at 2 (parent → child only). A parent cannot
            // itself have a parent.
            if ($parentId !== null) {
                $parent = StockItemCategory::query()
                    ->where('establishment_id', $establishmentId)
                    ->where('id', $parentId)
                    ->first();
                if ($parent === null) {
                    throw new RuntimeException("Parent category {$parentId} not found.");
                }
                if ($parent->parent_id !== null) {
                    throw new RuntimeException(
                        "Cannot create a third-level category. '{$parent->name}' is itself a child category.",
                    );
                }
            }

            return StockItemCategory::create([
                'id' => UuidV7::generate(),
                'establishment_id' => $establishmentId,
                'parent_id' => $parentId,
                'code' => $code,
                'name' => $name,
                'kind' => $kind->value,
            ]);
        });
    }
}