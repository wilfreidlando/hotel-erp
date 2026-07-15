import { getRequestConfig } from "next-intl/server";
import { cookies, headers } from "next/headers";
import { notFound } from "next/navigation";

export const locales = ["fr", "en"] as const;
export type AppLocale = (typeof locales)[number];
export const defaultLocale: AppLocale = "fr";

/**
 * Cookie name used by the LocaleSwitcher to persist the user's
 * choice across reloads. Kept as a constant so the cookie write in
 * `components/locale/locale-switcher.tsx` and the read here can
 * never drift apart.
 */
export const LOCALE_COOKIE = "NEXT_LOCALE";

/**
 * Loads the right message catalog for the active locale.
 *
 * Locale resolution order (first match wins):
 *   1. The `NEXT_LOCALE` cookie — set by the LocaleSwitcher.
 *   2. The `Accept-Language` request header — set by the browser.
 *   3. The `defaultLocale` ("fr").
 *
 * Switching to a `/fr/...` URL strategy is a 1-line change here
 * (read from `requestLocale` instead of the cookie / header).
 */
export default getRequestConfig(async () => {
  const cookieStore = await cookies();
  const headerStore = await headers();

  const fromCookie = cookieStore.get(LOCALE_COOKIE)?.value;
  const fromHeader = headerStore.get("accept-language")?.split(",")[0]?.trim().toLowerCase().split("-")[0];

  const candidate = fromCookie ?? fromHeader ?? defaultLocale;
  const locale: AppLocale = (locales as readonly string[]).includes(candidate)
    ? (candidate as AppLocale)
    : defaultLocale;

  let messages: Record<string, string> = {};
  try {
    messages = (await import(`../messages/${locale}.json`)).default as Record<string, string>;
  } catch {
    notFound();
  }

  return {
    locale,
    messages,
    timeZone: "Europe/Paris",
    now: new Date(),
  };
});
