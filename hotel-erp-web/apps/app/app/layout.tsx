import type { Metadata } from "next";
import { Providers } from "./providers/Providers";
import { NextIntlClientProvider } from "next-intl";
import { getLocale, getMessages } from "next-intl/server";

import "./globals.css";
import { themePreHydrationScript } from "@/components/theme/theme-provider";
import { SwRegister } from "@/components/pwa/sw-register";

export const metadata: Metadata = {
  title: "Hotel ERP",
  description: "Multi-tenant, offline-first hospitality platform",
  manifest: "/manifest.json",
  themeColor: "#0ea5e9",
};

export default async function RootLayout({
  children,
}: {
  children: React.ReactNode;
}) {
  const locale = await getLocale();
  const messages = await getMessages();

  return (
    <html lang={locale} suppressHydrationWarning>
      <head>
        {/* Apply the persisted theme BEFORE React hydrates to avoid
            a flash of incorrect theme (FOUC). Must stay tiny and
            dependency-free — it runs in a strict CSP context. */}
        <script dangerouslySetInnerHTML={{ __html: themePreHydrationScript }} />
      </head>
      <body>
        {/* Service Worker registration. Renders nothing; just runs the
            navigator.serviceWorker.register() call once on mount in
            production builds. Placed outside NextIntlClientProvider so
            a missing i18n message catalog can't prevent the SW from
            installing. */}
        <SwRegister />
        <NextIntlClientProvider messages={messages} locale={locale}>
          <Providers>{children}</Providers>
        </NextIntlClientProvider>
      </body>
    </html>
  );
}
