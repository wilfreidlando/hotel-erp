"use client";

import * as React from "react";
import {
  Plus,
  Trash2,
  Pencil,
  X,
  MessageCircle,
  AlertTriangle,
  RefreshCw,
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
} from "@/presentation/primitives";
import { createApiClient } from "@hotel-erp/auth";
import { useSessionContext } from "@/application/session/session-provider";
import { useToast } from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { WHATSAPP_TEMPLATE_STATUS_LABELS } from "@/presentation/status/status-labels";
import type {
  CreateWhatsAppTemplateInput,
  UpdateWhatsAppTemplateInput,
  WhatsAppTemplate,
} from "@hotel-erp/api-client";

const CATEGORIES = ["marketing", "utility", "authentication"] as const;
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
  "checkin.welcome",
  "checkout.review",
  "payment.received",
  "invoice.overdue",
  "review.request",
];

/**
 * Module 6 — WhatsApp templates (Sprint 3 stub).
 *
 * The backend `/whatsapp-templates` endpoints are not yet wired
 * (WhatsApp Business API integration pending). The api-client methods
 * throw `BackendEndpointNotImplementedError` on every call, so this
 * UI shows a clear "intégration à venir" message and **does not**
 * attempt to load data from the network.
 *
 * The form structure mirrors what the real backend will accept so
 * once the gateway is wired, no UX rework is needed.
 */
