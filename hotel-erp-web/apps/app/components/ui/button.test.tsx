import { describe, it, expect } from "vitest";
import { render, screen } from "@testing-library/react";
import { NextIntlClientProvider } from "next-intl";
import messages from "../../messages/fr.json";
import { Button } from "./button";

describe("Button", () => {
  it("renders the children and applies variant classes", () => {
    render(<Button variant="primary">Click me</Button>);
    const btn = screen.getByRole("button", { name: /click me/i });
    expect(btn).toBeInTheDocument();
    expect(btn.className).toContain("bg-primary-600");
  });

  it("is disabled when isLoading is true", () => {
    render(<Button isLoading>Saving</Button>);
    const btn = screen.getByRole("button", { name: /saving/i });
    expect(btn).toBeDisabled();
    expect(btn.getAttribute("aria-busy")).toBe("true");
  });

  it("renders the spinner instead of leftIcon when loading", () => {
    const { container } = render(
      <Button isLoading leftIcon={<span data-testid="left-icon">L</span>}>
        Saving
      </Button>,
    );
    expect(screen.queryByTestId("left-icon")).not.toBeInTheDocument();
    expect(container.querySelector("svg, span[aria-hidden]")).toBeInTheDocument();
  });

  it("fires onClick when clicked", () => {
    let count = 0;
    render(<Button onClick={() => count++}>Click</Button>);
    screen.getByRole("button").click();
    expect(count).toBe(1);
  });

  it("does nothing on click when disabled", () => {
    let count = 0;
    render(
      <Button disabled onClick={() => count++}>
        Click
      </Button>,
    );
    screen.getByRole("button").click();
    expect(count).toBe(0);
  });
});

describe("Button with IntlProvider (smoke)", () => {
  it("renders without errors inside the intl provider", () => {
    render(
      <NextIntlClientProvider locale="fr" messages={messages}>
        <Button variant="outline">OK</Button>
      </NextIntlClientProvider>,
    );
    expect(screen.getByRole("button", { name: /ok/i })).toBeInTheDocument();
  });
});
