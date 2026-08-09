/**
 * Module 33 — Purchasing (Achats) client.
 *
 * Cycle complet : Supplier → PurchaseRequest → PurchaseOrder → GoodsReceipt
 *                → SupplierInvoice → 3-way match → Approve → Pay.
 */

import type { HttpClient } from "../http-client";
import type {
  ApiResponse,
  CreateGoodsReceiptInput,
  CreatePurchaseOrderInput,
  CreatePurchaseRequestInput,
  CreateSupplierInput,
  CreateSupplierInvoiceInput,
  GoodsReceipt,
  ListGoodsReceiptsArgs,
  ListPurchaseOrdersArgs,
  ListPurchaseRequestsArgs,
  ListSuppliersArgs,
  ListSupplierInvoicesArgs,
  PaginatedResult,
  PurchaseOrder,
  PurchaseRequest,
  PurchasingDashboard,
  Supplier,
  SupplierInvoice,
  SupplierInvoiceStatus,
  UUID,
} from "@hotel-erp/domain-types";

export class PurchasingClient {
  public constructor(private readonly http: HttpClient) {}

  // ---- Suppliers ---------------------------------------------------------

  public async listSuppliers(args?: ListSuppliersArgs): Promise<PaginatedResult<Supplier>> {
    return this.http.fetchJson<PaginatedResult<Supplier>>(
      "/establishment/purchasing/suppliers",
      {},
      { params: args as Record<string, unknown> },
    );
  }

  public async getSupplier(id: UUID): Promise<ApiResponse<Supplier>> {
    return this.http.fetchJson<ApiResponse<Supplier>>(`/establishment/purchasing/suppliers/${id}`);
  }

