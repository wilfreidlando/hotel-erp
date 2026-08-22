"use client";

import * as React from "react";
import {
  CheckCircle2,
  X,
  Play,
  Wrench,
  Ban,
  History,
} from "lucide-react";
import {
  Button,
  Input,
  Select,
  Field,
  Modal,
  EmptyState,
  PageSpinner,
} from "@/presentation/primitives";
import { useMaintenanceTicket } from "./use-maintenance-list";
import {
  useStartMaintenanceTicket,
  useResolveMaintenanceTicket,
  useCloseMaintenanceTicket,
  useCancelMaintenanceTicket,
} from "./use-maintenance-mutations";
import { useStockItems } from "@/features/inventory/hooks";
import { UNIT_LABELS } from "@/presentation/formatters";
import {
  PRIORITY_LABELS,
  PRIORITY_TONE,
  STATUS_TONE,
  TICKET_STATUS_LABELS,
  formatDate,
  isTerminalStatus,
} from "../domain/maintenance";
import { Badge } from "@/presentation/primitives";
import { cn } from "@hotel-erp/utils";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import type { MaintenanceTicket } from "@hotel-erp/domain-types";
import { availableActions } from "../domain/maintenance";

export interface TicketDetailSheetProps {
  ticketId: string | null;
  open: boolean;
  onClose: () => void;
}

/**
 * Detail drawer for a maintenance ticket.
 *
 * Surfaces every transition the backend actually exposes:
 *   - OPEN          → start (IN_PROGRESS)
 *   - IN_PROGRESS   → resolve (RESOLVED)
 *   - RESOLVED      → close   (CLOSED, optional note)
 *   - any non-final  → cancel (CANCELLED, optional reason)
 *
 * Buttons are gated by the backend's `canTransitionTo()` state machine:
 * a button only renders when the corresponding state transition is
 * reachable. We never call an unreachable endpoint.
 */
