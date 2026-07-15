import { describe, it, expect } from "vitest";
import { schema } from "./index";

/**
 * Smoke tests for the PowerSync schema.
 *
 * We don't need to assert the SDK's internal representation of a
 * Table — just the public surface (the 5 expected tables are
 * declared, the `lamport_seq` column we rely on for LWW is present
 * on the rooms table). Anything beyond that is the SDK's contract,
 * not ours.
 */
describe("PowerSync schema", () => {
  it("defines the 5 expected tables", () => {
    // The schema is a Record<tableName, Table>. Iterate it to assert
    // membership without coupling to internal accessors.
    const tables = Object.keys(schema);
    expect(tables).toEqual(
      expect.arrayContaining([
        "rooms",
        "room_categories",
        "maintenance_tickets",
        "rate_plans",
        "establishments",
      ]),
    );
  });

  it("rooms table has a lamport_seq column for LWW conflict resolution", () => {
    const roomsTable = (schema as unknown as Record<string, { columns: Array<{ name: string }> }>).rooms;
    const columnNames = roomsTable.columns.map((c) => c.name);
    expect(columnNames).toContain("lamport_seq");
  });
});
