"use client";

import * as React from "react";
import { cn } from "@/lib/utils";

/**
 * Tabs — accessible, keyboard-navigable, single-line of triggers.
 *
 * Pattern: a controlled component. The caller owns the active tab
 * and the change handler. The component is responsible for ARIA,
 * keyboard nav (←/→/Home/End), and visual styling.
 *
 * Usage:
 *   <Tabs value={tab} onValueChange={setTab}>
 *     <TabsList>
 *       <TabsTrigger value="overview">Overview</TabsTrigger>
 *       <TabsTrigger value="rooms">Rooms</TabsTrigger>
 *     </TabsList>
 *     <TabsContent value="overview">...</TabsContent>
 *     <TabsContent value="rooms">...</TabsContent>
 *   </Tabs>
 */
interface TabsContextValue {
  value: string;
  onValueChange: (next: string) => void;
  baseId: string;
  registerTrigger: (value: string, el: HTMLElement | null) => void;
}
const TabsContext = React.createContext<TabsContextValue | null>(null);

export interface TabsProps {
  value: string;
  onValueChange: (next: string) => void;
  children: React.ReactNode;
  className?: string;
  /** id prefix for the ARIA wiring. Defaults to a random string. */
  id?: string;
}

export function Tabs({ value, onValueChange, children, className, id }: TabsProps) {
  const baseId = React.useMemo(() => id ?? `tabs-${Math.random().toString(36).slice(2, 9)}`, [id]);
  const triggersRef = React.useRef(new Map<string, HTMLElement>());

  const registerTrigger = React.useCallback((v: string, el: HTMLElement | null) => {
    if (el) triggersRef.current.set(v, el);
    else triggersRef.current.delete(v);
  }, []);

  return (
    <TabsContext.Provider value={{ value, onValueChange, baseId, registerTrigger }}>
      <div className={className}>{children}</div>
    </TabsContext.Provider>
  );
}

export function TabsList({ className, children, ...rest }: React.HTMLAttributes<HTMLDivElement>) {
  const ctx = React.useContext(TabsContext);
  if (!ctx) throw new Error("TabsList must be used inside <Tabs>");
  const ref = React.useRef<HTMLDivElement | null>(null);

  const onKeyDown = (e: React.KeyboardEvent<HTMLDivElement>) => {
    const triggers = Array.from(ctx.registerTrigger ? Array.from((ref.current?.querySelectorAll<HTMLElement>('[role="tab"]') ?? [])) : []);
    if (triggers.length === 0) return;
    const currentIndex = triggers.findIndex((t) => t.getAttribute("aria-selected") === "true");
    let nextIndex = currentIndex;
    switch (e.key) {
      case "ArrowRight":
        nextIndex = (currentIndex + 1) % triggers.length;
        break;
      case "ArrowLeft":
        nextIndex = (currentIndex - 1 + triggers.length) % triggers.length;
        break;
      case "Home":
        nextIndex = 0;
        break;
      case "End":
        nextIndex = triggers.length - 1;
        break;
      default:
        return;
    }
    e.preventDefault();
    const next = triggers[nextIndex];
    next?.focus();
    const value = next?.getAttribute("data-value");
    if (value) ctx.onValueChange(value);
  };

  return (
    <div
      ref={ref}
      role="tablist"
      onKeyDown={onKeyDown}
      className={cn(
        "inline-flex h-10 items-center gap-1 rounded-md border p-1",
        "border-[var(--color-border)] bg-[var(--color-surface-2)]",
        className,
      )}
      {...rest}
    >
      {children}
    </div>
  );
}

export interface TabsTriggerProps extends React.ButtonHTMLAttributes<HTMLButtonElement> {
  value: string;
}

export const TabsTrigger = React.forwardRef<HTMLButtonElement, TabsTriggerProps>(function TabsTrigger(
  { value, className, children, ...rest },
  forwardedRef,
) {
  const ctx = React.useContext(TabsContext);
  if (!ctx) throw new Error("TabsTrigger must be used inside <Tabs>");
  const isActive = ctx.value === value;
  const id = `${ctx.baseId}-trigger-${value}`;
  const panelId = `${ctx.baseId}-panel-${value}`;

  return (
    <button
      ref={(el) => {
        ctx.registerTrigger(value, el);
        if (typeof forwardedRef === "function") forwardedRef(el);
        else if (forwardedRef) forwardedRef.current = el;
      }}
      type="button"
      role="tab"
      id={id}
      data-value={value}
      aria-selected={isActive}
      aria-controls={panelId}
      tabIndex={isActive ? 0 : -1}
      onClick={() => ctx.onValueChange(value)}
      className={cn(
        "inline-flex h-8 items-center justify-center rounded px-3 text-sm font-medium transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-[var(--color-bg)]",
        isActive
          ? "bg-[var(--color-surface)] text-[var(--color-ink)] shadow-sm"
          : "text-[var(--color-ink-2)] hover:text-[var(--color-ink)]",
        className,
      )}
      {...rest}
    >
      {children}
    </button>
  );
});

export interface TabsContentProps extends React.HTMLAttributes<HTMLDivElement> {
  value: string;
}

export function TabsContent({ value, className, children, ...rest }: TabsContentProps) {
  const ctx = React.useContext(TabsContext);
  if (!ctx) throw new Error("TabsContent must be used inside <Tabs>");
  if (ctx.value !== value) return null;
  return (
    <div
      role="tabpanel"
      id={`${ctx.baseId}-panel-${value}`}
      aria-labelledby={`${ctx.baseId}-trigger-${value}`}
      tabIndex={0}
      className={cn("mt-4 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent)] rounded", className)}
      {...rest}
    >
      {children}
    </div>
  );
}
