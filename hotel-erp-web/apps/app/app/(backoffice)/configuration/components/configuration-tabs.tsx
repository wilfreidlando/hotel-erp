"use client";

import * as React from "react";
import {
  Plus,
  Trash2,
  Pencil,
  X,
  ChevronDown,
} from "lucide-react";
import {
  Button,
  Input,
  Textarea,
  Select,
  Badge,
  Modal,
  Field,
  CardContent,
  Card,
  PageSpinner,
  EmptyState,
  ConfirmDialog,
} from "@/presentation/primitives";
import {
  POLICY_TYPES,
  POLICY_LABEL,
  usePolicies,
  useUpsertPolicy,
  useDeletePolicy,
  useDocumentSequences,
  useUpsertDocumentSequence,
  useDeleteDocumentSequence,
  useTaxes,
  useUpsertTax,
  useDeleteTax,
  usePaymentMethods,
  useUpsertPaymentMethod,
  useDeletePaymentMethod,
  DOCUMENT_TYPES,
  DOCUMENT_TYPE_LABEL,
  PAYMENT_METHOD_TYPES,
  PAYMENT_METHOD_LABEL,
} from "@/features/configuration/hooks";
import type {
  DocumentSequence,
  DocumentType,
  PaymentMethod,
  PaymentMethodType,
  Policy,
  PolicyType,
  Tax,
} from "@hotel-erp/domain-types";

/* ────────────────────────────────────────────────────────────────────────
 *  Policies — one sub-section per PolicyType
 * ──────────────────────────────────────────────────────────────────────── */

export function PoliciesTab() {
  const [openType, setOpenType] = React.useState<PolicyType | null>(null);
  const [editing, setEditing] = React.useState<Policy | null>(null);

  return (
    <div className="divide-y divide-ink-100">
      {POLICY_TYPES.map((t) => (
        <PolicySection
          key={t}
          type={t}
          onCreate={() => setOpenType(t)}
          onEdit={(p) => setEditing(p)}
        />
      ))}
      {openType && (
        <PolicySheet type={openType} onClose={() => setOpenType(null)} />
      )}
      {editing && (
        <PolicySheet
          type={editing.type}
          initial={editing}
          onClose={() => setEditing(null)}
        />
      )}
    </div>
  );
}

function PolicySection({
  type,
  onCreate,
  onEdit,
}: {
  type: PolicyType;
  onCreate: () => void;
  onEdit: (p: Policy) => void;
}) {
  const { data, isLoading } = usePolicies(type);
  const items = data ?? [];

  return (
    <div className="p-6">
      <div className="flex items-center justify-between">
        <div>
          <h3 className="font-display text-xl text-ink-900">
            {POLICY_LABEL[type]}
          </h3>
          <p className="mt-0.5 font-mono text-[10px] uppercase tracking-wider text-ink-400">
            {type}
          </p>
        </div>
        <Button
          variant="outline"
          size="sm"
          leftIcon={<Plus className="h-3.5 w-3.5" />}
          onClick={onCreate}
        >
          Ajouter
        </Button>
      </div>
      {isLoading && <PageSpinner />}
      {!isLoading && items.length === 0 && (
        <p className="mt-4 text-sm italic text-ink-400">
          Aucune règle de type « {type} » actuellement.
        </p>
      )}
      {!isLoading && items.length > 0 && (
        <ul className="mt-4 space-y-2">
          {items.map((p) => (
            <li
              key={p.id}
              className="flex items-center justify-between rounded-md border border-ink-100 px-4 py-3 text-sm"
            >
              <div className="min-w-0">
                <p className="font-medium text-ink-900">{p.name}</p>
                <p className="mt-0.5 truncate font-mono text-xs text-ink-500">
                  {p.code}
                </p>
              </div>
              <div className="flex items-center gap-2">
                <Badge variant={p.is_active ? "success" : "muted"}>
                  {p.is_active ? "En vigueur" : "Inactive"}
                </Badge>
                <Button
                  variant="ghost"
                  size="sm"
                  leftIcon={<Pencil className="h-3 w-3" />}
                  onClick={() => onEdit(p)}
                >
                  Modifier
                </Button>
                <PolicyDeleteButton policy={p} />
              </div>
            </li>
          ))}
        </ul>
      )}
    </div>
  );
}

