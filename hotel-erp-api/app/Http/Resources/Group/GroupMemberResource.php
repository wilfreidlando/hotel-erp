<?php

declare(strict_types=1);

namespace App\Http\Resources\Group;

use App\Domain\Identity\Models\UserEstablishmentGroup;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Sérialisation d'un rattachement utilisateur → groupe.
 *
 * Corrige un défaut trouvé le 21 août 2026 (audit sécurité portail
 * groupe) : `GroupMemberController::index()` et `attach()`
 * sérialisaient le modèle Eloquent brut (`response()->json(['data'
 * => $members])`), avec la relation `user` chargée mais imbriquée
 * (`{ user: { id, email } }`). Le contrat frontend attendu
 * (`GroupMember.email` dans `packages/domain-types/src/group.ts`,
 * `MemberRow` dans `members-page.tsx`) est un champ **plat**
 * `email`. Résultat avant correction : `maskEmail(member.email)`
 * recevait `undefined` et chaque ligne du tableau « Rattachements »
 * affichait « — » à la place de l'e-mail.
 *
 * @property UserEstablishmentGroup $resource
 */
final class GroupMemberResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->resource->id,
            'user_id' => $this->resource->user_id,
            'group_id' => $this->resource->group_id,
            'role_slug' => $this->resource->role_slug,
            // Aplati depuis la relation `user` — jamais d'objet
            // imbriqué (cf. commentaire de classe).
            'email' => $this->resource->user?->email,
            'joined_at' => $this->resource->joined_at?->toIso8601String(),
            'granted_by' => $this->resource->granted_by,
            'active' => (bool) $this->resource->active,
            'left_at' => $this->resource->left_at?->toIso8601String(),
            'revoked_at' => $this->resource->revoked_at?->toIso8601String(),
            'revoked_by' => $this->resource->revoked_by,
            'revoked_reason' => $this->resource->revoked_reason,
        ];
    }
}
