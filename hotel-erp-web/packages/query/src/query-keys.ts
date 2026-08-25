export const queryKeys = {
  auth: {
    me: ["auth", "me"] as const,
    users: () => ["auth", "users"] as const,
    user: (id: string) => ["auth", "users", id] as const,
    roles: () => ["auth", "roles"] as const,
    role: (id: string) => ["auth", "roles", id] as const,
    invitations: () => ["auth", "invitations"] as const,
    invitation: (id: string) => ["auth", "invitations", id] as const,
  },
  /**
   * RBAC — caches des matrices rôle × permission. Étape 1 fondation
   * rôles (chantier 17, 17 août 2026). Ces clefs sont scopées
   * par scope (`establishment` / `group` / `platform`) et par
   * granularité (catalogue, rôles, assignations courantes). Le
   * composant `<RoleComposer>` les invalide lors des mutations
   * (`createRole`, `updateRolePermissions`, `deleteRole`).
   */
  rbac: {
    establishment: {
      permissions: () => ["rbac", "establishment", "permissions"] as const,
      roles: () => ["rbac", "establishment", "roles"] as const,
      assignments: () => ["rbac", "establishment", "assignments"] as const,
    },
    group: {
      permissions: () => ["rbac", "group", "permissions"] as const,
      roles: () => ["rbac", "group", "roles"] as const,
      assignments: () => ["rbac", "group", "assignments"] as const,
    },
    platform: {
      permissions: () => ["rbac", "platform", "permissions"] as const,
      roles: () => ["rbac", "platform", "roles"] as const,
      assignments: () => ["rbac", "platform", "assignments"] as const,
    },
  },
  establishments: {
    all: ["establishments"] as const,
    list: (p?: Record<string, unknown>) => ["establishments", "list", p ?? {}] as const,
    detail: (id: string) => ["establishments", "detail", id] as const,
  },
  rooms: {
    all: ["rooms"] as const,
    list: (p?: Record<string, unknown>) => ["rooms", "list", p ?? {}] as const,
    detail: (id: string) => ["rooms", "detail", id] as const,
    rack: (p: { establishment_id: string; building?: string; floor?: number; date?: string }) =>
      ["rooms", "rack", p] as const,
  },
  guests: {
    all: ["guests"] as const,
    list: (p?: Record<string, unknown>) => ["guests", "list", p ?? {}] as const,
    detail: (id: string) => ["guests", "detail", id] as const,
  },
  reservations: {
    all: ["reservations"] as const,
    list: (p?: Record<string, unknown>) => ["reservations", "list", p ?? {}] as const,
    detail: (id: string) => ["reservations", "detail", id] as const,
    byReference: (reference: string) =>
      ["reservations", "reference", reference] as const,
    availability: (query: Record<string, unknown>) =>
      ["reservations", "availability", query] as const,
    quote: (request: Record<string, unknown>) =>
      ["reservations", "quote", request] as const,
    audit: (id: string) => ["reservations", "audit", id] as const,
  },
  terminals: {
    all: ["terminals"] as const,
    list: (p?: Record<string, unknown>) => ["terminals", "list", p ?? {}] as const,
    detail: (id: string) => ["terminals", "detail", id] as const,
  },
  configuration: {
    all: ["configuration"] as const,
    policies: (type: string) => ["configuration", "policies", type] as const,
    documentSequences: () => ["configuration", "document-sequences"] as const,
  },
  checkIns: {
    all: ["check-ins"] as const,
    list: (p?: Record<string, unknown>) => ["check-ins", "list", p ?? {}] as const,
  },
  ratePlans: {
    all: ["rate-plans"] as const,
    list: (p?: Record<string, unknown>) => ["rate-plans", "list", p ?? {}] as const,
  },
  billing: {
    all: ["billing"] as const,
    invoices: (p?: Record<string, unknown>) => ["billing", "invoices", p ?? {}] as const,
    payments: (p?: Record<string, unknown>) => ["billing", "payments", p ?? {}] as const,
    receivables: (p?: Record<string, unknown>) => ["billing", "receivables", p ?? {}] as const,
    cityLedger: (p?: Record<string, unknown>) => ["billing", "city-ledger", p ?? {}] as const,
  },
  folios: {
    all: ["folios"] as const,
    list: (p?: Record<string, unknown>) => ["folios", "list", p ?? {}] as const,
    detail: (id: string) => ["folios", "detail", id] as const,
    byReservation: (reservationId: string) =>
      ["folios", "reservation", reservationId] as const,
    audit: (id: string) => ["folios", "audit", id] as const,
  },
  notifications: {
    all: ["notifications"] as const,
    list: (p?: Record<string, unknown>) => ["notifications", "list", p ?? {}] as const,
    unreadCount: () => ["notifications", "unread-count"] as const,
  },
  groupNotifications: {
    all: ["group-notifications"] as const,
    list: (p?: Record<string, unknown>) => ["group-notifications", "list", p ?? {}] as const,
    unreadCount: () => ["group-notifications", "unread-count"] as const,
  },
  platformEstablishmentValidation: {
    pending: () => ["platform", "establishments", "pending-validation"] as const,
  },
  surveys: {
    public: (token: string) => ["surveys", "public", token] as const,
  },
  pos: {
    all: ["pos"] as const,
    tables: (p?: Record<string, unknown>) => ["pos", "tables", p ?? {}] as const,
    items: (p?: Record<string, unknown>) => ["pos", "items", p ?? {}] as const,
    sales: (p?: Record<string, unknown>) => ["pos", "sales", p ?? {}] as const,
    kitchen: ["pos", "kitchen"] as const,
  },
  inventory: {
    all: ["inventory"] as const,
    warehouses: (p?: Record<string, unknown>) => ["inventory", "warehouses", p ?? {}] as const,
    items: (p?: Record<string, unknown>) => ["inventory", "items", p ?? {}] as const,
    movements: (id: string) => ["inventory", "movements", id] as const,
    transfers: (p?: Record<string, unknown>) => ["inventory", "transfers", p ?? {}] as const,
    inventoryCounts: (p?: Record<string, unknown>) => ["inventory", "inventory-counts", p ?? {}] as const,
    dashboard: (id: string) => ["inventory", "dashboard", id] as const,
    itemsNeedingReorder: (id: string) => ["inventory", "items-needing-reorder", id] as const,
  },
  purchasing: {
    all: ["purchasing"] as const,
    suppliers: (p?: Record<string, unknown>) => ["purchasing", "suppliers", p ?? {}] as const,
    purchaseRequests: (p?: Record<string, unknown>) => ["purchasing", "purchase-requests", p ?? {}] as const,
    purchaseOrders: (p?: Record<string, unknown>) => ["purchasing", "purchase-orders", p ?? {}] as const,
    goodsReceipts: (p?: Record<string, unknown>) => ["purchasing", "goods-receipts", p ?? {}] as const,
    supplierInvoices: (p?: Record<string, unknown>) => ["purchasing", "supplier-invoices", p ?? {}] as const,
    dashboard: (id: string) => ["purchasing", "dashboard", id] as const,
  },
  documents: {
    all: ["documents"] as const,
    quota: (establishmentId: string) =>
      ["documents", "quota", establishmentId] as const,
    detail: (id: string) => ["documents", "detail", id] as const,
    // Chantier 6 (23 août 2026) — liste par propriétaire (client,
    // fournisseur...), utilisée par `useDocumentsForOwner`.
    forOwner: (ownerType: string, ownerId: string) =>
      ["documents", "for-owner", ownerType, ownerId] as const,
  },
  maintenance: {
    all: ["maintenance"] as const,
    list: (p?: Record<string, unknown>) => ["maintenance", "list", p ?? {}] as const,
    detail: (id: string) => ["maintenance", "detail", id] as const,
  },
  housekeeping: {
    all: ["housekeeping"] as const,
    list: (p?: Record<string, unknown>) => ["housekeeping", "list", p ?? {}] as const,
    detail: (id: string) => ["housekeeping", "detail", id] as const,
  },
} as const;
