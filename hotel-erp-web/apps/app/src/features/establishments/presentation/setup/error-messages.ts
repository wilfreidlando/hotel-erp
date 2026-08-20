/**
 * Libellés et règles du composant d'erreur (chantier 16).
 *
 * Aucune chaîne de libellé ou décision de comportement n'est en dur
 * dans `setup-error.tsx` — ce fichier est la source de vérité pour
 * les erreurs UI de l'écran de mise en exploitation.
 */

export type ErrorKind = "network" | "forbidden" | "not_found" | "stale" | "unknown";

export const ERROR_TITLES: Record<ErrorKind, string> = {
  network: "Connexion impossible",
  forbidden: "Accès non autorisé",
  not_found: "Établissement introuvable",
  stale: "Informations périmées",
  unknown: "Une erreur est survenue",
};

/**
 * Indique si une catégorie d'erreur autorise un bouton « Réessayer ».
 * network et unknown : oui (la situation peut se résoudre).
 * forbidden et not_found : non (le bouton n'aidera pas).
 * stale : géré par `SetupHeader` (bouton « Actualiser » séparé).
 */
export function canRetryErrorKind(kind: ErrorKind): boolean {
  return kind === "network" || kind === "unknown";
}