export function TicketDetailSheet({
  ticketId,
  open,
  onClose,
}: TicketDetailSheetProps) {
  const { data: ticket, isLoading, error } = useMaintenanceTicket(ticketId);
  const start = useStartMaintenanceTicket();
  const resolve = useResolveMaintenanceTicket();
  const close = useCloseMaintenanceTicket();
  const cancel = useCancelMaintenanceTicket();
  const [note, setNote] = React.useState("");
  const [resolveNote, setResolveNote] = React.useState("");
  const [partsUsed, setPartsUsed] = React.useState<
    Array<{ stock_item_id: string; quantity: string }>
  >([]);
  const [newPartId, setNewPartId] = React.useState("");
  const [newPartQty, setNewPartQty] = React.useState("");
  const stockItems = useStockItems();
  const [cancelReason, setCancelReason] = React.useState("");
  const [localError, setLocalError] = React.useState<string | null>(null);
  const [activeFlow, setActiveFlow] = React.useState<
    "start" | "resolve" | "close" | "cancel" | null
  >(null);

  React.useEffect(() => {
    if (open) {
      setNote("");
      setResolveNote("");
      setPartsUsed([]);
      setNewPartId("");
      setNewPartQty("");
      setCancelReason("");
      setLocalError(null);
      setActiveFlow(null);
    }
  }, [open, ticketId]);

  if (!ticket) {
    return (
      <Modal size="lg" open={open} onClose={onClose} title="Ticket de maintenance">
        {isLoading && <PageSpinner label="Chargement du ticket…" />}
        {error && (
          <div className="p-6">
            <EmptyState
              title="Ticket introuvable"
              description={friendlyApiMessage(error, "le chargement du ticket")}
            />
          </div>
        )}
      </Modal>
    );
  }

  const isTerminal = isTerminalStatus(ticket.status);
  // F5-T5 — use the state-machine mirror (single source of truth).
  // Adding a new ticket status only requires updating availableActions()
  // in domain/maintenance.ts; the buttons below follow automatically.
  const actions = availableActions(ticket.status);
  const canStart = actions.start;
  const canResolve = actions.resolve;
  const canClose = actions.close;
  const canCancel = actions.cancel;

  const runMutation = () => {
    if (!ticket) return;
    setLocalError(null);
    const onSuccess = () => {
      setNote("");
      setResolveNote("");
      setPartsUsed([]);
      setNewPartId("");
      setNewPartQty("");
      setCancelReason("");
      setActiveFlow(null);
      onClose();
    };
    if (activeFlow === "start") {
      start.mutate(ticket.id, { onSuccess });
    } else if (activeFlow === "resolve") {
      resolve.mutate(
        {
          id: ticket.id,
          resolution_note: resolveNote.trim() || undefined,
          parts_used: partsUsed.map((p) => ({
            stock_item_id: p.stock_item_id,
            quantity: Number(p.quantity),
          })),
        },
        { onSuccess },
      );
    } else if (activeFlow === "close") {
      close.mutate(
        {
          id: ticket.id,
          input: note.trim() ? { resolution_note: note.trim() } : {},
        },
        { onSuccess },
      );
    } else if (activeFlow === "cancel") {
      cancel.mutate(
        {
          id: ticket.id,
          reason: cancelReason.trim() || undefined,
        },
        { onSuccess },
      );
    }
  };

  const isPending =
    start.isPending || resolve.isPending || close.isPending || cancel.isPending;

  return (
    <Modal size="lg"
      open={open}
      onClose={onClose}
      title={`Ticket ${ticket.title}`}
      description={`Ouvert le ${formatDate(ticket.opened_at)}`}
    >
      <div className="flex flex-col gap-6 px-6 pb-10 pt-6">
        <section className="flex flex-wrap items-center gap-2">
          {/* Chantier 16 — Vague 2 (M2-14 / M16-3) : badge
              « Critique » en première position quand le ticket
              bloque la chambre. Information essentielle pour le
              réceptionniste qui hésite à attribuer la chambre. */}
          {ticket.is_critical ? (
            <Badge variant="danger">Critique — bloque la chambre</Badge>
          ) : null}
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
          <Meta
            label="Chambre"
            value={ticket.room_number ? `Chambre ${ticket.room_number}` : "Chambre"}
          />
          <Meta label="Ouvert le" value={formatDate(ticket.opened_at)} />
          <Meta label="Résolu le" value={formatDate(ticket.resolved_at)} />
          <Meta label="Fermé le" value={formatDate(ticket.closed_at)} />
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

        {isTerminal ? (
          <ClosedHint status={ticket.status} />
        ) : (
          <section className="flex flex-col gap-3">
            <div className="flex flex-wrap items-center gap-2">
              {canStart && (
                <Button
                  variant={activeFlow === "start" ? "primary" : "outline"}
                  size="sm"
                  leftIcon={<Play className="h-3.5 w-3.5" />}
                  onClick={() =>
                    setActiveFlow(activeFlow === "start" ? null : "start")
                  }
                >
                  Démarrer
                </Button>
              )}
              {canResolve && (
                <Button
                  variant={activeFlow === "resolve" ? "primary" : "outline"}
                  size="sm"
                  leftIcon={<Wrench className="h-3.5 w-3.5" />}
                  onClick={() =>
                    setActiveFlow(activeFlow === "resolve" ? null : "resolve")
                  }
                >
                  Marquer résolu
                </Button>
              )}
              {canClose && (
                <Button
                  variant={activeFlow === "close" ? "primary" : "outline"}
                  size="sm"
                  leftIcon={<CheckCircle2 className="h-3.5 w-3.5" />}
                  onClick={() =>
                    setActiveFlow(activeFlow === "close" ? null : "close")
                  }
                >
                  Clôturer
                </Button>
              )}
              {canCancel && (
                <Button
                  variant={activeFlow === "cancel" ? "destructive" : "outline"}
                  size="sm"
                  leftIcon={<Ban className="h-3.5 w-3.5" />}
                  onClick={() =>
                    setActiveFlow(activeFlow === "cancel" ? null : "cancel")
                  }
                >
                  Annuler
                </Button>
              )}
            </div>

            {activeFlow === "resolve" && (
              <>
                <Field
                  label="Note de résolution"
                  optional
                  hint="Pré-rempli si déjà connue — sinon laissez vide pour compléter plus tard."
                >
                  <Input
                    value={resolveNote}
                    onChange={(e) => setResolveNote(e.target.value)}
                    placeholder="Diagnostic, action menée…"
                    maxLength={2000}
                  />
                </Field>
                <Field
                  label="Pièces utilisées"
                  optional
                  hint="Décrémente le stock de l'entrepôt technique."
                >
                  <div className="flex gap-2">
                    <Select
                      value={newPartId}
                      onChange={(e) => setNewPartId(e.target.value)}
                      className="flex-1"
                    >
                      <option value="">— Pièce —</option>
                      {stockItems.data?.data?.map((item) => (
                        <option key={item.id} value={item.id}>
                          {item.name}
                        </option>
                      ))}
                    </Select>
                    <Input
                      type="number"
                      min={0}
                      step="any"
                      placeholder="Qté"
                      value={newPartQty}
                      onChange={(e) => setNewPartQty(e.target.value)}
                      className="w-24"
                    />
                    <Button
                      type="button"
                      variant="outline"
                      size="sm"
                      onClick={() => {
                        if (!newPartId || !newPartQty) return;
                        setPartsUsed((prev) => [
                          ...prev,
                          { stock_item_id: newPartId, quantity: newPartQty },
                        ]);
                        setNewPartId("");
                        setNewPartQty("");
                      }}
                    >
                      Ajouter
                    </Button>
                  </div>
                  {partsUsed.length > 0 && (
                    <ul className="mt-2 divide-y divide-ink-100 rounded-md border border-ink-100">
                      {partsUsed.map((p, idx) => {
                        const item = stockItems.data?.data?.find(
                          (i) => i.id === p.stock_item_id,
                        );
                        return (
                          <li
                            key={idx}
                            className="flex items-center justify-between px-3 py-2 text-sm"
                          >
                            <span>
                              {item?.name ?? "Pièce"} — {p.quantity}
                              {item ? ` ${UNIT_LABELS[item.unit]}` : ""}
                            </span>
                            <button
                              type="button"
                              onClick={() =>
                                setPartsUsed((prev) => prev.filter((_, i) => i !== idx))
                              }
                              className="text-xs text-ruby-700 hover:text-ruby-900"
                            >
                              Retirer
                            </button>
                          </li>
                        );
                      })}
                    </ul>
                  )}
                </Field>
              </>
            )}

            {activeFlow === "close" && (
              <Field
                label="Note de clôture"
                optional
                hint="Optionnelle — laissez vide si la note de résolution suffit."
              >
                <Input
                  value={note}
                  onChange={(e) => setNote(e.target.value)}
                  placeholder="Validation finale…"
                  maxLength={2000}
                />
              </Field>
            )}

            {activeFlow === "cancel" && (
              <Field
                label="Raison de l'annulation"
                optional
                hint="Fausse alerte, doublon, etc. Tracé dans le journal d'audit."
              >
                <Input
                  value={cancelReason}
                  onChange={(e) => setCancelReason(e.target.value)}
                  placeholder="Faux signalement, autre ticket ouvert…"
                  maxLength={2000}
                />
              </Field>
            )}

            {activeFlow && (
              <div className="flex items-center justify-end gap-3">
                <Button
                  type="button"
                  variant="outline"
                  leftIcon={<X className="h-4 w-4" />}
                  onClick={() => setActiveFlow(null)}
                >
                  Annuler
                </Button>
                <Button
                  type="button"
                  variant={
                    activeFlow === "cancel" ? "destructive" : "primary"
                  }
                  leftIcon={<History className="h-4 w-4" />}
                  isLoading={isPending}
                  onClick={runMutation}
                >
                  {activeFlow === "start" && "Confirmer la prise en charge"}
                  {activeFlow === "resolve" && "Marquer résolu"}
                  {activeFlow === "close" && "Clôturer le ticket"}
                  {activeFlow === "cancel" && "Confirmer l'annulation"}
                </Button>
              </div>
            )}

            {localError && (
              <p className="text-xs text-ruby-600" role="alert">
                {localError}
              </p>
            )}
          </section>
        )}
      </div>
    </Modal>
  );
}

function ClosedHint({ status }: { status: MaintenanceTicket["status"] }) {
  return (
    <div className="flex items-start gap-3 rounded-md border border-ink-200 bg-canvas-subtle/40 p-4">
      <CheckCircle2 className="mt-0.5 h-5 w-5 text-emerald-600" />
      <div>
        <p className="text-sm font-medium text-ink-900">
          Ticket {TICKET_STATUS_LABELS[status].toLowerCase()}
        </p>
        <p className="mt-1 text-xs text-ink-500 leading-relaxed">
          Aucune autre action n'est possible sur ce ticket : il est
          clôturé.
        </p>
      </div>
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
