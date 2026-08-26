"use client";

import * as React from "react";
import {
  CalendarCheck,
  CheckCircle2,
  LogIn,
  LogOut,
  Plus,
  Repeat,
  ShieldCheck,
  Users,
  UserX,
  XCircle,
} from "lucide-react";
import {
  PageHeader,
  Button,
  Card,
  PageSpinner,
  EmptyState,
  PageError,
  Badge,
  DataTable,
} from "@/presentation/primitives";
import { useConfirmReservation, useReservationList } from "./use-reservations";
import { useRoomList } from "@/features/rooms/presentation/use-room-list";
import { useFolioList } from "@/features/folio/hooks";
import { CheckInSheet } from "@/features/check-in/presentation/check-in-sheet";
import { CheckOutFlow } from "@/features/check-in/presentation/check-out-flow";
import { NoShowDialog } from "@/features/check-in/presentation/no-show-dialog";
import { CancelReservationDialog } from "./cancel-reservation-dialog";
import { GuaranteeStep } from "./reservation-create/reservation-create-guarantee-step";
import { RoomMoveDialog } from "@/features/reservation-actions/presentation/room-move-dialog";
import { ReservationCreateSheet } from "./reservation-create/reservation-create-sheet";
import { GroupReservationCreateSheet } from "./reservation-create/group-reservation-create-sheet";
import type { Reservation, ReservationStatus, Room, RoomStatus } from "@hotel-erp/domain-types";
import {
  RESERVATION_STATUS_LABEL,
  RESERVATION_STATUS_VARIANT,
} from "@/presentation/status/status-registry";
import {
  availableReservationActions,
  type ReservationAction,
} from "../domain/reservation";

