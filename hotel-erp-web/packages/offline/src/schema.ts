import { column, Schema, Table } from "@powersync/web";

/**
 * PowerSync schema for the offline-first app.
 *
 * Uses PowerSync 1.39+ API (column.text / column.integer / column.real).
 * Source of truth — every column declared here MUST match the
 * corresponding Postgres source table.
 *
 * Sprint F1-T1 — extended with reservations, folios, folio_lines,
 * guests, housekeeping_tasks, pos_sales, pos_sale_lines so the terminal
 * can operate offline-first (ADR-0004, Vol.1 §Phase 1).
 *
 * ATTENTION — déclarer une table ici ne suffit pas à la faire
 * descendre du serveur. Les règles de synchronisation réelles
 * (`hotel-erp-api/docker/powersync/sync-rules.yaml`) ne répliquent
 * aujourd'hui que `rooms`, en preuve de concept délibérée (voir le
 * commentaire d'en-tête de ce fichier) — la traduction complète,
 * table par table, avec filtrage par établissement, est un chantier
 * séparé, à vérifier contre `PowerSyncIsolationTest.php` avant toute
 * activation. Les tables ajoutées ici (chantier 5, Lots 2-4) servent
 * l'écriture optimiste locale et la remontée via `pending_mutations` —
 * pas encore la lecture d'un terminal qui n'a jamais rien écrit
 * lui-même.
 */

const rooms = new Table(
  {
    id: column.text,
    establishment_id: column.text,
    room_category_id: column.text,
    number: column.text,
    status: column.text,
    floor: column.integer,
    blocked_reason: column.text,
    blocked_until: column.text,
    notes: column.text,
    lamport_seq: column.integer,
    max_occupancy: column.integer,
    is_pmr_accessible: column.integer,
    updated_at: column.text,
  },
  {
    indexes: {
      pk: ["id"],
      by_establishment: ["establishment_id"],
      by_lamport: ["lamport_seq"],
    },
  },
);

const roomCategories = new Table(
  {
    id: column.text,
    code: column.text,
    name: column.text,
    max_occupancy: column.integer,
    base_price: column.real,
    bed_type: column.text,
    is_active: column.integer,
  },
  { indexes: { pk: ["id"] } },
);

const maintenanceTickets = new Table(
  {
    id: column.text,
    room_id: column.text,
    establishment_id: column.text,
    status: column.text,
    priority: column.text,
    // Chantier 5, Lot 5 — `category`/`is_critical` manquaient alors
    // que `is_critical` porte une règle métier lourde (M16-3 : bloque
    // la chambre) — une ligne locale optimiste sans ce champ afficherait
    // un ticket dont la criticité réelle est invisible avant sync.
    category: column.text,
    is_critical: column.integer,
    title: column.text,
    description: column.text,
    opened_by_user_id: column.text,
    assigned_to_user_id: column.text,
    closed_by_user_id: column.text,
    resolution_note: column.text,
    opened_at: column.text,
    resolved_at: column.text,
    closed_at: column.text,
  },
  {
    indexes: {
      pk: ["id"],
      by_room: ["room_id"],
      by_establishment: ["establishment_id"],
    },
  },
);

const ratePlans = new Table(
  {
    id: column.text,
    establishment_id: column.text,
    code: column.text,
    name: column.text,
    is_active: column.integer,
    valid_from: column.text,
    valid_until: column.text,
  },
  { indexes: { pk: ["id"], by_establishment: ["establishment_id"] } },
);

const establishments = new Table(
  {
    id: column.text,
    group_id: column.text,
    name: column.text,
    country_code: column.text,
    timezone: column.text,
    currency: column.text,
  },
  { indexes: { pk: ["id"], by_group: ["group_id"] } },
);

// F1-T1 — reservations
const reservations = new Table(
  {
    id: column.text,
    establishment_id: column.text,
    reference: column.text,
    source: column.text,
    guest_id: column.text,
    guest_full_name: column.text,
    guest_email: column.text,
    guest_phone: column.text,
    guest_locale: column.text,
    guest_country_code: column.text,
    status: column.text,
    channel: column.text,
    check_in_date: column.text,
    check_out_date: column.text,
    nights: column.integer,
    adults: column.integer,
    children: column.integer,
    infants: column.integer,
    room_category_id: column.text,
    rate_plan_id: column.text,
    total_amount: column.real,
    tax_amount: column.real,
    currency: column.text,
    special_requests: column.text,
    metadata: column.text,
    notes: column.text,
    idempotency_key: column.text,
    lamport_seq: column.integer,
    created_offline: column.integer,
    terminal_id: column.text,
    synced_at: column.text,
    updated_at: column.text,
  },
  {
    indexes: {
      pk: ["id"],
      by_establishment: ["establishment_id"],
      by_status: ["establishment_id", "status"],
      by_date: ["establishment_id", "check_in_date"],
      by_reference: ["establishment_id", "reference"],
      by_category: ["establishment_id", "room_category_id"],
      by_lamport: ["lamport_seq"],
    },
  },
);

