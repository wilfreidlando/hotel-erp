"use client";

import * as React from "react";
import { useSessionContext } from "@/application/session/session-provider";
import { useQuery } from "@tanstack/react-query";
import { createApiClient } from "@hotel-erp/auth";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  PageHeader, Breadcrumbs, Button, DataTable, StatusBadge,
} from "@/presentation/primitives";
import { BrandMark } from "@/presentation/branding/brand-mark";
import { PartyPopper, Plus, Users, Calendar, MapPin } from "lucide-react";
import { formatDate, formatCurrency } from "@/presentation/formatters";

interface HotelEvent {
  id: string;
  name: string;
  kind: "WEDDING" | "SEMINAR" | "BANQUET" | "RECEPTION" | "CONFERENCE";
  starts_at: string;
  ends_at: string;
  status: "draft" | "confirmed" | "in_progress" | "completed" | "cancelled";
  total: string;
  currency: string;
  contact_name: string | null;
}

const KIND_LABELS: Record<string, string> = {
  WEDDING: "Mariage",
  SEMINAR: "Séminaire",
  BANQUET: "Banquet",
  RECEPTION: "Réception",
  CONFERENCE: "Conférence",
};

const STATUS_LABELS: Record<string, string> = {
  draft: "Brouillon",
  confirmed: "Confirmé",
  in_progress: "En cours",
  completed: "Terminé",
  cancelled: "Annulé",
};

export function EventsPage() {
  const { session } = useSessionContext();
  const events = useQuery({
    queryKey: ["hotel-events", session?.currentEstablishmentId],
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.services.listEvents();
      return res.data;
    },
    enabled: !!session,
  });

  return (
    <main className="mx-auto max-w-7xl p-6 lg:p-8">
      <Breadcrumbs items={[{ label: "Événements" }]} className="mb-3" />

      <header className="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div className="flex items-center gap-4">
          <BrandMark size="md" />
          <div>
            <p className="mb-1 text-micro uppercase tracking-[0.2em] text-gold-700">
              Module 23
            </p>
            <h1 className="font-display text-display-md text-ink-900">Événements</h1>
            <p className="mt-2 max-w-2xl text-sm text-ink-500">
              Mariages, banquets, séminaires, réceptions privées.
            </p>
          </div>
        </div>
        <Button>
          <Plus className="mr-2 h-4 w-4" />
          Nouvel événement
        </Button>
      </header>

      <Card>
        <CardContent>
          <div className="flex flex-col items-center gap-3 py-12">
            <PartyPopper className="h-8 w-8 text-ink-300" />
            <p className="font-medium text-ink-900">Aucun événement planifié</p>
            <p className="text-sm text-ink-500">
              Créez votre premier événement pour démarrer le suivi.
            </p>
          </div>
        </CardContent>
      </Card>
    </main>
  );
}
