import { describe, expect, it, vi, beforeEach } from "vitest";
import React from "react";
import { renderToStaticMarkup } from "react-dom/server";
import { I18nProvider } from "@/i18n/i18n";
import { ToastProvider } from "@/presentation/primitives/toast";
import { RoleComposer, type RoleComposerProps } from "./RoleComposer";

const sampleRoles = [
  { id: "r1", slug: "super_admin", name: "Super admin", description: null, is_system: true, is_protected: true },
  { id: "r2", slug: "support_platform", name: "Support plateforme", description: null, is_system: true, is_protected: false },
  { id: "r3", slug: "rh_cm", name: "RH custom", description: "Rôle custom", is_system: false, is_protected: false },
];

const samplePermissions = [
  { id: "p1", slug: "platform.team.read", name: "Lire équipe", group: "platform.team", description: "Voir l'équipe", is_sensitive: false },
  { id: "p2", slug: "platform.team.invite", name: "Inviter membre", group: "platform.team", description: null, is_sensitive: true },
  { id: "p3", slug: "platform.billing.read", name: "Lire facturation", group: "platform.billing", description: null, is_sensitive: false },
];

const sampleAssigned = [
  { role_id: "r1", permission_id: "p1" },
  { role_id: "r1", permission_id: "p2" },
  { role_id: "r1", permission_id: "p3" },
];

function renderComposer(props: Partial<RoleComposerProps> = {}) {
  return renderToStaticMarkup(
    React.createElement(
      I18nProvider,
      null,
      React.createElement(
        ToastProvider,
        null,
        React.createElement(RoleComposer, {
          roles: sampleRoles,
          permissions: samplePermissions,
          assigned: sampleAssigned,
          isLoading: false,
          error: null,
          onCreateRole: async () => {},
          onReplaceRolePermissions: async () => {},
          onDeleteRole: async () => {},
          ...props,
        }),
      ),
    ),
  );
}

describe("RoleComposer (R1)", () => {
  beforeEach(() => {
    vi.restoreAllMocks();
  });

  it("affiche la liste des rôles à gauche", () => {
    const html = renderComposer();
    expect(html).toContain("Super admin");
    expect(html).toContain("Support plateforme");
    expect(html).toContain("RH custom");
    expect(html).toContain("Rôle système");
  });

  it("affiche l'état vide tant qu'aucun rôle n'est sélectionné", () => {
    // Les permissions ne se rendent qu'après sélection d'un rôle
    // (interaction couverte par le test Playwright T3). Sans
    // sélection, on affiche l'invite de choix.
    const html = renderComposer();
    expect(html).toContain(
      "Choisissez un rôle dans la liste de gauche",
    );
  });

  it("gère le cas vide — pas de rôles", () => {
    const html = renderComposer({ roles: [] });
    // Pas de crash, le composant affiche l'état vide
    expect(html).toContain("Rôles");
  });

  it("gère le cas vide — pas de permissions", () => {
    const html = renderComposer({ permissions: [] });
    expect(html).toContain("Rôles");
  });

  it("gère l'état de chargement", () => {
    const html = renderComposer({ isLoading: true });
    expect(html).toContain("Chargement");
  });

  it("gère l'état d'erreur", () => {
    const html = renderComposer({ error: new Error("Boom") });
    expect(html).toContain("Erreur");
  });

  it("expose les noms des rôles dans la liste de gauche", () => {
    const html = renderComposer();
    expect(html).toContain("Super admin");
    expect(html).toContain("Support plateforme");
    expect(html).toContain("RH custom");
  });

  it("compte les permissions par rôle", () => {
    const html = renderComposer();
    // Super admin a p1, p2, p3 assignées ; les autres rôles, aucune.
    expect(html).toContain("super_admin · 3 perm.");
    expect(html).toContain("support_platform · 0 perm.");
    expect(html).toContain("rh_cm · 0 perm.");
  });

  it("marque les rôles système d'un badge dédié", () => {
    const html = renderComposer();
    // Deux rôles système (super_admin, support_platform), un custom.
    expect(
      (html.match(/data-testid="role-system-badge"/g) ?? []).length,
    ).toBe(2);
  });
});
