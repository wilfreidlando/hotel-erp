<?php

declare(strict_types=1);

namespace App\Domain\Reservation\Actions;

use App\Domain\Guest\Actions\CreateGuestAction;
use App\Domain\Guest\Actions\Inputs\CreateGuestInput;
use App\Domain\Rate\Actions\RedeemPromoCodeAction;
use App\Domain\Reservation\Actions\Inputs\CreateReservationInput;
use App\Domain\Reservation\Actions\Inputs\QuoteRequestInput;
use App\Domain\Reservation\Events\GuestBlacklistWaived;
use App\Domain\Reservation\Events\ReservationCreated;
use App\Domain\Establishment\Support\NightCalculator;
use App\Domain\Establishment\Support\NightHoursResolver;
use App\Domain\Reservation\Exceptions\ReservationUnavailableException;
use App\Domain\Partner\Models\Partner;
use App\Domain\Reservation\Models\Reservation;
use App\Domain\Reservation\Models\ReservationLine;
use App\Domain\Reservation\Models\ReservationStatus;
use App\Domain\Room\Models\Room;
use App\Domain\Support\BaseAction;
use App\Support\Lamport\LamportClock;

/**
 * Module 9 — Create a reservation.
 *
 * Sprint B2 — HOTFIX-CHECKLIST.md#c2: pricing is now persisted.
 *  - At create time, we call {@see QuoteReservationAction} to compute
 *    the canonical price (per-night breakdown + taxes) and then
 *    {@see PersistReservationPricingAction} to apply it.
 *  - The reservation's `total_amount` / `tax_amount` columns are the
 *    authoritative accounting truth.
 *  - The line's `nightly_rate` and `line_total` are the
 *    granular detail for the folio.
 *
 * Other responsibilities:
 *   - Idempotency: when an `idempotency_key` is provided, dedupe
 *     within the tenant and return the previously-created row.
 *   - Master/line bootstrapping: create the master row and one
 *     default {@see ReservationLine} carrying the same date range.
 *     Real room assignment happens at check-in (line.room_id stays
 *     NULL until then).
 *   - Lamport allocation: ask the per-establishment counter for the
 *     next seq so concurrent offline writes still converge.
 *   - Domain event: emit {@see ReservationCreated} so availability
 *     recompute, channel-confirmation push, and BI listeners fire.
 *
 * Validation rules that need the DB (uniqueness, FK existence) are
 * the controller's job via {@see CreateReservationRequest}; this
 * action only enforces business invariants.
 */
final class CreateReservationAction extends BaseAction
{
    public function __construct(
        private readonly LamportClock $lamportClock,
        private readonly QuoteReservationAction $quote,
        private readonly PersistReservationPricingAction $persistPricing,
        private readonly CheckReservationAvailabilityAction $checkAvailability,
        private readonly NightHoursResolver $nightHours,
        private readonly EnsureGuestNotBlacklistedAction $ensureNotBlacklisted,
        private readonly CreateGuestAction $createGuest,
        private readonly RedeemPromoCodeAction $redeemPromoCode,
    ) {}

