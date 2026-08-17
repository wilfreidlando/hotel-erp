/**
 * ADR-0035 — canal de notification groupe, distinct du centre de
 * notifications établissement (`notifications.ts`, M41). Mirrors
 * `app/Domain/Notification/Models/GroupNotification.php`.
 */
import type { HttpClient } from "../http-client";
import type { ApiResponse } from "@hotel-erp/domain-types";
import type { NotificationSeverity } from "./notifications";

export interface GroupNotificationDTO {
  id: string;
  group_id: string;
  user_id: string;
  type: string;
  type_label: string;
  title: string;
  body: string;
  payload: Record<string, unknown> | null;
  severity: NotificationSeverity;
  route: string | null;
  is_read: boolean;
  read_at: string | null;
  created_at: string | null;
  updated_at: string | null;
}

export class GroupNotificationsClient {
  public constructor(private readonly http: HttpClient) {}

  public async list(opts: { status?: "unread" | "read" | "all"; per_page?: number } = {}): Promise<ApiResponse<GroupNotificationDTO[]>> {
    const params: Record<string, string> = {
      status: opts.status ?? "all",
      per_page: String(opts.per_page ?? 50),
    };
    return this.http.fetchJson<ApiResponse<GroupNotificationDTO[]>>(
      "/group/notifications",
      {},
      { params },
    );
  }

  public async unreadCount(): Promise<{ data: { count: number } }> {
    return this.http.fetchJson<{ data: { count: number } }>("/group/notifications/unread-count");
  }

  public async markAsRead(id: string): Promise<ApiResponse<GroupNotificationDTO>> {
    return this.http.fetchJson<ApiResponse<GroupNotificationDTO>>(
      `/group/notifications/${id}/read`,
      { method: "POST" },
    );
  }

  public async markAllAsRead(): Promise<{ data: { count: number } }> {
    return this.http.fetchJson<{ data: { count: number } }>(
      "/group/notifications/read-all",
      { method: "POST" },
    );
  }
}
