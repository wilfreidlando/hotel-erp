import { z } from "zod";

const uuid = z.string().uuid();

export const createPurchaseRequestSchema = z.object({
  supplier_id: uuid.optional().nullable(),
  department_id: uuid.optional().nullable(),
  needed_by: z.string().regex(/^\d{4}-\d{2}-\d{2}$/, "Date YYYY-MM-DD requise").optional().nullable(),
  justification: z.string().min(10, "Justification requise (min 10)").max(2000),
  lines: z.array(z.object({
    stock_item_id: uuid,
    quantity: z.coerce.number().positive("Quantité > 0"),
    unit_price_estimated: z.coerce.number().min(0).optional(),
  })).min(1, "Au moins une ligne requise").max(100),
});

export type CreatePurchaseRequestFormValues = z.infer<typeof createPurchaseRequestSchema>;

export const createPurchaseOrderSchema = z.object({
  supplier_id: uuid,
  expected_delivery: z.string().regex(/^\d{4}-\d{2}-\d{2}$/).optional().nullable(),
  lines: z.array(z.object({
    stock_item_id: uuid,
    quantity: z.coerce.number().positive(),
    unit_price: z.coerce.number().min(0),
  })).min(1).max(200),
  notes: z.string().max(2000).optional().nullable(),
});

export type CreatePurchaseOrderFormValues = z.infer<typeof createPurchaseOrderSchema>;

export const createSupplierInvoiceSchema = z.object({
  purchase_order_id: uuid.optional().nullable(),
  goods_receipt_id: uuid.optional().nullable(),
  supplier_id: uuid,
  invoice_number: z.string().min(1).max(64),
  invoice_date: z.string().regex(/^\d{4}-\d{2}-\d{2}$/),
  due_date: z.string().regex(/^\d{4}-\d{2}-\d{2}$/).optional().nullable(),
  total: z.coerce.number().positive(),
  tax_total: z.coerce.number().min(0).default(0),
  // Chantier 29 (suite) — pas de défaut "EUR" en dur : la devise vient
  // de l'établissement (`useCurrencyConversion().base`) ou du
  // fournisseur sélectionné, jamais d'une constante.
  currency: z.string().length(3, "Devise ISO 4217 requise"),
  lines: z.array(z.object({
    description: z.string().min(1).max(500),
    quantity: z.coerce.number().positive(),
    unit_price: z.coerce.number().min(0),
    tax_rate: z.coerce.number().min(0).max(1).default(0),
  })).min(1).max(200),
});

export type CreateSupplierInvoiceFormValues = z.infer<typeof createSupplierInvoiceSchema>;