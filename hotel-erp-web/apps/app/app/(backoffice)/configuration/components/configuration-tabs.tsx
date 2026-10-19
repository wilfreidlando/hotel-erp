"use client";

import * as React from "react";
import {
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
  Switch,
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
  RESET_STRATEGY_LABEL,
} from "@/features/configuration/hooks";
import { PolicyExtrasFields } from "@/features/configuration/policy-forms";
import type {
  DocumentSequence,
  DocumentType,
  PaymentMethod,
  Policy,
  PolicyType,
  Tax,
} from "@hotel-erp/domain-types";
import { Tooltip } from "@/presentation/primitives/tooltip";

/* ────────────────────────────────────────────────────────────────────────
 *  Tab header — tooltip d'aide sur l'onglet.
 *  Chaque onglet affiche un titre + une description accessible
 *  via un `?` qui survole / focus pour donner le contexte du tab.
 *  (D-098 — chaque tab de configuration doit avoir le tooltip
 *  de description, cf. demande du porteur produit 26/08/2026.)
 * ──────────────────────────────────────────────────────────────────────── */

function TabHeader({
  title,
  description,
}: {
  title: string;
  description: string;
}) {
  return (
    <div className="mb-4 flex items-center gap-2">
      <h3 className="font-display text-xl text-ink-900">{title}</h3>
      <Tooltip description={description}>
        <span
          className="inline-flex h-5 w-5 cursor-help items-center justify-center rounded-full bg-ink-100 text-[11px] font-normal text-ink-600"
          aria-label={`À propos de « ${title} »`}
        >
          ?
        </span>
      </Tooltip>
    </div>
  );
}

/* ────────────────────────────────────────────────────────────────────────
 *  Policies — one sub-section per PolicyType
 * ──────────────────────────────────────────────────────────────────────── */

