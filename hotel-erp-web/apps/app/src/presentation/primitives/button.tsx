"use client";

import * as React from "react";
import { cn } from "@hotel-erp/utils";
import { Spinner } from "./spinner";

type Variant = "primary" | "secondary" | "outline" | "ghost" | "destructive" | "warning" | "gold";
type Size = "sm" | "md" | "lg" | "xl";

const VARIANTS: Record<Variant, string> = {
  // D-043 — le laiton est l'accent de marque : le bouton primaire lui
  // revient (remplace « encre pleine », règle héritée de D-041 §2 et
  // supersédée). Texte foncé (--on-gold) pour le contraste, constant
  // dans les deux thèmes.
  primary:
    "bg-gold-gradient text-onGold hover:brightness-105 active:brightness-95 shadow-elevated hover:shadow-gold",
  secondary:
    "bg-canvas-subtle text-ink-900 border border-ink-200 hover:bg-ink-100 hover:border-ink-300",
  outline:
    "bg-transparent text-ink-900 border border-ink-300 hover:bg-ink-50 hover:border-ink-400",
  ghost:
    "bg-transparent text-ink-700 hover:bg-ink-100 hover:text-ink-900",
  destructive:
    "bg-ruby-600 text-white hover:bg-ruby-700 shadow-elevated",
  warning:
    "bg-amber-500 text-white hover:bg-amber-600 shadow-elevated",
  gold:
    "bg-gold-500 text-onGold hover:bg-gold-600 shadow-gold",
};

const SIZES: Record<Size, string> = {
  sm: "h-8 px-3 text-xs gap-1.5",
  md: "h-10 px-4 text-sm gap-2",
  lg: "h-12 px-6 text-sm gap-2",
  xl: "h-14 px-8 text-base gap-2.5",
};

export interface ButtonProps extends React.ButtonHTMLAttributes<HTMLButtonElement> {
  variant?: Variant;
  size?: Size;
  isLoading?: boolean;
  leftIcon?: React.ReactNode;
  rightIcon?: React.ReactNode;
  fullWidth?: boolean;
  /**
   * When true, apply the button's styling to its single child element
   * instead of rendering a `<button>` — the Radix "Slot" pattern.
   * Used to give a `next/link` `<Link>` (or any other element) button
   * styling while it keeps rendering its own tag, e.g.
   * `<Button asChild><Link href="/rooms">…</Link></Button>`.
   *
   * Never wraps the child in an extra element: doing so previously
   * produced an `<a>` nested inside the `<Link>`'s own `<a>` —
   * invalid HTML and a hydration error, hit on every screen using
   * this exact (otherwise correct) pattern.
   */
  asChild?: boolean;
}

export const Button = React.forwardRef<HTMLButtonElement, ButtonProps>(
  (
    {
      className,
      variant = "primary",
      size = "md",
      isLoading = false,
      leftIcon,
      rightIcon,
      fullWidth,
      asChild,
      children,
      disabled,
      type = "button",
      ...rest
    },
    ref,
  ) => {
    if (asChild) {
      const child = React.Children.only(children) as React.ReactElement<
        { className?: string; children?: React.ReactNode } & Record<string, unknown>
      >;
      return React.cloneElement(child, {
        ...rest,
        ref,
        className: cn(
          "inline-flex items-center justify-center rounded-control font-medium tracking-tight",
          "transition-all duration-250 ease-elegant",
          "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold-500 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas",
          "disabled:cursor-not-allowed disabled:opacity-50",
          VARIANTS[variant],
          SIZES[size],
          fullWidth && "w-full",
          className,
          child.props.className,
        ),
        children: (
          <>
            {isLoading && <Spinner size={size === "sm" ? 12 : 14} className="shrink-0" />}
            {!isLoading && leftIcon}
            <span>{child.props.children}</span>
            {!isLoading && rightIcon}
          </>
        ),
      });
    }
    return (
      <button
        ref={ref}
        type={type}
        disabled={disabled || isLoading}
        className={cn(
          "inline-flex items-center justify-center rounded-control font-medium tracking-tight",
          "transition-all duration-250 ease-elegant",
          "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold-500 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas",
          "disabled:cursor-not-allowed disabled:opacity-50",
          VARIANTS[variant],
          SIZES[size],
          fullWidth && "w-full",
          className,
        )}
        {...rest}
      >
        {isLoading && <Spinner size={size === "sm" ? 12 : 14} className="shrink-0" />}
        {!isLoading && leftIcon}
        <span>{children}</span>
        {!isLoading && rightIcon}
      </button>
    );
  },
);
Button.displayName = "Button";
