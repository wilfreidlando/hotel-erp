"use client";

import Link from "next/link";
import { StatusBadge } from "@/presentation/primitives";
import type { EstablishmentSetupView } from "@hotel-erp/api-client";
import {
  ESTABLISHMENT_STATUS_LABELS,
  ESTABLISHMENT_STATUS_VARIANTS,
} from "../../status-variants";

type EstablishmentSummary = EstablishmentSetupView["establishment"];

/**
 * Chantier 16 — Vague 3 (UI premium).
 *
 * Header de la page de mise en exploitation. Trois éléments :
 *
 *  1. Identité de l'établissement (nom commercial, raison sociale,
 *     pays, classement, devise) — gros plan typographique.
 *  2. Compteur de progression (X/6) en chasse fixe — lisible d'un
 *     coup d'œil, conforme à D-041 §3.2 (« Les chiffres ont leur
 *     propre voix »).
 *  3. Bandeau d'actions : Activer (primaire) · Mettre en pause
 *     (secondaire, visible seulement si actif).
 *
 * Direction visuelle D-041/D-044 : couleur saturée (gold/coral)
 * **réservée à l'action primaire quand activable** et au compteur
 * de progression. Tout le reste est encre neutre sur papier.
 *
 * Référence : ADR-0043 §3.3.
 */

interface Props {
  establishment: EstablishmentSummary;
  completedCount: number;
  totalCount: number;
  allComplete: boolean;
  isStale: boolean;
  staleSince: Date | null;
  onActivate: () => void;
  onPause: () => void;
  onRetry: () => void;
}

export function SetupHeader({
  establishment,
  completedCount,
  totalCount,
  allComplete,
  isStale,
  staleSince,
  onActivate,
  onPause,
  onRetry,
}: Props) {
  const canActivate =
    allComplete &&
    (establishment.status === "draft" || establishment.status === "paused");
  const canPause = establishment.status === "active";

  return (
    <header className="border-b border-line pb-8">
      <div className="flex items-start justify-between gap-12">
        <div className="flex-1 min-w-0">
          <p className="text-mention uppercase tracking-[0.08em] text-ink-muted font-medium">
            Mise en exploitation
          </p>
          <h1 className="mt-3 text-page-title text-ink-900 truncate">
            {establishment.name}
          </h1>
          {establishment.legal_name ? (
            <p className="mt-1.5 text-body text-ink-muted truncate">
              {establishment.legal_name}
            </p>
          ) : null}
          <dl className="mt-5 flex flex-wrap gap-x-8 gap-y-2 text-mention">
            <div>
              <dt className="text-ink-muted uppercase tracking-wide">Pays</dt>
              <dd className="font-mono text-ink-700 mt-0.5">
                {establishment.country_code}
              </dd>
            </div>
            <div>
              <dt className="text-ink-muted uppercase tracking-wide">Devise</dt>
              <dd className="font-mono text-ink-700 mt-0.5">
                {establishment.currency}
              </dd>
            </div>
            {establishment.star_rating !== null ? (
              <div>
                <dt className="text-ink-muted uppercase tracking-wide">Classement</dt>
                <dd className="font-mono text-ink-700 mt-0.5">
                  {establishment.star_rating}★
                </dd>
              </div>
            ) : null}
            <div>
              <dt className="text-ink-muted uppercase tracking-wide">Statut</dt>
              <dd className="mt-0.5">
                <StatusBadge
                  label={
                    ESTABLISHMENT_STATUS_LABELS[establishment.status] ??
                    establishment.status
                  }
                  variant={
                    ESTABLISHMENT_STATUS_VARIANTS[establishment.status] ??
                    "muted"
                  }
                  dot
                />
              </dd>
            </div>
          </dl>
        </div>

        <div className="flex flex-col items-end gap-6 shrink-0">
          <ProgressCounter
            completed={completedCount}
            total={totalCount}
            allComplete={allComplete}
          />
          <div className="flex items-center gap-2">
            {canActivate ? (
              <button
                type="button"
                onClick={onActivate}
                className="h-10 px-5 rounded-md bg-gold-500 text-ink-50 text-label font-medium hover:bg-gold-600 active:bg-gold-700 transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-gold-500 focus-visible:ring-offset-2 focus-visible:ring-offset-paper"
              >
                Activer l'établissement
              </button>
            ) : null}
            {canPause ? (
              <button
                type="button"
                onClick={onPause}
                className="h-10 px-5 rounded-md border border-line-strong text-ink-700 text-label font-medium hover:bg-paper-sunken transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-gold-500 focus-visible:ring-offset-2 focus-visible:ring-offset-paper"
              >
                Mettre en pause
              </button>
            ) : null}
          </div>
        </div>
      </div>

      {isStale && staleSince ? (
        <div className="mt-6 rounded-md border border-amber-500/30 bg-amber-100/40 px-4 py-2.5 text-mention text-ink-700 flex items-center justify-between gap-3">
          <span>
            Informations potentiellement périmées (snapshot {Math.round((Date.now() - staleSince.getTime()) / 1000)}&nbsp;s).
          </span>
          <button
            type="button"
            onClick={onRetry}
            className="text-gold-600 font-medium hover:underline focus:outline-none focus-visible:underline"
          >
            Actualiser
          </button>
        </div>
      ) : null}
    </header>
  );
}

function ProgressCounter({
  completed,
  total,
  allComplete,
}: {
  completed: number;
  total: number;
  allComplete: boolean;
}) {
  return (
    <div className="text-right">
      <p className="text-mention uppercase tracking-[0.08em] text-ink-muted font-medium">
        Pré-requis
      </p>
      <p
        className={`mt-2 font-mono text-[2.25rem] leading-none tabular-nums ${
          allComplete ? "text-emerald-600" : "text-ink-900"
        }`}
      >
        <span className="font-semibold">{String(completed).padStart(2, "0")}</span>
        <span className="text-ink-400">/</span>
        <span>{String(total).padStart(2, "0")}</span>
      </p>

      <div
        className="mt-3 flex items-center gap-1.5 justify-end"
        aria-hidden="true"
      >
        {Array.from({ length: total }, (_, i) => (
          <span
            key={i}
            className={`block h-1.5 w-6 rounded-full transition-colors ${
              i < completed
                ? allComplete
                  ? "bg-emerald-500"
                  : "bg-gold-500"
                : "bg-paper-sunken"
            }`}
          />
        ))}
      </div>

      <p className="mt-1.5 text-mention text-ink-muted">
        {allComplete ? "Mise en exploitation prête" : "Renseignés"}
      </p>
    </div>
  );
}
