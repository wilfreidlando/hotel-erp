"use client";

import * as React from "react";
import { cn } from "@/lib/utils";

/**
 * Skeleton — loading placeholder.
 *
 * The default variant is a soft surface-2 rectangle with a subtle
 * shimmer. Use `rounded="full"` for avatars, `rounded="md"` for cards
 * and `rounded="none"` for full-bleed content placeholders.
 *
 * The animation is CSS-only (no JS timer), so a long list of
 * skeletons costs the same as a single one.
 */
export interface SkeletonProps extends React.HTMLAttributes<HTMLDivElement> {
  /** Predefined shape shortcuts. */
  rounded?: "none" | "sm" | "md" | "lg" | "full";
  /** Width in pixels, percentage, or any CSS unit. Defaults to 100%. */
  width?: string | number;
  /** Height in pixels, percentage, or any CSS unit. Defaults to 1em line height. */
  height?: string | number;
}

const ROUNDED_CLASSES: Record<NonNullable<SkeletonProps["rounded"]>, string> = {
  none: "rounded-none",
  sm: "rounded-sm",
  md: "rounded-md",
  lg: "rounded-lg",
  full: "rounded-full",
};

export function Skeleton({ rounded = "md", width, height, className, style, ...rest }: SkeletonProps) {
  return (
    <div
      aria-hidden
      className={cn(
        "relative overflow-hidden bg-[var(--color-surface-2)]",
        "before:absolute before:inset-0 before:-translate-x-full before:animate-[shimmer_1.6s_infinite] before:bg-gradient-to-r before:from-transparent before:via-white/40 before:to-transparent",
        "dark:before:via-white/5",
        ROUNDED_CLASSES[rounded],
        className,
      )}
      style={{
        width: typeof width === "number" ? `${width}px` : width ?? "100%",
        height: typeof height === "number" ? `${height}px` : height ?? "1em",
        ...style,
      }}
      {...rest}
    />
  );
}

/**
 * SkeletonText — N lines of skeleton bars approximating paragraph text.
 * Each line width is randomized within sensible bounds so the layout
 * doesn't look like a barcode.
 */
export function SkeletonText({ lines = 3, className }: { lines?: number; className?: string }) {
  return (
    <div className={cn("flex flex-col gap-2", className)} aria-hidden>
      {Array.from({ length: lines }, (_, i) => (
        <Skeleton
          key={i}
          height={12}
          width={`${Math.max(40, 90 - i * 12 - Math.random() * 8)}%`}
        />
      ))}
    </div>
  );
}
