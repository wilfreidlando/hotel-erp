"use client";

import Link from "next/link";
import { useSearchParams } from "next/navigation";
import { Building2, X } from "lucide-react";
import {
  PageHeader,
  Card,
  PageSpinner,
  EmptyState,
  Badge,
  DataTable,
  PageError,
} from "@/presentation/primitives";
import { usePlatformTenants } from "@/features/platform/use-platform";
import type { PlatformTenant } from "@hotel-erp/domain-types";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { TENANT_STATUS_LABELS } from "@/presentation/status/status-labels";
import { SAAS_SUBSCRIPTION_STATUS_LABEL } from "@/presentation/status/status-registry";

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
 * Vue plateforme de tous les établissements clients, tous groupes
 * confondus.
 */
export default function PlatformTenantsPage() {
  const searchParams = useSearchParams();
  const groupId = searchParams.get("group_id") ?? undefined;
  const groupName = searchParams.get("group_name") ?? undefined;
  const { data, isLoading, error } = usePlatformTenants({ groupId });
  const items = (data?.data ?? []) as PlatformTenant[];

  return (
    <div className="space-y-8">
      {/* Pas d'action « créer » ici : un établissement est créé par le
          groupe qui le porte (SA-10/D-023), jamais par l'éditeur — un
          « + » sans handler était affiché avant ce correctif. */}
      <PageHeader
        kicker="Clients"
        title="Établissements"
        description={
          groupId
            ? `Établissements du groupe ${groupName ?? groupId}.`
            : "Liste de chaque établissement client, tous groupes confondus, avec son abonnement et son groupe d'appartenance."
        }
      />

      {groupId && (
        <Link
          href="/platform/tenants"
          className="inline-flex items-center gap-1.5 text-sm text-ink-500 hover:text-ink-700"
        >
          <X className="h-3.5 w-3.5" />
          Retirer le filtre par groupe
        </Link>
      )}

      {isLoading && <PageSpinner label="Chargement des établissements…" />}
      {error && (
        <PageError kind="load" description={friendlyApiMessage(error)} />
      )}
      {!isLoading && !error && items.length === 0 && (
        <EmptyState
          icon={<Building2 className="h-6 w-6" />}
          title="Aucun établissement pour le moment"
          description="Un établissement est créé par le groupe qui le porte, jamais par l'éditeur — il apparaîtra ici dès sa création."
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
                  <Link
                    href={`/platform/tenants/${t.id}`}
                    className="block hover:opacity-80"
                  >
                    <p className="font-medium text-ink-900">{t.name}</p>
                    {t.legal_name && (
                      <p className="mt-0.5 text-xs text-ink-500">
                        {t.legal_name}
                      </p>
                    )}
                  </Link>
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
                  <Badge variant={STATUS_VARIANT[t.status]}>{TENANT_STATUS_LABELS[t.status] ?? t.status}</Badge>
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
                        {SAAS_SUBSCRIPTION_STATUS_LABEL[t.subscription_status] ?? t.subscription_status}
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
