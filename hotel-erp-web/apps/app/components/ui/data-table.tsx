"use client";

import * as React from "react";
import { ChevronUp, ChevronDown, ChevronsUpDown, Search } from "lucide-react";
import { cn } from "@/lib/utils";
import { Input } from "./input";
import { EmptyState } from "./empty-state";
import { Skeleton } from "./skeleton";

/**
 * DataTable — typed, accessible, generic table primitive.
 *
 * Designed for the long lists in the back-office (rooms,
 * reservations, payments, audit events…). Built to be:
 *   - Typed end-to-end: the row shape is inferred from `columns`.
 *   - Sortable: pass `enableSorting` on a column and the table wires
 *     up the column header + click handler + sort indicator.
 *   - Filterable: a single text filter input (`filterable` prop).
 *   - Paginated client-side: pass `pageSize` to chunk the rows.
 *
 * For server-side pagination / sorting, the caller is expected to
 * fetch with the right params and pass the resulting rows in. The
 * `DataTable` does not own the data layer.
 *
 * Empty / loading / error states are delegated to slot props so
 * callers can show their own skeletons or empty states.
 */

export interface DataTableColumn<T> {
  /** Unique column id (used for sort + key). */
  id: string;
  /** Header text or node. */
  header: React.ReactNode;
  /** Cell renderer. */
  cell: (row: T, rowIndex: number) => React.ReactNode;
  /** When set, the column is sortable by this key. */
  sortKey?: keyof T & string;
  /** Tailwind width class (e.g. "w-32", "w-1/3"). */
  widthClass?: string;
  /** Right-align numeric cells by default. */
  align?: "left" | "right" | "center";
  /** Optional CSS class on the th and td. */
  className?: string;
}

export interface DataTableProps<T> {
  columns: DataTableColumn<T>[];
  rows: T[];
  /** Stable React key for each row. */
  rowKey: (row: T) => string;
  /** Show a single text input that filters rows by the predicate. */
  filterable?: boolean;
  filterPlaceholder?: string;
  /** Initial sort (id + direction). */
  initialSort?: { columnId: string; direction: "asc" | "desc" };
  /** Page size; if set, paging controls are shown. */
  pageSize?: number;
  /** Optional row click handler. */
  onRowClick?: (row: T) => void;
  /** Optional node rendered in the top-right (e.g. a "New" button). */
  toolbar?: React.ReactNode;
  /** Loading / empty / error slot. */
  loading?: boolean;
  emptyTitle?: string;
  emptyDescription?: string;
  emptyAction?: React.ReactNode;
  className?: string;
}

const ALIGN_CLASSES: Record<NonNullable<DataTableColumn<unknown>["align"]>, string> = {
  left: "text-left",
  right: "text-right",
  center: "text-center",
};

