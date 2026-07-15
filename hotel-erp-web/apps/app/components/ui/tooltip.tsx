"use client";

import * as React from "react";
import { cn } from "@/lib/utils";

/**
 * Tooltip — minimal CSS-only hover/focus popover.
 *
 * No extra dependency. The trigger wraps its child in a `<span>` and
 * sets `data-tooltip-content` on it; the bubble is rendered by a
 * sibling div positioned via Tailwind, and toggled via the
 * `group-hover` / `group-focus-within` utilities.
 *
 * Placement:
 *   - default: above the trigger, centered.
 *   - `side="right"` / `"left"` / `"bottom"`: side-anchored.
 *
 * Accessibility:
 *   - The bubble is `role="tooltip"` so screen readers announce it.
 *   - The trigger gets `aria-describedby` pointing at the bubble id.
 */
export interface TooltipProps {
  /** Tooltip text. Keep under ~80 chars for legibility. */
  content: React.ReactNode;
  /** The element that triggers the tooltip on hover/focus. */
  children: React.ReactElement;
  /** Which side of the trigger the bubble anchors to. */
  side?: "top" | "right" | "bottom" | "left";
  /** Optional override id for the bubble. Auto-generated if omitted. */
  id?: string;
  /** Optional className for the bubble. */
  className?: string;
}

const SIDE_CLASSES: Record<NonNullable<TooltipProps["side"]>, string> = {
  top: "bottom-full left-1/2 -translate-x-1/2 mb-2",
  right: "left-full top-1/2 -translate-y-1/2 ml-2",
  bottom: "top-full left-1/2 -translate-x-1/2 mt-2",
  left: "right-full top-1/2 -translate-y-1/2 mr-2",
};

export function Tooltip({
  content,
  children,
  side = "top",
  id,
  className,
}: TooltipProps) {
  const generatedId = React.useId();
  const tooltipId = id ?? `tooltip-${generatedId}`;

  // Clone the trigger to inject the wrapper class + aria-describedby.
  const trigger = React.cloneElement(children, {
    "aria-describedby": tooltipId,
    className: cn(
      "group inline-flex focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-[var(--color-bg)] rounded",
      children.props.className,
    ),
  });

  return (
    <span className="relative inline-flex">
      {trigger}
      <span
        role="tooltip"
        id={tooltipId}
        className={cn(
          "pointer-events-none absolute z-50 max-w-xs whitespace-nowrap rounded-md border px-2.5 py-1 text-xs font-medium",
          "bg-[var(--color-ink)] text-[var(--color-bg)]",
          "border-[var(--color-border)]",
          "opacity-0 transition-opacity duration-150",
          "group-hover:opacity-100 group-focus-within:opacity-100",
          SIDE_CLASSES[side],
          className,
        )}
      >
        {content}
      </span>
    </span>
  );
}