  public async createSupplier(input: CreateSupplierInput): Promise<ApiResponse<Supplier>> {
    return this.http.fetchJson<ApiResponse<Supplier>>("/establishment/purchasing/suppliers", {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async updateSupplier(id: UUID, input: Partial<CreateSupplierInput>): Promise<ApiResponse<Supplier>> {
    return this.http.fetchJson<ApiResponse<Supplier>>(`/establishment/purchasing/suppliers/${id}`, {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }

  // ---- Purchase requests -------------------------------------------------

  public async listPurchaseRequests(args?: ListPurchaseRequestsArgs): Promise<PaginatedResult<PurchaseRequest>> {
    return this.http.fetchJson<PaginatedResult<PurchaseRequest>>(
      "/establishment/purchasing/purchase-requests",
      {},
      { params: args as Record<string, unknown> },
    );
  }

  public async getPurchaseRequest(id: UUID): Promise<ApiResponse<PurchaseRequest>> {
    return this.http.fetchJson<ApiResponse<PurchaseRequest>>(`/establishment/purchasing/purchase-requests/${id}`);
  }

  public async createPurchaseRequest(input: CreatePurchaseRequestInput): Promise<ApiResponse<PurchaseRequest>> {
    return this.http.fetchJson<ApiResponse<PurchaseRequest>>("/establishment/purchasing/purchase-requests", {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async submitPurchaseRequest(id: UUID): Promise<ApiResponse<PurchaseRequest>> {
    return this.http.fetchJson<ApiResponse<PurchaseRequest>>(`/establishment/purchasing/purchase-requests/${id}/submit`, {
      method: "POST",
    });
  }

  public async approvePurchaseRequest(id: UUID): Promise<ApiResponse<PurchaseRequest>> {
    return this.http.fetchJson<ApiResponse<PurchaseRequest>>(`/establishment/purchasing/purchase-requests/${id}/approve`, {
      method: "POST",
    });
  }

  public async rejectPurchaseRequest(id: UUID, reason: string): Promise<ApiResponse<PurchaseRequest>> {
    return this.http.fetchJson<ApiResponse<PurchaseRequest>>(`/establishment/purchasing/purchase-requests/${id}/reject`, {
      method: "POST",
      body: JSON.stringify({ reason }),
    });
  }

  public async convertPurchaseRequestToPo(
    id: UUID,
    supplierId: UUID,
  ): Promise<ApiResponse<PurchaseOrder>> {
    return this.http.fetchJson<ApiResponse<PurchaseOrder>>(`/establishment/purchasing/purchase-requests/${id}/convert-to-po`, {
      method: "POST",
      body: JSON.stringify({ supplier_id: supplierId }),
    });
  }

  // ---- Purchase orders ---------------------------------------------------

  public async listPurchaseOrders(args?: ListPurchaseOrdersArgs): Promise<PaginatedResult<PurchaseOrder>> {
    return this.http.fetchJson<PaginatedResult<PurchaseOrder>>(
      "/establishment/purchasing/purchase-orders",
      {},
      { params: args as Record<string, unknown> },
    );
  }

  public async getPurchaseOrder(id: UUID): Promise<ApiResponse<PurchaseOrder>> {
    return this.http.fetchJson<ApiResponse<PurchaseOrder>>(`/establishment/purchasing/purchase-orders/${id}`);
  }

  public async createPurchaseOrder(input: CreatePurchaseOrderInput): Promise<ApiResponse<PurchaseOrder>> {
    return this.http.fetchJson<ApiResponse<PurchaseOrder>>("/establishment/purchasing/purchase-orders", {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async approvePurchaseOrder(id: UUID): Promise<ApiResponse<PurchaseOrder>> {
    return this.http.fetchJson<ApiResponse<PurchaseOrder>>(`/establishment/purchasing/purchase-orders/${id}/approve`, {
      method: "POST",
    });
  }

  public async sendPurchaseOrder(id: UUID): Promise<ApiResponse<PurchaseOrder>> {
    return this.http.fetchJson<ApiResponse<PurchaseOrder>>(`/establishment/purchasing/purchase-orders/${id}/send`, {
      method: "POST",
    });
  }

  public async cancelPurchaseOrder(id: UUID): Promise<ApiResponse<PurchaseOrder>> {
    return this.http.fetchJson<ApiResponse<PurchaseOrder>>(`/establishment/purchasing/purchase-orders/${id}/cancel`, {
      method: "POST",
    });
  }

  // ---- Goods receipts ----------------------------------------------------

  public async listGoodsReceipts(args?: ListGoodsReceiptsArgs): Promise<PaginatedResult<GoodsReceipt>> {
    return this.http.fetchJson<PaginatedResult<GoodsReceipt>>(
      "/establishment/purchasing/goods-receipts",
      {},
      { params: args as Record<string, unknown> },
    );
  }

  public async getGoodsReceipt(id: UUID): Promise<ApiResponse<GoodsReceipt>> {
    return this.http.fetchJson<ApiResponse<GoodsReceipt>>(`/establishment/purchasing/goods-receipts/${id}`);
  }

  public async createGoodsReceipt(input: CreateGoodsReceiptInput): Promise<ApiResponse<GoodsReceipt>> {
    return this.http.fetchJson<ApiResponse<GoodsReceipt>>("/establishment/purchasing/goods-receipts", {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  // ---- Supplier invoices -------------------------------------------------

  public async listSupplierInvoices(args?: ListSupplierInvoicesArgs): Promise<PaginatedResult<SupplierInvoice>> {
    return this.http.fetchJson<PaginatedResult<SupplierInvoice>>(
      "/establishment/purchasing/supplier-invoices",
      {},
      { params: args as Record<string, unknown> },
    );
  }

  public async getSupplierInvoice(id: UUID): Promise<ApiResponse<SupplierInvoice>> {
    return this.http.fetchJson<ApiResponse<SupplierInvoice>>(`/establishment/purchasing/supplier-invoices/${id}`);
  }

  public async createSupplierInvoice(input: CreateSupplierInvoiceInput): Promise<ApiResponse<SupplierInvoice>> {
    return this.http.fetchJson<ApiResponse<SupplierInvoice>>("/establishment/purchasing/supplier-invoices", {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async runThreeWayMatch(id: UUID): Promise<ApiResponse<SupplierInvoice>> {
    return this.http.fetchJson<ApiResponse<SupplierInvoice>>(`/establishment/purchasing/supplier-invoices/${id}/three-way-match`, {
      method: "POST",
    });
  }

  public async approveSupplierInvoice(id: UUID): Promise<ApiResponse<SupplierInvoice>> {
    return this.http.fetchJson<ApiResponse<SupplierInvoice>>(`/establishment/purchasing/supplier-invoices/${id}/approve`, {
      method: "POST",
    });
  }

  public async disputeSupplierInvoice(id: UUID, reason: string): Promise<ApiResponse<SupplierInvoice>> {
    return this.http.fetchJson<ApiResponse<SupplierInvoice>>(`/establishment/purchasing/supplier-invoices/${id}/dispute`, {
      method: "POST",
      body: JSON.stringify({ reason }),
    });
  }

  public async paySupplierInvoice(id: UUID): Promise<ApiResponse<SupplierInvoice>> {
    return this.http.fetchJson<ApiResponse<SupplierInvoice>>(`/establishment/purchasing/supplier-invoices/${id}/pay`, {
      method: "POST",
    });
  }

  // ---- Dashboard ---------------------------------------------------------

  public async getDashboard(establishmentId: UUID): Promise<PurchasingDashboard> {
    return this.http.fetchJson<PurchasingDashboard>(
      "/establishment/purchasing/dashboard",
      {},
      { params: { establishment_id: establishmentId } },
    );
  }
}

export type { SupplierInvoiceStatus };
