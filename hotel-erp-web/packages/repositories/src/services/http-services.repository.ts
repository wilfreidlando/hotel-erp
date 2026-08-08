/**
 * HTTP implementation of `ServicesRepository`.
 */
import type {
  ConferenceBooking,
  Event,
  LaundryOrder,
  MinibarConsumption,
  ServiceOrder,
  SpaBooking,
} from "@hotel-erp/domain-types";
import type { HotelErpClient } from "@hotel-erp/api-client";
import type { Paginated, Query } from "../core/repository";
import type { ServicesRepository } from "./services.repository";

export class HttpServicesRepository implements ServicesRepository {
  constructor(private readonly client: HotelErpClient) {}

  async listRoomServiceOrders(
    query?: Query<ServiceOrder>,
  ): Promise<Paginated<ServiceOrder>> {
    const result = await this.client.services.listRoomServiceOrders(
      (query?.filter as never) ?? {},
    );
    return {
      items: (result.data ?? []) as ServiceOrder[],
      nextCursor: null,
    };
  }

  async listMinibarConsumptions(
    query?: Query<MinibarConsumption>,
  ): Promise<Paginated<MinibarConsumption>> {
    const result = await this.client.services.listMinibarConsumptions(
      (query?.filter as never) ?? {},
    );
    return {
      items: (result.data ?? []) as MinibarConsumption[],
      nextCursor: null,
    };
  }

  async listLaundryOrders(
    query?: Query<LaundryOrder>,
  ): Promise<Paginated<LaundryOrder>> {
    const result = await this.client.services.listLaundryOrders(
      (query?.filter as never) ?? {},
    );
    return {
      items: (result.data ?? []) as LaundryOrder[],
      nextCursor: null,
    };
  }

  async listSpaBookings(
    query?: Query<SpaBooking>,
  ): Promise<Paginated<SpaBooking>> {
    const result = await this.client.services.listSpaBookings(
      (query?.filter as never) ?? {},
    );
    return {
      items: (result.data ?? []) as SpaBooking[],
      nextCursor: null,
    };
  }

  async listConferenceBookings(
    query?: Query<ConferenceBooking>,
  ): Promise<Paginated<ConferenceBooking>> {
    const result = await this.client.services.listConferenceBookings(
      (query?.filter as never) ?? {},
    );
    return {
      items: (result.data ?? []) as ConferenceBooking[],
      nextCursor: null,
    };
  }

  async listEvents(query?: Query<Event>): Promise<Paginated<Event>> {
    const result = await this.client.services.listEvents(
      (query?.filter as never) ?? {},
    );
    return {
      items: (result.data ?? []) as Event[],
      nextCursor: null,
    };
  }
}