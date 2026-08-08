/**
 * HTTP implementation of `PurchasingRepository`.
 */
import type {
  CreatePurchaseOrderInput,
  GoodsReceipt,
  PurchaseOrder,
  PurchaseRequest,
  Supplier,
  SupplierInvoice,
  UUID,
} from "@hotel-erp/domain-types";
import type { HotelErpClient } from "@hotel-erp/api-client";
import type { Paginated, Query } from "../core/repository";
import type { PurchasingRepository } from "./purchasing.repository";

export class HttpPurchasingRepository implements PurchasingRepository {
  constructor(private readonly client: HotelErpClient) {}

  async findSupplier(id: UUID): Promise<Supplier | null> {
    try {
      const res = await this.client.purchasing.getSupplier(id);
      return res.data;
    } catch {
      return null;
    }
  }

  async listSuppliers(): Promise<Paginated<Supplier>> {
    const result = await this.client.purchasing.listSuppliers();
    return { items: (result.data ?? []) as Supplier[], nextCursor: null };
  }

  async listPurchaseRequests(): Promise<Paginated<PurchaseRequest>> {
    const result = await this.client.purchasing.listPurchaseRequests();
    return {
      items: (result.data ?? []) as PurchaseRequest[],
      nextCursor: null,
    };
  }

  async findPurchaseOrder(id: UUID): Promise<PurchaseOrder | null> {
    try {
      const res = await this.client.purchasing.getPurchaseOrder(id);
      return res.data;
    } catch {
      return null;
    }
  }

  async listPurchaseOrders(): Promise<Paginated<PurchaseOrder>> {
    const result = await this.client.purchasing.listPurchaseOrders();
    return {
      items: (result.data ?? []) as PurchaseOrder[],
      nextCursor: null,
    };
  }

  async createPurchaseOrder(input: CreatePurchaseOrderInput): Promise<PurchaseOrder> {
    const res = await this.client.purchasing.createPurchaseOrder(input);
    return res.data;
  }

  async approvePurchaseOrder(id: UUID): Promise<PurchaseOrder> {
    const res = await this.client.purchasing.approvePurchaseOrder(id);
    return res.data;
  }

  async sendPurchaseOrder(id: UUID): Promise<PurchaseOrder> {
    const res = await this.client.purchasing.sendPurchaseOrder(id);
    return res.data;
  }

  async findGoodsReceipt(id: UUID): Promise<GoodsReceipt | null> {
    try {
      const res = await this.client.purchasing.getGoodsReceipt(id);
      return res.data;
    } catch {
      return null;
    }
  }

  async listGoodsReceipts(): Promise<Paginated<GoodsReceipt>> {
    const result = await this.client.purchasing.listGoodsReceipts();
    return {
      items: (result.data ?? []) as GoodsReceipt[],
      nextCursor: null,
    };
  }

  async createGoodsReceipt(
    input: Omit<GoodsReceipt, "id" | "created_at" | "updated_at">,
  ): Promise<GoodsReceipt> {
    const res = await this.client.purchasing.createGoodsReceipt(
      input as never,
    );
    return res.data;
  }

  async findSupplierInvoice(id: UUID): Promise<SupplierInvoice | null> {
    try {
      const res = await this.client.purchasing.getSupplierInvoice(id);
      return res.data;
    } catch {
      return null;
    }
  }

  async listSupplierInvoices(): Promise<Paginated<SupplierInvoice>> {
    const result = await this.client.purchasing.listSupplierInvoices();
    return {
      items: (result.data ?? []) as SupplierInvoice[],
      nextCursor: null,
    };
  }
}