// F1-T1 — guests (light snapshot for offline)
const guests = new Table(
  {
    id: column.text,
    establishment_id: column.text,
    first_name: column.text,
    last_name: column.text,
    email: column.text,
    phone: column.text,
    vip: column.integer,
    blacklisted: column.integer,
    loyalty_tier: column.text,
    loyalty_points: column.integer,
    updated_at: column.text,
  },
  {
    indexes: {
      pk: ["id"],
      by_establishment: ["establishment_id"],
    },
  },
);

// F1-T1 — folios (one per reservation, append-only)
const folios = new Table(
  {
    id: column.text,
    establishment_id: column.text,
    reservation_id: column.text,
    guest_id: column.text,
    status: column.text, // OPEN / CLOSED / SUSPENDED / CANCELLED
    currency: column.text,
    balance_cents: column.integer,
    opened_at: column.text,
    closed_at: column.text,
    opened_by_user_id: column.text,
    closed_by_user_id: column.text,
    lamport_seq: column.integer,
    created_offline: column.integer,
    terminal_id: column.text,
    synced_at: column.text,
  },
  {
    indexes: {
      pk: ["id"],
      by_establishment: ["establishment_id"],
      by_reservation: ["reservation_id"],
      by_status: ["establishment_id", "status"],
      by_lamport: ["lamport_seq"],
    },
  },
);

// F1-T1 — folio_lines (charges, immutable)
const folioLines = new Table(
  {
    id: column.text,
    folio_id: column.text,
    establishment_id: column.text,
    kind: column.text,
    source: column.text,
    description: column.text,
    quantity: column.real,
    unit_price_cents: column.integer,
    total_cents: column.integer,
    tax_id: column.text,
    tax_rate: column.real,
    occurred_at: column.text,
    posted_by_user_id: column.text,
    source_reference: column.text,
    reservation_line_id: column.text,
    pos_sale_line_id: column.text,
    lamport_seq: column.integer,
  },
  {
    indexes: {
      pk: ["id"],
      by_folio: ["folio_id"],
      by_establishment: ["establishment_id"],
      by_occurred_at: ["folio_id", "occurred_at"],
    },
  },
);

// F1-T1 — housekeeping_tasks
const housekeepingTasks = new Table(
  {
    id: column.text,
    establishment_id: column.text,
    room_id: column.text,
    assigned_user_id: column.text,
    status: column.text, // PENDING / IN_PROGRESS / COMPLETED / SKIPPED
    task_type: column.text,
    notes: column.text,
    priority: column.integer,
    started_at: column.text,
    completed_at: column.text,
    created_at: column.text,
    lamport_seq: column.integer,
    synced_at: column.text,
  },
  {
    indexes: {
      pk: ["id"],
      by_establishment: ["establishment_id"],
      by_room: ["room_id"],
      by_status: ["establishment_id", "status"],
      by_lamport: ["lamport_seq"],
    },
  },
);

// F1-T1 — pos_sales (terminal POS)
const posSales = new Table(
  {
    id: column.text,
    establishment_id: column.text,
    terminal_id: column.text,
    number: column.text,
    table_id: column.text,
    folio_id: column.text,
    reservation_id: column.text,
    guest_id: column.text,
    guest_name: column.text,
    channel: column.text,
    status: column.text, // OPEN / PAID / TRANSFERRED_TO_FOLIO / CANCELLED
    server_user_id: column.text,
    covers: column.integer,
    subtotal_cents: column.integer,
    tax_total_cents: column.integer,
    total_cents: column.integer,
    paid_cents: column.integer,
    balance_cents: column.integer,
    tip_cents: column.integer,
    currency: column.text,
    opened_at: column.text,
    closed_at: column.text,
    lamport_seq: column.integer,
    created_offline: column.integer,
    synced_at: column.text,
  },
  {
    indexes: {
      pk: ["id"],
      by_establishment: ["establishment_id"],
      by_terminal: ["terminal_id"],
      by_status: ["terminal_id", "status"],
      by_lamport: ["lamport_seq"],
    },
  },
);

