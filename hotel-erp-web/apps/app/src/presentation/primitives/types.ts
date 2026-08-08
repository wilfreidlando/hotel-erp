/**
 * Centralised visual tokens for the design-system primitives.
 *
 * Why this file exists
 * --------------------
 * Each primitive (Badge, StatusBadge, StatCard, …) historically declared
 * its own `Variant` union. Pages re-declared them too. The result was
 * three flavours of "danger" that didn't agree and pages that couldn't
 * pick a type without `import { Variant } from "@/presentation/primitives/badge"`.
 *
 * This module is the single source of truth. Primitives may extend or
 * narrow the union internally (e.g. Button adds `destructive`), but
 * the **open** variants below are the vocabulary of the design system.
 */

export type Variant =
  | "neutral"
  | "success"
  | "warning"
  | "danger"
  | "info"
  | "gold"
  | "muted"
  | (string & {});

export type Tone = Variant;

export type Size = "sm" | "md" | "lg" | "xl";

export type AccentTone = Extract<
  Variant,
  "success" | "warning" | "danger" | "info" | "gold" | "neutral" | "muted"
>;