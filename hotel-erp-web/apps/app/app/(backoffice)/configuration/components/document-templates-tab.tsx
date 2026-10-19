"use client";

import * as React from "react";
import {
  Plus,
  Trash2,
  Pencil,
  X,
  FileText,
} from "lucide-react";
import {
  Button,
  Input,
  Select,
  Textarea,
  Card,
  CardContent,
  Badge,
  PageSpinner,
  EmptyState,
  Modal,
  Field,
  Switch,
  PageError,
  ConfirmDialog,
} from "@/presentation/primitives";
import { Tooltip } from "@/presentation/primitives/tooltip";
import {
  useDocumentTemplateList,
  useUpsertDocumentTemplate,
  useDeleteDocumentTemplate,
  DOCUMENT_TYPE_LABEL,
} from "@/features/configuration/hooks";
import type { DocumentTemplate, DocumentTemplateFormat, DocumentType } from "@hotel-erp/domain-types";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { TEMPLATE_STATUS_LABELS } from "@/presentation/status/status-labels";

const FORMATS: DocumentTemplateFormat[] = ["html", "markdown", "blade"];

const FORMAT_LABEL: Record<DocumentTemplateFormat, string> = {
  html: "HTML",
  markdown: "Markdown",
  blade: "Blade (Laravel)",
};

