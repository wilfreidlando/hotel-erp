"use client";

import * as React from "react";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import {
  Plus,
  Trash2,
  Pencil,
  X,
  RefreshCw,
  Activity,
  Link2,
} from "lucide-react";
import {
  PageHeader,
  Button,
  Input,
  Select,
  Card,
  CardContent,
  CardTitle,
  CardDescription,
  Badge,
  PageSpinner,
  EmptyState,
  Modal,
  Field,
  PageError,
  ConfirmDialog,
} from "@/presentation/primitives";
import { INTEGRATION_STATUS_LABELS } from "@/presentation/status/status-labels";
import {
  useIntegrationList,
  useCreateIntegration,
  useUpdateIntegration,
  useDeleteIntegration,
  useTestIntegration,
  useIntegrationIncidents,
} from "../hooks";
import {
  INTEGRATION_TYPES,
  INTEGRATION_TYPE_LABEL,
  INTEGRATION_STATUSES,
  type Integration,
  type IntegrationStatus,
  type IntegrationType,
} from "@hotel-erp/domain-types";

const STATUS_VARIANT: Record<IntegrationStatus, "success" | "muted" | "danger" | "warning"> = {
  pending: "muted",
  active: "success",
  disabled: "muted",
  failed: "danger",
};

export function IntegrationsListPage() {
  const [status, setStatus] = React.useState<IntegrationStatus | "">("");
  const [openCreate, setOpenCreate] = React.useState(false);
  const [editing, setEditing] = React.useState<Integration | null>(null);
  const [detail, setDetail] = React.useState<Integration | null>(null);
  const [deleting, setDeleting] = React.useState<Integration | null>(null);

  const { data, isLoading, error } = useIntegrationList(
    status ? { status } : undefined,
  );
  const del = useDeleteIntegration();

  const items = data?.data ?? [];

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Module 5"
        title="Connecteurs & intégrations"
        description="Connecteurs tiers (Stripe, Salto KS, IPTV, PMS externes). La connexion, la rotation des identifiants et la santé sont gérées par le backend."
        actions={
          <Button
            variant="gold"
            leftIcon={<Plus className="h-4 w-4" />}
            onClick={() => setOpenCreate(true)}
          >
            Nouveau connecteur
          </Button>
        }
      />

      <Card>
        <CardContent className="flex flex-col gap-4 p-5 sm:flex-row sm:items-center">
          <Select
            value={status}
            onChange={(e) => setStatus(e.target.value as IntegrationStatus | "")}
            className="sm:w-56"
          >
            <option value="">Tous les statuts</option>
            {INTEGRATION_STATUSES.map((s) => (
              <option key={s} value={s}>
                {INTEGRATION_STATUS_LABELS[s]}
              </option>
            ))}
          </Select>
          {status && (
            <Button
              variant="ghost"
              size="sm"
              leftIcon={<X className="h-3.5 w-3.5" />}
              onClick={() => setStatus("")}
            >
              Réinitialiser
            </Button>
          )}
        </CardContent>
      </Card>

      <p className="text-xs text-ink-500">
        <span className="font-mono tabular-nums text-ink-900">{items.length}</span>{" "}
        connecteur{items.length > 1 ? "s" : ""}
      </p>

      {isLoading && <PageSpinner label="Chargement des connecteurs…" />}
      {error && (
        <PageError kind="load" description={friendlyApiMessage(error)} />
      )}
      {!isLoading && !error && items.length === 0 && (
        <EmptyState
          icon={<Activity className="h-6 w-6" />}
          title="Aucun connecteur"
          description="Aucune intégration n'est encore configurée pour cet établissement."
        />
      )}
      {!isLoading && !error && items.length > 0 && (
        <div className="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
          {items.map((it: Integration) => (
            <IntegrationCard
              key={it.id}
              integration={it}
              onOpen={() => setDetail(it)}
              onEdit={() => setEditing(it)}
              onDelete={() => setDeleting(it)}
            />
          ))}
        </div>
      )}

      <ConfirmDialog
        open={!!deleting}
        title="Supprimer ce connecteur ?"
        description={`« ${deleting?.name ?? ""} » sera retiré. Les échanges en cours avec ce connecteur échoueront.`}
        confirmLabel="Supprimer"
        variant="destructive"
        loading={del.isPending}
        onConfirm={() => {
          if (deleting) del.mutate(deleting.id);
          setDeleting(null);
        }}
        onClose={() => setDeleting(null)}
      />

      {openCreate && (
        <IntegrationSheet onClose={() => setOpenCreate(false)} />
      )}
      {editing && (
        <IntegrationSheet
          initial={editing}
          onClose={() => setEditing(null)}
        />
      )}
      {detail && (
        <IntegrationDetailSheet
          integration={detail}
          onClose={() => setDetail(null)}
        />
      )}
    </div>
  );
}

