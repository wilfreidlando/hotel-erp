<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Platform;

use App\Domain\Identity\Enums\VendorRole;
use App\Domain\Identity\Services\PermissionChecker;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * PATCH /api/v1/platform/team/{userId}
 *
 * Change the platform role of an existing staff member — soit un
 * rôle catalogue (`vendor_role`), soit un rôle personnalisé composé
 * sur `/platform/roles` (`role_id`), jamais les deux (SA-É13,
 * ADR-0037 §3.1). Setting the role to nothing while keeping
 * `is_platform_admin = true` is NOT allowed here — use `DELETE`
 * (revoke) instead.
 */
final class UpdateVendorStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();
        if ($user === null || ! $user->isPlatformAdmin()) {
            return false;
        }

        // SA-É13 : la garde ne compare plus un rôle vendor figé — un
        // membre détenant `platform.team.update_role` via un rôle
        // personnalisé (D-046) doit pouvoir agir aussi, pas seulement
        // le catalogue `super_admin`. Défense en profondeur : la
        // route est déjà gardée par `require.permission:platform.team.update_role`.
        return app(PermissionChecker::class)->can($user, 'platform.team.update_role');
    }

    public function rules(): array
    {
        return [
            'name' => ['nullable', 'string', 'min:2', 'max:128'],
            'locale' => ['nullable', 'string', 'in:fr,en,es,de,it,pt'],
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
        ];
    }
}
