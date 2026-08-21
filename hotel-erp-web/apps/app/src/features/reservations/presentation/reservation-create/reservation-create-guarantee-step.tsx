"use client";

/**
 * GuaranteeStep — deuxième étape, après la création réussie de la
 * réservation (M9-11/M9-12). Explicitement escamotable : M9-13
 * n'exige une garantie valide qu'à la remise de la chambre (check-in),
 * jamais à la création.
 *
 * Types de garantie réellement acceptés par le serveur
 * (`TakeGuaranteeAction::ALLOWED_TYPES`) — voir
 * `GUARANTEE_TYPE_LABEL` dans le registre de statuts pour le détail
 * du point ouvert M9-12 (le serveur ne distingue pas dépôt en
 * espèces / pré-paiement / caution).
 */

import * as React from "react";
import { Button, Field, Input, Select, Alert } from "@/presentation/primitives";
import {
  Modal,
  ModalHeader,
  ModalTitle,
  ModalDescription,
  ModalBody,
  ModalFooter,
} from "@/presentation/primitives/sheet";
import { useTakeGuarantee } from "../use-reservations";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { GUARANTEE_TYPE_LABEL, pickLabel } from "@/presentation/status/status-registry";
import { useT } from "@/i18n/i18n";
import type { Reservation } from "@hotel-erp/domain-types";

type GuaranteeType = "CARD" | "DEPOSIT" | "AGENCY";

const GUARANTEE_TYPE_KEYS = Object.keys(GUARANTEE_TYPE_LABEL) as GuaranteeType[];

export interface GuaranteeStepProps {
  reservation: Reservation;
  onDone: () => void;
  /**
   * Chantier 22 (M9-É14) — la modale est désormais aussi ouverte
   * depuis `reservation-list-page.tsx` pour une réservation déjà
   * existante (action « Prendre une garantie »), où le libellé par
   * défaut (« … créée ») serait trompeur. Titre/description
   * personnalisables ; la création garde son texte d'origine par
   * défaut.
   */
  title?: string;
  description?: React.ReactNode;
}

export function GuaranteeStep({ reservation, onDone, title, description }: GuaranteeStepProps) {
  // Chantier 21, correction post-relecture — le libellé du type de
  // garantie ne vit plus qu'à un seul endroit (`GUARANTEE_TYPE_LABEL`
  // dans le registre, adossé aux clés i18n déjà bilingues) : cet
  // écran l'importe au lieu de dupliquer une traduction locale, comme
  // `reservation-detail-page.tsx` qui affiche la même donnée ensuite.
  const t = useT();
  const takeGuarantee = useTakeGuarantee();
  const [guaranteeType, setGuaranteeType] = React.useState<GuaranteeType | "">("");
  const [guaranteeReference, setGuaranteeReference] = React.useState("");
  const [error, setError] = React.useState<string | null>(null);

  async function submit(): Promise<void> {
    if (!guaranteeType) {
      setError("Sélectionnez un type de garantie, ou passez cette étape.");
      return;
    }
    setError(null);
    try {
      await takeGuarantee.mutateAsync({
        id: reservation.id,
        guarantee_type: guaranteeType,
        guarantee_reference: guaranteeReference.trim() || null,
      });
      onDone();
    } catch (err) {
      setError(friendlyApiMessage(err, "l'enregistrement de la garantie"));
    }
  }

  return (
    <Modal size="md" onClose={onDone}>
      <ModalHeader>
        <ModalTitle>{title ?? `Réservation ${reservation.reference} créée`}</ModalTitle>
        <ModalDescription>
          {description ?? (
            <>
              Enregistrer une garantie maintenant, ou plus tard — avant le
              check-in, aucune chambre n'est remise sans garantie valide
              (M9-13), sauf dérogation tracée du chef de réception.
            </>
          )}
        </ModalDescription>
      </ModalHeader>

      <ModalBody className="space-y-4 px-6 py-5">
        <Field label="Type de garantie" optional htmlFor="guarantee_type">
          <Select
            id="guarantee_type"
            value={guaranteeType}
            onChange={(e) => setGuaranteeType(e.target.value as GuaranteeType)}
          >
            <option value="">— Aucune pour l'instant —</option>
            {GUARANTEE_TYPE_KEYS.map((type) => (
              <option key={type} value={type}>
                {pickLabel(GUARANTEE_TYPE_LABEL[type], t)}
              </option>
            ))}
          </Select>
        </Field>

        {guaranteeType && (
          <Field
            label="Référence / justificatif"
            optional
            htmlFor="guarantee_reference"
            hint="Numéro de bordereau de dépôt, référence de prise en charge agence…"
          >
            <Input
              id="guarantee_reference"
              value={guaranteeReference}
              onChange={(e) => setGuaranteeReference(e.target.value)}
            />
          </Field>
        )}

        {error && <Alert tone="danger" description={error} />}
      </ModalBody>

      <ModalFooter>
        <Button variant="outline" onClick={onDone}>
          Plus tard
        </Button>
        <Button variant="gold" onClick={submit} disabled={takeGuarantee.isPending || !guaranteeType}>
          {takeGuarantee.isPending ? "Enregistrement…" : "Enregistrer la garantie"}
        </Button>
      </ModalFooter>
    </Modal>
  );
}
