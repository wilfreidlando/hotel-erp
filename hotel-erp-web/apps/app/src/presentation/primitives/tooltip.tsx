"use client";

/**
 * Tooltip — accessible, hover/focus triggered.
 *
 * Two layers:
 *   1. `title` attribute on the trigger (always present) — provides
 *      a system fallback for users on touch / keyboard / AT.
 *   2. A styled popup that appears on hover or keyboard focus,
 *      positioned via CSS `group-hover:` / `group-focus-within:`.
 *
 * No JS measurement, no portal — the tooltip is always next to its
 * trigger. This keeps it cheap and avoids layout-thrash on scroll.
 * If we need positioning relative to a hover target outside the
 * trigger, we can extend later — for now, the trigger is always the
 * focus of the explanation.
 *
 * `description` should be one short sentence. Longer copy belongs in
 * a dedicated help panel, not a hover tooltip.
 */

import * as React from "react";
import { cn } from "@hotel-erp/utils";

interface TooltipProps {
  /** The element the explanation refers to. Must be a single child. */
  children: React.ReactNode;
  /** One short sentence. Required. */
  description: string;
  /**
   * Placement. `top` (default) is the safest — the tooltip floats
   * above the trigger and never gets clipped by the sidebar.
   */
  side?: "top" | "bottom" | "left" | "right";
  className?: string;
}

const SIDE_CLASSES: Record<NonNullable<TooltipProps["side"]>, string> = {
  top: "bottom-full left-1/2 -translate-x-1/2 mb-2",
  bottom: "top-full left-1/2 -translate-x-1/2 mt-2",
  left: "right-full top-1/2 -translate-y-1/2 mr-2",
  right: "left-full top-1/2 -translate-y-1/2 ml-2",
};

export function Tooltip({
  children,
  description,
  side = "top",
  className,
}: TooltipProps) {
  return (
    <span
      // The trigger must accept a child that is itself a focusable
      // element. We wrap the child in a span to attach the group
      // event handlers + accessibility.
      className={cn("group relative inline-flex", className)}
    >
      {/* Title is the system fallback. Screen readers and browsers
          without pointer events will surface it natively. */}
      <span tabIndex={0} className="contents" title={description} aria-label={description}>
        {children}
      </span>
      <span
        role="tooltip"
        aria-hidden
        className={cn(
          "pointer-events-none absolute z-50 max-w-xs whitespace-normal rounded-md bg-ink-900 px-2.5 py-1.5 text-xs text-canvas opacity-0 shadow-elevated transition-opacity duration-150",
          "group-hover:opacity-100 group-focus-within:opacity-100",
          SIDE_CLASSES[side],
        )}
      >
        {description}
        {/* Small arrow that points back to the trigger. */}
        <span
          aria-hidden
          className={cn(
            "absolute h-2 w-2 rotate-45 bg-ink-900",
            side === "top" && "bottom-[-3px] left-1/2 -translate-x-1/2",
            side === "bottom" && "top-[-3px] left-1/2 -translate-x-1/2",
            side === "left" && "right-[-3px] top-1/2 -translate-y-1/2",
            side === "right" && "left-[-3px] top-1/2 -translate-y-1/2",
          )}
        />
      </span>
    </span>
  );
}