// Chantier 5, Lot 4 — `pos_sale_lines` (colonnes alignées sur
// `pos_sale_lines` Postgres, `2026_07_16_200000_create_pos_tables.php`).
// Remplace l'ancienne déclaration `pos_lines` : un nom qui ne
// correspondait à aucune table Postgres ni à ce que
// `PowerSyncPosRepository.listLines()` interrogeait déjà
// (`pos_sale_lines`) — orpheline depuis sa création, jamais utilisable.
const posSaleLines = new Table(
  {
    id: column.text,
    sale_id: column.text,
    item_id: column.text,
    item_name: column.text,
    item_sku: column.text,
    station: column.text,
    quantity: column.real,
    unit_price: column.real,
    amount: column.real,
    tax_rate: column.real,
    tax_id: column.text,
    tax_amount: column.real,
    discount_amount: column.real,
    modifiers: column.text, // JSON-encoded
    notes: column.text,
    status: column.text, // draft / sent_to_kitchen / in_preparation / ready / served / voided
    voided_reason: column.text,
    sent_at: column.text,
    prepared_at: column.text,
    served_at: column.text,
    voided_at: column.text,
    sort_order: column.integer,
  },
  {
    indexes: {
      pk: ["id"],
      by_sale: ["sale_id"],
      by_kitchen: ["sale_id", "status"],
    },
  },
);

// Chantier 5, Lot 4 — `pos_tables` (plan de salle), colonnes alignées
// sur Postgres. Absente jusqu'ici : `PowerSyncPosRepository.listTables()`
// / `.watchTables()` interrogeaient une table locale qui n'existait
// pas dans ce schéma.
const posTablesEntity = new Table(
  {
    id: column.text,
    establishment_id: column.text,
    department_id: column.text,
    section: column.text,
    number: column.text,
    seats: column.integer,
    position_x: column.real,
    position_y: column.real,
    status: column.text, // free / occupied / reserved / dirty
    is_active: column.integer,
  },
  {
    indexes: {
      pk: ["id"],
      by_establishment: ["establishment_id"],
      by_status: ["establishment_id", "status"],
    },
  },
);

// Chantier 5, Lot 4 — `cash_sessions` (Module 31), colonnes alignées
// sur Postgres (`2026_07_16_201000_create_billing_tables.php` +
// `2026_08_19_000002_add_idempotency_to_pos_sales_and_cash_sessions.php`).
const cashSessions = new Table(
  {
    id: column.text,
    establishment_id: column.text,
    opened_by_user_id: column.text,
    opened_at: column.text,
    opening_float: column.real,
    closing_theoretical: column.real,
    closing_actual: column.real,
    discrepancy: column.real,
    status: column.text, // open / closed
    closed_by_user_id: column.text,
    closed_at: column.text,
    notes: column.text,
  },
  {
    indexes: {
      pk: ["id"],
      by_establishment: ["establishment_id", "status"],
    },
  },
);

// Chantier 5, Lot 6 (M34-É3) — tables `stock_*`, absentes jusqu'ici.
// Colonnes alignées sur `2026_07_30_000001_create_inventory_tables.php`.
const stockWarehouses = new Table(
  {
    id: column.text,
    establishment_id: column.text,
    code: column.text,
    name: column.text,
    kind: column.text, // KITCHEN | BAR | PASTRY | ECONOMAT | TECHNIQUE | MINIBAR_STOCK | OTHER
    address: column.text,
    is_active: column.integer,
  },
  {
    indexes: {
      pk: ["id"],
      by_establishment: ["establishment_id"],
    },
  },
);

const stockItems = new Table(
  {
    id: column.text,
    establishment_id: column.text,
    category_id: column.text,
    default_warehouse_id: column.text,
    default_supplier_id: column.text,
    tax_id: column.text,
    sku: column.text,
    name: column.text,
    description: column.text,
    kind: column.text, // FOOD | BEVERAGE | CONSUMABLE | SPARE_PART | LINEN | OTHER
    unit: column.text,
    barcode: column.text,
    cost_price: column.real,
    sale_price: column.real,
    tax_rate: column.real,
    min_stock: column.real,
    max_stock: column.real,
    reorder_qty: column.real,
    valuation_method: column.text,
    is_perishable: column.integer,
    track_lots: column.integer,
    is_active: column.integer,
  },
  {
    indexes: {
      pk: ["id"],
      by_establishment: ["establishment_id"],
      by_warehouse: ["default_warehouse_id"],
    },
  },
);

