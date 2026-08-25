/**
 * Chantier 29 (suite) — pays/devise à la création d'un établissement.
 *
 * Avant que l'établissement existe, aucune devise configurée n'est
 * disponible (`useCurrencyConversion()` ne peut rien résoudre — il
 * n'y a pas encore d'`establishment_id`). Le choix du pays sert donc
 * de pré-remplissage de la devise, le temps que l'établissement porte
 * sa propre configuration `currencies` (M6).
 *
 * Cette liste était dupliquée dans trois écrans (`add-hotel-sheet.tsx`,
 * `signup-wizard.tsx`, `establishment-form-sheet.tsx`), avec des
 * contenus divergents : deux copies omettaient entièrement le
 * Cameroun — pourtant le premier pays d'exploitation du produit
 * (AGENTS.md) — et défaussaient sur France/EUR par défaut ; l'une
 * d'elles indiquait même "CA": "USD" pour le Canada (faux — CAD).
 * Source unique désormais, alignée sur la zone CEMAC (XAF) en
 * priorité, la zone UEMOA (XOF) ensuite.
 */

export interface CountryOption {
  code: string;
  label: string;
  currency: string;
  timezone: string;
}

export const COUNTRIES: CountryOption[] = [
  // Zone CEMAC (franc CFA XAF) — Cameroun en premier, marché cible.
  { code: "CM", label: "Cameroun", currency: "XAF", timezone: "Africa/Douala" },
  { code: "GA", label: "Gabon", currency: "XAF", timezone: "Africa/Libreville" },
  { code: "CG", label: "Congo", currency: "XAF", timezone: "Africa/Brazzaville" },
  { code: "TD", label: "Tchad", currency: "XAF", timezone: "Africa/Ndjamena" },
  { code: "CF", label: "République centrafricaine", currency: "XAF", timezone: "Africa/Bangui" },
  { code: "GQ", label: "Guinée équatoriale", currency: "XAF", timezone: "Africa/Malabo" },
  // Zone UEMOA (franc CFA XOF) — devise ISO distincte du XAF.
  { code: "SN", label: "Sénégal", currency: "XOF", timezone: "Africa/Dakar" },
  { code: "CI", label: "Côte d'Ivoire", currency: "XOF", timezone: "Africa/Abidjan" },
  // Maghreb.
  { code: "MA", label: "Maroc", currency: "MAD", timezone: "Africa/Casablanca" },
  { code: "TN", label: "Tunisie", currency: "TND", timezone: "Africa/Tunis" },
  // Marchés hors périmètre actuel, conservés pour compatibilité.
  { code: "FR", label: "France", currency: "EUR", timezone: "Europe/Paris" },
  { code: "BE", label: "Belgique", currency: "EUR", timezone: "Europe/Brussels" },
  { code: "CH", label: "Suisse", currency: "CHF", timezone: "Europe/Zurich" },
  { code: "GB", label: "Royaume-Uni", currency: "GBP", timezone: "Europe/London" },
  { code: "US", label: "États-Unis", currency: "USD", timezone: "America/New_York" },
  { code: "CA", label: "Canada", currency: "CAD", timezone: "America/Toronto" },
];

export const DEFAULT_COUNTRY_CODE = "CM";
export const DEFAULT_CURRENCY_CODE = "XAF";