function IntegrationCard({
  integration,
  onOpen,
  onEdit,
  onDelete,
}: {
  integration: Integration;
  onOpen: () => void;
  onEdit: () => void;
  onDelete: () => void;
}) {
  const test = useTestIntegration();
  const variant = STATUS_VARIANT[integration.status];
  return (
    <Card>
      <CardContent className="p-6">
        <div className="flex items-start justify-between gap-4">
          <div className="min-w-0">
            <CardTitle>{integration.name}</CardTitle>
            <CardDescription>
              {integration.type_label} · {integration.type_category}
            </CardDescription>
          </div>
          <Badge variant={variant}>
            {INTEGRATION_STATUS_LABELS[integration.status]}
          </Badge>
        </div>
        {integration.description && (
          <p className="mt-4 line-clamp-2 text-xs text-ink-500">
            {integration.description}
          </p>
        )}
        {integration.endpoint_url && (
          <p className="mt-2 truncate font-mono text-[10px] text-ink-400">
            <Link2 className="mr-1 inline h-3 w-3" />
            {integration.endpoint_url}
          </p>
        )}
        <div className="mt-5 flex flex-wrap items-center justify-end gap-2 border-t border-ink-100 pt-4">
          <Button
            variant="ghost"
            size="sm"
            leftIcon={<RefreshCw className="h-3.5 w-3.5" />}
            isLoading={test.isPending}
            onClick={() => test.mutate(integration.id)}
          >
            Tester
          </Button>
          <Button variant="outline" size="sm" onClick={onOpen}>
            Détails
          </Button>
          <Button
            variant="outline"
            size="sm"
            leftIcon={<Pencil className="h-3 w-3" />}
            onClick={onEdit}
          >
            Modifier
          </Button>
          <Button
            variant="ghost"
            size="sm"
            leftIcon={<Trash2 className="h-3 w-3" />}
            onClick={onDelete}
          >
            Supprimer
          </Button>
        </div>
      </CardContent>
    </Card>
  );
}

function IntegrationSheet({
  initial,
  onClose,
}: {
  initial?: Integration;
  onClose: () => void;
}) {
  const create = useCreateIntegration();
  const update = useUpdateIntegration();
  const [type, setType] = React.useState<IntegrationType>(
    initial?.type ?? "generic",
  );
  const [name, setName] = React.useState(initial?.name ?? "");
  const [description, setDescription] = React.useState(
    initial?.description ?? "",
  );
  const [endpointUrl, setEndpointUrl] = React.useState(
    initial?.endpoint_url ?? "",
  );
  const [metadataJson, setMetadataJson] = React.useState(
    initial?.metadata ? JSON.stringify(initial.metadata, null, 2) : "{}",
  );
  const [status, setStatus] = React.useState<IntegrationStatus>(
    initial?.status ?? "pending",
  );

  const submit = (e: React.FormEvent) => {
    e.preventDefault();
    let parsedMetadata: Record<string, unknown>;
    try {
      parsedMetadata = JSON.parse(metadataJson) as Record<string, unknown>;
    } catch {
      return;
    }
    if (initial) {
      update.mutate(
        {
          id: initial.id,
          input: {
            type,
            name: name.trim(),
            description: description.trim() || null,
            endpoint_url: endpointUrl.trim() || null,
            metadata: parsedMetadata,
            status,
          },
        },
        { onSuccess: () => onClose() },
      );
    } else {
      create.mutate(
        {
          type,
          name: name.trim(),
          description: description.trim() || null,
          endpoint_url: endpointUrl.trim() || null,
          metadata: parsedMetadata,
        },
        { onSuccess: () => onClose() },
      );
    }
  };

  return (
    <Modal size="lg"
      open
      onClose={onClose}
      title={initial ? `Modifier ${initial.name}` : "Nouveau connecteur"}
    >
      <form onSubmit={submit} className="flex flex-col gap-4 px-6 pb-8 pt-6">
        <Field label="Type" required>
          <Select
            value={type}
            onChange={(e) => setType(e.target.value as IntegrationType)}
            disabled={!!initial}
          >
            {INTEGRATION_TYPES.map((t) => (
              <option key={t} value={t}>
                {INTEGRATION_TYPE_LABEL[t]}
              </option>
            ))}
          </Select>
        </Field>
        <Field label="Nom affiché" required>
          <Input
            value={name}
            onChange={(e) => setName(e.target.value)}
            placeholder="Stripe Live"
            required
          />
        </Field>
        <Field label="Description" optional>
          <textarea
            value={description}
            onChange={(e) => setDescription(e.target.value)}
            rows={2}
            maxLength={2000}
            className="w-full rounded-md border border-ink-200 bg-canvas px-3.5 py-2.5 text-sm text-ink-900 placeholder:text-ink-400 focus:outline-none focus:ring-2 focus:ring-gold-500 focus:ring-offset-2 focus:ring-offset-canvas"
          />
        </Field>
        <Field label="Endpoint URL" optional>
          <Input
            value={endpointUrl}
            onChange={(e) => setEndpointUrl(e.target.value)}
            placeholder="https://api.stripe.com/v1"
            type="url"
          />
        </Field>
        {initial && (
          <Field label="Statut">
            <Select
              value={status}
              onChange={(e) => setStatus(e.target.value as IntegrationStatus)}
            >
              {INTEGRATION_STATUSES.map((s) => (
                <option key={s} value={s}>
                  {s}
                </option>
              ))}
            </Select>
          </Field>
        )}
        <Field label="Metadata (JSON)" optional hint="Spécifique au type.">
          <textarea
            value={metadataJson}
            onChange={(e) => setMetadataJson(e.target.value)}
            rows={6}
            className="w-full rounded-md border border-ink-200 bg-canvas px-3.5 py-2.5 font-mono text-xs text-ink-900 placeholder:text-ink-400 focus:outline-none focus:ring-2 focus:ring-gold-500"
            placeholder='{"publishable_key": "…"}'
          />
        </Field>
        <div className="mt-2 flex items-center justify-end gap-3">
          <Button type="button" variant="outline" onClick={onClose}>
            Annuler
          </Button>
          <Button
            type="submit"
            variant="primary"
            isLoading={create.isPending || update.isPending}
          >
            {initial ? "Enregistrer" : "Créer"}
          </Button>
        </div>
      </form>
    </Modal>
  );
}

