import { describe, expect, it } from "vitest";
import React from "react";
import { renderToStaticMarkup } from "react-dom/server";
import { I18nProvider } from "@/i18n/i18n";
import { NoEstablishmentNotice } from "./no-establishment-notice";

function renderNotice(props: Partial<React.ComponentProps<typeof NoEstablishmentNotice>> = {}) {
  return renderToStaticMarkup(
    React.createElement(
      I18nProvider,
      null,
      React.createElement(NoEstablishmentNotice, {
        user: { name: "Alice", email: "alice@hotel.test" },
        hasGroupRole: false,
        isPlatformAdmin: false,
        onSignOut: () => {},
        ...props,
      }),
    ),
  );
}

describe("NoEstablishmentNotice (F3)", () => {
  it("rend le titre i18n et la description dans la langue par défaut", () => {
    const html = renderNotice();
    expect(html).toContain("Aucun établissement rattaché");
    expect(html).toContain("alice@hotel.test");
    expect(html).toContain("Alice");
    expect(html).toContain("Se déconnecter");
  });

  it("expose le bouton de portail groupe quand l'utilisateur a un rattachement groupe", () => {
    const html = renderNotice({ hasGroupRole: true });
    expect(html).toContain("/group/dashboard");
    expect(html).toContain("Ouvrir le portail groupe");
    // Pas de bouton plateforme si l'utilisateur n'est pas admin plateforme
    expect(html).not.toContain("/platform/dashboard");
  });

  it("expose le bouton plateforme pour un administrateur plateforme", () => {
    const html = renderNotice({ isPlatformAdmin: true });
    expect(html).toContain("/platform/dashboard");
    // L'apostrophe est HTML-encodé par React ; on teste sur le href + un
    // sous-segment sans apostrophe (le « plateforme » du label).
    expect(html).toMatch(/plateforme/);
  });

  it("expose les deux portails alternatifs si l'utilisateur cumule les rôles", () => {
    const html = renderNotice({ hasGroupRole: true, isPlatformAdmin: true });
    expect(html).toContain("/group/dashboard");
    expect(html).toContain("/platform/dashboard");
  });

  it("n'affiche pas de portail alternatif pour un utilisateur sans rôle transverse", () => {
    const html = renderNotice({ hasGroupRole: false, isPlatformAdmin: false });
    expect(html).not.toContain("/group/dashboard");
    expect(html).not.toContain("/platform/dashboard");
  });

  it("utilise un landmark <main> avec un titre accessible (a11y)", () => {
    const html = renderNotice();
    expect(html).toMatch(/<main[^>]*aria-labelledby="no-establishment-title"/);
    expect(html).toMatch(/id="no-establishment-title"/);
  });
});