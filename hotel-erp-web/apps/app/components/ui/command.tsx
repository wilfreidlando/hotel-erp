"use client";

import * as React from "react";
import { Search } from "lucide-react";
import { cn } from "@/lib/utils";

/**
 * Command palette — keyboard-first action launcher.
 *
 * The component is a controlled list overlay: the caller provides
 * the items + a way to run them, the palette handles filtering,
 * keyboard navigation (↑/↓/Enter/Escape), and the visual treatment.
 *
 * Implementation note: we deliberately do NOT use `cmdk` (a great
 * library, but an extra dep). This minimal version covers the same
 * UX (filter + keyboard nav + groups) for ~120 lines, easy to audit
 * and customize.
 *
 * Accessibility:
 *   - role="dialog" + aria-modal="true"
 *   - role="combobox" on the input, role="listbox" on the results
 *   - aria-activedescendant points at the currently-highlighted item
 *   - aria-selected on each option
 *
 * Usage:
 *   const [open, setOpen] = useState(false);
 *   useEffect(() => {
 *     const onKey = (e) => {
 *       if ((e.metaKey || e.ctrlKey) && e.key === 'k') {
 *         e.preventDefault(); setOpen(o => !o);
 *       }
 *     };
 *     document.addEventListener('keydown', onKey);
 *     return () => document.removeEventListener('keydown', onKey);
 *   }, []);
 *   return (
 *     <CommandPalette
 *       open={open} onClose={() => setOpen(false)}
 *       groups={[
 *         { id: 'nav', label: 'Navigation', items: [
 *           { id: 'dashboard', label: 'Dashboard', shortcut: 'G D', onSelect: () => router.push('/dashboard') },
 *         ] },
 *       ]}
 *     />
 *   );
 */

export interface CommandItem {
  id: string;
  label: string;
  description?: string;
  shortcut?: string;
  keywords?: string[];
  /** Render a small icon at the left of the row. */
  icon?: React.ReactNode;
  onSelect: () => void;
  /** When true, the item is rendered but cannot be selected. */
  disabled?: boolean;
}

export interface CommandGroup {
  id: string;
  label?: string;
  items: CommandItem[];
}

export interface CommandPaletteProps {
  open: boolean;
  onClose: () => void;
  groups: CommandGroup[];
  /** Placeholder for the search input. */
  placeholder?: string;
  /** Optional title shown in the header. */
  title?: string;
}

function scoreItem(item: CommandItem, needle: string): number {
  if (!needle) return 1;
  const hay = `${item.label} ${item.description ?? ""} ${(item.keywords ?? []).join(" ")}`.toLowerCase();
  if (hay.includes(needle)) {
    if (item.label.toLowerCase().startsWith(needle)) return 100;
    if (item.label.toLowerCase().includes(needle)) return 50;
    return 10;
  }
  return 0;
}

