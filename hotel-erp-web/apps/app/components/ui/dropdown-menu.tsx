"use client";

import * as React from "react";
import { cn } from "@/lib/utils";

/**
 * Dropdown menu — generic, accessible, controlled.
 *
 * The component is *uncontrolled by default*: you only pass the
 * `trigger` (a button) and `children` (the menu content). The
 * open/close state is managed internally. For an external
 * controller, pass `open` + `onOpenChange`.
 *
 * Structure mirrors the ARIA menu pattern:
 *   <DropdownMenu>
 *     <DropdownMenuTrigger>…</DropdownMenuTrigger>
 *     <DropdownMenuContent>
 *       <DropdownMenuItem>…</DropdownMenuItem>
 *       <DropdownMenuSeparator />
 *       <DropdownMenuLabel>Group label</DropdownMenuLabel>
 *     </DropdownMenuContent>
 *   </DropdownMenu>
 */

interface DropdownContextValue {
  open: boolean;
  setOpen: (next: boolean) => void;
  triggerRef: React.RefObject<HTMLElement>;
  contentRef: React.RefObject<HTMLDivElement>;
  onSelect?: () => void;
}
const DropdownContext = React.createContext<DropdownContextValue | null>(null);

export interface DropdownMenuProps {
  children: React.ReactNode;
  /** Controlled open state. */
  open?: boolean;
  /** Called when the open state should change (controlled mode). */
  onOpenChange?: (open: boolean) => void;
}

export function DropdownMenu({ children, open: controlledOpen, onOpenChange }: DropdownMenuProps) {
  const [uncontrolledOpen, setUncontrolledOpen] = React.useState(false);
  const open = controlledOpen ?? uncontrolledOpen;
  const setOpen = React.useCallback(
    (next: boolean) => {
      if (controlledOpen === undefined) setUncontrolledOpen(next);
      onOpenChange?.(next);
    },
    [controlledOpen, onOpenChange],
  );
  const triggerRef = React.useRef<HTMLElement>(null);
  const contentRef = React.useRef<HTMLDivElement>(null);

  const ctx: DropdownContextValue = React.useMemo(
    () => ({ open, setOpen, triggerRef, contentRef, onSelect: () => setOpen(false) }),
    [open, setOpen],
  );
  return <DropdownContext.Provider value={ctx}>{children}</DropdownContext.Provider>;
}

export interface DropdownMenuTriggerProps extends React.ButtonHTMLAttributes<HTMLButtonElement> {
  asChild?: boolean;
}

export const DropdownMenuTrigger = React.forwardRef<HTMLButtonElement, DropdownMenuTriggerProps>(
  function DropdownMenuTrigger({ asChild, children, onClick, className, ...rest }, forwardedRef) {
    const ctx = React.useContext(DropdownContext);
    if (!ctx) throw new Error("DropdownMenuTrigger must be inside <DropdownMenu>");
    const setRefs = (el: HTMLElement | null) => {
      ctx.triggerRef.current = el ?? null;
      if (typeof forwardedRef === "function") forwardedRef(el as HTMLButtonElement);
      else if (forwardedRef) (forwardedRef as React.MutableRefObject<HTMLButtonElement | null>).current = el as HTMLButtonElement;
    };
    const props = {
      ref: setRefs,
      "aria-haspopup": "menu" as const,
      "aria-expanded": ctx.open,
      onClick: (e: React.MouseEvent<HTMLElement>) => {
        onClick?.(e as React.MouseEvent<HTMLButtonElement>);
        if (!e.defaultPrevented) ctx.setOpen(!ctx.open);
      },
      className: cn("inline-flex", className),
    };
    if (asChild && React.isValidElement(children)) {
      return React.cloneElement(children, props as Partial<typeof children.props>);
    }
    return (
      <button type="button" {...props} {...(rest as React.ButtonHTMLAttributes<HTMLButtonElement>)}>
        {children}
      </button>
    );
  },
);

export interface DropdownMenuContentProps extends React.HTMLAttributes<HTMLDivElement> {
  align?: "start" | "end" | "center";
  side?: "top" | "bottom";
}

