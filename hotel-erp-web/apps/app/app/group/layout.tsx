import { redirect } from "next/navigation";
import { headers, cookies } from "next/headers";

/**
 * Server-side auth gate for the /group/* routes (siège client).
 *
 * Sits at `app/group/layout.tsx` — a **literal folder** (not a route
 * group in parentheses) so the URL prefix `/group` is preserved. The
 * back-office uses a route group (`(backoffice)/`) because its routes
 * have no prefix; the platform portal uses a literal folder too
 * (`app/platform/`) — both conventions coexist by design.
 *
 * Forwards the request cookies to the backend `/group/auth/me`
 * endpoint and:
 *   - 200 → user is authenticated AND has a group perimeter
 *   - else → redirect to /login
 *
 * Differs from `app/platform/layout.tsx` by the endpoint (the group
 * portal has its own auth route — see `api.group.php` §1) and by the
 * absence of an `is_platform_admin` check: the group context is the
 * gate itself, not a role flag. The client-side `GroupShell` then
 * hardens the gate further by checking `session.user.group_id` and
 * routing pure-establishment users back to `/dashboard` (cf. A18 —
 * "pas de vue fusionnée inter-périmètres").
 *
 * Why not check the role here? The session payload (and therefore
 * the user roles) requires the api response — same constraint as the
 * platform layout.
 */
export default async function GroupLayout({ children }: { children: React.ReactNode }) {
  const h = await headers();
  const proto = h.get("x-forwarded-proto") ?? "http";
  const host = h.get("host");
  if (!host) {
    return <>{children}</>;
  }

  const cookieHeader = (await cookies())
    .getAll()
    .map((c) => `${c.name}=${c.value}`)
    .join("; ");

  try {
    const res = await fetch(`${proto}://${host}/api/v1/group/auth/me`, {
      headers: {
        Accept: "application/json",
        ...(cookieHeader ? { Cookie: cookieHeader } : {}),
      },
      cache: "no-store",
    });
    if (!res.ok) {
      redirect("/login");
    }
  } catch {
    redirect("/login");
  }
  return <>{children}</>;
}