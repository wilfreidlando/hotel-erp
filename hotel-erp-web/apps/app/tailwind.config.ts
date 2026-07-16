import type { Config } from "tailwindcss";

/**
 * Hotel ERP design tokens.
 *
 * Hospitality-grade palette: warm off-white surfaces, neutral grays
 * with a slight warm cast, and a single warm gold accent that reads
 * "boutique hotel" rather than "tech startup". Inspired by Mews,
 * Cloudbeds and Airbnb for hosts — but more editorial and refined.
 *
 * Every color is exposed both as a CSS custom property (via
 * `app/globals.css`) and as a Tailwind color (so component code
 * can use `bg-surface-2` or `text-ink-3` interchangeably).
 *
 * ## Custom animations
 *
 * We deliberately do NOT install `tailwindcss-animate` (the popular
 * shadcn-ui companion plugin). The components here only need a handful
 * of bespoke animations, all defined as plain CSS keyframes in
 * `app/globals.css` (`@keyframes sheet-in`, `@keyframes shimmer`,
 * `@keyframes terminal-progress`). Adding the plugin would balloon
 * the CSS bundle for utilities we don't use.
 */
const config: Config = {
  // Class-based dark mode so we can drive it from
  // `components/theme/theme-provider.tsx` (light / dark / system) and
  // apply the `.dark` class on `<html>` before hydration. The default
  // Tailwind `media` strategy would not work with our localStorage-
  // backed toggle + system fallback combo.
  darkMode: "class",
  content: [
    "./app/**/*.{ts,tsx}",
    "./components/**/*.{ts,tsx}",
    "./.storybook/**/*.{ts,tsx}",
    "../../packages/ui/src/**/*.{ts,tsx}",
  ],
  theme: {
    extend: {
      colors: {
        // ─── Surfaces ──────────────────────────────────────────────
        bg: "#FAFAF7",
        surface: "#FFFFFF",
        "surface-2": "#F4F1EC",
        border: "#E5E1D8",

        // ─── Ink (text) ────────────────────────────────────────────
        ink: "#1A1A1A",
        "ink-2": "#4A4A4A",
        "ink-3": "#8A8A8A",

        // ─── Accent — warm gold ────────────────────────────────────
        accent: {
          DEFAULT: "#B8915F",
          hover: "#A37F4D",
          soft: "#F5EFE5",
        },

        // ─── Semantic ──────────────────────────────────────────────
        success: "#2F6F4E",
        warning: "#B07A1F",
        danger: "#A33D2C",

        // ─── Back-compat for existing components ───────────────────
        primary: {
          50: "#F5EFE5",
          100: "#E8DBC1",
          200: "#D6BD8C",
          300: "#C7A06A",
          400: "#B8915F",
          500: "#A37F4D",
          600: "#8A6C3F",
          700: "#6E5530",
          800: "#503D22",
          900: "#332615",
        },
      },
      fontFamily: {
        sans: ["var(--font-sans)", "system-ui", "sans-serif"],
        serif: ["var(--font-serif)", "Georgia", "serif"],
      },
      boxShadow: {
        // Subtle, paper-like elevation (no harsh "tech" shadows).
        soft: "0 1px 2px rgba(26, 26, 26, 0.04), 0 1px 3px rgba(26, 26, 26, 0.06)",
        elevated: "0 4px 12px rgba(26, 26, 26, 0.06), 0 1px 2px rgba(26, 26, 26, 0.04)",
      },
    },
  },
  plugins: [],
};

export default config;
