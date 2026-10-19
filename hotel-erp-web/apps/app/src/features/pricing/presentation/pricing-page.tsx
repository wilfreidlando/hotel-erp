"use client";

import * as React from "react";
import Link from "next/link";
import { Plus, Tag, TrendingUp, ShieldCheck, CircleAlert, Settings } from "lucide-react";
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
import { Tooltip } from "@/presentation/primitives/tooltip";
import {
  useRatePlanList,
  usePromoCodeList,
  useYieldRuleList,
  useFloorPriceList,
  useDeleteRatePlan,
  useDeletePromoCode,
  useDeleteYieldRule,
  useDeleteFloorPrice,
  useCreateRatePlan,
  usePublishRatePlan,
  useRestoreRatePlan,
  useArchiveRatePlan,
  useCreatePromoCode,
  useCreateYieldRule,
  useCreateFloorPrice,
} from "./use-pricing";
import { RatePlanCreateDialog } from "./rate-plan-create-dialog";
import { FloorPriceCreateDialog } from "./floor-price-create-dialog";
import { PromoCodeCreateDialog } from "./promo-code-create-dialog";
import { YieldRuleCreateDialog } from "./yield-rule-create-dialog";
import { useEstablishmentId } from "@hotel-erp/state";
import { useCurrencyConversion } from "@/presentation/use-currency-conversion";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { YIELD_CONDITION_KIND_LABELS, YIELD_ADJUSTMENT_KIND_LABELS, statusLabel } from "@/presentation/status/status-labels";
import type { RatePlan, RatePlanStatus, PromoCode, FloorPrice } from "@hotel-erp/domain-types";

const STATUS_VARIANT: Record<RatePlanStatus, "success" | "muted" | "neutral"> = {
  active: "success",
  draft: "muted",
  archived: "neutral",
};

const STATUS_LABEL: Record<RatePlanStatus, string> = {
  active: "Publié",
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
        description="Plans tarifaires, prix plancher, codes promo et règles de rendement."
      />

      <Card variant="outline">
        <CardContent className="flex items-center justify-between gap-4 py-3">
          <p className="text-sm text-ink-600">
            Les saisons et les taxes appliquées aux tarifs se règlent dans Configuration — un plan tarifaire les
            référence, il ne les définit pas.
          </p>
          <Button asChild variant="ghost" size="sm" leftIcon={<Settings className="h-3.5 w-3.5" />}>
            <Link href="/configuration?tab=periods">Ouvrir Configuration</Link>
          </Button>
        </CardContent>
      </Card>

      <Tabs defaultValue="plans">
        <TabsList>
          <TabsTrigger value="plans">Plans tarifaires</TabsTrigger>
          <TabsTrigger value="floors">Prix planchers</TabsTrigger>
          <TabsTrigger value="promos">Codes promo</TabsTrigger>
          <TabsTrigger value="yield">Yield rules</TabsTrigger>
        </TabsList>

        <TabsContent value="plans"><RatePlansTab /></TabsContent>
        <TabsContent value="floors"><FloorPricesTab /></TabsContent>
        <TabsContent value="promos"><PromoCodesTab /></TabsContent>
        <TabsContent value="yield"><YieldRulesTab /></TabsContent>
      </Tabs>
    </div>
  );
}

