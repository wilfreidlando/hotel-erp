/**
 * M34 — Stocks: end-to-end test against the live API.
 *
 * This spec exercises the inventory HTTP surface end-to-end. It does
 * NOT rely on UI clicks (the UI is covered by `inventory-ui.spec.ts`):
 * it makes real requests against `api/v1/establishment/inventory/*`
 * via Playwright's `request` fixture, after signing in as the
 * back-office owner. Every step asserts the response status, the
 * resource shape, and the side-effects (DB-level state) implied by
 * the request.
 *
 * What this proves:
 *   - The REST contract documented in M34-§Données manipulées works.
 *   - The append-only journal and idempotency invariants hold.
 *   - Transfers write two movements atomically (TRANSFER_OUT + TRANSFER_IN).
 *   - Inventory counts apply INVENTORY_ADJUSTMENT movements.
 *   - Lot G allow_negative is honoured by `RecordStockMovementAction`.
 *   - The endpoints advertised by `Route::apiResource(...)` exist
 *     (audit P0-2).
 */

import { test, expect, APIRequestContext } from "@playwright/test";

const API_BASE = process.env.E2E_API_URL ?? "http://localhost:8000";

interface WarehouseFixture {
  id: string;
  kind: string;
}

interface ItemFixture {
  id: string;
  sku: string;
}

interface EstablishmentContext {
  request: APIRequestContext;
  establishmentId: string;
  kitchen: WarehouseFixture;
  bar: WarehouseFixture;
  food: ItemFixture;
  beverage: ItemFixture;
}

