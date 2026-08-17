"use client";

import { Building2 } from "lucide-react";
import {
  PageHeader,
  Card,
  PageSpinner,
  EmptyState,
  Badge,
  DataTable,
} from "@/presentation/primitives";
import { usePlatformGroups } from "@/features/platform/use-platform";
import { useGroupList } from "@/features/establishments/hooks";

/**
 * Cross-tenant view of every operational Group (commercial SaaS
 * tenant) — aggregated KPIs per group.
 *
 * Uses the live `/platform/groups` endpoint (commercial SaaS view)
 * — distinct from the operational `/groups` endpoint (Module 1)
 * which lists the same Groups from inside one tenant.
 */
export function PlatformGroupsPage() {
  const { data, isLoading, error } = usePlatformGroups();
  // `data` is the raw PaginatedResult from the api-client wrapper.
  // The /platform/groups resource shape (PlatformGroupResource)
  // returns plain assoc arrays, not Group models.
  const items =
    ((data?.data as unknown as Array<Record<string, unknown>>) ?? []) ?? [];

  return (
    <div className="space-y-8">
      {/* Pas d'action « créer un groupe » ici : l'éditeur ne crée pas
          les groupes (SA-1/D-024) — un « + » sans handler était
          affiché avant ce correctif, cliquable sans rien faire. */}
      <PageHeader
        kicker="Catalogue"
        title="Groupes hôteliers"
        description="Vue SaaS — chaque ligne est un groupe commercial (chaîne hôtelière) avec ses établissements, son abonnement principal, et son MRR."
      />

      {isLoading && <PageSpinner label="Chargement des groupes…" />}
      {error && (
        <EmptyState
          title="Erreur de chargement"
          description={error.message}
        />
      )}
      {!isLoading && !error && items.length === 0 && (
        <EmptyState
          icon={<Building2 className="h-6 w-6" />}
          title="Aucun groupe"
          description="Aucun groupe onboardé sur la plateforme."
        />
      )}
      {!isLoading && !error && items.length > 0 && (
        <Card>
          <table className="w-full">
            <thead>
              <tr className="border-b border-ink-100">
                <th className="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Groupe
                </th>
                <th className="px-4 py-3 text-right text-xs font-medium uppercase tracking-wider text-ink-500">
                  Établissements
                </th>
                <th className="px-4 py-3 text-right text-xs font-medium uppercase tracking-wider text-ink-500">
                  MRR
                </th>
                <th className="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Plan principal
                </th>
                <th className="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Statut sub
                </th>
                <th className="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Fin de période
                </th>
              </tr>
            </thead>
            <tbody className="divide-y divide-ink-100">
              {items.map((g) => (
                <tr key={String(g.id)}>
                  <td className="px-4 py-3">
                    <p className="font-medium text-ink-900">
                      {String(g.name ?? "—")}
                    </p>
                    {g.legal_name ? (
                      <p className="text-xs text-ink-500">
                        {String(g.legal_name)}
                      </p>
                    ) : null}
                  </td>
                  <td className="px-4 py-3 text-right font-mono text-sm tabular-nums text-ink-900">
                    {Number(g.establishments_count ?? 0)}
                  </td>
                  <td className="px-4 py-3 text-right font-mono text-sm tabular-nums text-ink-900">
                    {String(g.mrr_eur ?? "0,00")} €
                  </td>
                  <td className="px-4 py-3 text-sm text-ink-700">
                    {String(g.primary_plan_name ?? "—")}
                  </td>
                  <td className="px-4 py-3">
                    {g.primary_subscription_status ? (
                      <Badge
                        variant={
                          g.primary_subscription_status === "active"
                            ? "success"
                            : g.primary_subscription_status === "trialing"
                              ? "info"
                              : g.primary_subscription_status === "past_due"
                                ? "warning"
                                : g.primary_subscription_status === "cancelled"
                                  ? "danger"
                                  : "muted"
                        }
                      >
                        {String(g.primary_subscription_status)}
                      </Badge>
                    ) : (
                      <Badge variant="muted">Aucun</Badge>
                    )}
                  </td>
                  <td className="px-4 py-3 font-mono text-xs text-ink-500">
                    {g.primary_subscription_ends_at
                      ? new Date(
                          String(g.primary_subscription_ends_at),
                        ).toLocaleDateString("fr-FR")
                      : "—"}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </Card>
      )}
    </div>
  );
}
