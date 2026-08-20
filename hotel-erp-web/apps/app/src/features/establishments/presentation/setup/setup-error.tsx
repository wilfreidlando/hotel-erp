"use client";

import Link from "next/link";

/**
 * Chantier 16 — Vague 3 (UI premium).
 *
 * État d'erreur. Cinq variantes explicites (cf. ui-ux.md §2) :
 *   - network    → réessayer, message en langage métier
 *   - forbidden  → retour aux établissements, pas de retry
 *   - not_found  → retour aux établissements, pas de retry
 *   - stale      → actualisation proposée (couvert par SetupHeader)
 *   - unknown    → réessayer, message court
 *
 * Conformément à ui-ux.md §2 : erreurs en **langage métier**, pas
 * de jargon technique, action possible affichée.
 *
 * Les libellés sont définis dans `error-messages.ts` — aucune
 * chaîne en dur dans le composant.
 */

type ErrorKind = "network" | "forbidden" | "not_found" | "stale" | "unknown";

interface Props {
  kind: ErrorKind;
  message: string;
  onRetry: () => void;
}

import { ERROR_TITLES, canRetryErrorKind } from "./error-messages";

export function SetupError({ kind, message, onRetry }: Props) {
  const retryable = canRetryErrorKind(kind);

  return (
    <div className="mx-auto max-w-3xl px-8 py-16">
      <div className="rounded-lg border border-line bg-paper-raised p-8 text-center">
        <div
          aria-hidden="true"
          className={`mx-auto size-12 rounded-full flex items-center justify-center ${
            kind === "forbidden" || kind === "not_found"
              ? "bg-paper-sunken text-ink-500"
              : "bg-ruby-50 text-ruby-600"
          }`}
        >
          <ErrorIcon className="size-6" />
        </div>
        <h1 className="mt-5 text-section-title text-ink-900">
          {ERROR_TITLES[kind]}
        </h1>
        <p className="mt-2 text-body text-ink-muted max-w-md mx-auto">{message}</p>
        <div className="mt-6 flex items-center justify-center gap-3">
          {retryable ? (
            <button
              type="button"
              onClick={onRetry}
              className="h-10 px-4 rounded-md bg-gold-500 text-ink-50 text-label font-medium hover:bg-gold-600 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-gold-500 focus-visible:ring-offset-2 focus-visible:ring-offset-paper-raised"
            >
              Réessayer
            </button>
          ) : null}
          <Link
            href="/establishments"
            className="h-10 px-4 inline-flex items-center rounded-md border border-line-strong text-label font-medium text-ink-700 hover:bg-paper-sunken transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-gold-500 focus-visible:ring-offset-2 focus-visible:ring-offset-paper-raised"
          >
            Retour aux établissements
          </Link>
        </div>
      </div>
    </div>
  );
}

function ErrorIcon({ className = "" }: { className?: string }) {
  return (
    <svg
      xmlns="http://www.w3.org/2000/svg"
      fill="none"
      viewBox="0 0 24 24"
      strokeWidth="1.75"
      stroke="currentColor"
      className={className}
      aria-hidden="true"
    >
      <path
        strokeLinecap="round"
        strokeLinejoin="round"
        d="M12 9v3.75m9-.75a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9 3.75h.008v.008H12v-.008Z"
      />
    </svg>
  );
}
