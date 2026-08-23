/**
 * Module 12 — Partenaires B2B (agences, tours-opérateurs, entreprises)
 * et leurs contrats de conditions négociées.
 *
 * Mirrors `App\Domain\Partner\Models\Partner` and `PartnerContract`.
 */

import type { UUID } from "./common";

export type PartnerType = "travel_agency" | "tour_operator" | "corporate";

export type CommissionMode = "deducted" | "invoiced";

export interface PartnerContract {
  id: UUID;
  establishment_id: UUID;
  partner_id: UUID;
  rate_plan_id: UUID | null;
  reference: string | null;
  commission_mode: CommissionMode | null;
  commission_rate: string | null;
  valid_from: string;
  valid_until: string;
  is_active: boolean;
  notes: string | null;
  created_at: string;
  updated_at: string;
  rate_plan?: { id: UUID; name: string; type: string } | null;
}

export interface Partner {
  id: UUID;
  establishment_id: UUID;
  type: PartnerType;
  name: string;
  legal_name: string | null;
  tax_id: string | null;
  contact_name: string | null;
  email: string | null;
  phone: string | null;
  address: string | null;
  is_active: boolean;
  created_at: string;
  updated_at: string;
  contracts?: PartnerContract[];
}

export interface CreatePartnerInput {
  type: PartnerType;
  name: string;
  legal_name?: string | null;
  tax_id?: string | null;
  contact_name?: string | null;
  email?: string | null;
  phone?: string | null;
  address?: string | null;
  is_active?: boolean;
}

export type UpdatePartnerInput = Partial<CreatePartnerInput>;

export interface CreatePartnerContractInput {
  rate_plan_id?: UUID | null;
  reference?: string | null;
  commission_mode?: CommissionMode | null;
  commission_rate?: number | null;
  valid_from: string;
  valid_until: string;
  is_active?: boolean;
  notes?: string | null;
}

export type UpdatePartnerContractInput = Partial<CreatePartnerContractInput>;
