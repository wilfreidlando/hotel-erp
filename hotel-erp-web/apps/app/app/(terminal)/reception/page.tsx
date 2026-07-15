"use client";

import { useEffect, useMemo, useState } from "react";
import { useTranslations } from "next-intl";
import { Clock, RefreshCw, ScanLine, Wifi, WifiOff } from "lucide-react";
import {
  Badge,
  Button,
  EmptyState,
  PageSpinner,
  Spinner,
} from "@/components/ui";
import { useEstablishments } from "@/hooks/queries/use-establishments";
import { getApiClient } from "@/lib/api-client";
import type { PaginatedResult, Room, RoomStatus } from "@hotel-erp/domain-types";
import {
  CheckinForm,
  type CheckinFormRoomOption,
  processQueue,
  useOfflineCache,
  useOfflineMutation,
  useOfflineStatus,
} from "@/components/offline";

const ESTABLISHMENT_STORAGE_KEY = "hotel-erp.terminal.reception.establishment_id";
const PENDING_ROOMS_EVENT = "hotel-erp:room-pending";

type QuickAction = "checkin" | "checkout" | "clean" | "maintenance";

/**
 * Reception page — the terminal-facing board.
 *
 * Sections (in DOM order):
 *   1. Status bar      — online/offline + queue counter + force sync.
 *   2. Establishment   — small dropdown, persisted to localStorage.
 *   3. Room grid       — cards grouped by status (useOfflineCache).
 *   4. Quick actions   — per-room buttons (check-in, check-out,
 *                        mark cleaned, block maintenance). Each opens
 *                        a small inline panel and uses
 *                        useOfflineMutation. When offline, the result
 *                        shows a "En attente de synchronisation" pill
 *                        with a small clock icon.
 *
 * Empty state — when the room grid is empty for the current
 * establishment, render the standard <EmptyState /> with a CTA to
 * the (future) /scan route.
 *
 * i18n: every visible string is wrapped in `t()` — no hardcoded
 * French outside the messages catalog.
 */
