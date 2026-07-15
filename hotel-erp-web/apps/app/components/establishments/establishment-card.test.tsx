import { describe, it, expect } from "vitest";
import { render, screen } from "@testing-library/react";
import { NextIntlClientProvider } from "next-intl";
import messages from "../../messages/fr.json";
import { EstablishmentCard } from "./establishment-card";
import type { Establishment } from "@hotel-erp/domain-types";

const sample: Establishment = {
  id: "018e3a4c-0000-7000-8000-000000000001",
  group_id: "018e3a4c-0000-7000-8000-000000000002",
  brand_id: null,
  name: "Hôtel de la Paix",
  legal_name: "Hôtel de la Paix SARL",
  tax_id: "FR12345678901",
  country_code: "FR",
  timezone: "Europe/Paris",
  currency: "EUR",
  star_rating: 4,
  category: "Boutique",
  status: "active",
  address: { city: "Paris", country: "FR" },
  coordinates: null,
  check_in_time: "15:00",
  check_out_time: "11:00",
  is_active: true,
  created_at: "2026-01-01T00:00:00.000Z",
  updated_at: "2026-01-02T00:00:00.000Z",
};

function withIntl(node: React.ReactNode) {
  return (
    <NextIntlClientProvider locale="fr" messages={messages}>
      {node}
    </NextIntlClientProvider>
  );
}

describe("EstablishmentCard", () => {
  it("renders the establishment name, country and currency", () => {
    render(withIntl(<EstablishmentCard establishment={sample} />));
    expect(screen.getByText("Hôtel de la Paix")).toBeInTheDocument();
    expect(screen.getByText("FR")).toBeInTheDocument();
    expect(screen.getByText("EUR")).toBeInTheDocument();
  });

  it("shows the active status badge", () => {
    render(withIntl(<EstablishmentCard establishment={sample} />));
    // Use the localized status label
    expect(screen.getByText("Actif")).toBeInTheDocument();
  });

  it("renders a link to the establishment detail page", () => {
    render(withIntl(<EstablishmentCard establishment={sample} />));
    const link = screen.getByRole("link");
    expect(link).toHaveAttribute("href", `/establishments/${sample.id}`);
  });

  it("hides the address line when no address is set", () => {
    const noAddress = { ...sample, address: null };
    render(withIntl(<EstablishmentCard establishment={noAddress} />));
    // No Paris text since no address
    expect(screen.queryByText(/Paris/)).not.toBeInTheDocument();
  });

  it("exposes an accessible label on the link", () => {
    render(withIntl(<EstablishmentCard establishment={sample} />));
    const link = screen.getByRole("link");
    expect(link.getAttribute("aria-label")).toContain("Hôtel de la Paix");
  });
});