export function ReservationListPage() {
  const [statusFilter, setStatusFilter] = React.useState<string>("");
  const { data, isLoading, error, refetch } = useReservationList({
    status: (statusFilter as ReservationStatus) || undefined,
    per_page: 50,
  });
  const { data: roomsData } = useRoomList({ per_page: 200 });

  // Sprint B1 — check-in / check-out sheet state. Only one sheet is
  // open at a time. We hold the selected reservation id separately
  // from the status filter so the user can open the sheet from any
  // filtered view.
  const [checkInFor, setCheckInFor] = React.useState<Reservation | null>(null);
  const [checkOutFor, setCheckOutFor] = React.useState<Reservation | null>(null);
  const [noShowFor, setNoShowFor] = React.useState<Reservation | null>(null);
  // Chantier 22 (M9-É14) — même mécanique d'ouverture conditionnelle
  // par état local que check-in/check-out/no-show, pour les actions
  // jusqu'ici calculées par availableReservationActions() mais jamais
  // câblées : annuler (destructif, dialog dédiée avec motif),
  // prendre une garantie (réutilise la modale de la création),
  // changer de chambre (RoomMoveDialog, jusqu'ici orpheline).
  const [cancelFor, setCancelFor] = React.useState<Reservation | null>(null);
  const [guaranteeFor, setGuaranteeFor] = React.useState<Reservation | null>(null);
  const [roomMoveFor, setRoomMoveFor] = React.useState<Reservation | null>(null);
  // Chantier 21 (M9-É12) — sheet de création, cohérente avec le
  // pattern déjà utilisé pour check-in/check-out plutôt qu'une
  // nouvelle route dédiée.
  const [showCreate, setShowCreate] = React.useState(false);
  const [showCreateGroup, setShowCreateGroup] = React.useState(false);

  // Chantier 22 (M9-É14) — confirmer une réservation n'est ni
  // destructif ni financier (M9-1) : appel direct au clic, comme
  // check-in/check-out ouvrent leur sheet directement sans étape
  // intermédiaire. Le toast de succès/erreur est géré par le hook.
  const confirmReservation = useConfirmReservation();

  if (isLoading) return <PageSpinner label="Chargement des réservations…" />;

  // Chantier 24 — M09-É20 : un échec de chargement retombait
  // silencieusement sur l'état Vide ("Aucune réservation"),
  // indiscernable d'une liste réellement vide — état Erreur dédié.
  if (error) {
    return (
      <PageError
        kind="load"
        title="Nous n'avons pas pu charger les réservations"
        onRetry={() => refetch()}
      />
    );
  }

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
        title="Réservations"
        description="Vue consolidée des réservations — channels directs, OTA, groupes et walk-ins."
        actions={
          <>
            <Button variant="outline">Export</Button>
            <Button
              variant="outline"
              leftIcon={<Users className="h-4 w-4" />}
              onClick={() => setShowCreateGroup(true)}
            >
              Réservation de groupe
            </Button>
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
                // Chantier 22 (M9-É14) — le changement de chambre
                // n'est pas une transition de statut (canTransitionTo
                // ne le connaît pas), donc absent de
                // availableReservationActions() : il est piloté ici
                // par la présence d'une chambre déjà occupée
                // (backend : TransferRoomAction déplace la ligne d'un
                // séjour en cours, pas une réservation sans chambre).
                const canMoveRoom = r.status === "CHECKED_IN" && !!r.room_id;
                if (actions.length === 0 && !canMoveRoom) return null;
                return (
                  <div className="flex justify-end gap-1">
                    {actions.includes("confirm") && (
                      <button
                        type="button"
                        title="Confirmer"
                        onClick={() => confirmReservation.mutate(r.id)}
                        disabled={confirmReservation.isPending}
                        className="rounded-md p-1.5 text-ink-500 transition-colors hover:bg-sky-50 hover:text-sky-700 disabled:opacity-50"
                      >
                        <CheckCircle2 className="h-4 w-4" />
                      </button>
                    )}
                    {actions.includes("guarantee") && (
                      <button
                        type="button"
                        title="Prendre une garantie"
                        onClick={() => setGuaranteeFor(r)}
                        className="rounded-md p-1.5 text-ink-500 transition-colors hover:bg-emerald-50 hover:text-emerald-700"
                      >
                        <ShieldCheck className="h-4 w-4" />
                      </button>
                    )}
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
                    {canMoveRoom && (
                      <button
                        type="button"
                        title="Changer de chambre"
                        onClick={() => setRoomMoveFor(r)}
                        className="rounded-md p-1.5 text-ink-500 transition-colors hover:bg-sky-50 hover:text-sky-700"
                      >
                        <Repeat className="h-4 w-4" />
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
                    {actions.includes("cancel") && (
                      <button
                        type="button"
                        title="Annuler la réservation"
                        onClick={() => setCancelFor(r)}
                        className="rounded-md p-1.5 text-ink-500 transition-colors hover:bg-ruby-50 hover:text-ruby-700"
                      >
                        <XCircle className="h-4 w-4" />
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

      {cancelFor && (
        <CancelReservationDialog
          reservationId={cancelFor.id}
          reservationReference={cancelFor.reference}
          onClose={() => setCancelFor(null)}
          onSuccess={() => setCancelFor(null)}
        />
      )}

      {guaranteeFor && (
        <GuaranteeStep
          reservation={guaranteeFor}
          title={`Prendre une garantie — ${guaranteeFor.reference}`}
          description="Aucune chambre n'est remise sans garantie valide (M9-13), sauf dérogation tracée du chef de réception."
          onDone={() => setGuaranteeFor(null)}
        />
      )}

      {roomMoveFor && (
        <RoomMoveDialog
          reservationId={roomMoveFor.id}
          currentRoomId={roomMoveFor.room_id}
          open
          onClose={() => setRoomMoveFor(null)}
          onTransferred={() => setRoomMoveFor(null)}
        />
      )}

      {showCreate && (
        <ReservationCreateSheet
          onClose={() => setShowCreate(false)}
          onSuccess={() => setShowCreate(false)}
        />
      )}

      {showCreateGroup && (
        <GroupReservationCreateSheet
          onClose={() => setShowCreateGroup(false)}
          onSuccess={() => setShowCreateGroup(false)}
        />
      )}
    </div>
  );
}

export type { ReservationAction };