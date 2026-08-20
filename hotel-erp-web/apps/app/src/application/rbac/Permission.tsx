"use client";

import type { ReactNode } from "react";
import { usePermission } from "@/application/rbac/usePermission";

/**
 * `<Permission slug="establishment.room.assign">…</Permission>` —
 * gate de rendu qui n'affiche son `children` que si l'utilisateur
 * courant a la permission catalogue dans son périmètre RBAC.
 *
 * Étape 1 fondation rôles (chantier 17, 17 août 2026) : composant
 * à utiliser pour masquer un bouton dont l'absence de permission
 * doit être **silencieuse** (vs. `useHasPermission()` + `disabled`
 * pour un bouton qui doit afficher son état).
 *
 * Le `fallback` est rendu si l'utilisateur n'a pas la permission. Default
 * `null` (rien n'est rendu). Si vous avez besoin d'un placeholder
 * discret (typiquement un tooltip d'explication), passer un
 * `fallback` explicite.
 *
 * ⚠ Règle UI/UX (ui-ux.md §8) : aucun texte technique n'est
 * visible. On préférera un fallback vide ou un placeholder muet
 * (`"—"`) à un message du type « Permission manquante » qui relèverait
 * du jargon.
 *
 * @example
 *   <Permission slug="establishment.room.assign">
 *     <button>Assigner la chambre</button>
 *   </Permission>
 *
 * @example
 *   <Permission slug="establishment.room.update" fallback={<span className="text-ink-400">—</span>}>
 *     <button>Modifier</button>
 *   </Permission>
 */
export function Permission({
  slug,
  fallback = null,
  children,
}: {
  /** Slug de permission catalogue (`Permission` enum backend). */
  slug: string;
  /** Rendu si l'utilisateur n'a pas la permission. Défaut : `null`. */
  fallback?: ReactNode;
  children: ReactNode;
}) {
  return <>{usePermission(slug) ? children : fallback}</>;
}
