import type { Meta, StoryObj } from "@storybook/react";
import {
  Card,
  CardHeader,
  CardTitle,
  CardDescription,
  CardContent,
  CardFooter,
} from "./card";
import { Button } from "./button";

/**
 * Surface container. The slot decomposition mirrors shadcn's pattern
 * and lets callers pick exactly the structure they need. The bare
 * `<Card>` is the canvas; the rest are composition helpers.
 */
const meta = {
  title: "UI/Card",
  component: Card,
  subcomponents: {
    CardHeader,
    CardTitle,
    CardDescription,
    CardContent,
    CardFooter,
  },
} satisfies Meta<typeof Card>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Basic: Story = {
  render: () => (
    <Card>
      <CardHeader>
        <CardTitle>Politique d'annulation</CardTitle>
        <CardDescription>Flexible 48h avant l'arrivée.</CardDescription>
      </CardHeader>
      <CardContent>
        <p className="text-sm" style={{ color: "var(--color-ink-2)" }}>
          Annulation gratuite jusqu'à 48h avant la date d'arrivée. Au-delà,
          la première nuit est prélevée.
        </p>
      </CardContent>
      <CardFooter>
        <Button variant="ghost" size="sm">
          Annuler
        </Button>
        <Button size="sm">Modifier</Button>
      </CardFooter>
    </Card>
  ),
};

export const BareCard: Story = {
  render: () => (
    <Card style={{ padding: 24 }}>
      <p>Use the bare Card when you need full control of the inner layout.</p>
    </Card>
  ),
};

export const WithStats: Story = {
  render: () => (
    <Card>
      <CardContent>
        <p className="text-xs uppercase tracking-widest" style={{ color: "var(--color-ink-3)" }}>
          Taux d'occupation
        </p>
        <p className="mt-1 font-serif text-3xl" style={{ color: "var(--color-ink)" }}>
          78%
        </p>
        <p className="mt-1 text-xs" style={{ color: "var(--color-success)" }}>
          +4.2% vs semaine précédente
        </p>
      </CardContent>
    </Card>
  ),
};
