import Link from "next/link";
import { ArrowRight } from "lucide-react";

/**
 * Server-friendly CTA used across the marketing site. Points at
 * `/signup` (built in Sprint 6B-1) with an optional `?plan=...`
 * hint so the onboarding wizard pre-selects the right plan.
 *
 * Currently a plain link styled as a button — when the signup
 * page lands, the same component will route through the wizard.
 */
export function MarketingCta({
  label = "Démarrer l'essai",
  plan,
  size = "md",
  variant = "primary",
  className = "",
  fullWidth = false,
}: {
  label?: string;
  plan?: "starter" | "professional" | "enterprise";
  size?: "sm" | "md" | "lg";
  variant?: "primary" | "gold" | "outline";
  className?: string;
  fullWidth?: boolean;
}) {
  const href = plan ? `/signup?plan=${plan}` : "/signup";
  const sizeClass =
    size === "lg"
      ? "h-12 px-6 text-base"
      : size === "sm"
        ? "h-9 px-3.5 text-sm"
        : "h-10 px-4 text-sm";
  const variantClass =
    variant === "gold"
      ? "bg-gold-500 text-ink-950 hover:bg-gold-400"
      : variant === "outline"
        ? "border border-ink-200 bg-canvas text-ink-900 hover:bg-canvas-subtle"
        : "bg-ink-950 text-ivory hover:bg-ink-900";
  return (
    <Link
      href={href}
      className={[
        "inline-flex items-center justify-center gap-1.5 rounded-md font-medium tracking-tight transition-colors",
        "focus:outline-none focus:ring-2 focus:ring-gold-500/30 focus:ring-offset-2 focus:ring-offset-canvas",
        sizeClass,
        variantClass,
        fullWidth ? "w-full" : "",
        className,
      ]
        .filter(Boolean)
        .join(" ")}
    >
      {label}
      <ArrowRight className="h-4 w-4" aria-hidden />
    </Link>
  );
}
