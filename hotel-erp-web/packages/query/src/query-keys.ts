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
  establishments: {
    all: ["establishments"] as const,
    list: (p?: Record<string, unknown>) => ["establishments", "list", p ?? {}] as const,
    detail: (id: string) => ["establishments", "detail", id] as const,
  },
  rooms: {
    all: ["rooms"] as const,
    list: (p?: Record<string, unknown>) => ["rooms", "list", p ?? {}] as const,
    detail: (id: string) => ["rooms", "detail", id] as const,
    rack: (p: { establishment_id: string; date?: string; floor?: number }) =>
      ["rooms", "rack", p] as const,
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
  pos: {
    all: ["pos"] as const,
    tables: (p?: Record<string, unknown>) => ["pos", "tables", p ?? {}] as const,
    items: (p?: Record<string, unknown>) => ["pos", "items", p ?? {}] as const,
    sales: (p?: Record<string, unknown>) => ["pos", "sales", p ?? {}] as const,
    kitchen: ["pos", "kitchen"] as const,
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