export function WhatsAppTemplatesTab() {
  const { session } = useSessionContext();
  const [editing, setEditing] = React.useState<WhatsAppTemplate | null>(null);
  const [open, setOpen] = React.useState(false);
  const [items] = React.useState<WhatsAppTemplate[]>([]);
  const [error] = React.useState<string | null>(null);

  // Attempting to load from backend will throw
  // `BackendEndpointNotImplementedError` until the gateway is wired.
  // We don't call `useQuery` here on purpose — we surface the gap
  // directly in the UI so the operator understands why the table is
  // empty.
  const backendWired = false;

  return (
    <Card>
      <CardContent className="p-6">
        <div className="flex items-center justify-between">
          <div>
            <h3 className="font-display text-xl text-ink-900">
              Modèles WhatsApp
            </h3>
            <p className="mt-1 text-sm text-ink-500">
              Templates enregistrés auprès de Meta WhatsApp Business
              Manager. L'envoi effectif passe par le gateway WhatsApp
              Business (sprint d'intégration futur).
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
            disabled={!backendWired}
          >
            Nouveau modèle
          </Button>
        </div>

        {!backendWired && (
          <div className="mt-5 flex items-start gap-3 rounded-md border border-amber-200 bg-amber-50/50 p-4 text-amber-900">
            <AlertTriangle className="mt-0.5 h-5 w-5 shrink-0" />
            <div>
              <p className="text-sm font-medium">
                Intégration WhatsApp Business API en attente
              </p>
              <p className="mt-1 text-xs leading-relaxed">
                Le catalogue local de modèles sera affiché ici dès que
                l'intégration au WhatsApp Business Manager sera
                branchée côté backend. La structure du formulaire
                ci-dessous est déjà alignée sur le contrat qui sera
                exposé.
              </p>
            </div>
          </div>
        )}

        {error && (
          <p className="mt-3 text-xs text-ruby-600" role="alert">
            {error}
          </p>
        )}

        <EmptyState
          className="mt-4"
          icon={<MessageCircle className="h-6 w-6" />}
          title={backendWired ? "Aucun modèle" : "Catalogue non chargé"}
          description={
            backendWired
              ? "Aucun modèle WhatsApp n'a été créé."
              : "Connecter le gateway WhatsApp Business pour peupler ce catalogue."
          }
        />

        {items.length > 0 && (
          <table className="mt-6 w-full">
            <thead>
              <tr className="border-b border-ink-100">
                <th className="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Nom
                </th>
                <th className="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Template name
                </th>
                <th className="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Langue / Catégorie
                </th>
                <th className="px-3 py-2 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Statut Meta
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
                    {t.template_name}
                  </td>
                  <td className="px-3 py-3 text-sm text-ink-700">
                    {t.language.toUpperCase()} · {t.category}
                  </td>
                  <td className="px-3 py-3">
                    <Badge variant="muted">{WHATSAPP_TEMPLATE_STATUS_LABELS[t.status] ?? t.status}</Badge>
                  </td>
                  <td className="px-3 py-3 text-right">
                    <div className="flex items-center justify-end gap-2">
                      <Button
                        variant="ghost"
                        size="sm"
                        leftIcon={<RefreshCw className="h-3 w-3" />}
                      >
                        Sync Meta
                      </Button>
                      <Button
                        variant="ghost"
                        size="sm"
                        leftIcon={<Pencil className="h-3 w-3" />}
                      >
                        Modifier
                      </Button>
                      <Button
                        variant="ghost"
                        size="sm"
                        leftIcon={<Trash2 className="h-3 w-3" />}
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

      <WhatsAppSheet
        open={open}
        editing={editing}
        onClose={() => setOpen(false)}
      />
    </Card>
  );
}

function WhatsAppSheet({
  open,
  editing,
  onClose,
}: {
  open: boolean;
  editing: WhatsAppTemplate | null;
  onClose: () => void;
}) {
  const { session } = useSessionContext();
  const toast = useToast();
  const [name, setName] = React.useState("");
  const [trigger, setTrigger] = React.useState("booking.confirmed");
  const [templateName, setTemplateName] = React.useState("");
  const [language, setLanguage] = React.useState("fr");
  const [category, setCategory] = React.useState<typeof CATEGORIES[number]>("utility");
  const [body, setBody] = React.useState("");
  const [isActive, setIsActive] = React.useState(true);
  const [submitting, setSubmitting] = React.useState(false);

  React.useEffect(() => {
    if (open) {
      setName(editing?.name ?? "");
      setTrigger(editing?.trigger ?? "booking.confirmed");
      setTemplateName(editing?.template_name ?? "");
      setLanguage(editing?.language ?? "fr");
      setCategory(editing?.category ?? "utility");
      setBody(editing?.body ?? "");
      setIsActive(editing?.is_active ?? true);
    }
  }, [open, editing]);

  const submit = (e: React.FormEvent) => {
    e.preventDefault();
    if (!session) return;
    setSubmitting(true);
    // Even the "create" call is wired against the api-client stub.
    // The session is required to construct the HTTP client, so we
    // guard the call — but the call itself will throw because the
    // backend gateway is not wired.
    const client = createApiClient({ session });
    const payload: CreateWhatsAppTemplateInput = {
      name: name.trim(),
      trigger: trigger.trim(),
      template_name: templateName.trim(),
      language: language.trim().toLowerCase(),
      category,
      body,
    };
    (editing
      ? client.whatsapp.updateTemplate(
          editing.id,
          { ...payload, is_active: isActive } as UpdateWhatsAppTemplateInput,
        )
      : client.whatsapp.createTemplate(payload)
    )
      .then(() => {
        toast.success("Modèle WhatsApp enregistré.");
        onClose();
      })
      .catch((err: Error) => {
        toast.error(friendlyApiMessage(err, "l'enregistrement du modèle"));
      })
      .finally(() => setSubmitting(false));
  };

  if (!open) return null;

  return (
    <Modal size="lg"
      open
      onClose={onClose}
      title={editing ? `Modèle ${editing.name}` : "Nouveau modèle WhatsApp"}
    >
      <form onSubmit={submit} className="flex flex-col gap-4 px-6 pb-8 pt-6">
        <div className="rounded-md border border-amber-200 bg-amber-50/50 p-3 text-xs text-amber-900">
          Le backend <code>/whatsapp-templates</code> n'est pas encore
          branché. Toute action renverra une erreur
          <code>BackendEndpointNotImplementedError</code> — c'est attendu.
        </div>
        <div className="grid grid-cols-2 gap-4">
          <Field label="Nom interne" required>
            <Input
              value={name}
              onChange={(e) => setName(e.target.value)}
              placeholder="Bienvenue WhatsApp"
            />
          </Field>
          <Field label="Trigger (événement)" required>
            <Input
              value={trigger}
              onChange={(e) => setTrigger(e.target.value)}
              list="wa-triggers"
            />
            <datalist id="wa-triggers">
              {COMMON_TRIGGERS.map((t) => (
                <option key={t} value={t} />
              ))}
            </datalist>
          </Field>
        </div>
        <div className="grid grid-cols-2 gap-4">
          <Field
            label="Template name (Meta)"
            required
            hint="Nom enregistré sur Meta WhatsApp Business Manager — sensible à la casse."
          >
            <Input
              value={templateName}
              onChange={(e) => setTemplateName(e.target.value.toLowerCase())}
              placeholder="maison_booking_confirmed_v1"
            />
          </Field>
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
        </div>
        <Field label="Catégorie Meta" required>
          <Select
            value={category}
            onChange={(e) => setCategory(e.target.value as typeof CATEGORIES[number])}
          >
            {CATEGORIES.map((c) => (
              <option key={c} value={c}>
                {c}
              </option>
            ))}
          </Select>
        </Field>
        <Field
          label="Corps du message"
          required
          hint="Variables : {{1}}, {{2}}, … (Meta) ou nom court (ex. {{guest_first_name}})."
        >
          <Textarea
            value={body}
            onChange={(e) => setBody(e.target.value)}
            rows={6}
            className="font-mono text-xs"
            placeholder="Bonjour {{1}}, votre réservation #{{2}} est confirmée."
          />
        </Field>
        <div className="flex items-center gap-2 text-sm">
          <Switch checked={isActive} onChange={setIsActive} />
          <span>Actif dans la rotation des triggers</span>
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
          <Button
            type="submit"
            variant="primary"
            isLoading={submitting}
            leftIcon={<MessageCircle className="h-4 w-4" />}
          >
            {editing ? "Enregistrer" : "Créer"}
          </Button>
        </div>
      </form>
    </Modal>
  );
}
