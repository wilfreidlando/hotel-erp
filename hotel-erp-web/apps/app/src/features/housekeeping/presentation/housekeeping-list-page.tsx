"use client";

import * as React from "react";
import {
  Plus,
  Play,
  CheckCircle2,
  ShieldCheck,
  Ban,
  ListChecks,
  CalendarDays,
  RotateCcw,
  UserCog,
  AlertOctagon,
  Wand2,
} from "lucide-react";
import {
  PageHeader,
  Button,
  Input,
  Select,
  Card,
  CardContent,
  Badge,
  PageSpinner,
  EmptyState,
  Modal,
  Field,
  Textarea,
  useToast,
  PageError,
} from "@/presentation/primitives";
import { useEstablishmentId } from "@hotel-erp/state";
import { useSessionContext } from "@/application/session/session-provider";
import { useUserList } from "@/features/identity/hooks";
import {
  useHousekeepingTaskList,
  usePlanHousekeepingTask,
  useStartHousekeepingTask,
  useCompleteHousekeepingTask,
  useInspectHousekeepingTask,
  useCancelHousekeepingTask,
  useRejectHousekeepingInspection,
  useReassignHousekeepingTask,
  useSignalMaintenanceAnomaly,
  useGenerateDailyHousekeepingPlan,
} from "../hooks";
import { useRoomList } from "@/features/rooms/presentation/use-room-list";
import { useStockItems } from "@/features/inventory/hooks";
import { UNIT_LABELS } from "@/presentation/formatters";
import { friendlyApiMessage } from "@/presentation/use-api-error";
import type {
  HousekeepingTask,
  HousekeepingTaskPriority,
  HousekeepingTaskStatus,
  HousekeepingTaskType,
} from "@hotel-erp/domain-types";

const STATUSES: HousekeepingTaskStatus[] = [
  "PENDING",
  "IN_PROGRESS",
  "COMPLETED",
  "INSPECTED",
  "CANCELLED",
];

const STATUS_LABEL: Record<HousekeepingTaskStatus, string> = {
  PENDING: "À faire",
  IN_PROGRESS: "En cours",
  COMPLETED: "À inspecter",
  INSPECTED: "Inspectée",
  CANCELLED: "Annulée",
};

const STATUS_TONE: Record<
  HousekeepingTaskStatus,
  "muted" | "warning" | "info" | "success"
> = {
  PENDING: "muted",
  IN_PROGRESS: "warning",
  COMPLETED: "info",
  INSPECTED: "success",
  CANCELLED: "muted",
};

const TYPES: HousekeepingTaskType[] = [
  "STANDARD_CLEAN",
  "TURNOVER_CLEAN",
  "DEEP_CLEAN",
  "INSPECTION",
  "TOUCH_UP",
];

const TYPE_LABEL: Record<HousekeepingTaskType, string> = {
  STANDARD_CLEAN: "Standard",
  TURNOVER_CLEAN: "Recouche",
  DEEP_CLEAN: "Grand nettoyage",
  INSPECTION: "Inspection",
  TOUCH_UP: "Retouche",
};

const PRIORITIES: HousekeepingTaskPriority[] = [
  "LOW",
  "NORMAL",
  "HIGH",
  "URGENT",
];

/**
 * Module 15 — Housekeeping planning & tracking (Sprint 4).
 *
 * Single-screen view for the housekeeping team:
 *   - Daily filter (default = today)
 *   - Status filter
 *   - Per-row actions gated by the backend state machine
 *   - Plan new task drawer (room + type + priority + window)
 *
 * The "Suivi terrain (mobile)" interface from the CDC is a future
 * sprint (different surface — currently this single page covers
 * both planning and execution).
 */
