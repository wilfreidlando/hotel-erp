"use client";

import * as React from "react";
import { useRouter } from "next/navigation";
import { Plus, Tag, Calendar, TrendingUp, Percent } from "lucide-react";
import {
  PageHeader,
  Button,
  Card,
  CardContent,
  CardHeader,
  CardTitle,
  CardDescription,
  PageSpinner,
  EmptyState,
  Tabs,
  TabsList,
  TabsTrigger,
  TabsContent,
  Badge,
  DataTable,
  useToast,
  ConfirmDialog,
} from "@/presentation/primitives";
import {
  useRatePlanList,
  useRatePeriodList,
  useTaxList,
  usePromoCodeList,
  useYieldRuleList,
  useDeleteRatePlan,
  useDeleteRatePeriod,
  useDeleteTax,
  useDeletePromoCode,
  useDeleteYieldRule,
} from "./use-pricing";
import { useEstablishmentId } from "@hotel-erp/state";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { TAX_STATUS_LABELS, TAX_TYPE_LABELS, YIELD_CONDITION_KIND_LABELS, YIELD_ADJUSTMENT_KIND_LABELS, statusLabel } from "@/presentation/status/status-labels";
import type { RatePlan, RatePlanStatus, RatePeriodSeason, PromoCode } from "@hotel-erp/domain-types";

const STATUS_VARIANT: Record<RatePlanStatus, "success" | "muted" | "neutral"> = {
  active: "success",
  draft: "muted",
  archived: "neutral",
};

const STATUS_LABEL: Record<RatePlanStatus, string> = {
  active: "Actif",
  draft: "Brouillon",
  archived: "Archivé",
};

export function PricingPage() {
  const establishmentId = useEstablishmentId();

  if (!establishmentId) {
    return (
      <EmptyState
        title="Aucun établissement actif"
        description="Sélectionnez un établissement dans le menu latéral pour gérer sa tarification."
      />
    );
  }

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Module 8"
        title="Tarification"
        description="Plans tarifaires, saisons, taxes et codes promo. Le socle du Revenue Management."
        actions={
          <Button variant="gold" leftIcon={<Plus className="h-4 w-4" />}>
            Nouveau plan tarifaire
          </Button>
        }
      />

      <Tabs defaultValue="plans">
        <TabsList>
          <TabsTrigger value="plans">Plans tarifaires</TabsTrigger>
          <TabsTrigger value="periods">Saisons</TabsTrigger>
          <TabsTrigger value="taxes">Taxes</TabsTrigger>
          <TabsTrigger value="promos">Codes promo</TabsTrigger>
          <TabsTrigger value="yield">Yield rules</TabsTrigger>
        </TabsList>

        <TabsContent value="plans"><RatePlansTab /></TabsContent>
        <TabsContent value="periods"><RatePeriodsTab /></TabsContent>
        <TabsContent value="taxes"><TaxesTab /></TabsContent>
        <TabsContent value="promos"><PromoCodesTab /></TabsContent>
        <TabsContent value="yield"><YieldRulesTab /></TabsContent>
      </Tabs>
    </div>
  );
}

