"use client";

/**
 * Check-in — surface Terminal (offline-first).
 *
 * Chantier 5 (23 août 2026), défaut 3 — voir le docblock de
 * `use-terminal-check-in-out.ts`. Une carte par arrivée du jour
 * (jamais de tableau à défilement horizontal — `.claude/rules/interfaces.md`) ;
 * la sélection ouvre la seule action possible sur cet écran :
 * choisir la chambre puis confirmer, ancrée en bas, cible tactile large.
 */
import * as React from "react";
import { useRouter } from "next/navigation";
import { useQuery } from "@tanstack/react-query";
import { ChevronLeft, LogIn, BedDouble } from "lucide-react";
import {
  Card,
  CardContent,
  Button,
  Badge,
  PageSpinner,
  EmptyState,
  PageError,
} from "@/presentation/primitives";
import { useEstablishmentId } from "@hotel-erp/state";
import { queryKeys } from "@hotel-erp/query";
import {
  useReservationsRepository,
  useRoomsRepository,
} from "@/application/providers/repository-provider";
import { useTerminalCheckIn } from "@/features/check-in/presentation/use-terminal-check-in-out";
import type { Reservation, Room } from "@hotel-erp/domain-types";

function guestName(r: Reservation): string {
  return r.guest ? `${r.guest.first_name} ${r.guest.last_name}`.trim() : "Client";
}

export default function TerminalCheckInPage() {
  const router = useRouter();
  const establishmentId = useEstablishmentId();
  const reservationsRepo = useReservationsRepository();
  const roomsRepo = useRoomsRepository();
  const checkIn = useTerminalCheckIn();

  const [selected, setSelected] = React.useState<Reservation | null>(null);
  const [roomId, setRoomId] = React.useState<string>("");

  const arrivalsQuery = useQuery({
    queryKey: [...queryKeys.reservations.list({ establishment_id: establishmentId ?? undefined, status: "CONFIRMED" })],
    enabled: !!establishmentId,
    queryFn: async () => {
      if (!establishmentId) return { items: [], nextCursor: null };
      return reservationsRepo.list({
        filter: { establishment_id: establishmentId, status: "CONFIRMED" },
        limit: 50,
      });
    },
  });

  const roomsQuery = useQuery({
    queryKey: [...queryKeys.rooms.list({ establishment_id: establishmentId ?? undefined })],
    enabled: !!establishmentId && !!selected,
    queryFn: async () => {
      if (!establishmentId) return { items: [], nextCursor: null };
      return roomsRepo.list({ filter: { establishment_id: establishmentId } });
    },
  });

  // M2-11 — une chambre n'est attribuable que vacant_clean/inspected,
  // jamais occupée : même filtre que l'écran back-office
  // (reservation-list-page.tsx), pour rester en miroir du backend.
  const assignableRooms: Room[] = (roomsQuery.data?.items ?? []).filter(
    (r) => r.status === "vacant_clean" || r.status === "inspected",
  );

  if (arrivalsQuery.isLoading) {
    return <PageSpinner label="Chargement des arrivées…" />;
  }

  if (arrivalsQuery.isError) {
    return (
      <PageError
        kind="load"
        title="Nous n'avons pas pu charger les arrivées"
        onRetry={() => arrivalsQuery.refetch()}
      />
    );
  }

  const arrivals = arrivalsQuery.data?.items ?? [];

  if (selected) {
    return (
      <div className="flex min-h-[calc(100vh-6rem)] flex-col gap-4">
        <button
          type="button"
          onClick={() => {
            setSelected(null);
            setRoomId("");
          }}
          className="flex items-center gap-1 text-sm text-ink-500"
        >
          <ChevronLeft className="h-4 w-4" />
          Retour aux arrivées
        </button>

        <Card>
          <CardContent className="space-y-1 p-5">
            <p className="font-display text-2xl text-ink-900">{guestName(selected)}</p>
            <p className="text-sm text-ink-500">
              {selected.reference} · {selected.nights} nuit{selected.nights > 1 ? "s" : ""}
            </p>
          </CardContent>
        </Card>

        <div className="flex-1 space-y-3">
          <p className="text-xs font-medium uppercase tracking-wider text-ink-500">
            Chambre à attribuer
          </p>
          {roomsQuery.isLoading ? (
            <PageSpinner label="Chargement des chambres…" />
          ) : assignableRooms.length === 0 ? (
            <EmptyState
              icon={<BedDouble className="h-6 w-6" />}
              title="Aucune chambre disponible"
              description="Aucune chambre propre n'est actuellement libre. Vérifiez le plan des chambres."
            />
          ) : (
            <div className="space-y-2">
              {assignableRooms.map((r) => (
                <button
                  key={r.id}
                  type="button"
                  onClick={() => setRoomId(r.id)}
                  className={`flex w-full items-center justify-between rounded-lg border px-4 py-4 text-left transition-colors ${
                    roomId === r.id
                      ? "border-gold-500 bg-gold-50"
                      : "border-ink-100 bg-canvas hover:border-ink-200"
                  }`}
                >
                  <span className="font-display text-lg text-ink-900">Chambre {r.number}</span>
                  {roomId === r.id && <Badge variant="gold">Sélectionnée</Badge>}
                </button>
              ))}
            </div>
          )}
        </div>

        {/* Action dominante, ancrée en bas — exigence Terminal (interfaces.md) */}
        <Button
          variant="primary"
          size="lg"
          className="w-full"
          leftIcon={<LogIn className="h-5 w-5" />}
          disabled={!roomId || checkIn.isPending}
          isLoading={checkIn.isPending}
          onClick={() => {
            checkIn.mutate(
              { id: selected.id, room_id: roomId },
              {
                onSuccess: () => {
                  setSelected(null);
                  setRoomId("");
                  router.push("/reception");
                },
              },
            );
          }}
        >
          Confirmer le check-in
        </Button>
      </div>
    );
  }

  return (
    <div className="space-y-4">
      <button
        type="button"
        onClick={() => router.push("/reception")}
        className="flex items-center gap-1 text-sm text-ink-500"
      >
        <ChevronLeft className="h-4 w-4" />
        Réception
      </button>

      <h1 className="font-display text-2xl text-ink-900">Arrivées du jour</h1>

      {arrivals.length === 0 ? (
        <EmptyState
          icon={<LogIn className="h-6 w-6" />}
          title="Aucune arrivée prévue"
          description="Aucune réservation confirmée n'attend un check-in aujourd'hui."
        />
      ) : (
        <div className="space-y-2">
          {arrivals.map((r) => (
            <button
              key={r.id}
              type="button"
              onClick={() => setSelected(r)}
              className="flex w-full items-center justify-between rounded-lg border border-ink-100 bg-canvas px-5 py-4 text-left shadow-soft transition-colors hover:border-gold-300"
            >
              <div className="min-w-0">
                <p className="truncate font-display text-lg text-ink-900">{guestName(r)}</p>
                <p className="text-xs text-ink-500">
                  {r.reference} · {r.nights} nuit{r.nights > 1 ? "s" : ""}
                </p>
              </div>
              {r.guest?.vip && <Badge variant="gold">VIP</Badge>}
            </button>
          ))}
        </div>
      )}
    </div>
  );
}
