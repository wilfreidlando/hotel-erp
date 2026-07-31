"use client";

/**
 * Notification center (Sprint C1 — M41).
 *
 * Lists the operator's notifications (paginated, filterable) and
 * lets them mark items as read. The topbar badge is wired separately
 * (see `NotificationBell` in topbar.tsx) — it polls every 10 s and
 * deep-links to this page.
 */
import * as React from "react";
import {
  useMutation,
  useQuery,
  useQueryClient,
} from "@tanstack/react-query";
import { Bell, Check, Mail, MailOpen, AlertTriangle, AlertOctagon, Info } from "lucide-react";
import {
  PageHeader,
  Button,
  Card,
  CardContent,
  Badge,
  PageSpinner,
  EmptyState,
  useToast,
} from "@/presentation/primitives";
import { createApiClient } from "@hotel-erp/auth";
import { useSessionContext } from "@/application/session/session-provider";
import type {
  NotificationDTO,
  NotificationSeverity,
} from "@hotel-erp/api-client/modules/notifications";

const SEVERITY_ICON: Record<NotificationSeverity, React.ComponentType<{ className?: string }>> = {
  info: Info,
  warning: AlertTriangle,
  critical: AlertOctagon,
};

const SEVERITY_VARIANT: Record<NotificationSeverity, "info" | "warning" | "danger" | "muted"> = {
  info: "info",
  warning: "warning",
  critical: "danger",
  // Mutated field — fallback. We never hit this in practice.
  // @ts-expect-error Fallback variant not in Badge union.
  muted: "muted",
};

export default function NotificationsPage() {
  const { session } = useSessionContext();
  const qc = useQueryClient();
  const toast = useToast();
  const [statusFilter, setStatusFilter] = React.useState<"all" | "unread" | "read">(
    "all",
  );

  const listQuery = useQuery({
    queryKey: ["notifications", "list", statusFilter, session?.user?.id ?? "anon"],
    enabled: !!session,
    queryFn: async (): Promise<NotificationDTO[]> => {
      if (!session) return [];
      const client = createApiClient({ session });
      const res = await client.notifications.list({ status: statusFilter });
      return res.data ?? [];
    },
  });

  const markAsRead = useMutation({
    mutationFn: async (id: string) => {
      if (!session) throw new Error("not authenticated");
      const client = createApiClient({ session });
      return client.notifications.markAsRead(id);
    },
    onSuccess: () => {
      qc.invalidateQueries({ queryKey: ["notifications"] });
    },
  });

  const markAllAsRead = useMutation({
    mutationFn: async () => {
      if (!session) throw new Error("not authenticated");
      const client = createApiClient({ session });
      return client.notifications.markAllAsRead();
    },
    onSuccess: (res) => {
      toast.success(`${res.data?.count ?? 0} notifications marquées comme lues.`);
      qc.invalidateQueries({ queryKey: ["notifications"] });
    },
  });

  if (listQuery.isLoading) {
    return <PageSpinner label="Chargement des notifications…" />;
  }

  const items = listQuery.data ?? [];

  return (
    <div className="space-y-6">
      <PageHeader
        kicker="Module 41"
        title="Notifications"
        description="Centre de notifications — alertes temps réel, maintenance, stock bas, paiements."
        actions={
          <Button
            variant="outline"
            onClick={() => markAllAsRead.mutate()}
            disabled={markAllAsRead.isPending}
          >
            <Check className="mr-2 h-4 w-4" />
            Tout marquer comme lu
          </Button>
        }
      />

      <div className="flex items-center gap-2">
        {(["all", "unread", "read"] as const).map((s) => (
          <button
            key={s}
            type="button"
            onClick={() => setStatusFilter(s)}
            className={
              statusFilter === s
                ? "rounded-full bg-ink-900 px-3 py-1.5 text-xs font-medium text-white"
                : "rounded-full border border-ink-200 bg-canvas px-3 py-1.5 text-xs font-medium text-ink-500 transition-colors hover:border-ink-300 hover:text-ink-900"
            }
          >
            {s === "all" ? "Toutes" : s === "unread" ? "Non lues" : "Lues"}
          </button>
        ))}
      </div>

      {items.length === 0 ? (
        <EmptyState
          icon={<Bell className="h-6 w-6" />}
          title="Aucune notification"
          description={
            statusFilter === "unread"
              ? "Vous êtes à jour — toutes les notifications ont été lues."
              : "Aucune notification dans cette catégorie."
          }
        />
      ) : (
        <Card>
          <CardContent className="divide-y divide-ink-100 p-0">
            {items.map((n) => {
              const Icon = SEVERITY_ICON[n.severity] ?? Info;
              return (
                <div
                  key={n.id}
                  className={`flex items-start gap-3 px-6 py-4 transition-colors ${
                    n.is_read ? "bg-canvas-subtle/30" : "bg-canvas"
                  } hover:bg-canvas-subtle/60`}
                >
                  <div
                    className={`mt-0.5 flex h-9 w-9 shrink-0 items-center justify-center rounded-full ${
                      n.severity === "critical"
                        ? "bg-ruby-100 text-ruby-700"
                        : n.severity === "warning"
                          ? "bg-amber-100 text-amber-700"
                          : "bg-ink-100 text-ink-700"
                    }`}
                  >
                    <Icon className="h-4 w-4" />
                  </div>
                  <div className="min-w-0 flex-1">
                    <div className="flex items-baseline gap-2">
                      <p
                        className={`truncate text-sm ${
                          n.is_read ? "font-normal text-ink-700" : "font-semibold text-ink-900"
                        }`}
                      >
                        {n.title}
                      </p>
                      <Badge variant={SEVERITY_VARIANT[n.severity]}>
                        {n.type_label}
                      </Badge>
                    </div>
                    <p className="mt-1 text-xs text-ink-500 line-clamp-2">
                      {n.body}
                    </p>
                    <p className="mt-1 text-[10px] uppercase tracking-wider text-ink-400">
                      {n.created_at ? new Date(n.created_at).toLocaleString("fr-FR") : ""}
                    </p>
                  </div>
                  <div className="flex shrink-0 items-center gap-1">
                    {n.route && (
                      <Button variant="ghost" size="sm" asChild>
                        <a href={n.route}>Ouvrir</a>
                      </Button>
                    )}
                    {!n.is_read && (
                      <Button
                        variant="ghost"
                        size="sm"
                        onClick={() => markAsRead.mutate(n.id)}
                        title="Marquer comme lu"
                      >
                        <MailOpen className="h-4 w-4" />
                      </Button>
                    )}
                    {n.is_read && <Mail className="h-4 w-4 text-ink-300" />}
                  </div>
                </div>
              );
            })}
          </CardContent>
        </Card>
      )}
    </div>
  );
}