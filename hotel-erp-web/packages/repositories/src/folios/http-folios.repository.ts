/**
 * HTTP implementation of `FoliosRepository`.
 * Talks to /api/v1/folios/* via `client.folios.*`.
 */
import type { HotelErpClient } from "@hotel-erp/api-client";
import { mintIdempotencyKey } from "@hotel-erp/offline";
import type { Folio, FolioLine, UUID } from "@hotel-erp/domain-types";
import type { FoliosRepository } from "./folios.repository";
import type { Paginated, Query } from "../core/repository";

export class HttpFoliosRepository implements FoliosRepository {
  constructor(private readonly client: HotelErpClient) {}

  async findById(id: UUID): Promise<Folio | null> {
    const res = await this.client.folios.getFolio(id);
    return res.data ?? null;
  }

  async list(query?: Query<Folio>): Promise<Paginated<Folio>> {
    const args: Record<string, unknown> = {};
    if (query?.filter) Object.assign(args, query.filter);
    if (query?.limit !== undefined) args.per_page = query.limit;

    const result = await this.client.folios.listFolios(args as never);
    return {
      items: (result.data ?? []) as Folio[],
      nextCursor: null,
    };
  }

  async *watch(): AsyncIterable<Folio[]> {
    throw new Error(
      "HttpFoliosRepository.watch is not supported — use PowerSyncFoliosRepository",
    );
  }

  async listLines(folioId: UUID): Promise<FolioLine[]> {
    const res = await this.client.folios.getFolioLines(folioId);
    return (res.data ?? []) as FolioLine[];
  }

  async postCharge(input: {
    folio_id: UUID;
    description: string;
    quantity: number;
    unit_price_cents: number;
    tax_id?: UUID;
    source?: string;
    idempotency_key?: string;
  }): Promise<FolioLine> {
    const idempotencyKey = input.idempotency_key ?? mintIdempotencyKey();
    const res = await this.client.folios.postCharge(input.folio_id, {
      ...input,
      idempotency_key: idempotencyKey,
    });
    return res.data;
  }

  async recordPayment(input: {
    folio_id: UUID;
    method: string;
    amount: number;
    currency: string;
    provider_reference?: string;
    idempotency_key?: string;
  }): Promise<{ balance_cents: number }> {
    const idempotencyKey = input.idempotency_key ?? mintIdempotencyKey();
    await this.client.folios.recordPayment(input.folio_id, {
      ...input,
      idempotency_key: idempotencyKey,
    });
    // Re-fetch to get the updated balance.
    const folio = await this.findById(input.folio_id);
    return { balance_cents: folio?.balance_cents ?? 0 };
  }

  async close(folioId: UUID, idempotency_key?: string): Promise<Folio> {
    const idempotencyKey = idempotency_key ?? mintIdempotencyKey();
    const res = await this.client.folios.closeFolio(folioId);
    return res.data;
  }
}
