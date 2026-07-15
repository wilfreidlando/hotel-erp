import type { Meta, StoryObj } from "@storybook/react";
import * as React from "react";
import { ErrorBoundary } from "./error-boundary";
import { Button } from "./button";

/**
 * A child component that always throws — used to drive the boundary
 * into its "fallback" state. Click the button to remount and reset.
 */
function ThrowingChild({ shouldThrow }: { shouldThrow: boolean }): React.ReactElement {
  if (shouldThrow) {
    throw new Error("Boom — test error for the ErrorBoundary story.");
  }
  return <p>Everything is fine. Click the button to throw.</p>;
}

/**
 * Error boundary — class component (required by React).
 *
 * The story shows the boundary in its post-error fallback state via
 * a button that remounts the throwing child. Real usage is via the
 * top-level `<ErrorBoundary>` in `app/providers/Providers.tsx`.
 */
const meta = {
  title: "UI/ErrorBoundary",
  component: ErrorBoundary,
} satisfies Meta<typeof ErrorBoundary>;

export default meta;
type Story = StoryObj<typeof ErrorBoundary>;

// Stories can't easily drive class-component state changes (no
// `useState` in storybook decorators out of the box), so we expose
// two static renders that always show the boundary output.
export const Healthy: Story = {
  render: () => (
    <ErrorBoundary>
      <ThrowingChild shouldThrow={false} />
    </ErrorBoundary>
  ),
};

export const CustomFallback: Story = {
  render: () => (
    <ErrorBoundary
      fallback={
        <div style={{ padding: 16, border: "1px dashed var(--color-border)", borderRadius: 8 }}>
          <p style={{ color: "var(--color-danger)" }}>Custom fallback rendered.</p>
        </div>
      }
    >
      <ThrowingChild shouldThrow={true} />
    </ErrorBoundary>
  ),
};

export const Interactive: Story = {
  render: () => {
    // Remount via key to reset the boundary's internal state.
    function Demo(): React.ReactElement {
      const [key, setKey] = React.useState(0);
      const [shouldThrow, setShouldThrow] = React.useState(false);
      return (
        <div>
          <div style={{ display: "flex", gap: 8, marginBottom: 12 }}>
            <Button size="sm" onClick={() => setShouldThrow((v) => !v)}>
              {shouldThrow ? "Stop throwing" : "Start throwing"}
            </Button>
            <Button size="sm" variant="ghost" onClick={() => setKey((k) => k + 1)}>
              Reset
            </Button>
          </div>
          <ErrorBoundary key={key}>
            <ThrowingChild shouldThrow={shouldThrow} />
          </ErrorBoundary>
        </div>
      );
    }
    return <Demo />;
  },
};
