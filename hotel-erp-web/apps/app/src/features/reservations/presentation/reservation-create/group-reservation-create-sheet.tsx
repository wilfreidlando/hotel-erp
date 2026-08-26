"use client";

/**
 * GroupReservationCreateSheet — ADR-0063.
 *
 * Crée une réservation de groupe : une mère + une chambre fille par
 * ligne renseignée. Même patron d'orchestration que
 * `ReservationCreateSheet` (état du formulaire, validation, soumission),
 * mais la « chambre » devient une liste dynamique — chaque ligne
 * réutilise `StaySection`/`RatePlanSection`, déjà éprouvées par la
 * création individuelle, plutôt que de dupliquer leur logique.
 *
 * Tarif de groupe et dépôt éventuel sont calculés et appliqués côté
 * serveur (`GroupBookingPolicy`) — cet écran ne décide de rien, il
 * transmet. Si le serveur refuse faute de dépôt suffisant
 * (`GROUP_DEPOSIT_REQUIRED`), les champs de dépôt apparaissent pour
 * que l'opérateur renseigne le montant encaissé et resoumette — même
 * mécanisme que la dérogation à la limite de crédit au check-out.
 */

import * as React from "react";
import { Plus, Trash2 } from "lucide-react";
import { Button, Field, Input, Select, Alert, Textarea } from "@/presentation/primitives";
import {
  Modal,
  ModalHeader,
  ModalTitle,
  ModalDescription,
  ModalBody,
  ModalFooter,
} from "@/presentation/primitives/sheet";
import { useCreateGroupReservation } from "../use-reservations";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { useCurrencyConversion } from "@/presentation/use-currency-conversion";
import { generateReservationReference } from "./reservation-reference";
import { StaySection } from "./reservation-create-stay-section";
import { RatePlanSection } from "./reservation-create-rate-plan-section";
import { ChannelSection } from "./reservation-create-channel-section";
import type { ReservationSource } from "@hotel-erp/domain-types";

export interface GroupReservationCreateSheetProps {
  onClose: () => void;
  onSuccess?: (reservationId: string) => void;
}

interface RoomRowState {
  key: string;
  checkInDate: string;
  checkOutDate: string;
  adults: number;
  childrenCount: number;
  roomCategoryId: string;
  ratePlanId: string;
  guestFullName: string;
}

function makeEmptyRoom(): RoomRowState {
  return {
    key: crypto.randomUUID(),
    checkInDate: "",
    checkOutDate: "",
    adults: 2,
    childrenCount: 0,
    roomCategoryId: "",
    ratePlanId: "",
    guestFullName: "",
  };
}

const DEPOSIT_METHOD_LABEL: Record<string, string> = {
  CASH: "Espèces",
  CARD: "Carte bancaire",
  BANK_TRANSFER: "Virement",
  CHECK: "Chèque",
  VOUCHER: "Bon d'échange",
  ONLINE_GATEWAY: "Passerelle en ligne",
};

