<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Actions;

use App\Domain\Billing\Actions\Inputs\CreatePaymentInput;
use App\Domain\Billing\Actions\RecordPaymentAction;
use App\Domain\Billing\Models\Payment;
use App\Domain\Configuration\Models\GroupBookingPolicy;
use App\Domain\Folio\Actions\Inputs\OpenFolioInput;
use App\Domain\Folio\Actions\Inputs\PostPaymentInput;
use App\Domain\Folio\Actions\OpenFolioAction;
use App\Domain\Folio\Actions\PostPaymentAction;
use App\Domain\Reservation\Actions\Inputs\CreateGroupReservationInput;
use App\Domain\Reservation\Actions\Inputs\CreateReservationInput;
use App\Domain\Reservation\Actions\Inputs\GroupRoomRequest;
use App\Domain\Reservation\Events\GroupReservationCreated;
use App\Domain\Reservation\Exceptions\GroupDepositRequiredException;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Support\BaseAction;
use App\Support\Tenancy\Contracts\TenancyContext;

/**
 * ADR-0063 (25 août 2026) — réservation de groupe : une mère
 * (`is_master=true`), N filles (`parent_reservation_id` renseigné),
 * une par chambre demandée. Réutilise {@see CreateReservationAction}
 * telle quelle pour la mère ET pour chaque fille — toute la logique
 * déjà prouvée (disponibilité, liste noire, devis, tarif négocié
 * partenaire, création client) s'applique sans être dupliquée.
 *
 * **Tout ou rien** : une seule transaction. Si une chambre échoue
 * (indisponible, client bloqué…), le groupe entier échoue — jamais
 * de groupe à moitié posé.
 *
 * **Tarif de groupe** : si une `GroupBookingPolicy` active porte
 * `group_rate_discount_percent` et que le nombre de chambres demandé
 * atteint `min_rooms_for_group_rate`, la remise est transmise à
 * chaque chambre — sauf si un contrat partenaire actif impose déjà
 * son propre tarif négocié (M12-É4), qui prime toujours.
 *
 * **Dépôt de groupe** : si la politique active porte
 * `deposit_required_percent` et que le seuil de chambres est atteint,
 * un dépôt de ce pourcentage du total estimé (somme des chambres
 * filles) est **exigé** avant que le groupe ne puisse être créé
 * (`GroupDepositRequiredException` sinon, toute la transaction
 * annulée). Fourni, il est enregistré sur un folio ouvert pour la
 * réservation mère avec le même patron en deux temps que partout
 * ailleurs dans le dépôt (`FolioController::recordPayment()`) :
 * `RecordPaymentAction` crée le paiement canonique (`kind=DEPOSIT`),
 * puis `PostPaymentAction` crée la jonction `FolioPayment` et met à
 * jour le solde courant du folio (`Folio::applyPayment()`) —
 * `RecordPaymentAction` seule ne touche jamais `Folio.balance_cents`,
 * uniquement `Invoice` quand une facture est ciblée.
 *
 * **Compte débiteur** : aucune logique spécifique ici. `partner_id`,
 * s'il est fourni, est propagé à chaque chambre fille exactement
 * comme pour une réservation individuelle — le rattachement à un
 * compte débiteur reste un choix par folio (`FolioTypeSelector`),
 * posé plus tard, chambre par chambre, si l'entreprise le demande.
 */
final class CreateGroupReservationAction extends BaseAction
{
    public function __construct(
        private readonly CreateReservationAction $createReservation,
        private readonly OpenFolioAction $openFolio,
        private readonly RecordPaymentAction $recordPayment,
        private readonly PostPaymentAction $postPayment,
    ) {}

