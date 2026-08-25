/**
 * Module 6 — Configuration (policies, document sequences, payment
 * methods, taxes, currencies, rate periods, document templates,
 * role thresholds, email templates, SMS templates, WhatsApp
 * templates, workflows).
 *
 * Chantier 29 — M6-É14 : SMS templates are backend-ready
 * (`SmsTemplateController`, full CRUD) — wired here. WhatsApp remains
 * a Sprint 3 stub (`whatsapp.ts`) pending the real Meta gateway.
 */

import type { HttpClient } from "../http-client";
import type {
  ApiResponse,
  CreateCurrencyInput,
  CreateDocumentSequenceInput,
  CreateDocumentTemplateInput,
  CreateEmailTemplateInput,
  CreatePaymentMethodInput,
  CreatePolicyInput,
  CreateRatePeriodInput,
  CreateRoleThresholdInput,
  CreateSmsTemplateInput,
  CreateTaxInput,
  Currency,
  DocumentSequence,
  DocumentTemplate,
  EmailTemplate,
  ListEmailTemplatesArgs,
  ListSmsTemplatesArgs,
  PaginatedResult,
  PaymentMethod,
  Policy,
  PolicyType,
  RatePeriod,
  RoleThreshold,
  SmsTemplate,
  Tax,
  UpdateCurrencyInput,
  UpdateDocumentSequenceInput,
  UpdateDocumentTemplateInput,
  UpdateEmailTemplateInput,
  UpdatePaymentMethodInput,
  UpdatePolicyInput,
  UpdateRatePeriodInput,
  UpdateRoleThresholdInput,
  UpdateSmsTemplateInput,
  UpdateTaxInput,
  UpdateWorkflowConditionsInput,
  UpdateWorkflowStatusInput,
  UpdateWorkflowStepInput,
  Workflow,
  WorkflowStep,
} from "@hotel-erp/domain-types";

export interface ListPoliciesArgs {
  type: PolicyType;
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

export interface ListCurrenciesArgs {
  status?: "active" | "inactive" | "draft";
  is_base?: boolean;
}

export interface ListTaxesArgs {
  establishment_id?: string;
  page?: number;
  per_page?: number;
}

export class ConfigurationClient {
  public constructor(private readonly http: HttpClient) {}

  // ---- Policies ----------------------------------------------------------
  //
  // Chantier 29 — M6-É8 : `type` est un segment d'URL obligatoire côté
  // backend (`Route::prefix('policies/{type}')`), jamais un paramètre
  // de requête — `GET /policies?type=cancellation` ne correspond à
  // aucune route enregistrée et 404 systématiquement. Confirmé par
  // lecture directe des routes. Toutes les politiques, quel que soit
  // le type, étaient donc invisibles depuis l'écran.
  public async listPolicies(args: ListPoliciesArgs): Promise<PaginatedResult<Policy>> {
    const { type, ...rest } = args;
    const qs = Object.keys(rest).length > 0 ? `?${new URLSearchParams(rest as Record<string, string>)}` : "";
    return this.http.fetchJson<PaginatedResult<Policy>>(`/establishment/configuration/policies/${type}${qs}`);
  }
  public async getPolicy(type: PolicyType, id: string): Promise<ApiResponse<Policy>> {
    return this.http.fetchJson<ApiResponse<Policy>>(`/establishment/configuration/policies/${type}/${id}`);
  }
  // Chantier 29 — M6-É8 : `PolicyController::store/update` valident
  // `$request->validate($rules)` sur des règles **plates** — chaque
  // type a ses propres champs obligatoires au premier niveau (ex.
  // cancellation exige `free_cancellation_hours`/`penalty_type` en
  // clé racine, pas nichés). Le bucket `extras` de l'écran n'a jamais
  // été aplati avant l'envoi : ces champs n'atteignaient jamais le
  // serveur, qui les ignorait silencieusement (`validate()` ne
  // rejette pas les clés en trop, il les élague). Concrètement,
  // aucune politique de type cancellation/guarantee n'a jamais pu être
  // créée avec ses champs obligatoires réels depuis cet écran.
  public async createPolicy(
    type: PolicyType,
    input: Omit<CreatePolicyInput, "type">,
  ): Promise<ApiResponse<Policy>> {
    const { extras, ...common } = input;
    return this.http.fetchJson<ApiResponse<Policy>>(`/establishment/configuration/policies/${type}`, {
      method: "POST",
      body: JSON.stringify({ ...common, ...extras }),
    });
  }
  public async updatePolicy(
    type: PolicyType,
    id: string,
    input: UpdatePolicyInput,
  ): Promise<ApiResponse<Policy>> {
    const { extras, ...common } = input;
    return this.http.fetchJson<ApiResponse<Policy>>(`/establishment/configuration/policies/${type}/${id}`, {
      method: "PATCH",
      body: JSON.stringify({ ...common, ...extras }),
    });
  }
  public async deletePolicy(type: PolicyType, id: string): Promise<ApiResponse<{ id: string }>> {
    return this.http.fetchJson<ApiResponse<{ id: string }>>(`/establishment/configuration/policies/${type}/${id}`, {
      method: "DELETE",
    });
  }

