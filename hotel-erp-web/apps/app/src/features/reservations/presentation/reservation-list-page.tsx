"use client";

import * as React from "react";
import {
  CalendarCheck,
  LogIn,
  LogOut,
  Plus,
  UserX,
} from "lucide-react";
import {
  PageHeader,
  Button,
  Card,
  PageSpinner,
  EmptyState,
  Badge,
  DataTable,
  useToast,
} from "@/presentation/primitives";
import { useReservationList } from "./use-reservations";
import { useMarkNoShow } from "@/features/check-in/presentation/use-check-in-out";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { useRoomList } from "@/features/rooms/presentation/use-room-list";
import { useFolioList } from "@/features/folio/hooks";
import { CheckInSheet } from "@/features/check-in/presentation/check-in-sheet";
import { CheckOutFlow } from "@/features/check-in/presentation/check-out-flow";
import { NoShowDialog } from "@/features/check-in/presentation/no-show-dialog";
import { ReservationCreateSheet } from "./reservation-create/reservation-create-sheet";
import type { Reservation, ReservationStatus, Room, RoomStatus } from "@hotel-erp/domain-types";
import {
  RESERVATION_STATUS_LABEL,
  RESERVATION_STATUS_VARIANT,
} from "@hotel-erp/domain-types";
import {
  availableReservationActions,
  type ReservationAction,
} from "../domain/reservation";

