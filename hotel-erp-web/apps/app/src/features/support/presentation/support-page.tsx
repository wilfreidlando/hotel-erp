"use client";

import * as React from "react";
import { useForm } from "react-hook-form";
import { zodResolver } from "@hookform/resolvers/zod";
import { z } from "zod";
import Link from "next/link";
import { LifeBuoy, Plus, Send, ArrowRight, Clock, CheckCircle2, AlertTriangle, X } from "lucide-react";
import { cn } from "@hotel-erp/utils";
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
  Badge,
  Modal,
  Field,
  Input,
  Textarea,
  Select,
  useToast,
  PageError,
  Spinner
} from "@/presentation/primitives";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import { useEstablishmentId } from "@hotel-erp/state";
import {
  SUPPORT_TICKET_CATEGORIES,
  SUPPORT_TICKET_CATEGORY_LABEL,
  SUPPORT_TICKET_PRIORITIES,
  SUPPORT_TICKET_PRIORITY_LABEL,
  SUPPORT_TICKET_STATUS_LABEL,
  type SupportTicket,
  type SupportTicketCategory,
  type SupportTicketPriority,
  type SupportTicketStatus,
} from "@hotel-erp/domain-types";
import {
  useCreateSupportTicket,
  useReplySupportTicket,
  useSupportTicket,
  useSupportTicketList,
} from "../use-support";

/**
 * /support — owner-facing support hub (Sprint 6B-3).
 *
 * Two states:
 *   - List of the tenant's tickets with status pills + "New
 *     ticket" CTA → opens a sheet with the create form
 *   - "Open" mode on a ticket: full conversation thread + reply box
 *
 * The list polls every time the user navigates back to the page;
 * the detail view is pulled on demand and refreshed after every
 * reply (TanStack Query cache invalidation).
 */
export default function SupportPage() {
  const establishmentId = useEstablishmentId();
  const [openNew, setOpenNew] = React.useState(false);
  const [openId, setOpenId] = React.useState<string | null>(null);

  if (!establishmentId) {
    return (
      <EmptyState
        icon={<LifeBuoy className="h-6 w-6" />}
        title="Aucun établissement actif"
        description="Sélectionnez un établissement dans le sélecteur en haut pour ouvrir un ticket."
      />
    );
  }

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Module 16"
        title="Support client"
        description="L'équipe Maison vous répond sous 24h ouvrées (SLA Enterprise). Pour une urgence, marquez le ticket « Urgent »."
        actions={
          <Button
            variant="gold"
            leftIcon={<Plus className="h-4 w-4" />}
            onClick={() => setOpenNew(true)}
          >
            Nouveau ticket
          </Button>
        }
      />

      <TicketList onOpen={(id) => setOpenId(id)} />

      <NewTicketSheet open={openNew} onClose={() => setOpenNew(false)} />
      <TicketDetailSheet
        ticketId={openId}
        onClose={() => setOpenId(null)}
      />
    </div>
  );
}

const PRIORITY_VARIANT: Record<
  SupportTicketPriority,
  "success" | "warning" | "danger" | "muted" | "gold" | "info"
> = {
  low: "muted",
  normal: "info",
  high: "warning",
  urgent: "danger",
};

const STATUS_VARIANT: Record<
  SupportTicketStatus,
  "success" | "warning" | "danger" | "muted" | "info"
> = {
  open: "warning",
  in_progress: "info",
  waiting_customer: "muted",
  resolved: "success",
  closed: "muted",
};

function TicketList({ onOpen }: { onOpen: (id: string) => void }) {
  const { data, isLoading, error } = useSupportTicketList();
  if (isLoading) return <PageSpinner label="Chargement de vos tickets…" />;
  if (error) {
    return (
      <PageError
        kind="load"
        description={friendlyApiMessage(error, "le chargement des tickets")}
      />
    );
  }
  const items = data?.data ?? [];
  if (items.length === 0) {
    return (
      <EmptyState
        icon={<LifeBuoy className="h-6 w-6" />}
        title="Aucun ticket"
        description="Vous n'avez pas encore ouvert de ticket. Utilisez le bouton « Nouveau ticket » pour démarrer."
      />
    );
  }
  return (
    <Card>
      <CardContent className="p-0">
        <ul className="divide-y divide-ink-100">
          {items.map((t) => (
            <li key={t.id}>
              <button
                type="button"
                onClick={() => onOpen(t.id)}
                className="flex w-full items-center gap-4 p-5 text-left transition-colors hover:bg-canvas-subtle/40"
              >
                <div className="flex-1 min-w-0">
                  <div className="flex flex-wrap items-center gap-2">
                    <p className="truncate text-sm font-medium text-ink-900">
                      {t.subject}
                    </p>
                    <Badge variant={STATUS_VARIANT[t.status]}>
                      {SUPPORT_TICKET_STATUS_LABEL[t.status]}
                    </Badge>
                    <Badge variant={PRIORITY_VARIANT[t.priority]}>
                      {SUPPORT_TICKET_PRIORITY_LABEL[t.priority]}
                    </Badge>
                    {t.first_response_sla_breached && (
                      <Badge variant="danger">SLA dépassée</Badge>
                    )}
                  </div>
                  <p className="mt-1 text-xs text-ink-500">
                    {SUPPORT_TICKET_CATEGORY_LABEL[t.category]} ·{" "}
                    {t.last_message_at
                      ? `Dernier message ${t.last_message_at.slice(0, 10)}`
                      : "Pas encore de message"}
                  </p>
                </div>
                <ArrowRight className="h-4 w-4 shrink-0 text-ink-400" />
              </button>
            </li>
          ))}
        </ul>
      </CardContent>
    </Card>
  );
}

