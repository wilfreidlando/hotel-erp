"use client";

import * as React from "react";
import { Plus, Trash2, Pencil, X, Mail, AlertTriangle } from "lucide-react";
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
import {
  useEmailTemplateList,
  useUpsertEmailTemplate,
  useDeleteEmailTemplate,
} from "@/features/configuration/hooks";
import type { EmailTemplate } from "@hotel-erp/domain-types";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { TEMPLATE_STATUS_LABELS } from "@/presentation/status/status-labels";

const LANGUAGES = [
  { code: "fr", label: "Français" },
  { code: "en", label: "English" },
  { code: "es", label: "Español" },
  { code: "de", label: "Deutsch" },
  { code: "it", label: "Italiano" },
  { code: "pt", label: "Português" },
];

const COMMON_TRIGGERS = [
  "booking.confirmed",
  "booking.cancelled",
  "booking.modified",
  "checkin.welcome",
  "checkout.invoice",
  "payment.received",
  "invoice.overdue",
  "maintenance.opened",
  "maintenance.closed",
  "review.request",
];

export function EmailTemplatesTab() {
  const { data, isLoading, error } = useEmailTemplateList();
  const del = useDeleteEmailTemplate();
  const [editing, setEditing] = React.useState<EmailTemplate | null>(null);
  const [open, setOpen] = React.useState(false);
  const [deleting, setDeleting] = React.useState<EmailTemplate | null>(null);
  const items = data?.data ?? [];

  return (
    <Card>
      <CardContent className="p-6">
        <div className="flex items-center justify-between">
          <div>
            <h3 className="font-display text-xl text-ink-900">
              Modèles email
            </h3>
            <p className="mt-1 text-sm text-ink-500">
              Communication transactionnelle (confirmations, factures,
              relances). L'envoi effectif se fait via l'intégration
              email (cf. Module 5).
            </p>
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
            icon={<Mail className="h-6 w-6" />}
            title="Aucun modèle"
            description="Aucun modèle email n'est configuré."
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
                  Trigger
                </th>
                <th className="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Langue
                </th>
                <th className="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Sujet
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
                  <td className="px-3 py-3 font-mono text-xs text-ink-500">
                    {t.trigger}
                  </td>
                  <td className="px-3 py-3 font-mono text-xs uppercase text-ink-500">
                    {t.language}
                  </td>
                  <td className="px-3 py-3 text-sm text-ink-700">
                    {t.subject}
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

      <EmailTemplateSheet
        open={open}
        editing={editing}
        onClose={() => setOpen(false)}
      />

      <ConfirmDialog
        open={!!deleting}
        title="Supprimer ce modèle d'e-mail ?"
        description={`« ${deleting?.name ?? ""} » sera retiré. Les e-mails déjà envoyés ne sont pas affectés.`}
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

function EmailTemplateSheet({
  open,
  editing,
  onClose,
}: {
  open: boolean;
  editing: EmailTemplate | null;
  onClose: () => void;
}) {
  const upsert = useUpsertEmailTemplate();
  const [name, setName] = React.useState("");
  const [trigger, setTrigger] = React.useState("booking.confirmed");
  const [subject, setSubject] = React.useState("");
  const [bodyText, setBodyText] = React.useState("");
  const [bodyHtml, setBodyHtml] = React.useState("");
  const [language, setLanguage] = React.useState("fr");
  const [fromName, setFromName] = React.useState("");
  const [fromAddress, setFromAddress] = React.useState("");
  const [replyTo, setReplyTo] = React.useState("");
  const [isDefault, setIsDefault] = React.useState(false);

  React.useEffect(() => {
    if (open) {
      setName(editing?.name ?? "");
      setTrigger(editing?.trigger ?? "booking.confirmed");
      setSubject(editing?.subject ?? "");
      setBodyText(editing?.body_text ?? "");
      setBodyHtml(editing?.body_html ?? "");
      setLanguage(editing?.language ?? "fr");
      setFromName(editing?.from_name ?? "");
      setFromAddress(editing?.from_address ?? "");
      setReplyTo(editing?.reply_to ?? "");
      setIsDefault(editing?.is_default ?? false);
    }
  }, [open, editing]);

  const submit = (e: React.FormEvent) => {
    e.preventDefault();
    upsert.mutate(
      {
        id: editing?.id,
        input: {
          name: name.trim(),
          trigger: trigger.trim(),
          subject: subject.trim(),
          body_text: bodyText || null,
          body_html: bodyHtml || null,
          language: language.trim().toLowerCase(),
          from_name: fromName.trim() || null,
          from_address: fromAddress.trim() || null,
          reply_to: replyTo.trim() || null,
          is_default: isDefault,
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
      title={editing ? `Modèle ${editing.name}` : "Nouveau modèle email"}
    >
      <form onSubmit={submit} className="flex flex-col gap-4 px-6 pb-8 pt-6">
        <div className="grid grid-cols-2 gap-4">
          <Field label="Nom" required>
            <Input
              value={name}
              onChange={(e) => setName(e.target.value)}
              placeholder="Confirmation de réservation"
            />
          </Field>
          <Field label="Trigger (événement)" required>
            <Input
              value={trigger}
              onChange={(e) => setTrigger(e.target.value)}
              list="common-triggers"
            />
            <datalist id="common-triggers">
              {COMMON_TRIGGERS.map((t) => (
                <option key={t} value={t} />
              ))}
            </datalist>
          </Field>
        </div>
        <div className="grid grid-cols-3 gap-4">
          <Field label="Langue" required>
            <Select
              value={language}
              onChange={(e) => setLanguage(e.target.value)}
            >
              {LANGUAGES.map((l) => (
                <option key={l.code} value={l.code}>
                  {l.label}
                </option>
              ))}
            </Select>
          </Field>
          <Field label="De (nom)" optional>
            <Input
              value={fromName}
              onChange={(e) => setFromName(e.target.value)}
              placeholder="Maison Hôtel"
            />
          </Field>
          <Field label="De (adresse)" optional>
            <Input
              type="email"
              value={fromAddress}
              onChange={(e) => setFromAddress(e.target.value)}
              placeholder="contact@hotel.example"
            />
          </Field>
        </div>
        <Field label="Sujet" required>
          <Input
            value={subject}
            onChange={(e) => setSubject(e.target.value)}
            placeholder="Votre réservation #{{ reservation.reference }} est confirmée"
          />
        </Field>
        <Field
          label="Corps (texte brut)"
          required
          hint="Variables : {{ guest.first_name }}, {{ reservation.reference }}, {{ invoice.total }}."
        >
          <Textarea
            value={bodyText}
            onChange={(e) => setBodyText(e.target.value)}
            rows={6}
            className="font-mono text-xs"
          />
        </Field>
        <Field label="Corps (HTML)" optional hint="Si rempli, prioritaire sur le texte brut.">
          <Textarea
            value={bodyHtml}
            onChange={(e) => setBodyHtml(e.target.value)}
            rows={6}
            className="font-mono text-xs"
          />
        </Field>
        <Field label="Répondre à" optional>
          <Input
            type="email"
            value={replyTo}
            onChange={(e) => setReplyTo(e.target.value)}
            placeholder="reservations@hotel.example"
          />
        </Field>
        <div className="flex items-center gap-2 text-sm">
          <Switch checked={isDefault} onChange={setIsDefault} />
          <span>Désigner ce modèle comme défaut pour ce trigger+langue</span>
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
