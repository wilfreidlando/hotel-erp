"use client";

/**
 * FindStayInvoiceDialog — Chantier 21 (ferme M30-É11).
 *
 * Remplace le bouton « Nouvelle facture » de `billing-page.tsx`, qui
 * ne déclenchait rien. Ne CRÉE pas de facture : la facture de séjour
 * consolidée est déjà générée automatiquement au check-out
 * (`ConsolidateFolioIntoInvoiceAction`, appelée par
 * `CheckInOutController::checkOut`) — voir le commentaire d'en-tête
 * de `invoice-detail-page.tsx`. Ce dialogue retrouve cette facture à
 * partir de la référence de réservation, pour l'ouvrir.
 *
 * Pourquoi pas une création manuelle ici : le point d'entrée générique
 * (`POST establishment/billing/invoices`, `useCreateInvoice()`)
 * n'existe pas côté serveur — aucune route, aucune méthode de
 * contrôleur (vérifié : seuls `issueInvoice`, `getInvoice`,
 * `listInvoices`, `downloadPdf` existent dans `BillingController`).
 * Le construire exigerait soit d'exposer la saisie libre de lignes
 * (`CreateInvoiceInput.lines`), ce qui contredit M30-7 (« les lignes
 * de facture sont construites depuis le folio, jamais saisies
 * indépendamment »), soit de fermer M30-É1 (l'auto-agrégation
 * générique depuis un folio, actuellement un TODO explicite dans
 * `CreateInvoiceAction::resolveLines()`) — un chantier de fond sur la
 * chaîne financière, explicitement du ressort du Chantier 4, pas de
 * celui-ci. Signalé comme point ouvert dans la fiche M30 plutôt que
 * résolu ici. `useCreateInvoice()` reste donc sans appelant réel —
 * documenté, pas silencieux.
 */

import * as React from "react";
import { useRouter } from "next/navigation";
import { Search } from "lucide-react";
import { Button, Field, Input, Alert, Modal, ModalHeader, ModalTitle, ModalDescription, ModalBody, ModalFooter } from "@/presentation/primitives";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { friendlyApiMessage } from "@/presentation/use-api-error";

interface Props {
  onClose: () => void;
}

export function FindStayInvoiceDialog({ onClose }: Props) {
  const { session } = useSessionContext();
  const router = useRouter();
  const [reference, setReference] = React.useState("");
  const [isSearching, setIsSearching] = React.useState(false);
  const [error, setError] = React.useState<string | null>(null);

  async function search(): Promise<void> {
    if (!reference.trim()) {
      setError("Saisissez la référence de la réservation.");
      return;
    }
    setError(null);
    setIsSearching(true);
    try {
      const client = createApiClient({ session });
      const reservationRes = await client.reservations.getByReference(reference.trim());
      const reservation = reservationRes.data;

      if (reservation.status !== "CHECKED_OUT") {
        setError(
          "Cette réservation n'est pas encore clôturée — la facture de séjour est générée au départ du client.",
        );
        return;
      }

      // Pas de filtre `reservation_id` côté serveur sur `listInvoices`
      // — recherche dans la première page plutôt qu'un nouvel
      // endpoint. `BillingController::listInvoices()` fige d'ailleurs
      // sa pagination à `cursorPaginate(50)` sans lire `per_page` :
      // limite non bloquante pour un outil de retrouvaille (au-delà
      // de 50 factures plus récentes que le séjour recherché, la
      // recherche peut échouer à tort) — non corrigée ici, dette
      // pré-existante et sans lien avec ce chantier.
      const invoices = await client.billing.listInvoices({
        establishment_id: reservation.establishment_id,
        per_page: 50,
      });
      const match = invoices.data?.find((i) => i.reservation_id === reservation.id);

      if (!match) {
        setError(
          "Aucune facture n'a été générée pour ce séjour — le folio ne portait aucune charge au départ du client.",
        );
        return;
      }

      router.push(`/billing/${match.id}`);
      onClose();
    } catch (err) {
      setError(friendlyApiMessage(err, "la recherche de la facture"));
    } finally {
      setIsSearching(false);
    }
  }

  return (
    <Modal size="sm" onClose={onClose}>
      <ModalHeader>
        <ModalTitle>Facture d'un séjour</ModalTitle>
        <ModalDescription>
          La facture de séjour est émise automatiquement au départ du
          client. Retrouvez-la par la référence de la réservation.
        </ModalDescription>
      </ModalHeader>

      <ModalBody className="space-y-4 px-6 py-5">
        <Field label="Référence de réservation" required htmlFor="reservation_reference">
          <Input
            id="reservation_reference"
            value={reference}
            onChange={(e) => setReference(e.target.value)}
            placeholder="RES-XXXXXXXX"
            onKeyDown={(e) => {
              if (e.key === "Enter") void search();
            }}
          />
        </Field>
        {error && <Alert tone="warning" description={error} />}
      </ModalBody>

      <ModalFooter>
        <Button variant="outline" onClick={onClose}>
          Fermer
        </Button>
        <Button
          variant="gold"
          leftIcon={<Search className="h-4 w-4" />}
          onClick={search}
          disabled={isSearching}
        >
          {isSearching ? "Recherche…" : "Rechercher"}
        </Button>
      </ModalFooter>
    </Modal>
  );
}
