/**
 * Module 33 — Purchasing (Achats) shared types.
 *
 * Endpoint shape mirrors `/api/v1/purchasing/*`.
 */

import type { ISODateString, UUID } from "./common";

// ---- Suppliers --------------------------------------------------------

export interface Supplier {
  id: UUID;
  establishment_id: UUID;
  code: string;
  name: string;
  legal_name: string | null;
  tax_id: string | null;
  contact_name: string | null;
  email: string | null;
  phone: string | null;
  address: Record<string, string> | null;
  payment_terms_days: number;
  currency: string;
  preferred_language: string;
  is_active: boolean;
  notes: string | null;
  created_at: ISODateString;
}

export interface CreateSupplierInput {
  establishment_id: UUID;
  code: string;
  name: string;
  legal_name?: string | null;
  tax_id?: string | null;
  contact_name?: string | null;
  email?: string | null;
  phone?: string | null;
  address?: Record<string, string> | null;
  payment_terms_days?: number;
  currency?: string;
  preferred_language?: string;
  is_active?: boolean;
  notes?: string | null;
}

// ---- Purchase requests ------------------------------------------------

export type PurchaseRequestStatus =
  | "DRAFT"
  | "PENDING_APPROVAL"
  | "APPROVED"
  | "REJECTED"
  | "CONVERTED"
  | "CANCELLED";

export interface PurchaseRequest {
  id: UUID;
  establishment_id: UUID;
  number: string;
  department_id: UUID | null;
  status: PurchaseRequestStatus;
  requested_by: UUID | null;
  approved_by: UUID | null;
  approved_at: ISODateString | null;
  rejected_by: UUID | null;
  rejected_at: ISODateString | null;
  rejection_reason: string | null;
  converted_to_po_id: UUID | null;
  total_estimated: string;
  currency: string;
  justification: string | null;
  due_date: string | null;
  lines: Array<{
    id: UUID;
    stock_item_id: UUID | null;
    description: string;
    quantity: string;
    unit: string;
    estimated_unit_cost: string;
    estimated_total: string;
    preferred_supplier_id: UUID | null;
    notes: string | null;
  }>;
  created_at: ISODateString;
}

export interface CreatePurchaseRequestInput {
  establishment_id: UUID;
  department_id?: UUID | null;
  justification?: string | null;
  due_date?: string | null;
  currency?: string;
  lines: Array<{
    stock_item_id?: UUID | null;
    description: string;
    quantity: string;
    unit?: string;
    estimated_unit_cost?: string;
    preferred_supplier_id?: UUID | null;
    notes?: string | null;
  }>;
}

// ---- Purchase orders --------------------------------------------------

export type PurchaseOrderStatus =
  | "DRAFT"
  | "PENDING_APPROVAL"
  | "APPROVED"
  | "SENT"
  | "PARTIALLY_RECEIVED"
  | "FULLY_RECEIVED"
  | "INVOICED"
  | "CLOSED"
  | "CANCELLED";

export interface PurchaseOrder {
  id: UUID;
  establishment_id: UUID;
  supplier_id: UUID;
  request_id: UUID | null;
  number: string;
  supplier_reference: string | null;
  status: PurchaseOrderStatus;
  order_date: string;
  expected_delivery_date: string | null;
  subtotal: string;
  tax_total: string;
  total: string;
  currency: string;
  payment_terms_days: number;
  delivery_address: Record<string, string> | null;
  notes: string | null;
  sent_at: ISODateString | null;
  approved_by: UUID | null;
  approved_at: ISODateString | null;
  lines: Array<{
    id: UUID;
    stock_item_id: UUID | null;
    description: string;
    quantity_ordered: string;
    quantity_received: string;
    unit: string;
    unit_cost: string;
    tax_rate: string;
    line_total: string;
  }>;
  created_at: ISODateString;
}

