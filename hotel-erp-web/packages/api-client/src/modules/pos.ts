/**
 * Module 19 — Restaurant / Bar (POS) client.
 *
 * Multivente-first design. Every endpoint is shaped to support
 * multiple sales open in parallel.
 */

import type { HttpClient } from "../http-client";
import type {
  AddPosLineInput,
  ApplyPosAdjustmentInput,
  ApiResponse,
  CashSession,
  CashSessionDetail,
  CloseCashSessionInput,
  CreatePosItemInput,
  CreatePosTableInput,
  KitchenTicket,
  ListPosItemsArgs,
  ListPosSalesArgs,
  ListPosTablesArgs,
  OpenCashSessionInput,
  OpenPosSaleInput,
  PaginatedResult,
  PosItem,
  PosSale,
  PosTable,
  SettlePosSaleInput,
  UpdatePosLineInput,
  UUID,
} from "@hotel-erp/domain-types";

export class PosClient {
  public constructor(private readonly http: HttpClient) {}

  // ---- Floor plan / tables -------------------------------------------
  public async listTables(args?: ListPosTablesArgs): Promise<PaginatedResult<PosTable>> {
    return this.http.fetchJson<PaginatedResult<PosTable>>(
      "/establishment/pos/tables",
      {},
      { params: args as Record<string, unknown> },
    );
  }
  public async createTable(input: CreatePosTableInput): Promise<ApiResponse<PosTable>> {
    return this.http.fetchJson<ApiResponse<PosTable>>(`/establishment/pos/tables`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async updateTable(id: UUID, input: Partial<CreatePosTableInput>): Promise<ApiResponse<PosTable>> {
    return this.http.fetchJson<ApiResponse<PosTable>>(`/establishment/pos/tables/${id}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }
  public async deleteTable(id: UUID): Promise<void> {
    await this.http.fetchJson<null>(`/establishment/pos/tables/${id}`, { method: "DELETE" });
  }

  // ---- Items (catalog) -----------------------------------------------
  public async listItems(args?: ListPosItemsArgs): Promise<PaginatedResult<PosItem>> {
    return this.http.fetchJson<PaginatedResult<PosItem>>(
      "/establishment/pos/items",
      {},
      { params: args as Record<string, unknown> },
    );
  }
  public async getItem(id: UUID): Promise<ApiResponse<PosItem>> {
    return this.http.fetchJson<ApiResponse<PosItem>>(`/establishment/pos/items/${id}`);
  }
  public async createItem(input: CreatePosItemInput): Promise<ApiResponse<PosItem>> {
    return this.http.fetchJson<ApiResponse<PosItem>>(`/establishment/pos/items`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async updateItem(id: UUID, input: Partial<CreatePosItemInput>): Promise<ApiResponse<PosItem>> {
    return this.http.fetchJson<ApiResponse<PosItem>>(`/establishment/pos/items/${id}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }
  public async deleteItem(id: UUID): Promise<void> {
    await this.http.fetchJson<null>(`/establishment/pos/items/${id}`, { method: "DELETE" });
  }

  // ---- Sales (multivente) ---------------------------------------------
  public async listSales(args?: ListPosSalesArgs): Promise<PaginatedResult<PosSale>> {
    return this.http.fetchJson<PaginatedResult<PosSale>>(
      "/establishment/pos/sales",
      {},
      { params: args as Record<string, unknown> },
    );
  }
  public async getSale(id: UUID): Promise<ApiResponse<PosSale>> {
    return this.http.fetchJson<ApiResponse<PosSale>>(`/establishment/pos/sales/${id}`);
  }
  public async openSale(input: OpenPosSaleInput): Promise<ApiResponse<PosSale>> {
    return this.http.fetchJson<ApiResponse<PosSale>>(`/establishment/pos/sales`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async addLine(input: AddPosLineInput): Promise<ApiResponse<PosSale>> {
    return this.http.fetchJson<ApiResponse<PosSale>>(`/establishment/pos/sales/${input.sale_id}/lines`, {
      method: "POST",
      body: JSON.stringify({
        item_id: input.item_id,
        quantity: input.quantity,
        modifiers: input.modifiers,
        notes: input.notes,
      }),
    });
  }
  public async updateLine(lineId: UUID, input: UpdatePosLineInput): Promise<ApiResponse<PosSale>> {
    return this.http.fetchJson<ApiResponse<PosSale>>(`/establishment/pos/sales/lines/${lineId}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }
  public async voidLine(lineId: UUID, reason: string): Promise<ApiResponse<PosSale>> {
    return this.http.fetchJson<ApiResponse<PosSale>>(`/establishment/pos/sales/lines/${lineId}/void`, {
      method: "POST",
      body: JSON.stringify({ reason }),
    });
  }
  // Sprint A3 — HOTFIX-CHECKLIST.md#c3.3. The backend exposes only
// `POST /pos/sales/{saleId}/lines/{lineId}/send-to-kitchen` (line-by-line).
// There is no bulk endpoint. The caller iterates over the draft lines.
public async sendLineToKitchen(saleId: UUID, lineId: UUID): Promise<ApiResponse<PosSale>> {
    return this.http.fetchJson<ApiResponse<PosSale>>(
      `/establishment/pos/sales/${saleId}/lines/${lineId}/send-to-kitchen`,
      { method: "POST" },
    );
  }

  /**
   * Convenience helper: send every line of the sale to the kitchen.
   * Equivalent to the legacy `sendLinesToKitchen(saleId)` which 404'd
   * because no bulk endpoint exists on the backend.
   */
  public async sendAllLinesToKitchen(
    saleId: UUID,
    lines: Array<{ id: UUID; status: string }>,
  ): Promise<PosSale[]> {
    const drafts = lines.filter((l) => l.status === "draft");
    const results: PosSale[] = [];
    for (const line of drafts) {
      const r = await this.sendLineToKitchen(saleId, line.id);
      results.push(r.data);
    }
    return results;
  }

  public async markLineServed(saleId: UUID, lineId: UUID): Promise<ApiResponse<PosSale>> {
    return this.http.fetchJson<ApiResponse<PosSale>>(
      `/establishment/pos/sales/${saleId}/lines/${lineId}/serve`,
      { method: "POST" },
    );
  }
  public async settleSale(input: SettlePosSaleInput): Promise<ApiResponse<PosSale>> {
    return this.http.fetchJson<ApiResponse<PosSale>>(`/establishment/pos/sales/${input.sale_id}/settle`, {
      method: "POST",
      body: JSON.stringify({ payments: input.payments }),
    });
  }
  public async transferSaleToFolio(saleId: UUID): Promise<ApiResponse<PosSale>> {
    return this.http.fetchJson<ApiResponse<PosSale>>(`/establishment/pos/sales/${saleId}/transfer-to-folio`, {
      method: "POST",
    });
  }

  public async splitBill(input: { sale_id: UUID; splits: Array<{ line_ids: string[]; target_server_user_id?: string; target_table_id?: string }> }): Promise<ApiResponse<{ parent: PosSale; sub_sales: PosSale[] }>> {
    return this.http.fetchJson<ApiResponse<{ parent: PosSale; sub_sales: PosSale[] }>>(
      `/establishment/pos/sales/${input.sale_id}/split`,
      {
        method: "POST",
        body: JSON.stringify({ splits: input.splits }),
      },
    );
  }

  public async transferTable(saleId: UUID, targetTableId: UUID | null): Promise<ApiResponse<PosSale>> {
    return this.http.fetchJson<ApiResponse<PosSale>>(`/establishment/pos/sales/${saleId}/transfer-table`, {
      method: "POST",
      body: JSON.stringify({ target_table_id: targetTableId }),
    });
  }

  /**
   * Apply a manager adjustment (DISCOUNT | COMP | GRATUITY | TIP) to a
   * sale. M19-12 / M6-C4 — the backend enforces the RoleThreshold
   * via {@see AdjustmentThresholdGuard}; an over-threshold adjustment
   * with a non-pos_lead actor returns 422.
   */
  public async applyAdjustment(
    input: ApplyPosAdjustmentInput,
  ): Promise<ApiResponse<PosSale>> {
    return this.http.fetchJson<ApiResponse<PosSale>>(
      `/establishment/pos/sales/${input.sale_id}/adjustments`,
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  public async cancelSale(saleId: UUID, reason: string): Promise<ApiResponse<PosSale>> {
    return this.http.fetchJson<ApiResponse<PosSale>>(`/establishment/pos/sales/${saleId}/cancel`, {
      method: "POST",
      body: JSON.stringify({ reason }),
    });
  }

  // ---- Cash session (Module 31 — seul point d'entrée réel, chantier 5
  // Lot 4 / M31-É1 : `BillingClient` et `CheckInClient` en portaient
  // chacun une copie mais sans appelant réel — supprimées) ----------
  public async currentCashSession(establishmentId: UUID): Promise<ApiResponse<CashSession | null>> {
    return this.http.fetchJson<ApiResponse<CashSession | null>>(
      "/establishment/pos/cash-session/current",
      {},
      { params: { establishment_id: establishmentId } },
    );
  }

  public async openCashSession(
    input: OpenCashSessionInput & { idempotency_key?: string | null },
  ): Promise<ApiResponse<CashSession>> {
    return this.http.fetchJson<ApiResponse<CashSession>>("/establishment/pos/cash-session/open", {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async closeCashSession(
    id: UUID,
    input: CloseCashSessionInput & { idempotency_key?: string | null },
  ): Promise<ApiResponse<CashSession>> {
    return this.http.fetchJson<ApiResponse<CashSession>>(`/establishment/pos/cash-session/${id}/close`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async zReport(id: UUID): Promise<ApiResponse<unknown>> {
    return this.http.fetchJson<ApiResponse<unknown>>(`/establishment/pos/cash-session/${id}/z-report`);
  }

  // ---- Cash session workspace (Lot 4 — comptage par coupure,
  //      mouvements hors encaissement, rendu monnaie arrondi) ------
  // Routes sous `/establishment/cash-session/{id}/*` — séparées du
  // namespace POS pour ne pas casser les routes existantes.
  public async getCashSessionDetail(id: UUID): Promise<ApiResponse<CashSessionDetail>> {
    return this.http.fetchJson<ApiResponse<CashSessionDetail>>(
      `/establishment/cash-session/${id}`,
    );
  }

  public async declareCashCounts(
    id: UUID,
    counts: Array<{ denomination_value: number; count: number; notes?: string | null }>,
  ): Promise<ApiResponse<{ id: UUID; counted_total: number }>> {
    return this.http.fetchJson<ApiResponse<{ id: UUID; counted_total: number }>>(
      `/establishment/cash-session/${id}/counts`,
      { method: "POST", body: JSON.stringify({ counts }) },
    );
  }

  public async declareCashMovement(
    id: UUID,
    input: {
      direction: "IN" | "OUT";
      kind: "TOPUP" | "WITHDRAWAL" | "SAFE_DROP" | "SAFE_PICKUP" | "ADJUSTMENT";
      currency: string;
      amount: number;
      reason?: string | null;
    },
  ): Promise<ApiResponse<{ id: UUID; direction: string; kind: string; amount: number; currency: string; declared_at: string }>> {
    return this.http.fetchJson<ApiResponse<{
      id: UUID; direction: string; kind: string; amount: number; currency: string; declared_at: string;
    }>>(`/establishment/cash-session/${id}/movements`, {
      method: "POST", body: JSON.stringify(input),
    });
  }

  public async computeRoundChange(
    id: UUID,
    input: { exact_total: number; amount_tendered: number; currency?: string },
  ): Promise<ApiResponse<{ rounded_total: number; change: number; adjustment_cents: number }>> {
    return this.http.fetchJson<ApiResponse<{ rounded_total: number; change: number; adjustment_cents: number }>>(
      `/establishment/cash-session/${id}/round-change`,
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  // ---- Kitchen Display System ---------------------------------------
  //
  // Le backend renvoie l'enveloppe paginée standard
  // `{ data: [...], meta: { request_id, server_time, ... } }` (cf.
  // ADR-0005 dans le monorepo). L'ancien type `Promise<KitchenTicket[]>`
  // était faux — le code consommateur lisait `.data` directement et
  // plantait (`(tickets.data ?? []).map is not a function`). Voir
  // écart F5 de l'audit portail 2026-08-21.
  public async listKitchenTickets(
    station?: string,
    establishmentId?: UUID,
  ): Promise<PaginatedResult<KitchenTicket>> {
    return this.http.fetchJson<PaginatedResult<KitchenTicket>>(
      "/establishment/pos/kitchen/tickets",
      {},
      {
        params: {
          ...(station ? { station } : {}),
          ...(establishmentId ? { establishment_id: establishmentId } : {}),
        },
      },
    );
  }

  /**
   * Bump a kitchen line to the next status.
   * (sent → in_preparation → ready → served). The name `bump` is
   * the kitchen-team vernacular; the parameter is a line id.
   */
  public async bumpKitchenLine(lineId: UUID): Promise<ApiResponse<{ id: UUID; status: string }>> {
    return this.http.fetchJson<ApiResponse<{ id: UUID; status: string }>>(
      `/establishment/pos/kitchen/tickets/${lineId}/bump`,
      { method: "POST" },
    );
  }
}