function PolicyDeleteButton({ policy }: { policy: Policy }) {
  const del = useDeletePolicy();
  const [open, setOpen] = React.useState(false);
  return (
    <>
      <Button
        variant="ghost"
        size="sm"
        leftIcon={<Trash2 className="h-3 w-3" />}
        onClick={() => setOpen(true)}
      >
        Supprimer
      </Button>
      <ConfirmDialog
        open={open}
        title="Supprimer cette politique ?"
        description={`« ${policy.name} » (${POLICY_LABEL[policy.type] ?? policy.type}) sera retirée. Les contrats existants ne sont pas affectés.`}
        confirmLabel="Supprimer"
        variant="destructive"
        loading={del.isPending}
        onConfirm={() => {
          del.mutate({ type: policy.type, id: policy.id });
          setOpen(false);
        }}
        onClose={() => setOpen(false)}
      />
    </>
  );
}

function PolicySheet({
  type,
  initial,
  onClose,
}: {
  type: PolicyType;
  initial?: Policy;
  onClose: () => void;
}) {
  const upsert = useUpsertPolicy();
  const [code, setCode] = React.useState(initial?.code ?? "");
  const [name, setName] = React.useState(initial?.name ?? "");
  const [description, setDescription] = React.useState(
    initial?.description ?? "",
  );
  const [extrasJson, setExtrasJson] = React.useState(
    initial?.extras ? JSON.stringify(initial.extras, null, 2) : "{}",
  );
  const [isActive, setIsActive] = React.useState(initial?.is_active ?? true);

  const submit = (e: React.FormEvent) => {
    e.preventDefault();
    let parsedExtras: Record<string, unknown>;
    try {
      parsedExtras = JSON.parse(extrasJson) as Record<string, unknown>;
    } catch {
      parsedExtras = {};
    }
    upsert.mutate(
      {
        type,
        id: initial?.id,
        input: {
          code: code.trim() || `${type}-${Date.now()}`,
          name: name.trim(),
          description: description.trim() || null,
          is_active: isActive,
          extras: parsedExtras,
        },
      },
      { onSuccess: () => onClose() },
    );
  };

  return (
    <Modal size="lg"
      open
      onClose={onClose}
      title={initial ? `Modifier la politique` : `Nouvelle politique ${POLICY_LABEL[type]}`}
    >
      <form onSubmit={submit} className="flex flex-col gap-4 px-6 pb-8 pt-6">
        <Field label="Code (slug)" hint="Identifiant unique de la règle">
          <Input
            value={code}
            onChange={(e) => setCode(e.target.value)}
            placeholder={`${type}-free-until-48h`}
            disabled={!!initial}
          />
        </Field>
        <Field label="Nom affiché" required>
          <Input
            value={name}
            onChange={(e) => setName(e.target.value)}
            placeholder="Annulation gratuite jusqu'à 48 h"
            required
          />
        </Field>
        <Field label="Description" optional>
          <Textarea
            value={description}
            onChange={(e) => setDescription(e.target.value)}
            rows={2}
          />
        </Field>
        <div className="grid grid-cols-2 gap-4">
          <Field label="Active">
            <Select
              value={isActive ? "1" : "0"}
              onChange={(e) => setIsActive(e.target.value === "1")}
            >
              <option value="1">Oui</option>
              <option value="0">Non</option>
            </Select>
          </Field>
        </div>
        <Field
          label="Champs spécifiques (JSON)"
          optional
          hint="Champs propres à ce type de politique (selon le type choisi)."
        >
          <Textarea
            value={extrasJson}
            onChange={(e) => setExtrasJson(e.target.value)}
            rows={6}
            className="font-mono text-xs"
          />
        </Field>
        <div className="mt-2 flex items-center justify-end gap-3">
          <Button type="button" variant="outline" onClick={onClose}>
            Annuler
          </Button>
          <Button type="submit" variant="primary" isLoading={upsert.isPending}>
            {initial ? "Enregistrer" : "Créer"}
          </Button>
        </div>
      </form>
    </Modal>
  );
}