function RatePlansTab() {
  const establishmentId = useEstablishmentId();
  const { data, isLoading } = useRatePlanList({ establishment_id: establishmentId ?? undefined });
  const del = useDeleteRatePlan();
  const toast = useToast();
  const [deleting, setDeleting] = React.useState<RatePlan | null>(null);

  React.useEffect(() => {
    if (del.isSuccess) toast.success("Plan tarifaire supprimé.");
    if (del.isError && del.error) toast.error(friendlyApiMessage(del.error, "la suppression du plan tarifaire"));
  }, [del.isSuccess, del.isError, del.error, toast]);

  if (isLoading) return <PageSpinner label="Chargement des plans tarifaires…" />;

  const items = data?.data ?? [];

  return (
    <>
    <DataTable<RatePlan>
      rowKey={(p) => p.id}
      rows={items}
      columns={[
        {
          key: "code",
          header: "Code",
          width: "120px",
          cell: (p) => <span className="font-mono text-xs text-ink-900">{p.code}</span>,
        },
        {
          key: "name",
          header: "Nom",
          cell: (p) => (
            <div>
              <p className="font-medium text-ink-900">{p.name}</p>
              <p className="text-xs text-ink-500">{p.type} · {p.currency} · {p.room_categories.length} catégorie{p.room_categories.length > 1 ? "s" : ""}</p>
            </div>
          ),
        },
        {
          key: "los",
          header: "LOS",
          cell: (p) => (
            <span className="text-xs tabular-nums text-ink-700">
              {p.min_los}–{p.max_los ?? "∞"} nuits
            </span>
          ),
        },
        {
          key: "channels",
          header: "Canaux",
          cell: (p) => (
            <div className="flex gap-1">
              {p.is_public && <Badge variant="success">Direct</Badge>}
              {p.is_sellable_on_ota && <Badge variant="info">OTA</Badge>}
              {!p.is_public && !p.is_sellable_on_ota && <Badge variant="muted">Privé</Badge>}
            </div>
          ),
        },
        {
          key: "breakfast",
          header: "Petit-déj",
          cell: (p) => p.includes_breakfast ? <Badge variant="gold">Inclus</Badge> : <span className="text-xs text-ink-400">—</span>,
        },
        {
          key: "status",
          header: "Statut",
          cell: (p) => <Badge variant={STATUS_VARIANT[p.status]}>{STATUS_LABEL[p.status]}</Badge>,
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
                setDeleting(p);
              }}
              className="text-xs font-medium text-ruby-700 hover:text-ruby-800"
            >
              Supprimer
            </button>
          ),
        },
      ]}
      emptyState={
        <EmptyState
          icon={<Tag className="h-6 w-6" />}
          title="Aucun plan tarifaire"
          description="Créez votre premier plan (BAR, Corporate, OTA…) pour commencer à vendre."
          action={<Button leftIcon={<Plus className="h-4 w-4" />}>Nouveau plan</Button>}
        />
      }
    />
    <ConfirmDialog
      open={!!deleting}
      title="Supprimer ce plan tarifaire ?"
      description={`« ${deleting?.name ?? ""} » sera retiré. Les réservations utilisant ce plan ne sont pas modifiées.`}
      confirmLabel="Supprimer"
      variant="destructive"
      loading={del.isPending}
      onConfirm={() => {
        if (deleting) del.mutate(deleting.id);
        setDeleting(null);
      }}
      onClose={() => setDeleting(null)}
    />
    </>
  );
}

