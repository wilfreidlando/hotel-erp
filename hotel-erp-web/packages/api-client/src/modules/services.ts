/**
 * Services client — Room Service, Minibar, Laundry, Spa, Conference, Events.
 *
 * Every endpoint follows the same pattern: an `Order` aggregate that
 * ultimately posts to the folio (Module 30). The client never computes
 * prices locally — the backend is the source of truth.
 */

import type { HttpClient } from "../http-client";
import type {
  ApiResponse,
  ConferenceBooking,
  ConferenceRoom,
  CreateConferenceBookingInput,
  CreateEventInput,
  CreateLaundryOrderInput,
  CreateMinibarConsumptionInput,
  CreateRoomServiceOrderInput,
  CreateSpaBookingInput,
  Event,
  LaundryOrder,
  ListConferenceBookingsArgs,
  ListEventsArgs,
  ListLaundryOrdersArgs,
  ListMinibarConsumptionsArgs,
  ListRoomServiceOrdersArgs,
  ListSpaBookingsArgs,
  MinibarConsumption,
  MinibarInventoryItem,
  PaginatedResult,
  RoomServiceItem,
  ServiceOrder,
  ServiceOrderStatus,
  SpaBooking,
  SpaPractitioner,
  SpaResource,
  SpaService,
  UUID,
} from "@hotel-erp/domain-types";

export class ServicesClient {
  public constructor(private readonly http: HttpClient) {}