export default function ReceptionPage() {
  const t = useTranslations("offline.reception");
  const tCommon = useTranslations("common");
  const tRoom = useTranslations("room");

  // ---- Section 1: status bar ---------------------------------------------
  const { online, queueSize, lastSyncAt } = useOfflineStatus();
  const [isForcing, setIsForcing] = useState(false);

  async function handleForceSync() {
    setIsForcing(true);
    try {
      await processQueue();
    } finally {
      setIsForcing(false);
    }
  }

  // ---- Section 2: establishment selector ---------------------------------
  const establishmentsQuery = useEstablishments({ per_page: 100, status: "active" });
  const establishments = establishmentsQuery.data?.data ?? [];
  const [selectedEstablishmentId, setSelectedEstablishmentId] = useState<string | null>(null);

  // Hydrate the persisted establishment id AFTER the list arrives.
  useEffect(() => {
    if (selectedEstablishmentId !== null) return;
    if (typeof window === "undefined") return;
    const stored = window.localStorage.getItem(ESTABLISHMENT_STORAGE_KEY);
    if (stored && establishments.some((e) => e.id === stored)) {
      setSelectedEstablishmentId(stored);
      return;
    }
    if (establishments.length > 0 && establishments[0]) {
      setSelectedEstablishmentId(establishments[0].id);
    }
  }, [establishments, selectedEstablishmentId]);

  function handleEstablishmentChange(id: string) {
    setSelectedEstablishmentId(id);
    if (typeof window !== "undefined") {
      try {
        window.localStorage.setItem(ESTABLISHMENT_STORAGE_KEY, id);
      } catch {
        // ignore — localStorage may be unavailable
      }
    }
  }

  // ---- Section 3: room grid ----------------------------------------------
  const roomsKey = selectedEstablishmentId ? `rooms:${selectedEstablishmentId}` : "rooms:none";
  const roomsFetcher = useMemo(
    () => async (): Promise<PaginatedResult<Room>> => {
      if (!selectedEstablishmentId) {
        return { data: [], meta: { request_id: "noop" } } satisfies PaginatedResult<Room>;
      }
      const client = getApiClient();
      return client.listRooms({
        establishment_id: selectedEstablishmentId,
      });
    },
    [selectedEstablishmentId],
  );

  const {
    data: roomsResult,
    isLoading: roomsLoading,
    isFromCache,
    refresh: refreshRooms,
  } = useOfflineCache<PaginatedResult<Room>>(roomsKey, roomsFetcher, {
    roomsTable: true,
  });

  const rooms = roomsResult?.data ?? [];
  const vacantRooms: CheckinFormRoomOption[] = useMemo(
    () =>
      rooms
        .filter((r) => r.status === "vacant_clean" || r.status === "inspected")
        .map((r) => ({ id: r.id, number: r.number, status: r.status })),
    [rooms],
  );

  // ---- Section 4: quick actions ------------------------------------------
  const [activeRoomId, setActiveRoomId] = useState<string | null>(null);
  const [activeAction, setActiveAction] = useState<QuickAction | null>(null);

  // Track which room cards have a "pending" mutation in flight so we
  // can show the small "En attente" badge optimistically.
  const [pendingRoomIds, setPendingRoomIds] = useState<Set<string>>(new Set());

  useEffect(() => {
    if (typeof window === "undefined") return;
    const onPending = (ev: Event) => {
      const ce = ev as CustomEvent<{ roomId: string }>;
      const id = ce.detail?.roomId;
      if (!id) return;
      setPendingRoomIds((prev) => {
        const next = new Set(prev);
        next.add(id);
        return next;
      });
    };
    const onStatus = () => {
      // When the queue drains, drop the pending badges.
      if (queueSize === 0) setPendingRoomIds(new Set());
    };
    window.addEventListener(PENDING_ROOMS_EVENT, onPending);
    window.addEventListener("hotel-erp:offline-status", onStatus);
    return () => {
      window.removeEventListener(PENDING_ROOMS_EVENT, onPending);
      window.removeEventListener("hotel-erp:offline-status", onStatus);
    };
  }, [queueSize]);

  function openAction(roomId: string, action: QuickAction) {
    setActiveRoomId(roomId);
    setActiveAction(action);
  }

  function closeAction() {
    setActiveRoomId(null);
    setActiveAction(null);
  }

  // Render guards
  if (establishmentsQuery.isLoading && !establishmentsQuery.data) {
    return <PageSpinner label={tCommon("loading")} />;
  }
  if (establishmentsQuery.error) {
    return (
      <main className="p-4">
        <EmptyState
          variant="error"
          title={tCommon("error")}
          description={t("errors.establishmentsLoad")}
        />
      </main>
    );
  }
  if (establishments.length === 0) {
    return (
      <main className="p-4">
        <EmptyState
          title={t("empty.establishmentsTitle")}
          description={t("empty.establishmentsDescription")}
        />
      </main>
    );
  }

  return (
    <main className="flex flex-col gap-4 p-4">
      {/* ───── 1. Status bar ───── */}
      <section
        aria-label={t("statusSectionLabel")}
        className="flex flex-wrap items-center justify-between gap-2 rounded-md border px-3 py-2 text-sm"
        style={{ backgroundColor: "var(--color-surface)", borderColor: "var(--color-border)" }}
      >
        <div className="flex items-center gap-2">
          {online ? (
            <Wifi className="h-4 w-4" style={{ color: "var(--color-success)" }} aria-hidden />
          ) : (
            <WifiOff className="h-4 w-4" style={{ color: "var(--color-danger)" }} aria-hidden />
          )}
          <span className="font-medium">
            {online ? t("statusOnline") : t("statusOffline")}
          </span>
          {queueSize > 0 && (
            <Badge variant="warning">
              {t("statusQueue", { count: queueSize })}
            </Badge>
          )}
          {isFromCache && queueSize === 0 && (
            <Badge variant="neutral">{t("statusCached")}</Badge>
          )}
        </div>
        <div className="flex items-center gap-2">
          {lastSyncAt && (
            <span className="text-xs" style={{ color: "var(--color-ink-3)" }}>
              {t("statusLastSync", { time: new Date(lastSyncAt).toLocaleTimeString() })}
            </span>
          )}
          <Button
            type="button"
            variant="outline"
            size="sm"
            onClick={handleForceSync}
            isLoading={isForcing}
            leftIcon={<RefreshCw className="h-3.5 w-3.5" aria-hidden />}
          >
            {t("forceSync")}
          </Button>
        </div>
      </section>

      {/* ───── 2. Establishment selector ───── */}
      <section
        aria-label={t("establishmentSectionLabel")}
        className="flex items-center justify-between gap-3 rounded-md border px-3 py-2"
        style={{ backgroundColor: "var(--color-surface)", borderColor: "var(--color-border)" }}
      >
        <div className="flex min-w-0 flex-1 items-center gap-2">
          <label
            htmlFor="reception-establishment"
            className="text-xs font-semibold uppercase tracking-widest"
            style={{ color: "var(--color-ink-3)" }}
          >
            {t("establishmentLabel")}
          </label>
          <select
            id="reception-establishment"
            value={selectedEstablishmentId ?? ""}
            onChange={(e) => handleEstablishmentChange(e.target.value)}
            className="h-9 min-w-0 flex-1 rounded-md border bg-white px-2 text-sm focus-visible:outline-none focus-visible:ring-2"
            style={{ borderColor: "var(--color-border)", color: "var(--color-ink)" }}
          >
            {establishments.map((e) => (
              <option key={e.id} value={e.id}>
                {e.name}
              </option>
            ))}
          </select>
        </div>
      </section>

      {/* ───── 3. Room grid ───── */}
      <section aria-label={t("roomsSectionLabel")}>
        {roomsLoading && rooms.length === 0 ? (
          <div className="flex justify-center py-12">
            <Spinner size={28} />
          </div>
        ) : rooms.length === 0 ? (
          <EmptyState
            icon={ScanLine}
            title={t("empty.roomsTitle")}
            description={t("empty.roomsDescription")}
            action={
              <Button
                asChild
                variant="primary"
                size="md"
                leftIcon={<ScanLine className="h-4 w-4" aria-hidden />}
              >
                {/* TODO(@scan): route to /scan once the QR scanner page lands. */}
                <a href="#" aria-disabled>
                  {t("empty.scanCta")}
                </a>
              </Button>
            }
          />
        ) : (
          <RoomGrid
            rooms={rooms}
            pendingRoomIds={pendingRoomIds}
            activeRoomId={activeRoomId}
            onAction={openAction}
            onRefresh={refreshRooms}
          />
        )}
      </section>

      {/* ───── 4. Inline action panel ───── */}
      {activeRoomId && activeAction && (
        <section
          aria-label={t("actionSectionLabel")}
          className="rounded-md border p-3"
          style={{ backgroundColor: "var(--color-surface)", borderColor: "var(--color-border)" }}
        >
          <ActionPanel
            roomId={activeRoomId}
            action={activeAction}
            rooms={vacantRooms}
            onClose={closeAction}
            onCompleted={() => {
              void refreshRooms();
              closeAction();
            }}
          />
        </section>
      )}
    </main>
  );
}

