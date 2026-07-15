import type { Meta, StoryObj } from "@storybook/react";
import { Badge } from "./badge";
import { DataTable, type DataTableColumn } from "./data-table";

interface DemoRow {
  id: string;
  number: number;
  category: string;
  status: "vacant_clean" | "vacant_dirty" | "occupied_clean" | "occupied_dirty" | "blocked";
  floor: number;
  price: number;
  lastCleanedAt: string;
}

const STATUS_LABEL: Record<DemoRow["status"], string> = {
  vacant_clean: "Vacant · Propre",
  vacant_dirty: "Vacant · Sale",
  occupied_clean: "Occupé · Propre",
  occupied_dirty: "Occupé · Sale",
  blocked: "Bloqué",
};

const STATUS_VARIANT: Record<DemoRow["status"], "success" | "warning" | "info" | "danger" | "neutral"> = {
  vacant_clean: "success",
  vacant_dirty: "warning",
  occupied_clean: "info",
  occupied_dirty: "danger",
  blocked: "neutral",
};

const SAMPLE_ROWS: DemoRow[] = [
  { id: "1", number: 101, category: "Standard", status: "vacant_clean", floor: 1, price: 120, lastCleanedAt: "2026-07-15T08:30:00Z" },
  { id: "2", number: 102, category: "Standard", status: "occupied_clean", floor: 1, price: 120, lastCleanedAt: "2026-07-15T07:00:00Z" },
  { id: "3", number: 201, category: "Supérieure", status: "vacant_dirty", floor: 2, price: 180, lastCleanedAt: "2026-07-14T18:00:00Z" },
  { id: "4", number: 202, category: "Supérieure", status: "occupied_dirty", floor: 2, price: 180, lastCleanedAt: "2026-07-14T17:30:00Z" },
  { id: "5", number: 301, category: "Suite", status: "vacant_clean", floor: 3, price: 320, lastCleanedAt: "2026-07-15T09:15:00Z" },
  { id: "6", number: 302, category: "Suite", status: "blocked", floor: 3, price: 320, lastCleanedAt: "2026-07-13T11:00:00Z" },
  { id: "7", number: 401, category: "Suite Présidentielle", status: "vacant_clean", floor: 4, price: 580, lastCleanedAt: "2026-07-15T10:00:00Z" },
];

const COLUMNS: DataTableColumn<DemoRow>[] = [
  { id: "number", header: "N°", cell: (r) => r.number, sortKey: "number", widthClass: "w-16" },
  { id: "category", header: "Catégorie", cell: (r) => r.category, sortKey: "category" },
  {
    id: "status",
    header: "Statut",
    cell: (r) => (
      <Badge variant={STATUS_VARIANT[r.status]}>{STATUS_LABEL[r.status]}</Badge>
    ),
    sortKey: "status",
  },
  { id: "floor", header: "Étage", cell: (r) => r.floor, sortKey: "floor", align: "right", widthClass: "w-20" },
  { id: "price", header: "Prix / nuit", cell: (r) => `${r.price} €`, sortKey: "price", align: "right", widthClass: "w-28" },
  {
    id: "lastCleanedAt",
    header: "Dernier ménage",
    cell: (r) => new Date(r.lastCleanedAt).toLocaleString("fr-FR"),
    sortKey: "lastCleanedAt",
  },
];

const meta = {
  title: "UI/DataTable",
  component: DataTable<DemoRow>,
} satisfies Meta<typeof DataTable<DemoRow>>;

export default meta;
type Story = StoryObj<typeof DataTable<DemoRow>>;

export const Basic: Story = {
  args: {
    columns: COLUMNS,
    rows: SAMPLE_ROWS,
    rowKey: (r) => r.id,
  },
};

export const WithFilterAndToolbar: Story = {
  args: {
    columns: COLUMNS,
    rows: SAMPLE_ROWS,
    rowKey: (r) => r.id,
    filterable: true,
    filterPlaceholder: "Filtrer les chambres…",
    toolbar: <button type="button" className="rounded-md border px-3 py-1.5 text-sm" style={{ borderColor: "var(--color-border)" }}>+ Nouvelle chambre</button>,
  },
};

export const Loading: Story = {
  args: {
    columns: COLUMNS,
    rows: [],
    rowKey: (r) => r.id,
    loading: true,
  },
};

export const Empty: Story = {
  args: {
    columns: COLUMNS,
    rows: [],
    rowKey: (r) => r.id,
    emptyTitle: "Aucune chambre",
    emptyDescription: "Ajoutez votre première chambre pour commencer.",
  },
};

export const Paginated: Story = {
  args: {
    columns: COLUMNS,
    rows: [...SAMPLE_ROWS, ...SAMPLE_ROWS, ...SAMPLE_ROWS, ...SAMPLE_ROWS].map((r, i) => ({ ...r, id: `${r.id}-${i}`, number: r.number + i * 10 })),
    rowKey: (r) => r.id,
    pageSize: 5,
  },
};
