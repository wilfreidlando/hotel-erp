"use client";

/**
 * ReservationCreateSheet — Chantier 21 (ferme M9-É12).
 *
 * Orchestrateur : état du formulaire, validation, soumission, bascule
 * entre l'étape 1 (création) et l'étape 2 (garantie, optionnelle) et
 * assemblage des sections. Même pattern de sheet que `CheckInSheet`,
 * plutôt qu'une nouvelle route dédiée. Sections à
 * responsabilité unique dans ce même dossier — voir
 * `presentation/establishments/setup/` pour le précédent de ce
 * découpage en sous-dossier dans le dépôt.
 *
 * Couvre, sur demande explicite du porteur produit après relecture,
 * tout ce qui est faisable au moment de la création — pas seulement
 * le minimum contractuel :
 *   - Client (recherche d'un client existant OU saisie directe pour
 *     un walk-in — M9-2) — `reservation-create-guest-section.tsx`
 *   - Catégorie de chambre, dates, occupants (jamais une chambre
 *     précise — M9-3, l'attribution se fait au check-in) —
 *     `reservation-create-stay-section.tsx`
 *   - Canal d'origine (M9-2) — `reservation-create-channel-section.tsx`
 *   - Plan tarifaire, optionnel — `reservation-create-rate-plan-section.tsx`.
 *     Sans sélection, la réservation reste un devis non chiffré
 *     (DRAFT, montants à 0), un repli déjà supporté par
 *     `CreateReservationAction` — pas une valeur par défaut inventée.
 *   - Garantie (M9-11/M9-12), dans le même geste utilisateur juste
 *     après la création — `reservation-create-guarantee-step.tsx`.
 *     `POST .../guarantee` est une action distincte du contrat de
 *     création, enchaînée ici plutôt que dans le même appel (le
 *     serveur ne l'accepte pas autrement). Étape escamotable
 *     ("Plus tard") : M9-13 n'exige une garantie valide qu'à la
 *     remise de la chambre, jamais à la création.
 *
 * Recherche de client existant : `GuestSection` appelle directement
 * `client.reservations.searchGuests()` — le type de retour a été
 * corrigé dans ce même chantier (voir `GuestSearchResult`,
 * `packages/api-client/src/modules/reservations.ts`). La création
 * rapide de fiche client depuis cette sheet reste hors périmètre : un
 * walk-in sans fiche connue se saisit directement dans les champs
 * client, comme le permet le contrat serveur (`guest_full_name`
 * requis, `guest_id` optionnel). La création d'une vraie fiche passe
 * désormais par l'écran `/guests` (Chantier 27, lot lourd) —
 * l'ancien `GuestCreateDialog`/`useCreateGuest` visait un endpoint
 * (`/guests`) qui n'a jamais existé côté serveur ; supprimé plutôt
 * que corrigé ici (mort, jamais monté nulle part), reconstruit
 * proprement contre `establishment/guests`.
 *
 * Erreurs : tout passage par `friendlyApiMessage` (aucun `error.message`
 * brut affiché). Le rejet de disponibilité (`RESERVATION_UNAVAILABLE`,
 * M9-6/M9-7) est traduit en langage métier dans le classificateur
 * partagé (`presentation/use-api-error.ts`), pas ici — un seul
 * mécanisme d'erreur pour tout le dépôt.
 */

import * as React from "react";
import { Button, Field, Textarea, Alert } from "@/presentation/primitives";
import {
  Modal,
  ModalHeader,
  ModalTitle,
  ModalDescription,
  ModalBody,
  ModalFooter,
} from "@/presentation/primitives/sheet";
import { mintIdempotencyKey } from "@hotel-erp/offline";
import { useCreateReservation } from "../use-reservations";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { generateReservationReference } from "./reservation-reference";
import { GuestSection } from "./reservation-create-guest-section";
import { StaySection } from "./reservation-create-stay-section";
import { ChannelSection } from "./reservation-create-channel-section";
import { RatePlanSection } from "./reservation-create-rate-plan-section";
import { GuaranteeStep } from "./reservation-create-guarantee-step";
import type { GuestSearchResult } from "@hotel-erp/api-client";
import type { Reservation, ReservationSource } from "@hotel-erp/domain-types";

