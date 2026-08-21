"use client";

import Link from "next/link";
import { Building2 } from "lucide-react";
import {
  PageHeader,
  Card,
  PageSpinner,
  EmptyState,
  Badge,
  DataTable,
  PageError,
} from "@/presentation/primitives";
import { usePlatformGroups } from "@/features/platform/use-platform";
import { formatCurrency, formatDate } from "@/presentation/formatters";
import { friendlyApiMessage } from "@/presentation/use-api-error";

interface PlatformGroupRow {
  id: string;
  name: string;
  legal_name: string | null;
  establishments_count: number;
  mrr: string;
  mrr_currency: string;
  primary_plan_name: string | null;
  primary_subscription_status: string | null;
  primary_subscription_ends_at: string | null;
}

const SUB_STATUS_VARIANT: Record<string, "success" | "info" | "warning" | "danger" | "muted"> = {
  active: "success",
  trialing: "info",
  past_due: "warning",
  cancelled: "danger",
};

/**
 * Vue plateforme de tous les groupes clients — un groupe par ligne,
 * avec ses établissements rattachés, son abonnement principal et
 * son revenu mensuel récurrent (MRR) dans la devise de son plan.
 *
 * Distincte de l'écran opérationnel `/groups` (Module 1), qui liste
 * les mêmes groupes depuis l'intérieur d'un établissement.
 */
export function PlatformGroupsPage() {
  const { data, isLoading, error } = usePlatformGroups();
  const items = (data?.data as unknown as PlatformGroupRow[]) ?? [];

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
        <PageError kind="load" description={friendlyApiMessage(error)} />
      )}
      {!isLoading && !error && items.length === 0 && (
        <EmptyState
          icon={<Building2 className="h-6 w-6" />}
          title="Aucun groupe pour le moment"
          description="Un groupe apparaît ici dès qu'il crée son compte en libre-service (D-023)."
        />
      )}
      {!isLoading && !error && items.length > 0 && (
        <Card>
          <DataTable<PlatformGroupRow>
            rowKey={(g) => g.id}
            rows={items}
            columns={[
              {
                key: "name",
                header: "Groupe",
                cell: (g) => (
                  <Link
                    href={`/platform/groups/${g.id}`}
                    className="block hover:opacity-80"
                  >
                    <p className="font-medium text-ink-900 group-hover:underline">
                      {g.name}
                    </p>
                    {g.legal_name && (
                      <p className="mt-0.5 text-xs text-ink-500">{g.legal_name}</p>
                    )}
                  </Link>
                ),
              },
              {
                key: "establishments",
                header: "Établissements",
                width: "140px",
                cell: (g) => (
                  <Link
                    href={`/platform/tenants?group_id=${g.id}&group_name=${encodeURIComponent(g.name)}`}
                    className="font-mono text-sm tabular-nums text-gold-700 hover:underline"
                  >
                    {g.establishments_count}
                  </Link>
                ),
              },
              {
                key: "mrr",
                header: "MRR",
                width: "140px",
                cell: (g) => (
                  <span className="font-mono text-sm tabular-nums text-ink-900">
                    {formatCurrency(g.mrr, g.mrr_currency)}
                  </span>
                ),
              },
              {
                key: "plan",
                header: "Plan principal",
                cell: (g) => (
                  <span className="text-sm text-ink-700">
                    {g.primary_plan_name ?? "—"}
                  </span>
                ),
              },
              {
                key: "sub_status",
                header: "Statut abonnement",
                width: "140px",
                cell: (g) =>
                  g.primary_subscription_status ? (
                    <Badge variant={SUB_STATUS_VARIANT[g.primary_subscription_status] ?? "muted"}>
                      {g.primary_subscription_status}
                    </Badge>
                  ) : (
                    <Badge variant="muted">Aucun</Badge>
                  ),
              },
              {
                key: "period_end",
                header: "Fin de période",
                width: "140px",
                cell: (g) => (
                  <span className="font-mono text-xs text-ink-500">
                    {formatDate(g.primary_subscription_ends_at)}
                  </span>
                ),
              },
            ]}
          />
        </Card>
      )}
    </div>
  );
}
