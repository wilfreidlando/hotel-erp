"use client";

import { useSessionContext } from "@/application/session/session-provider";
import { hasEstablishmentRole } from "@hotel-erp/auth";

/**
 * `useHasEstablishmentRole(["head_receptionist", "director"])` —
 * reflète côté client une porte serveur qui gate directement par rôle
 * plutôt que par permission catalogue
 * ({@see RequiresEstablishmentRole} côté API — ex. M9-27 dérogation
 * de liste noire à la création d'une réservation, M9-13 au
 * check-in). Distinct de `usePermission()` : pas de slug de
 * permission catalogue pour ces gardes, le serveur vérifie
 * directement `User::hasRoleOnEstablishment()`.
 *
 * Règle : **fail-closed**, comme `usePermission`. Sans session ou
 * sans rôle actif correspondant sur l'établissement courant, retourne
 * `false` — le champ conditionné par ce hook ne doit jamais être
 * proposé à un utilisateur qui serait de toute façon refusé (403) par
 * le serveur.
 *
 * @example
 *   const canWaiveBlacklist = useHasEstablishmentRole(["head_receptionist", "director"]);
 */
export function useHasEstablishmentRole(roleSlugs: readonly string[]): boolean {
  const { session } = useSessionContext();
  return hasEstablishmentRole(session, roleSlugs);
}