function RatePeriodsTab() {
  const establishmentId = useEstablishmentId();
  const { data, isLoading } = useRatePeriodList({ establishment_id: establishmentId ?? undefined });
  const del = useDeleteRatePeriod();
  const toast = useToast();
  const [deleting, setDeleting] = React.useState<{ id: string; label: string } | null>(null);

  React.useEffect(() => {
    if (del.isSuccess) toast.success("Période supprimée.");
    if (del.isError && del.error) toast.error(friendlyApiMessage(del.error, "la suppression du plan tarifaire"));
  }, [del.isSuccess, del.isError, del.error, toast]);

  if (isLoading) return <PageSpinner label="Chargement des saisons…" />;

  const items = data?.data ?? [];

  return (
    <div className="space-y-4">
      <Card>
        <CardHeader className="flex flex-row items-center justify-between">
          <div>
            <CardTitle>Saisons</CardTitle>
            <CardDescription>Périodes de l&apos;année servant de multiplicateur aux tarifs de base.</CardDescription>
          </div>
          <Button variant="gold" size="sm" leftIcon={<Plus className="h-4 w-4" />}>
            Nouvelle saison
          </Button>
        </CardHeader>
        <CardContent>
          {items.length === 0 ? (
            <EmptyState
              icon={<Calendar className="h-6 w-6" />}
              title="Aucune saison"
              description="Définissez vos périodes tarifaires (haute, basse, événementielle)."
            />
          ) : (
            <div className="grid grid-cols-1 gap-3 md:grid-cols-2 lg:grid-cols-3">
              {items.map((p) => (
                <div
                  key={p.id}
                  className="rounded-lg border border-ink-100 p-4 transition-colors hover:border-ink-200"
                >
                  <div className="flex items-start justify-between">
                    <div>
                      <p className="font-display text-base text-ink-900">{p.name}</p>
                      <p className="mt-1 font-mono text-xs uppercase tracking-wider text-ink-500">{p.season}</p>
                    </div>
                    <Badge variant={p.adjustment_percent === "0.00" || p.adjustment_percent === "0" ? "neutral" : parseFloat(p.adjustment_percent) > 0 ? "warning" : "success"}>
                      {parseFloat(p.adjustment_percent) >= 0 ? "+" : ""}{p.adjustment_percent}%
                    </Badge>
                  </div>
                  <p className="mt-2 font-mono text-xs text-ink-500">
                    {p.start_date ?? "—"} → {p.end_date ?? "—"}
                  </p>
                  <button
                    type="button"
                    onClick={() => setDeleting({ id: p.id, label: p.name })}
                    className="mt-2 text-xs text-ruby-600 hover:text-ruby-700"
                  >
                    Supprimer
                  </button>
                </div>
              ))}
            </div>
          )}
        </CardContent>
      </Card>
      <ConfirmDialog
        open={!!deleting}
        title="Supprimer cette saison ?"
        description={`« ${deleting?.label ?? ""} » sera retirée. Les tarifs restent calculables sur les autres périodes."}`}
        confirmLabel="Supprimer"
        variant="destructive"
        loading={del.isPending}
        onConfirm={() => {
          if (deleting) del.mutate(deleting.id);
          setDeleting(null);
        }}
        onClose={() => setDeleting(null)}
      />
    </div>
  );
}

function TaxesTab() {
  const establishmentId = useEstablishmentId();
  const { data, isLoading } = useTaxList({ establishment_id: establishmentId ?? undefined });
  const del = useDeleteTax();
  const toast = useToast();
  const [deleting, setDeleting] = React.useState<{ id: string; label: string } | null>(null);

  React.useEffect(() => {
    if (del.isSuccess) toast.success("Taxe supprimée.");
    if (del.isError && del.error) toast.error(friendlyApiMessage(del.error, "la suppression du plan tarifaire"));
  }, [del.isSuccess, del.isError, del.error, toast]);

  if (isLoading) return <PageSpinner label="Chargement des taxes…" />;

  const items = data?.data ?? [];

  return (
    <div className="space-y-4">
      <Card>
        <CardHeader className="flex flex-row items-center justify-between">
          <div>
            <CardTitle>Taxes</CardTitle>
            <CardDescription>TVA, taxe de séjour, frais de service.</CardDescription>
          </div>
          <Button variant="gold" size="sm" leftIcon={<Plus className="h-4 w-4" />}>
            Nouvelle taxe
          </Button>
        </CardHeader>
        <CardContent>
          {items.length === 0 ? (
            <EmptyState
              icon={<Percent className="h-6 w-6" />}
              title="Aucune taxe"
              description="Configurez TVA et taxe de séjour applicables."
            />
          ) : (
            <DataTable
              rowKey={(t) => t.id}
              rows={items}
              columns={[
                { key: "code", header: "Code", cell: (t) => <span className="font-mono text-xs text-ink-900">{t.code}</span> },
                { key: "name", header: "Libellé", cell: (t) => <span className="text-sm text-ink-900">{t.name}</span> },
                { key: "type", header: "Type", cell: (t) => <Badge variant="muted">{statusLabel(TAX_TYPE_LABELS, t.type)}</Badge> },
                { key: "rate", header: "Taux", align: "right", cell: (t) => <span className="font-mono text-sm tabular-nums text-ink-900">{(parseFloat(t.rate) * 100).toFixed(2)} %</span> },
                { key: "status", header: "Statut", cell: (t) => <Badge variant={t.status === "active" ? "success" : "muted"}>{statusLabel(TAX_STATUS_LABELS, t.status)}</Badge> },
                { key: "inclusive", header: "Inclus", cell: (t) => t.is_inclusive ? <Badge variant="info">Inclus</Badge> : <span className="text-xs text-ink-400">—</span> },
                {
                  key: "actions", header: "", align: "right", cell: (t) => (
                    <button
                      type="button"
                      onClick={(e) => { e.stopPropagation(); setDeleting({ id: t.id, label: t.name }); }}
                      className="text-xs text-ruby-600 hover:text-ruby-700"
                    >
                      Supprimer
                    </button>
                  ),
                },
              ]}
            />
          )}
        </CardContent>
      </Card>
      <ConfirmDialog
        open={!!deleting}
        title="Supprimer cette taxe ?"
        description={`« ${deleting?.label ?? ""} » sera retirée. Les factures existantes ne sont pas recalculées.`}
        confirmLabel="Supprimer"
        variant="destructive"
        loading={del.isPending}
        onConfirm={() => {
          if (deleting) del.mutate(deleting.id);
          setDeleting(null);
        }}
        onClose={() => setDeleting(null)}
      />
    </div>
  );
}