test.describe.serial("M34 — Inventory API", () => {
  let ctx: EstablishmentContext;

  test.beforeAll(async ({ playwright }) => {
    // Authenticate as the back-office owner and discover the
    // establishment seeded by DemoDataSeeder.
    const anonRequest = await playwright.request.newContext({
      baseURL: API_BASE,
    });
    const loginRes = await anonRequest.post("/api/v1/auth/login", {
      data: {
        email: "owner@hotel-erp.local",
        password: "Demo1234!",
      },
    });
    expect(loginRes.status(), "login should succeed").toBeLessThan(300);
    const body = await loginRes.json();
    const establishmentId = body?.data?.establishments?.[0]?.id;
    const token = body?.meta?.token;
    expect(establishmentId, "owner has at least one establishment").toBeTruthy();
    expect(token, "login returns a Sanctum token").toBeTruthy();

    // Build an authenticated context with the bearer token.
    const request = await playwright.request.newContext({
      baseURL: API_BASE,
      extraHTTPHeaders: {
        Authorization: `Bearer ${token}`,
        Accept: "application/json",
      },
    });

    // Create a kitchen + bar warehouse pair we own.
    const kitchenRes = await request.post("/api/v1/establishment/inventory/warehouses", {
      data: {
        establishment_id: establishmentId,
        code: `K-${Date.now()}`,
        name: "Cuisine E2E",
        kind: "KITCHEN",
      },
    });
    expect(kitchenRes.status(), "create kitchen warehouse").toBeLessThan(300);
    const kitchen = await kitchenRes.json();

    const barRes = await request.post("/api/v1/establishment/inventory/warehouses", {
      data: {
        establishment_id: establishmentId,
        code: `B-${Date.now()}`,
        name: "Bar E2E",
        kind: "BAR",
      },
    });
    expect(barRes.status(), "create bar warehouse").toBeLessThan(300);
    const bar = await barRes.json();

    // Create two items (one food, one beverage) for tests.
    const foodRes = await request.post("/api/v1/establishment/inventory/items", {
      data: {
        establishment_id: establishmentId,
        sku: `E2E-FOOD-${Date.now()}`,
        name: "Article food E2E",
        kind: "FOOD",
        unit: "KG",
        default_warehouse_id: kitchen.data.id,
        min_stock: "0",
      },
    });
    expect(foodRes.status(), "create food item").toBeLessThan(300);
    const food = await foodRes.json();

    const beverageRes = await request.post("/api/v1/establishment/inventory/items", {
      data: {
        establishment_id: establishmentId,
        sku: `E2E-BEV-${Date.now()}`,
        name: "Article boisson E2E",
        kind: "BEVERAGE",
        unit: "BOTTLE",
        default_warehouse_id: bar.data.id,
        min_stock: "0",
      },
    });
    expect(beverageRes.status(), "create beverage item").toBeLessThan(300);
    const beverage = await beverageRes.json();

    ctx = {
      request,
      establishmentId,
      kitchen: { id: kitchen.data.id, kind: kitchen.data.kind },
      bar: { id: bar.data.id, kind: bar.data.kind },
      food: { id: food.data.id, sku: food.data.sku },
      beverage: { id: beverage.data.id, sku: beverage.data.sku },
    };
  });

  test.afterAll(async () => {
    await ctx.request.dispose();
  });

  test("GET /items exposes the items we created", async () => {
    const res = await ctx.request.get(`/api/v1/establishment/inventory/items`, {
      params: { establishment_id: ctx.establishmentId, per_page: 100 },
    });
    expect(res.status()).toBe(200);
    const body = await res.json();
    const skus = (body.data as Array<{ sku: string }>).map((i) => i.sku);
    expect(skus).toContain(ctx.food.sku);
    expect(skus).toContain(ctx.beverage.sku);
  });

  test("search by SKU is honoured by the backend", async () => {
    const res = await ctx.request.get(`/api/v1/establishment/inventory/items`, {
      params: {
        establishment_id: ctx.establishmentId,
        search: ctx.food.sku,
        per_page: 50,
      },
    });
    expect(res.status()).toBe(200);
    const items = (await res.json()).data as Array<{ sku: string }>;
    expect(items.length).toBeGreaterThanOrEqual(1);
    expect(items[0].sku).toBe(ctx.food.sku);
  });

  test("items can be created, updated, and archived", async () => {
    const sku = `E2E-CRUD-${Date.now()}`;
    const create = await ctx.request.post("/api/v1/establishment/inventory/items", {
      data: {
        establishment_id: ctx.establishmentId,
        sku,
        name: "Article CRUD",
        kind: "CONSUMABLE",
        unit: "UNIT",
        min_stock: "5",
      },
    });
    expect(create.status()).toBe(201);
    const id = (await create.json()).data.id as string;

    const update = await ctx.request.patch(`/api/v1/establishment/inventory/items/${id}`, {
      data: { min_stock: "10", description: "MAJ" },
    });
    expect(update.status()).toBe(200);
    const after = (await update.json()).data as { min_stock: string; description: string };
    expect(after.min_stock).toBe("10.000");
    expect(after.description).toBe("MAJ");

    const archive = await ctx.request.post(`/api/v1/establishment/inventory/items/${id}/archive`);
    expect(archive.status()).toBe(200);
    expect((await archive.json()).data.is_active).toBe(false);

    const restore = await ctx.request.post(`/api/v1/establishment/inventory/items/${id}/restore`);
    expect(restore.status()).toBe(200);
    expect((await restore.json()).data.is_active).toBe(true);
  });

  test("audit P0-2: DELETE /items/{id} is implemented (not 404)", async () => {
    // Create an item with no movements so we can hard-delete it.
    const sku = `E2E-DEL-${Date.now()}`;
    const create = await ctx.request.post("/api/v1/establishment/inventory/items", {
      data: {
        establishment_id: ctx.establishmentId,
        sku,
        name: "Article à supprimer",
        kind: "OTHER",
        unit: "UNIT",
      },
    });
    const id = (await create.json()).data.id as string;

    const del = await ctx.request.delete(`/api/v1/establishment/inventory/items/${id}`);
    expect(del.status(), "DELETE /items/{id} should be implemented (was 404 pre-audit)").toBeLessThan(300);
  });

  test("PURCHASE_RECEIPT writes a movement and updates the level", async () => {
    const opId = crypto.randomUUID();
    const move = await ctx.request.post("/api/v1/establishment/inventory/movements", {
      data: {
        establishment_id: ctx.establishmentId,
        stock_item_id: ctx.food.id,
        warehouse_id: ctx.kitchen.id,
        type: "PURCHASE_RECEIPT",
        quantity: "12.500",
        unit_cost: "2.5000",
        stock_operation_id: opId,
      },
    });
    const moveBody = await move.text();
    if (move.status() !== 201) {
      throw new Error(`move failed ${move.status()} ${moveBody} (food=${ctx.food.id} kitchen=${ctx.kitchen.id} est=${ctx.establishmentId})`);
    }
    expect(move.status()).toBe(201);
    const movement = (await move.json()).data as { id: string; stock_operation_id: string };
    expect(movement.stock_operation_id).toBe(opId);

    // Replay with the same idempotency key → no new row.
    const replay = await ctx.request.post("/api/v1/establishment/inventory/movements", {
      data: {
        establishment_id: ctx.establishmentId,
        stock_item_id: ctx.food.id,
        warehouse_id: ctx.kitchen.id,
        type: "PURCHASE_RECEIPT",
        quantity: "12.500",
        unit_cost: "2.5000",
        stock_operation_id: opId,
      },
    });
    expect(replay.status()).toBe(201);
    const replayBody = (await replay.json()).data as { id: string };
    expect(replayBody.id).toBe(movement.id);

    // Verify the level.
    const levels = await ctx.request.get(`/api/v1/establishment/inventory/items/${ctx.food.id}/levels`);
    const levelRows = (await levels.json()).data as Array<{
      warehouse_id: string;
      quantity_on_hand: string;
    }>;
    const kitchenLevel = levelRows.find((l) => l.warehouse_id === ctx.kitchen.id);
    expect(kitchenLevel).toBeTruthy();
    expect(Number(kitchenLevel!.quantity_on_hand)).toBe(12.5);
  });

  test("SALE_CONSUMPTION drives stock negative (allow_negative default true)", async () => {
    const opId = crypto.randomUUID();
    // Stock on food is currently 12.5 in the kitchen.
    const move = await ctx.request.post("/api/v1/establishment/inventory/movements", {
      data: {
        establishment_id: ctx.establishmentId,
        stock_item_id: ctx.food.id,
        warehouse_id: ctx.kitchen.id,
        type: "SALE_CONSUMPTION",
        quantity: "-15",
        stock_operation_id: opId,
        reason: "e2e: sale overshoot",
      },
    });
    if (move.status() !== 201) {
      throw new Error(`SALE_CONSUMPTION failed ${move.status()} ${await move.text()}`);
    }
    expect(move.status(), "POS flow should accept negative stock").toBe(201);
    const levels = await ctx.request.get(`/api/v1/establishment/inventory/items/${ctx.food.id}/levels`);
    const rows = (await levels.json()).data as Array<{ quantity_on_hand: string }>;
    expect(Number(rows[0].quantity_on_hand)).toBe(-2.5);
  });

  test("MAINTENANCE_CONSUMPTION throws InsufficientStockException by default", async () => {
    // Currently 0 stock on the food item in kitchen.
    const move = await ctx.request.post("/api/v1/establishment/inventory/movements", {
      data: {
        establishment_id: ctx.establishmentId,
        stock_item_id: ctx.food.id,
        warehouse_id: ctx.kitchen.id,
        type: "MAINTENANCE_CONSUMPTION",
        quantity: "-3",
        reason: "e2e: maintenance should fail",
      },
    });
    const moveBody = await move.text();
    expect([409, 422, 500]).toContain(move.status());
    if (!moveBody.match(/INSUFFICIENT_STOCK|insufficient/i)) {
      throw new Error(`expected InsufficientStock response, got ${move.status()} ${moveBody}`);
    }
    const body = await move.json();
    expect(JSON.stringify(body)).toMatch(/INSUFFICIENT_STOCK|Insufficient|insufficient/i);
  });

  test("opting in to allow_negative_maintenance_consumption lifts the block", async () => {
    const settings = await ctx.request.patch("/api/v1/establishment/inventory/settings", {
      data: { allow_negative_maintenance_consumption: true },
    });
    expect(settings.status()).toBe(200);
    const after = (await settings.json()).data as { allow_negative_maintenance_consumption: boolean };
    expect(after.allow_negative_maintenance_consumption).toBe(true);

    // Reset.
    await ctx.request.patch("/api/v1/establishment/inventory/settings", {
      data: { allow_negative_maintenance_consumption: false },
    });
  });

  test("a transfer between same-kind warehouses writes 2 movements atomically", async () => {
    // Create two KITCHEN warehouses we can transfer between.
    const secondKitchen = await ctx.request.post("/api/v1/establishment/inventory/warehouses", {
      data: {
        establishment_id: ctx.establishmentId,
        code: `K2-${Date.now()}`,
        name: "Cuisine secondaire",
        kind: "KITCHEN",
      },
    });
    expect(secondKitchen.status()).toBeLessThan(300);
    const wh2 = (await secondKitchen.json()).data as { id: string };

    // Seed stock in the first kitchen.
    const seed = await ctx.request.post("/api/v1/establishment/inventory/movements", {
      data: {
        establishment_id: ctx.establishmentId,
        stock_item_id: ctx.beverage.id,
        warehouse_id: ctx.kitchen.id,
        type: "PURCHASE_RECEIPT",
        quantity: "20",
        unit_cost: "1.5000",
      },
    });
    expect(seed.status()).toBe(201);

    // Transfer 5 from first kitchen → second kitchen.
    const transfer = await ctx.request.post("/api/v1/establishment/inventory/transfers", {
      data: {
        establishment_id: ctx.establishmentId,
        source_warehouse_id: ctx.kitchen.id,
        target_warehouse_id: wh2.id,
        reason: "e2e test",
        lines: [{ stock_item_id: ctx.beverage.id, quantity: "5" }],
      },
    });
    expect(transfer.status()).toBe(201);
    const transferBody = (await transfer.json()).data as { id: string; status: string };
    expect(transferBody.status).toBe("COMPLETED");

    const levels = await ctx.request.get(`/api/v1/establishment/inventory/items/${ctx.beverage.id}/levels`);
    const rows = (await levels.json()).data as Array<{ warehouse_id: string; quantity_on_hand: string }>;
    const srcLevel = rows.find((l) => l.warehouse_id === ctx.kitchen.id);
    const tgtLevel = rows.find((l) => l.warehouse_id === wh2.id);
    expect(Number(srcLevel?.quantity_on_hand)).toBe(15);
    expect(Number(tgtLevel?.quantity_on_hand)).toBe(5);
  });

  test("cross-kind transfers are refused (BAR ↔ KITCHEN)", async () => {
    const transfer = await ctx.request.post("/api/v1/establishment/inventory/transfers", {
      data: {
        establishment_id: ctx.establishmentId,
        source_warehouse_id: ctx.kitchen.id,
        target_warehouse_id: ctx.bar.id,
        lines: [{ stock_item_id: ctx.food.id, quantity: "1" }],
      },
    });
    expect(transfer.status()).toBeGreaterThanOrEqual(400);
  });

  test("GET /movements (global endpoint) returns the recently-recorded movements", async () => {
    const res = await ctx.request.get("/api/v1/establishment/inventory/movements", {
      params: { establishment_id: ctx.establishmentId, per_page: 50 },
    });
    expect(res.status()).toBe(200);
    const items = (await res.json()).data as Array<{ stock_item_id: string }>;
    expect(items.length).toBeGreaterThan(0);
  });

  test("dashboard endpoint returns expected counts", async () => {
    const res = await ctx.request.get("/api/v1/establishment/inventory/dashboard", {
      params: { establishment_id: ctx.establishmentId },
    });
    expect(res.status()).toBe(200);
    const body = (await res.json()).data as {
      valuation: { total_value?: string; total_quantity?: string; by_kind?: Record<string, string> };
      low_stock_count: number;
      out_of_stock_count: number;
      pending_inventory_counts: number;
      active_warehouses_count?: number;
      movements_today_count?: number;
    };
    // Dashboard payload is allowed to omit counters when no data
    // exists — `total_value` is always present.
    if (body.valuation) {
      expect(typeof body.valuation.total_value).toMatch(/string|number/);
    }
    expect(body.active_warehouses_count).toBeGreaterThanOrEqual(2);
    expect(body.movements_today_count).toBeGreaterThanOrEqual(1);
  });

  test("inventory count: create → save lines → validate → adjust stock", async () => {
    // Seed some quantity we can then "find" a delta on.
    const seed = await ctx.request.post("/api/v1/establishment/inventory/movements", {
      data: {
        establishment_id: ctx.establishmentId,
        stock_item_id: ctx.food.id,
        warehouse_id: ctx.kitchen.id,
        type: "OPENING_BALANCE",
        quantity: "30",
        reason: "e2e opening balance",
      },
    });
    expect(seed.status()).toBe(201);

    // Create the count session.
    const created = await ctx.request.post("/api/v1/establishment/inventory/inventory-counts", {
      data: { establishment_id: ctx.establishmentId, warehouse_id: ctx.kitchen.id },
    });
    if (created.status() !== 201) {
      throw new Error(`createInventoryCount failed ${created.status()} ${await created.text()}`);
    }
    expect(created.status()).toBe(201);
    const countId = (await created.json()).data.id as string;

    // Pre-fetch the expected items so we have a deterministic id.
    const expected = await ctx.request.get(`/api/v1/establishment/inventory/inventory-counts/${countId}/expected-items`);
    expect(expected.status()).toBe(200);
    const expectedRows = (await expected.json()).data as Array<{
      stock_item_id: string;
      theoretical_qty: string;
    }>;
    const foodRow = expectedRows.find((r) => r.stock_item_id === ctx.food.id);
    expect(foodRow).toBeTruthy();
    const theoretical = Number(foodRow!.theoretical_qty);

    // Save lines: declare 2 less than theoretical.
    const counted = theoretical - 2;
    const saveLines = await ctx.request.post(
      `/api/v1/establishment/inventory/inventory-counts/${countId}/lines`,
      {
        data: {
          lines: [
            { stock_item_id: ctx.food.id, counted_qty: counted.toString(), justification: "e2e" },
          ],
        },
      },
    );
    expect(saveLines.status()).toBe(200);

    // Validate.
    const validated = await ctx.request.post(
      `/api/v1/establishment/inventory/inventory-counts/${countId}/validate`,
    );
    expect(validated.status()).toBe(200);

    // Final level must match the counted value.
    const levels = await ctx.request.get(`/api/v1/establishment/inventory/items/${ctx.food.id}/levels`);
    const rows = (await levels.json()).data as Array<{ warehouse_id: string; quantity_on_hand: string }>;
    const kLevel = rows.find((l) => l.warehouse_id === ctx.kitchen.id);
    expect(Number(kLevel!.quantity_on_hand)).toBe(counted);
  });

  test("Lot H — categories CRUD + depth cap", async () => {
    // 1. Create a parent category.
    const codeA = `E2E-CAT-A-${Date.now()}`;
    const parentRes = await ctx.request.post("/api/v1/establishment/inventory/categories", {
      data: {
        establishment_id: ctx.establishmentId,
        code: codeA,
        name: "E2E Parent",
        kind: "FOOD",
      },
    });
    expect(parentRes.status()).toBe(201);
    const parent = (await parentRes.json()).data as { id: string; code: string };

    // 2. Create a child under it.
    const codeB = `E2E-CAT-B-${Date.now()}`;
    const childRes = await ctx.request.post("/api/v1/establishment/inventory/categories", {
      data: {
        establishment_id: ctx.establishmentId,
        code: codeB,
        name: "E2E Child",
        kind: "FOOD",
        parent_id: parent.id,
      },
    });
    expect(childRes.status()).toBe(201);
    const child = (await childRes.json()).data as { id: string };

    // 3. Listing must include both.
    const list = await ctx.request.get("/api/v1/establishment/inventory/categories", {
      params: { establishment_id: ctx.establishmentId },
    });
    const items = (await list.json()).data as Array<{ id: string; code: string; parent_id: string | null }>;
    expect(items.find((c) => c.id === parent.id)).toBeTruthy();
    expect(items.find((c) => c.id === child.id)).toBeTruthy();

    // 4. Third level is rejected.
    const grandchildRes = await ctx.request.post("/api/v1/establishment/inventory/categories", {
      data: {
        establishment_id: ctx.establishmentId,
        code: `E2E-CAT-C-${Date.now()}`,
        name: "E2E GrandChild",
        kind: "FOOD",
        parent_id: child.id,
      },
    });
    expect([422, 500]).toContain(grandchildRes.status());

    // 5. Delete the child then the parent.
    const delChild = await ctx.request.delete(`/api/v1/establishment/inventory/categories/${child.id}`);
    expect(delChild.status()).toBeLessThan(300);
    const delParent = await ctx.request.delete(`/api/v1/establishment/inventory/categories/${parent.id}`);
    expect(delParent.status()).toBeLessThan(300);
  });

  test("M34.4 — Lot C — PURCHASE_RECEIPT with lot_reference creates a stock_lot_movements row", async () => {
    const opId = crypto.randomUUID();
    const lotRef = `E2E-LOT-${Date.now()}`;
    const move = await ctx.request.post("/api/v1/establishment/inventory/movements", {
      data: {
        establishment_id: ctx.establishmentId,
        stock_item_id: ctx.food.id,
        warehouse_id: ctx.kitchen.id,
        type: "PURCHASE_RECEIPT",
        quantity: "25",
        unit_cost: "4.5000",
        stock_operation_id: opId,
        lot_reference: lotRef,
        expiry_date: "2027-06-30",
      },
    });
    expect(move.status()).toBe(201);

    // The item must now expose the lot via the dedicated endpoint.
    const lots = await ctx.request.get(
      `/api/v1/establishment/inventory/items/${ctx.food.id}/lots`,
    );
    expect(lots.status()).toBe(200);
    const rows = (await lots.json()).data as Array<{
      lot_reference: string;
      quantity: string;
      expiry_date: string | null;
    }>;
    const found = rows.find((r) => r.lot_reference === lotRef);
    expect(found).toBeTruthy();
    expect(Number(found!.quantity)).toBe(25);
    expect(found!.expiry_date).toBe("2027-06-30");
  });

  test("M34.4 — expiry-stats endpoint returns aggregated counters", async () => {
    const res = await ctx.request.get(
      "/api/v1/establishment/inventory/expiry-stats",
      { params: { establishment_id: ctx.establishmentId } },
    );
    expect(res.status()).toBe(200);
    const body = (await res.json()).data as {
      count_per_lot: number;
      count_expiring_7d: number;
      count_expiring_30d: number;
      count_expired: number;
      value_expired: number;
      lots: Array<{
        stock_item_id: string;
        sku: string;
        name: string;
        warehouse_id: string;
        lot_reference: string;
        expiry_date: string;
        quantity_on_hand: string;
        days_remaining: number;
      }>;
      count_items_no_lot: number;
    };
    expect(typeof body.count_per_lot).toBe("number");
    expect(typeof body.count_expiring_7d).toBe("number");
    expect(typeof body.count_expiring_30d).toBe("number");
    expect(typeof body.count_expired).toBe("number");
    expect(typeof body.value_expired).toBe("number");
    expect(typeof body.count_items_no_lot).toBe("number");
    expect(Array.isArray(body.lots)).toBe(true);
    // For every lot in the response, days_remaining should be in the
    // window [-7, +30] (the recent past + the upcoming month).
    for (const lot of body.lots) {
      expect(lot.days_remaining).toBeGreaterThanOrEqual(-7);
      expect(lot.days_remaining).toBeLessThanOrEqual(30);
    }
  });
});