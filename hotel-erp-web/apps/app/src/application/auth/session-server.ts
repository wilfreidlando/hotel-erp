/**
 * Server-side session helper — used by Server Components to know who
 * the visitor is *without* relying on the client-side SessionProvider.
 *
 * Strategy: forward the incoming request's cookies to `/auth/me`.
 *   - 200 → user is authenticated; we return a `Session`-shaped object.
 *   - anything else (401 / network) → anonymous.
 *
 * Why not the client SessionProvider? Because Server Components run
 * before any JS is shipped to the browser; we can't wait for the
 * client-side `useEffect` to hydrate. The forward-cookie pattern is
 * the canonical Next.js way.
 */
import { headers, cookies } from "next/headers";
import type { Session } from "@hotel-erp/auth";
import type { User } from "@hotel-erp/domain-types";

export interface ServerSession {
  session: Session;
  user: User;
  isPlatformAdmin: boolean;
  establishmentId: string | null;
}

export async function getSession(): Promise<ServerSession | null> {
  try {
    const cookieStore = await cookies();
    const cookieHeader = cookieStore
      .getAll()
      .map((c) => `${c.name}=${c.value}`)
      .join("; ");
    const h = await headers();
    const proto = h.get("x-forwarded-proto") ?? "http";
    const host = h.get("host");
    if (!host) return null;
    const url = `${proto}://${host}/api/v1/auth/me`;

    const res = await fetch(url, {
      headers: {
        Accept: "application/json",
        // Forward the incoming cookies so Sanctum can authenticate.
        ...(cookieHeader ? { Cookie: cookieHeader } : {}),
      },
      cache: "no-store",
    });
    if (!res.ok) return null;

    const payload = (await res.json().catch(() => null)) as { data?: User } | null;
    if (!payload?.data) return null;
    const user = payload.data;

    // Reconstruct a Session-like object from the user payload. Token is
    // NOT reconstructed (the cookie holds it); we only need identity.
    // Pick a default establishment so Server Components that call
    // `useEstablishmentId()` get a non-null value on first render.
    const defaultEst = pickDefaultEstablishmentId(user);
    const session: Session = {
      token: "",
      user,
      expiresAt: Date.now() + 60 * 60 * 1000,
      establishmentId: defaultEst,
      locale: user.locale ?? "fr",
    };
    return {
      session,
      user,
      isPlatformAdmin: Boolean(user.is_platform_admin),
      establishmentId: defaultEst,
    };
  } catch {
    return null;
  }
}

/**
 * Same default-establishment rule as the client-side
 * SessionProvider (see Sprint 6A). Priority: active pivot row,
 * then active user_role, then any establishment.
 */
function pickDefaultEstablishmentId(user: User): string | null {
  const active = (user.establishments ?? []).filter((e) => e.active !== false);
  if (active.length > 0 && active[0]) {
    return active[0].id;
  }
  const viaRole = (user.roles ?? []).find((r) => r.establishment_id && r.is_active);
  if (viaRole?.establishment_id) {
    return viaRole.establishment_id;
  }
  const any = (user.establishments ?? [])[0];
  return any ? any.id : null;
}
