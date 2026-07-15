import type { Meta, StoryObj } from "@storybook/react";
import { Badge } from "./badge";

/**
 * Status / state pill. The `variant` axis encodes both generic
 * semantics (`success`, `warning`, `danger`, `info`) and the
 * domain-specific lifecycle states (`draft`, `active`, `paused`,
 * `archived`) used throughout the back-office.
 */
const meta = {
  title: "UI/Badge",
  component: Badge,
  argTypes: {
    variant: {
      control: "select",
      options: [
        "neutral",
        "success",
        "warning",
        "danger",
        "info",
        "draft",
        "active",
        "paused",
        "archived",
      ],
    },
  },
  args: {
    children: "Actif",
    variant: "neutral",
  },
} satisfies Meta<typeof Badge>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Neutral: Story = {};

export const Success: Story = { args: { variant: "success", children: "Confirmé" } };
export const Warning: Story = { args: { variant: "warning", children: "En attente" } };
export const Danger: Story = { args: { variant: "danger", children: "Annulé" } };
export const Info: Story = { args: { variant: "info", children: "Information" } };
export const Draft: Story = { args: { variant: "draft", children: "Brouillon" } };
export const Active: Story = { args: { variant: "active", children: "Actif" } };
export const Paused: Story = { args: { variant: "paused", children: "Suspendu" } };
export const Archived: Story = { args: { variant: "archived", children: "Archivé" } };

export const AllVariants: Story = {
  render: () => (
    <div className="flex flex-wrap gap-2">
      {(
        ["neutral", "success", "warning", "danger", "info", "draft", "active", "paused", "archived"] as const
      ).map((v) => (
        <Badge key={v} variant={v}>
          {v}
        </Badge>
      ))}
    </div>
  ),
};
