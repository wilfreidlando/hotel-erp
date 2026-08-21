<?php

declare(strict_types=1);

namespace App\Http\Requests\Api\V1\Establishment;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Validates the payload for creating a new Brand under a Group.
 *
 * `group_id` n'est plus exigé du client : la route vit sous le
 * middleware `group.context` (`routes/api.group.php`), qui résout déjà
 * le groupe courant (header `X-Group-Id` ou rattachement de
 * l'utilisateur) — c'est ce contexte qui fait autorité, jamais une
 * valeur fournie par le corps de la requête. Voir
 * `CreateBrandInput::fromRequest()`, même pattern que
 * `CreateEstablishmentInput::fromRequest()`. Le champ reste accepté en
 * repli (aucun appelant connu n'en dépend aujourd'hui, mais on ne
 * ferme pas la porte à un futur chemin Super Admin multi-groupes) :
 * il n'est utilisé que si le contexte n'a rien résolu.
 */
final class CreateBrandRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'group_id' => ['sometimes', 'nullable', 'uuid', 'exists:groups,id'],
            'name' => ['required', 'string', 'max:128'],
            'code' => ['nullable', 'string', 'max:32', 'alpha_dash'],
            'description' => ['nullable', 'string', 'max:2000'],
            'charter' => ['nullable', 'array'],
            'charter.logo_url' => ['nullable', 'string', 'url', 'max:512'],
            'charter.primary_color' => ['nullable', 'string', 'max:9'],
            'charter.secondary_color' => ['nullable', 'string', 'max:9'],
        ];
    }
}
