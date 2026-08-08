/**
 * Purchasing (Module 33) repository contract.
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
import type { Paginated, Query } from "../core/repository";

export interface PurchasingRepository {
  // ---- Suppliers ---------------------------------------------------------
  findSupplier(id: UUID): Promise<Supplier | null>;
  listSuppliers(query?: Query<Supplier>): Promise<Paginated<Supplier>>;

  // ---- Purchase requests ------------------------------------------------
  listPurchaseRequests(
    query?: Query<PurchaseRequest>,
  ): Promise<Paginated<PurchaseRequest>>;

  // ---- Purchase orders --------------------------------------------------
  findPurchaseOrder(id: UUID): Promise<PurchaseOrder | null>;
  listPurchaseOrders(
    query?: Query<PurchaseOrder>,
  ): Promise<Paginated<PurchaseOrder>>;
  createPurchaseOrder(input: CreatePurchaseOrderInput): Promise<PurchaseOrder>;
  approvePurchaseOrder(id: UUID): Promise<PurchaseOrder>;
  sendPurchaseOrder(id: UUID): Promise<PurchaseOrder>;

  // ---- Goods receipts ---------------------------------------------------
  findGoodsReceipt(id: UUID): Promise<GoodsReceipt | null>;
  listGoodsReceipts(
    query?: Query<GoodsReceipt>,
  ): Promise<Paginated<GoodsReceipt>>;
  createGoodsReceipt(
    input: Omit<GoodsReceipt, "id" | "created_at" | "updated_at">,
  ): Promise<GoodsReceipt>;

  // ---- Supplier invoices -----------------------------------------------
  findSupplierInvoice(id: UUID): Promise<SupplierInvoice | null>;
  listSupplierInvoices(
    query?: Query<SupplierInvoice>,
  ): Promise<Paginated<SupplierInvoice>>;
}