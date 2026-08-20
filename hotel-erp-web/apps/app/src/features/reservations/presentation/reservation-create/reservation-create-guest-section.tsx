"use client";

/**
 * GuestSection — recherche d'un client existant (M24) ou saisie
 * directe pour un walk-in (M9-2). Voir l'en-tête de
 * `reservation-create-sheet.tsx` pour le contexte complet (pourquoi
 * pas de création rapide de fiche, pourquoi le type de retour de la
 * recherche a été corrigé dans ce chantier).
 */

import * as React from "react";
import { Field, Input, Alert } from "@/presentation/primitives";
import { useSessionContext } from "@/application/session/session-provider";
import { createApiClient } from "@hotel-erp/auth";
import { useQuery } from "@tanstack/react-query";
import type { GuestSearchResult } from "@hotel-erp/api-client";

export interface GuestSectionProps {
  selectedGuest: GuestSearchResult | null;
  onSelectGuest: (g: GuestSearchResult) => void;
  onClearGuest: () => void;
  guestFullName: string;
  guestEmail: string;
  guestPhone: string;
  onChangeFullName: (v: string) => void;
  onChangeEmail: (v: string) => void;
  onChangePhone: (v: string) => void;
}

export function GuestSection({
  selectedGuest,
  onSelectGuest,
  onClearGuest,
  guestFullName,
  guestEmail,
  guestPhone,
  onChangeFullName,
  onChangeEmail,
  onChangePhone,
}: GuestSectionProps) {
  const { session } = useSessionContext();
  const [guestQuery, setGuestQuery] = React.useState("");

  const guestSearchQuery = useQuery<GuestSearchResult[]>({
    queryKey: ["guests", "search", guestQuery],
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.reservations.searchGuests({ last_name: guestQuery });
      return res.data ?? [];
    },
    enabled: !!session && guestQuery.trim().length >= 2,
  });

  return (
    <div className="space-y-2">
      <Field label="Client" required>
        {selectedGuest ? (
          <div className="flex items-center justify-between rounded-control border border-ink-200 bg-canvas-subtle/40 px-3.5 py-2.5">
            <div>
              <p className="text-sm font-medium text-ink-900">{selectedGuest.full_name}</p>
              <p className="text-xs text-ink-500">
                {selectedGuest.email ?? selectedGuest.phone ?? "Fiche existante"}
              </p>
            </div>
            <button
              type="button"
              onClick={onClearGuest}
              className="text-xs font-medium text-ink-500 hover:text-ink-900"
            >
              Changer
            </button>
          </div>
        ) : (
          <Input
            placeholder="Rechercher un client existant par nom (2 caractères min.)…"
            value={guestQuery}
            onChange={(e) => setGuestQuery(e.target.value)}
          />
        )}
      </Field>

      {!selectedGuest && guestQuery.trim().length >= 2 && (
        <div className="max-h-40 overflow-y-auto rounded-control border border-ink-100">
          {guestSearchQuery.isLoading && (
            <p className="px-3.5 py-2 text-xs text-ink-500">Recherche…</p>
          )}
          {guestSearchQuery.data && guestSearchQuery.data.length === 0 && (
            <p className="px-3.5 py-2 text-xs text-ink-500">
              Aucun client existant — saisissez ses coordonnées ci-dessous.
            </p>
          )}
          {guestSearchQuery.data?.map((g) => (
            <button
              key={g.id}
              type="button"
              onClick={() => {
                onSelectGuest(g);
                setGuestQuery("");
              }}
              className="flex w-full items-center justify-between px-3.5 py-2 text-left text-sm hover:bg-canvas-subtle/60"
            >
              <span className="text-ink-900">{g.full_name}</span>
              <span className="flex items-center gap-2">
                {g.is_blacklisted && (
                  <span className="rounded-full bg-ruby-50 px-2 py-0.5 text-[10px] font-medium uppercase tracking-wider text-ruby-700">
                    Liste noire
                  </span>
                )}
                <span className="text-xs text-ink-500">{g.email ?? g.phone ?? ""}</span>
              </span>
            </button>
          ))}
        </div>
      )}

      {/*
        M9-26/M9-27 exigent une alerte BLOQUANTE avec validation
        managériale tracée avant de confirmer la réservation d'un
        client en liste noire — mais aucun mécanisme serveur ne
        l'exécute ni ne la trace (`CreateReservationAction` ne
        vérifie jamais `Guest::isBlacklisted()` ; `BlacklistedGuestException`
        existe mais n'est levée nulle part dans le dépôt). Un blocage
        purement client, sans confirmation tracée côté serveur,
        serait un faux contrôle — plus trompeur qu'une alerte
        assumée comme informative. Écart formel : voir M09-reservations.md,
        écart M9-É13, non tranché — pas décidé silencieusement ici.
      */}
      {selectedGuest?.is_blacklisted && (
        <Alert
          tone="warning"
          title="Client signalé en liste noire de cet établissement"
          description="Une validation du chef de réception ou du directeur est requise avant de confirmer ce séjour. Cette étape n'est pas encore appliquée automatiquement — prévenez votre responsable avant de poursuivre."
        />
      )}

      <div className="grid grid-cols-1 gap-3 sm:grid-cols-3">
        <Field label="Nom complet" required htmlFor="guest_full_name">
          <Input
            id="guest_full_name"
            value={guestFullName}
            onChange={(e) => onChangeFullName(e.target.value)}
            disabled={!!selectedGuest}
          />
        </Field>
        <Field label="E-mail" optional htmlFor="guest_email">
          <Input
            id="guest_email"
            type="email"
            value={guestEmail}
            onChange={(e) => onChangeEmail(e.target.value)}
            disabled={!!selectedGuest}
          />
        </Field>
        <Field label="Téléphone" optional htmlFor="guest_phone">
          <Input
            id="guest_phone"
            value={guestPhone}
            onChange={(e) => onChangePhone(e.target.value)}
            disabled={!!selectedGuest}
          />
        </Field>
      </div>
    </div>
  );
}
