<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Purchasing;

use Illuminate\Foundation\Http\FormRequest;

final class CreateGoodsReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'establishment_id' => ['required', 'uuid'],
            'po_id' => ['required', 'uuid'],
            'delivery_note_ref' => ['nullable', 'string', 'max:64'],
            'notes' => ['nullable', 'string', 'max:500'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.po_line_id' => ['required', 'uuid'],
            'lines.*.warehouse_id' => ['required', 'uuid'],
            'lines.*.quantity_received' => ['required', 'numeric', 'gt:0'],
            'lines.*.unit_cost' => ['required', 'numeric', 'min:0'],
            'lines.*.accepted' => ['nullable', 'boolean'],
            'lines.*.refused_qty' => ['nullable', 'numeric', 'min:0'],
            'lines.*.refusal_reason' => ['nullable', 'string', 'max:255'],
            'lines.*.lot_reference' => ['nullable', 'string', 'max:64'],
            'lines.*.expiry_date' => ['nullable', 'date'],
        ];
    }
}
