"use client";

/**
 * Chantier 29 — M6-É14.
 *
 * `SmsTemplateController` porte un CRUD complet côté backend
 * (hotfix Sprint HF1ter CONF-T8) — jamais exposé côté écran, malgré
 * un commentaire affirmant que « les modèles SMS ont été retirés
 * (aucune passerelle externe configurée) ». Faux : l'authoring d'un
 * gabarit SMS ne dépend d'aucune passerelle, seul l'envoi réel en
 * dépendrait (WhatsApp, lui, reste légitimement différé — voir
 * `whatsapp-templates-tab.tsx`).
 *
 * Calqué sur `email-templates-tab.tsx`, en plus simple (pas de
 * corps HTML, pas d'expéditeur — un SMS n'a ni sujet ni en-tête).
 */

import * as React from "react";
import { Plus, Trash2, Pencil, X, MessageSquare } from "lucide-react";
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
  useSmsTemplateList,
  useUpsertSmsTemplate,
  useDeleteSmsTemplate,
} from "@/features/configuration/hooks";
import type { SmsTemplate } from "@hotel-erp/domain-types";
import { friendlyApiMessage } from "@/presentation/use-api-error";

const LANGUAGES = [
  { code: "fr", label: "Français" },
  { code: "en", label: "English" },
];

const COMMON_TRIGGERS = [
  "booking.confirmed",
  "booking.cancelled",
  "checkin.welcome",
  "checkout.invoice",
  "payment.received",
];

const SMS_STATUS_LABEL: Record<SmsTemplate["status"], string> = {
  draft: "Brouillon",
  active: "Actif",
  archived: "Archivé",
};

// Limite serveur : `SmsTemplate::MAX_LENGTH * 4` caractères (marge
// pour les variables {{ }} avant substitution).
const SMS_CONTENT_HINT_LENGTH = 160;

export function SmsTemplatesTab() {
  const { data, isLoading, error } = useSmsTemplateList();
  const del = useDeleteSmsTemplate();
  const [editing, setEditing] = React.useState<SmsTemplate | null>(null);
  const [open, setOpen] = React.useState(false);
  const [deleting, setDeleting] = React.useState<SmsTemplate | null>(null);
  const items = data?.data ?? [];

  return (
    <Card>
      <CardContent className="p-6">
        <div className="flex items-center justify-between">
          <div>
            <h3 className="font-display text-xl text-ink-900">
              Modèles SMS
            </h3>
            <p className="mt-1 text-sm text-ink-500">
              Communication transactionnelle courte (confirmations,
              rappels). L'envoi effectif dépend de la passerelle SMS
              retenue.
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
            icon={<MessageSquare className="h-6 w-6" />}
            title="Aucun modèle"
            description="Aucun modèle SMS n'est configuré."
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
                  <td className="px-3 py-3">
                    {t.is_default && (
                      <Badge variant="gold" className="mr-1">
                        Défaut
                      </Badge>
                    )}
                    <Badge variant={t.status === "active" ? "success" : "muted"}>
                      {SMS_STATUS_LABEL[t.status]}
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

      <SmsTemplateSheet open={open} editing={editing} onClose={() => setOpen(false)} />

      <ConfirmDialog
        open={!!deleting}
        title="Supprimer ce modèle SMS ?"
        description={`« ${deleting?.name ?? ""} » sera retiré. Les SMS déjà envoyés ne sont pas affectés.`}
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

function SmsTemplateSheet({
  open,
  editing,
  onClose,
}: {
  open: boolean;
  editing: SmsTemplate | null;
  onClose: () => void;
}) {
  const upsert = useUpsertSmsTemplate();
  const [name, setName] = React.useState("");
  const [trigger, setTrigger] = React.useState("booking.confirmed");
  const [content, setContent] = React.useState("");
  const [language, setLanguage] = React.useState("fr");
  const [isDefault, setIsDefault] = React.useState(false);

  React.useEffect(() => {
    if (open) {
      setName(editing?.name ?? "");
      setTrigger(editing?.trigger ?? "booking.confirmed");
      setContent(editing?.content ?? "");
      setLanguage(editing?.language ?? "fr");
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
          content: content.trim(),
          language: language.trim().toLowerCase(),
          is_default: isDefault,
        },
      },
      { onSuccess: onClose },
    );
  };

  if (!open) return null;

  return (
    <Modal
      size="lg"
      open
      onClose={onClose}
      title={editing ? `Modèle ${editing.name}` : "Nouveau modèle SMS"}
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
              list="common-sms-triggers"
            />
            <datalist id="common-sms-triggers">
              {COMMON_TRIGGERS.map((t) => (
                <option key={t} value={t} />
              ))}
            </datalist>
          </Field>
        </div>
        <Field label="Langue" required>
          <Select value={language} onChange={(e) => setLanguage(e.target.value)}>
            {LANGUAGES.map((l) => (
              <option key={l.code} value={l.code}>
                {l.label}
              </option>
            ))}
          </Select>
        </Field>
        <Field
          label="Contenu"
          required
          hint={`Variables : {{ guest.first_name }}, {{ reservation.reference }}. Un SMS tient sur ${SMS_CONTENT_HINT_LENGTH} caractères — au-delà, il est facturé en plusieurs segments.`}
        >
          <Textarea
            value={content}
            onChange={(e) => setContent(e.target.value)}
            rows={4}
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
