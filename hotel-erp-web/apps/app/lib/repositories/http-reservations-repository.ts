/**
 * HTTP implementation of `ReservationsRepository`.
 *
 * Talks to the Laravel API over JSON. Pages that mount this repository
 * are *online-only* (they assume connectivity at all times — use the
 * `(backoffice)` route group for these).
 *
 * No caching here — TanStack Query owns the cache.
 */

import { getApiClient } from "@/lib/api-client";
import type {
  AvailabilityArgs,
  CancelReservationArgs,
  ConfirmReservationArgs,
  ExtendStayArgs,
  GetAuditArgs,
  GetGuestArgs,
  GetReservationArgs,
  GetReservationByReferenceArgs,
  ListReservationsArgs,
  MarkNoShowArgs,
  ReservationsRepository,
  SearchGuestsArgs,
  SyncReservationsArgs,
  TakeGuaranteeArgs,
  TransferRoomArgs,
  UpdateReservationArgs,
} from "./contract-reservations";

export class HttpReservationsRepository implements ReservationsRepository {
  private get client() {
    return getApiClient().reservations;
  }

  public async list(args?: ListReservationsArgs) {
    return this.client.list(args);
  }

  public async get(args: GetReservationArgs) {
    const res = await this.client.get(args.id);
    return res.data;
  }

  public async getByReference(args: GetReservationByReferenceArgs) {
    const res = await this.client.getByReference(args.reference);
    return res.data;
  }

  public async create(input: Parameters<ReservationsRepository["create"]>[0]) {
    const res = await this.client.create(input);
    return res.data;
  }

  public async update(args: UpdateReservationArgs) {
    const res = await this.client.update(args.id, args.input);
    return res.data;
  }

  public async cancel(args: CancelReservationArgs) {
    const res = await this.client.cancel(args.id, args.input);
    return res.data;
  }

  public async confirm(args: ConfirmReservationArgs) {
    const res = await this.client.confirm(args.id);
    return res.data;
  }

  public async takeGuarantee(args: TakeGuaranteeArgs) {
    const res = await this.client.takeGuarantee(args.id, {
      amount: args.amount,
      provider_reference: args.provider_reference,
    });
    return res.data;
  }

  public async markNoShow(args: MarkNoShowArgs) {
    const res = await this.client.markNoShow(args.id, { reason: args.reason });
    return res.data;
  }

  public async extend(args: ExtendStayArgs) {
    const res = await this.client.extend(args.id, {
      new_check_out_date: args.new_check_out_date,
      reason: args.reason,
    });
    return res.data;
  }

  public async transfer(args: TransferRoomArgs) {
    const res = await this.client.transfer(args.id, {
      to_room_id: args.to_room_id,
      reason: args.reason,
    });
    return res.data;
  }

  public async availability(query: AvailabilityArgs) {
    const res = await this.client.availability(query);
    return res.data;
  }

  public async quote(input: Parameters<ReservationsRepository["quote"]>[0]) {
    const res = await this.client.quote(input);
    return res.data;
  }

  public async audit(args: GetAuditArgs) {
    const res = await this.client.getAudit(args);
    return res.data;
  }

  public async searchGuests(args: SearchGuestsArgs) {
    const res = await this.client.searchGuests(args);
    return res.data;
  }

  public async getGuest(args: GetGuestArgs) {
    const res = await this.client.getGuest(args.id);
    return res.data;
  }

  public async sync(payload: SyncReservationsArgs) {
    return this.client.syncReservations(payload);
  }
}