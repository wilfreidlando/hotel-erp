/**
 * Module 19 — Restaurant / Bar (POS) client.
 *
 * Multivente-first design. Every endpoint is shaped to support
 * multiple sales open in parallel.
 */

import type { HttpClient } from "../http-client";
import type {
  AddPosLineInput,
  ApiResponse,
  CreatePosItemInput,
  CreatePosTableInput,
  KitchenTicket,
  ListPosItemsArgs,
  ListPosSalesArgs,
  ListPosTablesArgs,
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
      "/pos/tables",
      {},
      { params: args as Record<string, unknown> },
    );
  }
  public async createTable(input: CreatePosTableInput): Promise<ApiResponse<PosTable>> {
    return this.http.fetchJson<ApiResponse<PosTable>>(`/pos/tables`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async updateTable(id: UUID, input: Partial<CreatePosTableInput>): Promise<ApiResponse<PosTable>> {
    return this.http.fetchJson<ApiResponse<PosTable>>(`/pos/tables/${id}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }
  public async deleteTable(id: UUID): Promise<void> {
    await this.http.fetchJson<null>(`/pos/tables/${id}`, { method: "DELETE" });
  }

  // ---- Items (catalog) -----------------------------------------------
  public async listItems(args?: ListPosItemsArgs): Promise<PaginatedResult<PosItem>> {
    return this.http.fetchJson<PaginatedResult<PosItem>>(
      "/pos/items",
      {},
      { params: args as Record<string, unknown> },
    );
  }
  public async getItem(id: UUID): Promise<ApiResponse<PosItem>> {
    return this.http.fetchJson<ApiResponse<PosItem>>(`/pos/items/${id}`);
  }
  public async createItem(input: CreatePosItemInput): Promise<ApiResponse<PosItem>> {
    return this.http.fetchJson<ApiResponse<PosItem>>(`/pos/items`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async updateItem(id: UUID, input: Partial<CreatePosItemInput>): Promise<ApiResponse<PosItem>> {
    return this.http.fetchJson<ApiResponse<PosItem>>(`/pos/items/${id}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }
  public async deleteItem(id: UUID): Promise<void> {
    await this.http.fetchJson<null>(`/pos/items/${id}`, { method: "DELETE" });
  }

  // ---- Sales (multivente) ---------------------------------------------
  public async listSales(args?: ListPosSalesArgs): Promise<PaginatedResult<PosSale>> {
    return this.http.fetchJson<PaginatedResult<PosSale>>(
      "/pos/sales",
      {},
      { params: args as Record<string, unknown> },
    );
  }
  public async getSale(id: UUID): Promise<ApiResponse<PosSale>> {
    return this.http.fetchJson<ApiResponse<PosSale>>(`/pos/sales/${id}`);
  }
  public async openSale(input: OpenPosSaleInput): Promise<ApiResponse<PosSale>> {
    return this.http.fetchJson<ApiResponse<PosSale>>(`/pos/sales`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async addLine(input: AddPosLineInput): Promise<ApiResponse<PosSale>> {
    return this.http.fetchJson<ApiResponse<PosSale>>(`/pos/sales/${input.sale_id}/lines`, {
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
    return this.http.fetchJson<ApiResponse<PosSale>>(`/pos/sales/lines/${lineId}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }
  public async voidLine(lineId: UUID, reason: string): Promise<ApiResponse<PosSale>> {
    return this.http.fetchJson<ApiResponse<PosSale>>(`/pos/sales/lines/${lineId}/void`, {
      method: "POST",
      body: JSON.stringify({ reason }),
    });
  }
  public async sendLinesToKitchen(saleId: UUID): Promise<ApiResponse<PosSale>> {
    return this.http.fetchJson<ApiResponse<PosSale>>(`/pos/sales/${saleId}/send`, {
      method: "POST",
    });
  }
  public async markLineServed(lineId: UUID): Promise<ApiResponse<PosSale>> {
    return this.http.fetchJson<ApiResponse<PosSale>>(`/pos/sales/lines/${lineId}/serve`, {
      method: "POST",
    });
  }
  public async settleSale(input: SettlePosSaleInput): Promise<ApiResponse<PosSale>> {
    return this.http.fetchJson<ApiResponse<PosSale>>(`/pos/sales/${input.sale_id}/settle`, {
      method: "POST",
      body: JSON.stringify({ payments: input.payments }),
    });
  }
  public async transferSaleToFolio(saleId: UUID): Promise<ApiResponse<PosSale>> {
    return this.http.fetchJson<ApiResponse<PosSale>>(`/pos/sales/${saleId}/transfer-to-folio`, {
      method: "POST",
    });
  }
  public async cancelSale(saleId: UUID, reason: string): Promise<ApiResponse<PosSale>> {
    return this.http.fetchJson<ApiResponse<PosSale>>(`/pos/sales/${saleId}/cancel`, {
      method: "POST",
      body: JSON.stringify({ reason }),
    });
  }

  // ---- Kitchen Display System ---------------------------------------
  public async listKitchenTickets(station?: string): Promise<KitchenTicket[]> {
    return this.http.fetchJson<KitchenTicket[]>(
      "/pos/kitchen/tickets",
      {},
      { params: station ? { station } : undefined },
    );
  }
  public async markTicketReady(ticketId: UUID): Promise<ApiResponse<KitchenTicket>> {
    return this.http.fetchJson<ApiResponse<KitchenTicket>>(
      `/pos/kitchen/tickets/${ticketId}/ready`,
      { method: "POST" },
    );
  }
}
