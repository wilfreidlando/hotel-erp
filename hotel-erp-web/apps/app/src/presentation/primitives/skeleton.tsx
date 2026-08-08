"use client";

import * as React from "react";
import { cn } from "@hotel-erp/utils";

/**
 * Skeleton — placeholder shown while data loads.
 *
 * Variants cover the common shapes (text line, circle avatar, block)
 * and combine with the global `animate-shimmer` keyframe for a
 * subtle premium feel. Use sparingly — a wall of skeletons is more
 * distracting than an honest spinner.
 */

export type SkeletonVariant = "text" | "circle" | "block";

export interface SkeletonProps extends React.HTMLAttributes<HTMLDivElement> {
  variant?: SkeletonVariant;
  /** Width override (Tailwind class or CSS value). Defaults per variant. */
  width?: string;
  /** Height override. Defaults per variant. */
  height?: string;
}

const VARIANT_CLASSES: Record<SkeletonVariant, string> = {
  text: "h-3 w-full rounded",
  circle: "h-10 w-10 rounded-full",
  block: "h-24 w-full rounded-md",
};

export function Skeleton({
  variant = "text",
  width,
  height,
  className,
  style,
  ...rest
}: SkeletonProps) {
  return (
    <div
      role="status"
      aria-busy="true"
      aria-live="polite"
      className={cn(
        "animate-shimmer bg-gradient-to-r from-ink-100 via-ink-50 to-ink-100 bg-[length:200%_100%]",
        VARIANT_CLASSES[variant],
        className,
      )}
      style={{ width, height, ...style }}
      {...rest}
    />
  );
}

/**
 * SkeletonText — stacked text placeholder. Saves typing three
 * `<Skeleton variant="text" />` in a row.
 */
export function SkeletonText({ lines = 3 }: { lines?: number }) {
  return (
    <div className="space-y-2">
      {Array.from({ length: lines }, (_, i) => (
        <Skeleton
          key={i}
          variant="text"
          width={i === lines - 1 ? "60%" : undefined}
        />
      ))}
    </div>
  );
}