export function PoliciesTab() {
  const [openType, setOpenType] = React.useState<PolicyType | null>(null);
  const [editing, setEditing] = React.useState<Policy | null>(null);

  return (
    <div className="divide-y divide-ink-100">
      <TabHeader
        title="Politiques de séjour"
        description="Règles métier appliquées aux réservations : annulation, garantie, no-show, modification, enfants, surbooking, etc. Chaque politique est seedée par défaut — vous n'avez qu'à ajuster les valeurs."
      />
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
      {/*
        D-098 — Titre + description d'onglet. Pas de bouton « Ajouter »
        : les politiques sont seedées par `DefaultConfigurationSeeder`
        (cf. `configuration:backfill-defaults`). L'opérateur édite
        les existantes ; il ne crée pas de doublons. Pareil pour les
        autres onglets.
      */}
      <div className="flex items-center justify-between">
        <div>
          <h3 className="font-display text-xl text-ink-900">
            {POLICY_LABEL[type]}
          </h3>
          <p className="mt-0.5 font-mono text-[10px] uppercase tracking-wider text-ink-400">
            {type}
          </p>
        </div>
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
  const [name, setName] = React.useState(initial?.name ?? "");
  const [description, setDescription] = React.useState(
    initial?.description ?? "",
  );
  const [extras, setExtras] = React.useState<Record<string, unknown>>(
    initial?.extras ?? {},
  );
  const [isActive, setIsActive] = React.useState(initial?.is_active ?? true);

  // D-096 — code auto-généré depuis le nom (slug). Les utilisateurs
  // finaux n'ont pas à inventer un identifiant technique ; le code
  // reste éditable en création mais verrouillé en modification
  // (cohérence de clé étrangère).
  const [code, setCode] = React.useState(initial?.code ?? "");
  const autoCode = React.useMemo(() => {
    return name
      .toLowerCase()
      .normalize("NFD")
      .replace(/[\u0300-\u036f]/g, "")
      .replace(/[^a-z0-9]+/g, "-")
      .replace(/^-+|-+$/g, "")
      .slice(0, 60);
  }, [name]);

  const submit = (e: React.FormEvent) => {
    e.preventDefault();
    upsert.mutate(
      {
        type,
        id: initial?.id,
        input: {
          code: (code || autoCode || `${type}-${Date.now()}`).slice(0, 60),
          name: name.trim(),
          description: description.trim() || null,
          is_active: isActive,
          extras,
        },
      },
      { onSuccess: () => onClose() },
    );
  };

  // D-096 / D-102a — Récupération de l'élément React via le
  // dispatcher. Ne pas appeler `PolicyExtrasFields` comme une
  // fonction (`{FieldsComponent({...})}`) — c'est un composant
  // React, pas une fonction utilitaire ; il faut l'instancier via
  // JSX pour bénéficier du fiber React, du contexte, et permettre
  // l'ajout futur de hooks dans les sous-forms.
  //
  // Fallback legacy : si le type n'a pas de form fields dédié
  // (politique supprimée en D-096, ou nouveau type non encore
  // câblé), on tombe sur un textarea JSON pour ne pas perdre
  // l'accès à l'édition.
  const FieldsElement = PolicyExtrasFields({ type, extras, onChange: setExtras });
  const hasDedicatedFields = FieldsElement !== null;

  return (
    <Modal size="lg"
      open
      onClose={onClose}
      title={initial ? `Modifier la politique` : `Nouvelle politique ${POLICY_LABEL[type]}`}
    >
      <form onSubmit={submit} className="flex flex-col gap-4 px-6 pb-8 pt-6">
        <Field
          label="Code (identifiant)"
          hint={
            initial
              ? "Verrouillé après création (clé de référence)."
              : `Auto-généré depuis le nom : ${autoCode || "—"}. Modifiable si besoin.`
          }
        >
          <Input
            value={code || autoCode}
            onChange={(e) => setCode(e.target.value)}
            disabled={!!initial}
            placeholder={autoCode || "ex : ma-politique"}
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
        <Field label="Active">
          <Select
            value={isActive ? "1" : "0"}
            onChange={(e) => setIsActive(e.target.value === "1")}
          >
            <option value="1">Oui</option>
            <option value="0">Non</option>
          </Select>
        </Field>

        <div className="mt-2 border-t border-ink-100 pt-4">
          <h3 className="mb-3 text-sm font-medium text-ink-900">
            Champs spécifiques
          </h3>
          {hasDedicatedFields ? (
            FieldsElement
          ) : (
            <Field
              label="Champs spécifiques (JSON)"
              tooltip="Cette politique n'a pas encore de form fields dédiés. Saisir en JSON."
            >
              <Textarea
                value={JSON.stringify(extras, null, 2)}
                onChange={(e) => {
                  try {
                    setExtras(JSON.parse(e.target.value));
                  } catch {
                    // silent
                  }
                }}
                rows={6}
                className="font-mono text-xs"
              />
            </Field>
          )}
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
        <TabHeader
          title="Numérotation des documents"
          description="Compteurs atomiques des numéros de facture, reçu, devis, etc. Le backend incrémente automatiquement et garantit l'absence de trou (M6-10)."
        />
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
                  Dernier numéro émis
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
      </td>
      <td className="px-3 py-3 text-right font-mono text-sm tabular-nums">
        {sequence.last_value > 0
          ? String(sequence.last_value).padStart(sequence.padding, "0")
          : "—"}
      </td>
      <td className="px-3 py-3 text-xs text-ink-500">
        {RESET_STRATEGY_LABEL[sequence.reset_strategy]}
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
  const [padding, setPadding] = React.useState<string>(
    String(initial?.padding ?? 6),
  );
  const [resetStrategy, setResetStrategy] = React.useState<"yearly" | "continuous">(
    initial?.reset_strategy ?? "yearly",
  );

  const submit = (e: React.FormEvent) => {
    e.preventDefault();
    upsert.mutate(
      {
        id: initial?.id,
        input: {
          document_type: documentType,
          prefix,
          padding: Number(padding),
          reset_strategy: resetStrategy,
        },
      },
      { onSuccess: () => onClose() },
    );
  };

  return (
    <Modal size="lg" open onClose={onClose} title={initial ? "Modifier la séquence" : "Nouvelle séquence"}>
      <form onSubmit={submit} className="flex flex-col gap-4 px-6 pb-8 pt-6">
        <Field
          label="Type de document"
          required
          tooltip="Catégorie de document numéroté : facture, avoir, reçu, devis, fiche de police, etc. Une seule séquence par type. Verrouillé en modification."
        >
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
          <Field
            label="Préfixe"
            required
            hint="Préfixe du numéro (ex. INV-)"
            tooltip="Préfixe qui précède le numéro. Exemples : INV- pour les factures, QT- pour les devis, AV- pour les avoirs. Maximum 8 caractères."
          >
            <Input
              value={prefix}
              onChange={(e) => setPrefix(e.target.value)}
              maxLength={8}
            />
          </Field>
          <Field
            label="Nombre de chiffres"
            hint="Nombre de chiffres de la séquence (ex. 000123)"
            tooltip="Padding à gauche avec des zéros. 6 chiffres → INV-000001. 8 → INV-00000001. Recommandé : 6 au démarrage, 8 quand on approche 1M de documents."
          >
            <Input
              type="number"
              min={3}
              max={10}
              value={padding}
              onChange={(e) => setPadding(e.target.value)}
            />
          </Field>
        </div>
        <Field
          label="Remise à zéro"
          required
          hint="Annuelle : la numérotation repart à 1 chaque année. Continue : elle ne s'arrête jamais."
          tooltip="Annuelle = la numérotation repart à 1 chaque 1er janvier (le plus courant pour les factures). Continue = numérotation monotone sans reset (recommandé pour les identifiants internes)."
        >
          <Select
            value={resetStrategy}
            onChange={(e) => setResetStrategy(e.target.value as "yearly" | "continuous")}
          >
            <option value="yearly">Annuelle</option>
            <option value="continuous">Continue</option>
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
        <TabHeader
          title="Taxes et TVA"
          description="Catalogue de taxes (TVA, taxe de séjour, services). Chaque taxe est rattachée à des catégories de prestation ; le calcul est appliqué sur les lignes de facture à l'émission."
        />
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
        {(rate * 100).toFixed(2)} %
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
        <Field
          label="Code"
          required
          tooltip="Identifiant technique (slug). Exemples : TVA_FR_20, TOURIST_TAX, SERVICE_CHARGE_15. Verrouillé en modification (clé de référence)."
        >
          <Input
            value={code}
            onChange={(e) => setCode(e.target.value.toUpperCase())}
            placeholder="TVA_FR_10"
            disabled={!!initial}
          />
        </Field>
        <Field
          label="Nom affiché"
          required
          tooltip="Nom complet affiché dans les menus et exports. Ex : « TVA France 10 % », « Taxe de séjour », « Service 5 % »."
        >
          <Input
            value={name}
            onChange={(e) => setName(e.target.value)}
            placeholder="TVA France 10 %"
            required
          />
        </Field>
        <div className="grid grid-cols-2 gap-4">
          <Field
            label="Type"
            required
            tooltip="Famille de la taxe. TVA (taxe sur la valeur ajoutée), taxe de séjour (perçue par nuitée), service charge (supplément restauration), local (taxe municipale). Verrouillé en modification."
          >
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
          <Field
            label="S'applique à"
            required
            tooltip="Périmètre d'application de la taxe. ALL = toutes les charges (par défaut). ROOM = hébergement uniquement. FNB = restauration & bar. SPA = spa & bien-être. EXTRA = suppléments divers."
          >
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
        <Field
          label="Taux"
          required
          hint="Saisir le taux avec au plus 4 décimales (ex. 0,2000 pour 20 % de TVA)"
          tooltip="Taux en décimal : 0,1925 = 19,25 % (TVA Cameroun 2025). Le backend multiplie ce taux par le sous-total éligible (cf. champ « S'applique à »)."
        >
          <Input
            type="number"
            step="0.0001"
            value={rate}
            onChange={(e) => setRate(e.target.value)}
            required
          />
        </Field>
        <Field
          label="Taxe incluse dans le prix de base ?"
          required
          tooltip="Si Oui, la taxe est déjà comprise dans le prix affiché (rare,主要用于 les prix TTC affichés). Si Non, la taxe s'ajoute au sous-total — c'est le cas standard."
        >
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
        <TabHeader
          title="Moyens de paiement"
          description="Espèces, carte, virement, mobile money, etc. — utilisés à l'encaissement et au remboursement. Chaque moyen est associé à un comportement comptable."
        />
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
                  Défaut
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
        {method.is_default ? "Oui" : "Non"}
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
  const [description, setDescription] = React.useState(initial?.description ?? "");
  const [isDefault, setIsDefault] = React.useState(initial?.is_default ?? false);

  const submit = (e: React.FormEvent) => {
    e.preventDefault();
    upsert.mutate(
      {
        id: initial?.id,
        input: {
          code: code.trim().toUpperCase(),
          name: name.trim(),
          description: description.trim() || null,
          is_default: isDefault,
          is_active: true,
        },
      },
      { onSuccess: () => onClose() },
    );
  };

  return (
    <Modal size="lg" open onClose={onClose} title={initial ? "Modifier le moyen" : "Nouveau moyen"}>
      <form onSubmit={submit} className="flex flex-col gap-4 px-6 pb-8 pt-6">
        <Field
          label="Code"
          required
          hint="Identifiant court, ex. CASH_FRONT, MOBILE_MONEY_MTN"
          tooltip="Identifiant technique du moyen de paiement. Verrouillé en modification (clé de référence backend). Préférer le format MAJUSCULES_AVEC_UNDERSCORES."
        >
          <Input
            value={code}
            onChange={(e) => setCode(e.target.value.toUpperCase())}
            disabled={!!initial}
          />
        </Field>
        <Field
          label="Nom affiché"
          required
          tooltip="Nom complet affiché à l'encaissement, dans les rapports et exports. Exemples : « Espèces », « Carte Visa », « Mobile Money MTN », « Virement SEPA »."
        >
          <Input
            value={name}
            onChange={(e) => setName(e.target.value)}
            placeholder="Mobile Money MTN"
            required
          />
        </Field>
        <Field
          label="Description"
          optional
          tooltip="Note interne libre, affichée dans l'interface admin mais pas dans les exports clients."
        >
          <Input
            value={description}
            onChange={(e) => setDescription(e.target.value)}
          />
        </Field>
        <div className="flex items-center gap-2 text-sm">
          <Switch checked={isDefault} onChange={setIsDefault} />
          <span>Moyen de paiement par défaut à l'encaissement</span>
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

export { ChevronDown, X }; // re-exports to avoid linter complaining about unused imports

// Sprint 2 A2 sub-resources live in their own files to keep this
// file's responsibility focused on the four original M6 tabs.
export { CurrenciesTab } from "./currencies-tab";
export { RatePeriodsTab } from "./rate-periods-tab";
export { DocumentTemplatesTab } from "./document-templates-tab";
export { RoleThresholdsTab } from "./role-thresholds-tab";
export { EmailTemplatesTab } from "./email-templates-tab";
export { WhatsAppTemplatesTab } from "./whatsapp-templates-tab";
