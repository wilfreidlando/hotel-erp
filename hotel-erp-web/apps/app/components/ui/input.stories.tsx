import type { Meta, StoryObj } from "@storybook/react";
import { Mail, Lock, Search } from "lucide-react";
import { Input } from "./input";

/**
 * Text input. Pure styling — validation belongs in a `<Field>`
 * wrapper (label + error message) so the contract is reusable across
 * all form primitives.
 *
 * Use the `leftAddon` slot for icon hints (envelope, lock, search…)
 * — accessibility-wise the icon is decorative; the input's `type`
 * is the semantic signal.
 */
const meta = {
  title: "UI/Input",
  component: Input,
  argTypes: {
    inputSize: { control: "select", options: ["sm", "md", "lg"] },
    invalid: { control: "boolean" },
    type: {
      control: "select",
      options: ["text", "email", "password", "number", "tel", "search"],
    },
    disabled: { control: "boolean" },
  },
  args: {
    inputSize: "md",
    invalid: false,
    disabled: false,
    placeholder: "ex. contact@hotel-erp.local",
  },
} satisfies Meta<typeof Input>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Default: Story = {};

export const WithIcon: Story = {
  args: {
    leftAddon: <Mail className="h-4 w-4" />,
  },
};

export const WithSearchIcon: Story = {
  args: {
    type: "search",
    leftAddon: <Search className="h-4 w-4" />,
    placeholder: "Rechercher une chambre, un client…",
  },
};

export const Invalid: Story = {
  args: {
    invalid: true,
    placeholder: "email@example.com",
    "aria-describedby": "email-error",
  },
};

export const Disabled: Story = {
  args: { disabled: true, value: "Lecture seule" },
};

export const Large: Story = {
  args: { inputSize: "lg", leftAddon: <Lock className="h-4 w-4" />, type: "password" },
};