// ---------------------------------------------------------------------------
// Sub-components
// ---------------------------------------------------------------------------

function RoomGrid({
  rooms,
  pendingRoomIds,
  activeRoomId,
  onAction,
  onRefresh,
}: {
  rooms: Room[];
  pendingRoomIds: Set<string>;
  activeRoomId: string | null;
  onAction: (roomId: string, action: QuickAction) => void;
  onRefresh: () => void;
}) {
  const t = useTranslations("offline.reception");
  const tRoom = useTranslations("room.status");

  // Group rooms by status. We render in a fixed order so the layout
  // is stable when rooms move between buckets.
  const buckets: Array<{ key: RoomStatus; label: string }> = [
    { key: "vacant_clean", label: tRoom("vacant_clean") },
    { key: "inspected", label: tRoom("inspected") },
    { key: "occupied_clean", label: tRoom("occupied_clean") },
    { key: "occupied_dirty", label: tRoom("occupied_dirty") },
    { key: "vacant_dirty", label: tRoom("vacant_dirty") },
    { key: "blocked", label: tRoom("blocked") },
    { key: "out_of_order", label: tRoom("out_of_order") },
    { key: "out_of_service", label: tRoom("out_of_service") },
  ];

  return (
    <div className="flex flex-col gap-3">
      <div className="flex items-center justify-between">
        <h2 className="text-sm font-semibold" style={{ color: "var(--color-ink)" }}>
          {t("roomsTitle")} <span style={{ color: "var(--color-ink-3)" }}>({rooms.length})</span>
        </h2>
        <Button
          type="button"
          variant="ghost"
          size="sm"
          onClick={onRefresh}
          leftIcon={<RefreshCw className="h-3.5 w-3.5" aria-hidden />}
        >
          {t("refresh")}
        </Button>
      </div>

      {buckets.map((b) => {
        const inBucket = rooms.filter((r) => r.status === b.key);
        if (inBucket.length === 0) return null;
        return (
          <div key={b.key} className="flex flex-col gap-1.5">
            <h3
              className="text-xs font-semibold uppercase tracking-widest"
              style={{ color: "var(--color-ink-3)" }}
            >
              {b.label}{" "}
              <span style={{ color: "var(--color-ink-2)" }}>· {inBucket.length}</span>
            </h3>
            <div className="grid grid-cols-2 gap-2 sm:grid-cols-3 md:grid-cols-4">
              {inBucket.map((r) => (
                <RoomCard
                  key={r.id}
                  room={r}
                  pending={pendingRoomIds.has(r.id)}
                  isActive={activeRoomId === r.id}
                  onAction={onAction}
                />
              ))}
            </div>
          </div>
        );
      })}
    </div>
  );
}

