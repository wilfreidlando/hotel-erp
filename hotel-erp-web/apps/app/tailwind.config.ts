import type { Config } from "tailwindcss";

/**
 * Hotel ERP — Design tokens.
 *
 * Source : docs/03-developpement/direction-visuelle.md (D-041, arrêtée).
 * « L'interface est un instrument, pas une vitrine. Sa beauté vient de
 * la précision, pas de l'ornement. »
 *
 * Deux partis pris :
 * - La couleur saturée est réservée à l'information d'état (statuts
 *   de chambre, signaux). Le reste de l'interface est neutre.
 * - Tout chiffre porteur de sens (montant, numéro de chambre, heure,
 *   référence) s'affiche en chasse fixe (IBM Plex Mono).
 *
 * Les valeurs de couleur vivent dans app/globals.css comme variables
 * CSS (:root clair, [data-theme="dark"] sombre) — ce fichier les
 * référence, il ne les duplique pas, pour que la bascule de thème
 * n'exige aucun changement ici.
 */
const config: Config = {
  darkMode: ["selector", '[data-theme="dark"]'],
  content: [
    "./app/**/*.{ts,tsx}",
    "./src/**/*.{ts,tsx}",
  ],
  theme: {
    extend: {
      colors: {
        // Encre — texte, boutons primaires (pleins, jamais colorés)
        ink: {
          DEFAULT: "var(--ink)",
          muted: "var(--ink-muted)",
          faint: "var(--ink-faint)",
        },
        // Papier — fonds
        paper: {
          DEFAULT: "var(--paper)",
          raised: "var(--paper-raised)",
          sunken: "var(--paper-sunken)",
        },
        // Trait — séparateurs et contours
        line: {
          DEFAULT: "var(--line)",
          strong: "var(--line-strong)",
        },
        // Statuts de chambre — fixés sémantiquement, jamais réutilisés ailleurs
        room: {
          "vacant-clean": "var(--room-vacant-clean)",
          "vacant-inspected": "var(--room-vacant-inspected)",
          "vacant-dirty": "var(--room-vacant-dirty)",
          cleaning: "var(--room-cleaning)",
          "occupied-clean": "var(--room-occupied-clean)",
          "occupied-dirty": "var(--room-occupied-dirty)",
          blocked: "var(--room-blocked)",
          "out-of-service": "var(--room-out-of-service)",
        },
        // Signaux — seule autre famille de couleur saturée autorisée
        signal: {
          attention: "var(--signal-attention)",
          danger: "var(--signal-danger)",
          confirmation: "var(--signal-confirmation)",
        },
      },
      fontFamily: {
        // Titres et texte : IBM Plex Sans. Chiffres porteurs de sens : IBM Plex Mono.
        sans: ['"IBM Plex Sans"', "system-ui", "sans-serif"],
        mono: ['"IBM Plex Mono"', "ui-monospace", "monospace"],
      },
      fontSize: {
        // Échelle BUREAU (direction-visuelle §4.4)
        "page-title": ["1.75rem", { lineHeight: "2.125rem", letterSpacing: "-0.01em", fontWeight: "600" }],
        "section-title": ["1.25rem", { lineHeight: "1.75rem", letterSpacing: "-0.005em", fontWeight: "600" }],
        "body": ["0.875rem", { lineHeight: "1.375rem", fontWeight: "400" }],
        "label": ["0.8125rem", { lineHeight: "1.125rem", fontWeight: "500" }],
        "mention": ["0.75rem", { lineHeight: "1rem", fontWeight: "400" }],
        "figure": ["0.875rem", { lineHeight: "1.375rem", fontWeight: "400" }],
        "figure-lg": ["1.25rem", { lineHeight: "1.625rem", fontWeight: "600" }],
        // Échelle TERMINAL — plus grande de 21% sur le texte courant,
        // cibles tactiles ; à utiliser exclusivement dans la surface
        // terminal (S3 — pas une variante responsive du bureau).
        "term-page-title": ["2.125rem", { lineHeight: "2.5rem", letterSpacing: "-0.01em", fontWeight: "600" }],
        "term-section-title": ["1.5rem", { lineHeight: "2rem", letterSpacing: "-0.005em", fontWeight: "600" }],
        "term-body": ["1.0625rem", { lineHeight: "1.625rem", fontWeight: "400" }],
        "term-label": ["0.9375rem", { lineHeight: "1.375rem", fontWeight: "500" }],
        "term-mention": ["0.875rem", { lineHeight: "1.25rem", fontWeight: "400" }],
        "term-figure": ["1.0625rem", { lineHeight: "1.625rem", fontWeight: "400" }],
        "term-figure-lg": ["1.75rem", { lineHeight: "2.125rem", fontWeight: "600" }],
      },
      borderRadius: {
        control: "6px",
        card: "10px",
        panel: "14px",
      },
      spacing: {
        // Bureau : base 8. Terminal : base 12 (préfixe term-*).
        "0.5": "2px",
        "1": "4px",
        "2": "8px",
        "3": "12px",
        "4": "16px",
        "5": "20px",
        "6": "24px",
        "8": "32px",
        "10": "40px",
        "12": "48px",
        "16": "64px",
        "20": "80px",
        "24": "96px",
        "term-3": "12px",
        "term-4": "16px",
        "term-5": "20px",
        "term-6": "24px",
      },
      minHeight: {
        target: "32px", // cible d'interaction bureau
        "term-target": "48px", // cible d'interaction terminal
        "term-target-primary": "56px", // action principale terminal
      },
      minWidth: {
        target: "32px",
        "term-target": "48px",
        "term-target-primary": "56px",
      },
      boxShadow: {
        // Élévation : trait avant ombre. L'ombre est réservée à ce qui
        // flotte réellement (dialogue, panneau latéral).
        elevated: "0 1px 3px rgba(18, 22, 26, 0.06), 0 4px 8px rgba(18, 22, 26, 0.04)",
        overlay: "0 4px 12px rgba(18, 22, 26, 0.10), 0 16px 32px rgba(18, 22, 26, 0.08)",
      },
      transitionDuration: {
        "80": "80ms",
        "160": "160ms",
        "180": "180ms",
      },
      keyframes: {
        fadeIn: {
          from: { opacity: "0" },
          to: { opacity: "1" },
        },
      },
      animation: {
        // Mouvement quasi nul (direction-visuelle §4.7) — seuls usages
        // fonctionnels autorisés : changement d'état, apparition de
        // panneau. Pas d'apparition au défilement, pas de décor.
        "fade-in": "fadeIn 160ms ease-out",
      },
    },
  },
  plugins: [],
};

export default config;
