import * as React from "react";
import { cn } from "@hotel-erp/utils";
import { ArrowUpRight, ArrowDownRight, Minus } from "lucide-react";

/**
 * StatCard — KPI card with large display number + optional trend.
 *
 *   <StatCard
 *     label="Chiffre d'affaires"
 *     value="€248 530"
 *     delta="+12.4%"
 *     trend="up"
 *     icon={<Euro />}
 *   />
 */
export interface StatCardProps {
  label: string;
  value: string;
  hint?: string;
  delta?: string;
  trend?: "up" | "down" | "flat";
  /**
   * Variant name. Accepts any string for forward compatibility —
   * the renderer treats unknown variants as the default neutral style.
   */
  variant?: string;
  icon?: React.ReactNode;
  className?: string;
}

const TREND_STYLES = {
  up: "text-emerald-700 bg-emerald-50 ring-emerald-200",
  down: "text-ruby-700 bg-ruby-50 ring-ruby-200",
  flat: "text-ink-600 bg-ink-100 ring-ink-200",
};

const VARIANT_ACCENTS: Record<string, string> = {
  // Subtle colour accents on the icon block.
  success: "bg-emerald-50 text-emerald-700",
  warning: "bg-amber-50 text-amber-700",
  danger: "bg-ruby-50 text-ruby-700",
  info: "bg-sky-50 text-sky-700",
  gold: "bg-gold-50 text-gold-700",
  neutral: "bg-canvas-subtle text-ink-500",
  muted: "bg-canvas-subtle text-ink-500",
};

export function StatCard({
  label,
  value,
  hint,
  delta,
  trend,
  variant,
  icon,
  className,
}: StatCardProps) {
  const iconAccent =
    variant && VARIANT_ACCENTS[variant]
      ? VARIANT_ACCENTS[variant]
      : VARIANT_ACCENTS.neutral;

  return (
    <div
      className={cn(
        "group relative overflow-hidden rounded-card border border-line bg-paper-raised p-6 shadow-card transition-shadow duration-250 hover:shadow-elevated",
        className,
      )}
    >
      {trend && delta && (
        <div className="absolute right-6 top-6">
          <span
            className={cn(
              "inline-flex items-center gap-1 rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset",
              TREND_STYLES[trend],
            )}
          >
            {trend === "up" && <ArrowUpRight className="h-3 w-3" />}
            {trend === "down" && <ArrowDownRight className="h-3 w-3" />}
            {trend === "flat" && <Minus className="h-3 w-3" />}
            {delta}
          </span>
        </div>
      )}

      <div className="flex items-start justify-between">
        <div className="min-w-0 flex-1">
          <p className="text-xs font-medium uppercase tracking-[0.15em] text-ink-500">
            {label}
          </p>
          <p className="mt-3 font-display text-display-md text-ink-900 tabular-nums">
            {value}
          </p>
          {hint && <p className="mt-2 text-xs text-ink-400">{hint}</p>}
        </div>
        {icon && (
          <div className={cn("ml-4 rounded-md p-2", iconAccent)}>{icon}</div>
        )}
      </div>
    </div>
  );
}