export function DocumentTemplatesTab() {
  const { data, isLoading, error } = useDocumentTemplateList();
  const del = useDeleteDocumentTemplate();
  const [editing, setEditing] = React.useState<DocumentTemplate | null>(null);
  const [open, setOpen] = React.useState(false);
  const [deleting, setDeleting] = React.useState<DocumentTemplate | null>(null);

  const items = data?.data ?? [];

  return (
    <Card>
      <CardContent className="p-6">
        <div className="mb-4 flex items-center justify-between">
          <div className="flex items-center gap-2">
            <h3 className="font-display text-xl text-ink-900">
              Modèles de documents
            </h3>
            <Tooltip description="Factures, contrats, fiches de police… Chaque modèle peut être décliné par langue. Le rendu Markdown/Blade est inséré dans le PDF généré par le back-end (cf. M6-11).">
              <span
                className="inline-flex h-5 w-5 cursor-help items-center justify-center rounded-full bg-ink-100 text-[11px] font-normal text-ink-600"
                aria-label="À propos de « Modèles de documents »"
              >
                ?
              </span>
            </Tooltip>
          </div>
          <Button
            variant="outline"
            size="sm"
            leftIcon={<Plus className="h-4 w-4" />}
            onClick={() => {
              setEditing(null);
              setOpen(true);
            }}
          >
            Nouveau modèle
          </Button>
        </div>

        {isLoading && <PageSpinner />}
        {error && (
          <PageError kind="load" description={friendlyApiMessage(error)} />
        )}
        {!isLoading && items.length === 0 && (
          <EmptyState
            icon={<FileText className="h-6 w-6" />}
            title="Aucun modèle"
            description="Créez votre premier modèle de facture ou contrat."
          />
        )}
        {!isLoading && items.length > 0 && (
          <table className="mt-6 w-full">
            <thead>
              <tr className="border-b border-ink-100">
                <th className="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Nom
                </th>
                <th className="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Type / Langue
                </th>
                <th className="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Format
                </th>
                <th className="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Statut
                </th>
                <th className="px-3 py-2 text-right text-xs font-medium uppercase tracking-wider text-ink-500">
                  Actions
                </th>
              </tr>
            </thead>
            <tbody className="divide-y divide-ink-100">
              {items.map((t) => (
                <tr key={t.id}>
                  <td className="px-3 py-3 text-sm text-ink-900">{t.name}</td>
                  <td className="px-3 py-3">
                    <Badge variant="muted">{DOCUMENT_TYPE_LABEL[t.type as DocumentType] ?? t.type}</Badge>
                    <span className="ml-2 font-mono text-xs uppercase text-ink-500">
                      {t.language}
                    </span>
                  </td>
                  <td className="px-3 py-3 text-sm text-ink-700">
                    {FORMAT_LABEL[t.format]}
                  </td>
                  <td className="px-3 py-3">
                    {t.is_default && (
                      <Badge variant="gold" className="mr-1">
                        Défaut
                      </Badge>
                    )}
                    <Badge variant={t.status === "active" ? "success" : "muted"}>
                      {TEMPLATE_STATUS_LABELS[t.status] ?? t.status}
                    </Badge>
                  </td>
                  <td className="px-3 py-3">
                    <div className="flex items-center justify-end gap-2">
                      <Button
                        variant="ghost"
                        size="sm"
                        leftIcon={<Pencil className="h-3 w-3" />}
                        onClick={() => {
                          setEditing(t);
                          setOpen(true);
                        }}
                      >
                        Modifier
                      </Button>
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

      <DocumentTemplateSheet
        open={open}
        editing={editing}
        onClose={() => setOpen(false)}
      />

      <ConfirmDialog
        open={!!deleting}
        title="Supprimer ce modèle de document ?"
        description={`« ${deleting?.name ?? ""} » sera retiré. Les documents déjà générés ne sont pas affectés.`}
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

function DocumentTemplateSheet({
  open,
  editing,
  onClose,
}: {
  open: boolean;
  editing: DocumentTemplate | null;
  onClose: () => void;
}) {
  const upsert = useUpsertDocumentTemplate();
  const [name, setName] = React.useState("");
  const [type, setType] = React.useState("invoice");
  const [language, setLanguage] = React.useState("fr");
  const [format, setFormat] = React.useState<DocumentTemplateFormat>("html");
  const [isDefault, setIsDefault] = React.useState(false);
  const [content, setContent] = React.useState("");

  React.useEffect(() => {
    if (open) {
      setName(editing?.name ?? "");
      setType(editing?.type ?? "invoice");
      setLanguage(editing?.language ?? "fr");
      setFormat(editing?.format ?? "html");
      setIsDefault(editing?.is_default ?? false);
      setContent(editing?.content ?? "");
    }
  }, [open, editing]);

  const submit = (e: React.FormEvent) => {
    e.preventDefault();
    upsert.mutate(
      {
        id: editing?.id,
        input: {
          name: name.trim(),
          type: type.trim().toLowerCase(),
          language: language.trim().toLowerCase(),
          format,
          is_default: isDefault,
          content,
        },
      },
      { onSuccess: onClose },
    );
  };

  if (!open) return null;

  return (
    <Modal size="lg"
      open
      onClose={onClose}
      title={editing ? `Modèle ${editing.name}` : "Nouveau modèle"}
    >
      <form onSubmit={submit} className="flex flex-col gap-4 px-6 pb-8 pt-6">
        <div className="grid grid-cols-2 gap-4">
          <Field label="Nom" required>
            <Input
              value={name}
              onChange={(e) => setName(e.target.value)}
              placeholder="Facture standard FR"
            />
          </Field>
          <Field label="Type de document" required>
            <Select
              value={type}
              onChange={(e) => setType(e.target.value)}
            >
              <option value="invoice">Facture</option>
              <option value="credit_note">Avoir</option>
              <option value="quote">Devis</option>
              <option value="contract">Contrat</option>
              <option value="registration_card">Fiche de police</option>
            </Select>
          </Field>
        </div>
        <div className="grid grid-cols-2 gap-4">
          <Field label="Langue" required>
            <Select
              value={language}
              onChange={(e) => setLanguage(e.target.value)}
            >
              <option value="fr">Français</option>
              <option value="en">English</option>
              <option value="es">Español</option>
              <option value="de">Deutsch</option>
              <option value="it">Italiano</option>
              <option value="pt">Português</option>
            </Select>
          </Field>
          <Field label="Format" required>
            <Select
              value={format}
              onChange={(e) => setFormat(e.target.value as DocumentTemplateFormat)}
            >
              {FORMATS.map((f) => (
                <option key={f} value={f}>
                  {FORMAT_LABEL[f]}
                </option>
              ))}
            </Select>
          </Field>
        </div>
        <Field label="Contenu" required hint="Variables : {{ guest.first_name }}, {{ reservation.reference }}, {{ invoice.total }}.">
          <Textarea
            value={content}
            onChange={(e) => setContent(e.target.value)}
            rows={10}
            className="font-mono text-xs"
          />
        </Field>
        <div className="flex items-center gap-2 text-sm">
          <Switch checked={isDefault} onChange={setIsDefault} />
          <span>Désigner ce modèle comme défaut pour ce type+langue</span>
        </div>
        <div className="mt-2 flex items-center justify-end gap-3">
          <Button
            type="button"
            variant="outline"
            leftIcon={<X className="h-4 w-4" />}
            onClick={onClose}
          >
            Annuler
          </Button>
          <Button type="submit" variant="primary" isLoading={upsert.isPending}>
            {editing ? "Enregistrer" : "Créer"}
          </Button>
        </div>
      </form>
    </Modal>
  );
}