function IntegrationDetailSheet({
  integration,
  onClose,
}: {
  integration: Integration;
  onClose: () => void;
}) {
  const { data, isLoading } = useIntegrationIncidents(integration.id);
  const items = data?.data ?? [];
  return (
    <Modal size="lg" open onClose={onClose} title={integration.name}>
      <div className="flex flex-col gap-6 px-6 pb-8 pt-6">
        <section className="rounded-md border border-ink-100 bg-canvas-subtle/40 p-4">
          <h3 className="text-xs font-medium uppercase tracking-wider text-ink-500">
            Santé
          </h3>
          <p className="mt-2 text-sm text-ink-700">
            Statut courant :{" "}
            <Badge variant={STATUS_VARIANT[integration.status]}>
              {INTEGRATION_STATUS_LABELS[integration.status] ?? integration.status}
            </Badge>
          </p>
          <p className="mt-2 text-xs text-ink-500">
            Dernier test :{" "}
            {integration.last_tested_at
              ? new Date(integration.last_tested_at).toLocaleString("fr-FR")
              : "jamais"}
          </p>
          {integration.endpoint_url && (
            <p className="mt-2 truncate font-mono text-xs text-ink-500">
              {integration.endpoint_url}
            </p>
          )}
        </section>

        <section>
          <h3 className="mb-3 text-xs font-medium uppercase tracking-wider text-ink-500">
            Incidents récents
          </h3>
          {isLoading && <PageSpinner />}
          {!isLoading && items.length === 0 && (
            <p className="text-sm italic text-ink-400">
              Aucun incident récent.
            </p>
          )}
          {!isLoading && items.length > 0 && (
            <ul className="space-y-2">
              {items.map((inc) => (
                <li
                  key={inc.id}
                  className="rounded-md border border-ink-100 p-3 text-xs"
                >
                  <div className="flex items-center justify-between">
                    <Badge
                      variant={
                        inc.severity === "critical"
                          ? "danger"
                          : inc.severity === "error"
                            ? "warning"
                            : "muted"
                      }
                    >
                      {inc.severity}
                    </Badge>
                    <span className="text-ink-400">
                      {inc.occurred_at
                        ? new Date(inc.occurred_at).toLocaleString("fr-FR")
                        : "—"}
                    </span>
                  </div>
                  <p className="mt-2 text-ink-700">{inc.message}</p>
                </li>
              ))}
            </ul>
          )}
        </section>
      </div>
    </Modal>
  );
}
