"use client";

import * as React from "react";
import Link from "next/link";
import { useSessionContext } from "@/application/session/session-provider";
import { useQuery } from "@tanstack/react-query";
import { createApiClient } from "@hotel-erp/auth";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  PageHeader, Breadcrumbs, Button, Badge, StatusBadge,
} from "@/presentation/primitives";
import { BrandMark } from "@/presentation/branding/brand-mark";
import { formatCurrency, formatRelative } from "@/presentation/formatters";
import { useCurrencyConversion } from "@/presentation/use-currency-conversion";
import {
  UtensilsCrossed, GlassWater, Plus, Clock, Users, ChefHat, ChevronRight,
} from "lucide-react";
import type { UUID } from "@hotel-erp/domain-types";

/**
 * Service workspace — the shared surface for any F&B service
 * (Restaurant, Bar, Room Service Counter, etc.).
 *
 * Architectural rule: the underlying mechanics (multivente, lines,
 * totals, payment) are IDENTICAL across all F&B services. The
 * only differences are:
 *   - The "shape" of the workspace (table plan vs. counter list)
 *   - The default dispatch channel
 *   - The header / iconography
 *
 * This component renders any of those variants through a single
 * `variant` prop. New variants (room service, pool, beach club)
 * plug in without forking the codebase.
 */

export type ServiceVariant = "restaurant" | "bar";

export interface ServiceWorkspaceProps {
  variant: ServiceVariant;
}

interface ServiceMeta {
  href: string;
  title: string;
  kicker: string;
  description: string;
  icon: React.ComponentType<{ className?: string }>;
  badge: string | null;
  defaultChannel: "DIRECT" | "WALK_IN";
  /** "tables" renders a floor plan; "counter" renders a queue. */
  shape: "tables" | "counter";
}

const SERVICE_META: Record<ServiceVariant, ServiceMeta> = {
  restaurant: {
    href: "/pos/restaurant",
    title: "Service Restaurant",
    kicker: "Plan de salle · multivente",
    description: "Service en salle. Chaque table accueille une vente ouverte, le serveur dispatche les plats vers la cuisine et les boissons vers le bar.",
    icon: UtensilsCrossed,
    badge: "Service principal",
    defaultChannel: "DIRECT",
    shape: "tables",
  },
  bar: {
    href: "/pos/bar",
    title: "Service Bar",
    kicker: "Comptoir",
    description: "Ventes directes au comptoir (clients de passage, room service, takeaway). Les lignes boissons envoyées ici alimentent l'écran bar.",
    icon: GlassWater,
    badge: null,
    defaultChannel: "WALK_IN",
    shape: "counter",
  },
};

