// Shared TypeScript types for the Hotel ERP domain.
// Mirror the Laravel API resources. Keep in sync with `app/Http/Resources/`.

export type UUID = string;
export type ISODateString = string;

// --- Module 1: Establishment hierarchy --------------------------------------

export type EstablishmentStatus = "draft" | "active" | "paused" | "archived";

export interface Address {
  street?: string;
  city?: string;
  postal_code?: string;
  country?: string;
  region?: string;
}

export interface Coordinates {
  lat: number;
  lng: number;
}

export interface Establishment {
  id: UUID;
  group_id: UUID;
  brand_id: UUID | null;
  name: string;
  legal_name: string | null;
  tax_id: string | null;
  country_code: string;
  timezone: string;
  currency: string;
  star_rating: number | null;
  category: string | null;
  status: EstablishmentStatus;
  address: Address | null;
  coordinates: Coordinates | null;
  check_in_time: string;
  check_out_time: string;
  is_active: boolean;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export interface Group {
  id: UUID;
  name: string;
  legal_name: string | null;
  tax_id: string | null;
  country_code: string;
  is_active: boolean;
  created_at: ISODateString;
  updated_at: ISODateString;
  brands_count?: number;
  establishments_count?: number;
}

export interface Brand {
  id: UUID;
  group_id: UUID;
  name: string;
  code: string;
  description: string | null;
  logo_url: string | null;
  primary_color: string | null;
  is_active: boolean;
  created_at: ISODateString;
  updated_at: ISODateString;
  establishments_count?: number;
}

export interface Department {
  id: UUID;
  establishment_id: UUID;
  name: string;
  code: string;
  description: string | null;
  parent_id: UUID | null;
  is_active: boolean;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export type TerminalStatus = "active" | "revoked" | "lost" | "decommissioned";

export interface Terminal {
  id: UUID;
  establishment_id: UUID;
  department_id: UUID | null;
  name: string;
  type: string;
  platform: string | null;
  app_version: string | null;
  status: TerminalStatus;
  is_active: boolean;
  revoked_at: ISODateString | null;
  revocation_reason: string | null;
  last_seen_at: ISODateString | null;
  capabilities: Record<string, unknown> | null;
  registered_at: ISODateString | null;
  created_at: ISODateString;
  updated_at: ISODateString;
}

// --- Module 2: Room Management (already present, keep) ---------------------

export type RoomStatus =
  | "vacant_clean"
  | "vacant_dirty"
  | "occupied_clean"
  | "occupied_dirty"
  | "out_of_order"
  | "out_of_service"
  | "blocked"
  | "inspected";

export interface Room {
  id: UUID;
  establishment_id: UUID;
  room_type_id: UUID;
  number: string;
  building: string | null;
  wing: string | null;
  floor: number | null;
  status: RoomStatus;
  is_accessible_pmr: boolean;
  is_connecting: boolean;
  is_active: boolean;
  is_assignable: boolean;
  status_changed_at: ISODateString | null;
  created_offline: boolean;
  synced_at: ISODateString | null;
  type?: RoomType;
  notes: string | null;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export interface RoomType {
  id: UUID;
  establishment_id: UUID;
  code: string;
  name: string;
  description: string | null;
  capacity_adults: number;
  capacity_children: number;
  max_occupancy: number;
  base_rate: string;          // decimal
  currency: string;
  size_sqm: string | null;     // decimal
  default_amenities: Record<string, unknown> | null;
  status: string;
}

export interface RoomPhoto {
  id: UUID;
  room_category_id: UUID;
  url: string;
  caption: string | null;
  order: number;
  created_at: ISODateString;
}

export interface RoomCategory {
  id: UUID;
  establishment_id: UUID;
  code: string;
  name: string;
  description: string | null;
  max_occupancy: number;
  base_rate: string;          // decimal
  currency: string;
  size_sqm: string | null;
  amenities: string[];
  photos: RoomPhoto[];
  equipment: Array<{ id: UUID; name: string; quantity: number }>;
  status: "active" | "inactive" | "draft";
  created_at: ISODateString;
  updated_at: ISODateString;
}

export type CreateRoomCategoryInput = {
  establishment_id: UUID;
  code: string;
  name: string;
  description?: string | null;
  max_occupancy: number;
  base_rate: number;
  currency: string;
  size_sqm?: number | null;
  amenities?: string[];
};

export type UpdateRoomCategoryInput = Partial<CreateRoomCategoryInput>;

export interface CreateRoomInput {
  establishment_id: UUID;
  room_type_id: UUID;
  number: string;
  building?: string | null;
  wing?: string | null;
  floor?: number | null;
  is_accessible_pmr?: boolean;
  is_connecting?: boolean;
  is_assignable?: boolean;
  notes?: string | null;
}

export type UpdateRoomInput = Partial<CreateRoomInput>;

export interface AssignRoomInput {
  reservation_id?: UUID | null;
  guest_name: string;
  guest_email?: string | null;
  check_in_date: string;
  check_out_date: string;
  notes?: string | null;
}

export interface RoomRackEntry {
  room_id: UUID;
  number: string;
  building: string | null;
  floor: number | null;
  status: RoomStatus;
  type_code: string;
  type_name: string;
  is_accessible_pmr: boolean;
  is_connecting: boolean;
  guest_name: string | null;
  check_in_date: string | null;
  check_out_date: string | null;
  reservation_id: UUID | null;
}

export interface RoomRackResponse {
  data: RoomRackEntry[];
  meta: ApiMeta;
}

// --- Module 4: Identity ---------------------------------------------------

export interface User {
  id: UUID;
  email: string;
  name: string;
  locale: string;
  is_platform_admin: boolean;
  mfa_enabled: boolean;
  last_login_at: ISODateString | null;
  establishments?: Array<{
    id: UUID;
    name: string;
    role: string;
    department_id: UUID | null;
    active: boolean;
  }>;
}

export interface AuthSession {
  user: User;
  token: string;
  expires_at: string;
}

export interface MfaChallengeRequired {
  mfa_required: true;
  challenge_token: string;
  user_email: string;
}

export type LoginResult = AuthSession | MfaChallengeRequired;

export interface MfaSetupResponse {
  secret: string;
  otpauth_url: string;
  qr_code_url: string;
}

export interface MfaRecoveryCodesResponse {
  recovery_codes: string[];
}

// --- Common envelope (ADR-0005) -------------------------------------------

export interface ApiMeta {
  request_id: string;
  server_time?: ISODateString;
  lamport_seq?: number;
  next_cursor?: string;
  has_more?: boolean;
}

export interface ApiResponse<T> {
  data: T;
  meta: ApiMeta;
}

export interface ApiErrorItem {
  code: string;
  message: string;
  field?: string;
  details?: Record<string, unknown>;
}

export interface ApiErrorResponse {
  data: null;
  errors: ApiErrorItem[];
  meta: ApiMeta;
}

export type PaginatedResult<T> = {
  data: T[];
  meta: ApiMeta & { next_cursor?: string; has_more?: boolean };
};

// --- Input payloads -------------------------------------------------------

export type CreateEstablishmentInput = Omit<
  Establishment,
  "id" | "created_at" | "updated_at" | "is_active" | "coordinates"
> & {
  coordinates?: Coordinates | null;
};

export type UpdateEstablishmentInput = Partial<CreateEstablishmentInput>;

export type CreateGroupInput = Pick<Group, "name" | "country_code"> &
  Partial<Pick<Group, "legal_name" | "tax_id">>;

export type CreateBrandInput = Pick<Brand, "group_id" | "name" | "code"> &
  Partial<Pick<Brand, "description" | "logo_url" | "primary_color">>;

export type CreateDepartmentInput = Pick<Department, "establishment_id" | "name" | "code"> &
  Partial<Pick<Department, "description" | "parent_id">>;

export type RegisterTerminalInput = {
  establishment_id: UUID;
  department_id?: UUID | null;
  name: string;
  type: string;
  platform?: string | null;
  app_version?: string | null;
  capabilities?: Record<string, unknown> | null;
};

// --- Module 6: Configuration ----------------------------------------------

export type PolicyType =
  | "cancellation"
  | "guarantee"
  | "deposit"
  | "no_show"
  | "child"
  | "extra_bed"
  | "smoking"
  | "pet"
  | "tax"
  | "service_fee"
  | "city_tax"
  | "vat";

export interface Policy {
  id: UUID;
  establishment_id: UUID | null; // null = group-level default
  type: PolicyType;
  code: string;
  name: string;
  description: string | null;
  rules: Record<string, unknown>;
  priority: number;
  is_active: boolean;
  effective_from: string | null;
  effective_to: string | null;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export type CreatePolicyInput = Omit<Policy, "id" | "created_at" | "updated_at" | "is_active"> & {
  is_active?: boolean;
};

export type UpdatePolicyInput = Partial<CreatePolicyInput>;

export interface DocumentSequence {
  id: UUID;
  establishment_id: UUID;
  document_type: "invoice" | "receipt" | "quote" | "credit_note" | "proforma" | "reservation";
  prefix: string;
  suffix: string | null;
  next_value: number;
  padding: number;
  reset_period: "never" | "yearly" | "monthly";
  is_active: boolean;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export type CreateDocumentSequenceInput = Omit<
  DocumentSequence,
  "id" | "created_at" | "updated_at" | "next_value" | "is_active"
> & {
  next_value?: number;
  is_active?: boolean;
};

export type UpdateDocumentSequenceInput = Partial<CreateDocumentSequenceInput>;

export interface PaymentMethod {
  id: UUID;
  establishment_id: UUID;
  code: string;
  name: string;
  type: "cash" | "card" | "transfer" | "cheque" | "voucher" | "other";
  provider: string | null;
  is_active: boolean;
  surcharges: Record<string, unknown> | null;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export type CreatePaymentMethodInput = Omit<PaymentMethod, "id" | "created_at" | "updated_at" | "is_active"> & {
  is_active?: boolean;
};

export type UpdatePaymentMethodInput = Partial<CreatePaymentMethodInput>;

// --- Module 7: Subscription ------------------------------------------------

export type PlanInterval = "monthly" | "yearly";

export interface SubscriptionPlan {
  id: UUID;
  code: string;
  name: string;
  description: string | null;
  price_cents: number;
  currency: string;
  interval: PlanInterval;
  max_establishments: number;
  max_rooms_per_establishment: number;
  max_users: number;
  features: string[];
  is_active: boolean;
  is_public: boolean;
  trial_days: number;
  sort_order: number;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export type SubscriptionStatus =
  | "trialing"
  | "active"
  | "past_due"
  | "paused"
  | "canceled"
  | "expired";

export interface CurrentSubscription {
  id: UUID;
  plan_id: UUID;
  plan: SubscriptionPlan;
  status: SubscriptionStatus;
  trial_ends_at: ISODateString | null;
  current_period_start: ISODateString;
  current_period_end: ISODateString;
  cancel_at_period_end: boolean;
  canceled_at: ISODateString | null;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export type CreateSubscriptionInput = {
  plan_id: UUID;
  payment_method_id?: UUID | null;
  trial?: boolean;
};

export type ChangePlanInput = {
  plan_id: UUID;
  proration_behavior?: "create_prorations" | "none" | "always_invoice";
};

export type CancelSubscriptionInput = {
  at_period_end?: boolean;
  reason?: string;
};
