"use client";

import { useState } from "react";

/**
 * Chantier 16 — Vague 3 (UI premium).
 *
 * Dialogue de mise en pause d'un établissement. Deux champs :
 *
 *  - `Motif` — texte obligatoire, persisté dans `establishments.paused_reason`
 *    (M1-14, ET-29 traçabilité).
 *  - `Date de réouverture prévue` — date optionnelle, déclenche la
 *    commande planifiée `establishments:reactivate-paused` (M1-15).
 *    Si non renseignée, la réouverture est 100% manuelle.
 *
 * Conformité à P6 et U11 : confirmation explicite avant toute action
 * impactant le cycle de vie. Direction visuelle D-044 — accent
 * gold/coral réservé à l'action de confirmation.
 */

interface Props {
  open: boolean;
  establishmentName: string;
  onClose: () => void;
  onConfirm: (reason: string, reopenAt: string | null) => void | Promise<void>;
}

export function SetupPauseDialog({ open, establishmentName, onClose, onConfirm }: Props) {
  const [reason, setReason] = useState("");
  const [reopenAt, setReopenAt] = useState("");
  const [submitting, setSubmitting] = useState(false);
  const [error, setError] = useState<string | null>(null);

  if (!open) return null;

  const reasonTrimmed = reason.trim();
  const isValid = reasonTrimmed.length >= 3;

  const handleConfirm = async () => {
    if (!isValid || submitting) return;
    setSubmitting(true);
    setError(null);
    try {
      await onConfirm(reasonTrimmed, reopenAt || null);
      setReason("");
      setReopenAt("");
    } catch (err: unknown) {
      const message =
        typeof err === "object" && err !== null && "message" in err
          ? String((err as { message?: unknown }).message)
          : "Mise en pause impossible.";
      setError(message);
    } finally {
      setSubmitting(false);
    }
  };

  return (
    <div
      className="fixed inset-0 z-50 flex items-center justify-center bg-ink-950/40 backdrop-blur-sm animate-[dialog-fade-in_160ms_ease-out]"
      role="dialog"
      aria-modal="true"
      aria-labelledby="pause-dialog-title"
    >
      <div className="w-full max-w-md bg-paper-raised rounded-lg border border-line shadow-lg overflow-hidden animate-[dialog-rise-in_160ms_ease-out]">
        <header className="px-6 py-4 border-b border-line">
          <h2 id="pause-dialog-title" className="text-section-title text-ink-900">
            Mettre en pause
          </h2>
          <p className="mt-1 text-body text-ink-muted">
            {establishmentName} ne recevra plus de nouvelles réservations. Les
            réservations confirmées seront signalées à traiter.
          </p>
        </header>

        <div className="px-6 py-5 space-y-4">
          <div>
            <label htmlFor="pause-reason" className="block text-label text-ink-700 mb-1.5">
              Motif <span className="text-ruby-600" aria-hidden="true">*</span>
            </label>
            <textarea
              id="pause-reason"
              value={reason}
              onChange={(e) => setReason(e.target.value)}
              rows={3}
              required
              minLength={3}
              maxLength={512}
              placeholder="Fermeture saisonnière, travaux, cessation d'activité…"
              className="w-full px-3 py-2 rounded-md border border-line-strong bg-paper text-body text-ink-900 placeholder:text-ink-400 focus:outline-none focus:ring-2 focus:ring-gold-500 focus:border-gold-500 transition-colors"
            />
            {!isValid && reason.length > 0 ? (
              <p className="mt-1.5 text-mention text-ruby-600">
                Indiquez un motif d'au moins 3 caractères.
              </p>
            ) : null}
          </div>

          <div>
            <label htmlFor="pause-reopen" className="block text-label text-ink-700 mb-1.5">
              Date de réouverture prévue{" "}
              <span className="text-mention text-ink-500">(optionnelle)</span>
            </label>
            <input
              id="pause-reopen"
              type="date"
              value={reopenAt}
              onChange={(e) => setReopenAt(e.target.value)}
              min={new Date().toISOString().slice(0, 10)}
              className="w-full h-10 px-3 rounded-md border border-line-strong bg-paper text-body font-mono text-ink-900 focus:outline-none focus:ring-2 focus:ring-gold-500 focus:border-gold-500 transition-colors"
            />
            <p className="mt-1.5 text-mention text-ink-muted">
              Si renseignée, l'établissement rouvre automatiquement à cette date.
            </p>
          </div>

          {error ? (
            <p className="rounded-md bg-ruby-50 border border-ruby-500/30 px-3 py-2 text-mention text-ruby-700">
              {error}
            </p>
          ) : null}
        </div>

        <footer className="px-6 py-4 border-t border-line flex items-center justify-end gap-2 bg-paper-sunken">
          <button
            type="button"
            onClick={onClose}
            disabled={submitting}
            className="h-10 px-4 rounded-md text-label font-medium text-ink-700 hover:bg-paper transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-gold-500 focus-visible:ring-offset-2 focus-visible:ring-offset-paper-sunken"
          >
            Annuler
          </button>
          <button
            type="button"
            onClick={handleConfirm}
            disabled={!isValid || submitting}
            className="h-10 px-4 rounded-md bg-gold-500 text-ink-50 text-label font-medium hover:bg-gold-600 active:bg-gold-700 transition-colors disabled:bg-ink-300 disabled:cursor-not-allowed focus:outline-none focus-visible:ring-2 focus-visible:ring-gold-500 focus-visible:ring-offset-2 focus-visible:ring-offset-paper-sunken"
          >
            {submitting ? "Mise en pause…" : "Confirmer la pause"}
          </button>
        </footer>
      </div>
    </div>
  );
}
