"use client";

import * as React from "react";
import { Wrench, Plus, Search, X, AlertCircle } from "lucide-react";
import {
  PageHeader,
  Button,
  Input,
  Select,
  Badge,
  Card,
  CardContent,
  PageSpinner,
  EmptyState,
  StatCard,
  PageError,
} from "@/presentation/primitives";
import { useMaintenanceList } from "./use-maintenance-list";
import {
  PRIORITY_LABELS,
  STATUS_TONE,
  TICKET_STATUS_LABELS,
  formatDate,
} from "../domain/maintenance";
import { OpenTicketDialog } from "./open-ticket-dialog";
import { TicketDetailSheet } from "./ticket-detail-sheet";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import type {
  MaintenancePriority,
  MaintenanceTicket,
  MaintenanceTicketStatus,
} from "@hotel-erp/domain-types";

const STATUS_OPTIONS: MaintenanceTicketStatus[] = [
  "OPEN",
  "IN_PROGRESS",
  "RESOLVED",
  "CLOSED",
  "CANCELLED",
];

const PRIORITY_OPTIONS: MaintenancePriority[] = [
  "LOW",
  "NORMAL",
  "HIGH",
  "URGENT",
];

export function MaintenanceListPage() {
  const [status, setStatus] = React.useState<MaintenanceTicketStatus | "">("");
  const [priority, setPriority] = React.useState<MaintenancePriority | "">("");
  const [search, setSearch] = React.useState("");
  const [openDialog, setOpenDialog] = React.useState(false);
  const [detailId, setDetailId] = React.useState<string | null>(null);

  const { data, isLoading, error } = useMaintenanceList({
    status: status || undefined,
    priority: priority || undefined,
    per_page: 50,
  });

  const items = data?.data ?? [];

  const filtered = items.filter((t) => {
    if (!search) return true;
    const q = search.toLowerCase();
    return (
      t.title.toLowerCase().includes(q) ||
      t.description.toLowerCase().includes(q) ||
      t.room_id.toLowerCase().includes(q)
    );
  });

  // KPI roll-up over the current page (the API does not expose an
  // aggregate endpoint for tickets — values are based on the current
  // page only, not the whole tenant).
  const counts = React.useMemo(() => {
    const c: Record<MaintenanceTicketStatus, number> = {
      OPEN: 0,
      IN_PROGRESS: 0,
      RESOLVED: 0,
      CLOSED: 0,
      CANCELLED: 0,
    };
    items.forEach((t) => (c[t.status] += 1));
    return c;
  }, [items]);

  if (isLoading) {
    return <PageSpinner label="Chargement des tickets de maintenance…" />;
  }

  if (error) {
    return (
      <PageError kind="load" description={friendlyApiMessage(error.message)} />
    );
  }

  return (
    <div className="space-y-8">
      <PageHeader
        kicker="Module 16"
        title="Maintenance"
        description="Suivez les pannes signalées par les équipes terrain. L'ouverture d'un ticket bloque automatiquement la chambre (raison : MAINTENANCE) ; la clôture la remet en service si aucun autre ticket n'est ouvert."
        actions={
          <Button
            variant="gold"
            leftIcon={<Plus className="h-4 w-4" />}
            onClick={() => setOpenDialog(true)}
          >
            Nouveau ticket
          </Button>
        }
      />

      {/* KPI roll-up */}
      <div className="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
        {STATUS_OPTIONS.map((s) => (
          <StatCard
            key={s}
            label={TICKET_STATUS_LABELS[s]}
            value={counts[s].toString()}
            icon={<Wrench className="h-4 w-4" />}
          />
        ))}
      </div>

      {/* Toolbar */}
      <Card>
        <CardContent className="flex flex-col gap-4 p-5 sm:flex-row sm:items-center">
          <div className="relative flex-1">
            <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-ink-400" />
            <Input
              value={search}
              onChange={(e) => setSearch(e.target.value)}
              placeholder="Rechercher dans le titre, description ou chambre…"
              className="pl-9"
            />
          </div>
          <Select
            value={status}
            onChange={(e) =>
              setStatus(e.target.value as MaintenanceTicketStatus | "")
            }
            className="sm:w-56"
          >
            <option value="">Tous les statuts</option>
            {STATUS_OPTIONS.map((s) => (
              <option key={s} value={s}>
                {TICKET_STATUS_LABELS[s]}
              </option>
            ))}
          </Select>
          <Select
            value={priority}
            onChange={(e) =>
              setPriority(e.target.value as MaintenancePriority | "")
            }
            className="sm:w-44"
          >
            <option value="">Toutes priorités</option>
            {PRIORITY_OPTIONS.map((p) => (
              <option key={p} value={p}>
                {PRIORITY_LABELS[p]}
              </option>
            ))}
          </Select>
          {(status || priority || search) && (
            <Button
              variant="ghost"
              size="sm"
              leftIcon={<X className="h-3.5 w-3.5" />}
              onClick={() => {
                setStatus("");
                setPriority("");
                setSearch("");
              }}
            >
              Réinitialiser
            </Button>
          )}
        </CardContent>
      </Card>

      {/* List */}
      <p className="text-xs text-ink-500">
        <span className="font-mono tabular-nums text-ink-900">
          {filtered.length}
        </span>{" "}
        ticket{filtered.length > 1 ? "s" : ""}
        {filtered.length !== items.length && (
          <> · filtré sur {items.length}</>
        )}
      </p>

      {filtered.length === 0 ? (
        <EmptyState
          icon={<Wrench className="h-6 w-6" />}
          title="Aucun ticket"
          description={
            items.length === 0
              ? "L'établissement n'a aucun ticket de maintenance en cours."
              : "Aucun ticket ne correspond à vos critères."
          }
          action={
            items.length === 0 && (
              <Button
                variant="gold"
                leftIcon={<Plus className="h-4 w-4" />}
                onClick={() => setOpenDialog(true)}
              >
                Ouvrir un ticket
              </Button>
            )
          }
        />
      ) : (
        <Card>
          <table className="w-full">
            <thead>
              <tr className="border-b border-ink-100">
                <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Ticket
                </th>
                <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Chambre
                </th>
                <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Statut
                </th>
                <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Priorité
                </th>
                <th className="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Ouvert
                </th>
              </tr>
            </thead>
            <tbody className="divide-y divide-ink-100">
              {filtered.map((t) => (
                <TicketRow
                  key={t.id}
                  ticket={t}
                  onSelect={() => setDetailId(t.id)}
                />
              ))}
            </tbody>
          </table>
        </Card>
      )}

      <OpenTicketDialog
        open={openDialog}
        onClose={() => setOpenDialog(false)}
      />

      {detailId && (
        <TicketDetailSheet
          ticketId={detailId}
          open={detailId !== null}
          onClose={() => setDetailId(null)}
        />
      )}
    </div>
  );
}