export function HousekeepingListPage() {
  const establishmentId = useEstablishmentId();
  const [date, setDate] = React.useState<string>(
    new Date().toISOString().slice(0, 10),
  );
  const [status, setStatus] = React.useState<HousekeepingTaskStatus | "">("");
  const [open, setOpen] = React.useState(false);
  const [detail, setDetail] = React.useState<HousekeepingTask | null>(null);

  const { data, isLoading, error } = useHousekeepingTaskList({
    scheduled_date: date,
    status: status || undefined,
  });
  const { data: roomsResp } = useRoomList({ per_page: 200 });
  const generateDaily = useGenerateDailyHousekeepingPlan();

  const items = data ?? [];
  const rooms = roomsResp?.data ?? [];
  const counts = React.useMemo(() => {
    const c: Record<HousekeepingTaskStatus, number> = {
      PENDING: 0,
      IN_PROGRESS: 0,
      COMPLETED: 0,
      INSPECTED: 0,
      CANCELLED: 0,
    };
    items.forEach((t) => (c[t.status] += 1));
    return c;
  }, [items]);

  return (
    <div className="space-y-8">
      <PageHeader
        title="Housekeeping"
        description="Plan de nettoyage du jour, suivi des agents en cours, inspection qualité. Une chambre libérée sale génère une tâche par défaut."
        actions={
          <div className="flex items-center gap-2">
            <Button
              variant="outline"
              leftIcon={<Wand2 className="h-4 w-4" />}
              onClick={() => generateDaily.mutate(undefined)}
              isLoading={generateDaily.isPending}
              disabled={!establishmentId}
            >
              Générer planning du jour
            </Button>
            <Button
              variant="gold"
              leftIcon={<Plus className="h-4 w-4" />}
              onClick={() => setOpen(true)}
              disabled={!establishmentId}
            >
              Planifier une tâche
            </Button>
          </div>
        }
      />

      <Card>
        <CardContent className="flex flex-col gap-4 p-5 sm:flex-row sm:items-center">
          <div className="flex items-center gap-2 text-sm">
            <CalendarDays className="h-4 w-4 text-ink-500" />
            <Input
              type="date"
              value={date}
              onChange={(e) => setDate(e.target.value)}
              className="w-44"
            />
          </div>
          <Select
            value={status}
            onChange={(e) =>
              setStatus(e.target.value as HousekeepingTaskStatus | "")
            }
            className="sm:w-48"
          >
            <option value="">Tous les statuts</option>
            {STATUSES.map((s) => (
              <option key={s} value={s}>
                {STATUS_LABEL[s]}
              </option>
            ))}
          </Select>
          {establishmentId ? (
            <span className="text-xs text-ink-500">
              Établissement courant
            </span>
          ) : (
            <em className="text-xs text-ruby-600">
              Aucun établissement actif
            </em>
          )}
        </CardContent>
      </Card>

      <div className="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
        {STATUSES.map((s) => (
          <Card key={s}>
            <CardContent className="p-4">
              <p className="text-[10px] font-medium uppercase tracking-[0.18em] text-ink-500">
                {STATUS_LABEL[s]}
              </p>
              <p className="mt-2 font-display text-display-sm tabular-nums text-ink-900">
                {counts[s]}
              </p>
            </CardContent>
          </Card>
        ))}
      </div>

      {isLoading && <PageSpinner label="Chargement du planning…" />}
      {error && (
        <PageError kind="load" description={friendlyApiMessage(error)} />
      )}
      {!isLoading && !error && items.length === 0 && (
        <EmptyState
          icon={<ListChecks className="h-6 w-6" />}
          title="Aucune tâche prévue"
          description="Aucune tâche de ménage planifiée pour cette journée."
        />
      )}
      {!isLoading && items.length > 0 && (
        <Card>
          <table className="w-full">
            <thead>
              <tr className="border-b border-ink-100">
                <th className="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Heure
                </th>
                <th className="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Chambre
                </th>
                <th className="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Type
                </th>
                <th className="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Statut
                </th>
                <th className="px-4 py-3 text-left text-xs font-medium uppercase tracking-wider text-ink-500">
                  Assigné
                </th>
                <th className="px-4 py-3 text-right text-xs font-medium uppercase tracking-wider text-ink-500">
                  Actions
                </th>
              </tr>
            </thead>
            <tbody className="divide-y divide-ink-100">
              {items.map((t) => (
                <TaskRow
                  key={t.id}
                  task={t}
                  onOpen={() => setDetail(t)}
                />
              ))}
            </tbody>
          </table>
        </Card>
      )}

      <PlanTaskSheet
        open={open}
        rooms={rooms}
        onClose={() => setOpen(false)}
        defaultDate={date}
      />
      {detail && (
        <TaskDetailSheet
          task={detail}
          onClose={() => setDetail(null)}
        />
      )}
    </div>
  );
}

