"use client";

import * as React from "react";
import { Plus, Tags } from "lucide-react";
import {
  PageHeader,
  Button,
  Card,
  CardContent,
  CardHeader,
  CardTitle,
  CardDescription,
  Badge,
  DataTable,
  PageSpinner,
  EmptyState,
  useToast,
} from "@/presentation/primitives";
import { usePlatformPlans, useDeletePlatformPlan } from "@/features/platform/use-platform";
import type { SaasPlan } from "@hotel-erp/domain-types";

export default function PlatformPlansPage() {
  const { data, isLoading } = usePlatformPlans();
  const del = useDeletePlatformPlan();
  const toast = useToast();

  React.useEffect(() => {
    if (del.isSuccess) toast.success("Plan supprimé.");
    if (del.isError && del.error) toast.error(del.error.message);
  }, [del.isSuccess, del.isError, del.error, toast]);

  if (isLoading) return <PageSpinner label="Chargement des plans…" />;

  const items = data?.data ?? [];

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Catalogue"
        title="Plans d'abonnement"
        description="Catalogue des plans SaaS proposés aux tenants (Starter, Professional, Enterprise…)."
        actions={
          <Button variant="gold" leftIcon={<Plus className="h-4 w-4" />}>
            Nouveau plan
          </Button>
        }
      />

      {items.length === 0 ? (
        <EmptyState
          icon={<Tags className="h-6 w-6" />}
          title="Aucun plan d'abonnement"
          description="Créez votre premier plan pour commencer à onboarder des tenants."
          action={<Button leftIcon={<Plus className="h-4 w-4" />}>Nouveau plan</Button>}
        />
      ) : (
        <DataTable<SaasPlan>
          rowKey={(p) => p.id}
          rows={items}
          columns={[
            {
              key: "code",
              header: "Code",
              width: "120px",
              cell: (p) => <span className="font-mono text-xs uppercase tracking-wider text-ink-900">{p.code}</span>,
            },
            {
              key: "name",
              header: "Nom",
              cell: (p) => (
                <div>
                  <p className="font-medium text-ink-900">{p.name}</p>
                  {p.description && (
                    <p className="mt-0.5 line-clamp-1 text-xs text-ink-500">{p.description}</p>
                  )}
                </div>
              ),
            },
            {
              key: "period",
              header: "Période",
              width: "100px",
              cell: (p) => (
                <Badge variant="muted">{p.billing_period === "monthly" ? "Mensuel" : "Annuel"}</Badge>
              ),
            },
            {
              key: "price",
              header: "Prix",
              align: "right",
              cell: (p) => (
                <span className="font-mono text-sm tabular-nums text-ink-900">
                  {p.price} {p.currency}
                </span>
              ),
            },
            {
              key: "trial",
              header: "Essai",
              align: "right",
              cell: (p) => <span className="text-xs text-ink-500">{p.trial_days} j</span>,
            },
            {
              key: "features",
              header: "Modules",
              cell: (p) => (
                <div className="flex flex-wrap gap-1">
                  {p.features.slice(0, 3).map((f) => (
                    <span key={f} className="rounded bg-canvas-subtle px-1.5 py-0.5 text-[10px] font-mono uppercase tracking-wider text-ink-600">
                      {f}
                    </span>
                  ))}
                  {p.features.length > 3 && (
                    <span className="text-[10px] text-ink-400">+{p.features.length - 3}</span>
                  )}
                </div>
              ),
            },
            {
              key: "status",
              header: "Statut",
              cell: (p) => (
                <Badge variant={p.status === "active" ? "success" : p.status === "draft" ? "muted" : "neutral"}>
                  {p.status === "active" ? "Actif" : p.status === "draft" ? "Brouillon" : "Archivé"}
                </Badge>
              ),
            },
            {
              key: "actions",
              header: "",
              align: "right",
              cell: (p) => (
                <button
                  type="button"
                  onClick={(e) => {
                    e.stopPropagation();
                    if (confirm(`Supprimer ${p.name} ?`)) del.mutate(p.id);
                  }}
                  className="text-xs font-medium text-ruby-700 hover:text-ruby-800"
                >
                  Supprimer
                </button>
              ),
            },
          ]}
        />
      )}
    </div>
  );
}