function PromoCodesTab() {
  const establishmentId = useEstablishmentId();
  const { data, isLoading } = usePromoCodeList({ establishment_id: establishmentId ?? undefined });
  const del = useDeletePromoCode();
  const toast = useToast();
  const [deleting, setDeleting] = React.useState<{ id: string; label: string } | null>(null);

  React.useEffect(() => {
    if (del.isSuccess) toast.success("Code promo supprimé.");
    if (del.isError && del.error) toast.error(friendlyApiMessage(del.error, "la suppression du plan tarifaire"));
  }, [del.isSuccess, del.isError, del.error, toast]);

  if (isLoading) return <PageSpinner label="Chargement des codes promo…" />;

  const items = data?.data ?? [];

  return (
    <div className="space-y-4">
      <Card>
        <CardHeader className="flex flex-row items-center justify-between">
          <div>
            <CardTitle>Codes promo</CardTitle>
            <CardDescription>Offres promotionnelles et campagnes marketing.</CardDescription>
          </div>
          <Button variant="gold" size="sm" leftIcon={<Plus className="h-4 w-4" />}>
            Nouveau code promo
          </Button>
        </CardHeader>
        <CardContent>
          {items.length === 0 ? (
            <EmptyState
              icon={<Tag className="h-6 w-6" />}
              title="Aucun code promo"
              description="Créez des campagnes saisonnières (-15 % séjour 3 nuits, etc.)."
            />
          ) : (
            <DataTable<PromoCode>
              rowKey={(p) => p.id}
              rows={items}
              columns={[
                { key: "code", header: "Code", cell: (p) => <span className="font-mono text-xs tracking-wider text-ink-900">{p.code}</span> },
                { key: "description", header: "Description", cell: (p) => <span className="text-sm text-ink-700">{p.description ?? "—"}</span> },
                {
                  key: "discount",
                  header: "Réduction",
                  cell: (p) => (
                    <span className="font-mono text-sm tabular-nums text-ink-900">
                      {p.discount_kind === "PERCENT" ? `${p.discount_value} %` : `${p.discount_value} ${p.currency}`}
                    </span>
                  ),
                },
                { key: "validity", header: "Validité", cell: (p) => <span className="font-mono text-xs text-ink-700">{p.valid_from} → {p.valid_until}</span> },
                { key: "uses", header: "Utilisations", align: "right", cell: (p) => <span className="font-mono text-xs tabular-nums text-ink-700">{p.current_uses}{p.max_total_uses ? `/${p.max_total_uses}` : ""}</span> },
                { key: "status", header: "Statut", cell: (p) => <Badge variant={p.is_active ? "success" : "muted"}>{p.is_active ? "Actif" : "Inactif"}</Badge> },
                {
                  key: "actions", header: "", align: "right", cell: (p) => (
                    <button
                      type="button"
                      onClick={(e) => { e.stopPropagation(); setDeleting({ id: p.id, label: p.code }); }}
                      className="text-xs text-ruby-600 hover:text-ruby-700"
                    >
                      Supprimer
                    </button>
                  ),
                },
              ]}
            />
          )}
        </CardContent>
      </Card>
      <ConfirmDialog
        open={!!deleting}
        title="Supprimer ce code promo ?"
        description={`« ${deleting?.label ?? ""} » sera retiré. Les réservations déjà saisies ne sont pas affectées.`}
        confirmLabel="Supprimer"
        variant="destructive"
        loading={del.isPending}
        onConfirm={() => {
          if (deleting) del.mutate(deleting.id);
          setDeleting(null);
        }}
        onClose={() => setDeleting(null)}
      />
    </div>
  );
}