export function DataTable<T>(props: DataTableProps<T>) {
  const {
    columns,
    rows,
    rowKey,
    filterable,
    filterPlaceholder,
    initialSort,
    pageSize,
    onRowClick,
    toolbar,
    loading,
    emptyTitle = "Aucun résultat",
    emptyDescription,
    emptyAction,
    className,
  } = props;

  const [filter, setFilter] = React.useState("");
  const [sort, setSort] = React.useState<{ columnId: string; direction: "asc" | "desc" } | null>(
    initialSort ?? null,
  );
  const [page, setPage] = React.useState(1);

  // Filter
  const filtered = React.useMemo(() => {
    if (!filterable || !filter.trim()) return rows;
    const needle = filter.toLowerCase();
    return rows.filter((row) =>
      columns.some((c) => {
        const v = (row as Record<string, unknown>)[c.id];
        if (v == null) return false;
        return String(v).toLowerCase().includes(needle);
      }),
    );
  }, [rows, filter, filter, columns, filterable]);

  // Sort
  const sorted = React.useMemo(() => {
    if (!sort) return filtered;
    const col = columns.find((c) => c.id === sort.columnId);
    if (!col?.sortKey) return filtered;
    const key = col.sortKey;
    const dir = sort.direction === "asc" ? 1 : -1;
    return [...filtered].sort((a, b) => {
      const av = a[key];
      const bv = b[key];
      if (av == null && bv == null) return 0;
      if (av == null) return -1 * dir;
      if (bv == null) return 1 * dir;
      if (typeof av === "number" && typeof bv === "number") return (av - bv) * dir;
      return String(av).localeCompare(String(bv)) * dir;
    });
  }, [filtered, sort, columns]);

  // Paginate
  const paginated = React.useMemo(() => {
    if (!pageSize) return sorted;
    const start = (page - 1) * pageSize;
    return sorted.slice(start, start + pageSize);
  }, [sorted, page, pageSize]);

  const totalPages = pageSize ? Math.max(1, Math.ceil(sorted.length / pageSize)) : 1;

  const toggleSort = (columnId: string) => {
    setSort((current) => {
      if (!current || current.columnId !== columnId) return { columnId, direction: "asc" };
      if (current.direction === "asc") return { columnId, direction: "desc" };
      return null;
    });
  };

  const SortIcon = ({ columnId }: { columnId: string }) => {
    if (sort?.columnId !== columnId) return <ChevronsUpDown className="ml-1 h-3 w-3 opacity-40" aria-hidden />;
    return sort.direction === "asc" ? (
      <ChevronUp className="ml-1 h-3 w-3" aria-hidden />
    ) : (
      <ChevronDown className="ml-1 h-3 w-3" aria-hidden />
    );
  };

  return (
    <div className={cn("space-y-3", className)}>
      {(filterable || toolbar) && (
        <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
          {filterable && (
            <div className="relative w-full sm:max-w-xs">
              <Search
                className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2"
                style={{ color: "var(--color-ink-3)" }}
                aria-hidden
              />
              <Input
                value={filter}
                onChange={(e) => {
                  setFilter(e.target.value);
                  setPage(1);
                }}
                placeholder={filterPlaceholder ?? "Filtrer…"}
                className="pl-9"
                aria-label={filterPlaceholder ?? "Filter rows"}
              />
            </div>
          )}
          {toolbar && <div className="flex flex-wrap items-center gap-2">{toolbar}</div>}
        </div>
      )}

      <div
        className="overflow-hidden rounded-lg border"
        style={{ borderColor: "var(--color-border)" }}
      >
        <div className="overflow-x-auto">
          <table className="w-full border-collapse text-sm">
            <thead>
              <tr
                className="border-b"
                style={{ borderColor: "var(--color-border)", backgroundColor: "var(--color-surface-2)" }}
              >
                {columns.map((c) => {
                  const sortable = !!c.sortKey;
                  return (
                    <th
                      key={c.id}
                      scope="col"
                      className={cn(
                        "px-4 py-2.5 text-xs font-semibold uppercase tracking-wider",
                        c.widthClass,
                        ALIGN_CLASSES[c.align ?? "left"],
                        c.className,
                        sortable && "cursor-pointer select-none hover:bg-[var(--color-surface)]",
                      )}
                      style={{ color: "var(--color-ink-2)" }}
                      onClick={sortable ? () => toggleSort(c.id) : undefined}
                      aria-sort={
                        sort?.columnId === c.id
                          ? sort.direction === "asc"
                            ? "ascending"
                            : "descending"
                          : sortable
                            ? "none"
                            : undefined
                      }
                    >
                      <span className="inline-flex items-center">
                        {c.header}
                        {sortable && <SortIcon columnId={c.id} />}
                      </span>
                    </th>
                  );
                })}
              </tr>
            </thead>
            <tbody>
              {loading ? (
                Array.from({ length: 5 }, (_, i) => (
                  <tr
                    key={`sk-${i}`}
                    className="border-b last:border-b-0"
                    style={{ borderColor: "var(--color-border)" }}
                  >
                    {columns.map((c) => (
                      <td key={c.id} className="px-4 py-3">
                        <Skeleton height={14} width="80%" />
                      </td>
                    ))}
                  </tr>
                ))
              ) : paginated.length === 0 ? (
                <tr>
                  <td colSpan={columns.length} className="px-4 py-8">
                    <EmptyState title={emptyTitle} description={emptyDescription} action={emptyAction} />
                  </td>
                </tr>
              ) : (
                paginated.map((row, rowIndex) => (
                  <tr
                    key={rowKey(row)}
                    className={cn(
                      "border-b last:border-b-0 transition-colors",
                      onRowClick && "cursor-pointer hover:bg-[var(--color-surface-2)]",
                    )}
                    style={{ borderColor: "var(--color-border)" }}
                    onClick={onRowClick ? () => onRowClick(row) : undefined}
                  >
                    {columns.map((c) => (
                      <td
                        key={c.id}
                        className={cn(
                          "px-4 py-3 align-middle",
                          ALIGN_CLASSES[c.align ?? "left"],
                          c.className,
                        )}
                        style={{ color: "var(--color-ink)" }}
                      >
                        {c.cell(row, rowIndex)}
                      </td>
                    ))}
                  </tr>
                ))
              )}
            </tbody>
          </table>
        </div>
      </div>

      {pageSize && sorted.length > pageSize && (
        <div className="flex items-center justify-between text-xs" style={{ color: "var(--color-ink-3)" }}>
          <span>
            Page {page} / {totalPages} · {sorted.length} résultat{sorted.length > 1 ? "s" : ""}
          </span>
          <div className="flex gap-1">
            <button
              type="button"
              onClick={() => setPage((p) => Math.max(1, p - 1))}
              disabled={page === 1}
              className="rounded-md border px-2 py-1 disabled:opacity-40"
              style={{ borderColor: "var(--color-border)" }}
            >
              Précédent
            </button>
            <button
              type="button"
              onClick={() => setPage((p) => Math.min(totalPages, p + 1))}
              disabled={page === totalPages}
              className="rounded-md border px-2 py-1 disabled:opacity-40"
              style={{ borderColor: "var(--color-border)" }}
            >
              Suivant
            </button>
          </div>
        </div>
      )}
    </div>
  );
}
