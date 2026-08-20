/**
 * Chantier 5, Lot 4 — écritures rouvertes (D-067, ADR-0050). Le Lot 1
 * prouvait le rejet explicite ; ce fichier prouve désormais le
 * comportement réel : écriture locale optimiste immédiate + mise en
 * file `pending_mutations` vers l'endpoint en ligne existant, avec
 * clé d'idempotence.
 *
 * Fausse base en mémoire plutôt qu'un vrai moteur SQLite : suffisant
 * pour vérifier ce que CE dépôt contrôle (la forme des requêtes et de
 * la ligne mise en file), sans dépendance native supplémentaire.
 */
import { describe, expect, it } from "vitest";
import type { AbstractPowerSyncDatabase } from "@powersync/web";
import { PowerSyncPosRepository } from "./powersync-pos.repository";

interface PendingMutationRow {
  id: string;
  establishment_id: string;
  terminal_id: string;
  endpoint: string;
  method: string;
  payload: string;
  idempotency_key: string;
  created_at: string;
  attempts: number;
  status: string;
}

function makeFakeDb(): { db: AbstractPowerSyncDatabase; tables: Map<string, Map<string, Record<string, unknown>>> } {
  const tables = new Map<string, Map<string, Record<string, unknown>>>([
    ["pos_sales", new Map()],
    ["pos_sale_lines", new Map()],
    ["pending_mutations", new Map()],
    ["establishments", new Map()],
  ]);

  const db = {
    execute: async (sql: string, params: unknown[] = []): Promise<unknown> => {
      const s = sql.trim();
      if (s === "BEGIN" || s === "COMMIT" || s === "ROLLBACK") return null;

      if (s.startsWith("INSERT INTO pos_sales")) {
        const [id, establishment_id, terminal_id, number, table_id, folio_id, reservation_id, guest_id, guest_name, channel, server_user_id, covers, currency, opened_at] = params;
        tables.get("pos_sales")!.set(id as string, {
          id, establishment_id, terminal_id, number, table_id, folio_id, reservation_id,
          guest_id, guest_name, channel, status: "open", server_user_id, covers,
          subtotal_cents: 0, tax_total_cents: 0, total_cents: 0, paid_cents: 0,
          balance_cents: 0, tip_cents: 0, currency, opened_at, closed_at: null, notes: null,
        });
        return null;
      }
      if (s.startsWith("UPDATE pos_sales")) {
        if (s.includes("status = 'paid'")) {
          const [paidCents1, paidCents2, closedAt, saleId] = params;
          const row = tables.get("pos_sales")!.get(saleId as string)!;
          row.status = "paid";
          row.paid_cents = (row.paid_cents as number) + (paidCents1 as number);
          row.balance_cents = Math.max((row.balance_cents as number) - (paidCents2 as number), 0);
          row.closed_at = closedAt;
        }
        return null;
      }
      if (s.startsWith("INSERT INTO pending_mutations")) {
        const usesSubselect = s.includes("SELECT establishment_id FROM pos_sales");
        const [id, refOrSaleId, terminal_id, endpoint, method, payload, idempotency_key, created_at, attempts, status] = params;
        const establishment_id = usesSubselect
          ? (tables.get("pos_sales")!.get(refOrSaleId as string)?.establishment_id as string)
          : (refOrSaleId as string);
        tables.get("pending_mutations")!.set(id as string, {
          id, establishment_id, terminal_id, endpoint, method, payload,
          idempotency_key, created_at, attempts, status,
        });
        return null;
      }
      if (s.startsWith("UPDATE pos_sale_lines")) {
        if (s.includes("voided")) {
          const [voided_at, voided_reason, id] = params;
          const row = tables.get("pos_sale_lines")!.get(id as string) ?? { id, sale_id: "sale-1" };
          Object.assign(row, { status: "voided", voided_at, voided_reason });
          tables.get("pos_sale_lines")!.set(id as string, row);
        } else if (s.includes("sent_to_kitchen")) {
          const [sent_at, id] = params;
          const row = tables.get("pos_sale_lines")!.get(id as string) ?? { id, sale_id: "sale-1" };
          Object.assign(row, { status: "sent_to_kitchen", sent_at });
          tables.get("pos_sale_lines")!.set(id as string, row);
        } else if (s.includes("served")) {
          const [served_at, id] = params;
          const row = tables.get("pos_sale_lines")!.get(id as string) ?? { id, sale_id: "sale-1" };
          Object.assign(row, { status: "served", served_at });
          tables.get("pos_sale_lines")!.set(id as string, row);
        }
        return null;
      }
      throw new Error(`Unhandled SQL in fake db: ${s}`);
    },
    getOptional: async (sql: string, params: unknown[] = []): Promise<unknown> => {
      const s = sql.trim();
      if (s.startsWith("SELECT * FROM pos_sales WHERE id")) {
        return tables.get("pos_sales")!.get(params[0] as string) ?? null;
      }
      if (s.startsWith("SELECT currency FROM establishments")) {
        return tables.get("establishments")!.get(params[0] as string) ?? null;
      }
      if (s.startsWith("SELECT * FROM pos_sale_lines WHERE id")) {
        return tables.get("pos_sale_lines")!.get(params[0] as string) ?? null;
      }
      throw new Error(`Unhandled getOptional in fake db: ${s}`);
    },
    getAll: async (sql: string, params: unknown[] = []): Promise<unknown[]> => {
      const s = sql.trim();
      if (s.startsWith("SELECT * FROM pos_sale_lines WHERE sale_id")) {
        return [...tables.get("pos_sale_lines")!.values()].filter((r) => r.sale_id === params[0]);
      }
      return [];
    },
  } as unknown as AbstractPowerSyncDatabase;

  return { db, tables };
}