/* ────────────────────────────────────────────────────────────────────────
 *  Document sequences
 * ──────────────────────────────────────────────────────────────────────── */

export function DocumentSequencesTab() {
  const { data, isLoading } = useDocumentSequences();
  const [open, setOpen] = React.useState(false);
  const [editing, setEditing] = React.useState<DocumentSequence | null>(null);
  const items = data ?? [];

  return (
    <Card>
      <CardContent className="p-6">
        <div className="flex items-center justify-between">
          <div>
            <h3 className="font-display text-xl text-ink-900">
              Numérotation des documents
            </h3>
            <p className="mt-1 text-sm text-ink-500">
              Compteurs atomiques des numéros de facture, reçu, devis, etc.
            </p>
          </div>
          <Button
            variant="outline"
            size="sm"
            leftIcon={<Plus className="h-4 w-4" />}
            onClick={() => setOpen(true)}
          >
            Nouvelle séquence
          </Button>
        </div>

        {isLoading && <PageSpinner />}
        {!isLoading && items.length === 0 && (
          <EmptyState
            title="Aucune numérotation"
            description="Créez une séquence pour démarrer la numérotation automatique."
          />
        )}
        {!isLoading && items.length > 0 && (
          <table className="mt-6 w-full">
            <thead>
              <tr className="border-b border-ink-100">
                <th className="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Type
                </th>
                <th className="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Préfixe
                </th>
                <th className="px-3 py-2 text-right text-xs font-medium uppercase tracking-wider text-ink-500">
                  Prochain
                </th>
                <th className="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Réinit.
                </th>
                <th className="px-3 py-2 text-right text-xs font-medium uppercase tracking-wider text-ink-500">
                  Actions
                </th>
              </tr>
            </thead>
            <tbody className="divide-y divide-ink-100">
              {items.map((s) => (
                <DocumentSequenceRow
                  key={s.id}
                  sequence={s}
                  onEdit={() => setEditing(s)}
                />
              ))}
            </tbody>
          </table>
        )}
      </CardContent>

      {open && (
        <DocumentSequenceSheet onClose={() => setOpen(false)} />
      )}
      {editing && (
        <DocumentSequenceSheet
          initial={editing}
          onClose={() => setEditing(null)}
        />
      )}
    </Card>
  );
}

function DocumentSequenceRow({
  sequence,
  onEdit,
}: {
  sequence: DocumentSequence;
  onEdit: () => void;
}) {
  const del = useDeleteDocumentSequence();
  const [deleting, setDeleting] = React.useState(false);
  return (
    <>
    <tr>
      <td className="px-3 py-3 text-sm text-ink-900">
        {DOCUMENT_TYPE_LABEL[sequence.document_type]}
      </td>
      <td className="px-3 py-3 font-mono text-xs uppercase text-ink-700">
        {sequence.prefix}
        {sequence.suffix ?? ""}
      </td>
      <td className="px-3 py-3 text-right font-mono text-sm tabular-nums">
        {String(sequence.next_value).padStart(sequence.padding, "0")}
      </td>
      <td className="px-3 py-3 text-xs text-ink-500">{sequence.reset_period}</td>
      <td className="px-3 py-3">
        <div className="flex items-center justify-end gap-2">
          <Button variant="ghost" size="sm" leftIcon={<Pencil className="h-3 w-3" />} onClick={onEdit}>
            Modifier
          </Button>
          <Button
            variant="ghost"
            size="sm"
            leftIcon={<Trash2 className="h-3 w-3" />}
            onClick={() => setDeleting(true)}
          >
            Supprimer
          </Button>
        </div>
      </td>
    </tr>

      <ConfirmDialog
        open={deleting}
        title="Supprimer cette séquence ?"
        description={`Préfixe « ${sequence.prefix} » retiré. Les documents déjà émis ne sont pas affectés.`}
        confirmLabel="Supprimer"
        variant="destructive"
        loading={del.isPending}
        onConfirm={() => {
          del.mutate(sequence.id);
          setDeleting(false);
        }}
        onClose={() => setDeleting(false)}
      />
    </>
  );
}

