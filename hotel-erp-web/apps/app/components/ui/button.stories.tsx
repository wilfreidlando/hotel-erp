import type { Meta, StoryObj } from "@storybook/react";
import { Mail, Download, ChevronRight } from "lucide-react";
import { Button } from "./button";

/**
 * Primary action primitive. The `variant` axis encodes the visual
 * weight; the `size` axis encodes the contextual emphasis (a
 * tool-bar icon vs. a hero CTA).
 *
 * Always reach for `variant="primary"` for the single most important
 * action on a screen. Secondary, destructive or "Cancel"-style
 * actions get `variant="secondary"` or `"ghost"`.
 */
const meta = {
  title: "UI/Button",
  component: Button,
  argTypes: {
    variant: {
      control: "select",
      options: ["primary", "secondary", "ghost", "danger", "outline"],
    },
    size: { control: "select", options: ["sm", "md", "lg", "icon"] },
    isLoading: { control: "boolean" },
    disabled: { control: "boolean" },
  },
  args: {
    children: "Enregistrer",
    variant: "primary",
    size: "md",
    isLoading: false,
    disabled: false,
  },
} satisfies Meta<typeof Button>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Primary: Story = {};

export const Secondary: Story = {
  args: { variant: "secondary" },
};

export const Ghost: Story = {
  args: { variant: "ghost" },
};

export const Outline: Story = {
  args: { variant: "outline" },
};

export const Danger: Story = {
  args: { variant: "danger", children: "Supprimer" },
};

export const Loading: Story = {
  args: { isLoading: true, children: "Sauvegarde…" },
};

export const WithIcons: Story = {
  args: {
    leftIcon: <Mail className="h-4 w-4" />,
    rightIcon: <ChevronRight className="h-4 w-4" />,
    children: "Envoyer",
  },
};

export const Small: Story = {
  args: { size: "sm", children: "Filtrer" },
};

export const Large: Story = {
  args: { size: "lg", children: "Réserver maintenant" },
};

export const IconOnly: Story = {
  args: {
    size: "icon",
    "aria-label": "Télécharger",
    children: <Download className="h-4 w-4" />,
  },
};

export const Disabled: Story = {
  args: { disabled: true, children: "Indisponible" },
};