export function DropdownMenuContent({
  className,
  children,
  align = "start",
  side = "bottom",
  ...rest
}: DropdownMenuContentProps) {
  const ctx = React.useContext(DropdownContext);
  if (!ctx) throw new Error("DropdownMenuContent must be inside <DropdownMenu>");
  const ref = React.useRef<HTMLDivElement | null>(null);

  // Outside click + Escape
  React.useEffect(() => {
    if (!ctx.open) return;
    const onDown = (e: MouseEvent) => {
      const t = e.target as Node;
      if (ctx.contentRef.current?.contains(t)) return;
      if (ctx.triggerRef.current?.contains(t)) return;
      ctx.setOpen(false);
    };
    const onKey = (e: KeyboardEvent) => {
      if (e.key === "Escape") ctx.setOpen(false);
    };
    document.addEventListener("mousedown", onDown);
    document.addEventListener("keydown", onKey);
    return () => {
      document.removeEventListener("mousedown", onDown);
      document.removeEventListener("keydown", onKey);
    };
  }, [ctx]);

  // Close on trigger click toggle (the trigger already does this; this
  // is a belt-and-suspenders in case the trigger uses `asChild`).

  if (!ctx.open) return null;

  const setRefs = (el: HTMLDivElement | null) => {
    ctx.contentRef.current = el;
    ref.current = el;
  };

  return (
    <div
      ref={setRefs}
      role="menu"
      aria-orientation="vertical"
      className={cn(
        "absolute z-50 mt-2 min-w-[12rem] overflow-hidden rounded-md border bg-[var(--color-surface)] py-1 text-sm shadow-elevated",
        "animate-[sheet-in_160ms_ease-out]",
        align === "end" ? "right-0" : align === "center" ? "left-1/2 -translate-x-1/2" : "left-0",
        side === "top" ? "bottom-full mb-2 mt-0" : "",
        className,
      )}
      style={{ borderColor: "var(--color-border)" }}
      {...rest}
    >
      {children}
    </div>
  );
}

export interface DropdownMenuItemProps extends React.HTMLAttributes<HTMLButtonElement> {
  disabled?: boolean;
  destructive?: boolean;
}

export const DropdownMenuItem = React.forwardRef<HTMLButtonElement, DropdownMenuItemProps>(
  function DropdownMenuItem({ className, disabled, destructive, onClick, children, ...rest }, ref) {
    const ctx = React.useContext(DropdownContext);
    return (
      <button
        ref={ref}
        type="button"
        role="menuitem"
        tabIndex={disabled ? -1 : 0}
        aria-disabled={disabled}
        disabled={disabled}
        onClick={(e) => {
          if (disabled) return;
          onClick?.(e);
          if (!e.defaultPrevented) ctx?.onSelect?.();
        }}
        className={cn(
          "flex w-full items-center gap-2 px-3 py-2 text-left text-sm transition-colors",
          "focus-visible:outline-none focus-visible:bg-[var(--color-surface-2)]",
          disabled
            ? "cursor-not-allowed text-[var(--color-ink-3)]"
            : destructive
              ? "text-[var(--color-danger)] hover:bg-red-50"
              : "text-[var(--color-ink)] hover:bg-[var(--color-surface-2)]",
          className,
        )}
        {...rest}
      >
        {children}
      </button>
    );
  },
);

export function DropdownMenuLabel({ className, children, ...rest }: React.HTMLAttributes<HTMLDivElement>) {
  return (
    <div
      className={cn("px-3 pb-1 pt-2 text-xs font-semibold uppercase tracking-widest", className)}
      style={{ color: "var(--color-ink-3)" }}
      {...rest}
    >
      {children}
    </div>
  );
}

export function DropdownMenuSeparator({ className, ...rest }: React.HTMLAttributes<HTMLDivElement>) {
  return (
    <div
      role="separator"
      className={cn("my-1 h-px mx-1", className)}
      style={{ backgroundColor: "var(--color-border)" }}
      {...rest}
    />
  );
}