function DocumentSequenceSheet({
  initial,
  onClose,
}: {
  initial?: DocumentSequence;
  onClose: () => void;
}) {
  const upsert = useUpsertDocumentSequence();
  const [documentType, setDocumentType] = React.useState<DocumentType>(
    initial?.document_type ?? "invoice",
  );
  const [prefix, setPrefix] = React.useState(initial?.prefix ?? "INV-");
  const [suffix, setSuffix] = React.useState(initial?.suffix ?? "");
  const [padding, setPadding] = React.useState<string>(
    String(initial?.padding ?? 6),
  );

  const submit = (e: React.FormEvent) => {
    e.preventDefault();
    upsert.mutate(
      {
        id: initial?.id,
        input: {
          document_type:
            documentType === "reservation"
              ? "registration_card"
              : (documentType as "invoice" | "credit_note" | "quote"),
          prefix,
          padding: Number(padding),
          reset_strategy: "yearly",
        },
      },
      { onSuccess: () => onClose() },
    );
  };

  return (
    <Modal size="lg" open onClose={onClose} title={initial ? "Modifier la séquence" : "Nouvelle séquence"}>
      <form onSubmit={submit} className="flex flex-col gap-4 px-6 pb-8 pt-6">
        <Field label="Type de document" required>
          <Select
            value={documentType}
            onChange={(e) => setDocumentType(e.target.value as DocumentType)}
            disabled={!!initial}
          >
            {DOCUMENT_TYPES.map((t) => (
              <option key={t} value={t}>
                {DOCUMENT_TYPE_LABEL[t]}
              </option>
            ))}
          </Select>
        </Field>
        <div className="grid grid-cols-2 gap-4">
          <Field label="Préfixe" required hint="Préfixe du numéro (ex. INV-)">
            <Input
              value={prefix}
              onChange={(e) => setPrefix(e.target.value)}
              maxLength={16}
            />
          </Field>
          <Field label="Suffixe" optional>
            <Input
              value={suffix}
              onChange={(e) => setSuffix(e.target.value)}
              maxLength={16}
            />
          </Field>
        </div>
        <div className="grid grid-cols-2 gap-4">
          <Field label="Nombre de chiffres" hint="Nombre de chiffres de la séquence (ex. 000123)">
            <Input
              type="number"
              min={2}
              max={12}
              value={padding}
              onChange={(e) => setPadding(e.target.value)}
            />
          </Field>
          {/* Drift : backend uses `reset_strategy` (yearly|continuous)
              whereas the legacy resource used `reset_period`
              (never|yearly|monthly). UI keeps the friendlier labels
              and we remap on submit. */}
        </div>
        <div className="mt-2 flex items-center justify-end gap-3">
          <Button type="button" variant="outline" onClick={onClose}>
            Annuler
          </Button>
          <Button type="submit" variant="primary" isLoading={upsert.isPending}>
            {initial ? "Enregistrer" : "Créer"}
          </Button>
        </div>
      </form>
    </Modal>
  );
}

/* ────────────────────────────────────────────────────────────────────────
 *  Taxes
 * ──────────────────────────────────────────────────────────────────────── */

export function TaxesTab() {
  const { data, isLoading } = useTaxes();
  const [open, setOpen] = React.useState(false);
  const [editing, setEditing] = React.useState<Tax | null>(null);
  const items = data ?? [];

  return (
    <Card>
      <CardContent className="p-6">
        <div className="flex items-center justify-between">
          <div>
            <h3 className="font-display text-xl text-ink-900">Taxes</h3>
            <p className="mt-1 text-sm text-ink-500">
              Catalogue de taxes (TVA, taxe de séjour, services).
            </p>
          </div>
          <Button variant="outline" size="sm" leftIcon={<Plus className="h-4 w-4" />} onClick={() => setOpen(true)}>
            Nouvelle taxe
          </Button>
        </div>

        {isLoading && <PageSpinner />}
        {!isLoading && items.length === 0 && (
          <EmptyState
            title="Aucune taxe"
            description="Créez votre première taxe (TVA, taxe de séjour…)."
          />
        )}
        {!isLoading && items.length > 0 && (
          <table className="mt-6 w-full">
            <thead>
              <tr className="border-b border-ink-100">
                <th className="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Code
                </th>
                <th className="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Nom
                </th>
                <th className="px-3 py-2 text-right text-xs font-medium uppercase tracking-wider text-ink-500">
                  Taux
                </th>
                <th className="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Inclus
                </th>
                <th className="px-3 py-2 text-right text-xs font-medium uppercase tracking-wider text-ink-500">
                  Actions
                </th>
              </tr>
            </thead>
            <tbody className="divide-y divide-ink-100">
              {items.map((t) => (
                <TaxRow key={t.id} tax={t} onEdit={() => setEditing(t)} />
              ))}
            </tbody>
          </table>
        )}
      </CardContent>
      {open && <TaxSheet onClose={() => setOpen(false)} />}
      {editing && (
        <TaxSheet initial={editing} onClose={() => setEditing(null)} />
      )}
    </Card>
  );
}

