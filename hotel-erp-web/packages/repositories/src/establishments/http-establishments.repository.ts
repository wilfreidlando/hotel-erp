import type {
  ApiResponse,
  CreateEstablishmentInput,
  Establishment,
  PaginatedResult,
  UUID,
} from "@hotel-erp/domain-types";
import type { HotelErpClient } from "@hotel-erp/api-client";
import type { ListEstablishmentsArgs } from "@hotel-erp/api-client/modules/establishments";
import type { Paginated, Query } from "../core/repository";
import type { EstablishmentsRepository } from "./establishments.repository";

export class HttpEstablishmentsRepository implements EstablishmentsRepository {
  constructor(private readonly client: HotelErpClient) {}

  async findById(id: UUID): Promise<Establishment | null> {
    const res: ApiResponse<Establishment> = await this.client.establishments.getEstablishment(id);
    return res.data ?? null;
  }

  async list(query?: Query<Establishment>): Promise<Paginated<Establishment>> {
    const listArgs: ListEstablishmentsArgs | undefined = query
      ? {
          ...(query.filter as Partial<ListEstablishmentsArgs> | undefined),
          page: query.limit,
        }
      : undefined;
    const result: PaginatedResult<Establishment> = await this.client.establishments.listEstablishments(listArgs);
    return {
      items: result.data,
      nextCursor: result.meta?.next_cursor ?? null,
    };
  }

  async create(
    input: Omit<Establishment, "id" | "created_at" | "updated_at">,
  ): Promise<Establishment> {
    // The Establishment shape carries server-controlled fields (group_id, status, is_active)
    // that the create endpoint does not accept. Select only the writable subset.
    const payload: CreateEstablishmentInput = {
      name: input.name,
      legal_name: input.legal_name,
      tax_id: input.tax_id,
      country_code: input.country_code,
      timezone: input.timezone,
      currency: input.currency,
      star_rating: input.star_rating,
      category: input.category,
      brand_id: input.brand_id,
      address: input.address,
      coordinates: input.coordinates,
      check_in_time: input.check_in_time,
      check_out_time: input.check_out_time,
      settings: input.settings,
    };
    const res: ApiResponse<Establishment> = await this.client.establishments.createEstablishment(payload);
    return res.data;
  }
}