  // ---- Document sequences -----------------------------------------------
  public async listDocumentSequences(
    args?: ListDocumentSequencesArgs,
  ): Promise<PaginatedResult<DocumentSequence>> {
    const qs = args ? `?${new URLSearchParams(args as Record<string, string>)}` : "";
    return this.http.fetchJson<PaginatedResult<DocumentSequence>>(
      `/establishment/configuration/document-sequences${qs}`,
    );
  }
  public async createDocumentSequence(
    input: CreateDocumentSequenceInput,
  ): Promise<ApiResponse<DocumentSequence>> {
    return this.http.fetchJson<ApiResponse<DocumentSequence>>(`/establishment/configuration/document-sequences`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async updateDocumentSequence(
    id: string,
    input: UpdateDocumentSequenceInput,
  ): Promise<ApiResponse<DocumentSequence>> {
    return this.http.fetchJson<ApiResponse<DocumentSequence>>(
      `/establishment/configuration/document-sequences/${id}`,
      { method: "PATCH", body: JSON.stringify(input) },
    );
  }
  public async deleteDocumentSequence(id: string): Promise<ApiResponse<{ id: string }>> {
    return this.http.fetchJson<ApiResponse<{ id: string }>>(
      `/establishment/configuration/document-sequences/${id}`,
      { method: "DELETE" },
    );
  }

  // ---- Payment methods ---------------------------------------------------
  //
  // Chantier 29 — M6-É9 : il n'existe aucun `PaymentMethodController`
  // ni route `payment-methods` (confirmé — aucune route enregistrée,
  // 404 systématique). Le mécanisme réel est le sous-type
  // `payment-method` du dispatch `PolicyController`
  // (`/policies/payment-method`), déjà correctement routé.
  public async listPaymentMethods(
    args?: ListPaymentMethodsArgs,
  ): Promise<PaginatedResult<PaymentMethod>> {
    const qs = args?.establishment_id
      ? `?${new URLSearchParams({ establishment_id: args.establishment_id })}`
      : "";
    return this.http.fetchJson<PaginatedResult<PaymentMethod>>(
      `/establishment/configuration/policies/payment-method${qs}`,
    );
  }
  public async createPaymentMethod(
    input: CreatePaymentMethodInput,
  ): Promise<ApiResponse<PaymentMethod>> {
    return this.http.fetchJson<ApiResponse<PaymentMethod>>(`/establishment/configuration/policies/payment-method`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async updatePaymentMethod(
    id: string,
    input: UpdatePaymentMethodInput,
  ): Promise<ApiResponse<PaymentMethod>> {
    return this.http.fetchJson<ApiResponse<PaymentMethod>>(
      `/establishment/configuration/policies/payment-method/${id}`,
      { method: "PATCH", body: JSON.stringify(input) },
    );
  }
  public async deletePaymentMethod(id: string): Promise<ApiResponse<{ id: string }>> {
    return this.http.fetchJson<ApiResponse<{ id: string }>>(
      `/establishment/configuration/policies/payment-method/${id}`,
      { method: "DELETE" },
    );
  }

  // ---- Currencies -------------------------------------------------------
  public async listTaxes(args?: ListTaxesArgs): Promise<PaginatedResult<Tax>> {
    const qs = args ? `?${new URLSearchParams(args as Record<string, string>)}` : "";
    return this.http.fetchJson<PaginatedResult<Tax>>(`/establishment/configuration/taxes${qs}`);
  }
  public async createTax(input: CreateTaxInput): Promise<ApiResponse<Tax>> {
    return this.http.fetchJson<ApiResponse<Tax>>(`/establishment/configuration/taxes`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async updateTax(id: string, input: UpdateTaxInput): Promise<ApiResponse<Tax>> {
    return this.http.fetchJson<ApiResponse<Tax>>(`/establishment/configuration/taxes/${id}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }
  public async deleteTax(id: string): Promise<ApiResponse<{ id: string }>> {
    return this.http.fetchJson<ApiResponse<{ id: string }>>(`/establishment/configuration/taxes/${id}`, {
      method: "DELETE",
    });
  }

  // ---- Currencies -------------------------------------------------------

  public async listCurrencies(args?: ListCurrenciesArgs): Promise<PaginatedResult<Currency>> {
    const qs = args ? `?${new URLSearchParams(args as Record<string, string>)}` : "";
    return this.http.fetchJson<PaginatedResult<Currency>>(`/establishment/configuration/currencies${qs}`);
  }

  public async getCurrency(id: string): Promise<ApiResponse<Currency>> {
    return this.http.fetchJson<ApiResponse<Currency>>(`/establishment/configuration/currencies/${id}`);
  }

  public async createCurrency(input: CreateCurrencyInput): Promise<ApiResponse<Currency>> {
    return this.http.fetchJson<ApiResponse<Currency>>(`/establishment/configuration/currencies`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async updateCurrency(
    id: string,
    input: UpdateCurrencyInput,
  ): Promise<ApiResponse<Currency>> {
    return this.http.fetchJson<ApiResponse<Currency>>(
      `/establishment/configuration/currencies/${id}`,
      { method: "PATCH", body: JSON.stringify(input) },
    );
  }

  public async deleteCurrency(id: string): Promise<void> {
    await this.http.fetchJson<null>(`/establishment/configuration/currencies/${id}`, {
      method: "DELETE",
    });
  }

  // ---- Rate periods -----------------------------------------------------

  public async listRatePeriods(
    args?: ListRatePeriodsArgs,
  ): Promise<PaginatedResult<RatePeriod>> {
    const qs = args ? `?${new URLSearchParams(args as Record<string, string>)}` : "";
    return this.http.fetchJson<PaginatedResult<RatePeriod>>(
      `/establishment/configuration/rate-periods${qs}`,
    );
  }

  public async getRatePeriod(id: string): Promise<ApiResponse<RatePeriod>> {
    return this.http.fetchJson<ApiResponse<RatePeriod>>(`/establishment/configuration/rate-periods/${id}`);
  }

  public async createRatePeriod(
    input: CreateRatePeriodInput,
  ): Promise<ApiResponse<RatePeriod>> {
    return this.http.fetchJson<ApiResponse<RatePeriod>>(
      `/establishment/configuration/rate-periods`,
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  public async updateRatePeriod(
    id: string,
    input: UpdateRatePeriodInput,
  ): Promise<ApiResponse<RatePeriod>> {
    return this.http.fetchJson<ApiResponse<RatePeriod>>(
      `/establishment/configuration/rate-periods/${id}`,
      { method: "PATCH", body: JSON.stringify(input) },
    );
  }

  public async deleteRatePeriod(id: string): Promise<void> {
    await this.http.fetchJson<null>(`/establishment/configuration/rate-periods/${id}`, {
      method: "DELETE",
    });
  }

  // ---- Document templates -----------------------------------------------

  public async listDocumentTemplates(
    args?: ListDocumentSequencesArgs,
  ): Promise<PaginatedResult<DocumentTemplate>> {
    const qs = args ? `?${new URLSearchParams(args as Record<string, string>)}` : "";
    return this.http.fetchJson<PaginatedResult<DocumentTemplate>>(
      `/establishment/configuration/document-templates${qs}`,
    );
  }

  public async getDocumentTemplate(
    id: string,
  ): Promise<ApiResponse<DocumentTemplate>> {
    return this.http.fetchJson<ApiResponse<DocumentTemplate>>(
      `/establishment/configuration/document-templates/${id}`,
    );
  }

  public async createDocumentTemplate(
    input: CreateDocumentTemplateInput,
  ): Promise<ApiResponse<DocumentTemplate>> {
    return this.http.fetchJson<ApiResponse<DocumentTemplate>>(
      `/establishment/configuration/document-templates`,
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  public async updateDocumentTemplate(
    id: string,
    input: UpdateDocumentTemplateInput,
  ): Promise<ApiResponse<DocumentTemplate>> {
    return this.http.fetchJson<ApiResponse<DocumentTemplate>>(
      `/establishment/configuration/document-templates/${id}`,
      { method: "PATCH", body: JSON.stringify(input) },
    );
  }

  public async deleteDocumentTemplate(id: string): Promise<void> {
    await this.http.fetchJson<null>(`/establishment/configuration/document-templates/${id}`, {
      method: "DELETE",
    });
  }

  // ---- Role thresholds ------------------------------------------------

  public async listRoleThresholds(
    args?: ListDocumentSequencesArgs,
  ): Promise<PaginatedResult<RoleThreshold>> {
    const qs = args ? `?${new URLSearchParams(args as Record<string, string>)}` : "";
    return this.http.fetchJson<PaginatedResult<RoleThreshold>>(
      `/establishment/configuration/role-thresholds${qs}`,
    );
  }

  public async createRoleThreshold(
    input: CreateRoleThresholdInput,
  ): Promise<ApiResponse<RoleThreshold>> {
    return this.http.fetchJson<ApiResponse<RoleThreshold>>(
      `/establishment/configuration/role-thresholds`,
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  public async updateRoleThreshold(
    id: string,
    input: UpdateRoleThresholdInput,
  ): Promise<ApiResponse<RoleThreshold>> {
    return this.http.fetchJson<ApiResponse<RoleThreshold>>(
      `/establishment/configuration/role-thresholds/${id}`,
      { method: "PATCH", body: JSON.stringify(input) },
    );
  }

  public async deleteRoleThreshold(id: string): Promise<void> {
    await this.http.fetchJson<null>(`/establishment/configuration/role-thresholds/${id}`, {
      method: "DELETE",
    });
  }

  // ---- Email templates (M6) -------------------------------------------

  public async listEmailTemplates(
    args?: ListEmailTemplatesArgs,
  ): Promise<PaginatedResult<EmailTemplate>> {
    return this.http.fetchJson<PaginatedResult<EmailTemplate>>(
      `/establishment/configuration/email-templates`,
      {},
      { params: (args ?? {}) as Record<string, unknown> },
    );
  }

  public async getEmailTemplate(
    id: string,
  ): Promise<ApiResponse<EmailTemplate>> {
    return this.http.fetchJson<ApiResponse<EmailTemplate>>(
      `/establishment/configuration/email-templates/${id}`,
    );
  }

  public async createEmailTemplate(
    input: CreateEmailTemplateInput,
  ): Promise<ApiResponse<EmailTemplate>> {
    return this.http.fetchJson<ApiResponse<EmailTemplate>>(
      `/establishment/configuration/email-templates`,
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  public async updateEmailTemplate(
    id: string,
    input: UpdateEmailTemplateInput,
  ): Promise<ApiResponse<EmailTemplate>> {
    return this.http.fetchJson<ApiResponse<EmailTemplate>>(
      `/establishment/configuration/email-templates/${id}`,
      { method: "PATCH", body: JSON.stringify(input) },
    );
  }

  public async deleteEmailTemplate(id: string): Promise<void> {
    await this.http.fetchJson<null>(`/establishment/configuration/email-templates/${id}`, {
      method: "DELETE",
    });
  }

  // ---- SMS templates (M6) -----------------------------------------------
  //
  // Chantier 29 — M6-É14 : `SmsTemplateController` porte un CRUD
  // complet côté backend (`Route::apiResource('sms-templates', ...)`),
  // jusqu'ici jamais exposé côté client malgré un commentaire affirmant
  // le contraire.
  public async listSmsTemplates(
    args?: ListSmsTemplatesArgs,
  ): Promise<PaginatedResult<SmsTemplate>> {
    return this.http.fetchJson<PaginatedResult<SmsTemplate>>(
      `/establishment/configuration/sms-templates`,
      {},
      { params: (args ?? {}) as Record<string, unknown> },
    );
  }
  public async getSmsTemplate(id: string): Promise<ApiResponse<SmsTemplate>> {
    return this.http.fetchJson<ApiResponse<SmsTemplate>>(
      `/establishment/configuration/sms-templates/${id}`,
    );
  }
  public async createSmsTemplate(
    input: CreateSmsTemplateInput,
  ): Promise<ApiResponse<SmsTemplate>> {
    return this.http.fetchJson<ApiResponse<SmsTemplate>>(
      `/establishment/configuration/sms-templates`,
      { method: "POST", body: JSON.stringify(input) },
    );
  }
  public async updateSmsTemplate(
    id: string,
    input: UpdateSmsTemplateInput,
  ): Promise<ApiResponse<SmsTemplate>> {
    return this.http.fetchJson<ApiResponse<SmsTemplate>>(
      `/establishment/configuration/sms-templates/${id}`,
      { method: "PATCH", body: JSON.stringify(input) },
    );
  }
  public async deleteSmsTemplate(id: string): Promise<void> {
    await this.http.fetchJson<null>(`/establishment/configuration/sms-templates/${id}`, {
      method: "DELETE",
    });
  }

  // ---- Workflows d'approbation (M6/M33) ----------------------------------
  //
  // Chantier 30 — catalogue fermé (voir DefaultWorkflowSeeder,
  // backend) : pas de create/delete exposés ici, volontairement.
  public async listWorkflows(): Promise<PaginatedResult<Workflow>> {
    return this.http.fetchJson<PaginatedResult<Workflow>>(
      `/establishment/configuration/workflows`,
    );
  }
  public async getWorkflow(id: string): Promise<ApiResponse<Workflow>> {
    return this.http.fetchJson<ApiResponse<Workflow>>(
      `/establishment/configuration/workflows/${id}`,
    );
  }
  public async updateWorkflowConditions(
    id: string,
    input: UpdateWorkflowConditionsInput,
  ): Promise<ApiResponse<Workflow>> {
    return this.http.fetchJson<ApiResponse<Workflow>>(
      `/establishment/configuration/workflows/${id}`,
      { method: "PATCH", body: JSON.stringify(input) },
    );
  }
  public async updateWorkflowStatus(
    id: string,
    input: UpdateWorkflowStatusInput,
  ): Promise<ApiResponse<Workflow>> {
    return this.http.fetchJson<ApiResponse<Workflow>>(
      `/establishment/configuration/workflows/${id}`,
      { method: "PATCH", body: JSON.stringify(input) },
    );
  }
  public async updateWorkflowStep(
    workflowId: string,
    stepId: string,
    input: UpdateWorkflowStepInput,
  ): Promise<ApiResponse<WorkflowStep>> {
    return this.http.fetchJson<ApiResponse<WorkflowStep>>(
      `/establishment/configuration/workflows/${workflowId}/steps/${stepId}`,
      { method: "PATCH", body: JSON.stringify(input) },
    );
  }
}
