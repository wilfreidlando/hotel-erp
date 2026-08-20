"use client";

import * as React from "react";
import Link from "next/link";
import { LifeBuoy, ArrowRight, Send, AlertTriangle, CheckCircle2, Clock, AlertOctagon } from "lucide-react";
import { cn } from "@hotel-erp/utils";
import {
  PageHeader,
  Card,
  CardContent,
  PageSpinner,
  EmptyState,
  Badge,
  Button,
  Input,
  Textarea,
  useToast,
  Spinner
} from "@/presentation/primitives";
import {
  usePlatformSupportList,
  usePlatformSupportTicket,
  useVendorChangeStatus,
  useVendorReply,
} from "../use-platform-support";
import {
  SUPPORT_TICKET_CATEGORY_LABEL,
  SUPPORT_TICKET_PRIORITY_LABEL,
  SUPPORT_TICKET_STATUSES,
  SUPPORT_TICKET_STATUS_LABEL,
  type SupportTicket,
  type SupportTicketPriority,
  type SupportTicketStatus,
} from "@hotel-erp/domain-types";
import { friendlyApiMessage } from "@/presentation/use-api-error";

/**
 * /platform/support — vendor support console (Sprint 6B-3).
 *
 * Cross-tenant view: lists every open ticket across every
 * establishment, sorted by priority then last activity. The
 * vendor can click a ticket to read the conversation and reply
 * (or post an internal note), and change the status.
 *
 * The page is rendered inside the PlatformShell so the
 * sidebar + breadcrumb are shared with the other /platform/*
 * screens. Access is gated server-side by `vendor:super_admin,
 * support,engineering` (sales + finance are denied).
 */
