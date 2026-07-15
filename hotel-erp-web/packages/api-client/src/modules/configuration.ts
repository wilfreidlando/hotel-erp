/**
 * Module 6 — Configuration (policies, document sequences, payment methods, taxes, currencies, rate periods).
 */

import type { HttpClient } from "../http-client";
import type {
  ApiResponse,
  CreateDocumentSequenceInput,
  CreatePaymentMethodInput,
  CreatePolicyInput,
  CreateRatePeriodInput,
  CreateTaxInput,
  DocumentSequence,
  PaginatedResult,
  PaymentMethod,
  Policy,
  PolicyType,
  RatePeriod,
  Tax,
  UpdateDocumentSequenceInput,
  UpdatePaymentMethodInput,
  UpdatePolicyInput,
  UpdateRatePeriodInput,
  UpdateTaxInput,
} from "@hotel-erp/domain-types";

export interface ListPoliciesArgs {
  type?: PolicyType;
  establishment_id?: string;
  page?: number;
  per_page?: number;
}

export interface ListDocumentSequencesArgs {
  establishment_id?: string;
}

export interface ListPaymentMethodsArgs {
  establishment_id?: string;
}

export interface ListRatePeriodsArgs {
  establishment_id?: string;
  page?: number;
  per_page?: number;
}

export interface ListTaxesArgs {
  establishment_id?: string;
  page?: number;
  per_page?: number;
}

export class ConfigurationClient {
  public constructor(private readonly http: HttpClient) {}

  // ---- Policies ----------------------------------------------------------
  public async listPolicies(args?: ListPoliciesArgs): Promise<PaginatedResult<Policy>> {
    const qs = args ? `?${new URLSearchParams(args as Record<string, string>)}` : "";
    return this.http.fetchJson<PaginatedResult<Policy>>(`/configuration/policies${qs}`);
  }
  public async getPolicy(type: PolicyType, id: string): Promise<ApiResponse<Policy>> {
    return this.http.fetchJson<ApiResponse<Policy>>(`/configuration/policies/${type}/${id}`);
  }
  public async createPolicy(
    type: PolicyType,
    input: Omit<CreatePolicyInput, "type">,
  ): Promise<ApiResponse<Policy>> {
    return this.http.fetchJson<ApiResponse<Policy>>(`/configuration/policies/${type}`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async updatePolicy(
    type: PolicyType,
    id: string,
    input: UpdatePolicyInput,
  ): Promise<ApiResponse<Policy>> {
    return this.http.fetchJson<ApiResponse<Policy>>(`/configuration/policies/${type}/${id}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }
  public async deletePolicy(type: PolicyType, id: string): Promise<ApiResponse<{ id: string }>> {
    return this.http.fetchJson<ApiResponse<{ id: string }>>(`/configuration/policies/${type}/${id}`, {
      method: "DELETE",
    });
  }

  // ---- Document sequences -----------------------------------------------
  public async listDocumentSequences(
    args?: ListDocumentSequencesArgs,
  ): Promise<PaginatedResult<DocumentSequence>> {
    const qs = args ? `?${new URLSearchParams(args as Record<string, string>)}` : "";
    return this.http.fetchJson<PaginatedResult<DocumentSequence>>(
      `/configuration/document-sequences${qs}`,
    );
  }
  public async createDocumentSequence(
    input: CreateDocumentSequenceInput,
  ): Promise<ApiResponse<DocumentSequence>> {
    return this.http.fetchJson<ApiResponse<DocumentSequence>>(`/configuration/document-sequences`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async updateDocumentSequence(
    id: string,
    input: UpdateDocumentSequenceInput,
  ): Promise<ApiResponse<DocumentSequence>> {
    return this.http.fetchJson<ApiResponse<DocumentSequence>>(
      `/configuration/document-sequences/${id}`,
      { method: "PATCH", body: JSON.stringify(input) },
    );
  }
  public async deleteDocumentSequence(id: string): Promise<ApiResponse<{ id: string }>> {
    return this.http.fetchJson<ApiResponse<{ id: string }>>(
      `/configuration/document-sequences/${id}`,
      { method: "DELETE" },
    );
  }

  // ---- Payment methods ---------------------------------------------------
  public async listPaymentMethods(
    args?: ListPaymentMethodsArgs,
  ): Promise<PaginatedResult<PaymentMethod>> {
    const qs = args ? `?${new URLSearchParams(args as Record<string, string>)}` : "";
    return this.http.fetchJson<PaginatedResult<PaymentMethod>>(
      `/configuration/payment-methods${qs}`,
    );
  }
  public async createPaymentMethod(
    input: CreatePaymentMethodInput,
  ): Promise<ApiResponse<PaymentMethod>> {
    return this.http.fetchJson<ApiResponse<PaymentMethod>>(`/configuration/payment-methods`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async updatePaymentMethod(
    id: string,
    input: UpdatePaymentMethodInput,
  ): Promise<ApiResponse<PaymentMethod>> {
    return this.http.fetchJson<ApiResponse<PaymentMethod>>(`/configuration/payment-methods/${id}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }
  public async deletePaymentMethod(id: string): Promise<ApiResponse<{ id: string }>> {
    return this.http.fetchJson<ApiResponse<{ id: string }>>(`/configuration/payment-methods/${id}`, {
      method: "DELETE",
    });
  }

  // ---- Rate periods (saisons) -------------------------------------------
  public async listRatePeriods(args?: ListRatePeriodsArgs): Promise<PaginatedResult<RatePeriod>> {
    const qs = args ? `?${new URLSearchParams(args as Record<string, string>)}` : "";
    return this.http.fetchJson<PaginatedResult<RatePeriod>>(`/configuration/rate-periods${qs}`);
  }
  public async createRatePeriod(input: CreateRatePeriodInput): Promise<ApiResponse<RatePeriod>> {
    return this.http.fetchJson<ApiResponse<RatePeriod>>(`/configuration/rate-periods`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async updateRatePeriod(
    id: string,
    input: UpdateRatePeriodInput,
  ): Promise<ApiResponse<RatePeriod>> {
    return this.http.fetchJson<ApiResponse<RatePeriod>>(`/configuration/rate-periods/${id}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }
  public async deleteRatePeriod(id: string): Promise<ApiResponse<{ id: string }>> {
    return this.http.fetchJson<ApiResponse<{ id: string }>>(`/configuration/rate-periods/${id}`, {
      method: "DELETE",
    });
  }

  // ---- Taxes -------------------------------------------------------------
  public async listTaxes(args?: ListTaxesArgs): Promise<PaginatedResult<Tax>> {
    const qs = args ? `?${new URLSearchParams(args as Record<string, string>)}` : "";
    return this.http.fetchJson<PaginatedResult<Tax>>(`/configuration/taxes${qs}`);
  }
  public async createTax(input: CreateTaxInput): Promise<ApiResponse<Tax>> {
    return this.http.fetchJson<ApiResponse<Tax>>(`/configuration/taxes`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async updateTax(id: string, input: UpdateTaxInput): Promise<ApiResponse<Tax>> {
    return this.http.fetchJson<ApiResponse<Tax>>(`/configuration/taxes/${id}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }
  public async deleteTax(id: string): Promise<ApiResponse<{ id: string }>> {
    return this.http.fetchJson<ApiResponse<{ id: string }>>(`/configuration/taxes/${id}`, {
      method: "DELETE",
    });
  }
}
