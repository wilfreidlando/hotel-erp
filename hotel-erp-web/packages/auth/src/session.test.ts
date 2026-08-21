import { describe, expect, it } from "vitest";
import { buildSession, hasNoActiveEstablishment, type Session } from "./session";
import type { User } from "@hotel-erp/domain-types";

function user(overrides: Partial<User> = {}): User {
  return {
    id: "u-1",
    email: "alice@hotel.test",
    name: "Alice",
    locale: "fr",
    is_platform_admin: false,
    group_id: null,
    mfa_enabled: false,
    email_verified_at: null,
    last_login_at: null,
    last_login_ip: null,
    created_at: null,
    updated_at: null,
    ...overrides,
  };
}

function session(args: {
  establishments?: User["establishments"];
  group_id?: User["group_id"];
  is_platform_admin?: boolean;
  establishmentId?: string | null;
}): Session {
  return buildSession({
    token: "tok",
    user: user({
      establishments: args.establishments,
      group_id: args.group_id,
      is_platform_admin: args.is_platform_admin,
    }),
    establishmentId: args.establishmentId ?? null,
  });
}

describe("hasNoActiveEstablishment", () => {
  it("returns false when session is null (fail-closed on session)", () => {
    expect(hasNoActiveEstablishment(null)).toBe(false);
    expect(hasNoActiveEstablishment(undefined)).toBe(false);
  });

  it("returns true when user has no establishments field at all", () => {
    const s = session({});
    expect(s.user.establishments).toBeUndefined();
    expect(hasNoActiveEstablishment(s)).toBe(true);
  });

  it("returns true when user has an empty establishments list", () => {
    const s = session({ establishments: [] });
    expect(hasNoActiveEstablishment(s)).toBe(true);
  });

  it("returns false when the user has at least one active establishment", () => {
    const s = session({
      establishments: [
        { id: "e-1", name: "Hôtel Plage", role: "director", active: true },
      ],
    });
    expect(hasNoActiveEstablishment(s)).toBe(false);
  });

  it("returns true when all establishments are inactive", () => {
    const s = session({
      establishments: [
        { id: "e-1", name: "Ancien hôtel", role: null, active: false },
      ],
    });
    expect(hasNoActiveEstablishment(s)).toBe(true);
  });

  it("returns false as soon as one establishment is active (mixed)", () => {
    const s = session({
      establishments: [
        { id: "e-1", name: "Ancien", role: null, active: false },
        { id: "e-2", name: "Courant", role: "director", active: true },
      ],
    });
    expect(hasNoActiveEstablishment(s)).toBe(false);
  });

  it("covers the F3 scenario: group-only user with no establishment binding", () => {
    // Cas F3 du rapport d'audit : un utilisateur avec un rattachement
    // groupe actif (responsable_groupe) mais 0 rattachement
    // établissement. Si un cookie `eid` périmé le place sur le
    // portail back-office, il ne doit PAS voir l'UI back-office
    // vide — il doit voir le `NoEstablishmentNotice` qui l'oriente
    // vers /group/dashboard.
    const s = session({
      group_id: "g-1",
      establishments: [],
      establishmentId: null,
    });
    expect(hasNoActiveEstablishment(s)).toBe(true);
    expect(!!s.user.group_id).toBe(true);
  });

  it("covers the F3 scenario: platform admin with no establishment binding", () => {
    // Variante F3 : un platform admin qui n'a (volontairement) aucun
    // rattachement établissement. Il doit pouvoir rebondir vers
    // /platform/dashboard.
    const s = session({
      is_platform_admin: true,
      establishments: [],
      establishmentId: null,
    });
    expect(hasNoActiveEstablishment(s)).toBe(true);
    expect(!!s.user.is_platform_admin).toBe(true);
  });
});