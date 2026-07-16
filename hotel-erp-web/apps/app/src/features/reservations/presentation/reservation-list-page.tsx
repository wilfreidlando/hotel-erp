"use client";

import * as React from "react";
import { CalendarCheck, Plus } from "lucide-react";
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
import type { Reservation, ReservationStatus } from "@hotel-erp/domain-types";
import { RESERVATION_STATUS_LABEL } from "@hotel-erp/domain-types";

const STATUS_VARIANT: Record<ReservationStatus, "neutral" | "info" | "warning" | "success" | "danger" | "gold" | "muted"> = {
  DRAFT: "muted",
  PENDING: "warning",
  CONFIRMED: "info",
  GUARANTEED: "success",
  CHECKED_IN: "success",
  CHECKED_OUT: "neutral",
  CANCELLED: "danger",
  NO_SHOW: "danger",
};

export function ReservationListPage() {
  const [statusFilter, setStatusFilter] = React.useState<string>("");
  const { data, isLoading, error } = useReservationList({
    status: (statusFilter as ReservationStatus) || undefined,
    per_page: 50,
  });
  const toast = useToast();

  React.useEffect(() => {
    if (error) toast.error(error.message);
  }, [error, toast]);

  if (isLoading) return <PageSpinner label="Chargement des réservations…" />;

  const items = data?.data ?? [];

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Module 9"
        title="Réservations"
        description="Vue consolidée des réservations — channels directs, OTA, groupes et walk-ins."
        actions={
          <>
            <Button variant="outline">Export</Button>
            <Button variant="gold" leftIcon={<Plus className="h-4 w-4" />}>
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
          action={<Button leftIcon={<Plus className="h-4 w-4" />}>Nouvelle réservation</Button>}
        />
      ) : (
        <DataTable
          rowKey={(r) => r.id}
          columns={[
            {
              key: "reference",
              header: "Référence",
              cell: (r) => (
                <span className="font-mono text-xs tracking-wider text-ink-900">{r.reference}</span>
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
                <Badge variant={STATUS_VARIANT[r.status]}>
                  {RESERVATION_STATUS_LABEL[r.status]}
                </Badge>
              ),
            },
          ]}
          rows={items}
        />
      )}
    </div>
  );
}