    public function execute(CreateGroupReservationInput $input): Reservation
    {
        if ($input->rooms === []) {
            throw new \InvalidArgumentException('A group reservation must request at least one room.');
        }

        return $this->transaction(function () use ($input): Reservation {
            $establishmentId = app(TenancyContext::class)->currentEstablishmentId();
            if ($establishmentId === null) {
                throw new \DomainException(
                    'Cannot create a group reservation without an active TenancyContext establishment_id.'
                );
            }

            $checkInDates = array_map(fn (GroupRoomRequest $r): \Carbon\CarbonImmutable => $r->check_in_date, $input->rooms);
            $checkOutDates = array_map(fn (GroupRoomRequest $r): \Carbon\CarbonImmutable => $r->check_out_date, $input->rooms);
            $earliestCheckIn = min($checkInDates);
            $latestCheckOut = max($checkOutDates);
            $roomCount = count($input->rooms);

            $policy = $this->resolveActivePolicy();
            $discountPercent = $this->resolveGroupDiscountPercent($policy, $roomCount);

            $master = $this->createReservation->execute(new CreateReservationInput(
                reference: $input->reference,
                source: $input->source,
                channel: $input->channel,
                guest_id: $input->organizer_guest_id,
                partner_id: $input->partner_id,
                guest_full_name: $input->organizer_name,
                guest_email: $input->organizer_email,
                guest_phone: $input->organizer_phone,
                guest_locale: $input->organizer_locale,
                guest_country_code: $input->organizer_country_code,
                check_in_date: $earliestCheckIn,
                check_out_date: $latestCheckOut,
                adults: array_sum(array_map(fn (GroupRoomRequest $r): int => $r->adults, $input->rooms)),
                children: array_sum(array_map(fn (GroupRoomRequest $r): int => $r->children, $input->rooms)),
                infants: 0,
                // Devis libre au niveau de la mère — aucune catégorie
                // ni tarif propre, elle n'est qu'un regroupement.
                room_category_id: null,
                rate_plan_id: null,
                currency: $input->currency,
                special_requests: null,
                metadata: ['group_room_count' => $roomCount],
                created_by_user_id: $input->created_by_user_id,
                created_offline: false,
                terminal_id: null,
                idempotency_key: null,
                lamport_seq: 0,
            ));

            $estimatedTotal = '0.00';
            foreach ($input->rooms as $index => $room) {
                $child = $this->createReservation->execute(new CreateReservationInput(
                    reference: sprintf('%s-%d', $input->reference, $index + 1),
                    source: $input->source,
                    channel: $input->channel,
                    guest_id: $room->guest_id,
                    partner_id: $input->partner_id,
                    guest_full_name: $room->guest_full_name ?? $input->organizer_name,
                    guest_email: $room->guest_email ?? $input->organizer_email,
                    guest_phone: $room->guest_phone ?? $input->organizer_phone,
                    guest_locale: $input->organizer_locale,
                    guest_country_code: $input->organizer_country_code,
                    check_in_date: $room->check_in_date,
                    check_out_date: $room->check_out_date,
                    adults: $room->adults,
                    children: $room->children,
                    infants: 0,
                    room_category_id: $room->room_category_id,
                    rate_plan_id: $room->rate_plan_id,
                    currency: $input->currency,
                    special_requests: null,
                    metadata: [],
                    created_by_user_id: $input->created_by_user_id,
                    created_offline: false,
                    terminal_id: null,
                    idempotency_key: null,
                    lamport_seq: 0,
                    child_ages: $room->child_ages,
                    group_discount_percent: $discountPercent,
                    parent_reservation_id: $master->id,
                ));
                $estimatedTotal = bcadd($estimatedTotal, (string) $child->total_amount, 2);
            }

            // ADR-0063 / M12 — « conditions de paiement spécifiques »
            // d'une GroupBookingPolicy : un dépôt requis dès que le
            // groupe atteint son seuil, même condition d'activation
            // que la remise (cohérent : les deux avantages/exigences
            // d'un « vrai » groupe se déclenchent ensemble).
            if ($policy !== null
                && $policy->deposit_required_percent !== null
                && (float) $policy->deposit_required_percent > 0.0
                && $roomCount >= $policy->min_rooms_for_group_rate
            ) {
                $requiredDeposit = bcdiv(
                    bcmul($estimatedTotal, (string) $policy->deposit_required_percent, 4),
                    '100',
                    2,
                );

                $providedDeposit = $input->deposit_amount ?? '0.00';
                if (bccomp($providedDeposit, $requiredDeposit, 2) < 0) {
                    throw new GroupDepositRequiredException(
                        requiredAmount: $requiredDeposit,
                        currency: $input->currency,
                        providedAmount: $providedDeposit,
                    );
                }

                $folio = $this->openFolio->execute(new OpenFolioInput(
                    establishment_id: $master->establishment_id,
                    reservation_id: $master->id,
                    guest_id: (string) $master->guest_id,
                    currency: $input->currency,
                    opened_by_user_id: (string) $input->created_by_user_id,
                ));

                $payment = $this->recordPayment->execute(new CreatePaymentInput(
                    establishment_id: $master->establishment_id,
                    method: $input->deposit_method ?? Payment::METHOD_CASH,
                    amount: $providedDeposit,
                    currency: $input->currency,
                    folio_id: $folio->id,
                    kind: Payment::KIND_DEPOSIT,
                    received_by_user_id: $input->created_by_user_id,
                    notes: sprintf('Dépôt de groupe (%s)', $input->reference),
                ));

                // Second temps, même patron que FolioController::recordPayment()
                // — RecordPaymentAction seule ne met jamais à jour le solde
                // du folio (elle ne connaît que Invoice) ; PostPaymentAction
                // crée la jonction FolioPayment ET applique le montant au
                // solde courant (Folio::applyPayment()).
                $this->postPayment->execute(new PostPaymentInput(
                    folio_id: $folio->id,
                    payment_id: $payment->id,
                    amount_cents: (int) round(((float) $payment->amount) * 100),
                    currency: $payment->currency,
                    posted_by_user_id: (string) $input->created_by_user_id,
                ));
            }

            $fresh = $master->fresh('childReservations');

            $this->emit(new GroupReservationCreated(
                masterReservation: $fresh,
                roomCount: $roomCount,
                actorId: (string) $input->created_by_user_id,
            ));

            return $fresh;
        });
    }

    private function resolveActivePolicy(): ?GroupBookingPolicy
    {
        return GroupBookingPolicy::query()->where('is_active', true)->first();
    }

    private function resolveGroupDiscountPercent(?GroupBookingPolicy $policy, int $roomCount): ?string
    {
        if ($policy === null
            || $policy->group_rate_discount_percent === null
            || $roomCount < $policy->min_rooms_for_group_rate) {
            return null;
        }

        return (string) $policy->group_rate_discount_percent;
    }
}
