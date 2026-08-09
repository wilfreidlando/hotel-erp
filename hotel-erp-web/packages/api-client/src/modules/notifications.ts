/**
 * Module 41 — Notification center client.
 *
 * Mirrors `app/Domain/Notification/Models/Notification.php` on the
 * backend. Used by the back-office topbar badge (polled every 5 s)
 * and the /notifications page.
 */
import type { HttpClient } from "../http-client";
import type { ApiResponse } from "@hotel-erp/domain-types";

export type NotificationSeverity = "info" | "warning" | "critical";

export interface NotificationDTO {
  id: string;
  establishment_id: string;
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

export class NotificationsClient {
  public constructor(private readonly http: HttpClient) {}

  public async list(opts: { status?: "unread" | "read" | "all"; per_page?: number } = {}): Promise<ApiResponse<NotificationDTO[]>> {
    const params: Record<string, string> = {
      status: opts.status ?? "all",
      per_page: String(opts.per_page ?? 50),
    };
    return this.http.fetchJson<ApiResponse<NotificationDTO[]>>(
      "/establishment/notifications",
      {},
      { params },
    );
  }

  public async unreadCount(): Promise<{ data: { count: number } }> {
    return this.http.fetchJson<{ data: { count: number } }>("/establishment/notifications/unread-count");
  }

  public async markAsRead(id: string): Promise<ApiResponse<NotificationDTO>> {
    return this.http.fetchJson<ApiResponse<NotificationDTO>>(
      `/establishment/notifications/${id}/read`,
      { method: "POST" },
    );
  }

  public async markAllAsRead(): Promise<{ data: { count: number } }> {
    return this.http.fetchJson<{ data: { count: number } }>(
      "/establishment/notifications/read-all",
      { method: "POST" },
    );
  }
}