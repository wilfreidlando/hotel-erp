"use client";

import * as React from "react";
import Link from "next/link";
import { Layers } from "lucide-react";
import { cn } from "@hotel-erp/utils";
import { useSessionContext } from "@/application/session/session-provider";

/**
 * D-088 — Bouton "Vue groupe" dans le topbar du backoffice.
 *
 * Avant : l'utilisateur devait ouvrir le sélecteur d'établissement (clic
 * sur le nom de l'hôtel en haut à gauche) ET scroller en bas de la
 * liste pour trouver un petit lien "Vue groupe (tous les hôtels)".
 * Peu découvrable, surtout sur mobile.
 *
 * Maintenant : un bouton dédié à côté du sélecteur, visible en
 * permanence, qui mène directement à `/group/dashboard`. Affiché
 * seulement pour les users qui ont un `group_id` (les autres — staff
 * d'un seul hôtel sans rôle groupe — n'ont pas de groupe vers lequel
 * revenir).
 */
export function GroupShortcut() {
  const { session } = useSessionContext();
  if (!session?.user.group_id) return null;

  return (
    <Link
      href="/group/dashboard"
      prefetch={false}
      aria-label="Vue groupe (tous les hôtels)"
      title="Vue groupe (tous les hôtels)"
      className={cn(
        "inline-flex h-9 items-center gap-1.5 rounded-md border border-ink-200 bg-canvas px-3 text-xs font-medium text-ink-700",
        "transition-colors hover:border-gold-500 hover:bg-gold-50 hover:text-gold-800",
        "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold-500/40",
      )}
    >
      <Layers className="h-3.5 w-3.5" aria-hidden />
      <span className="hidden sm:inline">Vue groupe</span>
    </Link>
  );
}
