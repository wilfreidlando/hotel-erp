export const themeTokens = {
  colors: {
    accent: "#0ea5e9",
    accentHover: "#0284c7",
    accentSoft: "#e0f2fe",
    surface: "#ffffff",
    surface2: "#f8fafc",
    border: "#e2e8f0",
    ink: "#0f172a",
    ink2: "#475569",
    ink3: "#64748b",
    success: "#16a34a",
    warning: "#f59e0b",
    danger: "#dc2626",
  },
  radius: { sm: "0.25rem", md: "0.375rem", lg: "0.5rem" },
} as const;

export type ThemeTokens = typeof themeTokens;