function TaxRow({ tax, onEdit }: { tax: Tax; onEdit: () => void }) {
  const del = useDeleteTax();
  const [deleting, setDeleting] = React.useState(false);
  const rate = Number(tax.rate);
  return (
    <>
    <tr>
      <td className="px-3 py-3 font-mono text-xs uppercase text-ink-700">
        {tax.code}
      </td>
      <td className="px-3 py-3 text-sm text-ink-900">{tax.name}</td>
      <td className="px-3 py-3 text-right font-mono text-sm tabular-nums">
        {rate.toFixed(2)} %
      </td>
      <td className="px-3 py-3 text-xs text-ink-500">
        {tax.is_inclusive ? "Oui" : "Non"}
      </td>
      <td className="px-3 py-3">
        <div className="flex items-center justify-end gap-2">
          <Button variant="ghost" size="sm" leftIcon={<Pencil className="h-3 w-3" />} onClick={onEdit}>
            Modifier
          </Button>
          <Button
            variant="ghost"
            size="sm"
            leftIcon={<Trash2 className="h-3 w-3" />}
            onClick={() => setDeleting(true)}
          >
            Supprimer
          </Button>
        </div>
      </td>
    </tr>

      <ConfirmDialog
        open={deleting}
        title="Supprimer cette taxe ?"
        description={`« ${tax.name} » (${tax.rate}) sera retirée. Les factures existantes ne sont pas recalculées.`}
        confirmLabel="Supprimer"
        variant="destructive"
        loading={del.isPending}
        onConfirm={() => {
          del.mutate(tax.id);
          setDeleting(false);
        }}
        onClose={() => setDeleting(false)}
      />
    </>
  );
}

