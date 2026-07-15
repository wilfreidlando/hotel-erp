import type { Meta, StoryObj } from "@storybook/react";
import { Settings, User as UserIcon, Mail } from "lucide-react";
import { Tabs, TabsList, TabsTrigger, TabsContent } from "./tabs";

/**
 * Tabs — accessible, keyboard-navigable container for switching
 * between sibling views without a route change.
 *
 * Used on a detail page (e.g. establishment) to split Overview /
 * Rooms / Configuration / Audit without forcing a navigation.
 */
const meta = {
  title: "UI/Tabs",
  component: Tabs,
} satisfies Meta<typeof Tabs>;

export default meta;
type Story = StoryObj<typeof Tabs>;

export const Default: Story = {
  render: () => (
    <div style={{ maxWidth: 640 }}>
      <Tabs defaultValue="overview">
        <TabsList>
          <TabsTrigger value="overview">Aperçu</TabsTrigger>
          <TabsTrigger value="rooms">Chambres</TabsTrigger>
          <TabsTrigger value="config">Configuration</TabsTrigger>
        </TabsList>
        <TabsContent value="overview">
          <p className="text-sm" style={{ color: "var(--color-ink-2)" }}>
            Vue d'ensemble de l'établissement : taux d'occupation, RevPAR,
            prochaines arrivées.
          </p>
        </TabsContent>
        <TabsContent value="rooms">
          <p className="text-sm" style={{ color: "var(--color-ink-2)" }}>
            42 chambres réparties en 3 catégories (Standard, Supérieure, Suite).
          </p>
        </TabsContent>
        <TabsContent value="config">
          <p className="text-sm" style={{ color: "var(--color-ink-2)" }}>
            Politiques d'annulation, garantie, dépôt, heures d'arrivée.
          </p>
        </TabsContent>
      </Tabs>
    </div>
  ),
};

export const WithIcons: Story = {
  render: () => (
    <div style={{ maxWidth: 640 }}>
      <Tabs defaultValue="profile">
        <TabsList>
          <TabsTrigger value="profile">
            <UserIcon className="mr-1.5 h-4 w-4" /> Profil
          </TabsTrigger>
          <TabsTrigger value="contact">
            <Mail className="mr-1.5 h-4 w-4" /> Contact
          </TabsTrigger>
          <TabsTrigger value="preferences">
            <Settings className="mr-1.5 h-4 w-4" /> Préférences
          </TabsTrigger>
        </TabsList>
        <TabsContent value="profile">
          <p>Photo, nom, rôle, langue par défaut.</p>
        </TabsContent>
        <TabsContent value="contact">
          <p>Email principal, téléphone, canaux de notification.</p>
        </TabsContent>
        <TabsContent value="preferences">
          <p>Thème (clair/sombre/système), fuseau horaire, devise.</p>
        </TabsContent>
      </Tabs>
    </div>
  ),
};
