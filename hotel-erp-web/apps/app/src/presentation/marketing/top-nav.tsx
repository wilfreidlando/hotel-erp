import Link from "next/link";
import { BedDouble, Menu, X } from "lucide-react";
import { MarketingCta } from "./marketing-cta";

/**
 * Top navigation for the marketing site. Sticky, glass background
 * on scroll, with a CTA on the right.
 */
export function TopNav() {
  return (
    <header className="sticky top-0 z-30 border-b border-ink-100/60 bg-canvas/80 backdrop-blur-md">
      <div className="mx-auto flex max-w-7xl items-center justify-between px-6 py-4">
        <Link href="/" className="flex items-center gap-2.5" aria-label="MYHOTEL237 — Accueil">
          <div className="flex h-9 w-9 items-center justify-center rounded-md bg-ink-950 text-gold-500">
            <BedDouble className="h-4 w-4" />
          </div>
          <span className="font-display text-base font-medium tracking-tight text-ink-900">
            MYHOTEL237
          </span>
          <span className="hidden text-[10px] uppercase tracking-[0.25em] text-gold-700 sm:inline">
            Gestion hôtelière
          </span>
        </Link>
        <nav className="hidden items-center gap-8 md:flex" aria-label="Sections">
          <a
            href="#features"
            className="text-sm font-medium text-ink-600 transition-colors hover:text-ink-900"
          >
            Produit
          </a>
          <a
            href="#pricing"
            className="text-sm font-medium text-ink-600 transition-colors hover:text-ink-900"
          >
            Tarifs
          </a>
          <a
            href="#use-cases"
            className="text-sm font-medium text-ink-600 transition-colors hover:text-ink-900"
          >
            Établissements
          </a>
          <a
            href="#faq"
            className="text-sm font-medium text-ink-600 transition-colors hover:text-ink-900"
          >
            FAQ
          </a>
        </nav>
        <div className="flex items-center gap-2">
          <Link
            href="/login"
            className="hidden text-sm font-medium text-ink-700 transition-colors hover:text-ink-900 md:inline"
          >
            Se connecter
          </Link>
          <MarketingCta
            label="Démarrer l'essai"
            size="sm"
            className="hidden md:inline-flex"
          />
          <details className="relative md:hidden">
            <summary className="flex h-9 w-9 cursor-pointer list-none items-center justify-center rounded-md text-ink-700 transition-colors hover:bg-canvas-subtle">
              <span className="sr-only">Menu</span>
              <Menu className="h-4 w-4" aria-hidden />
            </summary>
            <div className="absolute right-0 top-full mt-2 w-64 overflow-hidden rounded-lg border border-ink-100 bg-canvas p-3 shadow-elevated">
              <nav className="flex flex-col gap-1 text-sm" aria-label="Sections">
                <a href="#features" className="rounded-md px-3 py-2 text-ink-700 hover:bg-canvas-subtle">
                  Produit
                </a>
                <a href="#pricing" className="rounded-md px-3 py-2 text-ink-700 hover:bg-canvas-subtle">
                  Tarifs
                </a>
                <a href="#use-cases" className="rounded-md px-3 py-2 text-ink-700 hover:bg-canvas-subtle">
                  Établissements
                </a>
                <a href="#faq" className="rounded-md px-3 py-2 text-ink-700 hover:bg-canvas-subtle">
                  FAQ
                </a>
                <hr className="my-2 border-ink-100" />
                <Link
                  href="/login"
                  className="rounded-md px-3 py-2 text-ink-700 hover:bg-canvas-subtle"
                >
                  Se connecter
                </Link>
                <MarketingCta label="Démarrer l'essai" size="sm" className="w-full" />
              </nav>
            </div>
          </details>
        </div>
      </div>
    </header>
  );
}