function YieldRulesTab() {
  const establishmentId = useEstablishmentId();
  const { data, isLoading } = useYieldRuleList({ establishment_id: establishmentId ?? undefined });
  const del = useDeleteYieldRule();
  const toast = useToast();
  const [deleting, setDeleting] = React.useState<{ id: string; label: string } | null>(null);

  React.useEffect(() => {
    if (del.isSuccess) toast.success("Règle supprimée.");
    if (del.isError && del.error) toast.error(friendlyApiMessage(del.error, "la suppression du plan tarifaire"));
  }, [del.isSuccess, del.isError, del.error, toast]);

  if (isLoading) return <PageSpinner label="Chargement des règles de yield…" />;

  const items = data?.data ?? [];

  return (
    <div className="space-y-4">
      <Card>
        <CardHeader className="flex flex-row items-center justify-between">
          <div>
            <CardTitle>Règles de yield</CardTitle>
            <CardDescription>Ajustements tarifaires automatiques selon occupation ou délai avant arrivée.</CardDescription>
          </div>
          <Button variant="gold" size="sm" leftIcon={<Plus className="h-4 w-4" />}>
            Nouvelle règle
          </Button>
        </CardHeader>
        <CardContent>
          {items.length === 0 ? (
            <EmptyState
              icon={<TrendingUp className="h-6 w-6" />}
              title="Aucune règle de yield"
              description="Automatisez les hausses tarifaires sur les périodes de forte demande."
            />
          ) : (
            <div className="space-y-2">
              {items.map((r) => (
                <div key={r.id} className="flex items-center justify-between rounded-md border border-ink-100 bg-canvas p-3">
                  <div>
                    <p className="text-sm font-medium text-ink-900">{r.name}</p>
<p className="font-mono text-xs text-ink-500">
  {statusLabel(YIELD_CONDITION_KIND_LABELS, r.condition.kind)} {r.condition.threshold} → {statusLabel(YIELD_ADJUSTMENT_KIND_LABELS, r.adjustment.kind)}{r.adjustment.kind.startsWith("PERCENT") ? `${r.adjustment.value} %` : r.adjustment.value}
</p>
                  </div>
                  <div className="flex items-center gap-2">
                    <Badge variant={r.is_active ? "success" : "muted"}>
                      {r.is_active ? "En vigueur" : "Inactive"}
                    </Badge>
                    <button
                      type="button"
                      onClick={() => setDeleting({ id: r.id, label: r.name ?? "cette règle" })}
                      className="text-xs text-ruby-600"
                    >
                      ×
                    </button>
                  </div>
                </div>
              ))}
            </div>
          )}
        </CardContent>
      </Card>
      <ConfirmDialog
        open={!!deleting}
        title="Supprimer cette règle ?"
        description={`« ${deleting?.label ?? ""} » sera retirée. Les ajustements déjà calculés restent appliqués.`}
        confirmLabel="Supprimer"
        variant="destructive"
        loading={del.isPending}
        onConfirm={() => {
          if (deleting) del.mutate(deleting.id);
          setDeleting(null);
        }}
        onClose={() => setDeleting(null)}
      />
    </div>
  );
}
