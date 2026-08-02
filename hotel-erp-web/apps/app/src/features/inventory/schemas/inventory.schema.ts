import { z } from "zod";

const uuid = z.string().uuid();

export const createStockItemSchema = z.object({
  category_id: uuid,
  default_warehouse_id: uuid.optional().nullable(),
  default_supplier_id: uuid.optional().nullable(),
  tax_id: uuid.optional().nullable(),
  sku: z.string().max(64),
  name: z.string().min(1).max(128),
  kind: z.enum([
    "FOOD",
    "BEVERAGE",
    "ALCOHOL",
    "AMENITY",
    "CLEANING",
    "LINEN",
    "MAINTENANCE",
    "OTHER",
  ]),
  unit: z.enum(["PIECE", "KG", "G", "L", "ML", "M", "M2", "M3", "HOUR", "DAY"]),
  cost_price: z.coerce.number().min(0).default(0),
  sale_price: z.coerce.number().min(0).default(0),
  tax_rate: z.coerce.number().min(0).max(1).default(0),
  min_stock: z.coerce.number().min(0).default(0),
  max_stock: z.coerce.number().positive().optional().nullable(),
  reorder_qty: z.coerce.number().positive().optional().nullable(),
  valuation_method: z.enum(["AVG_COST", "FIFO", "LIFO", "STANDARD"]).default("AVG_COST"),
  track_lots: z.boolean().default(false),
  is_perishable: z.boolean().default(false),
  barcode: z.string().max(64).optional().nullable(),
  allergens: z.array(z.string()).optional(),
});

export type CreateStockItemFormValues = z.infer<typeof createStockItemSchema>;

export const recordStockMovementSchema = z.object({
  stock_item_id: uuid,
  warehouse_id: uuid,
  type: z.enum([
    "PURCHASE_RECEIPT",
    "SALE_CONSUMPTION",
    "MINIBAR_CONSUMPTION",
    "MAINTENANCE_CONSUMPTION",
    "ROOM_SERVICE_CONSUMPTION",
    "TRANSFER_OUT",
    "TRANSFER_IN",
    "INVENTORY_ADJUSTMENT",
    "WASTAGE",
    "RETURN_TO_SUPPLIER",
    "OPENING_BALANCE",
  ]),
  quantity: z.coerce.number().refine((v) => v !== 0, "Quantité ne peut être 0"),
  unit_cost: z.coerce.number().min(0).optional(),
  reason: z.string().max(500).optional(),
  lot_reference: z.string().max(64).optional().nullable(),
  expiry_date: z.string().regex(/^\d{4}-\d{2}-\d{2}$/).optional().nullable(),
});

export type RecordStockMovementFormValues = z.infer<typeof recordStockMovementSchema>;