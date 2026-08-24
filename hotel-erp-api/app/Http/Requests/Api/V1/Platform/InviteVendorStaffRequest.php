<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Platform;

use App\Domain\Identity\Enums\VendorRole;
use App\Domain\Identity\Services\PermissionChecker;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * POST /api/v1/platform/team
 *
 * Invite a new vendor staff member. The action creates the user
 * (or attaches to an existing one if the email already exists),
 * sets `is_platform_admin = true` and attaches the platform role —
 * catalogue (`vendor_role`) ou personnalisé (`role_id`, SA-É13) —
 * and emits a `VendorStaffInvited` event so the notify listener can
 * send the welcome email.
 */
final class InviteVendorStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null || ! $user->isPlatformAdmin()) {
            return false;
        }

        // SA-É13 : voir UpdateVendorStaffRequest::authorize() — même
        // convergence sur la permission réelle plutôt qu'un rôle
        // vendor figé.
        return app(PermissionChecker::class)->can($user, 'platform.team.invite');
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email:rfc', 'max:191'],
            'name' => ['required', 'string', 'min:2', 'max:128'],
            'vendor_role' => [
                'required_without:role_id',
                'prohibits:role_id',
                'string',
                Rule::in(array_column(VendorRole::cases(), 'value')),
            ],
            'role_id' => [
                'required_without:vendor_role',
                'prohibits:vendor_role',
                'string',
                'uuid',
                Rule::exists('roles', 'id')->where('scope', 'platform')->where('is_custom', true),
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