// ─── New ticket sheet ─────────────────────────────────────────────────────

const newTicketSchema = z.object({
  subject: z.string().min(4, "4 caractères minimum").max(256),
  body: z.string().min(10, "10 caractères minimum").max(8192),
  category: z.enum(SUPPORT_TICKET_CATEGORIES as [SupportTicketCategory, ...SupportTicketCategory[]]),
  priority: z.enum(SUPPORT_TICKET_PRIORITIES as [SupportTicketPriority, ...SupportTicketPriority[]]).optional(),
});
type NewTicketValues = z.infer<typeof newTicketSchema>;

function NewTicketSheet({
  open,
  onClose,
}: {
  open: boolean;
  onClose: () => void;
}) {
  const create = useCreateSupportTicket();
  const {
    register,
    handleSubmit,
    reset,
    formState: { errors },
  } = useForm<NewTicketValues>({
    resolver: zodResolver(newTicketSchema),
    defaultValues: { subject: "", body: "", category: "question", priority: "normal" },
  });

  React.useEffect(() => {
    if (open) {
      reset({ subject: "", body: "", category: "question", priority: "normal" });
    }
  }, [open, reset]);

  const onSubmit = handleSubmit((values) => {
    create.mutate(
      {
        subject: values.subject.trim(),
        body: values.body.trim(),
        category: values.category,
        priority: values.priority ?? "normal",
      },
      { onSuccess: () => onClose() },
    );
  });

  return (
    <Modal size="lg" open={open} onClose={onClose} title="Ouvrir un ticket support">
      <form onSubmit={onSubmit} className="flex flex-col gap-5 px-6 pb-8 pt-2">
        <p className="text-sm text-ink-500">
          Décrivez le problème le plus précisément possible. Plus vous donnez de
          contexte, plus la réponse sera rapide.
        </p>

        <Field label="Sujet" required error={errors.subject?.message}>
          <Input
            {...register("subject")}
            placeholder="Ex : Impossible de valider une réservation"
            invalid={!!errors.subject}
            autoFocus
          />
        </Field>

        <div className="grid grid-cols-2 gap-3">
          <Field label="Catégorie" required error={errors.category?.message}>
            <Select
              {...register("category")}
              className="w-full"
              invalid={!!errors.category}
            >
              {SUPPORT_TICKET_CATEGORIES.map((c) => (
                <option key={c} value={c}>
                  {SUPPORT_TICKET_CATEGORY_LABEL[c]}
                </option>
              ))}
            </Select>
          </Field>
          <Field label="Priorité" error={errors.priority?.message}>
            <Select {...register("priority")} className="w-full">
              {SUPPORT_TICKET_PRIORITIES.map((p) => (
                <option key={p} value={p}>
                  {SUPPORT_TICKET_PRIORITY_LABEL[p]}
                </option>
              ))}
            </Select>
          </Field>
        </div>

        <Field
          label="Description détaillée"
          required
          error={errors.body?.message}
          hint="Logs, captures d'écran, étapes pour reproduire, ce que vous attendiez."
        >
          <Textarea
            {...register("body")}
            rows={6}
            placeholder="Depuis ce matin, quand je clique sur « Valider la réservation » sur l'écran de nouvelle réservation, j'obtiens un loader infini..."
            invalid={!!errors.body}
            className="min-h-[140px]"
          />
        </Field>

        {create.isError && (
          <Badge variant="danger">
            {friendlyApiMessage(create.error, "la création du ticket")}
          </Badge>
        )}

        <div className="flex items-center justify-end gap-2 border-t border-ink-100 pt-4">
          <Button type="button" variant="ghost" size="sm" onClick={onClose}>
            Annuler
          </Button>
          <Button
            type="submit"
            variant="gold"
            size="md"
            isLoading={create.isPending}
            leftIcon={
              create.isPending ? (
                <Spinner size={14} className="shrink-0" />
              ) : (
                <Send className="h-4 w-4" />
              )
            }
          >
            {create.isPending ? "Envoi…" : "Envoyer le ticket"}
          </Button>
        </div>
      </form>
    </Modal>
  );
}

// ─── Ticket detail (conversation) ────────────────────────────────────────

const replySchema = z.object({
  body: z.string().min(1, "Réponse vide").max(8192),
});
type ReplyValues = z.infer<typeof replySchema>;