export function ServiceWorkspace({ variant }: ServiceWorkspaceProps) {
  const { session } = useSessionContext();
  const fx = useCurrencyConversion();
  const establishmentId = session?.establishmentId ?? "";
  const meta = SERVICE_META[variant];

  const tables = useQuery({
    queryKey: ["pos-tables", establishmentId],
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.pos.listTables({ establishment_id: establishmentId });
      return res.data;
    },
    enabled: !!session && meta.shape === "tables",
  });

  const openSales = useQuery({
    queryKey: ["pos-open-sales", establishmentId, meta.defaultChannel],
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.pos.listSales({
        establishment_id: establishmentId,
        status: "open",
      });
      // Service-specific filter on the channel — bar shows walk-in,
      // restaurant shows table-attached sales.
      if (meta.shape === "tables") {
        return res.data.filter((s) => s.table_id !== null || s.channel === "DIRECT");
      }
      return res.data.filter(
        (s) =>
          s.channel === meta.defaultChannel ||
          (s.guest_name !== null && s.table_id === null),
      );
    },
    enabled: !!session,
    refetchInterval: 30_000, // F4-T5 — fallback; primary updates via Reverb
  });

  const recentSales = useQuery({
    queryKey: ["pos-recent-sales", establishmentId, meta.defaultChannel],
    queryFn: async () => {
      const client = createApiClient({ session });
      const res = await client.pos.listSales({
        establishment_id: establishmentId,
        status: "paid",
      });
      return res.data.slice(0, 6);
    },
    enabled: !!session,
    refetchInterval: 30_000,
  });

  const Icon = meta.icon;
  const openSalesCount = openSales.data?.length ?? 0;
  const todaysRevenue = (recentSales.data ?? []).reduce(
    (sum, s) => sum + Number(s.total),
    0,
  );

  return (
    <div className="space-y-8">
      <Breadcrumbs
        items={[
          { label: "Point de vente", href: "/pos" },
          { label: meta.title },
        ]}
        className="mb-3"
      />

      <header className="mb-8 flex flex-wrap items-end justify-between gap-4">
        <div className="flex items-center gap-4">
          <BrandMark size="md" />
          <div>
            <p className="mb-1 text-micro uppercase tracking-[0.2em] text-gold-700">
              {meta.kicker}
            </p>
            <h1 className="font-display text-display-md text-ink-900">{meta.title}</h1>
            <p className="mt-2 max-w-2xl text-sm text-ink-500">{meta.description}</p>
          </div>
        </div>
        <div className="flex gap-2">
          <Link href="/pos/kds">
            <Button variant="outline">
              <ChefHat className="mr-2 h-4 w-4" />
              Écrans cuisine/bar
            </Button>
          </Link>
          <Link href="/pos/cash">
            <Button variant="outline">Caisse</Button>
          </Link>
        </div>
      </header>

      <div className="mb-6 grid grid-cols-1 gap-4 md:grid-cols-3">
        <Card>
          <CardContent>
            <p className="text-xs font-medium uppercase tracking-[0.15em] text-ink-500">
              Ventes en cours
            </p>
            <p className="mt-3 font-display text-3xl text-ink-900">{openSalesCount}</p>
            <p className="mt-1 text-xs text-ink-500">
              {openSalesCount > 0 ? "À servir ou à encaisser" : "Aucune vente ouverte"}
            </p>
          </CardContent>
        </Card>
        <Card>
          <CardContent>
            <p className="text-xs font-medium uppercase tracking-[0.15em] text-ink-500">
              Recettes du jour
            </p>
            <p className="mt-3 font-display text-3xl text-ink-900">
              {fx.formatBase(todaysRevenue)}
            </p>
            <p className="mt-1 text-xs text-ink-500">Ventes encaissées aujourd'hui</p>
          </CardContent>
        </Card>
        <Card variant="gold">
          <CardContent>
            <p className="text-xs font-medium uppercase tracking-[0.15em] text-ink-500">
              Service actif
            </p>
            <div className="mt-3 flex items-center gap-2">
              <Icon className="h-5 w-5 text-ink-700" />
              <span className="font-display text-xl text-ink-900">{meta.title}</span>
            </div>
            {meta.badge && (
              <Badge variant="muted" className="mt-2">{meta.badge}</Badge>
            )}
          </CardContent>
        </Card>
      </div>

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {/* Colonne principale : tables (restaurant) ou nouvelles ventes (bar) */}
        <div className="lg:col-span-2 space-y-6">
          {meta.shape === "tables" && (
            <Card>
              <CardHeader>
                <CardTitle>Plan de salle</CardTitle>
                <CardDescription>
                  Cliquez sur une table libre pour ouvrir une vente, sur une table occupée pour reprendre la commande.
                </CardDescription>
              </CardHeader>
              <CardContent>
                <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                  {(tables.data ?? []).map((table) => (
                    <TableTile
                      key={table.id}
                      table={table}
                      openSale={openSales.data?.find((s) => s.table_id === table.id) ?? null}
                    />
                  ))}
                </div>
                {(!tables.data || tables.data.length === 0) && (
                  <p className="py-8 text-center text-sm italic text-ink-400">
                    Configurez d'abord les tables dans les paramètres de l'établissement.
                  </p>
                )}
              </CardContent>
            </Card>
          )}

          {meta.shape === "counter" && (
            <Card>
              <CardHeader className="flex flex-row items-center justify-between">
                <div>
                  <CardTitle>Nouvelle vente comptoir</CardTitle>
                  <CardDescription>
                    Démarrer une vente directe au comptoir.
                  </CardDescription>
                </div>
                <Link href={`/pos/restaurant/new-sale?channel=${meta.defaultChannel}`}>
                  <Button>
                    <Plus className="mr-2 h-4 w-4" />
                    Ouvrir une vente
                  </Button>
                </Link>
              </CardHeader>
              <CardContent>
                {openSalesCount > 0 ? (
                  <ul className="space-y-2">
                    {openSales.data?.slice(0, 6).map((s) => (
                      <li key={s.id}>
                        <Link
                          href={`/pos/sale/${s.id}`}
                          className="flex items-center justify-between rounded-md border border-gold-300 bg-gold-50/50 p-3 hover:border-gold-500"
                        >
                          <div>
                            <p className="font-mono text-xs text-ink-500">{s.number}</p>
                            <p className="text-sm font-medium text-ink-900">
                              {s.guest_name ?? "Client comptoir"}
                            </p>
                          </div>
                          <div className="flex items-center gap-3">
                            <p className="font-medium text-ink-900">
                              {formatCurrency(s.total, s.currency)}
                            </p>
                            <ChevronRight className="h-4 w-4 text-ink-400" />
                          </div>
                        </Link>
                      </li>
                    ))}
                  </ul>
                ) : (
                  <p className="py-6 text-center text-sm italic text-ink-400">
                    Aucune vente en cours.
                  </p>
                )}
              </CardContent>
            </Card>
          )}
        </div>

        {/* Colonne droite : ventes en cours + récentes */}
        <div className="space-y-6">
          {meta.shape === "tables" && openSalesCount > 0 && (
            <Card variant="gold">
              <CardHeader>
                <CardTitle>Ventes en cours</CardTitle>
                <CardDescription>Tables avec une commande active.</CardDescription>
              </CardHeader>
              <CardContent>
                <ul className="space-y-2">
                  {openSales.data?.slice(0, 6).map((s) => (
                    <li key={s.id}>
                      <Link
                        href={`/pos/sale/${s.id}`}
                        className="flex items-center justify-between rounded-md border border-ink-100 p-2 hover:border-gold-500"
                      >
                        <div>
                          <p className="font-mono text-xs text-ink-500">{s.number}</p>
                          <p className="text-sm text-ink-700">
                            {s.lines.length} article{s.lines.length > 1 ? "s" : ""} ·{" "}
                            {s.covers} couv.
                          </p>
                        </div>
                        <p className="font-medium text-ink-900">
                          {formatCurrency(s.total, s.currency)}
                        </p>
                      </Link>
                    </li>
                  ))}
                </ul>
              </CardContent>
            </Card>
          )}

          <Card>
            <CardHeader>
              <CardTitle>Dernières ventes</CardTitle>
              <CardDescription>Ventes récemment encaissées.</CardDescription>
            </CardHeader>
            <CardContent>
              {recentSales.data && recentSales.data.length > 0 ? (
                <ul className="space-y-2">
                  {recentSales.data.map((s) => (
                    <li
                      key={s.id}
                      className="flex items-center justify-between rounded-md p-2"
                    >
                      <div>
                        <p className="font-mono text-xs text-ink-500">{s.number}</p>
                        <p className="text-sm text-ink-700">
                          {s.lines.length} articles
                        </p>
                      </div>
                      <p className="font-medium text-ink-900">
                        {formatCurrency(s.total, s.currency)}
                      </p>
                    </li>
                  ))}
                </ul>
              ) : (
                <p className="text-sm italic text-ink-400">Pas encore de ventes.</p>
              )}
            </CardContent>
          </Card>
        </div>
      </div>
    </div>
  );
}