export interface CreatePurchaseOrderInput {
  establishment_id: UUID;
  supplier_id: UUID;
  order_date: string;
  expected_delivery_date?: string | null;
  notes?: string | null;
  delivery_address?: Record<string, string> | null;
  lines: Array<{
    stock_item_id?: UUID | null;
    description: string;
    quantity_ordered: string;
    unit?: string;
    unit_cost: string;
    tax_rate?: string;
    tax_id?: UUID | null;
  }>;
}

// ---- Goods receipts ---------------------------------------------------

export type GoodsReceiptStatus = "DRAFT" | "RECEIVED" | "VALIDATED" | "CANCELLED";

export interface GoodsReceipt {
  id: UUID;
  establishment_id: UUID;
  po_id: UUID;
  receipt_number: string;
  status: GoodsReceiptStatus;
  received_by: UUID | null;
  received_at: ISODateString;
  delivery_note_ref: string | null;
  subtotal: string;
  tax_total: string;
  total: string;
  notes: string | null;
  validated_by: UUID | null;
  validated_at: ISODateString | null;
  lines: Array<{
    id: UUID;
    po_line_id: UUID;
    stock_item_id: UUID | null;
    warehouse_id: UUID;
    quantity_received: string;
    unit_cost: string;
    line_total: string;
    accepted: boolean;
    refused_qty: string;
    refusal_reason: string | null;
    lot_reference: string | null;
    expiry_date: string | null;
  }>;
}

export interface CreateGoodsReceiptInput {
  establishment_id: UUID;
  po_id: UUID;
  delivery_note_ref?: string | null;
  notes?: string | null;
  lines: Array<{
    po_line_id: UUID;
    warehouse_id: UUID;
    quantity_received: string;
    unit_cost: string;
    accepted?: boolean;
    refused_qty?: string;
    refusal_reason?: string | null;
    lot_reference?: string | null;
    expiry_date?: string | null;
  }>;
}

// ---- Supplier invoices ------------------------------------------------

export type SupplierInvoiceStatus =
  | "PENDING_MATCH"
  | "THREE_WAY_MATCHED"
  | "TWO_WAY_MATCHED"
  | "DISPUTED"
  | "APPROVED"
  | "PAID"
  | "CANCELLED";

export interface SupplierInvoice {
  id: UUID;
  establishment_id: UUID;
  supplier_id: UUID;
  po_id: UUID | null;
  invoice_number: string;
  invoice_date: string;
  due_date: string;
  subtotal: string;
  tax_total: string;
  total: string;
  currency: string;
  status: SupplierInvoiceStatus;
  matched_at: ISODateString | null;
  matched_by: UUID | null;
  match_variances: Record<string, unknown> | null;
  approved_by: UUID | null;
  approved_at: ISODateString | null;
  paid_at: ISODateString | null;
  dispute_reason: string | null;
  document_id: UUID | null;
  created_at: ISODateString;
}

export interface CreateSupplierInvoiceInput {
  establishment_id: UUID;
  supplier_id: UUID;
  po_id?: UUID | null;
  invoice_number: string;
  invoice_date: string;
  due_date: string;
  subtotal: string;
  tax_total: string;
  total: string;
  currency?: string;
  document_id?: UUID | null;
}

// ---- Purchasing dashboard ---------------------------------------------

export interface PurchasingDashboard {
  pending_purchase_requests: number;
  open_purchase_orders: number;
  pending_invoices: number;
  invoices_to_pay: number;
  total_to_pay_amount: number;
}

// ---- List query args --------------------------------------------------

export interface ListSuppliersArgs {
  establishment_id?: UUID;
  is_active?: boolean;
}

export interface ListPurchaseRequestsArgs {
  establishment_id?: UUID;
  status?: PurchaseRequestStatus;
}

export interface ListPurchaseOrdersArgs {
  establishment_id?: UUID;
  status?: PurchaseOrderStatus;
  supplier_id?: UUID;
}

export interface ListGoodsReceiptsArgs {
  establishment_id?: UUID;
  po_id?: UUID;
  status?: GoodsReceiptStatus;
}

export interface ListSupplierInvoicesArgs {
  establishment_id?: UUID;
  supplier_id?: UUID;
  status?: SupplierInvoiceStatus;
}