function TaskRow({
  task,
  onOpen,
}: {
  task: HousekeepingTask;
  onOpen: () => void;
}) {
  return (
    <tr
      onClick={onOpen}
      className="cursor-pointer transition-colors hover:bg-canvas-subtle/60"
    >
      <td className="whitespace-nowrap px-4 py-3 font-mono text-xs text-ink-700">
        {task.scheduled_window_start ?? "—"}
        {task.scheduled_window_end ? ` → ${task.scheduled_window_end}` : ""}
      </td>
      <td className="whitespace-nowrap px-4 py-3 font-mono text-xs text-ink-700">
        {task.room_number ?? `Chambre #${task.room_id.slice(0, 6)}`}
      </td>
      <td className="px-4 py-3 text-sm text-ink-700">
        {task.type_label}
      </td>
      <td className="px-4 py-3">
        <Badge variant={STATUS_TONE[task.status]}>
          {task.status_label}
        </Badge>
      </td>
      <td className="px-4 py-3 font-mono text-xs text-ink-500">
        {task.assigned_to_user_name ?? (task.assigned_to_user_id ? "À assigner" : "Non assigné")}
      </td>
      <td className="px-4 py-3 text-right">
        <Button variant="ghost" size="sm">
          Détails
        </Button>
      </td>
    </tr>
  );
}

function PlanTaskSheet({
  open,
  rooms,
  onClose,
  defaultDate,
}: {
  open: boolean;
  rooms: { id: string; number: string }[];
  onClose: () => void;
  defaultDate: string;
}) {
  const plan = usePlanHousekeepingTask();
  const [roomId, setRoomId] = React.useState("");
  const [type, setType] = React.useState<HousekeepingTaskType>("STANDARD_CLEAN");
  const [priority, setPriority] = React.useState<HousekeepingTaskPriority>("NORMAL");
  const [scheduledDate, setScheduledDate] = React.useState(defaultDate);
  const [start, setStart] = React.useState("09:00");
  const [end, setEnd] = React.useState("10:00");
  const [notes, setNotes] = React.useState("");
  const [errors, setErrors] = React.useState<Record<string, string>>({});

  React.useEffect(() => {
    if (open) {
      setScheduledDate(defaultDate);
      setRoomId("");
      setType("STANDARD_CLEAN");
      setPriority("NORMAL");
      setStart("09:00");
      setEnd("10:00");
      setNotes("");
      setErrors({});
    }
  }, [open, defaultDate]);

  const submit = (e: React.FormEvent) => {
    e.preventDefault();
    const local: Record<string, string> = {};
    if (!roomId) local.room_id = "Sélectionnez une chambre.";
    if (!scheduledDate) local.scheduled_date = "Date requise.";
    setErrors(local);
    if (Object.keys(local).length > 0) return;
    plan.mutate(
      {
        room_id: roomId,
        type,
        priority,
        scheduled_date: scheduledDate,
        scheduled_window_start: start || null,
        scheduled_window_end: end || null,
        notes: notes.trim() || null,
      },
      { onSuccess: onClose },
    );
  };

  if (!open) return null;

  return (
    <Modal size="lg"
      open
      onClose={onClose}
      title="Planifier une tâche de ménage"
      description="L'agent assigné reçoit la notification dans son suivi terrain."
    >
      <form onSubmit={submit} className="flex flex-col gap-4 px-6 pb-8 pt-6">
        <Field label="Chambre" required error={errors.room_id}>
          <Select
            value={roomId}
            onChange={(e) => setRoomId(e.target.value)}
            invalid={!!errors.room_id}
          >
            <option value="">— Sélectionner —</option>
            {rooms.map((r) => (
              <option key={r.id} value={r.id}>
                Chambre {r.number}
              </option>
            ))}
          </Select>
        </Field>
        <div className="grid grid-cols-2 gap-4">
          <Field label="Type" required>
            <Select
              value={type}
              onChange={(e) => setType(e.target.value as HousekeepingTaskType)}
            >
              {TYPES.map((t) => (
                <option key={t} value={t}>
                  {TYPE_LABEL[t]}
                </option>
              ))}
            </Select>
          </Field>
          <Field label="Priorité" required>
            <Select
              value={priority}
              onChange={(e) => setPriority(e.target.value as HousekeepingTaskPriority)}
            >
              {PRIORITIES.map((p) => (
                <option key={p} value={p}>
                  {p}
                </option>
              ))}
            </Select>
          </Field>
        </div>
        <div className="grid grid-cols-3 gap-4">
          <Field label="Date" required error={errors.scheduled_date}>
            <Input
              type="date"
              value={scheduledDate}
              onChange={(e) => setScheduledDate(e.target.value)}
              invalid={!!errors.scheduled_date}
            />
          </Field>
          <Field label="Début">
            <Input
              type="time"
              value={start}
              onChange={(e) => setStart(e.target.value)}
            />
          </Field>
          <Field label="Fin">
            <Input
              type="time"
              value={end}
              onChange={(e) => setEnd(e.target.value)}
            />
          </Field>
        </div>
        <Field label="Notes" optional>
          <textarea
            value={notes}
            onChange={(e) => setNotes(e.target.value)}
            rows={3}
            maxLength={2000}
            className="w-full rounded-md border border-ink-200 bg-canvas px-3.5 py-2.5 text-sm text-ink-900 placeholder:text-ink-400 focus:outline-none focus:ring-2 focus:ring-gold-500 focus:ring-offset-2 focus:ring-offset-canvas"
            placeholder="Instructions spécifiques (ex. lit bébé, produits hypoallergéniques)…"
          />
        </Field>
        <div className="mt-2 flex items-center justify-end gap-3">
          <Button type="button" variant="outline" onClick={onClose}>
            Annuler
          </Button>
          <Button type="submit" variant="primary" isLoading={plan.isPending}>
            Planifier
          </Button>
        </div>
      </form>
    </Modal>
  );
}