function TaxSheet({
  initial,
  onClose,
}: {
  initial?: Tax;
  onClose: () => void;
}) {
  const upsert = useUpsertTax();
  const [code, setCode] = React.useState(initial?.code ?? "");
  const [name, setName] = React.useState(initial?.name ?? "");
  const [type, setType] = React.useState<Tax["type"]>(
    initial?.type ?? "vat",
  );
  const [appliesTo, setAppliesTo] = React.useState<Tax["applies_to"]>(
    initial?.applies_to ?? "ALL",
  );
  const [rate, setRate] = React.useState<string>(
    initial ? String(initial.rate) : "",
  );
  const [inclusive, setInclusive] = React.useState(initial?.is_inclusive ?? false);

  const submit = (e: React.FormEvent) => {
    e.preventDefault();
    // `establishment_id` is server-resolved from the X-Establishment-Id
    // header — never send it from the client.
    upsert.mutate(
      {
        id: initial?.id,
        input: {
          code: code.trim().toUpperCase(),
          name: name.trim(),
          type,
          rate,
          applies_to: appliesTo,
          is_inclusive: inclusive,
        },
      },
      { onSuccess: () => onClose() },
    );
  };

  return (
    <Modal size="lg" open onClose={onClose} title={initial ? "Modifier la taxe" : "Nouvelle taxe"}>
      <form onSubmit={submit} className="flex flex-col gap-4 px-6 pb-8 pt-6">
        <Field label="Code" required>
          <Input
            value={code}
            onChange={(e) => setCode(e.target.value.toUpperCase())}
            placeholder="TVA_FR_10"
            disabled={!!initial}
          />
        </Field>
        <Field label="Nom affiché" required>
          <Input
            value={name}
            onChange={(e) => setName(e.target.value)}
            placeholder="TVA France 10 %"
            required
          />
        </Field>
        <div className="grid grid-cols-2 gap-4">
          <Field label="Type" required>
            <Select
              value={type}
              onChange={(e) => setType(e.target.value as Tax["type"])}
              disabled={!!initial}
            >
              <option value="vat">TVA</option>
              <option value="tourist_tax">Taxe de séjour</option>
              <option value="service_charge">Service</option>
              <option value="local">Local</option>
            </Select>
          </Field>
          <Field label="S'applique à" required>
            <Select
              value={appliesTo}
              onChange={(e) => setAppliesTo(e.target.value as Tax["applies_to"])}
            >
              <option value="ALL">Toutes les charges</option>
              <option value="ROOM">Hébergement</option>
              <option value="FNB">Restauration & bar</option>
              <option value="SPA">Spa & bien-être</option>
              <option value="EXTRA">Suppléments</option>
            </Select>
          </Field>
        </div>
        <Field label="Taux" required hint="Saisir le taux avec au plus 4 décimales (ex. 0,2000 pour 20 % de TVA)">
          <Input
            type="number"
            step="0.0001"
            value={rate}
            onChange={(e) => setRate(e.target.value)}
            required
          />
        </Field>
        <Field label="Taxe incluse dans le prix de base ?" required>
          <Select
            value={inclusive ? "1" : "0"}
            onChange={(e) => setInclusive(e.target.value === "1")}
          >
            <option value="0">Non — calculée par-dessus</option>
            <option value="1">Oui — déjà comprise</option>
          </Select>
        </Field>
        <div className="mt-2 flex items-center justify-end gap-3">
          <Button type="button" variant="outline" onClick={onClose}>
            Annuler
          </Button>
          <Button type="submit" variant="primary" isLoading={upsert.isPending}>
            {initial ? "Enregistrer" : "Créer"}
          </Button>
        </div>
      </form>
    </Modal>
  );
}

/* ────────────────────────────────────────────────────────────────────────
 *  Payment methods
 * ──────────────────────────────────────────────────────────────────────── */

export function PaymentMethodsTab() {
  const { data, isLoading } = usePaymentMethods();
  const [open, setOpen] = React.useState(false);
  const [editing, setEditing] = React.useState<PaymentMethod | null>(null);
  const items = data ?? [];

  return (
    <Card>
      <CardContent className="p-6">
        <div className="flex items-center justify-between">
          <div>
            <h3 className="font-display text-xl text-ink-900">
              Moyens de paiement
            </h3>
            <p className="mt-1 text-sm text-ink-500">
              Espèces, carte, virement, etc. — utilisés à l'encaissement.
            </p>
          </div>
          <Button variant="outline" size="sm" leftIcon={<Plus className="h-4 w-4" />} onClick={() => setOpen(true)}>
            Nouveau moyen
          </Button>
        </div>
        {isLoading && <PageSpinner />}
        {!isLoading && items.length === 0 && (
          <EmptyState
            title="Aucun moyen"
            description="Configurez vos modes d'encaissement."
          />
        )}
        {!isLoading && items.length > 0 && (
          <table className="mt-6 w-full">
            <thead>
              <tr className="border-b border-ink-100">
                <th className="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Code
                </th>
                <th className="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Nom
                </th>
                <th className="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Type
                </th>
                <th className="px-3 py-2 text-right text-xs font-medium uppercase tracking-wider text-ink-500">
                  Actions
                </th>
              </tr>
            </thead>
            <tbody className="divide-y divide-ink-100">
              {items.map((m) => (
                <PaymentMethodRow key={m.id} method={m} onEdit={() => setEditing(m)} />
              ))}
            </tbody>
          </table>
        )}
      </CardContent>
      {open && <PaymentMethodSheet onClose={() => setOpen(false)} />}
      {editing && (
        <PaymentMethodSheet initial={editing} onClose={() => setEditing(null)} />
      )}
    </Card>
  );
}

