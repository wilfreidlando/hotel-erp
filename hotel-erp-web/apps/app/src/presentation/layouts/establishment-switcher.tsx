"use client";

import * as React from "react";
import Link from "next/link";
import { useRouter } from "next/navigation";
import { Building2, Check, ChevronsUpDown, Layers, Plus } from "lucide-react";
import { cn } from "@hotel-erp/utils";
import { useSessionContext } from "@/application/session/session-provider";
import { setActiveEstablishment, useEstablishmentId } from "@hotel-erp/state";
import type { UserEstablishmentBinding } from "@hotel-erp/domain-types";

/**
 * Establishment switcher — appears in the backoffice topbar.
 *
 * Lets an owner who manages multiple establishments jump between
 * them. Switching:
 *   1. Updates the in-memory `useEstablishmentId()` store (which
 *      the BackofficeLayout already reads from the session).
 *   2. Persists the new id on the session so a refresh keeps the
 *      choice.
 *   3. Hard-reloads the current page so every TanStack Query
 *      refetches with the new X-Establishment-Id header.
 *
 * Only renders when the authenticated user has > 1 active
 * establishment. Single-tenant users see a static label instead
 * (so the UI still shows which hotel they're in).
 */
export function EstablishmentSwitcher() {
  const { session, hydrated, setEstablishment } = useSessionContext();
  const activeId = useEstablishmentId();
  const router = useRouter();
  const [open, setOpen] = React.useState(false);
  const [busy, setBusy] = React.useState(false);
  const ref = React.useRef<HTMLDivElement>(null);

  const list: UserEstablishmentBinding[] = React.useMemo(() => {
    const establishments = session?.user.establishments ?? [];
    return establishments
      .filter((e) => e.active !== false)
      .slice()
      .sort((a, b) => a.name.localeCompare(b.name, "fr"));
  }, [session]);

  const active = React.useMemo(
    () => list.find((e) => e.id === activeId) ?? list[0] ?? null,
    [list, activeId],
  );

  React.useEffect(() => {
    function onClickOutside(e: MouseEvent): void {
      if (!ref.current) return;
      if (!ref.current.contains(e.target as Node)) setOpen(false);
    }
    if (open) {
      document.addEventListener("mousedown", onClickOutside);
      return () => document.removeEventListener("mousedown", onClickOutside);
    }
    return undefined;
  }, [open]);

  if (!hydrated) return null;
  if (list.length === 0) return null;

  const handleSelect = async (id: string) => {
    if (id === activeId) {
      setOpen(false);
      return;
    }
    setBusy(true);
    try {
      // Push to the in-memory state store (consumed by HttpClient
      // header + every page that calls useEstablishmentId()).
      setActiveEstablishment(id);
      // Persist on the session (localStorage) so the choice survives
      // a refresh.
      await setEstablishment(id);
      setOpen(false);
      // Hard-reload the current route so every query refetches.
      router.refresh();
    } finally {
      setBusy(false);
    }
  };

  if (list.length === 1 && active) {
    return (
      <div
        className="flex items-center gap-2 rounded-md border border-ink-100 bg-canvas-subtle/60 px-3 py-1.5 text-sm"
        title="Établissement courant"
      >
        <Building2 className="h-4 w-4 text-gold-600" aria-hidden />
        <span className="max-w-[180px] truncate font-medium text-ink-900">
          {active.name}
        </span>
      </div>
    );
  }

  return (
    <div ref={ref} className="relative">
      <button
        type="button"
        onClick={() => setOpen((v) => !v)}
        disabled={busy}
        aria-haspopup="listbox"
        aria-expanded={open}
        className={cn(
          "flex items-center gap-2 rounded-md border border-ink-100 bg-canvas px-3 py-1.5 text-sm transition-colors",
          "hover:border-gold-300 hover:bg-canvas-subtle",
          "focus:border-gold-500 focus:outline-none focus:ring-2 focus:ring-gold-500/20",
          busy && "opacity-60",
        )}
      >
        <Building2 className="h-4 w-4 text-gold-600" aria-hidden />
        <span className="max-w-[180px] truncate font-medium text-ink-900">
          {active?.name ?? "Choisir…"}
        </span>
        <ChevronsUpDown
          className="h-3.5 w-3.5 text-ink-400"
          aria-hidden
        />
      </button>

      {open && (
        <div
          role="listbox"
          aria-label="Vos établissements"
          className="absolute right-0 top-full z-30 mt-2 w-72 overflow-hidden rounded-lg border border-ink-100 bg-canvas shadow-elevated"
        >
          <p className="px-4 py-2 text-[10px] font-medium uppercase tracking-[0.2em] text-ink-400">
            Établissements ({list.length})
          </p>
          <ul className="max-h-72 overflow-y-auto py-1">
            {list.map((e) => {
              const isActive = e.id === activeId;
              return (
                <li key={e.id}>
                  <button
                    type="button"
                    onClick={() => void handleSelect(e.id)}
                    role="option"
                    aria-selected={isActive}
                    className={cn(
                      "flex w-full items-center gap-3 px-4 py-2 text-left text-sm transition-colors",
                      "hover:bg-canvas-subtle",
                      isActive && "bg-gold-50",
                    )}
                  >
                    <Building2
                      className={cn(
                        "h-4 w-4 shrink-0",
                        isActive ? "text-gold-600" : "text-ink-400",
                      )}
                      aria-hidden
                    />
                    <span className="min-w-0 flex-1">
                      <span className="block truncate font-medium text-ink-900">
                        {e.name}
                      </span>
                      {e.role && (
                        <span className="block text-[10px] uppercase tracking-wider text-ink-500">
                          {e.role}
                        </span>
                      )}
                    </span>
                    {isActive && (
                      <Check className="h-4 w-4 text-gold-600" aria-hidden />
                    )}
                  </button>
                </li>
              );
            })}
          </ul>
          {list.length >= 2 && session.user.group_id && (
            <Link
              href="/group/dashboard"
              onClick={() => setOpen(false)}
              className="flex items-center gap-2 border-t border-ink-100 bg-canvas-subtle/40 px-4 py-2.5 text-xs font-medium text-gold-700 hover:bg-canvas-subtle"
            >
              <Layers className="h-3.5 w-3.5" aria-hidden />
              Vue groupe (tous les hôtels)
            </Link>
          )}
          <Link
            href="/establishments"
            onClick={() => setOpen(false)}
            className="flex items-center gap-2 border-t border-ink-100 px-4 py-2.5 text-xs font-medium text-ink-600 hover:bg-canvas-subtle"
          >
            <Plus className="h-3.5 w-3.5" aria-hidden />
            Gérer les établissements
          </Link>
        </div>
      )}
    </div>
  );
}