export interface ReservationCreateSheetProps {
  onClose: () => void;
  onSuccess?: (reservationId: string) => void;
}

export function ReservationCreateSheet({ onClose, onSuccess }: ReservationCreateSheetProps) {
  const [createdReservation, setCreatedReservation] = React.useState<Reservation | null>(null);

  function finish(): void {
    if (createdReservation) onSuccess?.(createdReservation.id);
    onClose();
  }

  if (createdReservation) {
    return <GuaranteeStep reservation={createdReservation} onDone={finish} />;
  }

  return <ReservationFormStep onClose={onClose} onCreated={setCreatedReservation} />;
}

// =====================================================================
// Step 1 — reservation form (assemblage des sections)
// =====================================================================

interface ReservationFormStepProps {
  onClose: () => void;
  onCreated: (r: Reservation) => void;
}

function ReservationFormStep({ onClose, onCreated }: ReservationFormStepProps) {
  const createReservation = useCreateReservation();

  // S11 (chantier 21) — id client + référence générés une seule fois
  // à l'ouverture du formulaire, pas à chaque tentative de
  // soumission : un double-clic ou une resoumission après erreur
  // transitoire porte le même `id`, que `CreateReservationAction`
  // déduplique déjà (`Reservation::find($input->id)` avant toute
  // écriture) — le bouton désactivé pendant l'envoi (`isPending`)
  // reste la première barrière, celle-ci est le filet de sécurité
  // serveur, même mécanisme que la remontée hors-ligne (ADR-0050).
  const [clientId] = React.useState(() => mintIdempotencyKey());
  const [reference] = React.useState(() => generateReservationReference());

  const [selectedGuest, setSelectedGuest] = React.useState<GuestSearchResult | null>(null);
  const [guestFullName, setGuestFullName] = React.useState("");
  const [guestEmail, setGuestEmail] = React.useState("");
  const [guestPhone, setGuestPhone] = React.useState("");
  // M9-27 — motif de dérogation managériale, uniquement pertinent
  // (et envoyé) quand le client sélectionné est signalé en liste
  // noire — voir `submit()` plus bas et `GuestSection`.
  const [blacklistWaiverReason, setBlacklistWaiverReason] = React.useState("");
  const [checkInDate, setCheckInDate] = React.useState("");
  const [checkOutDate, setCheckOutDate] = React.useState("");
  const [adults, setAdults] = React.useState(1);
  const [childrenCount, setChildrenCount] = React.useState(0);
  const [roomCategoryId, setRoomCategoryId] = React.useState("");
  const [ratePlanId, setRatePlanId] = React.useState("");
  const [source, setSource] = React.useState<ReservationSource | "">("");
  const [specialRequests, setSpecialRequests] = React.useState("");
  const [formError, setFormError] = React.useState<string | null>(null);

  async function submit(): Promise<void> {
    setFormError(null);

    if (!guestFullName.trim()) {
      setFormError("Le nom du client est requis.");
      return;
    }
    if (!checkInDate || !checkOutDate) {
      setFormError("Les dates d'arrivée et de départ sont requises.");
      return;
    }
    if (checkOutDate <= checkInDate) {
      setFormError("La date de départ doit être postérieure à la date d'arrivée.");
      return;
    }
    if (!roomCategoryId) {
      setFormError("Sélectionnez une catégorie de chambre.");
      return;
    }
    if (!source) {
      setFormError("Sélectionnez le canal d'origine de la réservation.");
      return;
    }

    try {
      const created = await createReservation.mutateAsync({
        id: clientId,
        idempotency_key: clientId,
        reference,
        source,
        guest_id: selectedGuest?.id,
        guest_full_name: guestFullName.trim(),
        guest_email: guestEmail.trim() || null,
        guest_phone: guestPhone.trim() || null,
        check_in_date: checkInDate,
        check_out_date: checkOutDate,
        adults,
        children: childrenCount,
        room_category_id: roomCategoryId,
        rate_plan_id: ratePlanId || undefined,
        special_requests: specialRequests.trim() || null,
        // M9-27 — n'envoyer le motif que si le client sélectionné est
        // réellement signalé : sinon le champ n'existe pas dans le
        // formulaire et l'envoyer systématiquement (même vide)
        // polluerait le payload sans raison.
        ...(selectedGuest?.is_blacklisted
          ? { blacklist_waiver_reason: blacklistWaiverReason.trim() || null }
          : {}),
      });
      onCreated(created);
    } catch (err) {
      setFormError(friendlyApiMessage(err, "la création de la réservation"));
    }
  }

  return (
    <Modal size="lg" onClose={onClose}>
      <ModalHeader>
        <ModalTitle>Nouvelle réservation</ModalTitle>
        <ModalDescription>
          Client de passage (walk-in), réservation téléphonique ou par
          courriel — la disponibilité de la catégorie est revérifiée au
          moment de l'enregistrement.
        </ModalDescription>
      </ModalHeader>

      <ModalBody className="space-y-5 px-6 py-5">
        <GuestSection
          selectedGuest={selectedGuest}
          onSelectGuest={(g) => {
            setSelectedGuest(g);
            setGuestFullName(g.full_name);
            setGuestEmail(g.email ?? "");
            setGuestPhone(g.phone ?? "");
            // Un client fraîchement sélectionné ne porte jamais le
            // motif d'une dérogation précédente (ex. l'opérateur avait
            // d'abord choisi un autre client signalé puis a changé).
            setBlacklistWaiverReason("");
          }}
          onClearGuest={() => {
            setSelectedGuest(null);
            setGuestFullName("");
            setGuestEmail("");
            setGuestPhone("");
            setBlacklistWaiverReason("");
          }}
          guestFullName={guestFullName}
          guestEmail={guestEmail}
          guestPhone={guestPhone}
          onChangeFullName={setGuestFullName}
          onChangeEmail={setGuestEmail}
          onChangePhone={setGuestPhone}
          blacklistWaiverReason={blacklistWaiverReason}
          onChangeBlacklistWaiverReason={setBlacklistWaiverReason}
        />

        <StaySection
          checkInDate={checkInDate}
          checkOutDate={checkOutDate}
          adults={adults}
          childrenCount={childrenCount}
          roomCategoryId={roomCategoryId}
          onChangeCheckIn={setCheckInDate}
          onChangeCheckOut={setCheckOutDate}
          onChangeAdults={setAdults}
          onChangeChildren={setChildrenCount}
          onChangeRoomCategory={setRoomCategoryId}
        />

        <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
          <ChannelSection source={source} onChangeSource={setSource} />
          <RatePlanSection ratePlanId={ratePlanId} onChangeRatePlan={setRatePlanId} />
        </div>

        <Field label="Demandes particulières" optional htmlFor="special_requests">
          <Textarea
            id="special_requests"
            rows={2}
            maxLength={2000}
            value={specialRequests}
            onChange={(e) => setSpecialRequests(e.target.value)}
          />
        </Field>

        {formError && <Alert tone="danger" description={formError} />}
      </ModalBody>

      <ModalFooter>
        <Button variant="outline" onClick={onClose}>
          Annuler
        </Button>
        <Button variant="gold" onClick={submit} disabled={createReservation.isPending}>
          {createReservation.isPending ? "Création…" : "Créer la réservation"}
        </Button>
      </ModalFooter>
    </Modal>
  );
}
