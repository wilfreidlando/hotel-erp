<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Platform;

use App\Domain\Identity\Enums\VendorRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PATCH /api/v1/platform/team/{userId}
 *
 * Change the vendor_role of an existing staff member. Setting
 * `vendor_role = null` while keeping `is_platform_admin = true`
 * is NOT allowed here — use `DELETE` (revoke) instead.
 */
final class UpdateVendorStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        return $user !== null
            && $user->isPlatformAdmin()
            && $user->vendor_role?->value === VendorRole::SUPER_ADMIN->value;
    }

    public function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'min:2', 'max:128'],
            'locale' => ['nullable', 'string', 'in:fr,en,es,de,it,pt'],
            'vendor_role' => [
                'required',
                'string',
                Rule::in(array_column(VendorRole::cases(), 'value')),
            ],
        ];
    }
}
