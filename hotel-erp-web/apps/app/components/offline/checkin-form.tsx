"use client";

import { useState } from "react";
import { useTranslations } from "next-intl";
import { Clock, CheckCircle2 } from "lucide-react";
import { Button, Field, Input, Select, Textarea } from "@/components/ui";
import { useOfflineMutation } from "@/hooks/use-offline-mutation";

export interface CheckinFormRoomOption {
  id: string;
  number: string;
  status: string;
}

export interface CheckinFormProps {
  /** Rooms the guest can be assigned to (typically "vacant_clean"). */
  rooms: CheckinFormRoomOption[];
  /** Called after a successful submit (online or queued). */
  onSubmitted?: (result: { queued: boolean }) => void;
  /** Called when the user clicks "Cancel". */
  onCancel?: () => void;
  /** Optional default room (e.g. when the form was opened from a specific room card). */
  defaultRoomId?: string;
}

interface FormState {
  roomId: string;
  guestName: string;
  guestEmail: string;
  checkInDate: string;
  checkOutDate: string;
  notes: string;
}

/**
 * Discriminated union returned by the mutation hook. The form needs
 * to distinguish three outcomes:
 *   - queued  → the call was enqueued for background replay
 *   - synced  → the server accepted the reservation (got an id back)
 *   - error   → the server rejected the call (4xx); surfaced via the
 *               hook's `error` field, not this union
 *
 * The `queued` branch is rendered when the optimistic update
 * callback returns a `{ queued: true }` marker. The hook returns the
 * optimistic value as its result, so the form can detect the queued
 * case synchronously without reading async `isQueued` state.
 */
type CheckinMutationResult = { queued: true } | { id: string };
const QUEUED_MARKER: CheckinMutationResult = { queued: true };

function todayIso(): string {
  return new Date().toISOString().slice(0, 10);
}

function tomorrowIso(): string {
  const d = new Date();
  d.setDate(d.getDate() + 1);
  return d.toISOString().slice(0, 10);
}

/**
 * Inline check-in form used by the reception page.
 *
 * Submits to `/api/v1/reservations` through the canonical
 * `useOfflineMutation` hook (task #3), so the call is queued in
 * IndexedDB when the device is offline and replayed on reconnect.
 * The `optimisticUpdate` callback fires the `hotel-erp:room-pending`
 * DOM event so the parent (room card) can show a "pending" badge
 * while the mutation is queued.
 */
