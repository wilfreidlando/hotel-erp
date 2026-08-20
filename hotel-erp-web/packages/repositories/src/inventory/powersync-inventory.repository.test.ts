/**
 * Chantier 5, Lot 6 — écriture rouverte (D-067, M34-É3). Le Lot 1
 * prouvait le rejet explicite ; ce fichier prouve désormais le
 * comportement réel : écriture locale optimiste immédiate + mise en
 * file `pending_mutations` vers l'endpoint en ligne existant, avec
 * `stock_operation_id` comme clé d'idempotence.
 */
import { describe, expect, it } from "vitest";
import type { AbstractPowerSyncDatabase } from "@powersync/web";
import { PowerSyncInventoryRepository } from "./powersync-inventory.repository";

function makeFakeDb(): { db: AbstractPowerSyncDatabase; tables: Map<string, Map<string, Record<string, unknown>>> } {
  const tables = new Map<string, Map<string, Record<string, unknown>>>([
    ["stock_movements", new Map()],
    ["pending_mutations", new Map()],
  ]);

  const db = {
    execute: async (sql: string, params: unknown[] = []): Promise<unknown> => {
      const s = sql.trim();
      if (s === "BEGIN" || s === "COMMIT" || s === "ROLLBACK") return null;

      if (s.startsWith("INSERT INTO stock_movements")) {
        const [
          id, establishment_id, stock_item_id, warehouse_id, type,
          quantity, unit_cost, total_cost, source_type, source_id,
          reason, stock_operation_id, terminal_id, occurred_at,
        ] = params;
        tables.get("stock_movements")!.set(id as string, {
          id, establishment_id, stock_item_id, warehouse_id, type,
          quantity, unit_cost, total_cost, source_type, source_id,
          reason, stock_operation_id, terminal_id, occurred_at,
          created_offline: 1, lamport_seq: 0,
        });
        return null;
      }
      if (s.startsWith("INSERT INTO pending_mutations")) {
        const [id, establishment_id, terminal_id, endpoint, method, payload, idempotency_key, created_at, attempts, status] = params;
        tables.get("pending_mutations")!.set(id as string, {
          id, establishment_id, terminal_id, endpoint, method, payload,
          idempotency_key, created_at, attempts, status,
        });
        return null;
      }
      throw new Error(`Unhandled SQL in fake db: ${s}`);
    },
    getOptional: async (sql: string, params: unknown[] = []): Promise<unknown> => {
      const s = sql.trim();
      if (s.startsWith("SELECT * FROM stock_movements WHERE id")) {
        return tables.get("stock_movements")!.get(params[0] as string) ?? null;
      }
      throw new Error(`Unhandled getOptional in fake db: ${s}`);
    },
    getAll: async (): Promise<unknown[]> => [],
  } as unknown as AbstractPowerSyncDatabase;

  return { db, tables };
}

describe("PowerSyncInventoryRepository — écriture réelle (chantier 5, Lot 6)", () => {
  it("recordMovement écrit localement et file une mutation POST idempotente", async () => {
    const { db, tables } = makeFakeDb();
    const repo = new PowerSyncInventoryRepository(db, { terminalId: "term-1" });

    const movement = await repo.recordMovement({
      establishment_id: "est-1",
      stock_item_id: "item-1",
      warehouse_id: "wh-1",
      type: "SALE_CONSUMPTION",
      quantity: "-2",
      unit_cost: "3.5",
      stock_operation_id: "op-key-1",
    });

    expect(movement.stock_operation_id).toBe("op-key-1");
    expect(tables.get("stock_movements")!.size).toBe(1);

    const mutations = [...tables.get("pending_mutations")!.values()] as Array<Record<string, unknown>>;
    expect(mutations).toHaveLength(1);
    const mutation = mutations[0]!;
    expect(mutation.endpoint).toBe("/establishment/inventory/movements");
    expect(mutation.method).toBe("POST");
    expect(mutation.idempotency_key).toBe("op-key-1");
    expect(mutation.establishment_id).toBe("est-1");
    const payload = JSON.parse(mutation.payload as string);
    expect(payload.stock_operation_id).toBe("op-key-1");
    expect(payload.created_offline).toBe(true);
  });

  it("recordMovement génère un id et une clé d'idempotence quand ils sont omis", async () => {
    const { db } = makeFakeDb();
    const repo = new PowerSyncInventoryRepository(db, { terminalId: "term-1" });

    const movement = await repo.recordMovement({
      establishment_id: "est-1",
      stock_item_id: "item-1",
      warehouse_id: "wh-1",
      type: "WASTAGE",
      quantity: "-1",
    });

    expect(movement.id).toHaveLength(36);
    expect(movement.stock_operation_id).toHaveLength(36);
  });
});
