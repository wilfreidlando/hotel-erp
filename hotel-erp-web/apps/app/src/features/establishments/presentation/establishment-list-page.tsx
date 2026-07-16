"use client";

import * as React from "react";
import { Plus, Search, Building2 } from "lucide-react";
import {
  PageHeader,
  Button,
  Card,
  PageSpinner,
  EmptyState,
  Badge,
  DataTable,
} from "@/presentation/primitives";
import { useEstablishmentList } from "./use-establishments";
import type { Establishment } from "@hotel-erp/domain-types";

const STATUS_LABEL: Record<Establishment["status"], string> = {
  draft: "Brouillon",
  active: "Actif",
  paused: "En pause",
  archived: "Archivé",
};

const STATUS_VARIANT = {
  draft: "muted",
  active: "success",
  paused: "warning",
  archived: "neutral",
} as const;

export function EstablishmentListPage() {
  const [search, setSearch] = React.useState("");
  const [statusFilter, setStatusFilter] = React.useState<string>("");
  const { data, isLoading, error } = useEstablishmentList({
    search: search || undefined,
    status: (statusFilter as Establishment["status"]) || undefined,
  });

  if (isLoading) return <PageSpinner label="Chargement des établissements…" />;
  if (error) {
    return <EmptyState title="Erreur de chargement" description={error.message} />;
  }

  const items = data?.data ?? [];

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Module 1"
        title="Établissements"
        description="Gérez votre portefeuille d'établissements. Filtrez par statut, pays ou groupe."
        actions={
          <>
            <Button variant="outline" leftIcon={<Search className="h-4 w-4" />}>
              Recherche avancée
            </Button>
            <Button variant="gold" leftIcon={<Plus className="h-4 w-4" />}>
              Nouvel établissement
            </Button>
          </>
        }
      />

      <div className="flex flex-col gap-3 sm:flex-row sm:items-center">
        <div className="relative max-w-sm flex-1">
          <input
            type="search"
            placeholder="Rechercher par nom…"
            value={search}
            onChange={(e) => setSearch(e.target.value)}
            className="h-10 w-full rounded-md border border-ink-200 bg-canvas px-3.5 text-sm placeholder:text-ink-400 transition-all duration-200 focus:border-gold-500 focus:outline-none focus:ring-2 focus:ring-gold-500/20"
          />
        </div>
        <select
          value={statusFilter}
          onChange={(e) => setStatusFilter(e.target.value)}
          className="h-10 rounded-md border border-ink-200 bg-canvas px-3.5 text-sm transition-all duration-200 hover:border-ink-300 focus:border-gold-500 focus:outline-none focus:ring-2 focus:ring-gold-500/20"
        >
          <option value="">Tous les statuts</option>
          <option value="active">Actif</option>
          <option value="draft">Brouillon</option>
          <option value="paused">En pause</option>
          <option value="archived">Archivé</option>
        </select>
      </div>

      <p className="text-xs text-ink-500">
        <span className="font-mono tabular-nums text-ink-900">{items.length}</span> établissement{items.length > 1 ? "s" : ""}
      </p>

      {items.length === 0 ? (
        <EmptyState
          icon={<Building2 className="h-6 w-6" />}
          title="Aucun établissement"
          description="Aucun établissement ne correspond à vos critères."
          action={<Button leftIcon={<Plus className="h-4 w-4" />}>Nouvel établissement</Button>}
        />
      ) : (
        <DataTable
          rowKey={(r) => r.id}
          columns={[
            {
              key: "name",
              header: "Nom",
              cell: (e) => (
                <div>
                  <p className="font-display text-base text-ink-900">{e.name}</p>
                  {e.legal_name && <p className="text-xs text-ink-500">{e.legal_name}</p>}
                </div>
              ),
            },
            {
              key: "country",
              header: "Pays",
              cell: (e) => (
                <span className="font-mono text-xs uppercase tracking-wider text-ink-500">
                  {e.country_code}
                </span>
              ),
            },
            {
              key: "currency",
              header: "Devise",
              cell: (e) => <span className="text-sm tabular-nums text-ink-700">{e.currency}</span>,
            },
            {
              key: "timezone",
              header: "Fuseau",
              cell: (e) => <span className="text-xs text-ink-500">{e.timezone}</span>,
            },
            {
              key: "status",
              header: "Statut",
              cell: (e) => <Badge variant={STATUS_VARIANT[e.status]}>{STATUS_LABEL[e.status]}</Badge>,
            },
          ]}
          rows={items}
        />
      )}
    </div>
  );
}