  // ===================================================================
  // Module 20 — Room Service
  // ===================================================================
  public async listRoomServiceItems(establishmentId: UUID): Promise<PaginatedResult<RoomServiceItem>> {
    return this.http.fetchJson<PaginatedResult<RoomServiceItem>>(
      "/establishment/services/room-service/items",
      {},
      { params: { establishment_id: establishmentId } },
    );
  }
  public async listRoomServiceOrders(args?: ListRoomServiceOrdersArgs): Promise<PaginatedResult<ServiceOrder>> {
    return this.http.fetchJson<PaginatedResult<ServiceOrder>>(
      "/establishment/services/room-service/orders",
      {},
      { params: args as Record<string, unknown> },
    );
  }
  public async getRoomServiceOrder(id: UUID): Promise<ApiResponse<ServiceOrder>> {
    return this.http.fetchJson<ApiResponse<ServiceOrder>>(`/establishment/services/room-service/orders/${id}`);
  }
  public async createRoomServiceOrder(input: CreateRoomServiceOrderInput): Promise<ApiResponse<ServiceOrder>> {
    return this.http.fetchJson<ApiResponse<ServiceOrder>>(`/establishment/services/room-service/orders`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async updateRoomServiceOrderStatus(id: UUID, status: ServiceOrderStatus): Promise<ApiResponse<ServiceOrder>> {
    return this.http.fetchJson<ApiResponse<ServiceOrder>>(
      `/establishment/services/room-service/orders/${id}/status`,
      { method: "PATCH", body: JSON.stringify({ status }) },
    );
  }
  public async deliverRoomServiceOrder(id: UUID): Promise<ApiResponse<ServiceOrder>> {
    return this.http.fetchJson<ApiResponse<ServiceOrder>>(
      `/establishment/services/room-service/orders/${id}/deliver`,
      { method: "POST" },
    );
  }
  public async postRoomServiceOrderToFolio(id: UUID): Promise<ApiResponse<ServiceOrder>> {
    return this.http.fetchJson<ApiResponse<ServiceOrder>>(
      `/establishment/services/room-service/orders/${id}/post-to-folio`,
      { method: "POST" },
    );
  }

  // ===================================================================
  // Module 17 — Minibar
  // ===================================================================
  public async listMinibarInventory(establishmentId: UUID): Promise<PaginatedResult<MinibarInventoryItem>> {
    return this.http.fetchJson<PaginatedResult<MinibarInventoryItem>>(
      "/establishment/services/minibar/inventory",
      {},
      { params: { establishment_id: establishmentId } },
    );
  }
  public async listMinibarConsumptions(args?: ListMinibarConsumptionsArgs): Promise<PaginatedResult<MinibarConsumption>> {
    return this.http.fetchJson<PaginatedResult<MinibarConsumption>>(
      "/establishment/services/minibar/consumptions",
      {},
      { params: args as Record<string, unknown> },
    );
  }
  public async declareMinibarConsumption(
    input: CreateMinibarConsumptionInput,
  ): Promise<ApiResponse<MinibarConsumption>> {
    return this.http.fetchJson<ApiResponse<MinibarConsumption>>(`/establishment/services/minibar/consumptions`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  // ===================================================================
  // Module 18 — Laundry
  // ===================================================================
  public async listLaundryOrders(args?: ListLaundryOrdersArgs): Promise<PaginatedResult<LaundryOrder>> {
    return this.http.fetchJson<PaginatedResult<LaundryOrder>>(
      "/establishment/services/laundry/orders",
      {},
      { params: args as Record<string, unknown> },
    );
  }
  public async getLaundryOrder(id: UUID): Promise<ApiResponse<LaundryOrder>> {
    return this.http.fetchJson<ApiResponse<LaundryOrder>>(`/establishment/services/laundry/orders/${id}`);
  }
  public async createLaundryOrder(input: CreateLaundryOrderInput): Promise<ApiResponse<LaundryOrder>> {
    return this.http.fetchJson<ApiResponse<LaundryOrder>>(`/establishment/services/laundry/orders`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
  public async updateLaundryOrderStatus(id: UUID, status: ServiceOrderStatus): Promise<ApiResponse<LaundryOrder>> {
    return this.http.fetchJson<ApiResponse<LaundryOrder>>(`/establishment/services/laundry/orders/${id}/status`, {
      method: "PATCH",
      body: JSON.stringify({ status }),
    });
  }

  // ===================================================================
  // Module 21 — Spa, Piscine, Salle de sport
  // ===================================================================
  public async listSpaResources(establishmentId: UUID): Promise<PaginatedResult<SpaResource>> {
    return this.http.fetchJson<PaginatedResult<SpaResource>>(
      "/establishment/services/spa/resources",
      {},
      { params: { establishment_id: establishmentId } },
    );
  }
  public async listSpaPractitioners(establishmentId: UUID): Promise<PaginatedResult<SpaPractitioner>> {
    return this.http.fetchJson<PaginatedResult<SpaPractitioner>>(
      "/establishment/services/spa/practitioners",
      {},
      { params: { establishment_id: establishmentId } },
    );
  }
  public async listSpaServices(establishmentId: UUID): Promise<PaginatedResult<SpaService>> {
    return this.http.fetchJson<PaginatedResult<SpaService>>(
      "/establishment/services/spa/services",
      {},
      { params: { establishment_id: establishmentId } },
    );
  }
  public async listSpaBookings(args?: ListSpaBookingsArgs): Promise<PaginatedResult<SpaBooking>> {
    return this.http.fetchJson<PaginatedResult<SpaBooking>>(
      "/establishment/services/spa/bookings",
      {},
      { params: args as Record<string, unknown> },
    );
  }
  public async createSpaBooking(input: CreateSpaBookingInput): Promise<ApiResponse<SpaBooking>> {
    return this.http.fetchJson<ApiResponse<SpaBooking>>(`/establishment/services/spa/bookings`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  // ===================================================================
  // Module 22 — Conference rooms
  // ===================================================================
  public async listConferenceRooms(establishmentId: UUID): Promise<PaginatedResult<ConferenceRoom>> {
    return this.http.fetchJson<PaginatedResult<ConferenceRoom>>(
      "/establishment/services/conference/rooms",
      {},
      { params: { establishment_id: establishmentId } },
    );
  }
  public async listConferenceBookings(args?: ListConferenceBookingsArgs): Promise<PaginatedResult<ConferenceBooking>> {
    return this.http.fetchJson<PaginatedResult<ConferenceBooking>>(
      "/establishment/services/conference/bookings",
      {},
      { params: args as Record<string, unknown> },
    );
  }
  public async createConferenceBooking(input: CreateConferenceBookingInput): Promise<ApiResponse<ConferenceBooking>> {
    return this.http.fetchJson<ApiResponse<ConferenceBooking>>(`/establishment/services/conference/bookings`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  // ===================================================================
  // Module 23 — Events
  // ===================================================================
  public async listEvents(args?: ListEventsArgs): Promise<PaginatedResult<Event>> {
    return this.http.fetchJson<PaginatedResult<Event>>(
      "/establishment/services/events",
      {},
      { params: args as Record<string, unknown> },
    );
  }
  public async createEvent(input: CreateEventInput): Promise<ApiResponse<Event>> {
    return this.http.fetchJson<ApiResponse<Event>>(`/establishment/services/events`, {
      method: "POST",
      body: JSON.stringify(input),
    });
  }
}
