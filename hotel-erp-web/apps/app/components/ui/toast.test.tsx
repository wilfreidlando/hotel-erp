import { describe, it, expect, vi, beforeAll } from "vitest";
import { render, screen, act } from "@testing-library/react";
import { ToastProvider, useToast } from "./toast";

function Demo() {
  const toast = useToast();
  return (
    <div>
      <button type="button" onClick={() => toast.success("Saved", "All good")}>
        success
      </button>
      <button type="button" onClick={() => toast.error("Boom", "Failure")}>
        error
      </button>
    </div>
  );
}

describe("ToastProvider", () => {
  beforeAll(() => {
    vi.useFakeTimers();
  });

  it("shows a success toast", () => {
    render(
      <ToastProvider>
        <Demo />
      </ToastProvider>,
    );
    act(() => {
      screen.getByText("success").click();
    });
    expect(screen.getByText("Saved")).toBeInTheDocument();
    expect(screen.getByText("All good")).toBeInTheDocument();
  });

  it("shows an error toast with role=alert", () => {
    render(
      <ToastProvider>
        <Demo />
      </ToastProvider>,
    );
    act(() => {
      screen.getByText("error").click();
    });
    const alert = screen.getByRole("alert");
    expect(alert).toBeInTheDocument();
    expect(alert).toHaveTextContent("Boom");
  });
});
