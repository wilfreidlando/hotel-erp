"use client";

import * as React from "react";
import { Hotel } from "lucide-react";
import { useBrand } from "@/application/branding/brand-provider";
import { cn } from "@hotel-erp/utils";

export interface BrandMarkProps {
  className?: string;
  /** Render only the logo (no name) when sidebar is collapsed. */
  collapsed?: boolean;
  /** Render the name in addition to the logo. */
  showName?: boolean;
  /** Size in pixels for the logo frame. */
  size?: "sm" | "md" | "lg";
}

const SIZE_MAP = {
  sm: "h-7 w-7",
  md: "h-8 w-8",
  lg: "h-12 w-12",
} as const;

/**
 * BrandMark — the establishment's logo + name. Reads from the
 * BrandContext so every page header, receipt, and email renders
 * the correct tenant identity.
 *
 * Falls back gracefully when:
 *  - No logo uploaded → renders a placeholder with the first
 *    letter of the establishment name on the brand's primary color.
 *  - No charter fetched yet → renders a neutral "MYHOTEL237" fallback.
 */
export function BrandMark({ className, collapsed, showName = true, size = "md" }: BrandMarkProps) {
  const { charter, isLoading } = useBrand();
  const effective = charter;
  const dim = SIZE_MAP[size];

  const displayName = effective?.display_name ?? "MYHOTEL237";
  const logoUrl = effective?.logo_url ?? null;
  const primary = effective?.primary_color ?? null;
  const initial = displayName.charAt(0).toUpperCase();

  if (collapsed || !showName) {
    if (logoUrl) {
      // eslint-disable-next-line @next/next/no-img-element
      return <img src={logoUrl} alt={displayName} className={cn(dim, "rounded-md object-cover", className)} />;
    }
    return (
      <div
        className={cn(
          dim,
          "flex items-center justify-center rounded-md font-display text-base font-medium",
          className,
        )}
        style={primary ? { backgroundColor: primary, color: "#fff" } : undefined}
      >
        {isLoading ? <Hotel className="h-4 w-4" /> : initial}
      </div>
    );
  }

  return (
    <div className={cn("flex items-center gap-2.5 min-w-0", className)}>
      {logoUrl ? (
        // eslint-disable-next-line @next/next/no-img-element
        <img
          src={logoUrl}
          alt={displayName}
          className={cn(dim, "rounded-md object-cover")}
        />
      ) : (
        <div
          className={cn(
            dim,
            "flex items-center justify-center rounded-md font-display text-base font-medium",
          )}
          style={primary ? { backgroundColor: primary, color: "#fff" } : undefined}
        >
          {isLoading ? <Hotel className="h-4 w-4" /> : initial}
        </div>
      )}
      <div className="min-w-0 flex-1">
        <p className="truncate font-display text-base font-medium leading-tight tracking-tight text-ink-900">
          {displayName}
        </p>
        {effective?.star_rating !== null && effective?.star_rating !== undefined && (
          <p className="text-[10px] uppercase tracking-[0.2em] text-gold-700 leading-tight">
            {"★".repeat(effective.star_rating)}
          </p>
        )}
      </div>
    </div>
  );
}
