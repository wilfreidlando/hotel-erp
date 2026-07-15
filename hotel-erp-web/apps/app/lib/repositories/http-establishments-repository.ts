/**
 * HTTP implementation of `EstablishmentsRepository`.
 *
 * Covers the multi-tenant hierarchy: groups → brands → establishments →
 * departments → terminals. Online-only — used by both `(backoffice)`
 * and `(terminal)` for now. The future `PowerSyncEstablishmentsRepository`
 * will mirror only the establishment + terminal needed by offline
 * terminals (Vol.3 §10.2).
 */

import { getApiClient } from "@/lib/api-client";
import type {
  ActivateEstablishmentArgs,
  ArchiveEstablishmentArgs,
  CreateBrandInput,
  CreateDepartmentInput,
  CreateEstablishmentInput,
  CreateGroupInput,
  DecommissionTerminalArgs,
  EstablishmentsRepository,
  GetBrandArgs,
  GetDepartmentArgs,
  GetEstablishmentArgs,
  GetGroupArgs,
  GetTerminalArgs,
  IssuePowerSyncTokenArgs,
  ListBrandsArgs,
  ListDepartmentsArgs,
  ListEstablishmentsArgs,
  ListGroupsArgs,
  ListTerminalsArgs,
  PauseEstablishmentArgs,
  RegisterTerminalInput,
  RevokeTerminalArgs,
  UpdateBrandArgs,
  UpdateDepartmentArgs,
  UpdateEstablishmentArgs,
  UpdateGroupArgs,
} from "./contract-establishments";

export class HttpEstablishmentsRepository implements EstablishmentsRepository {
  private get client() {
    return getApiClient().establishments;
  }

  // ---- Groups ------------------------------------------------------------
  public async listGroups(args?: ListGroupsArgs) {
    return this.client.listGroups(args);
  }
  public async getGroup(args: GetGroupArgs) {
    const res = await this.client.getGroup(args.id);
    return res.data;
  }
  public async createGroup(input: CreateGroupInput) {
    const res = await this.client.createGroup(input);
    return res.data;
  }
  public async updateGroup(args: UpdateGroupArgs) {
    const res = await this.client.updateGroup(args.id, args.input);
    return res.data;
  }
  public async deleteGroup(id: string) {
    const res = await this.client.deleteGroup(id);
    return res.data;
  }

  // ---- Brands ------------------------------------------------------------
  public async listBrands(args?: ListBrandsArgs) {
    return this.client.listBrands(args);
  }
  public async getBrand(args: GetBrandArgs) {
    const res = await this.client.getBrand(args.id);
    return res.data;
  }
  public async createBrand(input: CreateBrandInput) {
    const res = await this.client.createBrand(input);
    return res.data;
  }
  public async updateBrand(args: UpdateBrandArgs) {
    const res = await this.client.updateBrand(args.id, args.input);
    return res.data;
  }
  public async deleteBrand(id: string) {
    const res = await this.client.deleteBrand(id);
    return res.data;
  }

  // ---- Establishments ----------------------------------------------------
  public async listEstablishments(args?: ListEstablishmentsArgs) {
    return this.client.listEstablishments(args);
  }
  public async getEstablishment(args: GetEstablishmentArgs) {
    const res = await this.client.getEstablishment(args.id);
    return res.data;
  }
  public async createEstablishment(input: CreateEstablishmentInput) {
    const res = await this.client.createEstablishment(input);
    return res.data;
  }
  public async updateEstablishment(args: UpdateEstablishmentArgs) {
    const res = await this.client.updateEstablishment(args.id, args.input);
    return res.data;
  }
  public async deleteEstablishment(id: string) {
    const res = await this.client.deleteEstablishment(id);
    return res.data;
  }
  public async activateEstablishment(args: ActivateEstablishmentArgs) {
    const res = await this.client.activateEstablishment(args.id);
    return res.data;
  }
  public async pauseEstablishment(args: PauseEstablishmentArgs) {
    const res = await this.client.pauseEstablishment(args.id);
    return res.data;
  }
  public async archiveEstablishment(args: ArchiveEstablishmentArgs) {
    const res = await this.client.archiveEstablishment(args.id);
    return res.data;
  }

  // ---- Departments -------------------------------------------------------
  public async listDepartments(args?: ListDepartmentsArgs) {
    return this.client.listDepartments(args);
  }
  public async getDepartment(args: GetDepartmentArgs) {
    const res = await this.client.getDepartment(args.id);
    return res.data;
  }
  public async createDepartment(input: CreateDepartmentInput) {
    const res = await this.client.createDepartment(input);
    return res.data;
  }
  public async updateDepartment(args: UpdateDepartmentArgs) {
    const res = await this.client.updateDepartment(args.id, args.input);
    return res.data;
  }
  public async deleteDepartment(id: string) {
    const res = await this.client.deleteDepartment(id);
    return res.data;
  }

  // ---- Terminals ---------------------------------------------------------
  public async listTerminals(args?: ListTerminalsArgs) {
    return this.client.listTerminals(args);
  }
  public async getTerminal(args: GetTerminalArgs) {
    const res = await this.client.getTerminal(args.id);
    return res.data;
  }
  public async registerTerminal(input: RegisterTerminalInput) {
    const res = await this.client.registerTerminal(input);
    return res.data;
  }
  public async revokeTerminal(args: RevokeTerminalArgs) {
    const res = await this.client.revokeTerminal(args.id, args.reason);
    return res.data;
  }
  public async decommissionTerminal(args: DecommissionTerminalArgs) {
    const res = await this.client.decommissionTerminal(args.id, args.reason);
    return res.data;
  }
  public async issuePowerSyncToken(args: IssuePowerSyncTokenArgs) {
    const res = await this.client.issuePowerSyncToken(args.id);
    return res.data as RegisterTerminalInput;
  }
}