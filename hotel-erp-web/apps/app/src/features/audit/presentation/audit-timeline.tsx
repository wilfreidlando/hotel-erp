"use client";

/**
 * AuditTimeline — Sprint F3-T6.
 *
 * Reusable timeline that renders an `audit_logs` collection for a
 * specific entity (folio, reservation, etc.). Used as the content of
 * the "Historique" tab on /reservations/[id]/folio and
 * /reservations/[id]/page.
 *
 * Append-only per ADR-0007: the renderer never assumes a mutable
 * action and the entries are sorted descending by `occurred_at`.
 */

import * as React from "react";
import { Card, CardHeader, CardBody, Badge, Spinner, EmptyState } from "@/presentation/primitives";
import { useFolioAuditLog, useReservationAuditLog } from "../hooks";
import type { UUID } from "@hotel-erp/domain-types";

interface AuditEntry {
  id: string;
  action: string;
  actor_id: string | null;
  occurred_at: string;
  old_values?: Record<string, unknown> | null;
  new_values?: Record<string, unknown> | null;
}

interface Props {
  entity: "folio" | "reservation";
  entityId: UUID;
}

export function AuditTimeline({ entity, entityId }: Props) {
  const folioQuery = useFolioAuditLog(entity === "folio" ? entityId : undefined);
  const reservationQuery = useReservationAuditLog(
    entity === "reservation" ? entityId : undefined,
  );

  const query = entity === "folio" ? folioQuery : reservationQuery;
  const entries = ((query.data?.data ?? []) as AuditEntry[]) ?? [];

  if (query.isLoading) {
    return <Spinner />;
  }

  return (
    <Card>
      <CardHeader>
        <h3 className="text-base font-semibold">Historique ({entries.length})</h3>
      </CardHeader>
      <CardBody>
        {entries.length === 0 ? (
          <EmptyState title="Aucune entrée d'audit" />
        ) : (
          <ol className="relative space-y-4 border-s border-ink-200 ps-6">
            {entries.map((e) => (
              <li key={e.id} className="relative">
                <span className="absolute -start-[34px] top-1 h-3 w-3 rounded-full bg-royal-500 ring-4 ring-canvas" />
                <div className="flex items-start justify-between gap-4">
                  <div>
                    <p className="text-sm font-medium text-ink-900">
                      {humanizeAction(e.action)}
                    </p>
                    <p className="text-xs text-ink-500">
                      {new Date(e.occurred_at).toLocaleString("fr-FR")} · par{" "}
                      {e.actor_id ? e.actor_id.slice(0, 8) : "—"}
                    </p>
                    {e.new_values && (
                      <details className="mt-1 text-xs">
                        <summary className="cursor-pointer text-royal-600">
                          Détails du changement
                        </summary>
                        <pre className="mt-1 overflow-x-auto rounded bg-canvas-subtle p-2 text-xs">
                          {JSON.stringify(
                            { old: e.old_values, new: e.new_values },
                            null,
                            2,
                          )}
                        </pre>
                      </details>
                    )}
                  </div>
                  <Badge variant="info">{e.action.split(".").pop()}</Badge>
                </div>
              </li>
            ))}
          </ol>
        )}
      </CardBody>
    </Card>
  );
}

function humanizeAction(action: string): string {
  // e.g. "Folio.created" -> "Folio créé"
  const map: Record<string, string> = {
    "Folio.created": "Folio créé",
    "Folio.closed": "Folio soldé",
    "Folio.charge.posted": "Charge ajoutée",
    "Folio.payment.recorded": "Paiement enregistré",
    "Reservation.created": "Réservation créée",
    "Reservation.confirmed": "Réservation confirmée",
    "Reservation.check_in": "Check-in effectué",
    "Reservation.check_out": "Check-out effectué",
    "Reservation.no_show": "Marqué no-show",
    "Reservation.cancelled": "Réservation annulée",
  };
  return map[action] ?? action;
}