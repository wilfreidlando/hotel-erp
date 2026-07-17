import { defineConfig } from "vitest/config";
import path from "node:path";

/**
 * Vitest config for architecture tests — those that enforce project
 * conventions (no `as any`, no direct api-client in components, etc.).
 *
 * Runs against the TypeScript sources without spinning up a browser.
 */
export default defineConfig({
  test: {
    include: ["tests/arch/**/*.test.ts"],
    environment: "node",
    root: path.resolve(__dirname),
  },
  resolve: {
    alias: {
      "@/app": path.resolve(__dirname, "apps/app"),
    },
  },
});
