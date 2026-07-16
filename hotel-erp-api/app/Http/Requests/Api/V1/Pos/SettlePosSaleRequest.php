<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Pos;

use Illuminate\Foundation\Http\FormRequest;

final class SettlePosSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'payments' => ['required', 'array', 'min:1', 'max:8'],
            'payments.*.method' => ['required', 'in:CASH,CARD,BANK_TRANSFER,CHECK,CITY_LEDGER,VOUCHER,ONLINE_GATEWAY'],
            'payments.*.amount' => ['required', 'numeric', 'min:0.01'],
            'payments.*.provider_reference' => ['nullable', 'string', 'max:128'],
        ];
    }
}
