"use client";

import { useParams } from "next/navigation";
import Link from "next/link";
import {
  ArrowLeft,
  Mail,
  AlertCircle,
} from "lucide-react";
import {
  Badge,
  Card,
  CardContent,
  CardHeader,
  CardTitle,
  PageSpinner,
  PageError,
} from "@/presentation/primitives";
import {
  usePlatformSupportTicket,
  useVendorReply,
} from "@/features/platform/support/use-platform-support";
import { formatDate, formatDateTime } from "@/presentation/formatters";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import type { SupportTicket } from "@hotel-erp/domain-types";

const PRIORITY_VARIANT = {
  low: "muted",
  normal: "info",
  high: "warning",
  urgent: "danger",
} as const;

const PRIORITY_LABEL = {
  low: "Basse",
  normal: "Normale",
  high: "Haute",
  urgent: "Urgente",
} as const;

const STATUS_VARIANT = {
  open: "warning",
  in_progress: "info",
  waiting_customer: "warning",
  resolved: "success",
  closed: "muted",
} as const;

const STATUS_LABEL = {
  open: "Ouvert",
  in_progress: "En cours",
  waiting_customer: "En attente client",
  resolved: "Résolu",
  closed: "Fermé",
} as const;

/**
 * Vue plateforme détaillée d'un ticket support — `/platform/support/tickets/[id]`.
 *
 * Affiche :
 *  - Header (sujet, statut, priorité, SLA breach)
 *  - Métadonnées (groupe, établissement, créateur, assignation)
 *  - Conversation (tous les messages, alternés client/vendor)
 */
export default function PlatformSupportTicketDetailPage() {
  const params = useParams<{ id: string }>();
  const id = params.id;
  const { data, isLoading, error } = usePlatformSupportTicket(id);
  const ticket = (data as unknown as SupportTicket | null) ?? null;

  if (isLoading) {
    return <PageSpinner label="Chargement du ticket…" />;
  }
  if (error) {
    return <PageError kind="load" description={friendlyApiMessage(error)} />;
  }
  if (!ticket) {
    return (
      <PageError
        kind="empty"
        title="Ticket introuvable"
        description="Aucun ticket ne correspond à cet identifiant."
      />
    );
  }

  const messages = ticket.messages ?? [];
  const priorityVariant =
    PRIORITY_VARIANT[ticket.priority as keyof typeof PRIORITY_VARIANT] ?? "muted";
  const statusVariant =
    STATUS_VARIANT[ticket.status as keyof typeof STATUS_VARIANT] ?? "muted";

  return (
    <div className="space-y-8">
      <Link
        href="/platform/support/tickets"
        className="inline-flex items-center gap-1 text-sm text-ink-500 hover:text-ink-900"
      >
        <ArrowLeft className="h-4 w-4" /> Retour aux tickets
      </Link>

      {/* ─── Header ─────────────────────────────────────────────── */}
      <div>
        <div className="flex flex-wrap items-center gap-3">
          <h1 className="font-display text-2xl font-medium tracking-tight text-ink-900">
            {ticket.subject}
          </h1>
          <Badge variant={statusVariant}>
            {STATUS_LABEL[ticket.status as keyof typeof STATUS_LABEL] ?? ticket.status}
          </Badge>
          <Badge variant={priorityVariant}>
            {PRIORITY_LABEL[ticket.priority as keyof typeof PRIORITY_LABEL] ?? ticket.priority}
          </Badge>
          {ticket.first_response_sla_breached && (
            <Badge variant="danger" className="gap-1">
              <AlertCircle className="h-3 w-3" /> SLA dépassée
            </Badge>
          )}
        </div>
        <p className="mt-2 font-mono text-xs text-ink-400">
          #{ticket.id.slice(0, 8)} · ouvert le {formatDate(ticket.created_at ?? null)}
        </p>
      </div>

      {/* ─── Métadonnées ─────────────────────────────────────── */}
      <Card>
        <CardContent className="grid grid-cols-2 gap-4 md:grid-cols-4">
          <div>
            <p className="text-xs uppercase tracking-wider text-ink-500">Groupe</p>
            <p className="mt-1 text-sm font-medium">
              <Link
                href={`/platform/groups/${ticket.group_id}`}
                className="text-gold-700 hover:underline"
              >
                {ticket.group_id.slice(0, 8)}…
              </Link>
            </p>
          </div>
          <div>
            <p className="text-xs uppercase tracking-wider text-ink-500">Établissement</p>
            <p className="mt-1 text-sm font-medium">
              {ticket.establishment_id ? (
                <Link
                  href={`/platform/tenants/${ticket.establishment_id}`}
                  className="text-gold-700 hover:underline"
                >
                  {ticket.establishment_id.slice(0, 8)}…
                </Link>
              ) : (
                <span className="text-ink-400">—</span>
              )}
            </p>
          </div>
          <div>
            <p className="text-xs uppercase tracking-wider text-ink-500">Créé par</p>
            <p className="mt-1 text-sm">
              {ticket.created_by?.name ?? "—"}
            </p>
          </div>
          <div>
            <p className="text-xs uppercase tracking-wider text-ink-500">Catégorie</p>
            <p className="mt-1 text-sm">
              {ticket.category_label ?? ticket.category}
            </p>
          </div>
          {ticket.first_response_at && (
            <div>
              <p className="text-xs uppercase tracking-wider text-ink-500">Première réponse</p>
              <p className="mt-1 text-sm text-ink-900">
                {formatDate(ticket.first_response_at)}
              </p>
            </div>
          )}
          {ticket.resolved_at && (
            <div>
              <p className="text-xs uppercase tracking-wider text-ink-500">Résolu le</p>
              <p className="mt-1 text-sm text-emerald-700">
                {formatDate(ticket.resolved_at)}
              </p>
            </div>
          )}
        </CardContent>
      </Card>

      {/* ─── Conversation ─────────────────────────────────────── */}
      <Card>
        <CardHeader>
          <CardTitle>Conversation ({messages.length} message{messages.length > 1 ? "s" : ""})</CardTitle>
        </CardHeader>
        <CardContent>
          {messages.length === 0 ? (
            <p className="text-sm italic text-ink-400">
              Aucun message pour l'instant.
            </p>
          ) : (
            <ol className="space-y-4">
              {messages.map((m) => (
                <li
                  key={m.id}
                  className={`flex gap-3 ${m.author_kind === "vendor" ? "flex-row-reverse text-right" : ""}`}
                >
                  <div
                    className={`flex h-9 w-9 shrink-0 items-center justify-center rounded-full ${
                      m.author_kind === "vendor"
                        ? "bg-gold-100 text-gold-700"
                        : "bg-canvas-subtle text-ink-700"
                    }`}
                  >
                    <Mail className="h-4 w-4" />
                  </div>
                  <div
                    className={`max-w-[75%] rounded-lg border p-3 ${
                      m.author_kind === "vendor"
                        ? "border-gold-200 bg-gold-50/40"
                        : "border-ink-200 bg-canvas"
                    }`}
                  >
                    <p className="text-xs font-medium text-ink-500">
                      {m.author_kind === "vendor" ? "Support plateforme" : "Client"}
                      {" · "}
                      {formatDateTime(m.created_at)}
                    </p>
                    <p className="mt-2 whitespace-pre-wrap text-sm text-ink-900">
                      {m.body}
                    </p>
                  </div>
                </li>
              ))}
            </ol>
          )}
        </CardContent>
      </Card>
    </div>
  );
}
