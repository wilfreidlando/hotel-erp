<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Identity\Rbac;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validation pour la création d'un override par utilisateur
 * (ADR-0032 — D-021 §3).
 */
final class GrantPermissionOverrideRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'user_role_id' => ['required', 'uuid'],
            'permission_slug' => ['required', 'string', 'max:96'],
            'reason' => ['nullable', 'string', 'max:500'],
        ];
    }
}
