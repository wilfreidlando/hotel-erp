"use client";

import * as React from "react";
import { cn } from "@hotel-erp/utils";
import { CheckCircle2, AlertCircle, Info, AlertTriangle, X } from "lucide-react";

/**
 * Toast — premium notifications.
 *
 * Stacks bottom-right. Subtle slide-up animation. Auto-dismisses
 * after 5 seconds. Manual close on the X button.
 *
 * Variants:
 *   success  → emerald
 *   error    → ruby
 *   info     → royal blue
 *   warning  → amber
 */
interface ToastItem {
  id: string;
  variant: "success" | "error" | "info" | "warning";
  title?: string;
  message: string;
}

interface ToastContextValue {
  toast: (t: Omit<ToastItem, "id">) => void;
  success: (message: string, title?: string) => void;
  error: (message: string, title?: string) => void;
  info: (message: string, title?: string) => void;
  warning: (message: string, title?: string) => void;
}

const ToastContext = React.createContext<ToastContextValue | null>(null);

export function useToast(): ToastContextValue {
  const ctx = React.useContext(ToastContext);
  if (!ctx) throw new Error("useToast must be used inside <ToastProvider>");
  return ctx;
}

const ICONS = {
  success: <CheckCircle2 className="h-5 w-5 text-emerald-600" />,
  error: <AlertCircle className="h-5 w-5 text-ruby-600" />,
  info: <Info className="h-5 w-5 text-royal-600" />,
  warning: <AlertTriangle className="h-5 w-5 text-amber-600" />,
} as const;

const STYLES = {
  success: "border-emerald-200 bg-emerald-50/80",
  error: "border-ruby-200 bg-ruby-50/80",
  info: "border-royal-200 bg-royal-50/80",
  warning: "border-amber-200 bg-amber-50/80",
} as const;

export function ToastProvider({ children }: { children: React.ReactNode }) {
  const [items, setItems] = React.useState<ToastItem[]>([]);

  const dismiss = React.useCallback((id: string) => {
    setItems((prev) => prev.filter((t) => t.id !== id));
  }, []);

  const push = React.useCallback(
    (t: Omit<ToastItem, "id">) => {
      const id =
        typeof crypto !== "undefined" && "randomUUID" in crypto
          ? crypto.randomUUID()
          : `t-${Date.now()}-${Math.random()}`;
      setItems((prev) => [...prev, { ...t, id }]);
      window.setTimeout(() => dismiss(id), 5000);
    },
    [dismiss],
  );

  const value = React.useMemo<ToastContextValue>(
    () => ({
      toast: push,
      success: (message, title) => push({ variant: "success", message, title }),
      error: (message, title) => push({ variant: "error", message, title }),
      info: (message, title) => push({ variant: "info", message, title }),
      warning: (message, title) => push({ variant: "warning", message, title }),
    }),
    [push],
  );

  return (
    <ToastContext.Provider value={value}>
      {children}
      <div
        aria-live="polite"
        aria-atomic="true"
        className="pointer-events-none fixed bottom-6 right-6 z-50 flex w-96 max-w-[calc(100vw-3rem)] flex-col gap-2"
      >
        {items.map((t) => (
          <div
            key={t.id}
            role="status"
            className={cn(
              "pointer-events-auto flex items-start gap-3 rounded-lg border bg-canvas p-4 shadow-overlay backdrop-blur-md animate-slide-up",
              STYLES[t.variant],
            )}
          >
            <div className="mt-0.5 shrink-0">{ICONS[t.variant]}</div>
            <div className="flex-1 min-w-0">
              {t.title && (
                <p className="text-sm font-medium tracking-tight text-ink-900">
                  {t.title}
                </p>
              )}
              <p className="text-sm text-ink-700 leading-relaxed">{t.message}</p>
            </div>
            <button
              type="button"
              onClick={() => dismiss(t.id)}
              aria-label="Fermer"
              className="shrink-0 rounded-md p-1 text-ink-400 transition-colors hover:bg-ink-100 hover:text-ink-900"
            >
              <X className="h-4 w-4" />
            </button>
          </div>
        ))}
      </div>
    </ToastContext.Provider>
  );
}