export function CheckinForm({ rooms, onSubmitted, onCancel, defaultRoomId }: CheckinFormProps) {
  const t = useTranslations("offline.checkin");
  const tCommon = useTranslations("common");
  const tRoom = useTranslations("room.assign");
  const [submitted, setSubmitted] = useState<{ queued: boolean } | null>(null);
  const [form, setForm] = useState<FormState>(() => ({
    roomId: defaultRoomId ?? rooms[0]?.id ?? "",
    guestName: "",
    guestEmail: "",
    checkInDate: todayIso(),
    checkOutDate: tomorrowIso(),
    notes: "",
  }));
  const [errors, setErrors] = useState<Partial<Record<keyof FormState, string>>>({});

  const { mutate, isPending, isQueued, error } = useOfflineMutation<
    {
      room_id: string;
      guest_name: string;
      guest_email: string;
      check_in_date: string;
      check_out_date: string;
      notes?: string;
    },
    CheckinMutationResult
  >("/api/v1/reservations", "POST", {
    optimisticUpdate: (input) => {
      // Fire a custom event the room card can listen to so it can
      // show a "pending" badge while the mutation is queued. We also
      // return the QUEUED_MARKER so the synchronous result of
      // `mutate()` discriminates the queued branch from the
      // server-success branch.
      if (typeof window !== "undefined") {
        window.dispatchEvent(
          new CustomEvent("hotel-erp:room-pending", { detail: { roomId: input.room_id } }),
        );
      }
      return QUEUED_MARKER;
    },
  });

  function setField<K extends keyof FormState>(key: K, value: FormState[K]) {
    setForm((prev) => ({ ...prev, [key]: value }));
  }

  function validate(): boolean {
    const next: Partial<Record<keyof FormState, string>> = {};
    if (!form.roomId) next.roomId = t("errors.roomRequired");
    if (!form.guestName.trim()) next.guestName = t("errors.nameRequired");
    if (form.guestEmail && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(form.guestEmail)) {
      next.guestEmail = t("errors.emailInvalid");
    }
    if (!form.checkInDate) next.checkInDate = t("errors.checkInRequired");
    if (!form.checkOutDate) next.checkOutDate = t("errors.checkOutRequired");
    if (form.checkInDate && form.checkOutDate && form.checkOutDate < form.checkInDate) {
      next.checkOutDate = t("errors.checkOutBeforeCheckIn");
    }
    setErrors(next);
    return Object.keys(next).length === 0;
  }

  async function handleSubmit(e: React.FormEvent) {
    e.preventDefault();
    if (!validate()) return;

    const result = await mutate({
      room_id: form.roomId,
      guest_name: form.guestName.trim(),
      guest_email: form.guestEmail.trim(),
      check_in_date: form.checkInDate,
      check_out_date: form.checkOutDate,
      notes: form.notes.trim() || undefined,
    });
    // The optimistic update returns the QUEUED_MARKER when the call
    // is enqueued (offline or online-but-network-error). On online
    // success the hook returns the parsed server response. Anything
    // else (`undefined`, or a non-queued object) is treated as
    // "synced" so the post-submit confirmation renders.
    const queued = result != null && "queued" in result && result.queued === true;
    setSubmitted({ queued });
    onSubmitted?.({ queued });
  }

  if (submitted) {
    return (
      <div
        className="rounded-md border p-3 text-sm"
        style={{
          backgroundColor: submitted.queued ? "var(--color-accent-soft)" : "var(--color-surface-2)",
          borderColor: "var(--color-border)",
          color: "var(--color-ink)",
        }}
        role="status"
        aria-live="polite"
      >
        <div className="flex items-center gap-2">
          {submitted.queued ? (
            <>
              <Clock className="h-4 w-4" style={{ color: "var(--color-warning)" }} aria-hidden />
              <span className="font-medium">{t("queuedTitle")}</span>
            </>
          ) : (
            <>
              <CheckCircle2 className="h-4 w-4" style={{ color: "var(--color-success)" }} aria-hidden />
              <span className="font-medium">{t("confirmedTitle")}</span>
            </>
          )}
        </div>
        <p className="mt-1 text-xs" style={{ color: "var(--color-ink-2)" }}>
          {submitted.queued ? t("queuedDescription") : t("confirmedDescription")}
        </p>
      </div>
    );
  }

  return (
    <form
      onSubmit={handleSubmit}
      className="flex flex-col gap-3 rounded-md border p-3"
      style={{ backgroundColor: "var(--color-surface)", borderColor: "var(--color-border)" }}
    >
      <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
        <Field label={t("roomNumber")} htmlFor="checkin-room" error={errors.roomId} required>
          <Select
            id="checkin-room"
            value={form.roomId}
            onChange={(e) => setField("roomId", e.target.value)}
            invalid={!!errors.roomId}
            disabled={isPending}
            required
          >
            <option value="" disabled>
              {t("roomPlaceholder")}
            </option>
            {rooms.map((r) => (
              <option key={r.id} value={r.id}>
                {r.number}
              </option>
            ))}
          </Select>
        </Field>

        <Field label={tRoom("guest_name")} htmlFor="checkin-guest-name" error={errors.guestName} required>
          <Input
            id="checkin-guest-name"
            type="text"
            value={form.guestName}
            onChange={(e) => setField("guestName", e.target.value)}
            invalid={!!errors.guestName}
            autoComplete="name"
            disabled={isPending}
            required
          />
        </Field>

        <Field
          label={tRoom("guest_email")}
          htmlFor="checkin-guest-email"
          error={errors.guestEmail}
        >
          <Input
            id="checkin-guest-email"
            type="email"
            value={form.guestEmail}
            onChange={(e) => setField("guestEmail", e.target.value)}
            invalid={!!errors.guestEmail}
            autoComplete="email"
            disabled={isPending}
          />
        </Field>

        <Field
          label={tRoom("check_in_date")}
          htmlFor="checkin-in"
          error={errors.checkInDate}
          required
        >
          <Input
            id="checkin-in"
            type="date"
            value={form.checkInDate}
            onChange={(e) => setField("checkInDate", e.target.value)}
            invalid={!!errors.checkInDate}
            disabled={isPending}
            required
          />
        </Field>

        <Field
          label={tRoom("check_out_date")}
          htmlFor="checkin-out"
          error={errors.checkOutDate}
          required
        >
          <Input
            id="checkin-out"
            type="date"
            value={form.checkOutDate}
            onChange={(e) => setField("checkOutDate", e.target.value)}
            invalid={!!errors.checkOutDate}
            disabled={isPending}
            required
          />
        </Field>

        <Field
          label={tRoom("notes")}
          htmlFor="checkin-notes"
          className="sm:col-span-2"
        >
          <Textarea
            id="checkin-notes"
            value={form.notes}
            onChange={(e) => setField("notes", e.target.value)}
            rows={2}
            disabled={isPending}
          />
        </Field>
      </div>

      {error && (
        <p className="text-xs" style={{ color: "var(--color-danger)" }} role="alert">
          {tCommon("error")}: {error.message}
        </p>
      )}

      <div className="flex items-center justify-end gap-2">
        {onCancel && (
          <Button type="button" variant="ghost" size="sm" onClick={onCancel} disabled={isPending}>
            {tCommon("cancel")}
          </Button>
        )}
        <Button type="submit" variant="primary" size="sm" isLoading={isPending}>
          {isQueued ? t("submitQueued") : tCommon("submit")}
        </Button>
      </div>
    </form>
  );
}