// Solde recalculé côté serveur à partir des mouvements (M34-6) —
// jamais écrit hors-ligne, seulement lu (potentiellement périmé,
// §Comportement hors-ligne de la fiche M34).
const stockLevels = new Table(
  {
    id: column.text,
    establishment_id: column.text,
    stock_item_id: column.text,
    warehouse_id: column.text,
    quantity_on_hand: column.real,
    quantity_reserved: column.real,
    average_cost: column.real,
    last_movement_at: column.text,
    last_counted_at: column.text,
  },
  {
    indexes: {
      pk: ["id"],
      by_item_warehouse: ["stock_item_id", "warehouse_id"],
      by_establishment: ["establishment_id"],
    },
  },
);

const stockMovements = new Table(
  {
    id: column.text,
    establishment_id: column.text,
    stock_item_id: column.text,
    warehouse_id: column.text,
    type: column.text,
    quantity: column.real, // signé (positif = entrée, négatif = sortie)
    unit_cost: column.real,
    total_cost: column.real,
    source_type: column.text,
    source_id: column.text,
    reason: column.text,
    stock_operation_id: column.text, // clé d'idempotence
    actor_user_id: column.text,
    terminal_id: column.text,
    occurred_at: column.text,
    created_offline: column.integer,
    lamport_seq: column.integer,
    synced_at: column.text,
  },
  {
    indexes: {
      pk: ["id"],
      by_item: ["stock_item_id", "occurred_at"],
      by_establishment: ["establishment_id"],
    },
  },
);

// Reste en ligne (§Comportement hors-ligne M34 — « Effectuer un
// transfert : en ligne, engage deux magasins ») — déclarée pour que
// `listTransfers`/`watchTransfers`, déjà écrites côté repository,
// cessent de viser une table absente.
const stockTransfers = new Table(
  {
    id: column.text,
    establishment_id: column.text,
    source_warehouse_id: column.text,
    target_warehouse_id: column.text,
    reference: column.text,
    status: column.text, // DRAFT | IN_TRANSIT | COMPLETED | CANCELLED
    requested_by: column.text,
    requested_at: column.text,
    completed_by: column.text,
    completed_at: column.text,
    reason: column.text,
  },
  {
    indexes: {
      pk: ["id"],
      by_establishment: ["establishment_id", "status"],
    },
  },
);

// Le comptage se fait hors-ligne, sa validation exige le réseau
// (§Comportement hors-ligne M34) — déclarée pour la même raison que
// `stock_transfers` ci-dessus. Nom aligné sur la vraie table Postgres
// `stock_inventory_counts` (le repository visait `inventory_counts`,
// qui n'a jamais existé).
const stockInventoryCounts = new Table(
  {
    id: column.text,
    establishment_id: column.text,
    warehouse_id: column.text,
    reference: column.text,
    status: column.text, // DRAFT | IN_PROGRESS | AWAITING_VALIDATION | VALIDATED | CANCELLED
    started_by: column.text,
    started_at: column.text,
    validated_by: column.text,
    validated_at: column.text,
    cancelled_by: column.text,
    cancelled_at: column.text,
    total_variance_cost: column.real,
    notes: column.text,
  },
  {
    indexes: {
      pk: ["id"],
      by_establishment: ["establishment_id", "status"],
    },
  },
);

// F1-T1 — pending_mutations queue (for offline write replay)
const pendingMutations = new Table(
  {
    id: column.text,
    establishment_id: column.text,
    terminal_id: column.text,
    endpoint: column.text,
    method: column.text,
    payload: column.text, // JSON-encoded
    idempotency_key: column.text,
    created_at: column.text,
    attempts: column.integer,
    last_error: column.text,
    status: column.text, // pending / syncing / synced / failed
  },
  {
    indexes: {
      pk: ["id"],
      by_status: ["status", "created_at"],
      by_terminal: ["terminal_id", "status"],
    },
  },
);

export const offlineSchema = new Schema({
  rooms,
  room_categories: roomCategories,
  maintenance_tickets: maintenanceTickets,
  rate_plans: ratePlans,
  establishments,
  reservations,
  guests,
  folios,
  folio_lines: folioLines,
  housekeeping_tasks: housekeepingTasks,
  pos_sales: posSales,
  pos_sale_lines: posSaleLines,
  pos_tables: posTablesEntity,
  cash_sessions: cashSessions,
  stock_warehouses: stockWarehouses,
  stock_items: stockItems,
  stock_levels: stockLevels,
  stock_movements: stockMovements,
  stock_transfers: stockTransfers,
  stock_inventory_counts: stockInventoryCounts,
  pending_mutations: pendingMutations,
});