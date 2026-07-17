"use client";

import * as React from "react";
import { Wrench, X } from "lucide-react";
import {
  Button,
  Input,
  Textarea,
  Select,
  Field,
  Sheet,
} from "@/presentation/primitives";
import { useOpenMaintenanceTicket } from "./use-maintenance-mutations";
import { useRoomList } from "@/features/rooms/presentation/use-room-list";
import {
  PRIORITY_LABELS,
  PRIORITY_TONE,
} from "../domain/maintenance";
import { cn } from "@hotel-erp/utils";
import type { MaintenancePriority } from "@hotel-erp/domain-types";

const PRIORITY_OPTIONS: MaintenancePriority[] = [
  "LOW",
  "NORMAL",
  "HIGH",
  "URGENT",
];

export interface OpenTicketDialogProps {
  open: boolean;
  onClose: () => void;
  defaultRoomId?: string;
}

/**
 * Modal for opening a maintenance ticket.
 *
 * Form fields mirror `OpenMaintenanceTicketRequest` rules:
 *   room_id      required, uuid, fetched from the live rooms list
 *   title        required, 3..128 chars
 *   description  required, 5..2000 chars
 *   priority     one of LOW/NORMAL/HIGH/URGENT (default NORMAL)
 *   category     optional, max 64 chars
 *   assigned_to  optional, uuid (NOT exposed in UI — see backlog)
 */
export function OpenTicketDialog({
  open,
  onClose,
  defaultRoomId,
}: OpenTicketDialogProps) {
  const { data: roomsResp } = useRoomList({ per_page: 100 });
  const rooms = roomsResp?.data ?? [];
  const open_ = useOpenMaintenanceTicket();

  const [roomId, setRoomId] = React.useState(defaultRoomId ?? "");
  const [title, setTitle] = React.useState("");
  const [description, setDescription] = React.useState("");
  const [priority, setPriority] = React.useState<MaintenancePriority>("NORMAL");
  const [category, setCategory] = React.useState("");
  const [errors, setErrors] = React.useState<Record<string, string>>({});

  React.useEffect(() => {
    if (open) {
      setRoomId(defaultRoomId ?? "");
      setTitle("");
      setDescription("");
      setPriority("NORMAL");
      setCategory("");
      setErrors({});
    }
  }, [open, defaultRoomId]);

  const submit = async (e: React.FormEvent) => {
    e.preventDefault();
    const localErrors: Record<string, string> = {};
    if (!roomId) localErrors.room_id = "Sélectionnez une chambre.";
    if (title.trim().length < 3) {
      localErrors.title = "Le titre doit contenir au moins 3 caractères.";
    }
    if (description.trim().length < 5) {
      localErrors.description = "Décrivez la panne (5 caractères minimum).";
    }
    setErrors(localErrors);
    if (Object.keys(localErrors).length > 0) return;

    open_.mutate(
      {
        room_id: roomId,
        title: title.trim(),
        description: description.trim(),
        priority,
        category: category.trim() || null,
      },
      {
        onSuccess: () => onClose(),
      },
    );
  };

  return (
    <Sheet
      open={open}
      onClose={onClose}
      title="Ouvrir un ticket de maintenance"
      description="La chambre sera bloquée automatiquement jusqu'à clôture."
    >
      <form onSubmit={submit} className="flex flex-col gap-5 px-6 pb-8 pt-6">
        <Field label="Chambre concernée" required error={errors.room_id}>
          <Select
            value={roomId}
            onChange={(e) => setRoomId(e.target.value)}
            invalid={!!errors.room_id}
          >
            <option value="">— Sélectionner —</option>
            {rooms.map((r) => (
              <option key={r.id} value={r.id}>
                Chambre {r.number} · Étage {r.floor ?? "—"} · {r.status_label ?? r.status}
              </option>
            ))}
          </Select>
        </Field>

        <Field
          label="Titre de la panne"
          required
          error={errors.title}
          hint="Court et explicite (ex. Fuite robinet salle de bain)"
        >
          <Input
            value={title}
            onChange={(e) => setTitle(e.target.value)}
            placeholder="Fuite robinet salle de bain"
            invalid={!!errors.title}
            maxLength={128}
          />
        </Field>

        <Field
          label="Description détaillée"
          required
          error={errors.description}
          hint="Constat, heure d'observation, conséquences…"
        >
          <Textarea
            value={description}
            onChange={(e) => setDescription(e.target.value)}
            rows={4}
            placeholder="Le robinet fuit en continu depuis ce matin…"
            invalid={!!errors.description}
            maxLength={2000}
          />
        </Field>

        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2">
          <Field label="Priorité" required>
            <Select
              value={priority}
              onChange={(e) => setPriority(e.target.value as MaintenancePriority)}
            >
              {PRIORITY_OPTIONS.map((p) => (
                <option key={p} value={p}>
                  {PRIORITY_LABELS[p]}
                </option>
              ))}
            </Select>
          </Field>
          <Field label="Catégorie" optional>
            <Input
              value={category}
              onChange={(e) => setCategory(e.target.value)}
              placeholder="plumbing, electrical, hvac…"
              maxLength={64}
            />
          </Field>
        </div>

        <div className="flex items-start gap-3 rounded-md border border-amber-200 bg-amber-50/50 p-3 text-xs text-amber-900">
          <span
            className={cn(
              "mt-0.5 inline-block h-2 w-2 shrink-0 rounded-full",
              PRIORITY_TONE[priority] === "danger" && "bg-ruby-500",
              PRIORITY_TONE[priority] === "warning" && "bg-amber-500",
              PRIORITY_TONE[priority] === "neutral" && "bg-ink-400",
              PRIORITY_TONE[priority] === "muted" && "bg-ink-300",
            )}
            aria-hidden
          />
          <p>
            Priorité <strong>{PRIORITY_LABELS[priority]}</strong> — SLA cible
            respecté par le backend (URN : 1 h, HIGH : 4 h, NORM : 24 h, LOW : 72 h).
          </p>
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
            isLoading={open_.isPending}
            leftIcon={<Wrench className="h-4 w-4" />}
          >
            Ouvrir le ticket
          </Button>
        </div>
      </form>
    </Sheet>
  );
}
