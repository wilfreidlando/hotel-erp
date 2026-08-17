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
import { usePlatformTenants } from "@/features/platform/use-platform";
import type { PlatformTenant } from "@hotel-erp/domain-types";

const STATUS_VARIANT = {
  active: "success",
  draft: "muted",
  paused: "warning",
  archived: "neutral",
  pending_validation: "warning",
  rejected: "danger",
} as const;

const SUB_STATUS_VARIANT = {
  active: "success",
  trial: "info",
  past_due: "warning",
  suspended: "muted",
  cancelled: "danger",
} as const;

/**
 * Cross-tenant view of every operational tenant.
 *
 * Replaces the previous "endpoint à venir" placeholder now that
 * `/api/v1/platform/tenants` exists.
 */
export default function PlatformTenantsPage() {
  const { data, isLoading, error } = usePlatformTenants();
  const items = (data?.data ?? []) as PlatformTenant[];

  return (
    <div className="space-y-8">
      {/* Pas d'action « créer » ici : un établissement est créé par le
          groupe qui le porte (SA-10/D-023), jamais par l'éditeur — un
          « + » sans handler était affiché avant ce correctif. */}
      <PageHeader
        kicker="Clients"
        title="Établissements"
        description="Liste de chaque établissement client, tous groupes confondus, avec son abonnement et son groupe d'appartenance."
      />

      {isLoading && <PageSpinner label="Chargement des tenants…" />}
      {error && (
        <EmptyState
          title="Erreur de chargement"
          description={error.message}
        />
      )}
      {!isLoading && !error && items.length === 0 && (
        <EmptyState
          icon={<Building2 className="h-6 w-6" />}
          title="Aucun tenant onboardé"
          description="Aucun établissement n'a encore été créé."
        />
      )}
      {!isLoading && !error && items.length > 0 && (
        <Card>
          <DataTable<PlatformTenant>
            rowKey={(t) => t.id}
            rows={items}
            columns={[
              {
                key: "name",
                header: "Nom",
                cell: (t) => (
                  <div>
                    <p className="font-medium text-ink-900">{t.name}</p>
                    {t.legal_name && (
                      <p className="mt-0.5 text-xs text-ink-500">
                        {t.legal_name}
                      </p>
                    )}
                  </div>
                ),
              },
              {
                key: "group",
                header: "Groupe",
                cell: (t) => (
                  <span className="text-sm text-ink-700">
                    {t.group_name ?? "—"}
                  </span>
                ),
              },
              {
                key: "country",
                header: "Pays",
                width: "80px",
                cell: (t) => (
                  <span className="font-mono text-xs uppercase text-ink-700">
                    {t.country_code ?? "—"}
                  </span>
                ),
              },
              {
                key: "status",
                header: "Statut",
                width: "120px",
                cell: (t) => (
                  <Badge variant={STATUS_VARIANT[t.status]}>{t.status}</Badge>
                ),
              },
              {
                key: "sub",
                header: "Abonnement",
                cell: (t) =>
                  t.subscription_status ? (
                    <div>
                      <Badge
                        variant={
                          SUB_STATUS_VARIANT[t.subscription_status]
                        }
                      >
                        {t.subscription_status}
                      </Badge>
                      {t.subscription_plan_name && (
                        <p className="mt-0.5 text-[10px] text-ink-500">
                          {t.subscription_plan_name}
                        </p>
                      )}
                    </div>
                  ) : (
                    <Badge variant="muted">Sans abonnement</Badge>
                  ),
              },
              {
                key: "renewal",
                header: "Renouvellement",
                width: "160px",
                cell: (t) =>
                  t.subscription_period_ends_at ? (
                    <span className="font-mono text-xs text-ink-700">
                      {new Date(t.subscription_period_ends_at)
                        .toLocaleDateString("fr-FR")}
                    </span>
                  ) : (
                    <span className="text-xs text-ink-400">—</span>
                  ),
              },
            ]}
          />
        </Card>
      )}
    </div>
  );
}
