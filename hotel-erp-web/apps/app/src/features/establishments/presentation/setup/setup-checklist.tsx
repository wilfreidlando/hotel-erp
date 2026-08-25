"use client";

import Link from "next/link";
import { Card, CardContent, StatusBadge } from "@/presentation/primitives";
import {
  REQUIREMENT_STATE_LABELS,
  REQUIREMENT_STATE_VARIANTS,
} from "../../status-variants";
import type { EstablishmentSetupView } from "@hotel-erp/api-client";

type SetupRequirement = EstablishmentSetupView["checklist"][number];

/**
 * Chantier 16 — Vague 3 (UI premium). Retouche visuelle (25 août
 * 2026, retour utilisateur : « pas de card sur les sections »).
 *
 * Élément signature de la page : la **timeline verticale** des six
 * pré-requis P1 — numéro d'étape en chasse fixe, rail continu quand
 * l'étape précédente est remplie, pointillé sinon. Chaque étape est
 * désormais **une carte à part entière**, dont le poids visuel porte
 * l'état plutôt qu'une simple couleur de puce :
 *
 *  - **À renseigner** (l'action attendue) : carte pleine — contour et
 *    ombre visibles, celle qui attire l'œil.
 *  - **Renseigné** : carte `flat` — reçue, sans relief, l'attention
 *    doit passer à la suite.
 *  - **Bloqué** : carte `outline` — presque transparente, signale que
 *    l'étape n'est pas encore atteignable.
 *
 * Aucune couleur saturée nouvelle : gold/coral restent réservés à
 * l'action primaire et au compteur de progression (D-041/D-044,
 * `setup-header.tsx`) — le relief vient de l'épaisseur de la carte,
 * pas d'un accent de couleur supplémentaire.
 *
 * Référence : ADR-0043 §3.3, processus P1 §3-8.
 */

interface Props {
  items: ReadonlyArray<SetupRequirement>;
  allComplete: boolean;
}

export function SetupChecklist({ items, allComplete }: Props) {
  return (
    <section aria-labelledby="checklist-title" className="mt-10">
      <h2 id="checklist-title" className="text-section-title text-ink-900">
        Ordre de mise en exploitation
      </h2>
      <p className="mt-2 text-body text-ink-muted max-w-2xl">
        Les six pré-requis ci-dessous sont vérifiés par construction. Tant qu'ils ne
        sont pas tous remplis, l'établissement ne peut pas être activé.
      </p>

      <ol
        className="mt-8 relative"
        aria-label="Pré-requis de mise en exploitation"
      >
        {items.map((item, index) => (
          <ChecklistRow
            key={item.id}
            item={item}
            isLast={index === items.length - 1}
            isPreviousComplete={
              index === 0 || items[index - 1]!.state === "complete"
            }
          />
        ))}
      </ol>
    </section>
  );
}

