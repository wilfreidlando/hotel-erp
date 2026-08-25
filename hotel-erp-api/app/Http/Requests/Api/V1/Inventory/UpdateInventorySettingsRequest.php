<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Inventory;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Update per-establishment inventory settings.
 *
 * Lot G of the M34 audit — flags that decide whether each movement
 * type may drive the stock below zero (M34-18 vs ADR-0029 §5).
 */
final class UpdateInventorySettingsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'allow_negative_purchase_receipt' => ['nullable', 'boolean'],
            'allow_negative_sale_consumption' => ['nullable', 'boolean'],
            'allow_negative_minibar_consumption' => ['nullable', 'boolean'],
            'allow_negative_maintenance_consumption' => ['nullable', 'boolean'],
            'allow_negative_room_service_consumption' => ['nullable', 'boolean'],
            'allow_negative_housekeeping_consumption' => ['nullable', 'boolean'],
            'allow_negative_wastage' => ['nullable', 'boolean'],
            'allow_negative_return_to_supplier' => ['nullable', 'boolean'],
            'inventory_variance_justification_threshold' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}