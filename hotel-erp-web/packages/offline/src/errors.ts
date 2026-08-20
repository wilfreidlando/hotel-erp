/**
 * Erreur typée levée par un repository PowerSync dont le domaine
 * n'a pas (encore) de circuit de remontée fonctionnel — chantier 5,
 * Lot 1 (ADR-0050). Une écriture locale ne s'ouvre jamais tant que
 * sa remontée n'est pas prouvée (règle O14) ; en attendant, le
 * repository refuse explicitement plutôt que d'écrire dans le vide.
 *
 * La couche écran traduit cette erreur dans l'état "hors-ligne"
 * obligatoire (`.claude/rules/interfaces.md`) avec un message en
 * langage métier (FR/EN, jamais ce message technique) — le texte
 * affiché vit dans les traductions de l'écran, pas ici.
 */
export class OfflineWriteNotYetSupportedError extends Error {
  public constructor(public readonly domain: string) {
    super(`Offline write not yet supported for domain: ${domain}`);
    this.name = "OfflineWriteNotYetSupportedError";
  }
}
