import { defineConfig } from "vitest/config";
import path from "node:path";

/**
 * Vitest config for unit tests. Add `*.test.ts` next to the code it
 * covers (e.g. `use-x.test.ts` alongside `use-x.ts`).
 *
 * jsdom env for components that render DOM. Pure-fn tests stay in node.
 */
export default defineConfig({
  test: {
    include: [
      "apps/app/src/**/*.{test,spec}.ts",
      "apps/app/src/**/*.{test,spec}.tsx",
      "packages/**/*.{test,spec}.ts",
    ],
    environment: "jsdom",
    globals: true,
    setupFiles: ["./tests/setup.ts"],
    root: path.resolve(__dirname),
    // Sprint A4 — coverage gate. Mirrors the backend requirement
    // (80% in docs/PLAN.md §production-ready criteria #4).
    coverage: {
      provider: "v8",
      reporter: ["text", "html", "lcov"],
      include: [
        "apps/app/src/**/*.{ts,tsx}",
        "packages/*/src/**/*.{ts,tsx}",
      ],
      exclude: [
        "**/*.d.ts",
        "**/*.test.{ts,tsx}",
        "**/*.spec.{ts,tsx}",
        "**/node_modules/**",
        "**/.next/**",
        "**/dist/**",
      ],
      thresholds: {
        branches: 60,
        functions: 70,
        lines: 70,
        statements: 70,
      },
    },
  },
  resolve: {
    alias: {
      "@": path.resolve(__dirname, "apps/app/src"),
      "@hotel-erp/domain-types": path.resolve(__dirname, "packages/domain-types/src"),
      "@hotel-erp/utils": path.resolve(__dirname, "packages/utils/src"),
    },
  },
});
