"use client";

import * as React from "react";
import { cn } from "@hotel-erp/utils";

/**
 * Switch — a controlled boolean toggle.
 *
 * Used in the configuration tabs (currencies, document templates,
 * role thresholds) for boolean settings. Built on a native
 * `role="switch"` checkbox for accessibility.
 */

export interface SwitchProps {
  checked: boolean;
  onChange: (next: boolean) => void;
  label?: string;
  className?: string;
  disabled?: boolean;
}

export function Switch({ checked, onChange, label, className, disabled }: SwitchProps) {
  const id = React.useId();
  return (
    <button
      id={id}
      type="button"
      role="switch"
      aria-checked={checked}
      aria-label={label}
      disabled={disabled}
      onClick={() => !disabled && onChange(!checked)}
      className={cn(
        "relative inline-flex h-6 w-11 shrink-0 cursor-pointer items-center rounded-full transition-colors duration-200 ease-out focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold-500 focus-visible:ring-offset-2",
        // Distinct visual states: when OFF the track is barely tinted
        // (light gray with a subtle border) so the operator never
        // confuses the disabled state with the enabled state.
        checked
          ? "bg-gold-500"
          : "bg-canvas border border-ink-300",
        disabled && "opacity-50 cursor-not-allowed",
        className,
      )}
    >
      <span
        aria-hidden
        className={cn(
          "inline-block h-5 w-5 transform rounded-full bg-canvas shadow-soft transition-transform duration-200",
          checked ? "translate-x-5" : "translate-x-0.5",
        )}
      />
    </button>
  );
}
