import type { Meta, StoryObj } from "@storybook/react";
import { useState, useEffect } from "react";
import {
  LayoutDashboard,
  BedDouble,
  Settings,
  Plus,
  Search as SearchIcon,
  LogOut,
} from "lucide-react";
import { CommandPalette } from "./command";
import { Button } from "./button";

/**
 * Command palette — keyboard-first launcher.
 *
 * The shell only renders when `open`. The keyboard shortcut
 * (Cmd+K / Ctrl+K) is wired by the host — Storybook can't intercept
 * a global keybinding reliably, so each story exposes a button to
 * open the palette.
 */
const meta = {
  title: "UI/CommandPalette",
  component: CommandPalette,
} satisfies Meta<typeof CommandPalette>;

export default meta;
type Story = StoryObj<typeof CommandPalette>;

const GROUPS = [
  {
    id: "nav",
    label: "Navigation",
    items: [
      { id: "dashboard", label: "Tableau de bord", icon: <LayoutDashboard className="h-4 w-4" />, onSelect: () => {} },
      { id: "rooms", label: "Chambres", icon: <BedDouble className="h-4 w-4" />, onSelect: () => {}, shortcut: "G R" },
      { id: "config", label: "Configuration", icon: <Settings className="h-4 w-4" />, onSelect: () => {}, shortcut: "G C" },
    ],
  },
  {
    id: "actions",
    label: "Actions",
    items: [
      { id: "new-room", label: "Nouvelle chambre", description: "Créer une fiche chambre", icon: <Plus className="h-4 w-4" />, onSelect: () => {} },
      { id: "search-guest", label: "Rechercher un client", icon: <SearchIcon className="h-4 w-4" />, onSelect: () => {} },
      { id: "logout", label: "Se déconnecter", icon: <LogOut className="h-4 w-4" />, onSelect: () => {}, keywords: ["exit", "quitter", "déconnexion"] },
    ],
  },
];

export const Default: Story = {
  render: function Render() {
    const [open, setOpen] = useState(true);
    useEffect(() => {
      const onKey = (e: KeyboardEvent) => {
        if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === "k") {
          e.preventDefault();
          setOpen((o) => !o);
        }
      };
      document.addEventListener("keydown", onKey);
      return () => document.removeEventListener("keydown", onKey);
    }, []);
    return (
      <>
        <Button onClick={() => setOpen(true)} variant="outline">
          Ouvrir le command palette
        </Button>
        <CommandPalette
          open={open}
          onClose={() => setOpen(false)}
          groups={GROUPS}
          title="Lancer une action"
        />
      </>
    );
  },
};

export const Filtered: Story = {
  render: function Render() {
    const [open, setOpen] = useState(true);
    return (
      <CommandPalette
        open={open}
        onClose={() => setOpen(false)}
        groups={GROUPS}
        title="Recherche"
      />
    );
  },
};
