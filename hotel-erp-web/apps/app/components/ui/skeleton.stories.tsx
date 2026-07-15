import type { Meta, StoryObj } from "@storybook/react";
import { Skeleton, SkeletonText } from "./skeleton";

/**
 * Loading placeholder. Use it anywhere a request is in flight and
 * the real content has not arrived yet — never show a spinner alone
 * when there's a known shape (a card, a list, a row). The
 * placeholder keeps the layout stable and avoids CLS.
 */
const meta = {
  title: "UI/Skeleton",
  component: Skeleton,
} satisfies Meta<typeof Skeleton>;

export default meta;
type Story = StoryObj<typeof meta>;

export const Default: Story = {
  args: { width: 240, height: 16 },
};

export const Circle: Story = {
  args: { width: 48, height: 48, rounded: "full" },
};

export const Card: Story = {
  render: () => (
    <div
      className="surface-card space-y-3"
      style={{ padding: 16, maxWidth: 320 }}
      aria-label="Loading card preview"
    >
      <Skeleton height={20} width="60%" />
      <SkeletonText lines={3} />
    </div>
  ),
};

export const AvatarRow: Story = {
  render: () => (
    <div className="flex items-center gap-3" style={{ maxWidth: 320 }}>
      <Skeleton width={40} height={40} rounded="full" />
      <div className="flex-1 space-y-2">
        <Skeleton height={12} width="70%" />
        <Skeleton height={10} width="40%" />
      </div>
    </div>
  ),
};

export const Paragraph: Story = {
  render: () => (
    <div style={{ maxWidth: 360 }}>
      <SkeletonText lines={5} />
    </div>
  ),
};
