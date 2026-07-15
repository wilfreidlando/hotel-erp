import { cn } from "../lib/cn";

const ROOM_STATUS_CONFIG: Record<string, { label: string; className: string }> = {
  vacant_clean:    { label: "Libre / Propre",  className: "bg-green-100 text-green-800 ring-green-600/20" },
  inspected:       { label: "Inspectée",        className: "bg-green-100 text-green-800 ring-green-600/20" },
  vacant_dirty:    { label: "Libre / Sale",     className: "bg-yellow-100 text-yellow-800 ring-yellow-600/20" },
  occupied_clean:  { label: "Occupée / Propre", className: "bg-blue-100 text-blue-800 ring-blue-600/20" },
  occupied_dirty:  { label: "Occupée / Sale",   className: "bg-orange-100 text-orange-800 ring-orange-600/20" },
  out_of_order:    { label: "Panne",            className: "bg-red-100 text-red-800 ring-red-600/20" },
  out_of_service:  { label: "Hors service",     className: "bg-gray-100 text-gray-800 ring-gray-600/20" },
  blocked:         { label: "Bloquée",          className: "bg-purple-100 text-purple-800 ring-purple-600/20" },
};

export function RoomStatusBadge({ status, className }: { status: string; className?: string }) {
  const cfg = ROOM_STATUS_CONFIG[status] ?? { label: status, className: "bg-gray-100 text-gray-800" };
  return (
    <span className={cn("inline-flex items-center rounded-md px-2 py-1 text-xs font-medium ring-1 ring-inset", cfg.className, className)}>
      {cfg.label}
    </span>
  );
}