    public function execute(CreateReservationInput $input): Reservation
    {
        return $this->transaction(function () use ($input): Reservation {
            // Idempotency: same key on the same tenant → same row.
            if ($input->idempotency_key !== null) {
                $existing = Reservation::query()
                    ->where('idempotency_key', $input->idempotency_key)
                    ->first();
                if ($existing !== null) {
                    return $existing;
                }
            }
            // Un rejeu par id client (pas de clé fournie, ou clé
            // absente côté serveur pour une raison quelconque) doit
            // retrouver la même réservation plutôt que d'en tenter
            // une seconde (chantier 5, Lot 7, ADR-0050 §2.7).
            if ($input->id !== null) {
                $existing = Reservation::query()->find($input->id);
                if ($existing !== null) {
                    return $existing;
                }
            }

            $establishmentId = app(\App\Support\Tenancy\Contracts\TenancyContext::class)
                ->currentEstablishmentId();

            if ($establishmentId === null) {
                throw new \DomainException(
                    'Cannot create a reservation without an active TenancyContext establishment_id.'
                );
            }

            // Chantier 2 (22 août 2026) — un walk-in sans client
            // recherché/sélectionné (`guest_id` absent, `guest_full_name`
            // seul renseigné — cas requis par `CreateReservationRequest`)
            // n'avait jusqu'ici aucune fiche `Guest` créée. Conséquence
            // vivante : `CheckInOutController::checkIn()` transmet ce
            // `guest_id` null à `OpenFolioInput`, dont le constructeur
            // exige une chaîne — chaque check-in d'un walk-in sans
            // fiche plantait (`TypeError`, 500). Décision du porteur
            // produit : une fiche minimale est désormais créée
            // systématiquement pour tout walk-in, au même titre qu'un
            // client recherché — cohérent avec l'hygiène CRM du
            // Chantier 24 (rien ne doit passer par la caisse sans
            // laisser de trace côté fiche client). La correspondance
            // avec un client existant homonyme reste gérée en aval par
            // le cluster de correspondance (Chantier 7,
            // `ProposeCorrespondenceOnGuestCreated`), pas ici.
            $resolvedGuestId = $input->guest_id;
            if ($resolvedGuestId === null) {
                $fullName = trim($input->guest_full_name);
                $parts = explode(' ', $fullName, 2);
                $firstName = $parts[0] !== '' ? $parts[0] : $fullName;
                $lastName = $parts[1] ?? $firstName;
                $guest = $this->createGuest->execute(new CreateGuestInput(
                    first_name: $firstName,
                    last_name: $lastName,
                    email: $input->guest_email,
                    phone: $input->guest_phone,
                    language: $input->guest_locale,
                ));
                $resolvedGuestId = $guest->id;
            }

            // M9-26/M9-27/M9-É13 — le statut liste noire du client est
            // vérifié avant toute écriture (row, compteur Lamport).
            // Sans dérogation managériale tracée, la création est
            // refusée (422 BLACKLISTED_GUEST) plutôt que de créer une
            // réservation qui n'aurait jamais dû exister. Une fiche
            // tout juste créée ci-dessus ne peut évidemment pas être
            // déjà en liste noire — l'appel reste utile pour le cas
            // `guest_id` fourni (client recherché).
            $blacklistWaiver = $this->ensureNotBlacklisted->execute(
                guestId: $resolvedGuestId,
                actorId: (string) $input->created_by_user_id,
                waiverReason: $input->blacklist_waiver_reason,
            );

            // M9 — les heures configurées de l'établissement bornent la
            // nuitée (voir NightCalculator) : résolues une seule fois
            // ici, réutilisées pour la réservation et sa ligne.
            $hours = $this->nightHours->resolve($establishmentId);

            // M9-6/M9-7/M9-É8 — la disponibilité de la catégorie est
            // vérifiée avant toute écriture, que la demande vienne
            // d'un guichet en ligne ou d'une remontée hors-ligne
            // (chantier 5, Lot 7). Sans `room_category_id` (devis
            // libre, catégorie non encore choisie), rien à vérifier.
            if ($input->room_category_id !== null) {
                // Chantier 24 — M9-É18 : verrou mutex sur les chambres
                // de la catégorie visée, posé ICI (le chemin
                // d'écriture) et non dans CheckReservationAvailabilityAction
                // (partagée avec l'écran de disponibilité en lecture
                // seule, où un verrou coûterait de la contention pour
                // rien). Sérialise deux créations concurrentes sur la
                // dernière chambre libre — même patron mutex que
                // AssignRoomToReservationAction::lockForUpdate().
                Room::query()
                    ->where('establishment_id', $establishmentId)
                    ->where('room_category_id', $input->room_category_id)
                    ->lockForUpdate()
                    ->get();
            }

            if ($input->room_category_id !== null
                && ! $this->checkAvailability->isAvailable(
                    $establishmentId,
                    $input->room_category_id,
                    $input->check_in_date,
                    $input->check_out_date,
                )) {
                throw new ReservationUnavailableException(
                    roomCategoryId: $input->room_category_id,
                    checkInDate: $input->check_in_date->toDateString(),
                    checkOutDate: $input->check_out_date->toDateString(),
                );
            }

            $nights = NightCalculator::count(
                checkInDate: $input->check_in_date,
                checkOutDate: $input->check_out_date,
                checkInTime: $hours['check_in_time'],
                checkOutTime: $hours['check_out_time'],
            );
            $lamportSeq = $this->lamportClock->next($establishmentId, 'reservations');

            // Sprint B2 — compute the canonical price BEFORE persisting.
            // If the rate engine raises (e.g. RatePlanNotFoundException),
            // the whole transaction rolls back and the caller gets a
            // clean 4xx response with the stable error code.
            //
            // Chantier 5, Lot 7 — sans `rate_plan_id` (devis libre,
            // tarif non encore choisi), il n'y a rien à chiffrer : la
            // réservation reste DRAFT avec des montants à 0, au même
            // titre que `room_category_id` optionnel plus haut. Forcer
            // un tarif ici casserait toute création sans plan tarifaire
            // déjà résolu, alors que `CreateReservationRequest` le
            // déclare explicitement `nullable`.
            // Chantier 14 (M12-4/M12-5) — un partenaire rattaché
            // impose son tarif négocié tant que son contrat est en
            // vigueur à la date d'arrivée (M12-3, voir
            // Partner::activeContractFor()) : le tarif négocié prime
            // alors sur le tarif public éventuellement transmis par
            // l'appelant. Sans contrat actif, le tarif fourni (ou
            // l'absence de tarif — devis libre) reste inchangé.
            $effectiveRatePlanId = $input->rate_plan_id;
            $partnerRateApplied = false;
            if ($input->partner_id !== null) {
                $activeContract = Partner::find($input->partner_id)
                    ?->activeContractFor($input->check_in_date);
                if ($activeContract?->rate_plan_id !== null) {
                    $effectiveRatePlanId = $activeContract->rate_plan_id;
                    $partnerRateApplied = true;
                }
            }

            // ADR-0063 — le tarif négocié d'un partenaire prime
            // toujours : une remise de groupe ne s'applique jamais
            // par-dessus un prix déjà spécifiquement négocié.
            $quoteResult = $effectiveRatePlanId !== null
                ? $this->quote->execute(new QuoteRequestInput(
                    rate_plan_id: $effectiveRatePlanId,
                    room_category_id: $input->room_category_id,
                    check_in_date: $input->check_in_date,
                    check_out_date: $input->check_out_date,
                    adults: $input->adults,
                    children: $input->children,
                    child_ages: $input->child_ages,
                    promo_code: $input->promo_code,
                    group_discount_percent: $partnerRateApplied ? null : $input->group_discount_percent,
                ))
                : null;

            $reservation = Reservation::create([
                ...($input->id !== null ? ['id' => $input->id] : []),
                'establishment_id' => $establishmentId,
                // ADR-0063 — une réservation fille d'un groupe
                // (`parent_reservation_id` fourni) n'est jamais elle-
                // même "mère" ; toute autre création reste inchangée.
                'is_master' => $input->parent_reservation_id === null,
                'parent_reservation_id' => $input->parent_reservation_id,
                'reference' => $input->reference,
                'source' => $input->source,
                'channel' => $input->channel,
                'guest_id' => $resolvedGuestId,
                'partner_id' => $input->partner_id,
                'guest_full_name' => $input->guest_full_name,
                'guest_email' => $input->guest_email,
                'guest_phone' => $input->guest_phone,
                'guest_locale' => $input->guest_locale,
                'guest_country_code' => $input->guest_country_code,
                'check_in_date' => $input->check_in_date,
                'check_out_date' => $input->check_out_date,
                'nights' => $nights,
                'adults' => $input->adults,
                'children' => $input->children,
                'child_ages' => $input->child_ages,
                'infants' => $input->infants,
                'room_category_id' => $input->room_category_id,
                'rate_plan_id' => $effectiveRatePlanId,
                'currency' => $input->currency,
                'status' => ($input->status ?? ReservationStatus::DRAFT)->value,
                'special_requests' => $input->special_requests,
                'metadata' => $input->metadata,
                'created_by_user_id' => $input->created_by_user_id,
                // M9-27 — dérogation tracée à la liste noire, si
                // applicable (voir EnsureGuestNotBlacklistedAction
                // plus haut). `null` sur les trois champs quand le
                // client n'est pas concerné.
                'blacklist_waived_by_user_id' => $blacklistWaiver['waived_by_user_id'] ?? null,
                'blacklist_waiver_reason' => $blacklistWaiver['reason'] ?? null,
                'blacklist_waived_at' => $blacklistWaiver['waived_at'] ?? null,
                'created_offline' => $input->created_offline,
                'terminal_id' => $input->terminal_id,
                // Chantier 5, Lot 7 — cette Action ne s'exécute que
                // côté serveur : si elle tourne, la ligne est en
                // train d'être synchronisée maintenant, que
                // `created_offline` soit vrai ou faux. `synced_at`
                // marque toujours l'instant présent (le ternaire
                // précédent le mettait à `null` pour toute création
                // hors-ligne, y compris au moment même de la remontée).
                'synced_at' => now(),
                'lamport_seq' => max($lamportSeq, $input->lamport_seq),
                'idempotency_key' => $input->idempotency_key,
                // Sprint B2 — the price is set by the persist step
                // below (it must reflect the same quote the caller
                // already saw).
                'total_amount' => 0,
                'tax_amount' => 0,
            ]);

            // One default line covering the whole stay — room_id
            // stays NULL until check-in (or pre-assignment).
            ReservationLine::create([
                'establishment_id' => $reservation->establishment_id,
                'reservation_id' => $reservation->id,
                'room_category_id' => $input->room_category_id,
                'guest_full_name' => $input->guest_full_name,
                'adults' => $input->adults,
                'children' => $input->children,
                'infants' => $input->infants,
                'check_in_date' => $input->check_in_date,
                'check_out_date' => $input->check_out_date,
                'nights' => $nights,
                'nightly_rate' => 0,
                'line_total' => 0,
                'currency' => $input->currency,
                'status' => 'EXPECTED',
                'created_offline' => $input->created_offline,
                'terminal_id' => $input->terminal_id,
                // Chantier 5, Lot 7 — cette Action ne s'exécute que
                // côté serveur : si elle tourne, la ligne est en
                // train d'être synchronisée maintenant, que
                // `created_offline` soit vrai ou faux. `synced_at`
                // marque toujours l'instant présent (le ternaire
                // précédent le mettait à `null` pour toute création
                // hors-ligne, y compris au moment même de la remontée).
                'synced_at' => now(),
                'lamport_seq' => max($lamportSeq, $input->lamport_seq),
            ]);

            // Sprint B2 — now that the row + line exist, apply the
            // computed price to them. Uses the same transaction.
            // Skipped entirely for an unpriced draft (no rate_plan_id).
            if ($quoteResult !== null) {
                $this->persistPricing->apply($reservation->fresh(), $quoteResult);

                // Chantier 28 — M8-14/15 : le quota et la trace d'un
                // code promo ne sont consommés qu'ici, à la
                // confirmation effective de la réservation — jamais au
                // devis, pour qu'un devis abandonné ne décompte rien.
                if ($quoteResult['promo_code'] !== null) {
                    $totalAfter = (string) $quoteResult['grand_total'];
                    // Approximation documentée : le total "avant" ne
                    // recalcule pas la taxe sur la part remisée — écart
                    // acceptable pour une trace d'audit, jamais utilisé
                    // pour un calcul financier en aval.
                    $totalBefore = bcadd($totalAfter, (string) $quoteResult['discount_total'], 4);
                    $this->redeemPromoCode->execute(
                        promoCode: \App\Domain\Rate\Models\PromoCode::findOrFail($quoteResult['promo_code']['id']),
                        reservationId: $reservation->id,
                        guestId: $resolvedGuestId,
                        discountAmount: (string) $quoteResult['discount_total'],
                        totalBefore: $totalBefore,
                        totalAfter: $totalAfter,
                    );
                }
            }

            // M9-27 — la dérogation liste noire n'est tracée par un
            // événement dédié que si elle a réellement eu lieu (pas
            // de bruit d'audit pour une réservation non concernée).
            if ($blacklistWaiver !== null) {
                $this->emit(new GuestBlacklistWaived(
                    reservation: $reservation->fresh(),
                    actorId: $blacklistWaiver['waived_by_user_id'],
                    reason: $blacklistWaiver['reason'],
                ));
            }

            $this->emit(new ReservationCreated(
                reservation: $reservation->fresh('lines'),
                actorId: (string) $input->created_by_user_id,
            ));

            return $reservation->fresh('lines');
        });
    }
}
