"use client";

import { useQuery } from "@tanstack/react-query";
import { useContext } from "react";
import { PowerSyncContext } from "@hotel-erp/powersync-schema";
import type { Room } from "@hotel-erp/domain-types";

/**
 * Reads the room list. In (terminal) routes this comes from the
 * local PowerSync SQLite. In (backoffice) routes this would use
 * TanStack Query against the API.
 *
 * The repository pattern (Volume 3 §10.2) means the consumer never
 * sees the implementation — only the hook signature.
 */
interface PowerSyncDbLike {
  getAll<T>(sql: string, params?: unknown[]): Promise<T[]>;
}

export function useRooms(filter?: { status?: string; floor?: number }) {
  const db = useContext(PowerSyncContext) as PowerSyncDbLike | null;

  return useQuery<Room[]>({
    queryKey: ["rooms", filter],
    queryFn: async () => {
      if (! db) return [];

      let sql = "SELECT * FROM rooms WHERE deleted_at IS NULL";
      const params: unknown[] = [];

      if (filter?.status) {
        sql += " AND status = ?";
        params.push(filter.status);
      }
      if (filter?.floor !== undefined) {
        sql += " AND floor = ?";
        params.push(filter.floor);
      }

      sql += " ORDER BY number ASC";

      const result = await db.getAll<Room>(sql, params);
      return result;
    },
    enabled: !! db,
  });
}
