"use client";

import { useSessionContext } from "@/application/session/session-provider";
import { hasPermission } from "@hotel-erp/auth";

/**
 * `usePermission(slug)` — équivalent front de `User::can()` côté Laravel.
 *
 * Étape 1 fondation rôles (chantier 17, 17 août 2026) : ce hook
 * ferme la consommation des permissions effectives hydratées par
 * `GET /auth/me` (cf. `Session.permissions`). Avant ce hook, l'UI
 * devait refaire un round-trip serveur par écran (ou pire,
 * désactiver un bouton « à l'aveugle » via `useState` sans
 * contrat de permission).
 *
 * Règle : **fail-closed**. Si la session est vide ou si les
 * permissions ne sont pas encore chargées, retourne `false` — un
 * bouton ne s'affiche jamais par défaut. Pour un bouton critique
 * qui DOIT être caché par sécurité, ajouter `<Permission fallback={null}>`
 * ou conditionner explicitement le rendu sur la valeur.
 *
 * Pour les pages où l'utilisateur DOIT voir l'action désactivée (et
 * pas simplement absente), utiliser `useHasPermission()` qui
 * retourne `true`/`false` sans neutre.
 *
 * @example
 *   const canAssign = usePermission("establishment.room.assign");
 *   if (!canAssign) return null;
 *   return <button>Assigner</button>;
 *
 * @example
 *   const can = useHasPermission("establishment.room.update");
 *   return <button disabled={!can}>Modifier</button>;
 */
export function usePermission(slug: string): boolean {
  const { session } = useSessionContext();
  return hasPermission(session, slug);
}

/**
 * Variante `true`/`false` sans neutre : la permission n'est
 * jamais « inconnue », elle est reconnue absente. À utiliser quand
 * un bouton critique doit pouvoir afficher son état désactivé.
 */
export function useHasPermission(slug: string): boolean {
  return usePermission(slug);
}
