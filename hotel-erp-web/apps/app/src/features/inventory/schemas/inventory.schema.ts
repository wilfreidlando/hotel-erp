import { z } from "zod";

/**
 * Zod schemas for inventory forms.
 *
 * These MUST stay aligned with:
 *   - the Laravel backend (`hotel-erp-api/app/Domain/Inventory/`)
 *   - the shared types in `@hotel-erp/domain-types/inventory`
 *
 * Audit M34 Lot A — earlier versions of these schemas listed legacy
 * enum values that did not exist on the backend (`ALCOHOL`, `AMENITY`,
 * `CLEANING`, `MAINTENANCE`, `PIECE`, `ML`, `M`, `M2`, `M3`, `DAY`),
 * causing type drift between UI and server. They have been corrected
 * to match the canonical lists.
 *
 * Audit M34 Lot B — schema is shared by the `NewStockItemPage` and the
 * `EditStockItemPage` so they cannot drift. The form-state type is
 * inferred from the schema and reused across both forms.
 */

const uuid = z.string().uuid();

export const STOCK_ITEM_KINDS = [
  "FOOD",
  "BEVERAGE",
  "CONSUMABLE",
  "SPARE_PART",
  "LINEN",
  "OTHER",
] as const;

export const STOCK_UNITS = [
  "KG",
  "G",
  "L",
  "CL",
  "UNIT",
  "BOTTLE",
  "CASE",
  "HOUR",
  "OTHER",
] as const;

export const WAREHOUSE_KINDS = [
  "KITCHEN",
  "BAR",
  "PASTRY",
  "ECONOMAT",
  "TECHNIQUE",
  "MINIBAR_STOCK",
  "HOUSEKEEPING",
  "OTHER",
] as const;

export const STOCK_MOVEMENT_TYPES = [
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
] as const;

export const VALUATION_METHODS = [
  "AVG_COST",
  "FIFO",
  "LIFO",
  "STANDARD",
] as const;

export const STOCK_ITEM_KIND_OPTIONS: ReadonlyArray<{ value: (typeof STOCK_ITEM_KINDS)[number]; label: string }> = [
  { value: "FOOD", label: "Alimentation" },
  { value: "BEVERAGE", label: "Boisson" },
  { value: "CONSUMABLE", label: "Consommable" },
  { value: "SPARE_PART", label: "Pièce détachée" },
  { value: "LINEN", label: "Linge" },
  { value: "OTHER", label: "Autre" },
];

export const STOCK_UNIT_OPTIONS: ReadonlyArray<{ value: (typeof STOCK_UNITS)[number]; label: string }> = [
  { value: "KG", label: "kg" },
  { value: "G", label: "g" },
  { value: "L", label: "L" },
  { value: "CL", label: "cl" },
  { value: "UNIT", label: "unité" },
  { value: "BOTTLE", label: "bouteille" },
  { value: "CASE", label: "carton" },
  { value: "HOUR", label: "heure" },
  { value: "OTHER", label: "—" },
];

// V1 supports only the weighted-average method. FIFO / LIFO /
// STANDARD are reserved for V2 (cf. ADR-0027 §6 — they require the
// per-lot traceability layer). The form shows the supported value
// alone so the operator isn't asked to choose between options that
// all behave identically today.
export const VALUATION_METHOD_OPTIONS: ReadonlyArray<{ value: (typeof VALUATION_METHODS)[number]; label: string }> = [
  { value: "AVG_COST", label: "Coût moyen pondéré" },
];

export const WAREHOUSE_KIND_OPTIONS: ReadonlyArray<{ value: (typeof WAREHOUSE_KINDS)[number]; label: string }> = [
  { value: "KITCHEN", label: "Cuisine" },
  { value: "BAR", label: "Bar" },
  { value: "PASTRY", label: "Pâtisserie" },
  { value: "ECONOMAT", label: "Économat" },
  { value: "TECHNIQUE", label: "Stock technique" },
  { value: "MINIBAR_STOCK", label: "Stock minibar" },
  { value: "HOUSEKEEPING", label: "Housekeeping" },
  { value: "OTHER", label: "Autre" },
];

export const STOCK_MOVEMENT_TYPE_OPTIONS: ReadonlyArray<{
  value: (typeof STOCK_MOVEMENT_TYPES)[number];
  label: string;
  /** UI hint — if true, the form renders the quantity as positive and the form negates it. */
  absQuantity: boolean;
}> = [
  { value: "PURCHASE_RECEIPT", label: "Réception fournisseur", absQuantity: false },
  { value: "SALE_CONSUMPTION", label: "Consommation POS", absQuantity: true },
  { value: "MINIBAR_CONSUMPTION", label: "Minibar", absQuantity: true },
  { value: "MAINTENANCE_CONSUMPTION", label: "Maintenance", absQuantity: true },
  { value: "ROOM_SERVICE_CONSUMPTION", label: "Room service", absQuantity: true },
  { value: "TRANSFER_OUT", label: "Transfert sortant", absQuantity: true },
  { value: "TRANSFER_IN", label: "Transfert entrant", absQuantity: false },
  { value: "INVENTORY_ADJUSTMENT", label: "Ajustement inventaire", absQuantity: false },
  { value: "WASTAGE", label: "Perte / casse", absQuantity: true },
  { value: "RETURN_TO_SUPPLIER", label: "Retour fournisseur", absQuantity: true },
  { value: "OPENING_BALANCE", label: "Stock initial", absQuantity: false },
];

