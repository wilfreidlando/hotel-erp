<?php

declare(strict_types=1);

namespace App\Domain\Platform\Actions;

use App\Domain\Establishment\Models\Group;
use App\Domain\Platform\Actions\Inputs\UpdatePlatformGroupInput;
use App\Domain\Support\BaseAction;

/**
 * Update d'une fiche groupe par l'éditeur (vue plateforme).
 *
 * Remplace la closure inline qui vivait dans `routes/api.platform.php`
 * (lignes 65-70 avant refactor E-1 — audité le 9 août 2026).
 *
 * Règle : seul l'éditeur peut modifier `status` (le portail groupe
 * ne le peut pas, cf. `GroupIdentityController::update`). Cette règle
 * est portée par le middleware `platform.admin` de la route + par le
 * périmètre de la classe (`Domain\Platform`).
 *
 * Pas d'événement métier spécifique : la décision de l'éditeur est
 * consignée dans le journal d'audit plateforme (ADR-0007 +
 * `App\Domain\Platform\Observers\GroupObserver`). Une modification
 * `status` génère automatiquement une ligne d'audit côté éditeur.
 *
 * L'action ne mute pas le pivot `user_establishment` ni les
 * rattachements utilisateur-groupe — c'est le périmètre du portail
 * groupe (cf. `Group\GroupMemberController`).
 */
final class UpdatePlatformGroupAction extends BaseAction
{
    public function execute(UpdatePlatformGroupInput $input): Group
    {
        return $this->transaction(function () use ($input): Group {
            $group = Group::query()->findOrFail($input->group_id);
            $group->update($input->changes);

            return $group->fresh();
        });
    }
}