export function CommandPalette({ open, onClose, groups, placeholder, title }: CommandPaletteProps) {
  const [query, setQuery] = React.useState("");
  const [activeIndex, setActiveIndex] = React.useState(0);
  const inputRef = React.useRef<HTMLInputElement | null>(null);
  const listRef = React.useRef<HTMLDivElement | null>(null);
  const previouslyFocusedRef = React.useRef<HTMLElement | null>(null);

  // Build the flat list of matching items, in display order.
  const filteredGroups = React.useMemo(() => {
    const needle = query.toLowerCase().trim();
    return groups
      .map((g) => ({
        ...g,
        items: g.items
          .map((it) => ({ item: it, score: scoreItem(it, needle) }))
          .filter((x) => x.score > 0)
          .sort((a, b) => b.score - a.score)
          .map((x) => x.item),
      }))
      .filter((g) => g.items.length > 0);
  }, [groups, query]);

  const flatItems = React.useMemo(() => filteredGroups.flatMap((g) => g.items), [filteredGroups]);

  // Reset on open / query change.
  React.useEffect(() => {
    if (open) {
      setQuery("");
      setActiveIndex(0);
      previouslyFocusedRef.current = document.activeElement as HTMLElement | null;
      const id = window.setTimeout(() => inputRef.current?.focus(), 0);
      const previousOverflow = document.body.style.overflow;
      document.body.style.overflow = "hidden";
      return () => {
        window.clearTimeout(id);
        document.body.style.overflow = previousOverflow;
        previouslyFocusedRef.current?.focus?.();
      };
    }
  }, [open]);

  // Keep activeIndex in range when the filter changes.
  React.useEffect(() => {
    setActiveIndex((i) => Math.min(Math.max(0, i), Math.max(0, flatItems.length - 1)));
  }, [flatItems.length]);

  const onKeyDown = (e: React.KeyboardEvent<HTMLDivElement>) => {
    if (e.key === "Escape") {
      e.preventDefault();
      onClose();
      return;
    }
    if (e.key === "ArrowDown") {
      e.preventDefault();
      setActiveIndex((i) => (flatItems.length === 0 ? 0 : (i + 1) % flatItems.length));
    } else if (e.key === "ArrowUp") {
      e.preventDefault();
      setActiveIndex((i) => (flatItems.length === 0 ? 0 : (i - 1 + flatItems.length) % flatItems.length));
    } else if (e.key === "Enter") {
      e.preventDefault();
      const it = flatItems[activeIndex];
      if (it && !it.disabled) {
        it.onSelect();
        onClose();
      }
    }
  };

  if (!open) return null;

  // Compute the flat index for each rendered item.
  let runningIndex = 0;

  return (
    <div className="fixed inset-0 z-50 flex items-start justify-center p-4 pt-[10vh]">
      {/* Backdrop */}
      <div
        className="absolute inset-0 bg-black/40 backdrop-blur-sm"
        onClick={onClose}
        aria-hidden
      />
      {/* Panel */}
      <div
        className="relative w-full max-w-xl overflow-hidden rounded-xl border bg-[var(--color-surface)] shadow-elevated"
        style={{ borderColor: "var(--color-border)" }}
        role="dialog"
        aria-modal="true"
        aria-label={title ?? "Command palette"}
        onKeyDown={onKeyDown}
      >
        <header
          className="flex items-center gap-2 border-b px-4"
          style={{ borderColor: "var(--color-border)" }}
        >
          <Search className="h-4 w-4" style={{ color: "var(--color-ink-3)" }} aria-hidden />
          <input
            ref={inputRef}
            type="search"
            value={query}
            onChange={(e) => setQuery(e.target.value)}
            placeholder={placeholder ?? "Rechercher une action, une page…"}
            role="combobox"
            aria-expanded
            aria-controls="command-listbox"
            aria-activedescendant={flatItems[activeIndex] ? `cmd-${flatItems[activeIndex]!.id}` : undefined}
            className="h-12 flex-1 bg-transparent text-sm outline-none placeholder:text-[var(--color-ink-3)]"
            style={{ color: "var(--color-ink)" }}
          />
          <kbd
            className="rounded border px-1.5 py-0.5 text-[10px] font-mono"
            style={{ borderColor: "var(--color-border)", color: "var(--color-ink-3)" }}
          >
            Esc
          </kbd>
        </header>

        <div
          ref={listRef}
          id="command-listbox"
          role="listbox"
          className="max-h-[60vh] overflow-y-auto p-2"
          aria-label={title ?? "Command results"}
        >
          {filteredGroups.length === 0 ? (
            <div className="px-3 py-10 text-center text-sm" style={{ color: "var(--color-ink-3)" }}>
              Aucun résultat
            </div>
          ) : (
            filteredGroups.map((group) => (
              <div key={group.id} className="mb-1 last:mb-0">
                {group.label && (
                  <div
                    className="px-2 pb-1 pt-2 text-[10px] font-semibold uppercase tracking-widest"
                    style={{ color: "var(--color-ink-3)" }}
                  >
                    {group.label}
                  </div>
                )}
                {group.items.map((item) => {
                  const flatIndex = runningIndex++;
                  const isActive = flatIndex === activeIndex;
                  return (
                    <button
                      key={item.id}
                      id={`cmd-${item.id}`}
                      type="button"
                      role="option"
                      aria-selected={isActive}
                      disabled={item.disabled}
                      onClick={() => {
                        if (item.disabled) return;
                        item.onSelect();
                        onClose();
                      }}
                      onMouseEnter={() => setActiveIndex(flatIndex)}
                      className={cn(
                        "flex w-full items-center gap-3 rounded-md px-2 py-2 text-left text-sm transition-colors",
                        "focus-visible:outline-none",
                        isActive
                          ? "bg-[var(--color-accent-soft)] text-[var(--color-accent-hover)]"
                          : "text-[var(--color-ink)]",
                        item.disabled && "cursor-not-allowed opacity-50",
                      )}
                    >
                      {item.icon && (
                        <span aria-hidden className="shrink-0">
                          {item.icon}
                        </span>
                      )}
                      <span className="flex-1 truncate">
                        <span className="block truncate">{item.label}</span>
                        {item.description && (
                          <span className="block truncate text-xs" style={{ color: "var(--color-ink-3)" }}>
                            {item.description}
                          </span>
                        )}
                      </span>
                      {item.shortcut && (
                        <kbd
                          className="hidden shrink-0 rounded border px-1.5 py-0.5 text-[10px] font-mono sm:inline-block"
                          style={{ borderColor: "var(--color-border)", color: "var(--color-ink-3)" }}
                        >
                          {item.shortcut}
                        </kbd>
                      )}
                    </button>
                  );
                })}
              </div>
            ))
          )}
        </div>
      </div>
    </div>
  );
}
