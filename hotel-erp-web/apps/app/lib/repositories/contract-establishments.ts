/**
 * Establishments repository contract — multi-tenant hierarchy.
 *
 * Covers Groups, Brands, Establishments, Departments and Terminals.
 * Pages never import a concrete repository; they consume one of these
 * via the `RepositoryProvider`.
 */

import type {
  Brand,
  CreateBrandInput,
  CreateDepartmentInput,
  CreateEstablishmentInput,
  CreateGroupInput,
  Department,
  Establishment,
  Group,
  PaginatedResult,
  RegisterTerminalInput,
  Terminal,
  UpdateEstablishmentInput,
  UUID,
} from "@hotel-erp/domain-types";

// Re-export input types so concrete implementations can import them
// from `./contract-establishments` (single import surface for the
// repository module).
export type {
  Brand,
  CreateBrandInput,
  CreateDepartmentInput,
  CreateEstablishmentInput,
  CreateGroupInput,
  Department,
  Establishment,
  Group,
  PaginatedResult,
  RegisterTerminalInput,
  Terminal,
  UpdateEstablishmentInput,
};

export interface ListGroupsArgs {
  status?: string;
  page?: number;
  per_page?: number;
}

export interface ListBrandsArgs {
  group_id?: UUID;
  page?: number;
  per_page?: number;
}

export interface ListEstablishmentsArgs {
  group_id?: UUID;
  brand_id?: UUID;
  status?: Establishment["status"];
  search?: string;
  page?: number;
  per_page?: number;
}

export interface ListDepartmentsArgs {
  establishment_id?: UUID;
  page?: number;
  per_page?: number;
}

export interface ListTerminalsArgs {
  establishment_id?: UUID;
  status?: string;
  page?: number;
  per_page?: number;
}

export interface GetGroupArgs {
  id: UUID;
}
export interface GetBrandArgs {
  id: UUID;
}
export interface GetEstablishmentArgs {
  id: UUID;
}
export interface GetDepartmentArgs {
  id: UUID;
}
export interface GetTerminalArgs {
  id: UUID;
}

export interface UpdateGroupArgs {
  id: UUID;
  input: Partial<CreateGroupInput>;
}
export interface UpdateBrandArgs {
  id: UUID;
  input: Partial<CreateBrandInput>;
}
export interface UpdateEstablishmentArgs {
  id: UUID;
  input: UpdateEstablishmentInput;
}
export interface UpdateDepartmentArgs {
  id: UUID;
  input: Partial<CreateDepartmentInput>;
}

export interface ActivateEstablishmentArgs {
  id: UUID;
}
export interface PauseEstablishmentArgs {
  id: UUID;
}
export interface ArchiveEstablishmentArgs {
  id: UUID;
}

export interface RevokeTerminalArgs {
  id: UUID;
  reason: string;
}
export interface DecommissionTerminalArgs {
  id: UUID;
  reason: string;
}
export interface IssuePowerSyncTokenArgs {
  id: UUID;
}

/**
 * Contract every establishments repository must satisfy.
 */
export interface EstablishmentsRepository {
  // Groups
  listGroups(args?: ListGroupsArgs): Promise<PaginatedResult<Group>>;
  getGroup(args: GetGroupArgs): Promise<Group>;
  createGroup(input: CreateGroupInput): Promise<Group>;
  updateGroup(args: UpdateGroupArgs): Promise<Group>;
  deleteGroup(id: UUID): Promise<{ id: UUID }>;

  // Brands
  listBrands(args?: ListBrandsArgs): Promise<PaginatedResult<Brand>>;
  getBrand(args: GetBrandArgs): Promise<Brand>;
  createBrand(input: CreateBrandInput): Promise<Brand>;
  updateBrand(args: UpdateBrandArgs): Promise<Brand>;
  deleteBrand(id: UUID): Promise<{ id: UUID }>;

  // Establishments
  listEstablishments(args?: ListEstablishmentsArgs): Promise<PaginatedResult<Establishment>>;
  getEstablishment(args: GetEstablishmentArgs): Promise<Establishment>;
  createEstablishment(input: CreateEstablishmentInput): Promise<Establishment>;
  updateEstablishment(args: UpdateEstablishmentArgs): Promise<Establishment>;
  deleteEstablishment(id: UUID): Promise<{ id: UUID }>;
  activateEstablishment(args: ActivateEstablishmentArgs): Promise<Establishment>;
  pauseEstablishment(args: PauseEstablishmentArgs): Promise<Establishment>;
  archiveEstablishment(args: ArchiveEstablishmentArgs): Promise<Establishment>;

  // Departments
  listDepartments(args?: ListDepartmentsArgs): Promise<PaginatedResult<Department>>;
  getDepartment(args: GetDepartmentArgs): Promise<Department>;
  createDepartment(input: CreateDepartmentInput): Promise<Department>;
  updateDepartment(args: UpdateDepartmentArgs): Promise<Department>;
  deleteDepartment(id: UUID): Promise<{ id: UUID }>;

  // Terminals
  listTerminals(args?: ListTerminalsArgs): Promise<PaginatedResult<Terminal>>;
  getTerminal(args: GetTerminalArgs): Promise<Terminal>;
  registerTerminal(input: RegisterTerminalInput): Promise<Terminal>;
  revokeTerminal(args: RevokeTerminalArgs): Promise<Terminal>;
  decommissionTerminal(args: DecommissionTerminalArgs): Promise<Terminal>;
  issuePowerSyncToken(args: IssuePowerSyncTokenArgs): Promise<RegisterTerminalInput>;
}