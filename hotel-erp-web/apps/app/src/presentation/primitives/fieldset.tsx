"use client";

import * as React from "react";
import { cn } from "@/utils/cn";

/**
 * D-102d — Primitive Fieldset.
 *
 * Regroupe visuellement un sous-ensemble de champs dans un form de
 * politique. Avant : grille plate sans hiérarchie. Après : 2 à 4
 * sous-blocs nommés par form, lisibles au premier coup d'œil.
 *
 * `<fieldset>` natif est utilisé pour l'accessibilité (les lecteurs
 * d'écran annoncent la `<legend>` au focus du premier champ du
 * bloc). Le styling est calqué sur les primitives `Card` du
 * design system (border ink-100, padding 4, fond canvas-subtle).
 */
export function Fieldset({
  legend,
  description,
  className,
  children,
}: {
  legend: string;
  description?: string;
  className?: string;
  children: React.ReactNode;
}) {
  return (
    <fieldset
      className={cn(
        "rounded-md border border-ink-100 bg-canvas-subtle/40 px-4 py-3",
        className,
      )}
    >
      <legend className="px-1 text-xs font-medium uppercase tracking-wider text-ink-700">
        {legend}
      </legend>
      {description && (
        <p className="mb-3 text-xs text-ink-500">{description}</p>
      )}
      <div className="space-y-3">{children}</div>
    </fieldset>
  );
}