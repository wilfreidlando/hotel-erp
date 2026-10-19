"use client";

import * as React from "react";
import { Plus, Trash2, Pencil, X, Gauge } from "lucide-react";
import {
  Button,
  Input,
  Select,
  Card,
  CardContent,
  Badge,
  PageSpinner,
  EmptyState,
  Modal,
  Field,
  PageError,
  ConfirmDialog,
} from "@/presentation/primitives";
import { Tooltip } from "@/presentation/primitives/tooltip";
import {
  useRoleThresholdList,
  useUpsertRoleThreshold,
  useDeleteRoleThreshold,
} from "@/features/configuration/hooks";
import { useEstablishmentRoles } from "@/features/identity/role-hooks";
import type { RoleThreshold, ThresholdType } from "@hotel-erp/domain-types";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { useCurrencyConversion } from "@/presentation/use-currency-conversion";

const TYPES: ThresholdType[] = ["amount", "percentage", "duration", "count"];
const TYPE_LABEL: Record<ThresholdType, string> = {
  amount: "Montant",
  percentage: "%",
  duration: "Durée",
  count: "Quantité",
};

export function RoleThresholdsTab() {
  const { data, isLoading, error } = useRoleThresholdList();
  const del = useDeleteRoleThreshold();
  const { roles } = useEstablishmentRoles();
  const [editing, setEditing] = React.useState<RoleThreshold | null>(null);
  const [open, setOpen] = React.useState(false);
  const [deleting, setDeleting] = React.useState<RoleThreshold | null>(null);
  const items = data?.data ?? [];
  const roleName = (slug: string | null) =>
    slug ? (roles.find((r) => r.slug === slug)?.name ?? slug) : null;

  return (
    <Card>
      <CardContent className="p-6">
        <div className="mb-4 flex items-center justify-between">
          <div className="flex items-center gap-2">
            <h3 className="font-display text-xl text-ink-900">Seuils de rôle</h3>
            <Tooltip description="Seuils de validation (ex. « toute demande d'achat supérieure à 5 000 € doit être validée par le directeur »). Au-dessus du seuil configuré, l'action requiert l'approbation du rôle désigné. Le seeder pose 3 seuils de base (ajustement 10%, acompte 25 000, écart de caisse 5 000).">
              <span
                className="inline-flex h-5 w-5 cursor-help items-center justify-center rounded-full bg-ink-100 text-[11px] font-normal text-ink-600"
                aria-label="À propos de « Seuils de rôle »"
              >
                ?
              </span>
            </Tooltip>
          </div>
          <Button
            variant="outline"
            size="sm"
            leftIcon={<Plus className="h-4 w-4" />}
            onClick={() => { setEditing(null); setOpen(true); }}
          >
            Nouveau seuil
          </Button>
        </div>

        {isLoading && <PageSpinner />}
        {error && <PageError kind="load" description={friendlyApiMessage(error)} />}
        {!isLoading && items.length === 0 && (
          <EmptyState icon={<Gauge className="h-6 w-6" />} title="Aucun seuil" description="Définissez votre premier seuil de validation." />
        )}
        {!isLoading && items.length > 0 && (
          <table className="mt-6 w-full">
            <thead>
              <tr className="border-b border-ink-100">
                <th className="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-ink-500">Rôle</th>
                <th className="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-ink-500">Permission</th>
                <th className="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-ink-500">Ressource</th>
                <th className="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-ink-500">Seuil</th>
                <th className="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-ink-500">Approbation</th>
                <th className="px-3 py-2 text-right text-xs font-medium uppercase tracking-wider text-ink-500">Actions</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-ink-100">
              {items.map((t) => (
                <tr key={t.id}>
                  <td className="px-3 py-3 font-mono text-xs uppercase text-ink-700">{t.role_code}</td>
                  <td className="px-3 py-3 text-sm text-ink-700">{t.permission}</td>
                  <td className="px-3 py-3 text-sm text-ink-700">{t.resource_type}</td>
                  <td className="px-3 py-3 font-mono text-sm tabular-nums text-ink-900">
                    {t.threshold_value ?? "—"} {t.currency ?? ""}
                    <span className="ml-1 text-xs text-ink-500">
                      {TYPE_LABEL[t.threshold_type]}
                    </span>
                  </td>
                  <td className="px-3 py-3">
                    {t.approval_required_above ? (
                      <Badge variant="warning">
                        Au-dessus du seuil : {roleName(t.approval_required_above)}
                      </Badge>
                    ) : (
                      <Badge variant="muted">Aucune escalade</Badge>
                    )}
                  </td>
                  <td className="px-3 py-3 text-right">
                    <div className="flex items-center justify-end gap-2">
                      <Button variant="ghost" size="sm" leftIcon={<Pencil className="h-3 w-3" />} onClick={() => { setEditing(t); setOpen(true); }}>Modifier</Button>
                      <Button
                        variant="ghost"
                        size="sm"
                        leftIcon={<Trash2 className="h-3 w-3" />}
                        onClick={() => setDeleting(t)}
                      >
                        Supprimer
                      </Button>
                    </div>
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        )}
      </CardContent>

      <RoleThresholdSheet open={open} editing={editing} onClose={() => setOpen(false)} />

      <ConfirmDialog
        open={!!deleting}
        title="Supprimer ce seuil ?"
        description={`Le seuil du rôle « ${deleting?.role_code ?? ""} » sera retiré. Les validations en cours ne sont pas affectées.`}
        confirmLabel="Supprimer"
        variant="destructive"
        loading={del.isPending}
        onConfirm={() => {
          if (deleting) del.mutate(deleting.id);
          setDeleting(null);
        }}
        onClose={() => setDeleting(null)}
      />
    </Card>
  );
}

function RoleThresholdSheet({
  open,
  editing,
  onClose,
}: {
  open: boolean;
  editing: RoleThreshold | null;
  onClose: () => void;
}) {
  const upsert = useUpsertRoleThreshold();
  // Chantier 30 (25 août 2026) — sémantique tranchée par le porteur
  // produit (M06-É11/Q5) : `approval_required_above` porte
  // l'identifiant du rôle qui doit approuver au-dessus du seuil
  // (une escalade), distinct de `role_code` (le rôle auquel ce seuil
  // s'applique). Colonne déjà `?string` côté backend depuis le
  // Chantier 29 — seul l'écran (un Switch oui/non) restait à refaire
  // en sélecteur de rôle.
  const fx = useCurrencyConversion();
  const { roles } = useEstablishmentRoles();
  // Doublons de slug (anglais + français pour le même rôle) —
  // signalé, non tranché (M06-É19). Un rôle ne doit apparaître
  // qu'une fois dans ce sélecteur.
  const roleOptions = roles.filter(
    (r, i) => roles.findIndex((x) => x.name === r.name) === i,
  );
  const [roleCode, setRoleCode] = React.useState("");
  const [permission, setPermission] = React.useState("");
  const [resourceType, setResourceType] = React.useState("");
  const [thresholdType, setThresholdType] = React.useState<ThresholdType>("amount");
  const [thresholdValue, setThresholdValue] = React.useState("");
  const [currency, setCurrency] = React.useState(fx.base);
  const [approvalRequiredAbove, setApprovalRequiredAbove] = React.useState("");

  React.useEffect(() => {
    if (open) {
      setRoleCode(editing?.role_code ?? "");
      setPermission(editing?.permission ?? "");
      setResourceType(editing?.resource_type ?? "");
      setThresholdType(editing?.threshold_type ?? "amount");
      setThresholdValue(editing?.threshold_value ?? "");
      setCurrency(editing?.currency ?? fx.base);
      setApprovalRequiredAbove(editing?.approval_required_above ?? "");
    }
  }, [open, editing, fx.base]);

  const submit = (e: React.FormEvent) => {
    e.preventDefault();
    upsert.mutate(
      {
        id: editing?.id,
        input: {
          role_code: roleCode.trim().toLowerCase(),
          permission: permission.trim(),
          resource_type: resourceType.trim() || null,
          threshold_type: thresholdType,
          threshold_value: thresholdValue || null,
          currency: currency || null,
          approval_required_above: approvalRequiredAbove || null,
        },
      },
      { onSuccess: onClose },
    );
  };

  if (!open) return null;

  return (
    <Modal size="lg" open onClose={onClose} title={editing ? `Seuil ${editing.role_code}` : "Nouveau seuil"}>
      <form onSubmit={submit} className="flex flex-col gap-4 px-6 pb-8 pt-6">
        <div className="grid grid-cols-2 gap-4">
          <Field label="Code rôle" required>
            <Input value={roleCode} onChange={(e) => setRoleCode(e.target.value)} placeholder="reception" />
          </Field>
          <Field label="Permission" required>
            <Input value={permission} onChange={(e) => setPermission(e.target.value)} placeholder="purchase.approve" />
          </Field>
        </div>
        <Field label="Type de ressource" required>
          <Input value={resourceType} onChange={(e) => setResourceType(e.target.value)} placeholder="PurchaseOrder" />
        </Field>
        <div className="grid grid-cols-3 gap-4">
          <Field label="Type de seuil" required>
            <Select value={thresholdType} onChange={(e) => setThresholdType(e.target.value as ThresholdType)}>
              {TYPES.map((t) => (<option key={t} value={t}>{TYPE_LABEL[t]}</option>))}
            </Select>
          </Field>
          <Field label="Valeur">
            <Input type="number" step="0.01" value={thresholdValue} onChange={(e) => setThresholdValue(e.target.value)} />
          </Field>
          <Field label="Devise (si montant)">
            <Input value={currency} onChange={(e) => setCurrency(e.target.value.toUpperCase())} maxLength={3} />
          </Field>
        </div>
        <Field
          label="Approbateur au-dessus du seuil"
          hint="Rôle qui doit valider une fois le seuil dépassé. Laissez vide si le seuil ne déclenche aucune escalade."
        >
          <Select
            value={approvalRequiredAbove}
            onChange={(e) => setApprovalRequiredAbove(e.target.value)}
          >
            <option value="">— Aucune escalade —</option>
            {roleOptions.map((r) => (
              <option key={r.slug} value={r.slug}>{r.name}</option>
            ))}
          </Select>
        </Field>
        <div className="mt-2 flex items-center justify-end gap-3">
          <Button type="button" variant="outline" leftIcon={<X className="h-4 w-4" />} onClick={onClose}>Annuler</Button>
          <Button type="submit" variant="primary" isLoading={upsert.isPending}>
            {editing ? "Enregistrer" : "Créer"}
          </Button>
        </div>
      </form>
    </Modal>
  );
}