function ChecklistRow({
  item,
  isLast,
  isPreviousComplete,
}: {
  item: SetupRequirement;
  isLast: boolean;
  isPreviousComplete: boolean;
}) {
  const isComplete = item.state === "complete";
  const isBlocked = item.state === "blocked";

  const railClass = isComplete
    ? "bg-emerald-500/60"
    : isPreviousComplete
    ? "bg-[repeating-linear-gradient(to_bottom,var(--line)_0_4px,transparent_4px_8px)]"
    : "bg-line";

  const cardVariant = isComplete ? "flat" : isBlocked ? "outline" : "default";

  return (
    <li className="relative grid grid-cols-[3rem_1fr] gap-x-6 pb-6 last:pb-0">
      <div className="relative flex flex-col items-center">
        <StepBadge stepNumber={item.stepNumber} state={item.state} />
        {!isLast ? (
          <span
            aria-hidden="true"
            className={`absolute top-10 left-1/2 -translate-x-1/2 w-px h-[calc(100%-2.5rem)] ${railClass}`}
          />
        ) : null}
      </div>

      <Card variant={cardVariant} className="group">
        <CardContent className="py-5">
          <div className="flex items-start justify-between gap-6">
            <div className="min-w-0 flex-1">
              <div className="flex items-center gap-3 flex-wrap">
                <h3
                  className={`text-section-title transition-colors ${
                    isComplete ? "text-ink-900" : "text-ink-800 group-hover:text-ink-900"
                  }`}
                >
                  {item.title}
                </h3>
                <StatusBadge
                  label={
                    REQUIREMENT_STATE_LABELS[item.state] ?? item.state
                  }
                  variant={
                    REQUIREMENT_STATE_VARIANTS[item.state] ?? "neutral"
                  }
                  dot
                />
              </div>
              <p className="mt-1.5 text-body text-ink-muted max-w-2xl">
                {item.description}
              </p>

              {item.counters.length > 0 ? (
                <dl className="mt-4 flex flex-wrap gap-x-8 gap-y-3">
                  {item.counters.map((counter) => (
                    <div key={counter.label}>
                      <dt className="text-mention uppercase tracking-[0.06em] text-ink-muted">
                        {counter.label}
                      </dt>
                      <dd className="mt-0.5 font-mono text-figure-lg text-ink-900 tabular-nums">
                        {counter.value}
                        {counter.hint ? (
                          <span className="ml-1.5 text-mention text-ink-500 font-sans font-normal">
                            {counter.hint}
                          </span>
                        ) : null}
                      </dd>
                    </div>
                  ))}
                </dl>
              ) : null}
            </div>

            <Link
              href={item.actionHref}
              aria-disabled={isBlocked}
              tabIndex={isBlocked ? -1 : undefined}
              className={`shrink-0 h-10 px-4 rounded-md border text-label font-medium inline-flex items-center gap-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-gold-500 focus-visible:ring-offset-2 focus-visible:ring-offset-paper transition-colors ${
                isComplete
                  ? "border-line text-ink-700 hover:bg-paper-sunken"
                  : isBlocked
                  ? "border-line text-ink-400 bg-paper-sunken cursor-not-allowed pointer-events-none"
                  : "border-gold-500/40 text-gold-700 hover:bg-gold-50"
              }`}
            >
              {item.actionLabel}
              <ArrowRightIcon className="size-3.5" aria-hidden="true" />
            </Link>
          </div>
        </CardContent>
      </Card>
    </li>
  );
}

function StepBadge({
  stepNumber,
  state,
}: {
  stepNumber: string;
  state: SetupRequirement["state"];
}) {
  const isComplete = state === "complete";
  const isBlocked = state === "blocked";

  return (
    <div
      aria-hidden="true"
      className={`relative z-10 size-10 rounded-full flex items-center justify-center font-mono text-label font-semibold tabular-nums border ${
        isComplete
          ? "bg-emerald-500 text-ink-50 border-emerald-600"
          : isBlocked
          ? "bg-paper-sunken text-ink-400 border-line"
          : "bg-paper text-ink-700 border-line-strong"
      }`}
    >
      {isComplete ? <CheckIcon className="size-4" /> : stepNumber}
    </div>
  );
}

function ArrowRightIcon({ className = "" }: { className?: string }) {
  return (
    <svg
      xmlns="http://www.w3.org/2000/svg"
      fill="none"
      viewBox="0 0 24 24"
      strokeWidth="2"
      stroke="currentColor"
      className={className}
      aria-hidden="true"
    >
      <path strokeLinecap="round" strokeLinejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
    </svg>
  );
}

function CheckIcon({ className = "" }: { className?: string }) {
  return (
    <svg
      xmlns="http://www.w3.org/2000/svg"
      fill="none"
      viewBox="0 0 24 24"
      strokeWidth="3"
      stroke="currentColor"
      className={className}
      aria-hidden="true"
    >
      <path strokeLinecap="round" strokeLinejoin="round" d="m4.5 12.75 6 6 9-13.5" />
    </svg>
  );
}