export function ReservationListPage() {
  const [statusFilter, setStatusFilter] = React.useState<string>("");
  const { data, isLoading, error } = useReservationList({
    status: (statusFilter as ReservationStatus) || undefined,
    per_page: 50,
  });
  const { data: roomsData } = useRoomList({ per_page: 200 });
  const toast = useToast();

  // Sprint B1 — check-in / check-out sheet state. Only one sheet is
  // open at a time. We hold the selected reservation id separately
  // from the status filter so the user can open the sheet from any
  // filtered view.
  const [checkInFor, setCheckInFor] = React.useState<Reservation | null>(null);
  const [checkOutFor, setCheckOutFor] = React.useState<Reservation | null>(null);
  const [noShowFor, setNoShowFor] = React.useState<Reservation | null>(null);
  // Chantier 21 (M9-É12) — sheet de création, cohérente avec le
  // pattern déjà utilisé pour check-in/check-out plutôt qu'une
  // nouvelle route dédiée.
  const [showCreate, setShowCreate] = React.useState(false);

  // F2-T3 — Mark no-show mutation hook (shared via useReservationList export)
  const markNoShow = useMarkNoShowForAction();

  React.useEffect(() => {
    if (error) toast.error(friendlyApiMessage(error, "le chargement des réservations"));
  }, [error, toast]);

  if (isLoading) return <PageSpinner label="Chargement des réservations…" />;

  const items = data?.data ?? [];

  const allRooms: Room[] = (roomsData?.data ?? []) as Room[];
  // Chantier 17 — Vague 1 (M2-É1 fermé) : alignement strict sur
  // les valeurs snake_case de l'enum PHP `RoomStatus` (domaine source).
  // Une chambre est attribuable uniquement si elle est `vacant_clean`
  // ou `vacant_inspected` — toute chambre occupée est refusée, sans
  // exception (M2-11). Le contrat frontend doit rester en miroir
  // exact du backend.
  // ⚠ Drift corrigé : la valeur wire-format est `inspected`
  // (lowercase), pas `vacant_inspected` (qui est un nom de cas
  // PHP, jamais émis). Cf. `RoomStatus::isAssignable()` côté backend.
  const assignableRooms = allRooms.filter(
    (r) => r.status === ("vacant_clean" as RoomStatus) || r.status === ("inspected" as RoomStatus),
  );

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Module 9"
        title="Réservations"
        description="Vue consolidée des réservations — channels directs, OTA, groupes et walk-ins."
        actions={
          <>
            <Button variant="outline">Export</Button>
            <Button
              variant="gold"
              leftIcon={<Plus className="h-4 w-4" />}
              onClick={() => setShowCreate(true)}
            >
              Nouvelle réservation
            </Button>
          </>
        }
      />

      <div className="flex flex-wrap items-center gap-2">
        {(["", "CONFIRMED", "PENDING", "GUARANTEED", "CHECKED_IN", "CANCELLED"] as const).map(
          (s) => (
            <button
              key={s || "all"}
              type="button"
              onClick={() => setStatusFilter(s)}
              className={
                statusFilter === s
                  ? "rounded-full bg-ink-900 px-3 py-1.5 text-xs font-medium text-white"
                  : "rounded-full border border-ink-200 bg-canvas px-3 py-1.5 text-xs font-medium text-ink-500 transition-colors hover:border-ink-300 hover:text-ink-900"
              }
            >
              {s === "" ? "Toutes" : RESERVATION_STATUS_LABEL[s as ReservationStatus]}
            </button>
          ),
        )}
      </div>

      <p className="text-xs text-ink-500">
        <span className="font-mono tabular-nums text-ink-900">{items.length}</span> réservation
        {items.length > 1 ? "s" : ""}
      </p>

      {items.length === 0 ? (
        <EmptyState
          icon={<CalendarCheck className="h-6 w-6" />}
          title="Aucune réservation"
          description="Aucune réservation ne correspond à vos critères."
          action={
            <Button leftIcon={<Plus className="h-4 w-4" />} onClick={() => setShowCreate(true)}>
              Nouvelle réservation
            </Button>
          }
        />
      ) : (
        <DataTable
          rowKey={(r) => r.id}
          columns={[
            {
              key: "reference",
              header: "Référence",
              cell: (r) => (
                <span className="font-mono text-xs tracking-wighter text-ink-900">{r.reference}</span>
              ),
            },
            {
              key: "guest",
              header: "Client",
              cell: (r) => (
                <span className="text-sm text-ink-700">
                  {r.guest ? `${r.guest.first_name} ${r.guest.last_name}` : "—"}
                </span>
              ),
            },
            {
              key: "check_in",
              header: "Arrivée",
              cell: (r) => (
                <span className="font-mono text-xs tabular-nums text-ink-700">
                  {r.check_in_date}
                </span>
              ),
            },
            {
              key: "check_out",
              header: "Départ",
              cell: (r) => (
                <span className="font-mono text-xs tabular-nums text-ink-700">
                  {r.check_out_date}
                </span>
              ),
            },
            {
              key: "nights",
              header: "Nuits",
              align: "right",
              cell: (r) => (
                <span className="font-mono text-xs tabular-nums text-ink-700">{r.nights}</span>
              ),
            },
            {
              key: "total",
              header: "Total",
              align: "right",
              cell: (r) => (
                <span className="font-mono text-sm tabular-nums text-ink-900">
                  {r.total_amount} {r.currency}
                </span>
              ),
            },
            {
              key: "status",
              header: "Statut",
              cell: (r) => (
                <Badge variant={RESERVATION_STATUS_VARIANT[r.status]}>
                  {RESERVATION_STATUS_LABEL[r.status]}
                </Badge>
              ),
            },
            {
              key: "actions",
              header: "Actions",
              align: "right",
              cell: (r) => {
                // F5-T5 — actions via la state machine miroir (mêmes
                // transitions que canTransitionTo() backend). Si on ajoute
                // un nouveau statut cote backend, il suffit de mettre a
                // jour availableReservationActions() pour que les boutons
                // suivent automatiquement.
                const actions = availableReservationActions(r.status);
                if (actions.length === 0) return null;
                return (
                  <div className="flex justify-end gap-1">
                    {actions.includes("checkIn") && (
                      <button
                        type="button"
                        title="Check-in"
                        onClick={() => setCheckInFor(r)}
                        className="rounded-md p-1.5 text-ink-500 transition-colors hover:bg-gold-50 hover:text-gold-700"
                      >
                        <LogIn className="h-4 w-4" />
                      </button>
                    )}
                    {actions.includes("checkOut") && (
                      <button
                        type="button"
                        title="Check-out"
                        onClick={() => setCheckOutFor(r)}
                        className="rounded-md p-1.5 text-ink-500 transition-colors hover:bg-ink-100 hover:text-ink-900"
                      >
                        <LogOut className="h-4 w-4" />
                      </button>
                    )}
                    {actions.includes("noShow") && (
                      <button
                        type="button"
                        title="Marquer no-show"
                        onClick={() => setNoShowFor(r)}
                        className="rounded-md p-1.5 text-ink-500 transition-colors hover:bg-ruby-50 hover:text-ruby-700"
                      >
                        <UserX className="h-4 w-4" />
                      </button>
                    )}
                  </div>
                );
              },
            },
          ]}
          rows={items}
        />
      )}

      {checkInFor && (
        <CheckInSheet
          reservationId={checkInFor.id}
          availableRooms={assignableRooms}
          onClose={() => setCheckInFor(null)}
          onSuccess={() => setCheckInFor(null)}
        />
      )}

      {checkOutFor && (
        <CheckOutFlow
          reservationId={checkOutFor.id}
          onClose={() => setCheckOutFor(null)}
          onSuccess={() => setCheckOutFor(null)}
        />
      )}

      {noShowFor && (
        <NoShowDialog
          reservationId={noShowFor.id}
          reservationReference={noShowFor.reference}
          onClose={() => setNoShowFor(null)}
          onSuccess={() => setNoShowFor(null)}
        />
      )}

      {showCreate && (
        <ReservationCreateSheet
          onClose={() => setShowCreate(false)}
          onSuccess={() => setShowCreate(false)}
        />
      )}
    </div>
  );
}

// =====================================================================
// Hook wrapper
// =====================================================================

/**
 * Returns a function that mutates a reservation to NO_SHOW. Defined
 * here as a placeholder so we can wire it to the actual
 * useReservations hook in the next pass.
 */
function useMarkNoShowForAction(): ReturnType<typeof useMarkNoShow> {
  return useMarkNoShow("");
}

// re-export so other consumers can import from this module
export { useMarkNoShowForAction };
export type { ReservationAction };