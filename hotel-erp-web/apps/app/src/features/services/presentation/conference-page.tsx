"use client";

import * as React from "react";
import Link from "next/link";
import { useSessionContext } from "@/application/session/session-provider";
import { useQuery } from "@tanstack/react-query";
import { createApiClient } from "@hotel-erp/auth";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  PageHeader, Breadcrumbs, Button, DataTable, StatusBadge,
} from "@/presentation/primitives";
import { BrandMark } from "@/presentation/branding/brand-mark";
import { CalendarDays, Plus, MapPin, Clock, Users } from "lucide-react";
import { formatDate, formatCurrency } from "@/presentation/formatters";

interface ConferenceBooking {
  id: string;
  room_id: string;
  company_name: string;
  expected_attendees: number;
  starts_at: string;
  ends_at: string;
  status: "provisional" | "confirmed" | "in_progress" | "completed" | "cancelled";
  layout: string | null;
  total: string;
  currency: string;
}

const STATUS_LABELS: Record<string, string> = {
  provisional: "Provisoire",
  confirmed: "Confirmée",
  in_progress: "En cours",
  completed: "Terminée",
  cancelled: "Annulée",
};

export function ConferencePage() {
  const { session } = useSessionContext();
  const establishmentId = session?.currentEstablishmentId ?? "";

  const bookings = useQuery({
    queryKey: ["conference-bookings", establishmentId],
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.services.listConferenceBookings();
      return res.data;
    },
    enabled: !!session,
  });

  return (
    <main className="mx-auto max-w-7xl p-6 lg:p-8">
      <Breadcrumbs items={[{ label: "Salles de conférence" }]} className="mb-3" />

      <header className="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div className="flex items-center gap-4">
          <BrandMark size="md" />
          <div>
            <p className="mb-1 text-micro uppercase tracking-[0.2em] text-gold-700">
              Module 22
            </p>
            <h1 className="font-display text-display-md text-ink-900">Salles de conférence</h1>
            <p className="mt-2 max-w-2xl text-sm text-ink-500">
              Réservations, devis événementiels, plans de salle.
            </p>
          </div>
        </div>
        <Button>
          <Plus className="mr-2 h-4 w-4" />
          Nouvelle réservation
        </Button>
      </header>

      <Card>
        <CardHeader>
          <CardTitle>Réservations</CardTitle>
          <CardDescription>Séminaires, formations, événements d'entreprise.</CardDescription>
        </CardHeader>
        <CardContent>
          <DataTable
            rowKey={(r) => r.id}
            rows={bookings.data ?? []}
            columns={[
              {
                key: "when",
                header: "Date",
                cell: (row) => (
                  <div>
                    <p className="text-sm text-ink-900">{formatDate(row.starts_at)}</p>
                    <p className="text-xs text-ink-500">
                      {row.expected_attendees} participants
                    </p>
                  </div>
                ),
              },
              {
                key: "company",
                header: "Société",
                cell: (row) => <span className="font-medium text-ink-900">{row.company_name}</span>,
              },
              {
                key: "status",
                header: "Statut",
                cell: (row) => (
                  <Badge
                    variant={
                      row.status === "completed"
                        ? "success"
                        : row.status === "in_progress"
                        ? "info"
                        : row.status === "cancelled"
                        ? "danger"
                        : row.status === "confirmed"
                        ? "success"
                        : "warning"
                    }
                  >
                    {STATUS_LABELS[row.status] ?? row.status}
                  </Badge>
                ),
              },
              {
                key: "layout",
                header: "Disposition",
                cell: (row) => <span className="text-sm text-ink-700">{row.layout ?? "—"}</span>,
              },
              {
                key: "total",
                header: "Montant",
                align: "right",
                cell: (row) => (
                  <span className="font-medium text-ink-900">
                    {formatCurrency(row.total, row.currency)}
                  </span>
                ),
              },
            ]}
            emptyState={
              <div className="flex flex-col items-center gap-3 py-12">
                <CalendarDays className="h-8 w-8 text-ink-300" />
                <p className="font-medium text-ink-900">Aucune réservation</p>
              </div>
            }
          />
        </CardContent>
      </Card>
    </main>
  );
}
