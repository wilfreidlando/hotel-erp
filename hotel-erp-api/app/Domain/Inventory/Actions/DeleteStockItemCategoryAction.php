<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Actions;

use App\Domain\Inventory\Models\StockItemCategory;
use App\Domain\Support\BaseAction;
use RuntimeException;

/**
 * Soft-delete a category. Refuses if any item still references it,
 * to avoid orphaning items in dashboards.
 */
final class DeleteStockItemCategoryAction extends BaseAction
{
    public function execute(string $id): void
    {
        $this->transaction(function () use ($id): void {
            $category = StockItemCategory::findOrFail($id);

            $itemsUsing = $category->items()->count();
            $childrenCount = $category->children()->count();

            if ($itemsUsing > 0) {
                throw new RuntimeException(
                    "Cannot delete '{$category->name}': {$itemsUsing} item(s) still reference it. Reassign or delete them first.",
                );
            }
            if ($childrenCount > 0) {
                throw new RuntimeException(
                    "Cannot delete '{$category->name}': it has {$childrenCount} sub-category(ies). Delete or re-parent them first.",
                );
            }

            $category->delete();
        });
    }
}