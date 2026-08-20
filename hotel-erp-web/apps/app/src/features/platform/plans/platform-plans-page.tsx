"use client";

import * as React from "react";
import { Plus, Pencil, Trash2, Tags, Check } from "lucide-react";
import {
  PageHeader,
  Button,
  Input,
  Select,
  Badge,
  DataTable,
  PageSpinner,
  EmptyState,
  Modal,
  Field,
  ConfirmDialog,
} from "@/presentation/primitives";
import {
  usePlatformPlans,
  useDeletePlatformPlan,
  useCreatePlatformPlan,
  useUpdatePlatformPlan,
} from "@/features/platform/use-platform";
import { formatCurrency } from "@/presentation/formatters";
import type { CreateSaasPlanInput, SaasPlan } from "@hotel-erp/domain-types";

// D-048 — un plan ne segmente plus l'accès aux modules métier : tous
// les modules sont disponibles à tout établissement, quel que soit
// le plan. Les seuls leviers commerciaux restants sont des niveaux
// de service réels, sans lien avec un module M1-M42.
const SERVICE_LEVEL_TOGGLES: { key: string; label: string }[] = [
  { key: "sso", label: "SSO / SAML" },
  { key: "sla_24_7", label: "SLA 24/7" },
  { key: "dedicated_support", label: "Support dédié" },
  { key: "audit_export", label: "Export du journal d'audit" },
];

const STATUSES = [
  { code: "active", label: "Actif" },
  { code: "archived", label: "Archivé" },
] as const;

const PERIODS = [
  { code: "monthly", label: "Mensuel" },
  { code: "yearly", label: "Annuel" },
] as const;

const OVERAGES = [
  { code: "block", label: "Bloquer au-delà du quota" },
  { code: "charge", label: "Facturer au-delà du quota" },
] as const;

export function PlatformPlansPage() {
  const { data, isLoading } = usePlatformPlans();
  const del = useDeletePlatformPlan();
  const [editing, setEditing] = React.useState<SaasPlan | null>(null);
  const [openCreate, setOpenCreate] = React.useState(false);
  const [deleting, setDeleting] = React.useState<SaasPlan | null>(null);

  const items = (data?.data ?? []) as SaasPlan[];

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Catalogue"
        title="Plans d'abonnement"
        description="Catalogue des plans SaaS proposés aux groupes clients (Starter, Professional, Enterprise…)."
        actions={
          <Button
            variant="gold"
            leftIcon={<Plus className="h-4 w-4" />}
            onClick={() => setOpenCreate(true)}
          >
            Nouveau plan
          </Button>
        }
      />

      {isLoading && <PageSpinner label="Chargement des plans…" />}
      {!isLoading && items.length === 0 && (
        <EmptyState
          icon={<Tags className="h-6 w-6" />}
          title="Aucun plan d'abonnement"
          description="Créez votre premier plan pour commencer à onboarder des groupes clients."
          action={
            <Button
              leftIcon={<Plus className="h-4 w-4" />}
              onClick={() => setOpenCreate(true)}
            >
              Nouveau plan
            </Button>
          }
        />
      )}
      {!isLoading && items.length > 0 && (
        <DataTable<SaasPlan>
          rowKey={(p) => p.id}
          rows={items}
          columns={[
            {
              key: "code",
              header: "Code",
              width: "120px",
              cell: (p) => (
                <span className="font-mono text-xs uppercase tracking-wider text-ink-900">
                  {p.code}
                </span>
              ),
            },
            {
              key: "name",
              header: "Nom",
              cell: (p) => (
                <div>
                  <p className="font-medium text-ink-900">{p.name}</p>
                  {p.description && (
                    <p className="mt-0.5 line-clamp-1 text-xs text-ink-500">
                      {p.description}
                    </p>
                  )}
                </div>
              ),
            },
            {
              key: "period",
              header: "Période",
              width: "100px",
              cell: (p) => (
                <Badge variant="muted">
                  {p.billing_period === "monthly" ? "Mensuel" : "Annuel"}
                </Badge>
              ),
            },
            {
              key: "price",
              header: "Prix",
              align: "right",
              cell: (p) => (
                <span className="font-mono text-sm tabular-nums text-ink-900">
                  {formatCurrency(p.price, p.currency)}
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
              header: "Niveau de service",
              cell: (p) => {
                const active = Object.entries(p.features ?? {}).filter(([, v]) => v === true);
                return active.length === 0 ? (
                  <span className="text-xs text-ink-400">Standard</span>
                ) : (
                  <div className="flex flex-wrap gap-1">
                    {active.map(([key]) => (
                      <span
                        key={key}
                        className="rounded bg-canvas-subtle px-1.5 py-0.5 text-[10px] font-mono uppercase tracking-wider text-ink-600"
                      >
                        {key}
                      </span>
                    ))}
                  </div>
                );
              },
            },
            {
              key: "status",
              header: "Statut",
              cell: (p) => (
                <Badge variant={p.status === "active" ? "success" : "muted"}>
                  {p.status === "active" ? "En vigueur" : "Archivé"}
                </Badge>
              ),
            },
            {
              key: "actions",
              header: "",
              align: "right",
              cell: (p) => (
                <div className="flex items-center justify-end gap-1">
                  <Button
                    variant="ghost"
                    size="sm"
                    leftIcon={<Pencil className="h-3 w-3" />}
                    onClick={() => setEditing(p)}
                  >
                    Modifier
                  </Button>
                  <Button
                    variant="ghost"
                    size="sm"
                    leftIcon={<Trash2 className="h-3 w-3" />}
                    onClick={() => setDeleting(p)}
                  >
                    Supprimer
                  </Button>
                </div>
              ),
            },
          ]}
        />
      )}

      {openCreate && (
        <PlanSheet mode="create" onClose={() => setOpenCreate(false)} />
      )}
      {editing && (
        <PlanSheet
          mode="edit"
          plan={editing}
          onClose={() => setEditing(null)}
        />
      )}

      <ConfirmDialog
        open={!!deleting}
        title="Supprimer ce plan ?"
        description={`« ${deleting?.name ?? ""} » sera retiré. Les abonnements existants ne sont pas modifiés.`}
        confirmLabel="Supprimer"
        variant="destructive"
        loading={del.isPending && del.variables === deleting?.id}
        onConfirm={() => {
          if (deleting) del.mutate(deleting.id);
          setDeleting(null);
        }}
        onClose={() => setDeleting(null)}
      />
    </div>
  );
}

