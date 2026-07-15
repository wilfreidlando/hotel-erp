"use client";

import { cn } from "@/lib/utils";

/**
 * Spinner — accessible loading indicator. The visible icon is wrapped in
 * `aria-hidden`; the surrounding span carries the live region so screen
 * readers announce "Loading…".
 */
export function Spinner({
  className,
  size = 16,
  label,
}: {
  className?: string;
  size?: number;
  label?: string;
}) {
  return (
    <span
      role="status"
      aria-live="polite"
      className={cn("inline-flex items-center gap-2", className)}
    >
      <svg
        aria-hidden="true"
        width={size}
        height={size}
        viewBox="0 0 24 24"
        className="animate-spin text-current"
      >
        <circle
          cx="12"
          cy="12"
          r="10"
          stroke="currentColor"
          strokeWidth="3"
          fill="none"
          opacity={0.2}
        />
        <path
          d="M22 12a10 10 0 0 1-10 10"
          stroke="currentColor"
          strokeWidth="3"
          strokeLinecap="round"
          fill="none"
        />
      </svg>
      {label && <span className="text-sm text-gray-500">{label}</span>}
    </span>
  );
}

/** Full-page loading state — used by route transitions and full-page queries. */
export function PageSpinner({ label }: { label?: string }) {
  return (
    <div
      className="flex min-h-[200px] flex-col items-center justify-center gap-3 p-8"
      role="status"
      aria-live="polite"
    >
      <Spinner size={32} />
      {label && <p className="text-sm text-gray-500">{label}</p>}
    </div>
  );
}
