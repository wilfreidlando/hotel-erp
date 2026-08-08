"use client";

import * as React from "react";
import Link from "next/link";
import { useSessionContext } from "@/application/session/session-provider";
import { useQuery } from "@tanstack/react-query";
import { createApiClient } from "@hotel-erp/auth";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  PageHeader, Breadcrumbs, Button, Badge, DataTable, StatusBadge,
} from "@/presentation/primitives";
import { BrandMark } from "@/presentation/branding/brand-mark";
import { Droplets, Plus, Sparkles, Calendar, Clock, Users } from "lucide-react";
import { formatDate, formatDateTime, formatCurrency } from "@/presentation/formatters";

interface SpaBooking {
  id: string;
  service_id: string;
  practitioner_id: string;
  guest_id: string;
  guest_name: string;
  scheduled_at: string;
  scheduled_end_at: string;
  status: "scheduled" | "confirmed" | "in_progress" | "completed" | "cancelled" | "no_show";
  total: string;
  currency: string;
  notes: string | null;
}

const STATUS_LABELS: Record<string, string> = {
  scheduled: "Planifié",
  confirmed: "Confirmé",
  in_progress: "En cours",
  completed: "Terminé",
  cancelled: "Annulé",
  no_show: "Non présenté",
};

export function SpaPage() {
  const { session } = useSessionContext();
  const establishmentId = session?.establishmentId ?? "";

  const bookings = useQuery({
    queryKey: ["spa-bookings", establishmentId],
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.services.listSpaBookings({ establishment_id: establishmentId });
      return res.data;
    },
    enabled: !!session,
  });

  const services = useQuery({
    queryKey: ["spa-services", establishmentId],
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.services.listSpaServices(establishmentId);
      return res.data;
    },
    enabled: !!session,
  });

  const practitioners = useQuery({
    queryKey: ["spa-practitioners", establishmentId],
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.services.listSpaPractitioners(establishmentId);
      return res.data;
    },
    enabled: !!session,
  });

  return (
    <main className="mx-auto max-w-7xl p-6 lg:p-8">
      <Breadcrumbs items={[{ label: "Spa & Bien-être" }]} className="mb-3" />

      <header className="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div className="flex items-center gap-4">
          <BrandMark size="md" />
          <div>
            <p className="mb-1 text-micro uppercase tracking-[0.2em] text-gold-700">
              Module 21
            </p>
            <h1 className="font-display text-display-md text-ink-900">Spa & Bien-être</h1>
            <p className="mt-2 max-w-2xl text-sm text-ink-500">
              Soins, praticiens, plannings et réservations.
            </p>
          </div>
        </div>
        <Button>
          <Plus className="mr-2 h-4 w-4" />
          Nouveau soin
        </Button>
      </header>

      <div className="mb-8 grid grid-cols-1 gap-4 md:grid-cols-3">
        <Card>
          <CardHeader>
            <CardTitle className="text-sm">Soins proposés</CardTitle>
          </CardHeader>
          <CardContent>
            <p className="font-display text-3xl text-ink-900">
              {services.data?.length ?? 0}
            </p>
            <p className="text-xs text-ink-500">
              {services.data?.filter((s) => s.is_active).length ?? 0} actifs
            </p>
          </CardContent>
        </Card>
        <Card>
          <CardHeader>
            <CardTitle className="text-sm">Praticiens</CardTitle>
          </CardHeader>
          <CardContent>
            <p className="font-display text-3xl text-ink-900">
              {practitioners.data?.length ?? 0}
            </p>
            <p className="text-xs text-ink-500">
              Masseurs, esthéticiens, coachs
            </p>
          </CardContent>
        </Card>
        <Card variant="gold">
          <CardHeader>
            <CardTitle className="text-sm">Aujourd'hui</CardTitle>
          </CardHeader>
          <CardContent>
            <p className="font-display text-3xl text-ink-900">
              {bookings.data?.filter(
                (b) => new Date(b.scheduled_at).toDateString() === new Date().toDateString(),
              ).length ?? 0}
            </p>
            <p className="text-xs text-ink-500">réservations</p>
          </CardContent>
        </Card>
      </div>

      <Card>
        <CardHeader>
          <CardTitle>Planning des réservations</CardTitle>
          <CardDescription>Tous les soins à venir et récents.</CardDescription>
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
                    <p className="text-sm text-ink-900">{formatDate(row.scheduled_at)}</p>
                    <p className="text-xs text-ink-500">
                      {new Date(row.scheduled_at).toLocaleTimeString("fr-FR", {
                        hour: "2-digit",
                        minute: "2-digit",
                      })}
                    </p>
                  </div>
                ),
              },
              {
                key: "guest",
                header: "Client",
                cell: (row) => <span className="font-medium text-ink-900">{row.guest_name}</span>,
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
                        : row.status === "cancelled" || row.status === "no_show"
                        ? "danger"
                        : "warning"
                    }
                  >
                    {STATUS_LABELS[row.status] ?? row.status}
                  </Badge>
                ),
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
                <Droplets className="h-8 w-8 text-ink-300" />
                <p className="font-medium text-ink-900">Aucune réservation</p>
                <p className="text-sm text-ink-500">Les soins s'afficheront ici une fois planifiés.</p>
              </div>
            }
          />
        </CardContent>
      </Card>
    </main>
  );
}
