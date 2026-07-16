import type { Establishment, UUID } from "@hotel-erp/domain-types";
import type { HotelErpClient } from "@hotel-erp/api-client";
import type { Paginated, Query } from "../core/repository";
import type { EstablishmentsRepository } from "./establishments.repository";

export class HttpEstablishmentsRepository implements EstablishmentsRepository {
  constructor(private readonly client: HotelErpClient) {}

  async findById(id: UUID): Promise<Establishment | null> {
    const res = await this.client.establishments.getEstablishment(id);
    return (res as { data: Establishment }).data ?? null;
  }

  async list(query?: Query<Establishment>): Promise<Paginated<Establishment>> {
    const result = await this.client.establishments.listEstablishments(query as never);
    return {
      items: result.data,
      nextCursor: result.meta?.next_cursor ?? null,
    };
  }

  async create(
    input: Omit<Establishment, "id" | "created_at" | "updated_at">,
  ): Promise<Establishment> {
    const res = await this.client.establishments.createEstablishment(input as never);
    return (res as { data: Establishment }).data;
  }
}
