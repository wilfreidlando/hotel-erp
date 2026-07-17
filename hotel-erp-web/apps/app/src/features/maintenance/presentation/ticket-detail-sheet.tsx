"use client";

import * as React from "react";
import { CheckCircle2, X, ShieldAlert } from "lucide-react";
import {
  Button,
  Input,
  Field,
  Sheet,
  EmptyState,
  PageSpinner,
} from "@/presentation/primitives";
import { useMaintenanceTicket } from "./use-maintenance-list";
import { useCloseMaintenanceTicket } from "./use-maintenance-mutations";
import {
  PRIORITY_LABELS,
  PRIORITY_TONE,
  STATUS_TONE,
  TICKET_STATUS_LABELS,
  availableActions,
  formatDate,
  isTerminalStatus,
} from "../domain/maintenance";
import { Badge } from "@/presentation/primitives";
import { cn } from "@hotel-erp/utils";
import type { MaintenanceTicket } from "@hotel-erp/domain-types";

export interface TicketDetailSheetProps {
  ticketId: string | null;
  open: boolean;
  onClose: () => void;
}

/**
 * Detail drawer for a maintenance ticket.
 *
 * Renders the read-only ticket payload from `GET /maintenance-tickets/{id}`
 * and offers the only state transition exposed by the backend: close.
 *
 * Transitions `start` / `resolve` / `cancel` are model-level only and
 * have no controller endpoint (see backend audit 16-Juillet). They are
 * therefore intentionally not exposed in the UI — the button surface
 * is driven by {@link availableActions}.
 */
export function TicketDetailSheet({
  ticketId,
  open,
  onClose,
}: TicketDetailSheetProps) {
  const { data: ticket, isLoading, error } = useMaintenanceTicket(ticketId);
  const close = useCloseMaintenanceTicket();
  const [note, setNote] = React.useState("");
  const [localError, setLocalError] = React.useState<string | null>(null);

  React.useEffect(() => {
    if (open) {
      setNote("");
      setLocalError(null);
    }
  }, [open, ticketId]);

  const handleClose = () => {
    if (!ticket) return;
    setLocalError(null);
    close.mutate(
      {
        id: ticket.id,
        input: note.trim() ? { resolution_note: note.trim() } : {},
      },
      {
        onSuccess: () => {
          setNote("");
          onClose();
        },
      },
    );
  };

  return (
    <Sheet
      open={open}
      onClose={onClose}
      title={ticket ? `Ticket ${ticket.title}` : "Ticket de maintenance"}
      description={
        ticket
          ? `Ouvert le ${formatDate(ticket.opened_at)}`
          : "Détail et actions sur le ticket"
      }
    >
      {isLoading && <PageSpinner label="Chargement du ticket…" />}
      {error && (
        <div className="p-6">
          <EmptyState
            title="Ticket introuvable"
            description={error.message}
          />
        </div>
      )}
      {ticket && (
        <DetailBody
          ticket={ticket}
          note={note}
          setNote={setNote}
          localError={localError}
          setLocalError={setLocalError}
          onSubmitClose={handleClose}
          closePending={close.isPending}
        />
      )}
    </Sheet>
  );
}

