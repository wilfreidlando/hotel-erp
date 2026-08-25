"use client";

/**
 * Combobox — single-select with a built-in typeahead.
 *
 * Wraps the native `<select>` pattern but renders an input that
 * filters options client-side. Same accessibility surface as a select
 * (arrow keys, Enter to confirm) plus the bonus of being searchable
 * — critical when the list grows past ~10 entries (warehouses,
 * categories, suppliers).
 *
 * The list is keyboard-navigable. The input shows the current
 * label as plain text once a value is picked; the dropdown is only
 * revealed when the input is focused. Empties on Escape.
 *
 * Pass `nullable` to allow the user to clear the choice (renders an
 * "— Aucun —" entry at the top).
 */

import * as React from "react";
import { Check, ChevronsUpDown, X } from "lucide-react";
import { cn } from "@hotel-erp/utils";

export interface ComboboxOption {
  value: string;
  label: string;
  disabled?: boolean;
  description?: string;
}

interface ComboboxProps {
  value: string;
  onChange: (v: string) => void;
  options: ComboboxOption[];
  /** Placeholder when empty. */
  placeholder?: string;
  /** Optional explanatory tooltip — surfaced as the title attribute. */
  description?: string;
  /** Allow the user to clear the choice (renders a "—" entry). */
  nullable?: boolean;
  /** Disable the input. */
  disabled?: boolean;
  /** Error message displayed under the input. */
  error?: string;
  className?: string;
}

export function Combobox({
  value,
  onChange,
  options,
  placeholder = "Sélectionner…",
  description,
  nullable = false,
  disabled = false,
  error,
  className,
}: ComboboxProps) {
  const [open, setOpen] = React.useState(false);
  const [query, setQuery] = React.useState("");
  const inputRef = React.useRef<HTMLInputElement>(null);
  const listRef = React.useRef<HTMLUListElement>(null);
  const [highlighted, setHighlighted] = React.useState(0);

  const selected = options.find((o) => o.value === value);

  // Reset query when the selection changes externally (e.g. after
  // a backend roundtrip).
  React.useEffect(() => {
    setQuery("");
  }, [value]);

  const filtered = React.useMemo(() => {
    const needle = query.trim().toLowerCase();
    if (needle === "") return options;
    return options.filter(
      (o) =>
        o.label.toLowerCase().includes(needle) ||
        (o.description?.toLowerCase().includes(needle) ?? false),
    );
  }, [options, query]);

  React.useEffect(() => {
    setHighlighted(0);
  }, [filtered.length]);

  // Close the popover when the input loses focus.
  React.useEffect(() => {
    if (!open) return;
    const onDoc = (e: MouseEvent) => {
      if (
        inputRef.current &&
        !inputRef.current.parentElement?.parentElement?.contains(e.target as Node)
      ) {
        setOpen(false);
        setQuery("");
      }
    };
    document.addEventListener("mousedown", onDoc);
    return () => document.removeEventListener("mousedown", onDoc);
  }, [open]);

  function commit(v: string) {
    onChange(v);
    setOpen(false);
    setQuery("");
    inputRef.current?.blur();
  }

  function onKeyDown(e: React.KeyboardEvent<HTMLInputElement>) {
    if (e.key === "Escape") {
      setOpen(false);
      setQuery("");
      return;
    }
    if (e.key === "ArrowDown") {
      e.preventDefault();
      setOpen(true);
      setHighlighted((h) => Math.min(h + 1, filtered.length - 1));
      return;
    }
    if (e.key === "ArrowUp") {
      e.preventDefault();
      setHighlighted((h) => Math.max(h - 1, 0));
      return;
    }
    if (e.key === "Enter") {
      e.preventDefault();
      const opt = filtered[highlighted];
      if (opt) commit(opt.value);
      return;
    }
    if (e.key === "Backspace" && !query && value && nullable) {
      commit("");
    }
  }

  return (
    <div className={cn("relative w-full", className)} title={description}>
      <div className="relative">
        <input
          ref={inputRef}
          type="text"
          role="combobox"
          aria-expanded={open}
          aria-controls="combobox-listbox"
          aria-autocomplete="list"
          autoComplete="off"
          disabled={disabled}
          value={open ? query : selected?.label ?? ""}
          placeholder={selected ? undefined : placeholder}
          onChange={(e) => {
            setQuery(e.target.value);
            if (!open) setOpen(true);
          }}
          onFocus={() => {
            setOpen(true);
            setQuery("");
          }}
          onKeyDown={onKeyDown}
          className={cn(
            "w-full rounded-md border border-ink-200 bg-canvas px-3 py-2 pr-9 text-sm",
            "focus:border-gold-500 focus:outline-none focus:ring-2 focus:ring-gold-500/20",
            disabled && "opacity-50 cursor-not-allowed",
            error && "border-ruby-300",
          )}
        />
        <div className="pointer-events-none absolute inset-y-0 right-2 flex items-center gap-1">
          {value && nullable && !disabled && (
            <button
              type="button"
              tabIndex={-1}
              onMouseDown={(e) => {
                e.preventDefault();
                commit("");
              }}
              className="pointer-events-auto rounded p-0.5 text-ink-400 hover:text-ink-700"
              aria-label="Effacer la sélection"
            >
              <X className="h-3.5 w-3.5" />
            </button>
          )}
          <ChevronsUpDown className="h-4 w-4 text-ink-400" />
        </div>
      </div>
      {open && filtered.length > 0 && (
        <ul
          ref={listRef}
          id="combobox-listbox"
          role="listbox"
          className="absolute z-50 mt-1 max-h-60 w-full overflow-auto rounded-md border border-ink-200 bg-canvas py-1 shadow-elevated"
        >
          {filtered.map((opt, idx) => (
            <li
              key={opt.value}
              role="option"
              aria-selected={opt.value === value}
              onMouseDown={(e) => {
                e.preventDefault();
                if (!opt.disabled) commit(opt.value);
              }}
              onMouseEnter={() => setHighlighted(idx)}
              className={cn(
                "flex cursor-pointer items-center justify-between px-3 py-1.5 text-sm",
                idx === highlighted && "bg-canvas-subtle",
                opt.disabled && "opacity-40 cursor-not-allowed",
              )}
            >
              <span className="truncate">
                {opt.label}
                {opt.description && (
                  <span className="ml-2 text-xs text-ink-500">
                    {opt.description}
                  </span>
                )}
              </span>
              {opt.value === value && (
                <Check className="h-3.5 w-3.5 text-gold-600" />
              )}
            </li>
          ))}
        </ul>
      )}
      {open && filtered.length === 0 && (
        <p className="absolute z-50 mt-1 w-full rounded-md border border-ink-200 bg-canvas px-3 py-2 text-xs text-ink-500 shadow-elevated">
          Aucun résultat pour « {query} ».
        </p>
      )}
      {error && (
        <p className="mt-1 text-xs text-ruby-600">{error}</p>
      )}
    </div>
  );
}