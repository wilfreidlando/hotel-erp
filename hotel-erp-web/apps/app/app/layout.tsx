import type { Metadata, Viewport } from "next";
import { AppProviders } from "@/application/providers/app-providers";
import "./globals.css";

export const metadata: Metadata = {
  title: "Hotel ERP",
  description: "Multi-tenant, offline-first hospitality platform",
};

export const viewport: Viewport = {
  themeColor: "#0ea5e9",
};

export default function RootLayout({ children }: { children: React.ReactNode }) {
  return (
    <html lang="fr" suppressHydrationWarning>
      <body>
        <AppProviders>{children}</AppProviders>
      </body>
    </html>
  );
}
