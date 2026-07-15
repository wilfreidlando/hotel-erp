/// <reference types="vitest" />
import { defineConfig } from "vitest/config";
import react from "@vitejs/plugin-react";
import path from "node:path";

export default defineConfig({
  plugins: [react()],
  resolve: {
    alias: {
      "@": path.resolve(__dirname, "."),
      "@/components": path.resolve(__dirname, "components"),
      "@/lib": path.resolve(__dirname, "lib"),
      "@/hooks": path.resolve(__dirname, "hooks"),
      "@hotel-erp/ui": path.resolve(__dirname, "../../packages/ui/src"),
      "@hotel-erp/api-client": path.resolve(__dirname, "../../packages/api-client/src"),
      "@hotel-erp/domain-types": path.resolve(__dirname, "../../packages/domain-types/src"),
      "@hotel-erp/powersync-schema": path.resolve(__dirname, "../../packages/powersync-schema/src"),
    },
  },
  test: {
    environment: "happy-dom",
    globals: true,
    setupFiles: ["./test/setup.ts"],
    include: [
      "components/**/*.test.{ts,tsx}",
      "hooks/**/*.test.{ts,tsx}",
      "lib/**/*.test.{ts,tsx}",
    ],
  },
});