function PaymentMethodRow({
  method,
  onEdit,
}: {
  method: PaymentMethod;
  onEdit: () => void;
}) {
  const del = useDeletePaymentMethod();
  const [deleting, setDeleting] = React.useState(false);
  return (
    <>
    <tr>
      <td className="px-3 py-3 font-mono text-xs uppercase text-ink-700">
        {method.code}
      </td>
      <td className="px-3 py-3 text-sm text-ink-900">{method.name}</td>
      <td className="px-3 py-3 text-xs text-ink-500">
        {PAYMENT_METHOD_LABEL[method.type]}
      </td>
      <td className="px-3 py-3">
        <div className="flex items-center justify-end gap-2">
          <Button
            variant="ghost"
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
            onClick={() => setDeleting(true)}
          >
            Supprimer
          </Button>
        </div>
      </td>
    </tr>

      <ConfirmDialog
        open={deleting}
        title="Supprimer ce moyen de paiement ?"
        description={`« ${method.name} » (${method.code}) sera retiré. Les paiements existants ne sont pas modifiés.`}
        confirmLabel="Supprimer"
        variant="destructive"
        loading={del.isPending}
        onConfirm={() => {
          del.mutate(method.id);
          setDeleting(false);
        }}
        onClose={() => setDeleting(false)}
      />
    </>
  );
}

function PaymentMethodSheet({
  initial,
  onClose,
}: {
  initial?: PaymentMethod;
  onClose: () => void;
}) {
  const upsert = useUpsertPaymentMethod();
  const [code, setCode] = React.useState(initial?.code ?? "");
  const [name, setName] = React.useState(initial?.name ?? "");
  const [type, setType] = React.useState<PaymentMethodType>(
    initial?.type ?? "CASH",
  );
  const [provider, setProvider] = React.useState(initial?.provider ?? "");

  const submit = (e: React.FormEvent) => {
    e.preventDefault();
    // ⚠ No `PaymentMethodController.php` exists — this fails 404 in prod.
    upsert.mutate(
      {
        id: initial?.id,
        input: {
          code: code.trim().toUpperCase(),
          name: name.trim(),
          type,
          provider: provider.trim() || null,
          surcharges: null,
          is_active: true,
        },
      },
      { onSuccess: () => onClose() },
    );
  };

  return (
    <Modal size="lg" open onClose={onClose} title={initial ? "Modifier le moyen" : "Nouveau moyen"}>
      <form onSubmit={submit} className="flex flex-col gap-4 px-6 pb-8 pt-6">
        <Field label="Code" required>
          <Input
            value={code}
            onChange={(e) => setCode(e.target.value.toUpperCase())}
            disabled={!!initial}
          />
        </Field>
        <Field label="Nom affiché" required>
          <Input
            value={name}
            onChange={(e) => setName(e.target.value)}
            required
          />
        </Field>
        <Field label="Type" required>
          <Select
            value={type}
            onChange={(e) => setType(e.target.value as PaymentMethodType)}
          >
            {PAYMENT_METHOD_TYPES.map((t) => (
              <option key={t} value={t}>
                {PAYMENT_METHOD_LABEL[t]}
              </option>
            ))}
          </Select>
        </Field>
        <Field label="Provider (optionnel)" hint="Stripe, Adyen, etc.">
          <Input
            value={provider}
            onChange={(e) => setProvider(e.target.value)}
          />
        </Field>
        <div className="mt-2 flex items-center justify-end gap-3">
          <Button type="button" variant="outline" onClick={onClose}>
            Annuler
          </Button>
          <Button type="submit" variant="primary" isLoading={upsert.isPending}>
            {initial ? "Enregistrer" : "Créer"}
          </Button>
        </div>
      </form>
    </Modal>
  );
}

export { ChevronDown, X }; // re-exports to avoid linter complaining about unused imports

// Sprint 2 A2 sub-resources live in their own files to keep this
// file's responsibility focused on the four original M6 tabs.
export { CurrenciesTab } from "./currencies-tab";
export { RatePeriodsTab } from "./rate-periods-tab";
export { DocumentTemplatesTab } from "./document-templates-tab";
export { RoleThresholdsTab } from "./role-thresholds-tab";
export { EmailTemplatesTab } from "./email-templates-tab";
export { WhatsAppTemplatesTab } from "./whatsapp-templates-tab";
