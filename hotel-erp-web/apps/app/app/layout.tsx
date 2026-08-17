import type { Metadata, Viewport } from "next";
import { Geist, Geist_Mono } from "next/font/google";
import { AppProviders } from "@/application/providers/app-providers";
import "./globals.css";

// D-044 — Geist Sans (texte courant, titres) + Geist Mono (chiffres
// porteurs de sens), en remplacement d'IBM Plex Sans/Mono et Fraunces
// (D-043). next/font auto-héberge (pas de CDN, pas de saut de mise en page).
const geistSans = Geist({
  subsets: ["latin"],
  weight: ["400", "500", "600", "700"],
  variable: "--font-geist-sans",
  display: "swap",
});

const geistMono = Geist_Mono({
  subsets: ["latin"],
  weight: ["400", "500", "600"],
  variable: "--font-geist-mono",
  display: "swap",
});

export const metadata: Metadata = {
  title: "MYHOTEL237",
  description: "Toutes les opérations en un seul endroit",
};

export const viewport: Viewport = {
  themeColor: "#FAFAF8",
};

export default function RootLayout({ children }: { children: React.ReactNode }) {
  return (
    <html lang="fr" suppressHydrationWarning className={`${geistSans.variable} ${geistMono.variable}`}>
      <body>
        <AppProviders>{children}</AppProviders>
      </body>
    </html>
  );
}
