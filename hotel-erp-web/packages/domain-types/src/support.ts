/**
 * Module 16 (Support) — Customer support / ticketing.
 *
 * Mirrors `hotel-erp-api/app/Http/Resources/Support/`.
 */

import type { ISODateString, UUID } from "./common";

export type SupportTicketStatus =
  | "open"
  | "in_progress"
  | "waiting_customer"
  | "resolved"
  | "closed";

export const SUPPORT_TICKET_STATUSES: SupportTicketStatus[] = [
  "open",
  "in_progress",
  "waiting_customer",
  "resolved",
  "closed",
];

export const SUPPORT_TICKET_STATUS_LABEL: Record<SupportTicketStatus, string> = {
  open: "Ouvert",
  in_progress: "En cours",
  waiting_customer: "En attente client",
  resolved: "Résolu",
  closed: "Fermé",
};

export type SupportTicketPriority = "low" | "normal" | "high" | "urgent";

export const SUPPORT_TICKET_PRIORITIES: SupportTicketPriority[] = [
  "low",
  "normal",
  "high",
  "urgent",
];

export const SUPPORT_TICKET_PRIORITY_LABEL: Record<SupportTicketPriority, string> = {
  low: "Basse",
  normal: "Normale",
  high: "Haute",
  urgent: "Urgente",
};

export type SupportTicketCategory =
  | "bug"
  | "question"
  | "billing"
  | "feature_request"
  | "onboarding"
  | "other";

export const SUPPORT_TICKET_CATEGORIES: SupportTicketCategory[] = [
  "bug",
  "question",
  "billing",
  "feature_request",
  "onboarding",
  "other",
];

export const SUPPORT_TICKET_CATEGORY_LABEL: Record<SupportTicketCategory, string> = {
  bug: "Bug",
  question: "Question",
  billing: "Facturation",
  feature_request: "Demande de fonctionnalité",
  onboarding: "Onboarding",
  other: "Autre",
};

export type SupportAuthorKind = "customer" | "vendor" | "system";

export interface SupportMessage {
  id: UUID;
  ticket_id: UUID;
  author_user_id: UUID | null;
  author_kind: SupportAuthorKind;
  body: string;
  is_internal_note: boolean;
  created_at: ISODateString | null;
}

export interface SupportTicket {
  id: UUID;
  group_id: UUID;
  establishment_id: UUID | null;
  created_by_user_id: UUID;
  created_by?: { id: UUID; name: string; email: string } | null;
  assigned_to_user_id: UUID | null;
  subject: string;
  category: SupportTicketCategory;
  category_label: string | null;
  status: SupportTicketStatus;
  status_label: string | null;
  priority: SupportTicketPriority;
  priority_label: string | null;
  first_response_at: ISODateString | null;
  resolved_at: ISODateString | null;
  closed_at: ISODateString | null;
  last_message_at: ISODateString | null;
  first_response_sla_breached: boolean;
  messages?: SupportMessage[];
  created_at: ISODateString | null;
  updated_at: ISODateString | null;
}

export interface CreateSupportTicketInput {
  subject: string;
  body: string;
  category: SupportTicketCategory;
  priority?: SupportTicketPriority;
  establishment_id?: UUID;
}

export interface ReplySupportTicketInput {
  body: string;
  is_internal_note?: boolean;
}
