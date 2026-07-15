import type { Meta, StoryObj } from "@storybook/react";
import { ThemeToggle } from "./theme-toggle";
import { useTheme } from "./theme-provider";

/**
 * The full theme cycle as seen from a story. Use the button to
 * cycle light → dark → system, and the readout below to confirm
 * the React-side state is in sync with the `<html>` class.
 */
function Demo(): React.ReactElement {
  const { theme, resolvedTheme } = useTheme();
  return (
    <div style={{ display: "flex", alignItems: "center", gap: 16 }}>
      <ThemeToggle />
      <div style={{ fontSize: 12, color: "var(--color-ink-2)" }}>
        choice: <code>{theme}</code> · resolved: <code>{resolvedTheme}</code>
      </div>
    </div>
  );
}

const meta = {
  title: "Theme/Toggle",
  component: Demo,
} satisfies Meta<typeof Demo>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Default: Story = {};