export const stockItemFormSchema = z.object({
  sku: z.string().min(1).max(64),
  name: z.string().min(1).max(128),
  description: z.string().max(500).optional().nullable(),
  kind: z.enum(STOCK_ITEM_KINDS),
  unit: z.enum(STOCK_UNITS).default("UNIT"),
  default_warehouse_id: uuid.optional().nullable().or(z.literal("")),
  category_id: uuid.optional().nullable().or(z.literal("")),
  barcode: z.string().max(64).optional().nullable().or(z.literal("")),
  cost_price: z.coerce.number().min(0).default(0),
  sale_price: z.coerce.number().min(0).optional().nullable().or(z.literal("")),
  tax_rate: z.coerce.number().min(0).max(1).default(0),
  min_stock: z.coerce.number().min(0).default(0),
  max_stock: z.coerce.number().min(0).optional().nullable().or(z.literal("")),
  reorder_qty: z.coerce.number().min(0).default(0),
  valuation_method: z.enum(VALUATION_METHODS).default("AVG_COST"),
  is_perishable: z.boolean().default(false),
  default_expiry_date: z
    .string()
    .regex(/^\d{4}-\d{2}-\d{2}$/, "Date au format AAAA-MM-JJ")
    .optional()
    .nullable()
    .or(z.literal("")),
  track_lots: z.boolean().default(false),
});

export type StockItemFormState = z.infer<typeof stockItemFormSchema>;

export const createStockItemSchema = z.object({
  establishment_id: uuid,
  sku: z.string().min(1).max(64),
  name: z.string().min(1).max(128),
  description: z.string().max(500).optional().nullable(),
  kind: z.enum(STOCK_ITEM_KINDS),
  unit: z.enum(STOCK_UNITS).default("UNIT"),
  category_id: uuid.optional().nullable(),
  default_warehouse_id: uuid.optional().nullable(),
  default_supplier_id: uuid.optional().nullable(),
  tax_id: uuid.optional().nullable(),
  barcode: z.string().max(64).optional().nullable(),
  cost_price: z.coerce.number().min(0).default(0),
  sale_price: z.coerce.number().min(0).optional().nullable(),
  tax_rate: z.coerce.number().min(0).max(1).default(0),
  min_stock: z.coerce.number().min(0).default(0),
  max_stock: z.coerce.number().min(0).optional().nullable(),
  reorder_qty: z.coerce.number().min(0).default(0),
  valuation_method: z.enum(VALUATION_METHODS).default("AVG_COST"),
  is_perishable: z.boolean().default(false),
  track_lots: z.boolean().default(false),
  allergens: z.array(z.string()).optional().nullable(),
  is_active: z.boolean().default(true),
});

export const createCategorySchema = z.object({
  establishment_id: uuid,
  code: z.string().min(1).max(32),
  name: z.string().min(1).max(128),
  kind: z.enum(STOCK_ITEM_KINDS),
  parent_id: uuid.optional().nullable(),
});

export type CreateStockItemFormValues = z.infer<typeof createStockItemSchema>;

export const updateStockItemSchema = createStockItemSchema
  .partial()
  .omit({ establishment_id: true });

export type UpdateStockItemFormValues = z.infer<typeof updateStockItemSchema>;

export const recordStockMovementSchema = z.object({
  stock_item_id: uuid,
  warehouse_id: uuid,
  type: z.enum(STOCK_MOVEMENT_TYPES),
  quantity: z.coerce.number().refine((v) => v !== 0, "Quantité ne peut être 0"),
  unit_cost: z.coerce.number().min(0).optional(),
  reason: z.string().max(500).optional().nullable(),
  lot_reference: z.string().max(64).optional().nullable(),
  expiry_date: z
    .string()
    .regex(/^\d{4}-\d{2}-\d{2}$/, "Date au format AAAA-MM-JJ")
    .optional()
    .nullable(),
});

export type RecordStockMovementFormValues = z.infer<typeof recordStockMovementSchema>;

export const createStockTransferSchema = z.object({
  source_warehouse_id: uuid,
  target_warehouse_id: uuid,
  reason: z.string().max(255).optional().nullable(),
  lines: z
    .array(
      z.object({
        stock_item_id: uuid,
        quantity: z.coerce.number().positive("La quantité doit être > 0"),
        unit_cost: z.coerce.number().min(0).optional(),
        lot_reference: z.string().max(64).optional().nullable(),
      }),
    )
    .min(1, "Au moins une ligne requise"),
});

export type CreateStockTransferFormValues = z.infer<typeof createStockTransferSchema>;

export const createStockWarehouseSchema = z.object({
  code: z.string().min(1).max(32),
  name: z.string().min(1).max(128),
  kind: z.enum(WAREHOUSE_KINDS),
  address: z.string().max(512).optional().nullable(),
  is_active: z.boolean().default(true),
});

export type CreateStockWarehouseFormValues = z.infer<typeof createStockWarehouseSchema>;

export const createInventoryCountSchema = z.object({
  warehouse_id: uuid,
  notes: z.string().max(500).optional().nullable(),
});

export type CreateInventoryCountFormValues = z.infer<typeof createInventoryCountSchema>;

export const inventoryCountLineSchema = z.object({
  stock_item_id: uuid,
  counted_qty: z.coerce.number().min(0, "Quantité ne peut être négative"),
  justification: z.string().max(255).optional().nullable(),
  lot_reference: z.string().max(64).optional().nullable(),
});

export type InventoryCountLineFormValues = z.infer<typeof inventoryCountLineSchema>;