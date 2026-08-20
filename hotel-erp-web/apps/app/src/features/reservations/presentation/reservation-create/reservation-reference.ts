/**
 * Référence de réservation — générée côté client, à l'instar de la
 * clé d'idempotence (offline-first : le poste doit pouvoir nommer sa
 * réservation sans aller-retour réseau). Aucun générateur serveur
 * n'existe pour ce champ (`CreateReservationRequest.reference` est
 * `required` et jamais dérivé côté serveur, contrairement à la
 * numérotation des factures — M30-10 — qui, elle, passe par
 * `DocumentSequence`). Format aligné sur celui déjà utilisé par
 * `ReservationFactory` (tests) : `RES-` + 8 caractères alphanumériques.
 */
export function generateReservationReference(): string {
  const alphabet = "ABCDEFGHJKLMNPQRSTUVWXYZ23456789";
  let suffix = "";
  for (let i = 0; i < 8; i++) {
    suffix += alphabet[Math.floor(Math.random() * alphabet.length)];
  }
  return `RES-${suffix}`;
}
