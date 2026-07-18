<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Platform;

use App\Domain\Identity\Enums\VendorRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * POST /api/v1/platform/team
 *
 * Invite a new vendor staff member. The action creates the user
 * (or attaches to an existing one if the email already exists),
 * sets `is_platform_admin = true` and `vendor_role` to the
 * requested value, and emits a `VendorStaffInvited` event so the
 * notify listener can send the welcome email.
 */
final class InviteVendorStaffRequest extends FormRequest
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
            'email' => ['required', 'string', 'email:rfc', 'max:191'],
            'name' => ['required', 'string', 'min:2', 'max:128'],
            'vendor_role' => [
                'required',
                'string',
                Rule::in(array_column(VendorRole::cases(), 'value')),
            ],
            'password' => [
                'required',
                'string',
                Password::min(12)->letters()->mixedCase()->numbers()->symbols(),
                'max:255',
            ],
            'locale' => ['nullable', 'string', 'in:fr,en,es,de,it,pt'],
        ];
    }
}