function RoomCard({
  room,
  pending,
  isActive,
  onAction,
}: {
  room: Room;
  pending: boolean;
  isActive: boolean;
  onAction: (roomId: string, action: QuickAction) => void;
}) {
  const t = useTranslations("offline.reception");
  const tRoomCard = useTranslations("room.card");

  return (
    <article
      data-testid={`room-${room.number}`}
      className="flex flex-col gap-2 rounded-md border p-2"
      style={{
        backgroundColor: "var(--color-surface)",
        borderColor: isActive ? "var(--color-accent)" : "var(--color-border)",
      }}
    >
      <header className="flex items-center justify-between">
        <span className="font-mono text-base font-semibold" style={{ color: "var(--color-ink)" }}>
          {tRoomCard("roomNumber", { number: room.number })}
        </span>
        {pending && (
          <Badge variant="warning" className="gap-1">
            <Clock className="h-3 w-3" aria-hidden />
            {t("pendingBadge")}
          </Badge>
        )}
      </header>
      <div className="text-xs" style={{ color: "var(--color-ink-3)" }}>
        {room.type?.name ?? "—"}
      </div>
      <div className="grid grid-cols-2 gap-1">
        <Button
          type="button"
          variant="primary"
          size="sm"
          onClick={() => onAction(room.id, "checkin")}
          disabled={!room.is_assignable || room.status === "occupied_clean" || room.status === "occupied_dirty"}
        >
          {t("actionCheckin")}
        </Button>
        <Button
          type="button"
          variant="outline"
          size="sm"
          onClick={() => onAction(room.id, "checkout")}
          disabled={room.status !== "occupied_clean" && room.status !== "occupied_dirty"}
        >
          {t("actionCheckout")}
        </Button>
        <Button
          type="button"
          variant="secondary"
          size="sm"
          onClick={() => onAction(room.id, "clean")}
          disabled={room.status === "vacant_clean" || room.status === "inspected"}
        >
          {t("actionClean")}
        </Button>
        <Button
          type="button"
          variant="ghost"
          size="sm"
          onClick={() => onAction(room.id, "maintenance")}
        >
          {t("actionMaintenance")}
        </Button>
      </div>
    </article>
  );
}

function ActionPanel({
  roomId,
  action,
  rooms,
  onClose,
  onCompleted,
}: {
  roomId: string;
  action: QuickAction;
  rooms: CheckinFormRoomOption[];
  onClose: () => void;
  onCompleted: () => void;
}) {
  const t = useTranslations("offline.reception");

  if (action === "checkin") {
    return (
      <div className="flex flex-col gap-2">
        <h3 className="text-sm font-semibold" style={{ color: "var(--color-ink)" }}>
          {t("actionCheckinTitle")}
        </h3>
        <CheckinForm
          rooms={rooms}
          defaultRoomId={roomId}
          onCancel={onClose}
          onSubmitted={() => onCompleted()}
        />
      </div>
    );
  }

  return <MutationAction roomId={roomId} action={action} onClose={onClose} onCompleted={onCompleted} />;
}