function PlanSheet({
  mode,
  plan,
  onClose,
}: {
  mode: "create" | "edit";
  plan?: SaasPlan;
  onClose: () => void;
}) {
  const create = useCreatePlatformPlan();
  const update = useUpdatePlatformPlan();
  const isEdit = mode === "edit";
  const [code, setCode] = React.useState(plan?.code ?? "");
  const [name, setName] = React.useState(plan?.name ?? "");
  const [description, setDescription] = React.useState(plan?.description ?? "");
  const [status, setStatus] = React.useState<"active" | "archived">(
    (plan?.status as "active" | "archived") ?? "active",
  );
  const [billingPeriod, setBillingPeriod] = React.useState<"monthly" | "yearly">(
    (plan?.billing_period as "monthly" | "yearly") ?? "monthly",
  );
  const [price, setPrice] = React.useState(plan?.price ?? "0");
  const [currency, setCurrency] = React.useState(plan?.currency ?? "XAF");
  const [trialDays, setTrialDays] = React.useState(
    String(plan?.trial_days ?? 14),
  );
  const [overagePolicy, setOveragePolicy] = React.useState<"block" | "charge">(
    plan?.overage_policy ?? "block",
  );
  const [features, setFeatures] = React.useState<Record<string, boolean>>(
    plan?.features ?? {},
  );
  const [errors, setErrors] = React.useState<Record<string, string>>({});

  const submit = (e: React.FormEvent) => {
    e.preventDefault();
    const local: Record<string, string> = {};
    if (!code.trim()) local.code = "Code requis (snake_case).";
    if (!name.trim()) local.name = "Nom requis.";
    const parsedPrice = Number(price);
    if (Number.isNaN(parsedPrice) || parsedPrice < 0) {
      local.price = "Prix invalide.";
    }
    if (currency.length !== 3) {
      local.currency = "Devise ISO 4217 sur 3 caractères.";
    }
    setErrors(local);
    if (Object.keys(local).length > 0) return;

    const input: CreateSaasPlanInput = {
      code: code.trim().toLowerCase(),
      name: name.trim(),
      description: description.trim() || null,
      status,
      billing_period: billingPeriod,
      price: parsedPrice,
      currency: currency.toUpperCase(),
      trial_days: Number(trialDays) || 0,
      overage_policy: overagePolicy,
      features,
    };

    if (isEdit && plan) {
      update.mutate(
        { id: plan.id, input },
        { onSuccess: onClose },
      );
    } else {
      create.mutate(input, { onSuccess: onClose });
    }
  };



  return (
    <Modal size="lg" open onClose={onClose} title={isEdit ? `Modifier ${plan?.name}` : "Nouveau plan"}>
      <form onSubmit={submit} className="flex flex-col gap-4 px-6 pb-8 pt-6">
        <div className="grid grid-cols-2 gap-4">
          <Field label="Code (snake_case)" required error={errors.code}>
            <Input
              value={code}
              onChange={(e) => setCode(e.target.value.toLowerCase())}
              placeholder="starter"
              disabled={isEdit}
              invalid={!!errors.code}
            />
          </Field>
          <Field label="Nom commercial" required error={errors.name}>
            <Input
              value={name}
              onChange={(e) => setName(e.target.value)}
              placeholder="Starter"
              invalid={!!errors.name}
            />
          </Field>
        </div>
        <Field label="Description" optional>
          <Input
            value={description}
            onChange={(e) => setDescription(e.target.value)}
            placeholder="Plan d'entrée pour les petits établissements…"
          />
        </Field>
        <div className="grid grid-cols-3 gap-4">
          <Field label="Période" required>
            <Select
              value={billingPeriod}
              onChange={(e) =>
                setBillingPeriod(e.target.value as "monthly" | "yearly")
              }
            >
              {PERIODS.map((p) => (
                <option key={p.code} value={p.code}>
                  {p.label}
                </option>
              ))}
            </Select>
          </Field>
          <Field label="Prix" required error={errors.price}>
            <Input
              type="number"
              step={currency === "XAF" ? "1" : "0.01"}
              value={price}
              onChange={(e) => setPrice(e.target.value)}
              invalid={!!errors.price}
            />
          </Field>
          <Field
            label="Devise"
            required
            error={errors.currency}
            hint="Marché cible : XAF (franc CFA, sans décimale)."
          >
            <Input
              value={currency}
              onChange={(e) => setCurrency(e.target.value.toUpperCase())}
              maxLength={3}
              invalid={!!errors.currency}
            />
          </Field>
        </div>
        <div className="grid grid-cols-3 gap-4">
          <Field label="Essai (jours)" hint="0 = pas d'essai.">
            <Input
              type="number"
              min={0}
              max={365}
              value={trialDays}
              onChange={(e) => setTrialDays(e.target.value)}
            />
          </Field>
          <Field label="Politique d'overage">
            <Select
              value={overagePolicy}
              onChange={(e) =>
                setOveragePolicy(e.target.value as "block" | "charge")
              }
            >
              {OVERAGES.map((o) => (
                <option key={o.code} value={o.code}>
                  {o.label}
                </option>
              ))}
            </Select>
          </Field>
          <Field label="Statut">
            <Select
              value={status}
              onChange={(e) => setStatus(e.target.value as "active" | "archived")}
            >
              {STATUSES.map((s) => (
                <option key={s.code} value={s.code}>
                  {s.label}
                </option>
              ))}
            </Select>
          </Field>
        </div>
        <Field
          label="Niveau de service"
          optional
          hint="Tous les modules du produit sont disponibles à tout établissement, quel que soit le plan (D-048). Ces options ne segmentent que le niveau de service."
        >
          <div className="grid grid-cols-2 gap-2 rounded-md border border-ink-200 bg-canvas p-3">
            {SERVICE_LEVEL_TOGGLES.map((f) => (
              <label
                key={f.key}
                className="flex items-center gap-2 text-sm"
              >
                <input
                  type="checkbox"
                  checked={Boolean(features[f.key])}
                  onChange={(e) =>
                    setFeatures((prev) => ({
                      ...prev,
                      [f.key]: e.target.checked,
                    }))
                  }
                  className="h-4 w-4 rounded border-ink-300"
                />
                {f.label}
              </label>
            ))}
          </div>
        </Field>
        <div className="mt-2 flex items-center justify-end gap-3">
          <Button type="button" variant="outline" onClick={onClose}>
            Annuler
          </Button>
          <Button
            type="submit"
            variant="primary"
            isLoading={create.isPending || update.isPending}
            leftIcon={<Check className="h-4 w-4" />}
          >
            {isEdit ? "Enregistrer" : "Créer"}
          </Button>
        </div>
      </form>
    </Modal>
  );
}
