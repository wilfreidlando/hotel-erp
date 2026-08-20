/**
 * Module 6 — WhatsApp templates (Sprint 3 stub).
 *
 * The actual WhatsApp Business API integration is **deferred** — we
 * have no gateway configured on the backend yet. The frontend ships
 * with the domain types + api-client stubs so the management UI is
 * usable end-to-end as soon as the backend lands.
 *
 * Following the {@link MaintenanceClient} pattern (ADR-0019): every
 * call to a not-yet-implemented endpoint throws a clear
 * `BackendEndpointNotImplementedError` instead of returning a silent
 * 404. Tests logs and the toast surface will catch any premature
 * call from the UI.
 */

import type { HttpClient } from "../http-client";
import type {
  ApiResponse,
  PaginatedResult,
} from "@hotel-erp/domain-types";
import { BackendEndpointNotImplementedError } from "../http-client";

const NOT_WIRED_MSG =
  "WhatsApp Business API integration non branchée côté backend — sprint différé.";

export interface WhatsAppTemplate {
  id: string;
  establishment_id: string;
  name: string;
  /** Trigger event (e.g. `booking.confirmed`, `checkin.welcome`). */
  trigger: string;
  /** WhatsApp template name as registered on Meta Business Manager. */
  template_name: string;
  /** ISO-639 language code (e.g. `fr`, `en`). */
  language: string;
  category: "marketing" | "utility" | "authentication";
  body: string;
  variables: Record<string, unknown> | null;
  media_url: string | null;
  status: "draft" | "pending" | "approved" | "rejected" | "paused";
  meta_template_id: string | null;
  meta_status_reason: string | null;
  is_active: boolean;
  created_at: string;
  updated_at: string;
}

export interface CreateWhatsAppTemplateInput {
  name: string;
  trigger: string;
  template_name: string;
  language: string;
  category: "marketing" | "utility" | "authentication";
  body: string;
  variables?: Record<string, unknown> | null;
  media_url?: string | null;
}

export interface UpdateWhatsAppTemplateInput
  extends Partial<CreateWhatsAppTemplateInput> {
  is_active?: boolean;
}

export class WhatsAppClient {
  public constructor(private readonly http: HttpClient) {}

  public async listTemplates(): Promise<PaginatedResult<WhatsAppTemplate>> {
    throw new BackendEndpointNotImplementedError(NOT_WIRED_MSG);
  }

  public async getTemplate(id: string): Promise<ApiResponse<WhatsAppTemplate>> {
    throw new BackendEndpointNotImplementedError(NOT_WIRED_MSG);
  }

  public async createTemplate(
    _input: CreateWhatsAppTemplateInput,
  ): Promise<ApiResponse<WhatsAppTemplate>> {
    throw new BackendEndpointNotImplementedError(NOT_WIRED_MSG);
  }

  public async updateTemplate(
    _id: string,
    _input: UpdateWhatsAppTemplateInput,
  ): Promise<ApiResponse<WhatsAppTemplate>> {
    throw new BackendEndpointNotImplementedError(NOT_WIRED_MSG);
  }

  public async deleteTemplate(_id: string): Promise<void> {
    throw new BackendEndpointNotImplementedError(NOT_WIRED_MSG);
  }

  /**
   * Sync the local catalogue with the Meta WhatsApp Business Manager.
   * Will be a no-op in V1 (the gateway is not yet wired).
   */
  public async syncWithMeta(_id: string): Promise<ApiResponse<WhatsAppTemplate>> {
    throw new BackendEndpointNotImplementedError(NOT_WIRED_MSG);
  }
}
