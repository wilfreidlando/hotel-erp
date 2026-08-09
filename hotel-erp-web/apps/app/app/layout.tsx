import type { Metadata, Viewport } from "next";
import { Fraunces } from "next/font/google";
import { AppProviders } from "@/application/providers/app-providers";
import "./globals.css";

// D-043 — display face, utilisée avec retenue (titres de page, hero)
// via la classe .font-display. next/font l'auto-héberge (pas de CDN,
// pas de saut de mise en page).
const fraunces = Fraunces({
  subsets: ["latin"],
  weight: ["300", "500", "600", "700"],
  style: ["normal", "italic"],
  variable: "--font-fraunces",
  display: "swap",
});

export const metadata: Metadata = {
  title: "MYHOTEL237",
  description: "Toutes les opérations en un seul endroit",
};

export const viewport: Viewport = {
  themeColor: "#241A11",
};

export default function RootLayout({ children }: { children: React.ReactNode }) {
  return (
    <html lang="fr" suppressHydrationWarning className={fraunces.variable}>
      <body>
        <AppProviders>{children}</AppProviders>
      </body>
    </html>
  );
}