function MutationAction({
  roomId,
  action,
  onClose,
  onCompleted,
}: {
  roomId: string;
  action: Exclude<QuickAction, "checkin">;
  onClose: () => void;
  onCompleted: () => void;
}) {
  const t = useTranslations("offline.reception");
  const tRoom = useTranslations("room.status");
  const tCommon = useTranslations("common");

  // Map the action to a mutation. Each one POST/PATCHes a different
  // endpoint. The shared `useOfflineMutation` (task #3) handles the
  // offline queueing transparently — when the device is offline (or
  // the network call fails), the request is enqueued in IndexedDB and
  // the optimistic update fires immediately.
  const config = ACTION_CONFIG[action];
  const { mutate, isPending, isQueued, error } = useOfflineMutation<Record<string, unknown>, unknown>(
    config.url(roomId),
    config.method,
    {
      // Fire-and-forget DOM event so the room card can show a
      // "pending" badge for as long as the mutation is queued. We
      // intentionally do NOT return an optimistic TResult — the
      // pending state is driven by the `pendingRoomIds` set in the
      // parent, not by the hook's return value. The `cache` helper
      // is unused here on purpose (kept for future "mark room dirty
      // in Dexie" optimizations).
      optimisticUpdate: (_input, _cache) => {
        if (typeof window !== "undefined") {
          window.dispatchEvent(
            new CustomEvent(PENDING_ROOMS_EVENT, { detail: { roomId } }),
          );
        }
        return undefined;
      },
    },
  );

  async function handleSubmit() {
    await mutate(config.body());
    onCompleted();
  }

  return (
    <div className="flex flex-col gap-2">
      <h3 className="text-sm font-semibold" style={{ color: "var(--color-ink)" }}>
        {t(`action${actionLabel(action)}Title`)}
      </h3>
      <p className="text-xs" style={{ color: "var(--color-ink-2)" }}>
        {t(`action${actionLabel(action)}Description`, {
          status: tRoom(config.targetStatus),
        })}
      </p>
      {error && (
        <p className="text-xs" style={{ color: "var(--color-danger)" }} role="alert">
          {tCommon("error")}: {error.message}
        </p>
      )}
      <div className="flex items-center justify-end gap-2">
        <Button type="button" variant="ghost" size="sm" onClick={onClose} disabled={isPending}>
          {tCommon("cancel")}
        </Button>
        <Button
          type="button"
          variant="primary"
          size="sm"
          onClick={handleSubmit}
          isLoading={isPending}
        >
          {isQueued ? t("confirmQueued") : t("confirm")}
        </Button>
      </div>
    </div>
  );
}

const ACTION_CONFIG: Record<
  Exclude<QuickAction, "checkin">,
  {
    url: (roomId: string) => string;
    method: "POST" | "PATCH" | "PUT" | "DELETE";
    body: () => Record<string, unknown>;
    targetStatus: RoomStatus;
  }
> = {
  checkout: {
    url: (id) => `/api/v1/rooms/${id}/status`,
    method: "POST",
    body: () => ({ status: "vacant_dirty" as RoomStatus }),
    targetStatus: "vacant_dirty",
  },
  clean: {
    url: (id) => `/api/v1/rooms/${id}/housekeeping/done`,
    method: "POST",
    body: () => ({}),
    targetStatus: "vacant_clean",
  },
  maintenance: {
    url: (id) => `/api/v1/rooms/${id}/status`,
    method: "POST",
    body: () => ({ status: "out_of_order" as RoomStatus, reason: "manual_block" }),
    targetStatus: "out_of_order",
  },
};

function actionLabel(action: Exclude<QuickAction, "checkin">): string {
  return action === "checkout" ? "Checkout" : action === "clean" ? "Clean" : "Maintenance";
}