function DetailBody({
  ticket,
  note,
  setNote,
  localError,
  setLocalError,
  onSubmitClose,
  closePending,
}: {
  ticket: MaintenanceTicket;
  note: string;
  setNote: (v: string) => void;
  localError: string | null;
  setLocalError: (v: string | null) => void;
  onSubmitClose: () => void;
  closePending: boolean;
}) {
  const actions = availableActions(ticket.status);
  const terminal = isTerminalStatus(ticket.status);

  return (
    <div className="flex flex-col gap-6 px-6 pb-10 pt-6">
      <section className="flex flex-wrap items-center gap-2">
        <Badge variant={STATUS_TONE[ticket.status]}>
          {TICKET_STATUS_LABELS[ticket.status]}
        </Badge>
        <Badge variant={PRIORITY_TONE[ticket.priority]}>
          Priorité {PRIORITY_LABELS[ticket.priority]}
        </Badge>
        {ticket.category && (
          <Badge variant="muted">Catégorie : {ticket.category}</Badge>
        )}
      </section>

      <section className="rounded-md border border-ink-100 bg-canvas-subtle/30 p-4">
        <h3 className="text-xs font-medium uppercase tracking-wider text-ink-500">
          Description
        </h3>
        <p className="mt-2 whitespace-pre-line text-sm text-ink-700 leading-relaxed">
          {ticket.description}
        </p>
      </section>

      <section className="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <Meta label="Chambre" value={ticket.room_id.slice(0, 8) + "…"} />
        <Meta label="Établissement" value={ticket.establishment_id.slice(0, 8) + "…"} />
        <Meta label="Ouvert par" value={ticket.opened_by_user_id.slice(0, 8) + "…"} />
        <Meta
          label="Assigné à"
          value={ticket.assigned_to_user_id ? ticket.assigned_to_user_id.slice(0, 8) + "…" : "—"}
        />
        <Meta label="Ouvert le" value={formatDate(ticket.opened_at)} />
        <Meta label="Résolu le" value={formatDate(ticket.resolved_at)} />
        <Meta label="Fermé le" value={formatDate(ticket.closed_at)} />
        <Meta
          label="Fermé par"
          value={ticket.closed_by_user_id ? ticket.closed_by_user_id.slice(0, 8) + "…" : "—"}
        />
      </section>

      {ticket.resolution_note && (
        <section className="rounded-md border border-emerald-100 bg-emerald-50/40 p-4">
          <h3 className="text-xs font-medium uppercase tracking-wider text-emerald-700">
            Note de résolution
          </h3>
          <p className="mt-2 whitespace-pre-line text-sm text-ink-700 leading-relaxed">
            {ticket.resolution_note}
          </p>
        </section>
      )}

      <hr className="border-ink-100" />

      {terminal ? (
        <div className="flex items-start gap-3 rounded-md border border-ink-200 bg-canvas-subtle/40 p-4">
          <CheckCircle2 className="mt-0.5 h-5 w-5 text-emerald-600" />
          <div>
            <p className="text-sm font-medium text-ink-900">
              Ticket {TICKET_STATUS_LABELS[ticket.status].toLowerCase()}
            </p>
            <p className="mt-1 text-xs text-ink-500 leading-relaxed">
              Aucune transition supplémentaire n'est possible. Le statut{" "}
              <strong>{ticket.status}</strong> est terminal (cf.
              <code>MaintenanceTicketStatus::isTerminal()</code> backend).
            </p>
          </div>
        </div>
      ) : !actions.close ? (
        <div className="flex items-start gap-3 rounded-md border border-amber-200 bg-amber-50/40 p-4">
          <ShieldAlert className="mt-0.5 h-5 w-5 text-amber-600" />
          <p className="text-sm text-ink-700">
            Transition non exposée par le backend (cf. audit Module 16).
          </p>
        </div>
      ) : (
        <form
          onSubmit={(e) => {
            e.preventDefault();
            setLocalError(null);
            onSubmitClose();
          }}
          className="flex flex-col gap-4"
        >
          <Field
            label="Note de résolution"
            optional
            hint="Décrivez succinctement l'intervention effectuée (facultatif)."
            error={localError ?? undefined}
          >
            <Input
              value={note}
              onChange={(e) => setNote(e.target.value)}
              placeholder="Pièce remplacée, diagnostic…"
              maxLength={2000}
            />
          </Field>
          <div className="flex items-center justify-end gap-3">
            <Button
              type="button"
              variant="outline"
              leftIcon={<X className="h-4 w-4" />}
              onClick={() => {
                setNote("");
                setLocalError(null);
              }}
            >
              Effacer
            </Button>
            <Button
              type="submit"
              variant="primary"
              isLoading={closePending}
              leftIcon={<CheckCircle2 className="h-4 w-4" />}
            >
              Clôturer le ticket
            </Button>
          </div>
        </form>
      )}
    </div>
  );
}

function Meta({ label, value }: { label: string; value: string }) {
  return (
    <div>
      <p className="text-[10px] font-medium uppercase tracking-[0.18em] text-ink-400">
        {label}
      </p>
      <p className={cn("mt-1 font-mono text-xs text-ink-700")}>{value}</p>
    </div>
  );
}