function TaskDetailSheet({
  task,
  onClose,
}: {
  task: HousekeepingTask;
  onClose: () => void;
}) {
  const toast = useToast();
  const start = useStartHousekeepingTask();
  const complete = useCompleteHousekeepingTask();
  const inspect = useInspectHousekeepingTask();
  const reject = useRejectHousekeepingInspection();
  const reassign = useReassignHousekeepingTask();
  const signal = useSignalMaintenanceAnomaly();
  const cancel = useCancelHousekeepingTask();
  const [actualMinutes, setActualMinutes] = React.useState("30");
  const [productsUsed, setProductsUsed] = React.useState<
    Array<{ stock_item_id: string; quantity: string }>
  >([]);
  const [newProductId, setNewProductId] = React.useState("");
  const [newProductQty, setNewProductQty] = React.useState("");
  const stockItems = useStockItems();
  const [inspectionNotes, setInspectionNotes] = React.useState("");
  const [cancelReason, setCancelReason] = React.useState("");
  const [rejectReason, setRejectReason] = React.useState("");
  const [reassignTo, setReassignTo] = React.useState("");
  const [anomalyTitle, setAnomalyTitle] = React.useState("");
  const [anomalyDesc, setAnomalyDesc] = React.useState("");
  const [activeFlow, setActiveFlow] = React.useState<
    "complete" | "inspect" | "reject" | "reassign" | "anomaly" | "cancel" | null
  >(null);

  React.useEffect(() => {
    if (task) {
      setActualMinutes(String(task.actual_minutes ?? 30));
      setProductsUsed([]);
      setNewProductId("");
      setNewProductQty("");
      setInspectionNotes("");
      setCancelReason("");
      setRejectReason("");
      setReassignTo(task.assigned_to_user_id ?? "");
      setAnomalyTitle("");
      setAnomalyDesc("");
      setActiveFlow(null);
    }
  }, [task.id]);

  const handleAction = () => {
    if (!task || !activeFlow) return;
    if (activeFlow === "complete") {
      complete.mutate(
        {
          id: task.id,
          actual_minutes: Number(actualMinutes) || 0,
          products_used: productsUsed.map((p) => ({
            stock_item_id: p.stock_item_id,
            quantity: Number(p.quantity),
          })),
        },
        { onSuccess: onClose },
      );
    } else if (activeFlow === "inspect") {
      inspect.mutate(
        { id: task.id, inspection_notes: inspectionNotes.trim() || undefined },
        { onSuccess: onClose },
      );
    } else if (activeFlow === "reject") {
      if (rejectReason.trim() === "") {
        toast.error("Une raison est obligatoire pour rejeter l'inspection.");
        return;
      }
      reject.mutate(
        { id: task.id, reason: rejectReason.trim() },
        { onSuccess: onClose },
      );
    } else if (activeFlow === "reassign") {
      reassign.mutate(
        {
          id: task.id,
          assignedToUserId: reassignTo.trim() || null,
        },
        { onSuccess: onClose },
      );
    } else if (activeFlow === "anomaly") {
      if (anomalyTitle.trim() === "" || anomalyDesc.trim() === "") {
        toast.error("Titre et description requis pour signaler une anomalie.");
        return;
      }
      signal.mutate(
        {
          id: task.id,
          title: anomalyTitle.trim(),
          description: anomalyDesc.trim(),
        },
        { onSuccess: onClose },
      );
    } else if (activeFlow === "cancel") {
      cancel.mutate(
        { id: task.id, reason: cancelReason.trim() || undefined },
        { onSuccess: onClose },
      );
    }
  };

  const { session } = useSessionContext();
  const staffList = useUserList();

  const canStart = task.status === "PENDING";
  const canComplete = task.status === "IN_PROGRESS";
  // Chantier 24 — M15-É9 (règle A10) : l'agent qui a nettoyé ne
  // valide jamais sa propre inspection — même garde que le backend
  // (InspectHousekeepingTaskAction).
  const isSelfInspection =
    task.assigned_to_user_id !== null && task.assigned_to_user_id === session?.user.id;
  const canInspect = task.status === "COMPLETED" && !isSelfInspection;
  const canReject = task.status === "COMPLETED"; // rework loop (CDC § 5)
  const canSignal = !task.is_terminal; // agent can flag anomaly mid-clean
  const canReassign = !task.is_terminal;
  const canCancel = !task.is_terminal;
  const isPending =
    start.isPending ||
    complete.isPending ||
    inspect.isPending ||
    reject.isPending ||
    reassign.isPending ||
    signal.isPending ||
    cancel.isPending;

  return (
    <Modal size="lg"
      open
      onClose={onClose}
      title={task.status_label}
      description={`${task.type_label} · priorité ${task.priority}`}
    >
      <div className="flex flex-col gap-5 px-6 pb-8 pt-6">
        <div className="grid grid-cols-2 gap-4 text-xs">
          <Meta
            label="Chambre"
            value={task.room_number ?? `Chambre #${task.room_id.slice(0, 6)}`}
          />
          <Meta
            label="Date prévue"
            value={task.scheduled_date ?? "—"}
          />
          <Meta
            label="Plage"
            value={
              task.scheduled_window_start
                ? `${task.scheduled_window_start} → ${task.scheduled_window_end ?? "—"}`
                : "—"
            }
          />
          <Meta
            label="Assigné à"
            value={
              task.assigned_to_user_name ??
              (task.assigned_to_user_id ? "À assigner" : "Non assigné")
            }
          />
          {task.actual_minutes !== null && (
            <Meta
              label="Durée réelle"
              value={`${task.actual_minutes} min`}
            />
          )}
          {task.started_at && (
            <Meta
              label="Démarré le"
              value={new Date(task.started_at).toLocaleString("fr-FR")}
            />
          )}
          {task.completed_at && (
            <Meta
              label="Terminé le"
              value={new Date(task.completed_at).toLocaleString("fr-FR")}
            />
          )}
          {task.inspected_at && (
            <Meta
              label="Inspecté le"
              value={new Date(task.inspected_at).toLocaleString("fr-FR")}
            />
          )}
        </div>

        {task.notes && (
          <div className="rounded-md border border-ink-100 bg-canvas-subtle/30 p-3 text-sm">
            <p className="text-[10px] font-medium uppercase tracking-wider text-ink-400">
              Notes
            </p>
            <p className="mt-1 whitespace-pre-line text-ink-700">{task.notes}</p>
          </div>
        )}

        {task.is_anomaly_signaled && task.maintenance_ticket_id && (
          <div className="rounded-md border border-amber-200 bg-amber-50/50 p-3 text-xs text-amber-900">
            ⚠ Anomalie signalée vers la Maintenance (ticket{" "}
            <span className="font-mono">
              {task.maintenance_ticket_reference ?? `T-${task.maintenance_ticket_id.slice(0, 6)}`}
            </span>
            ).
          </div>
        )}

        <hr className="border-ink-100" />

        <div className="flex flex-wrap items-center gap-2">
          {canStart && (
            <Button
              variant="outline"
              size="sm"
              leftIcon={<Play className="h-3.5 w-3.5" />}
              onClick={() => start.mutate(task.id, { onSuccess: onClose })}
              isLoading={start.isPending}
            >
              Démarrer
            </Button>
          )}
          {canComplete && (
            <Button
              variant={activeFlow === "complete" ? "primary" : "outline"}
              size="sm"
              leftIcon={<CheckCircle2 className="h-3.5 w-3.5" />}
              onClick={() =>
                setActiveFlow(activeFlow === "complete" ? null : "complete")
              }
            >
              Terminer
            </Button>
          )}
          {canInspect && (
            <Button
              variant={activeFlow === "inspect" ? "primary" : "outline"}
              size="sm"
              leftIcon={<ShieldCheck className="h-3.5 w-3.5" />}
              onClick={() =>
                setActiveFlow(activeFlow === "inspect" ? null : "inspect")
              }
            >
              Inspecter
            </Button>
          )}
          {task.status === "COMPLETED" && isSelfInspection && (
            <p className="text-xs text-ink-500">
              Vous ne pouvez pas inspecter une chambre que vous avez vous-même nettoyée —
              demandez à la gouvernante ou à un autre agent.
            </p>
          )}
          {canReject && (
            <Button
              variant={activeFlow === "reject" ? "destructive" : "outline"}
              size="sm"
              leftIcon={<RotateCcw className="h-3.5 w-3.5" />}
              onClick={() =>
                setActiveFlow(activeFlow === "reject" ? null : "reject")
              }
            >
              Rejeter
            </Button>
          )}
          {canSignal && (
            <Button
              variant={activeFlow === "anomaly" ? "warning" : "outline"}
              size="sm"
              leftIcon={<AlertOctagon className="h-3.5 w-3.5" />}
              onClick={() =>
                setActiveFlow(activeFlow === "anomaly" ? null : "anomaly")
              }
            >
              Signaler une anomalie
            </Button>
          )}
          {canReassign && (
            <Button
              variant={activeFlow === "reassign" ? "primary" : "outline"}
              size="sm"
              leftIcon={<UserCog className="h-3.5 w-3.5" />}
              onClick={() =>
                setActiveFlow(activeFlow === "reassign" ? null : "reassign")
              }
            >
              Réassigner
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

        {task.rework_count > 0 && (
          <div className="rounded-md border border-amber-200 bg-amber-50/40 p-3 text-xs text-amber-900">
            ↻ Cette tâche a été reprise{" "}
            <strong>{task.rework_count}</strong> fois. KPI de qualité
            chambre / gouvernante.
          </div>
        )}

        {activeFlow === "reject" && (
          <Field
            label="Raison du rejet (anomalie à reprendre)"
            required
            hint="La chambre repasse en attente de nettoyage."
          >
            <Textarea
              value={rejectReason}
              onChange={(e) => setRejectReason(e.target.value)}
              rows={2}
              maxLength={2000}
            />
          </Field>
        )}
        {activeFlow === "reassign" && (
          <Field
            label="Assigné à"
            hint="Aucune sélection = désassigne la tâche."
          >
            <Select
              value={reassignTo}
              onChange={(e) => setReassignTo(e.target.value)}
              className="w-full"
            >
              <option value="">Non assigné</option>
              {(staffList.data?.data ?? []).map((u) => (
                <option key={u.id} value={u.id}>{u.name}</option>
              ))}
            </Select>
          </Field>
        )}
        {activeFlow === "anomaly" && (
          <div className="flex flex-col gap-3">
            <Field
              label="Titre de l'anomalie"
              required
              hint="Un ticket de maintenance est créé et lié à cette chambre."
            >
              <Input
                value={anomalyTitle}
                onChange={(e) => setAnomalyTitle(e.target.value)}
                placeholder="Robinet fuit, chambre 304"
                maxLength={128}
              />
            </Field>
            <Field label="Description" required>
              <Textarea
                value={anomalyDesc}
                onChange={(e) => setAnomalyDesc(e.target.value)}
                rows={3}
                maxLength={2000}
                placeholder="Constat lors du nettoyage — fuite sous le lavabo côté fenêtre."
              />
            </Field>
          </div>
        )}

        {activeFlow === "complete" && (
          <>
            <Field
              label="Durée réelle (minutes)"
              required
              hint="Sert au suivi de la charge de travail de l'équipe."
            >
              <Input
                type="number"
                min={1}
                max={600}
                value={actualMinutes}
                onChange={(e) => setActualMinutes(e.target.value)}
              />
            </Field>
            <Field
              label="Produits utilisés"
              optional
              hint="Décrémente le stock de l'entrepôt housekeeping."
            >
              <div className="flex gap-2">
                <Select
                  value={newProductId}
                  onChange={(e) => setNewProductId(e.target.value)}
                  className="flex-1"
                >
                  <option value="">— Produit —</option>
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
                  value={newProductQty}
                  onChange={(e) => setNewProductQty(e.target.value)}
                  className="w-24"
                />
                <Button
                  type="button"
                  variant="outline"
                  size="sm"
                  onClick={() => {
                    if (!newProductId || !newProductQty) return;
                    setProductsUsed((prev) => [
                      ...prev,
                      { stock_item_id: newProductId, quantity: newProductQty },
                    ]);
                    setNewProductId("");
                    setNewProductQty("");
                  }}
                >
                  Ajouter
                </Button>
              </div>
              {productsUsed.length > 0 && (
                <ul className="mt-2 divide-y divide-ink-100 rounded-md border border-ink-100">
                  {productsUsed.map((p, idx) => {
                    const item = stockItems.data?.data?.find((i) => i.id === p.stock_item_id);
                    return (
                      <li
                        key={idx}
                        className="flex items-center justify-between px-3 py-2 text-sm"
                      >
                        <span>
                          {item?.name ?? "Produit"} — {p.quantity}
                          {item ? ` ${UNIT_LABELS[item.unit]}` : ""}
                        </span>
                        <button
                          type="button"
                          onClick={() =>
                            setProductsUsed((prev) => prev.filter((_, i) => i !== idx))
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
        {activeFlow === "inspect" && (
          <Field label="Notes d'inspection" optional>
            <textarea
              value={inspectionNotes}
              onChange={(e) => setInspectionNotes(e.target.value)}
              rows={3}
              maxLength={2000}
              className="w-full rounded-md border border-ink-200 bg-canvas px-3.5 py-2.5 text-sm text-ink-900 focus:outline-none focus:ring-2 focus:ring-gold-500 focus:ring-offset-2 focus:ring-offset-canvas"
            />
          </Field>
        )}
        {activeFlow === "cancel" && (
          <Field label="Raison de l'annulation" optional>
            <textarea
              value={cancelReason}
              onChange={(e) => setCancelReason(e.target.value)}
              rows={2}
              maxLength={2000}
              className="w-full rounded-md border border-ink-200 bg-canvas px-3.5 py-2.5 text-sm text-ink-900 focus:outline-none focus:ring-2 focus:ring-gold-500 focus:ring-offset-2 focus:ring-offset-canvas"
            />
          </Field>
        )}

        {activeFlow && (
          <div className="flex items-center justify-end gap-3">
            <Button
              type="button"
              variant="outline"
              onClick={() => setActiveFlow(null)}
            >
              Annuler
            </Button>
            <Button
              type="button"
              variant={
                activeFlow === "cancel" || activeFlow === "reject"
                  ? "destructive"
                  : activeFlow === "anomaly"
                    ? "warning"
                    : "primary"
              }
              isLoading={isPending}
              onClick={handleAction}
            >
              Confirmer
            </Button>
          </div>
        )}
      </div>
    </Modal>
  );
}

function Meta({ label, value }: { label: string; value: string }) {
  return (
    <div>
      <p className="text-[10px] font-medium uppercase tracking-[0.18em] text-ink-400">
        {label}
      </p>
      <p className="mt-1 font-mono text-xs text-ink-700">{value}</p>
    </div>
  );
}