function TicketRow({
  ticket,
  onSelect,
}: {
  ticket: MaintenanceTicket;
  onSelect: () => void;
}) {
  return (
    <tr
      onClick={onSelect}
      className="cursor-pointer transition-colors hover:bg-canvas-subtle/60"
    >
      <td className="px-6 py-4">
        <div className="flex items-start gap-2">
          <div className="min-w-0 flex-1">
            <p className="font-display text-xl text-ink-900 leading-tight">
              {ticket.title}
            </p>
            <p className="mt-0.5 line-clamp-1 text-xs text-ink-500">
              {ticket.description}
            </p>
          </div>
          {/* Chantier 16 — Vague 2 (M2-14 / M16-3) : badge «
              Critique » rouge — visible immédiatement dans la
              liste pour qu'un opérateur puisse distinguer un
              ticket bloquant d'un ticket de confort. Sans cette
              indication, une chambre peut rester bloquée
              silencieusement alors que le ticket est « juste
              ouvert ». */}
          {ticket.is_critical ? (
            <span
              className="inline-flex shrink-0 items-center gap-1 rounded-md border border-ruby-200 bg-ruby-50 px-2 py-0.5 text-xs font-medium text-ruby-700"
              title="Ce ticket bloque la chambre à la vente (sécurité, hygiène, dégât des eaux non confiné, panne électrique majeure)."
            >
              <AlertCircle className="h-3 w-3" />
              Critique
            </span>
          ) : null}
        </div>
      </td>
      <td className="px-6 py-4 text-sm text-ink-700">
        {/* Chantier 16 — Vague 2 (audit UI 17 août 2026) :
            affichage du numéro de chambre (valeur métier) au lieu
            de l'UUID technique. L'UUID reste accessible via
            `ticket.room_id` pour les actions navigateur mais n'est
            pas rendu. Un bouton « Voir » est à la disposition de
            l'opérateur pour ouvrir la fiche chambre au besoin. */}
        {ticket.room_number ? (
          <span className="font-medium">
            Chambre {ticket.room_number}
            {ticket.room_floor !== null && ticket.room_floor !== undefined ? (
              <span className="ml-1 text-xs text-ink-500">
                · étage {ticket.room_floor}
              </span>
            ) : null}
          </span>
        ) : (
          <span className="text-xs text-ink-500">—</span>
        )}
      </td>
      <td className="px-6 py-4">
        <Badge variant={STATUS_TONE[ticket.status]}>
          {TICKET_STATUS_LABELS[ticket.status]}
        </Badge>
      </td>
      <td className="px-6 py-4">
        <span className="text-sm text-ink-700">
          {PRIORITY_LABELS[ticket.priority]}
        </span>
      </td>
      <td className="px-6 py-4 text-xs text-ink-500 tabular-nums">
        {formatDate(ticket.opened_at)}
      </td>
    </tr>
  );
}
