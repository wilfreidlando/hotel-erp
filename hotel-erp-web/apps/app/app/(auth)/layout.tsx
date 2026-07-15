import * as React from "react";
import Image from "next/image";
import { getTranslations, getLocale } from "next-intl/server";

/**
 * Auth route group layout — 2-column split:
 *   - Left: editorial hero with brand mark + tagline + subtle backdrop.
 *   - Right: the actual auth form (login, password reset, etc.).
 *
 * The split collapses to a single column on mobile.
 *
 * The hero copy is read from the active locale's message catalog
 * (`auth.hero.*` + `app.name` + `app.copyright`). Editing those
 * keys in `messages/{fr,en}.json` is enough to change the page.
 */
export default async function AuthLayout({ children }: { children: React.ReactNode }) {
  const t = await getTranslations("auth.hero");
  const ta = await getTranslations("app");
  const locale = await getLocale();
  const year = new Date().getFullYear();

  return (
    <div
      className="min-h-screen w-full"
      style={{
        backgroundColor: "var(--color-bg)",
        color: "var(--color-ink)",
      }}
    >
      <div className="grid min-h-screen w-full lg:grid-cols-2">
        {/* Hero — only visible on lg+ */}
        <aside
          className="relative hidden flex-col justify-between overflow-hidden p-12 lg:flex"
          style={{
            background:
              "linear-gradient(135deg, var(--color-accent-soft) 0%, var(--color-surface-2) 100%)",
          }}
          aria-hidden
        >
          {/* Subtle decorative arcs */}
          <svg
            className="pointer-events-none absolute inset-0 h-full w-full opacity-[0.06]"
            viewBox="0 0 600 800"
            preserveAspectRatio="xMidYMid slice"
          >
            <defs>
              <linearGradient id="hero-arc" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0%" stopColor="var(--color-accent)" />
                <stop offset="100%" stopColor="var(--color-accent-hover)" />
              </linearGradient>
            </defs>
            <circle cx="500" cy="200" r="300" fill="none" stroke="url(#hero-arc)" strokeWidth="1" />
            <circle cx="500" cy="200" r="200" fill="none" stroke="url(#hero-arc)" strokeWidth="1" />
            <circle cx="500" cy="200" r="100" fill="none" stroke="url(#hero-arc)" strokeWidth="1" />
          </svg>

          {/* Logo */}
          <div className="relative flex items-center gap-3">
            <Image
              src="/logo.svg"
              alt={ta("name")}
              width={40}
              height={40}
              className="h-10 w-10"
              priority
            />
            <span
              className="font-serif text-xl font-semibold tracking-tight"
              style={{ color: "var(--color-ink)" }}
            >
              {ta("name")}
            </span>
          </div>

          {/* Editorial copy */}
          <div className="relative max-w-md space-y-6">
            <p
              className="font-serif text-3xl leading-snug"
              style={{ color: "var(--color-ink)" }}
            >
              {t("headline1")}
              <br />
              <span style={{ color: "var(--color-accent-hover)" }}>
                {t("headline2")}
              </span>
            </p>
            <p
              className="text-base leading-relaxed"
              style={{ color: "var(--color-ink-2)" }}
            >
              {t("subtitle")}
            </p>
            <div
              className="flex flex-wrap items-center gap-x-6 gap-y-2 text-xs uppercase tracking-widest"
              style={{ color: "var(--color-ink-3)" }}
            >
              <span>{t("tags.offline")}</span>
              <span aria-hidden>·</span>
              <span>{t("tags.multiTenant")}</span>
              <span aria-hidden>·</span>
              <span>{t("tags.openApi")}</span>
            </div>
          </div>

          {/* Bottom tagline */}
          <p
            className="relative text-xs"
            style={{ color: "var(--color-ink-3)" }}
            lang={locale}
          >
            {ta("copyright", { year })}
          </p>
        </aside>

        {/* Form column */}
        <main className="flex items-center justify-center p-6 sm:p-12">
          <div className="w-full max-w-md">{children}</div>
        </main>
      </div>
    </div>
  );
}