export function GroupReservationCreateSheet({ onClose, onSuccess }: GroupReservationCreateSheetProps) {
  const createGroup = useCreateGroupReservation();
  const fx = useCurrencyConversion();

  const [reference] = React.useState(() => `GRP-${generateReservationReference().slice(4)}`);
  const [organizerName, setOrganizerName] = React.useState("");
  const [organizerEmail, setOrganizerEmail] = React.useState("");
  const [organizerPhone, setOrganizerPhone] = React.useState("");
  const [source, setSource] = React.useState<ReservationSource | "">("");
  const [rooms, setRooms] = React.useState<RoomRowState[]>([makeEmptyRoom(), makeEmptyRoom()]);
  const [formError, setFormError] = React.useState<string | null>(null);

  // ADR-0063 — n'apparaît qu'après un refus explicite du serveur
  // (GROUP_DEPOSIT_REQUIRED), jamais affiché par défaut : le montant
  // exigé dépend d'une politique et d'un devis que cet écran ne
  // calcule pas lui-même.
  const [depositRequired, setDepositRequired] = React.useState(false);
  const [depositAmount, setDepositAmount] = React.useState("");
  const [depositMethod, setDepositMethod] = React.useState("CASH");

  function updateRoom(key: string, patch: Partial<RoomRowState>): void {
    setRooms((prev) => prev.map((r) => (r.key === key ? { ...r, ...patch } : r)));
  }

  function addRoom(): void {
    setRooms((prev) => [...prev, makeEmptyRoom()]);
  }

  function removeRoom(key: string): void {
    setRooms((prev) => (prev.length > 1 ? prev.filter((r) => r.key !== key) : prev));
  }

  async function submit(): Promise<void> {
    setFormError(null);

    if (!organizerName.trim()) {
      setFormError("Le nom de l'organisateur est requis.");
      return;
    }
    if (!source) {
      setFormError("Sélectionnez le canal d'origine de la réservation.");
      return;
    }
    for (const room of rooms) {
      if (!room.checkInDate || !room.checkOutDate) {
        setFormError("Chaque chambre doit porter une date d'arrivée et de départ.");
        return;
      }
      if (room.checkOutDate <= room.checkInDate) {
        setFormError("La date de départ doit être postérieure à la date d'arrivée, pour chaque chambre.");
        return;
      }
      if (!room.roomCategoryId) {
        setFormError("Sélectionnez une catégorie pour chaque chambre.");
        return;
      }
    }
    if (depositRequired && depositAmount.trim() === "") {
      setFormError("Indiquez le montant du dépôt encaissé.");
      return;
    }

    try {
      const created = await createGroup.mutateAsync({
        reference,
        organizer_name: organizerName.trim(),
        organizer_email: organizerEmail.trim() || null,
        organizer_phone: organizerPhone.trim() || null,
        currency: fx.base,
        source,
        rooms: rooms.map((r) => ({
          room_category_id: r.roomCategoryId,
          rate_plan_id: r.ratePlanId || null,
          check_in_date: r.checkInDate,
          check_out_date: r.checkOutDate,
          adults: r.adults,
          children: r.childrenCount,
          guest_full_name: r.guestFullName.trim() || null,
        })),
        ...(depositRequired
          ? { deposit_amount: depositAmount.trim(), deposit_method: depositMethod as never }
          : {}),
      });
      onSuccess?.(created.id);
      onClose();
    } catch (err) {
      const code = (err as { code?: string } | null)?.code;
      if (code === "GROUP_DEPOSIT_REQUIRED") {
        setDepositRequired(true);
      }
      setFormError(friendlyApiMessage(err, "la création du groupe"));
    }
  }

  return (
    <Modal size="xl" onClose={onClose}>
      <ModalHeader>
        <ModalTitle>Nouvelle réservation de groupe</ModalTitle>
        <ModalDescription>
          Une réservation mère est créée pour l&apos;organisateur, avec une réservation
          fille par chambre — chacune revérifiée pour sa propre disponibilité.
        </ModalDescription>
      </ModalHeader>

      <ModalBody className="space-y-5 px-6 py-5">
        <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
          <Field label="Organisateur / groupe" required htmlFor="organizer_name">
            <Input
              id="organizer_name"
              value={organizerName}
              onChange={(e) => setOrganizerName(e.target.value)}
              placeholder="Ex. Association des anciens élèves"
            />
          </Field>
          <Field label="Courriel" optional htmlFor="organizer_email">
            <Input
              id="organizer_email"
              type="email"
              value={organizerEmail}
              onChange={(e) => setOrganizerEmail(e.target.value)}
            />
          </Field>
          <Field label="Téléphone" optional htmlFor="organizer_phone">
            <Input
              id="organizer_phone"
              value={organizerPhone}
              onChange={(e) => setOrganizerPhone(e.target.value)}
            />
          </Field>
        </div>

        <ChannelSection source={source} onChangeSource={setSource} />

        <div className="space-y-4">
          <div className="flex items-center justify-between">
            <p className="text-sm font-medium text-ink-900">
              Chambres du groupe ({rooms.length})
            </p>
            <Button variant="outline" size="sm" leftIcon={<Plus className="h-4 w-4" />} onClick={addRoom}>
              Ajouter une chambre
            </Button>
          </div>

          {rooms.map((room, index) => (
            <div key={room.key} className="rounded-lg border border-ink-200 bg-canvas-subtle p-4">
              <div className="mb-3 flex items-center justify-between">
                <p className="text-xs font-medium uppercase tracking-wider text-ink-500">
                  Chambre {index + 1}
                </p>
                {rooms.length > 1 && (
                  <button
                    type="button"
                    onClick={() => removeRoom(room.key)}
                    className="text-ink-400 hover:text-ruby-600"
                    aria-label={`Retirer la chambre ${index + 1}`}
                  >
                    <Trash2 className="h-4 w-4" />
                  </button>
                )}
              </div>

              <div className="space-y-3">
                <StaySection
                  checkInDate={room.checkInDate}
                  checkOutDate={room.checkOutDate}
                  adults={room.adults}
                  childrenCount={room.childrenCount}
                  roomCategoryId={room.roomCategoryId}
                  onChangeCheckIn={(v) => updateRoom(room.key, { checkInDate: v })}
                  onChangeCheckOut={(v) => updateRoom(room.key, { checkOutDate: v })}
                  onChangeAdults={(v) => updateRoom(room.key, { adults: v })}
                  onChangeChildren={(v) => updateRoom(room.key, { childrenCount: v })}
                  onChangeRoomCategory={(v) => updateRoom(room.key, { roomCategoryId: v })}
                />

                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                  <RatePlanSection
                    ratePlanId={room.ratePlanId}
                    onChangeRatePlan={(v) => updateRoom(room.key, { ratePlanId: v })}
                  />
                  <Field
                    label="Occupant de cette chambre"
                    optional
                    htmlFor={`guest_full_name_${room.key}`}
                    hint="Sans saisie, le nom de l'organisateur est utilisé."
                  >
                    <Input
                      id={`guest_full_name_${room.key}`}
                      value={room.guestFullName}
                      onChange={(e) => updateRoom(room.key, { guestFullName: e.target.value })}
                    />
                  </Field>
                </div>
              </div>
            </div>
          ))}
        </div>

        {depositRequired && (
          <div className="rounded-md border border-amber-200 bg-amber-50 px-3 py-2">
            <p className="text-xs uppercase tracking-wider text-amber-700">
              Dépôt requis pour ce groupe
            </p>
            <p className="mt-1 text-xs text-amber-700">
              La politique de groupe de l&apos;établissement exige un dépôt avant de
              confirmer cette réservation. Indiquez le montant encaissé et le moyen de
              paiement.
            </p>
            <div className="mt-2 grid grid-cols-1 gap-3 sm:grid-cols-2">
              <Field label={`Montant du dépôt (${fx.base})`} required htmlFor="deposit_amount">
                <Input
                  id="deposit_amount"
                  type="number"
                  min={0}
                  step="0.01"
                  value={depositAmount}
                  onChange={(e) => setDepositAmount(e.target.value)}
                />
              </Field>
              <Field label="Moyen de paiement" required htmlFor="deposit_method">
                <Select
                  id="deposit_method"
                  value={depositMethod}
                  onChange={(e) => setDepositMethod(e.target.value)}
                >
                  {Object.entries(DEPOSIT_METHOD_LABEL).map(([value, label]) => (
                    <option key={value} value={value}>
                      {label}
                    </option>
                  ))}
                </Select>
              </Field>
            </div>
          </div>
        )}

        {formError && <Alert tone="danger" description={formError} />}
      </ModalBody>

      <ModalFooter>
        <Button variant="outline" onClick={onClose}>
          Annuler
        </Button>
        <Button variant="gold" onClick={submit} disabled={createGroup.isPending}>
          {createGroup.isPending ? "Création…" : "Créer le groupe"}
        </Button>
      </ModalFooter>
    </Modal>
  );
}