function pendingMutations(tables: Map<string, Map<string, Record<string, unknown>>>): PendingMutationRow[] {
  return [...tables.get("pending_mutations")!.values()] as unknown as PendingMutationRow[];
}

describe("PowerSyncPosRepository — écriture réelle (chantier 5, Lot 4)", () => {
  it("openSale écrit localement et file une mutation POST idempotente", async () => {
    const { db, tables } = makeFakeDb();
    const repo = new PowerSyncPosRepository(db, { terminalId: "term-1", userId: "user-1" });

    const saleId = "11111111-1111-7111-8111-111111111111";
    const sale = await repo.openSale({
      establishment_id: "est-1",
      channel: "DIRECT",
      id: saleId,
      idempotency_key: "key-1",
    });

    expect(sale.id).toBe(saleId);
    expect(sale.status).toBe("open");
    expect(tables.get("pos_sales")!.has(saleId)).toBe(true);

    const mutations = pendingMutations(tables);
    expect(mutations).toHaveLength(1);
    const mutation = mutations[0]!;
    expect(mutation.endpoint).toBe("/establishment/pos/sales");
    expect(mutation.method).toBe("POST");
    expect(mutation.idempotency_key).toBe("key-1");
    expect(mutation.establishment_id).toBe("est-1");
    expect(JSON.parse(mutation.payload).id).toBe(saleId);
  });

  it("openSale génère un id et une clé d'idempotence quand ils sont omis", async () => {
    const { db } = makeFakeDb();
    const repo = new PowerSyncPosRepository(db, { terminalId: "term-1" });

    const sale = await repo.openSale({ establishment_id: "est-1", channel: "WALK_IN" });

    expect(sale.id).toHaveLength(36);
    expect(sale.status).toBe("open");
  });

  it("settleSale incrémente le montant payé localement et file le règlement", async () => {
    const { db, tables } = makeFakeDb();
    const repo = new PowerSyncPosRepository(db, { terminalId: "term-1" });
    const saleId = "22222222-2222-7222-8222-222222222222";
    await repo.openSale({ establishment_id: "est-1", channel: "DIRECT", id: saleId });

    const sale = await repo.settleSale({
      sale_id: saleId,
      payments: [{ method: "CASH", amount: "20.00" }],
      idempotency_key: "settle-key-1",
    });

    expect(sale.status).toBe("paid");
    expect(sale.paid_amount).toBe("20.00");

    const mutation = pendingMutations(tables).find((m) => m.endpoint.endsWith("/settle"));
    expect(mutation).toBeDefined();
    expect(mutation!.idempotency_key).toBe("settle-key-1");
    const payload = JSON.parse(mutation!.payload);
    expect(payload.payments[0].idempotency_key).toBeTruthy();
  });

  it("voidLine met à jour le statut local et file la mutation vers le bon point d'entrée", async () => {
    const { db, tables } = makeFakeDb();
    const repo = new PowerSyncPosRepository(db, { terminalId: "term-1" });
    const saleId = "33333333-3333-7333-8333-333333333333";
    await repo.openSale({ establishment_id: "est-1", channel: "DIRECT", id: saleId });
    tables.get("pos_sale_lines")!.set("line-1", {
      id: "line-1", sale_id: saleId, status: "draft",
      quantity: 1, unit_price: 10, amount: 10, tax_rate: 0, tax_amount: 0,
    });

    await repo.voidLine("line-1", "erreur de saisie");

    expect(tables.get("pos_sale_lines")!.get("line-1")!.status).toBe("voided");
    const mutation = pendingMutations(tables).find((m) => m.endpoint.includes("/void"));
    expect(mutation!.endpoint).toBe(`/establishment/pos/sales/${saleId}/lines/line-1/void`);
    expect(mutation!.establishment_id).toBe("est-1");
  });

  it("sendLineToKitchen et markLineServed filent chacun leur propre point d'entrée", async () => {
    const { db, tables } = makeFakeDb();
    const repo = new PowerSyncPosRepository(db, { terminalId: "term-1" });
    const saleId = "44444444-4444-7444-8444-444444444444";
    await repo.openSale({ establishment_id: "est-1", channel: "DIRECT", id: saleId });
    tables.get("pos_sale_lines")!.set("line-2", {
      id: "line-2", sale_id: saleId, status: "draft",
      quantity: 1, unit_price: 10, amount: 10, tax_rate: 0, tax_amount: 0,
    });

    await repo.sendLineToKitchen(saleId, "line-2");
    expect(tables.get("pos_sale_lines")!.get("line-2")!.status).toBe("sent_to_kitchen");

    await repo.markLineServed(saleId, "line-2");
    expect(tables.get("pos_sale_lines")!.get("line-2")!.status).toBe("served");

    const endpoints = pendingMutations(tables).map((m) => m.endpoint);
    expect(endpoints).toContain(`/establishment/pos/sales/${saleId}/lines/line-2/send-to-kitchen`);
    expect(endpoints).toContain(`/establishment/pos/sales/${saleId}/lines/line-2/serve`);
  });
});
