"use client";

import * as React from "react";
import { cn } from "@hotel-erp/utils";

/**
 * DataTable — enterprise-grade table.
 *
 *   <DataTable
 *     columns={[
 *       { key: "name", header: "Nom", cell: (row) => row.name },
 *       { key: "status", header: "Statut", cell: (row) => <Badge>...</Badge> },
 *     ]}
 *     rows={items}
 *     onRowClick={(row) => ...}
 *   />
 */
export interface Column<T> {
  key: string;
  header: string;
  align?: "left" | "right" | "center";
  width?: string;
  cell: (row: T) => React.ReactNode;
}

export interface DataTableProps<T> {
  columns: Column<T>[];
  rows: T[];
  onRowClick?: (row: T) => void;
  rowKey: (row: T) => string;
  emptyState?: React.ReactNode;
  className?: string;
}

const ALIGN = {
  left: "text-left",
  right: "text-right",
  center: "text-center",
} as const;

export function DataTable<T>({
  columns,
  rows,
  rowKey,
  onRowClick,
  emptyState,
  className,
}: DataTableProps<T>) {
  return (
    <div className={cn("overflow-hidden rounded-card border border-line bg-paper-raised shadow-card", className)}>
      <div className="overflow-x-auto">
        <table className="w-full border-collapse">
          <thead>
            <tr className="border-b border-ink-100 bg-canvas-subtle/40">
              {columns.map((c) => (
                <th
                  key={c.key}
                  scope="col"
                  className={cn(
                    "px-6 py-3.5 text-xs font-medium uppercase tracking-[0.1em] text-ink-500",
                    ALIGN[c.align ?? "left"],
                  )}
                  style={c.width ? { width: c.width } : undefined}
                >
                  {c.header}
                </th>
              ))}
            </tr>
          </thead>
          <tbody className="divide-y divide-ink-100">
            {rows.length === 0 ? (
              <tr>
                <td colSpan={columns.length} className="px-6 py-16 text-center">
                  {emptyState ?? (
                    <p className="text-sm italic text-ink-400">Aucun résultat.</p>
                  )}
                </td>
              </tr>
            ) : (
              rows.map((row) => (
                <tr
                  key={rowKey(row)}
                  onClick={onRowClick ? () => onRowClick(row) : undefined}
                  className={cn(
                    "transition-colors duration-150",
                    onRowClick && "cursor-pointer hover:bg-canvas-subtle/60",
                  )}
                >
                  {columns.map((c) => (
                    <td
                      key={c.key}
                      className={cn(
                        "px-6 py-4 text-sm text-ink-700",
                        ALIGN[c.align ?? "left"],
                      )}
                    >
                      {c.cell(row)}
                    </td>
                  ))}
                </tr>
              ))
            )}
          </tbody>
        </table>
      </div>
    </div>
  );
}
