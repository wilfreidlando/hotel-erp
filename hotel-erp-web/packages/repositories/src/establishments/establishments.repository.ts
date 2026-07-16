import type { Establishment, UUID } from "@hotel-erp/domain-types";
import type { Repository, Paginated, Query } from "../core/repository";

export interface EstablishmentsRepository extends Repository<Establishment, UUID> {
  create(input: Omit<Establishment, "id" | "created_at" | "updated_at">): Promise<Establishment>;
}
