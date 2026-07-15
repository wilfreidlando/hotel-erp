import type { Preview, Decorator } from "@storybook/react";
import { NextIntlClientProvider } from "next-intl";
import frMessages from "../messages/fr.json";
import { ThemeProvider } from "../components/theme/theme-provider";

/**
 * Global decorators — applied to every story.
 *
 * - `NextIntlClientProvider` with the French catalog so any
 *   `useTranslations()` call in a story resolves. Stories should
 *   default to the source-of-truth language (French) unless they
 *   specifically document an i18n edge case.
 *
 * - `ThemeProvider` so stories that depend on `useTheme()` (or want
 *   to demo the dark palette) work without each story wrapping the
 *   tree itself.
 *
 * The `<div style={{ padding: 24 }}>` wrapper gives every story a
 * consistent gutter so screenshots look like real app screens, not
 * a raw DOM dump.
 */
const withIntl: Decorator = (Story) => (
  <NextIntlClientProvider locale="fr" messages={frMessages}>
    <ThemeProvider>
      <div style={{ padding: 24, minWidth: 320 }}>
        <Story />
      </div>
    </ThemeProvider>
  </NextIntlClientProvider>
);

const preview: Preview = {
  decorators: [withIntl],
  parameters: {
    // Show both light and dark side by side in a single render — the
    // fastest way to catch a hard-coded colour regression.
    themes: {
      default: "light",
      list: [
        { name: "light", class: "" },
        { name: "dark", class: "dark" },
      ],
    },
    backgrounds: {
      default: "surface",
      values: [
        { name: "surface", value: "var(--color-bg)" },
        { name: "white", value: "#ffffff" },
        { name: "black", value: "#000000" },
      ],
    },
    a11y: {
      // The hospitality design system is WCAG 2.1 AA. Stories that
      // intentionally violate contrast (e.g. a "subtle text" demo)
      // opt out via `parameters: { a11y: { disable: true } }`.
      config: {
        rules: [{ id: "color-contrast", enabled: true }],
      },
    },
    controls: {
      matchers: { color: /(background|color)$/i, date: /Date$/i },
    },
  },
  tags: ["autodocs"],
};

export default preview;
