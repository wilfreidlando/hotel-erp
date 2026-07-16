import type { Config } from "tailwindcss";

/**
 * Hotel ERP — Luxury Design System.
 *
 * Color philosophy:
 * - Deep Black, Warm White, Graphite, Dark Slate as the canvas.
 * - Luxury Gold (#C8A661) for premium accents — used sparingly.
 * - Semantic accents (emerald, royal blue, amber, ruby) for state.
 *
 * Typography:
 * - Display: Cormorant Garamond — elegant, editorial, hospitality-grade.
 * - Sans: Inter — readable, neutral, scalable.
 * - Mono: JetBrains Mono — code / numerics in tables.
 *
 * Spacing: 8pt grid with 4pt micro-adjustments.
 * Radius: 4 → 24px scale, prefered 8/12.
 * Shadows: layered, soft, low-saturation.
 */
const config: Config = {
  content: [
    "./app/**/*.{ts,tsx}",
    "./src/**/*.{ts,tsx}",
  ],
  theme: {
    extend: {
      colors: {
        ink: {
          950: "#0a0a0a",
          900: "#111111",
          800: "#1a1a1a",
          700: "#262626",
          600: "#404040",
          500: "#525252",
          400: "#737373",
          300: "#a3a3a3",
          200: "#d4d4d4",
          100: "#e5e5e5",
          50: "#f5f5f5",
        },
        ivory: {
          DEFAULT: "#faf8f5",
          50: "#fdfcf9",
          100: "#faf8f5",
          200: "#f3efe7",
          300: "#e8e1d3",
        },
        gold: {
          50: "#fbf7ed",
          100: "#f5ecd2",
          200: "#ead8a5",
          300: "#debf76",
          400: "#d1a851",
          500: "#c8a661", // signature gold
          600: "#a8853d",
          700: "#86662e",
          800: "#5f4720",
          900: "#3d2d15",
        },
        slate: {
          DEFAULT: "#475569",
          50: "#f8fafc",
          100: "#f1f5f9",
          200: "#e2e8f0",
          300: "#cbd5e1",
          400: "#94a3b8",
          500: "#64748b",
          600: "#475569",
          700: "#334155",
          800: "#1e293b",
          900: "#0f172a",
        },
        emerald: {
          50: "#ecfdf5",
          100: "#d1fae5",
          500: "#10b981",
          600: "#059669",
          700: "#047857",
        },
        royal: {
          50: "#eff6ff",
          100: "#dbeafe",
          500: "#3b82f6",
          600: "#2563eb",
          700: "#1d4ed8",
        },
        amber: {
          50: "#fffbeb",
          100: "#fef3c7",
          500: "#f59e0b",
          600: "#d97706",
          700: "#b45309",
        },
        ruby: {
          50: "#fef2f2",
          100: "#fee2e2",
          500: "#ef4444",
          600: "#dc2626",
          700: "#b91c1c",
        },
        canvas: {
          DEFAULT: "#faf8f5",
          subtle: "#f3efe7",
          muted: "#e8e1d3",
        },
      },
      fontFamily: {
        display: ['"Cormorant Garamond"', "Georgia", "serif"],
        sans: ['"Inter"', "system-ui", "sans-serif"],
        mono: ['"JetBrains Mono"', "ui-monospace", "monospace"],
      },
      fontSize: {
        "display-2xl": ["4.5rem", { lineHeight: "1.05", letterSpacing: "-0.02em", fontWeight: "400" }],
        "display-xl": ["3.5rem", { lineHeight: "1.05", letterSpacing: "-0.02em", fontWeight: "400" }],
        "display-lg": ["2.75rem", { lineHeight: "1.1", letterSpacing: "-0.015em", fontWeight: "500" }],
        "display-md": ["2.25rem", { lineHeight: "1.15", letterSpacing: "-0.01em", fontWeight: "500" }],
        "display-sm": ["1.875rem", { lineHeight: "1.2", letterSpacing: "-0.01em", fontWeight: "500" }],
        "title": ["1.125rem", { lineHeight: "1.4", letterSpacing: "-0.005em", fontWeight: "600" }],
        "body": ["0.9375rem", { lineHeight: "1.6", letterSpacing: "0", fontWeight: "400" }],
        "small": ["0.8125rem", { lineHeight: "1.5", letterSpacing: "0", fontWeight: "400" }],
        "micro": ["0.6875rem", { lineHeight: "1.4", letterSpacing: "0.08em", fontWeight: "500" }],
      },
      borderRadius: {
        xs: "2px",
        sm: "4px",
        DEFAULT: "6px",
        md: "8px",
        lg: "12px",
        xl: "16px",
        "2xl": "24px",
      },
      spacing: {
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
      },
      boxShadow: {
        soft: "0 1px 2px rgba(15, 23, 42, 0.04), 0 1px 1px rgba(15, 23, 42, 0.02)",
        elevated: "0 1px 3px rgba(15, 23, 42, 0.06), 0 4px 8px rgba(15, 23, 42, 0.04)",
        overlay: "0 4px 12px rgba(15, 23, 42, 0.08), 0 16px 32px rgba(15, 23, 42, 0.06)",
        gold: "0 1px 2px rgba(200, 166, 97, 0.12), 0 4px 12px rgba(200, 166, 97, 0.08)",
        inset: "inset 0 1px 0 rgba(255, 255, 255, 0.6)",
      },
      transitionTimingFunction: {
        elegant: "cubic-bezier(0.16, 1, 0.3, 1)",
      },
      transitionDuration: {
        "250": "250ms",
        "400": "400ms",
      },
      keyframes: {
        shimmer: {
          "0%": { backgroundPosition: "-200% 0" },
          "100%": { backgroundPosition: "200% 0" },
        },
        fadeIn: {
          from: { opacity: "0" },
          to: { opacity: "1" },
        },
        slideUp: {
          from: { opacity: "0", transform: "translateY(8px)" },
          to: { opacity: "1", transform: "translateY(0)" },
        },
      },
      animation: {
        shimmer: "shimmer 2s linear infinite",
        "fade-in": "fadeIn 400ms cubic-bezier(0.16, 1, 0.3, 1)",
        "slide-up": "slideUp 400ms cubic-bezier(0.16, 1, 0.3, 1)",
      },
    },
  },
  plugins: [],
};

export default config;
