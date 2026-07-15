/**
 * HTTP implementation of `CheckInRepository`.
 *
 * Powers the front-desk screens in `(terminal)` while we're online-only.
 * The future `PowerSyncCheckInRepository` will swap in for offline
 * reception kiosks (Vol.3 §10.2).
 */

import { getApiClient } from "@/lib/api-client";
import type {
  CheckInRepository,
  CloseShiftArgs,
  GetCheckInArgs,
  GetCheckOutArgs,
  GetShiftArgs,
  HandoverShiftArgs,
  ListCheckOutsArgs,
  ListMainCouranteArgs,
  RecordMainCouranteArgs,
} from "./contract-check-in";

export class HttpCheckInRepository implements CheckInRepository {
  private get client() {
    return getApiClient().checkIn;
  }

  // ---- Check-in ----------------------------------------------------------
  public async performCheckIn(input: Parameters<CheckInRepository["performCheckIn"]>[0]) {
    const res = await this.client.performCheckIn(input);
    return res.data;
  }

  public async listCheckIns(args?: Parameters<CheckInRepository["listCheckIns"]>[0]) {
    const res = await this.client.listCheckIns(args);
    return res.data;
  }

  public async getCheckIn(args: GetCheckInArgs) {
    const res = await this.client.getCheckIn(args.id);
    return res.data;
  }

  // ---- Check-out ---------------------------------------------------------
  public async performCheckOut(input: Parameters<CheckInRepository["performCheckOut"]>[0]) {
    const res = await this.client.performCheckOut(input);
    return res.data;
  }

  public async listCheckOuts(args?: ListCheckOutsArgs) {
    const res = await this.client.listCheckOuts(args);
    return res.data;
  }

  public async getCheckOut(args: GetCheckOutArgs) {
    const res = await this.client.getCheckOut(args.id);
    return res.data;
  }

  // ---- Shift -------------------------------------------------------------
  public async openShift(input: Parameters<CheckInRepository["openShift"]>[0]) {
    const res = await this.client.openShift(input);
    return res.data;
  }

  public async listShifts(args?: Parameters<CheckInRepository["listShifts"]>[0]) {
    const res = await this.client.listShifts(args);
    return res.data;
  }

  public async getCurrentShift() {
    const res = await this.client.getCurrentShift();
    return res.data;
  }

  public async getShift(args: GetShiftArgs) {
    const res = await this.client.getShift(args.id);
    return res.data;
  }

  public async handoverShift(args: HandoverShiftArgs) {
    const res = await this.client.handoverShift(args.id, args.input);
    return res.data;
  }

  public async closeShift(args: CloseShiftArgs) {
    const res = await this.client.closeShift(args.id, args.input);
    return res.data;
  }

  // ---- Main courante -----------------------------------------------------
  public async recordMainCouranteEntry(args: RecordMainCouranteArgs) {
    const res = await this.client.recordMainCouranteEntry(args.shift_id, args.input);
    return res.data;
  }

  public async listMainCourante(args: ListMainCouranteArgs) {
    const res = await this.client.listMainCourante(args.shift_id, {
      requires_acknowledgement: args.requires_acknowledgement,
    });
    return res.data;
  }
}