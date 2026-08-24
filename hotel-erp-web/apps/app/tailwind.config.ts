import type { Config } from "tailwindcss";

/**
 * Hotel ERP — Design tokens.
 *
 * Source : docs/00-vision/journal-decisions.md#d-044 (« Ember »,
 * supersède D-043). Reproduction fidèle des jetons OKLCh du gabarit
 * de référence, sous les noms de classes existants.
 *
 * Partis pris :
 * - `gold` porte l'accent de marque corail-brique (--primary Ember).
 *   Les statuts de chambre et les signaux gardent leur propre palette
 *   sémantique, distincte de l'accent.
 * - Le rail de navigation (`rail-*`) SUIT le thème (D-044 décision 2) —
 *   il n'est plus constant (annule D-043 décision 2).
 * - Tout chiffre porteur de sens (montant, numéro de chambre, heure,
 *   référence) s'affiche en chasse fixe (Geist Mono).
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
        ink: {
          DEFAULT: "var(--ink)",
          muted: "var(--ink-muted)",
          faint: "var(--ink-faint)",
          50: "var(--ink-50)",
          100: "var(--ink-100)",
          200: "var(--ink-200)",
          300: "var(--ink-300)",
          400: "var(--ink-400)",
          500: "var(--ink-500)",
          600: "var(--ink-600)",
          700: "var(--ink-700)",
          800: "var(--ink-800)",
          900: "var(--ink-900)",
          950: "var(--ink-950)",
        },
        canvas: {
          DEFAULT: "var(--canvas)",
          subtle: "var(--canvas-subtle)",
        },
        paper: {
          DEFAULT: "var(--paper)",
          raised: "var(--paper-raised)",
          sunken: "var(--paper-sunken)",
        },
        ivory: {
          50: "var(--ivory-50)",
          200: "var(--ivory-200)",
          300: "var(--ivory-300)",
          400: "var(--ivory-400)",
        },
        line: {
          DEFAULT: "var(--line)",
          strong: "var(--line-strong)",
        },
        // Laiton — accent de marque (D-043 décision 1). Réservé aux
        // boutons primaires, liens actifs, hero KPI — jamais au statut.
        gold: {
          50: "var(--gold-50)", 100: "var(--gold-100)", 200: "var(--gold-200)",
          300: "var(--gold-300)", 400: "var(--gold-400)", 500: "var(--gold-500)",
          600: "var(--gold-600)", 700: "var(--gold-700)", 800: "var(--gold-800)",
          900: "var(--gold-900)",
        },
        // Cuir caramel — accent secondaire (D-043 décision 1).
        brown: {
          50: "var(--brown-50)", 100: "var(--brown-100)", 300: "var(--brown-300)",
          500: "var(--brown-500)", 700: "var(--brown-700)",
        },
        // Rail de navigation — constant, ne bascule pas avec le thème.
        rail: {
          DEFAULT: "var(--rail)",
          raised: "var(--rail-raised)",
          active: "var(--rail-active)",
          line: "var(--rail-line)",
          ink: "var(--rail-ink)",
          "ink-soft": "var(--rail-ink-soft)",
          gold: "var(--rail-gold)",
        },
        onGold: "var(--on-gold)",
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
        // Signaux — seule autre famille de couleur saturée autorisée hors marque
        signal: {
          attention: "var(--signal-attention)",
          danger: "var(--signal-danger)",
          confirmation: "var(--signal-confirmation)",
        },
        ruby: {
          50: "var(--ruby-50)", 100: "var(--ruby-100)", 400: "var(--ruby-400)",
          500: "var(--ruby-500)", 600: "var(--ruby-600)", 700: "var(--ruby-700)",
        },
        emerald: {
          50: "var(--emerald-50)", 100: "var(--emerald-100)", 400: "var(--emerald-400)",
          500: "var(--emerald-500)", 600: "var(--emerald-600)", 700: "var(--emerald-700)",
        },
        amber: {
          100: "var(--amber-100)", 500: "var(--amber-500)",
        },
      },
      fontFamily: {
        // D-044 — Geist Sans/Mono (texte, titres, chiffres). Ember n'a
        // pas de face display distincte : .font-display réutilise Geist Sans.
        sans: ["var(--font-geist-sans)", "system-ui", "sans-serif"],
        mono: ["var(--font-geist-mono)", "ui-monospace", "monospace"],
        display: ["var(--font-geist-sans)", "system-ui", "sans-serif"],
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
        // Échelle DISPLAY — moments de titre en `font-display` (Fraunces,
        // D-043 décision 4). Hero de connexion, en-têtes de marque
        // uniquement — jamais un titre d'écran courant (page-title suffit).
        micro: ["0.6875rem", { lineHeight: "1rem", letterSpacing: "0.08em", fontWeight: "500" }],
        "display-sm": ["1.75rem", { lineHeight: "2.125rem", letterSpacing: "-0.01em", fontWeight: "600" }],
        "display-md": ["2.25rem", { lineHeight: "2.625rem", letterSpacing: "-0.01em", fontWeight: "600" }],
        "display-lg": ["3rem", { lineHeight: "3.375rem", letterSpacing: "-0.015em", fontWeight: "500" }],
        "display-xl": ["3.75rem", { lineHeight: "4rem", letterSpacing: "-0.02em", fontWeight: "300" }],
      },
      borderRadius: {
        // D-044 — calé sur --radius: .75rem (12px) du gabarit Ember.
        control: "8px",
        card: "12px",
        panel: "16px",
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
        // D-044 — épaisseur de carte au repos (`card`), accentuée au
        // survol/emphase (`elevated`), réservée aux éléments flottants
        // (`overlay` : dialogue, panneau latéral).
        card: "var(--shadow-card)",
        elevated: "var(--shadow-elevated)",
        overlay: "var(--shadow-overlay)",
        gold: "0 8px 20px -8px rgba(173, 124, 52, 0.45)",
        // Alias — plusieurs composants référençaient `shadow-soft`,
        // jamais défini depuis D-041 (jeton mort, silencieusement
        // sans effet). Même valeur que `card`.
        soft: "var(--shadow-card)",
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
        slideInRight: {
          from: { transform: "translateX(100%)" },
          to: { transform: "translateX(0)" },
        },
        slideInLeft: {
          from: { transform: "translateX(-100%)" },
          to: { transform: "translateX(0)" },
        },
      },
      animation: {
        // Mouvement quasi nul (direction-visuelle §4.7) — seuls usages
        // fonctionnels autorisés : changement d'état, apparition de
        // panneau. Pas d'apparition au défilement, pas de décor.
        "fade-in": "fadeIn 160ms ease-out",
        "slide-in-right": "slideInRight 220ms cubic-bezier(0.2, 0, 0, 1)",
        "slide-in-left": "slideInLeft 220ms cubic-bezier(0.2, 0, 0, 1)",
      },
    },
  },
  plugins: [],
};

export default config;