function RatePlansTab() {
  const { data, isLoading } = useRatePlanList({});
  const del = useDeleteRatePlan();
  const create = useCreateRatePlan();
  const publish = usePublishRatePlan();
  const archive = useArchiveRatePlan();
  const restore = useRestoreRatePlan();
  const toast = useToast();
  const { base: baseCurrency } = useCurrencyConversion();
  const [deleting, setDeleting] = React.useState<RatePlan | null>(null);
  const [archiving, setArchiving] = React.useState<RatePlan | null>(null);
  const [creating, setCreating] = React.useState(false);

  if (isLoading) return <PageSpinner label="Chargement des plans tarifaires…" />;

  const items = data?.data ?? [];

  return (
    <>
    <div className="mb-4 flex items-center gap-2">
      <h3 className="font-display text-xl text-ink-900">Plans tarifaires</h3>
      <Tooltip description="Catalogue des plans tarifaires (BAR, FLEX_30, NRH_PROMO...). Chaque plan publié devient sélectionnable au moment de la création d'une réservation. Le tarif de base est modulé par les saisons (Configuration) et les règles de yield (sous-onglet suivant).">
        <span
          className="inline-flex h-5 w-5 cursor-help items-center justify-center rounded-full bg-ink-100 text-[11px] font-normal text-ink-600"
          aria-label="À propos de « Plans tarifaires »"
        >
          ?
        </span>
      </Tooltip>
    </div>

    <Card className="border-dashed bg-canvas-subtle">
      <CardContent className="flex items-start gap-3 py-4 text-sm text-ink-600">
        <ShieldCheck className="mt-0.5 h-4 w-4 shrink-0 text-gold-600" />
        <p>
          Seul un plan <strong>publié</strong>, avec ses deux politiques rattachées, apparaît au sélecteur de tarif
          à la création d'une réservation. Un plan en brouillon reste invisible pour la réception tant qu'il n'est
          pas publié.
        </p>
      </CardContent>
    </Card>

    <div className="mt-4 flex justify-end">
      <Button variant="gold" leftIcon={<Plus className="h-4 w-4" />} onClick={() => setCreating(true)}>
        Nouveau plan tarifaire
      </Button>
    </div>

    <DataTable<RatePlan>
      rowKey={(p) => p.id}
      rows={items}
      columns={[
        {
          key: "code",
          header: "Code",
          width: "100px",
          cell: (p) => <span className="font-mono text-xs text-ink-900">{p.code}</span>,
        },
        {
          key: "name",
          header: "Nom",
          cell: (p) => (
            <div>
              <p className="font-medium text-ink-900">{p.name}</p>
              <p className="text-xs text-ink-500">{p.type_label} · {p.currency} · {p.room_category_count ?? 0} catégorie{(p.room_category_count ?? 0) > 1 ? "s" : ""}</p>
            </div>
          ),
        },
        {
          key: "base_rate",
          header: "Tarif de base",
          align: "right",
          cell: (p) => <span className="font-mono text-sm tabular-nums text-ink-900">{p.base_rate} {p.currency}</span>,
        },
        {
          key: "los",
          header: "Séjour",
          cell: (p) => (
            <span className="text-xs tabular-nums text-ink-700">
              {p.min_stay}–{p.max_stay} nuits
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
          cell: (p) => (
            <div className="flex items-center gap-1.5">
              <Badge variant={STATUS_VARIANT[p.status]}>{STATUS_LABEL[p.status]}</Badge>
              {!p.has_required_policies && p.status === "draft" && (
                <span title="Politiques d'annulation/garantie manquantes — publication impossible">
                  <CircleAlert className="h-3.5 w-3.5 text-ruby-500" />
                </span>
              )}
            </div>
          ),
        },
        {
          key: "actions",
          header: "",
          align: "right",
          cell: (p) => (
            <div className="flex items-center justify-end gap-3">
              {p.status === "draft" && (
                <button
                  type="button"
                  onClick={(e) => {
                    e.stopPropagation();
                    publish.mutate(p.id);
                  }}
                  className="text-xs font-medium text-gold-700 hover:text-gold-800"
                >
                  Publier
                </button>
              )}
              {p.status === "active" && (
                <button
                  type="button"
                  onClick={(e) => {
                    e.stopPropagation();
                    setArchiving(p);
                  }}
                  className="text-xs font-medium text-ink-600 hover:text-ink-900"
                >
                  Archiver
                </button>
              )}
              {p.status === "archived" && (
                <button
                  type="button"
                  onClick={(e) => {
                    e.stopPropagation();
                    restore.mutate(p.id);
                  }}
                  className="text-xs font-medium text-gold-700 hover:text-gold-800"
                >
                  Remettre en brouillon
                </button>
              )}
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
            </div>
          ),
        },
      ]}
      emptyState={
        <EmptyState
          icon={<Tag className="h-6 w-6" />}
          title="Aucun plan tarifaire"
          description="Créez votre premier plan (BAR, Corporate, OTA…) pour commencer à vendre."
          action={<Button leftIcon={<Plus className="h-4 w-4" />} onClick={() => setCreating(true)}>Nouveau plan</Button>}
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
    <ConfirmDialog
      open={!!archiving}
      title="Archiver ce plan tarifaire ?"
      description={`« ${archiving?.name ?? ""} » disparaît du sélecteur de réservation. L'historique des réservations qui l'ont utilisé n'est pas modifié.`}
      confirmLabel="Archiver"
      loading={archive.isPending}
      onConfirm={() => {
        if (archiving) archive.mutate(archiving.id);
        setArchiving(null);
      }}
      onClose={() => setArchiving(null)}
    />
    <RatePlanCreateDialog
      open={creating}
      onClose={() => setCreating(false)}
      submitting={create.isPending}
      defaultCurrency={baseCurrency}
      onSubmit={async (payload) => {
        try {
          await create.mutateAsync(payload);
          setCreating(false);
        } catch (err) {
          toast.error(friendlyApiMessage(err as Error, "la création du plan tarifaire"));
        }
      }}
    />
    </>
  );
}

function FloorPricesTab() {
  const { data, isLoading } = useFloorPriceList();
  const del = useDeleteFloorPrice();
  const create = useCreateFloorPrice();
  const toast = useToast();
  const { base: baseCurrency } = useCurrencyConversion();
  const [deleting, setDeleting] = React.useState<FloorPrice | null>(null);
  const [creating, setCreating] = React.useState(false);

  if (isLoading) return <PageSpinner label="Chargement des prix planchers…" />;

  const items = data?.data ?? [];

  return (
    <div className="space-y-4">
      <div className="flex items-center gap-2">
        <h3 className="font-display text-xl text-ink-900">Prix planchers</h3>
        <Tooltip description="Seuil de rentabilité (M8-5) — un tarif de base, ajusté par une saison ou une règle de rendement, réduit par une promotion, ne descend jamais sous ce seuil.">
          <span
            className="inline-flex h-5 w-5 cursor-help items-center justify-center rounded-full bg-ink-100 text-[11px] font-normal text-ink-600"
            aria-label="À propos de « Prix planchers »"
          >
            ?
          </span>
        </Tooltip>
      </div>
      <div className="flex justify-end">
        <Button variant="gold" size="sm" leftIcon={<Plus className="h-4 w-4" />} onClick={() => setCreating(true)}>
          Nouveau plancher
        </Button>
      </div>
      <Card>
        <CardContent>
          {items.length === 0 ? (
            <EmptyState
              icon={<ShieldCheck className="h-6 w-6" />}
              title="Aucun prix plancher"
              description="Sans plancher, une règle de rendement ou une promotion peut réduire un tarif sous son seuil de rentabilité."
              action={<Button leftIcon={<Plus className="h-4 w-4" />} onClick={() => setCreating(true)}>Nouveau plancher</Button>}
            />
          ) : (
            <DataTable<FloorPrice>
              rowKey={(f) => f.id}
              rows={items}
              columns={[
                {
                  key: "scope",
                  header: "Portée",
                  cell: (f) => (
                    <span className="text-xs text-ink-700">
                      {f.rate_period_id ? "Plage tarifaire" : "Toute l'année"}
                    </span>
                  ),
                },
                {
                  key: "amount",
                  header: "Plancher",
                  align: "right",
                  cell: (f) => <span className="font-mono text-sm tabular-nums text-ink-900">{f.floor_price} {f.currency}</span>,
                },
                {
                  key: "actions", header: "", align: "right", cell: (f) => (
                    <button
                      type="button"
                      onClick={(e) => { e.stopPropagation(); setDeleting(f); }}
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
        title="Supprimer ce prix plancher ?"
        description="Plus aucun seuil ne protégera cette catégorie sur cette plage."
        confirmLabel="Supprimer"
        variant="destructive"
        loading={del.isPending}
        onConfirm={() => {
          if (deleting) del.mutate(deleting.id);
          setDeleting(null);
        }}
        onClose={() => setDeleting(null)}
      />
      <FloorPriceCreateDialog
        open={creating}
        onClose={() => setCreating(false)}
        submitting={create.isPending}
        defaultCurrency={baseCurrency}
        onSubmit={async (payload) => {
          try {
            await create.mutateAsync(payload);
            setCreating(false);
          } catch (err) {
            toast.error(friendlyApiMessage(err as Error, "l'enregistrement du prix plancher"));
          }
        }}
      />
    </div>
  );
}

function PromoCodesTab() {
  const { data, isLoading } = usePromoCodeList({});
  const del = useDeletePromoCode();
  const create = useCreatePromoCode();
  const toast = useToast();
  const { base: baseCurrency } = useCurrencyConversion();
  const [deleting, setDeleting] = React.useState<{ id: string; label: string } | null>(null);
  const [creating, setCreating] = React.useState(false);

  React.useEffect(() => {
    if (del.isSuccess) toast.success("Code promo supprimé.");
    if (del.isError && del.error) toast.error(friendlyApiMessage(del.error, "la suppression du code promo"));
  }, [del.isSuccess, del.isError, del.error, toast]);

  if (isLoading) return <PageSpinner label="Chargement des codes promo…" />;

  const items = data?.data ?? [];

  return (
    <div className="space-y-4">
      <div className="flex items-center gap-2">
        <h3 className="font-display text-xl text-ink-900">Codes promo</h3>
        <Tooltip description="Réduisent un devis réel (M9) — saisis à la création d'une réservation. Le quota se décompte à la confirmation, jamais à un devis abandonné.">
          <span
            className="inline-flex h-5 w-5 cursor-help items-center justify-center rounded-full bg-ink-100 text-[11px] font-normal text-ink-600"
            aria-label="À propos de « Codes promo »"
          >
            ?
          </span>
        </Tooltip>
      </div>
      <div className="flex justify-end">
        <Button variant="gold" size="sm" leftIcon={<Plus className="h-4 w-4" />} onClick={() => setCreating(true)}>
          Nouveau code promo
        </Button>
      </div>
      <Card>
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
                {
                  key: "status", header: "Statut", cell: (p) => (
                    <Badge variant={p.is_active && p.is_valid_now ? "success" : "muted"}>
                      {!p.is_active ? "Inactif" : p.is_valid_now ? "Actif" : "Hors période"}
                    </Badge>
                  ),
                },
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
      <PromoCodeCreateDialog
        open={creating}
        onClose={() => setCreating(false)}
        submitting={create.isPending}
        defaultCurrency={baseCurrency}
        onSubmit={async (payload) => {
          try {
            await create.mutateAsync(payload);
            setCreating(false);
          } catch (err) {
            toast.error(friendlyApiMessage(err as Error, "la création du code promo"));
          }
        }}
      />
    </div>
  );
}

function YieldRulesTab() {
  const { data, isLoading } = useYieldRuleList({});
  const del = useDeleteYieldRule();
  const create = useCreateYieldRule();
  const toast = useToast();
  const [deleting, setDeleting] = React.useState<{ id: string; label: string } | null>(null);
  const [creating, setCreating] = React.useState(false);

  if (isLoading) return <PageSpinner label="Chargement des règles de yield…" />;

  const items = data?.data ?? [];

  return (
    <div className="space-y-4">
      <div className="flex items-center gap-2">
        <h3 className="font-display text-xl text-ink-900">Règles de yield</h3>
        <Tooltip description="Ajustements tarifaires automatiques selon occupation ou délai avant arrivée — appliqués en direct à chaque devis (M9), pas de délai à attendre.">
          <span
            className="inline-flex h-5 w-5 cursor-help items-center justify-center rounded-full bg-ink-100 text-[11px] font-normal text-ink-600"
            aria-label="À propos de « Règles de yield »"
          >
            ?
          </span>
        </Tooltip>
      </div>
      <div className="flex justify-end">
        <Button variant="gold" size="sm" leftIcon={<Plus className="h-4 w-4" />} onClick={() => setCreating(true)}>
          Nouvelle règle
        </Button>
      </div>
      <Card>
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
      <YieldRuleCreateDialog
        open={creating}
        onClose={() => setCreating(false)}
        submitting={create.isPending}
        onSubmit={async (payload) => {
          try {
            await create.mutateAsync(payload);
            setCreating(false);
          } catch (err) {
            toast.error(friendlyApiMessage(err as Error, "la création de la règle"));
          }
        }}
      />
    </div>
  );
}
