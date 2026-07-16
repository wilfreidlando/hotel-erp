import { PowerSyncDatabase } from "@powersync/web";
import { offlineSchema } from "./schema";

export interface CreateDatabaseOptions {
  dbFilename?: string;
}

export function createPowerSyncDatabase(
  options: CreateDatabaseOptions = {},
): PowerSyncDatabase {
  return new PowerSyncDatabase({
    schema: offlineSchema,
    database: { dbFilename: options.dbFilename ?? "hotel-erp.db" },
  });
}
