import type { Meta, StoryObj } from "@storybook/react";
import { Inbox, WifiOff } from "lucide-react";
import { EmptyState } from "./empty-state";
import { Button } from "./button";

/**
 * Empty / error placeholder. Use the `action` slot to give the user
 * a recovery path — an empty state without an action is a dead-end
 * and a usability bug.
 */
const meta = {
  title: "UI/EmptyState",
  component: EmptyState,
  argTypes: {
    variant: { control: "select", options: ["empty", "error"] },
  },
} satisfies Meta<typeof EmptyState>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Default: Story = {
  args: {
    title: "Aucune chambre",
    description: "Commencez par ajouter votre première chambre pour la voir apparaître ici.",
    action: <Button size="sm">Ajouter une chambre</Button>,
  },
};

export const Error: Story = {
  args: {
    variant: "error",
    title: "Impossible de charger les données",
    description: "Vérifiez votre connexion réseau puis réessayez.",
    action: <Button size="sm">Réessayer</Button>,
  },
};

export const WithCustomIcon: Story = {
  args: {
    title: "Vous êtes hors ligne",
    description: "Vos modifications seront synchronisées dès que la connexion sera rétablie.",
    icon: WifiOff,
  },
};

export const Inbox: Story = {
  args: {
    title: "Boîte de réception vide",
    description: "Vous n'avez aucune notification pour le moment.",
    icon: Inbox,
  },
};

export const NoAction: Story = {
  args: {
    title: "Aucun résultat",
    description: "Essayez d'élargir vos critères de recherche.",
  },
};
