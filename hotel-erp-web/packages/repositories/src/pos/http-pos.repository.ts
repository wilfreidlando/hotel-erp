/**
 * HTTP implementation of `PosRepository`. Talks to `/api/v1/pos/*` via
 * `client.pos.*`. Used in (backoffice) mode and online-only terminals.
 */
import type {
  OpenPosSaleInput,
  PosSale,
  PosSaleLine,
  PosTable,
  SettlePosSaleInput,
  UUID,
} from "@hotel-erp/domain-types";
import type { HotelErpClient } from "@hotel-erp/api-client";
import type { Paginated, Query } from "../core/repository";
import type { PosRepository } from "./pos.repository";

export class HttpPosRepository implements PosRepository {
  constructor(private readonly client: HotelErpClient) {}

  async findSaleById(id: UUID): Promise<PosSale | null> {
    try {
      const res = await this.client.pos.getSale(id);
      return res.data;
    } catch {
      return null;
    }
  }

  async listSales(query?: Query<PosSale>): Promise<Paginated<PosSale>> {
    const result = await this.client.pos.listSales(query?.filter as never);
    return {
      items: (result.data ?? []) as PosSale[],
      nextCursor: null,
    };
  }

  async *watchSales(): AsyncIterable<PosSale[]> {
    throw new Error(
      "HttpPosRepository.watchSales is not supported — use PowerSyncPosRepository",
    );
  }

  async openSale(input: OpenPosSaleInput): Promise<PosSale> {
    const res = await this.client.pos.openSale(input);
    return res.data;
  }

  async voidLine(lineId: UUID, reason: string): Promise<PosSale> {
    const res = await this.client.pos.voidLine(lineId, reason);
    return res.data;
  }

  async sendLineToKitchen(saleId: UUID, lineId: UUID): Promise<PosSale> {
    const res = await this.client.pos.sendLineToKitchen(saleId, lineId);
    return res.data;
  }

  async markLineServed(saleId: UUID, lineId: UUID): Promise<PosSale> {
    const res = await this.client.pos.markLineServed(saleId, lineId);
    return res.data;
  }

  async settleSale(input: SettlePosSaleInput): Promise<PosSale> {
    const res = await this.client.pos.settleSale(input);
    return res.data;
  }

  async listTables(): Promise<Paginated<PosTable>> {
    const result = await this.client.pos.listTables();
    return {
      items: (result.data ?? []) as PosTable[],
      nextCursor: null,
    };
  }

  async *watchTables(): AsyncIterable<PosTable[]> {
    throw new Error(
      "HttpPosRepository.watchTables is not supported — use PowerSyncPosRepository",
    );
  }

  async listLines(saleId: UUID): Promise<PosSaleLine[]> {
    // The HTTP client doesn't expose a dedicated `listLines` endpoint —
    // the lines are embedded in the sale resource.
    const sale = await this.findSaleById(saleId);
    return sale?.lines ?? [];
  }
}