function TicketDetailSheet({
  ticketId,
  onClose,
}: {
  ticketId: string | null;
  onClose: () => void;
}) {
  const open = ticketId !== null;
  const { data: ticket, isLoading, error } = useSupportTicket(ticketId ?? undefined);
  const reply = useReplySupportTicket(ticketId ?? "");
  const toast = useToast();
  const messagesEndRef = React.useRef<HTMLDivElement | null>(null);

  const {
    register,
    handleSubmit,
    reset,
    formState: { errors },
  } = useForm<ReplyValues>({
    resolver: zodResolver(replySchema),
    defaultValues: { body: "" },
  });

  React.useEffect(() => {
    if (open) reset({ body: "" });
  }, [open, reset]);

  React.useEffect(() => {
    if (ticket?.messages && messagesEndRef.current) {
      messagesEndRef.current.scrollIntoView({ behavior: "smooth" });
    }
  }, [ticket?.messages?.length]);

  const onSubmit = handleSubmit((values) => {
    if (!ticketId) return;
    reply.mutate(
      { body: values.body.trim() },
      {
        onSuccess: () => {
          reset({ body: "" });
          toast.success("Réponse envoyée.");
        },
      },
    );
  });

  const closed = ticket?.status === "closed";

  return (
    <Modal size="lg" open={open} onClose={onClose} title="Ticket support">
      <div className="flex h-full flex-col">
        {isLoading && <PageSpinner label="Chargement du ticket…" />}
        {error && (
          <div className="px-6 py-4 text-sm text-ruby-700">
            {friendlyApiMessage(error, "le chargement du ticket")}
          </div>
        )}
        {ticket && (
          <>
            <div className="border-b border-ink-100 bg-canvas-subtle/30 px-6 py-4">
              <div className="space-y-2">
                <div className="flex items-center gap-2">
                  <Badge variant={STATUS_VARIANT[ticket.status]}>
                    {SUPPORT_TICKET_STATUS_LABEL[ticket.status]}
                  </Badge>
                  <Badge variant={PRIORITY_VARIANT[ticket.priority]}>
                    {SUPPORT_TICKET_PRIORITY_LABEL[ticket.priority]}
                  </Badge>
                  {ticket.first_response_sla_breached && (
                    <Badge variant="danger">SLA dépassée</Badge>
                  )}
                </div>
                <h3 className="font-display text-lg text-ink-900">
                  {ticket.subject}
                </h3>
                <p className="text-xs text-ink-500">
                  Ouvert par {ticket.created_by?.name ?? "vous"} ·{" "}
                  {SUPPORT_TICKET_CATEGORY_LABEL[ticket.category]} ·{" "}
                  Créé le {ticket.created_at?.slice(0, 10)}
                </p>
              </div>
            </div>

            <div className="flex-1 overflow-y-auto px-6 py-4">
              <div className="space-y-3">
                {ticket.messages?.map((m) => (
                  <div
                    key={m.id}
                    className={cn(
                      "rounded-lg border p-3",
                      m.author_kind === "vendor"
                        ? "border-gold-200 bg-gold-50"
                        : "border-ink-100 bg-canvas",
                    )}
                  >
                    <div className="flex items-center justify-between text-[10px] uppercase tracking-wider text-ink-500">
                      <span>
                        {m.author_kind === "vendor" ? "Maison" : "Vous"} ·{" "}
                        {m.created_at?.slice(0, 16).replace("T", " ")}
                      </span>
                    </div>
                    <p className="mt-2 whitespace-pre-wrap text-sm text-ink-900">
                      {m.body}
                    </p>
                  </div>
                ))}
                <div ref={messagesEndRef} />
              </div>
            </div>

            {!closed && (
              <form
                onSubmit={onSubmit}
                className="border-t border-ink-100 p-4"
              >
                <Textarea
                  {...register("body")}
                  rows={3}
                  placeholder="Votre réponse…"
                  className="min-h-[80px]"
                  invalid={!!errors.body}
                />
                {errors.body?.message && (
                  <p className="mt-1 text-xs text-ruby-700">
                    {errors.body.message}
                  </p>
                )}
                <div className="mt-3 flex items-center justify-between">
                  <p className="text-[10px] text-ink-500">
                    {ticket.first_response_at
                      ? "L'équipe a déjà répondu."
                      : "En attente d'une première réponse."}
                  </p>
                  <Button
                    type="submit"
                    variant="primary"
                    size="sm"
                    isLoading={reply.isPending}
                    leftIcon={
                      reply.isPending ? (
                        <Spinner size={14} className="shrink-0" />
                      ) : (
                        <Send className="h-3.5 w-3.5" />
                      )
                    }
                  >
                    {reply.isPending ? "Envoi…" : "Répondre"}
                  </Button>
                </div>
              </form>
            )}
            {closed && (
              <div className="border-t border-ink-100 p-4 text-center text-xs text-ink-500">
                Ce ticket est fermé. Ouvrez un nouveau ticket pour continuer.
              </div>
            )}
          </>
        )}
      </div>
    </Modal>
  );
}