export default function PlatformSupportPage() {
  const [statusFilter, setStatusFilter] = React.useState<
    SupportTicketStatus | "open_active" | ""
  >("open_active");
  const { data, isLoading, error, refetch } = usePlatformSupportList({
    status: statusFilter === "" || statusFilter === "open_active"
      ? undefined
      : statusFilter,
  });

  const items = data?.data ?? [];
  const counts = {
    open: items.filter((t) => t.status === "open").length,
    in_progress: items.filter((t) => t.status === "in_progress").length,
    waiting: items.filter((t) => t.status === "waiting_customer").length,
    sla_breached: items.filter(
      (t) => t.first_response_sla_breached && t.status !== "closed",
    ).length,
  };

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Console vendor"
        title="Support client"
        description="Tickets de tous les établissements. SLA 24h première réponse (Enterprise). Triés par priorité puis dernière activité."
        actions={
          <Button
            variant="outline"
            size="sm"
            leftIcon={<ArrowRight className="h-4 w-4" />}
            onClick={() => void refetch()}
          >
            Rafraîchir
          </Button>
        }
      />

      {/* Status filter chips */}
      <div className="flex flex-wrap items-center gap-2">
        <FilterChip
          active={statusFilter === "open_active"}
          onClick={() => setStatusFilter("open_active")}
          label="Actifs"
          count={items.filter((t) => t.status !== "closed" && t.status !== "resolved").length}
        />
        <FilterChip
          active={statusFilter === "open"}
          onClick={() => setStatusFilter("open")}
          label={SUPPORT_TICKET_STATUS_LABEL.open}
          count={counts.open}
          tone="warning"
        />
        <FilterChip
          active={statusFilter === "in_progress"}
          onClick={() => setStatusFilter("in_progress")}
          label={SUPPORT_TICKET_STATUS_LABEL.in_progress}
          count={counts.in_progress}
          tone="info"
        />
        <FilterChip
          active={statusFilter === "waiting_customer"}
          onClick={() => setStatusFilter("waiting_customer")}
          label={SUPPORT_TICKET_STATUS_LABEL.waiting_customer}
          count={counts.waiting}
        />
        <FilterChip
          active={statusFilter === ""}
          onClick={() => setStatusFilter("")}
          label="Tous"
          count={items.length}
        />
        {counts.sla_breached > 0 && (
          <span className="ml-2 inline-flex items-center gap-1 rounded-full bg-ruby-50 px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wider text-ruby-700 ring-1 ring-ruby-200">
            <AlertOctagon className="h-3 w-3" />
            {counts.sla_breached} SLA dépassée
          </span>
        )}
      </div>

      {error && (
        <Card>
          <CardContent className="p-4 text-sm text-ruby-700">
            {friendlyApiMessage(error, "le chargement des tickets")}
          </CardContent>
        </Card>
      )}

      {isLoading && <PageSpinner label="Chargement des tickets…" />}
      {!isLoading && items.length === 0 && (
        <EmptyState
          icon={<LifeBuoy className="h-6 w-6" />}
          title="Aucun ticket"
          description={
            statusFilter === ""
              ? "Aucun ticket pour le moment."
              : `Aucun ticket en statut « ${labelFor(statusFilter)} »`
          }
        />
      )}
      {!isLoading && items.length > 0 && (
        <Card>
          <CardContent className="p-0">
            <ul className="divide-y divide-ink-100">
              {items.map((t) => (
                <TicketRow key={t.id} ticket={t} />
              ))}
            </ul>
          </CardContent>
        </Card>
      )}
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

function labelFor(s: string): string {
  if (s === "open_active") return "actif";
  return SUPPORT_TICKET_STATUS_LABEL[s as SupportTicketStatus] ?? s;
}

function FilterChip({
  active,
  onClick,
  label,
  count,
  tone = "default",
}: {
  active: boolean;
  onClick: () => void;
  label: string;
  count: number;
  tone?: "default" | "warning" | "info";
}) {
  const toneClass = active
    ? tone === "warning"
      ? "bg-ruby-500 text-ivory"
      : tone === "info"
        ? "bg-ink-700 text-ivory"
        : "bg-ink-950 text-ivory"
    : "border border-ink-200 bg-canvas text-ink-700 hover:bg-canvas-subtle";
  return (
    <button
      type="button"
      onClick={onClick}
      className={cn(
        "inline-flex items-center gap-2 rounded-full px-3 py-1.5 text-xs font-medium transition-colors",
        toneClass,
      )}
    >
      {label}
      <span
        className={cn(
          "rounded-full px-1.5 text-[10px] tabular-nums",
          active ? "bg-ivory/20" : "bg-canvas-subtle",
        )}
      >
        {count}
      </span>
    </button>
  );
}

function TicketRow({ ticket }: { ticket: SupportTicket }) {
  const [open, setOpen] = React.useState(false);
  return (
    <li>
      <button
        type="button"
        onClick={() => setOpen((v) => !v)}
        className="flex w-full items-center gap-4 p-5 text-left transition-colors hover:bg-canvas-subtle/40"
      >
        <div className="flex-1 min-w-0">
          <div className="flex flex-wrap items-center gap-2">
            <p className="truncate text-sm font-medium text-ink-900">
              {ticket.subject}
            </p>
            <Badge variant={STATUS_VARIANT[ticket.status]}>
              {SUPPORT_TICKET_STATUS_LABEL[ticket.status]}
            </Badge>
            <Badge variant={PRIORITY_VARIANT[ticket.priority]}>
              {SUPPORT_TICKET_PRIORITY_LABEL[ticket.priority]}
            </Badge>
            {ticket.first_response_sla_breached && ticket.status !== "closed" && (
              <Badge variant="danger">SLA</Badge>
            )}
          </div>
          <p className="mt-1 text-xs text-ink-500">
            {ticket.created_by?.name ?? ticket.created_by?.email ?? "Client"} ·{" "}
            {SUPPORT_TICKET_CATEGORY_LABEL[ticket.category]} ·{" "}
            {ticket.last_message_at
              ? `MAJ ${ticket.last_message_at.slice(0, 10)}`
              : "Pas encore de message"}
          </p>
        </div>
        <ArrowRight
          className={cn(
            "h-4 w-4 shrink-0 text-ink-400 transition-transform",
            open && "rotate-90",
          )}
        />
      </button>
      {open && (
        <div className="border-t border-ink-100 bg-canvas-subtle/20 px-5 py-4">
          <TicketConversation ticketId={ticket.id} />
        </div>
      )}
    </li>
  );
}

function TicketConversation({ ticketId }: { ticketId: string }) {
  const { data: ticket, isLoading, error } = usePlatformSupportTicket(ticketId);
  const reply = useVendorReply(ticketId);
  const changeStatus = useVendorChangeStatus(ticketId);
  const toast = useToast();
  const [body, setBody] = React.useState("");
  const [internal, setInternal] = React.useState(false);
  const messagesEndRef = React.useRef<HTMLDivElement | null>(null);

  React.useEffect(() => {
    if (ticket?.messages && messagesEndRef.current) {
      messagesEndRef.current.scrollIntoView({ behavior: "smooth" });
    }
  }, [ticket?.messages?.length]);

  if (isLoading) return <PageSpinner label="Chargement…" />;
  if (error || !ticket) {
    return (
      <p className="text-sm text-ruby-700">
        {error?.message ?? "Ticket introuvable"}
      </p>
    );
  }

  const onSend = () => {
    if (!body.trim()) return;
    reply.mutate(
      { body: body.trim(), is_internal_note: internal },
      {
        onSuccess: () => {
          setBody("");
          setInternal(false);
          toast.success("Réponse envoyée.");
        },
      },
    );
  };

  return (
    <div className="space-y-4">
      <div className="flex flex-wrap items-center gap-2">
        <span className="text-[10px] uppercase tracking-wider text-ink-500">
          Changer le statut :
        </span>
        {SUPPORT_TICKET_STATUSES.map((s) => (
          <button
            key={s}
            type="button"
            disabled={changeStatus.isPending || s === ticket.status}
            onClick={() => changeStatus.mutate(s)}
            className={cn(
              "rounded-full px-2.5 py-0.5 text-[10px] font-medium transition-colors",
              s === ticket.status
                ? "bg-ink-950 text-ivory"
                : "border border-ink-200 bg-canvas text-ink-600 hover:bg-canvas-subtle",
              changeStatus.isPending && "opacity-50",
            )}
          >
            {SUPPORT_TICKET_STATUS_LABEL[s]}
          </button>
        ))}
      </div>

      <div className="max-h-80 space-y-2 overflow-y-auto pr-1">
        {ticket.messages?.map((m) => (
          <div
            key={m.id}
            className={cn(
              "rounded-md border p-2.5 text-sm",
              m.author_kind === "vendor"
                ? m.is_internal_note
                  ? "border-ink-200 bg-ink-50"
                  : "border-gold-200 bg-gold-50"
                : "border-ink-100 bg-canvas",
            )}
          >
            <p className="flex items-center justify-between text-[10px] uppercase tracking-wider text-ink-500">
              <span>
                {m.author_kind === "vendor"
                  ? m.is_internal_note
                    ? "Maison (interne)"
                    : "Maison"
                  : "Client"}{" "}
                · {m.created_at?.slice(0, 16).replace("T", " ")}
              </span>
              {m.is_internal_note && (
                <span className="rounded-full bg-canvas-subtle px-1.5 text-ink-700">
                  Note interne
                </span>
              )}
            </p>
            <p className="mt-1 whitespace-pre-wrap text-ink-900">{m.body}</p>
          </div>
        ))}
        <div ref={messagesEndRef} />
      </div>

      {ticket.status !== "closed" && (
        <div className="rounded-md border border-ink-200 bg-canvas p-3">
          <Textarea
            value={body}
            onChange={(e) => setBody(e.target.value)}
            rows={3}
            placeholder={
              internal
                ? "Note interne (le client ne la verra pas)…"
                : "Réponse au client…"
            }
            className="min-h-[70px]"
          />
          <div className="mt-2 flex items-center justify-between">
            <label className="inline-flex cursor-pointer items-center gap-2 text-xs text-ink-600">
              <input
                type="checkbox"
                checked={internal}
                onChange={(e) => setInternal(e.target.checked)}
                className="h-3.5 w-3.5 rounded border-ink-300 text-gold-600 focus:ring-gold-500"
              />
              Note interne (équipe uniquement)
            </label>
            <Button
              type="button"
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
              onClick={onSend}
            >
              {reply.isPending ? "Envoi…" : "Envoyer"}
            </Button>
          </div>
        </div>
      )}
    </div>
  );
}
