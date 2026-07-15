import type { Meta, StoryObj } from "@storybook/react";
import { useState } from "react";
import { Settings, Plus, X } from "lucide-react";
import { Sheet } from "./sheet";
import { Button } from "./button";
import { Input } from "./input";

/**
 * Sheet — a side-drawer panel for mobile navigation or right-side
 * detail views. Closes on backdrop click, Escape, and the close
 * button (unless `hideCloseButton` is set).
 */
const meta = {
  title: "UI/Sheet",
  component: Sheet,
} satisfies Meta<typeof Sheet>;

export default meta;
type Story = StoryObj<typeof Sheet>;

export const RightSide: Story = {
  render: function Render() {
    const [open, setOpen] = useState(false);
    return (
      <>
        <Button onClick={() => setOpen(true)}>Ouvrir le panneau</Button>
        <Sheet
          open={open}
          onClose={() => setOpen(false)}
          side="right"
          title="Détails de la chambre"
          description="Suite 304 · 4e étage"
        >
          <div className="space-y-4">
            <Input label="Numéro" defaultValue="304" />
            <Input label="Catégorie" defaultValue="Suite Junior" />
            <Input label="Étage" defaultValue="4" />
            <div className="flex justify-end gap-2 pt-3">
              <Button variant="ghost" onClick={() => setOpen(false)}>
                Annuler
              </Button>
              <Button onClick={() => setOpen(false)}>Enregistrer</Button>
            </div>
          </div>
        </Sheet>
      </>
    );
  },
};

export const LeftSide: Story = {
  render: function Render() {
    const [open, setOpen] = useState(false);
    return (
      <>
        <Button variant="outline" onClick={() => setOpen(true)}>
          <Settings className="mr-2 h-4 w-4" /> Paramètres
        </Button>
        <Sheet
          open={open}
          onClose={() => setOpen(false)}
          side="left"
          title="Paramètres"
          description="Préférences locales"
        >
          <p className="text-sm" style={{ color: "var(--color-ink-2)" }}>
            Le sheet de gauche est l'équivalent mobile d'un menu latéral
            persistant. Couvre l'écran jusqu'à 100% de la largeur sur
            les très petits viewports.
          </p>
        </Sheet>
      </>
    );
  },
};

export const Bottom: Story = {
  render: function Render() {
    const [open, setOpen] = useState(false);
    return (
      <>
        <Button onClick={() => setOpen(true)}>
          <Plus className="mr-2 h-4 w-4" /> Nouvelle réservation
        </Button>
        <Sheet
          open={open}
          onClose={() => setOpen(false)}
          side="bottom"
          title="Nouvelle réservation"
        >
          <p className="text-sm" style={{ color: "var(--color-ink-2)" }}>
            Le sheet du bas est idéal sur mobile pour les actions de
            saisie rapide (formulaire de réservation, paiement, etc.).
          </p>
          <div className="mt-4 flex justify-end gap-2">
            <Button variant="ghost" onClick={() => setOpen(false)}>
              Annuler
            </Button>
            <Button onClick={() => setOpen(false)}>Confirmer</Button>
          </div>
        </Sheet>
      </>
    );
  },
};

export const NonDismissable: Story = {
  render: function Render() {
    const [open, setOpen] = useState(false);
    return (
      <>
        <Button variant="danger" onClick={() => setOpen(true)}>
          Action irréversible
        </Button>
        <Sheet
          open={open}
          onClose={() => setOpen(false)}
          side="right"
          title="Confirmer la suppression"
          dismissable={false}
          hideCloseButton
        >
          <p className="text-sm" style={{ color: "var(--color-ink-2)" }}>
            Cette action est définitive. Vous devez explicitement cliquer
            sur « Supprimer » ou « Annuler ».
          </p>
          <div className="mt-4 flex justify-end gap-2">
            <Button variant="ghost" onClick={() => setOpen(false)}>
              Annuler
            </Button>
            <Button variant="danger" onClick={() => setOpen(false)}>
              <X className="mr-2 h-4 w-4" /> Supprimer
            </Button>
          </div>
        </Sheet>
      </>
    );
  },
};
