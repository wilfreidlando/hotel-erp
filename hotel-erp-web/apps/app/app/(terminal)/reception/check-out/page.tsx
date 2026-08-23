"use client";

/**
 * Check-out — surface Terminal (offline-first).
 *
 * Chantier 5 (23 août 2026), défaut 3 — voir le docblock de
 * `use-terminal-check-in-out.ts`.
 *
 * Portée volontairement réduite (arbitrage du porteur produit, lot
 * minimal) : si le folio n'est pas soldé, le départ est bloqué avec
 * un message clair renvoyant vers la réception (back-office) pour
 * l'encaissement — aucune saisie de paiement n'est construite ici.
 * `PowerSyncFoliosRepository.recordPayment()` existe déjà et
 * fonctionnerait hors-ligne, mais reproduire l'écran d'encaissement
 * scindé (`PaymentDialog`) sur la surface Terminal est un chantier
 * d'écran à part entière, pas un correctif de raccordement — signalé,
 * non construit dans ce lot.
 */
import * as React from "react";
import { useRouter } from "next/navigation";
import { useQuery } from "@tanstack/react-query";
import { ChevronLeft, LogOut, Wallet } from "lucide-react";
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
  useFoliosRepository,
} from "@/application/providers/repository-provider";
import { useTerminalCheckOut } from "@/features/check-in/presentation/use-terminal-check-in-out";
import { formatCurrency } from "@/presentation/formatters";
import type { Reservation } from "@hotel-erp/domain-types";

function guestName(r: Reservation): string {
  return r.guest ? `${r.guest.first_name} ${r.guest.last_name}`.trim() : "Client";
}

export default function TerminalCheckOutPage() {
  const router = useRouter();
  const establishmentId = useEstablishmentId();
  const reservationsRepo = useReservationsRepository();
  const foliosRepo = useFoliosRepository();
  const checkOut = useTerminalCheckOut();

  const [selected, setSelected] = React.useState<Reservation | null>(null);

  const departuresQuery = useQuery({
    queryKey: [...queryKeys.reservations.list({ establishment_id: establishmentId ?? undefined, status: "CHECKED_IN" })],
    enabled: !!establishmentId,
    queryFn: async () => {
      if (!establishmentId) return { items: [], nextCursor: null };
      return reservationsRepo.list({
        filter: { establishment_id: establishmentId, status: "CHECKED_IN" },
        limit: 50,
      });
    },
  });

  const folioQuery = useQuery({
    queryKey: queryKeys.folios.list({ reservation_id: selected?.id }),
    enabled: !!selected,
    queryFn: async () => {
      if (!selected) return { items: [], nextCursor: null };
      return foliosRepo.list({ filter: { reservation_id: selected.id } });
    },
  });

  if (departuresQuery.isLoading) {
    return <PageSpinner label="Chargement des départs…" />;
  }

  if (departuresQuery.isError) {
    return (
      <PageError
        kind="load"
        title="Nous n'avons pas pu charger les départs"
        onRetry={() => departuresQuery.refetch()}
      />
    );
  }

  const departures = departuresQuery.data?.items ?? [];

  if (selected) {
    const folio = (folioQuery.data?.items ?? [])[0] ?? null;
    const balanceCents = folio?.balance_cents ?? 0;
    const hasOutstanding = balanceCents > 0;

    return (
      <div className="flex min-h-[calc(100vh-6rem)] flex-col gap-4">
        <button
          type="button"
          onClick={() => setSelected(null)}
          className="flex items-center gap-1 text-sm text-ink-500"
        >
          <ChevronLeft className="h-4 w-4" />
          Retour aux départs
        </button>

        <Card>
          <CardContent className="space-y-1 p-5">
            <p className="font-display text-2xl text-ink-900">{guestName(selected)}</p>
            <p className="text-sm text-ink-500">{selected.reference}</p>
          </CardContent>
        </Card>

        <Card>
          <CardContent className="space-y-2 p-5">
            <p className="text-xs font-medium uppercase tracking-wider text-ink-500">
              Compte client
            </p>
            {folioQuery.isLoading ? (
              <PageSpinner label="Chargement du compte…" />
            ) : (
              <>
                <p className="font-mono text-2xl tabular-nums text-ink-900">
                  {formatCurrency(balanceCents / 100, folio?.currency ?? selected.currency)}
                </p>
                {hasOutstanding ? (
                  <Badge variant="warning">À régler</Badge>
                ) : (
                  <Badge variant="success">Soldé</Badge>
                )}
              </>
            )}
          </CardContent>
        </Card>

        {hasOutstanding && (
          <div className="rounded-md border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Il reste un montant à régler sur le compte du client. Rendez-vous
            à la réception pour encaisser le paiement avant de confirmer le départ.
          </div>
        )}

        <div className="flex-1" />

        {/* Action dominante, ancrée en bas — exigence Terminal (interfaces.md) */}
        <Button
          variant="primary"
          size="lg"
          className="w-full"
          leftIcon={<LogOut className="h-5 w-5" />}
          disabled={hasOutstanding || checkOut.isPending}
          isLoading={checkOut.isPending}
          onClick={() => {
            checkOut.mutate(
              { id: selected.id },
              {
                onSuccess: () => {
                  setSelected(null);
                  router.push("/reception");
                },
              },
            );
          }}
        >
          Confirmer le check-out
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

      <h1 className="font-display text-2xl text-ink-900">Départs du jour</h1>

      {departures.length === 0 ? (
        <EmptyState
          icon={<Wallet className="h-6 w-6" />}
          title="Aucun départ en attente"
          description="Aucun client actuellement en séjour n'a été marqué en départ."
        />
      ) : (
        <div className="space-y-2">
          {departures.map((r) => (
            <button
              key={r.id}
              type="button"
              onClick={() => setSelected(r)}
              className="flex w-full items-center justify-between rounded-lg border border-ink-100 bg-canvas px-5 py-4 text-left shadow-soft transition-colors hover:border-gold-300"
            >
              <div className="min-w-0">
                <p className="truncate font-display text-lg text-ink-900">{guestName(r)}</p>
                <p className="text-xs text-ink-500">{r.reference}</p>
              </div>
              {r.guest?.vip && <Badge variant="gold">VIP</Badge>}
            </button>
          ))}
        </div>
      )}
    </div>
  );
}
