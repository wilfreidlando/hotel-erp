import type { Meta, StoryObj } from "@storybook/react";
import { useState } from "react";
import { Settings, User, LogOut, CreditCard, Bell, ChevronDown } from "lucide-react";
import {
  DropdownMenu,
  DropdownMenuTrigger,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuSeparator,
} from "./dropdown-menu";
import { Button } from "./button";

/**
 * Dropdown menu — accessible, controlled or uncontrolled, with
 * built-in keyboard + outside-click handling.
 */
const meta = {
  title: "UI/DropdownMenu",
  component: DropdownMenu,
} satisfies Meta<typeof DropdownMenu>;

export default meta;
type Story = StoryObj<typeof DropdownMenu>;

export const Basic: Story = {
  render: () => (
    <DropdownMenu>
      <DropdownMenuTrigger asChild>
        <Button variant="outline">
          Actions <ChevronDown className="ml-2 h-4 w-4" />
        </Button>
      </DropdownMenuTrigger>
      <DropdownMenuContent>
        <DropdownMenuItem onClick={() => alert("Renommer")}>Renommer</DropdownMenuItem>
        <DropdownMenuItem onClick={() => alert("Dupliquer")}>Dupliquer</DropdownMenuItem>
        <DropdownMenuItem onClick={() => alert("Exporter")}>Exporter…</DropdownMenuItem>
        <DropdownMenuSeparator />
        <DropdownMenuItem destructive onClick={() => alert("Supprimer")}>
          Supprimer
        </DropdownMenuItem>
      </DropdownMenuContent>
    </DropdownMenu>
  ),
};

export const WithSections: Story = {
  render: () => (
    <DropdownMenu>
      <DropdownMenuTrigger asChild>
        <Button variant="ghost" size="icon" aria-label="Menu utilisateur">
          <User className="h-4 w-4" />
        </Button>
      </DropdownMenuTrigger>
      <DropdownMenuContent align="end">
        <DropdownMenuLabel>Compte</DropdownMenuLabel>
        <DropdownMenuItem onClick={() => alert("Profil")}>
          <User className="mr-2 h-4 w-4" /> Profil
        </DropdownMenuItem>
        <DropdownMenuItem onClick={() => alert("Facturation")}>
          <CreditCard className="mr-2 h-4 w-4" /> Facturation
        </DropdownMenuItem>
        <DropdownMenuItem onClick={() => alert("Notifications")}>
          <Bell className="mr-2 h-4 w-4" /> Notifications
        </DropdownMenuItem>
        <DropdownMenuSeparator />
        <DropdownMenuLabel>Établissement</DropdownMenuLabel>
        <DropdownMenuItem onClick={() => alert("Paramètres")}>
          <Settings className="mr-2 h-4 w-4" /> Paramètres
        </DropdownMenuItem>
        <DropdownMenuSeparator />
        <DropdownMenuItem destructive onClick={() => alert("Déconnexion")}>
          <LogOut className="mr-2 h-4 w-4" /> Se déconnecter
        </DropdownMenuItem>
      </DropdownMenuContent>
    </DropdownMenu>
  ),
};

export const Controlled: Story = {
  render: function Render() {
    const [open, setOpen] = useState(false);
    return (
      <DropdownMenu open={open} onOpenChange={setOpen}>
        <DropdownMenuTrigger asChild>
          <Button>{open ? "Fermer" : "Ouvrir"} le menu</Button>
        </DropdownMenuTrigger>
        <DropdownMenuContent>
          <DropdownMenuItem>Élément A</DropdownMenuItem>
          <DropdownMenuItem>Élément B</DropdownMenuItem>
          <DropdownMenuItem disabled>Élément désactivé</DropdownMenuItem>
        </DropdownMenuContent>
      </DropdownMenu>
    );
  },
};
