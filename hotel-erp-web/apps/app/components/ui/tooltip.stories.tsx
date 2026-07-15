import type { Meta, StoryObj } from "@storybook/react";
import { Settings, Info, HelpCircle } from "lucide-react";
import { Tooltip } from "./tooltip";
import { Button } from "./button";

/**
 * Tooltip — minimal CSS-only hover/focus popover. No extra
 * dependency, no portal, no JS positioning. Works inside scrollable
 * parents because the bubble lives in the same layout flow.
 */
const meta = {
  title: "UI/Tooltip",
  component: Tooltip,
} satisfies Meta<typeof Tooltip>;

export default meta;
type Story = StoryObj<typeof Tooltip>;

export const OnButton: Story = {
  render: () => (
    <div className="flex gap-3">
      <Tooltip content="Enregistrer les modifications">
        <Button>Enregistrer</Button>
      </Tooltip>
    </div>
  ),
};

export const OnIcon: Story = {
  render: () => (
    <div className="flex gap-3">
      <Tooltip content="Plus d'informations sur la TVA">
        <button
          type="button"
          aria-label="Aide TVA"
          className="inline-flex h-9 w-9 items-center justify-center rounded-md hover:bg-[var(--color-surface-2)]"
        >
          <Info className="h-4 w-4" style={{ color: "var(--color-ink-3)" }} aria-hidden />
        </button>
      </Tooltip>
    </div>
  ),
};

export const SideVariants: Story = {
  render: () => (
    <div className="flex items-center gap-4">
      <Tooltip content="Au-dessus" side="top">
        <Button variant="secondary" size="sm">Top</Button>
      </Tooltip>
      <Tooltip content="À droite" side="right">
        <Button variant="secondary" size="sm">Right</Button>
      </Tooltip>
      <Tooltip content="En dessous" side="bottom">
        <Button variant="secondary" size="sm">Bottom</Button>
      </Tooltip>
      <Tooltip content="À gauche" side="left">
        <Button variant="secondary" size="sm">Left</Button>
      </Tooltip>
    </div>
  ),
};

export const OnSettings: Story = {
  render: () => (
    <Tooltip content="Ouvrir les paramètres avancés">
      <button
        type="button"
        aria-label="Paramètres"
        className="inline-flex h-9 w-9 items-center justify-center rounded-md hover:bg-[var(--color-surface-2)]"
      >
        <Settings className="h-4 w-4" style={{ color: "var(--color-ink-2)" }} aria-hidden />
      </button>
    </Tooltip>
  ),
};

export const RichContent: Story = {
  render: () => (
    <Tooltip
      content={
        <span style={{ display: "inline-flex", alignItems: "center", gap: 6 }}>
          <HelpCircle className="h-3 w-3" aria-hidden /> Cette action est irréversible
        </span>
      }
    >
      <Button variant="danger" size="sm">Supprimer</Button>
    </Tooltip>
  ),
};
