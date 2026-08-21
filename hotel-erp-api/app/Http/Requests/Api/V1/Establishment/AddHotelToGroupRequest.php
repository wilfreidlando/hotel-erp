<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Establishment;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * FormRequest for `POST /api/v1/establishments/add-hotel` —
 * the chain-friendly endpoint that adds a new hotel to the
 * caller's group AND auto-provisions a trial subscription.
 */
final class AddHotelToGroupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            // Pas de `group_id` en entrée : la route vit sous
            // `group.context` (routes/api.group.php), qui résout le
            // groupe courant depuis le rattachement de l'utilisateur
            // authentifié (`current_group_id`, cf.
            // `EnsureGroupContext`) — jamais depuis le corps de la
            // requête. Avant cette correction, le contrôleur lisait
            // `group_id` directement dans le payload client sans le
            // recouper avec le contexte : un utilisateur autorisé sur
            // SON groupe pouvait viser n'importe quel autre groupe et
            // y créer un établissement, contournant son propre quota
            // (trouvé en câblant GR-É12, 21 août 2026 — même famille
            // de défaut que corrigée sur `DesignateDirectorInput`).
            'name' => ['required', 'string', 'min:2', 'max:128'],
            'legal_name' => ['nullable', 'string', 'max:256'],
            'tax_id' => ['nullable', 'string', 'max:64'],
            'country_code' => ['required', 'string', 'size:2'],
            'currency' => ['required', 'string', 'size:3'],
            'timezone' => ['nullable', 'string', 'max:64'],
            'star_rating' => ['nullable', 'integer', 'min:1', 'max:5'],
            'category' => ['nullable', 'string', 'max:32'],
            'brand_id' => ['nullable', 'uuid', 'exists:brands,id'],
            'address' => ['nullable', 'array'],
            'coordinates' => ['nullable', 'array'],
            'check_in_time' => ['nullable', 'string', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'check_out_time' => ['nullable', 'string', 'regex:/^\d{2}:\d{2}(:\d{2})?$/'],
            'settings' => ['nullable', 'array'],
            'plan_code' => [
                'nullable',
                'string',
                Rule::in(['starter', 'professional', 'enterprise']),
            ],
        ];
    }
}
