import { redirect } from "next/navigation";
import { headers, cookies } from "next/headers";

/**
 * Server-side auth gate for the /platform/* routes.
 *
 * Forwards the request's cookies to the backend `/auth/me` endpoint
 * (handled by the running api container) and:
 *   - 200 → user is authenticated, we render the page server-side
 *   - else → redirect to /login
 *
 * The platform-admin authorization itself is enforced by the client
 * `PlatformShell` component (which redirects non-admin users to
 * `/dashboard`). We do it client-side because the role check needs the
 * session payload, which requires the api response.
 */
export default async function PlatformLayout({ children }: { children: React.ReactNode }) {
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
    const res = await fetch(`${proto}://${host}/api/v1/auth/me`, {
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
