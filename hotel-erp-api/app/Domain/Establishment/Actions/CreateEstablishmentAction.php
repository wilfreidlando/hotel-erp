<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions;

use App\Domain\Establishment\Actions\Inputs\CreateEstablishmentInput;
use App\Domain\Establishment\Events\EstablishmentCreated;
use App\Domain\Establishment\Events\EstablishmentIncomplete;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Support\BaseAction;

/**
 * Creates a new establishment. The action is the SOLE place that
 * decides how an establishment is born — it is invoked by the
 * controller, by the seeder, by the factory, or by a future
 * onboarding wizard, and the behavior is identical.
 *
 * Inputs are a transport DTO (`CreateEstablishmentInput`); the
 * action has no HTTP coupling.
 *
 * SA-É2 (D-023, SA-10) — tout établissement au-delà du premier d'un
 * groupe naît `pending_validation`, en attente d'approbation du Super
 * administrateur (SA-11). Le premier établissement d'un groupe naît
 * exploitable (règle appliquée ici en comptant les établissements
 * existants du groupe — couvrait aussi bien l'ancienne inscription en
 * libre-service, qui créait le groupe et son premier établissement
 * dans la même transaction et appelait cette action APRÈS avoir créé
 * le groupe, que tout appel ultérieur ; ce point d'entrée public est
 * retiré depuis, D-024 écart 1, et n'a pas encore de remplaçant sur
 * invitation). Une fois validé, l'établissement retombe sur la règle
 * SA-13 (devise/taxes définies → `active`, sinon `draft`) — la
 * validation éditeur précède la configuration, elle ne la remplace pas.
 *
 * Flow:
 *   - Open a transaction.
 *   - Count the group's existing establishments (RLS bypass required —
 *     see comment inline; the RLS policy on `establishments` is
 *     self-referential and blind to siblings without it).
 *   - Persist the establishment with the resulting status.
 *   - Emit `EstablishmentCreated` (queued listeners handle side effects).
 *   - Return the persisted model.
 */
final class CreateEstablishmentAction extends BaseAction
{
    public function execute(CreateEstablishmentInput $input): Establishment
    {
        return $this->transaction(function () use ($input) {
            // Trouvé en construisant SA-É2 (même écart que dans
            // AddHotelToGroupAction) : la RLS de `establishments` est
            // posée sur `id = current_setting('app.current_establishment_id')`
            // — sans ce bypass, cette requête ne verrait jamais les
            // établissements existants du groupe depuis une route de
            // portail groupe (X-Group-Id), comptant toujours 0 et
            // laissant chaque établissement naître `active` à tort.
            if (\DB::getDriverName() === 'pgsql') {
                \DB::statement("SET LOCAL app.bypass_rls = 'true'");
            }
            $hasExistingEstablishment = Establishment::query()
                ->where('group_id', $input->group_id)
                ->exists();

            if ($hasExistingEstablishment) {
                $status = Establishment::STATUS_PENDING_VALIDATION;
            } else {
                // Premier établissement du groupe — SA-13 : exploitable
                // seulement si devise et taxes sont déjà définies.
                $status = empty($input->tax_id) || empty($input->currency)
                    ? Establishment::STATUS_DRAFT
                    : Establishment::STATUS_ACTIVE;
            }

            // Chantier 16 — M1-12 : si l'établissement naît incomplet
            // (devise et/ou taxes manquent), on le signale explicitement
            // par un événement `EstablishmentIncomplete` — le tableau
            // de bord UI s'y abonne pour orienter l'opérateur.
            //
            // Un établissement peut aussi naître `pending_validation`
            // (ce qui suppose des prérequis) mais sans devise ni taxes
            // — on signale dans les deux cas. La résolution du statut
            // se fait ensuite via `ActivateEstablishmentAction`.
            $missing = [];
            if (empty($input->currency)) {
                $missing[] = 'currency';
            }
            if (empty($input->tax_id)) {
                $missing[] = 'tax_id';
            }

            $establishment = Establishment::create([
                'group_id' => $input->group_id,
                'brand_id' => $input->brand_id,
                'name' => $input->name,
                'legal_name' => $input->legal_name,
                'tax_id' => $input->tax_id,
                'country_code' => $input->country_code,
                'timezone' => $input->timezone,
                'currency' => $input->currency,
                'star_rating' => $input->star_rating,
                'category' => $input->category,
                'status' => $status,
                'address' => $input->address,
                'coordinates' => $input->coordinates,
                'check_in_time' => $input->check_in_time,
                'check_out_time' => $input->check_out_time,
                'settings' => $input->settings,
            ]);

            $this->emit(new EstablishmentCreated(
                establishment: $establishment,
                actorId: $input->actor_id,
            ));

            if ($missing !== []) {
                $this->emit(new EstablishmentIncomplete(
                    establishment: $establishment,
                    missingRequirements: $missing,
                ));
            }

            return $establishment;
        });
    }
}
