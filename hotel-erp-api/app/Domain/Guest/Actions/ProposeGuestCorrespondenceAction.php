<?php

declare(strict_types=1);

namespace App\Domain\Guest\Actions;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Guest\Events\GuestCorrespondenceProposed;
use App\Domain\Guest\Models\Guest;
use App\Domain\Guest\Models\GuestCorrespondence;
use App\Domain\Guest\Models\GuestCorrespondenceCluster;
use App\Domain\Support\BaseAction;

/**
 * Module 24 — Annuaire de correspondance : propose automatiquement
 * qu'une fiche client désigne la même personne physique qu'une fiche
 * d'un autre établissement du même groupe (D-009, D-035).
 *
 * « Le système propose, l'humain valide » (D-035 §1) : cette Action
 * ne fait jamais franchir la frontière PROPOSED → CONFIRMED. Aucun
 * appariement n'accorde de droit de lecture avant validation (M24-3).
 *
 * Critères, par ordre de force (D-035 §2) : pièce d'identité · email
 * · téléphone · combinaison nom+prénom+date de naissance. **Pièce
 * d'identité non implémentée dans ce lot** — le champ est chiffré
 * avec un cast non déterministe (`encrypted`), une valeur identique
 * produit un texte chiffré différent à chaque enregistrement : le
 * comparer exige soit un déchiffrement en masse (coûteux), soit une
 * colonne de hachage déterministe dédiée — décision de conception
 * hors périmètre de ce chantier, signalée. Email et téléphone sont
 * chacun un critère fort suffisant seul ; nom+prénom+date de
 * naissance ne propose que combiné.
 *
 * Ne fusionne jamais automatiquement avec un cluster existant : si un
 * candidat appartient déjà à un cluster (proposé ou confirmé), il est
 * exclu de cette proposition plutôt que d'étendre silencieusement un
 * cluster déjà validé sans validation de la nouvelle appartenance —
 * limite assumée, signalée pour un chantier de fusion ultérieur.
 */
final class ProposeGuestCorrespondenceAction extends BaseAction
{
    public function execute(Guest $guest): ?GuestCorrespondenceCluster
    {
        $establishment = Establishment::query()->find($guest->establishment_id);
        if ($establishment === null) {
            return null;
        }

        $siblingEstablishmentIds = Establishment::query()
            ->where('group_id', $establishment->group_id)
            ->where('id', '!=', $establishment->id)
            ->pluck('id');

        if ($siblingEstablishmentIds->isEmpty()) {
            return null;
        }

        $alreadyClustered = GuestCorrespondence::query()
            ->where('guest_id', $guest->id)
            ->exists();
        if ($alreadyClustered) {
            // Cette fiche a déjà une identité de correspondance —
            // ne pas en proposer une seconde (M24-6).
            return null;
        }

        $candidatePool = Guest::withoutTenancy()
            ->whereIn('establishment_id', $siblingEstablishmentIds)
            ->whereNotIn('id', function ($q): void {
                $q->select('guest_id')->from('guest_correspondences');
            })
            ->get();

        [$matches, $matchedOn] = $this->findMatches($guest, $candidatePool);

        if ($matches->isEmpty()) {
            return null;
        }

        return $this->transaction(function () use ($guest, $establishment, $matches, $matchedOn): GuestCorrespondenceCluster {
            $cluster = GuestCorrespondenceCluster::create([
                'group_id' => $establishment->group_id,
                'status' => GuestCorrespondenceCluster::STATUS_PROPOSED,
                'matched_on' => $matchedOn,
                'proposed_at' => now(),
            ]);

            GuestCorrespondence::create([
                'cluster_id' => $cluster->id,
                'group_id' => $establishment->group_id,
                'guest_id' => $guest->id,
                'establishment_id' => $guest->establishment_id,
            ]);

            foreach ($matches as $match) {
                GuestCorrespondence::create([
                    'cluster_id' => $cluster->id,
                    'group_id' => $establishment->group_id,
                    'guest_id' => $match->id,
                    'establishment_id' => $match->establishment_id,
                ]);
            }

            $this->emit(new GuestCorrespondenceProposed($cluster->fresh()));

            return $cluster->fresh('members');
        });
    }

    /**
     * @param \Illuminate\Support\Collection<int, Guest> $candidates
     * @return array{0: \Illuminate\Support\Collection<int, Guest>, 1: string}
     */
    private function findMatches(Guest $guest, \Illuminate\Support\Collection $candidates): array
    {
        if ($guest->email !== null && $guest->email !== '') {
            $matches = $candidates->filter(
                fn (Guest $c) => $c->email !== null && strcasecmp($c->email, $guest->email) === 0,
            );
            if ($matches->isNotEmpty()) {
                return [$matches, GuestCorrespondenceCluster::MATCHED_ON_EMAIL];
            }
        }

        if ($guest->phone !== null && $guest->phone !== '') {
            $normalizedPhone = $this->normalizePhone($guest->phone);
            $matches = $candidates->filter(
                fn (Guest $c) => $c->phone !== null && $this->normalizePhone($c->phone) === $normalizedPhone,
            );
            if ($matches->isNotEmpty()) {
                return [$matches, GuestCorrespondenceCluster::MATCHED_ON_PHONE];
            }
        }

        if ($guest->first_name !== '' && $guest->last_name !== '' && $guest->birth_date !== null) {
            $matches = $candidates->filter(
                fn (Guest $c) => $c->birth_date !== null
                    && $c->birth_date->isSameDay($guest->birth_date)
                    && strcasecmp($c->first_name, $guest->first_name) === 0
                    && strcasecmp($c->last_name, $guest->last_name) === 0,
            );
            if ($matches->isNotEmpty()) {
                return [$matches, GuestCorrespondenceCluster::MATCHED_ON_NAME_DOB];
            }
        }

        return [$candidates->take(0), ''];
    }

    private function normalizePhone(string $phone): string
    {
        return preg_replace('/\D+/', '', $phone) ?? $phone;
    }
}
