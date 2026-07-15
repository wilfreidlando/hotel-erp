import type { StorybookConfig } from "@storybook/nextjs";

/**
 * Storybook 8 — Next.js framework.
 *
 * Why `@storybook/nextjs`:
 *   - Honors our `app/` router + `tsconfig` `paths` aliases (`@/...`,
 *     `@hotel-erp/...`).
 *   - RSC + `"use client"` components work out of the box; stories
 *     for client components are tagged automatically.
 *   - Static assets in `public/` (logo.svg) resolve the same way they
 *     do in the app.
 *
 * Stories live next to the components they document (`.stories.tsx`
 * suffix) so renaming a component surfaces the stale story
 * immediately via TypeScript.
 */
const config: StorybookConfig = {
  stories: [
    "../components/**/*.stories.@(ts|tsx)",
    "../app/**/*.stories.@(ts|tsx)",
    "../../packages/ui/src/**/*.stories.@(ts|tsx)",
  ],
  addons: [
    "@storybook/addon-essentials",
    "@storybook/addon-a11y",
    "@storybook/addon-themes",
  ],
  framework: {
    name: "@storybook/nextjs",
    options: {},
  },
  typescript: {
    check: false, // run `pnpm typecheck` separately; stories don't gate the build
    reactDocgen: "react-docgen-typescript",
  },
  docs: { autodocs: "tag" },
  staticDirs: ["../public"],
};

export default config;