function TableTile({
  table,
  openSale,
}: {
  table: {
    id: UUID;
    number: string;
    section: string | null;
    seats: number;
    status: "free" | "occupied" | "reserved" | "dirty";
  };
  openSale: {
    id: UUID;
    number: string;
    total: string;
    covers: number;
    currency: string;
    lines: { quantity: number }[];
  } | null;
}) {
  const statusLabel: Record<typeof table.status, { label: string; variant: "success" | "info" | "warning" | "muted" }> = {
    free: { label: "Libre", variant: "success" },
    occupied: { label: "Occupée", variant: "info" },
    reserved: { label: "Réservée", variant: "warning" },
    dirty: { label: "À nettoyer", variant: "muted" },
  };
  const s = statusLabel[table.status];
  const totalCovers = openSale?.covers ?? 0;
  const itemCount = openSale?.lines.reduce((sum, l) => sum + l.quantity, 0) ?? 0;

  return (
    <Link
      href={openSale ? `/pos/sale/${openSale.id}` : `/pos/restaurant/new-sale?table=${table.id}`}
      className="group block"
    >
      <Card
        className={`transition-all hover:shadow-elevated ${
          table.status === "occupied" ? "border-l-4 border-l-gold-500" : ""
        }`}
      >
        <CardContent>
          <div className="flex items-start justify-between">
            <div>
              <p className="text-xs text-ink-500 uppercase tracking-wider">
                {table.section ?? "Salle"}
              </p>
              <p className="font-display text-3xl font-medium text-ink-900">
                {table.number}
              </p>
              <div className="mt-2 flex items-center gap-1 text-xs text-ink-500">
                <Users className="h-3 w-3" />
                {table.seats} places
              </div>
            </div>
            <StatusBadge label={s.label} variant={s.variant} dot />
          </div>

          {openSale && (
            <div className="mt-4 flex items-center justify-between border-t border-ink-100 pt-3">
              <div>
                <p className="font-mono text-xs text-ink-500">{openSale.number}</p>
                <p className="text-sm text-ink-700">
                  {totalCovers} couv. · {itemCount} article{itemCount > 1 ? "s" : ""}
                </p>
              </div>
              <p className="font-display text-lg text-ink-900">
                {formatCurrency(openSale.total, openSale.currency)}
              </p>
            </div>
          )}

          {!openSale && table.status === "free" && (
            <div className="mt-4 flex items-center justify-end text-xs text-gold-700 opacity-0 transition-opacity group-hover:opacity-100">
              <Plus className="mr-1 h-3.5 w-3.5" />
              Ouvrir une vente
            </div>
          )}
        </CardContent>
      </Card>
    </Link>
  );
}
