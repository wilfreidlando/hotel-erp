"use client";

import * as React from "react";
import { cn } from "@hotel-erp/utils";

/**
 * Premium card. Three variants:
 * - `default`: ivory surface, soft shadow, generous padding.
 * - `elevated`: stronger shadow, used for primary panels.
 * - `flat`: no shadow, used inside grouped surfaces.
 * - `gold`: gold accent border-left for "featured" content.
 */
type CardVariant = "default" | "elevated" | "flat" | "gold" | "outline";

// D-044 — le fond de carte (`--card`, blanc pur) et celui de la page
// (`--background`) sont volontairement proches en luminosité, comme
// dans le gabarit de référence : l'épaisseur de la carte vient du
// **contour visible** (`border-line`, pas `border-ink-100` — trop
// clair pour se voir) et d'une ombre franche, pas du contraste de fond.
const VARIANTS: Record<CardVariant, string> = {
  default:
    "bg-paper-raised border border-line shadow-card hover:shadow-elevated transition-shadow duration-250 ease-elegant",
  elevated:
    "bg-paper-raised border border-line shadow-elevated",
  flat: "bg-canvas-subtle border border-transparent",
  outline: "bg-transparent border border-line",
  gold: "bg-paper-raised border border-line shadow-card relative overflow-hidden before:absolute before:left-0 before:top-0 before:bottom-0 before:w-1 before:bg-gold-500",
};

export interface CardProps extends React.HTMLAttributes<HTMLDivElement> {
  variant?: CardVariant;
}

export const Card = React.forwardRef<HTMLDivElement, CardProps>(
  ({ className, variant = "default", ...rest }, ref) => {
    return (
      <div
        ref={ref}
        className={cn("rounded-card", VARIANTS[variant], className)}
        {...rest}
      />
    );
  },
);
Card.displayName = "Card";

export const CardHeader = React.forwardRef<
  HTMLDivElement,
  React.HTMLAttributes<HTMLDivElement>
>(({ className, ...rest }, ref) => (
  <div ref={ref} className={cn("px-6 pt-6 pb-4", className)} {...rest} />
));
CardHeader.displayName = "CardHeader";

export const CardTitle = React.forwardRef<
  HTMLHeadingElement,
  React.HTMLAttributes<HTMLHeadingElement>
>(({ className, children, ...rest }, ref) => (
  <h3
    ref={ref}
    className={cn(
      "font-display text-xl font-medium tracking-tight text-ink-900",
      className,
    )}
    {...rest}
  >
    {children}
  </h3>
));
CardTitle.displayName = "CardTitle";

export const CardDescription = React.forwardRef<
  HTMLParagraphElement,
  React.HTMLAttributes<HTMLParagraphElement>
>(({ className, ...rest }, ref) => (
  <p
    ref={ref}
    className={cn("mt-1 text-sm text-ink-500 leading-relaxed", className)}
    {...rest}
  />
));
CardDescription.displayName = "CardDescription";

export const CardContent = React.forwardRef<
  HTMLDivElement,
  React.HTMLAttributes<HTMLDivElement>
>(({ className, ...rest }, ref) => (
  <div ref={ref} className={cn("px-6 py-4", className)} {...rest} />
));
CardContent.displayName = "CardContent";

export const CardFooter = React.forwardRef<
  HTMLDivElement,
  React.HTMLAttributes<HTMLDivElement>
>(({ className, ...rest }, ref) => (
  <div
    ref={ref}
    className={cn(
      "flex items-center justify-end gap-3 px-6 py-4 border-t border-line bg-canvas-subtle/40 rounded-b-card",
      className,
    )}
    {...rest}
  />
));
CardFooter.displayName = "CardFooter";

/**
 * CardBody — back-compat alias for `CardContent`.
 *
 * Several feature pages were written against the `CardBody` name
 * before the primitive was renamed to `CardContent`. Re-exporting
 * keeps both working without touching every consumer.
 */
export const CardBody = CardContent;
CardBody.displayName = "CardBody";
