import type { Meta, StoryObj } from "@storybook/react";
import { LocaleSwitcher } from "./locale-switcher";

/**
 * The header-mounted language switcher. The current locale is the
 * active one; clicking the avatar-shaped indicator opens a small
 * listbox with the other locales.
 */
const meta = {
  title: "Locale/Switcher",
  component: LocaleSwitcher,
} satisfies Meta<typeof LocaleSwitcher>;

export default meta;
type Story = StoryObj<typeof LocaleSwitcher>;

export const Default: Story = {
  render: () => (
    <div style={{ display: "flex", justifyContent: "flex-end", maxWidth: 240 }}>
      <LocaleSwitcher />
    </div>
  ),
};
