import Link from "next/link";
import { BedDouble, Github, Linkedin, Twitter } from "lucide-react";

const COLUMNS: { title: string; links: { label: string; href: string }[] }[] = [
  {
    title: "Produit",
    links: [
      { label: "Fonctionnalités", href: "/#features" },
      { label: "Tarifs", href: "/#pricing" },
      { label: "Établissements", href: "/#use-cases" },
      { label: "Changelog", href: "/changelog" },
      { label: "Status", href: "https://status.maison.app" },
    ],
  },
  {
    title: "Ressources",
    links: [
      { label: "Documentation API", href: "/docs/api" },
      { label: "Guide de démarrage", href: "/docs/quickstart" },
      { label: "Centre d'aide", href: "/help" },
      { label: "Communauté", href: "/community" },
      { label: "Webinars", href: "/webinars" },
    ],
  },
  {
    title: "Entreprise",
    links: [
      { label: "À propos", href: "/about" },
      { label: "Carrières", href: "/careers" },
      { label: "Presse", href: "/press" },
      { label: "Partenaires", href: "/partners" },
      { label: "Contact", href: "/contact" },
    ],
  },
  {
    title: "Légal",
    links: [
      { label: "Conditions générales", href: "/legal/terms" },
      { label: "Politique de confidentialité", href: "/legal/privacy" },
      { label: "DPA", href: "/legal/dpa" },
      { label: "Cookies", href: "/legal/cookies" },
      { label: "RGPD", href: "/legal/gdpr" },
    ],
  },
];

export function SiteFooter() {
  return (
    <footer className="border-t border-ink-100 bg-canvas py-16">
      <div className="mx-auto max-w-7xl px-6">
        <div className="grid grid-cols-2 gap-8 md:grid-cols-6">
          <div className="col-span-2">
            <Link href="/" className="flex items-center gap-2.5">
              <div className="flex h-9 w-9 items-center justify-center rounded-md bg-ink-950 text-gold-500">
                <BedDouble className="h-4 w-4" />
              </div>
              <div>
                <p className="font-display text-base font-medium tracking-tight text-ink-900">
                  Maison
                </p>
                <p className="text-[10px] uppercase tracking-[0.25em] text-gold-700">
                  Hospitality Suite
                </p>
              </div>
            </Link>
            <p className="mt-4 max-w-xs text-sm leading-relaxed text-ink-500">
              La plateforme de gestion hôtelière pensée pour les établissements
              qui transforment chaque séjour en expérience.
            </p>
            <div className="mt-5 flex items-center gap-2">
              <a
                href="https://twitter.com/maison_app"
                aria-label="Twitter"
                className="flex h-9 w-9 items-center justify-center rounded-md border border-ink-100 text-ink-500 transition-colors hover:bg-canvas-subtle hover:text-ink-900"
              >
                <Twitter className="h-4 w-4" />
              </a>
              <a
                href="https://linkedin.com/company/maison-app"
                aria-label="LinkedIn"
                className="flex h-9 w-9 items-center justify-center rounded-md border border-ink-100 text-ink-500 transition-colors hover:bg-canvas-subtle hover:text-ink-900"
              >
                <Linkedin className="h-4 w-4" />
              </a>
              <a
                href="https://github.com/maison-app"
                aria-label="GitHub"
                className="flex h-9 w-9 items-center justify-center rounded-md border border-ink-100 text-ink-500 transition-colors hover:bg-canvas-subtle hover:text-ink-900"
              >
                <Github className="h-4 w-4" />
              </a>
            </div>
          </div>

          {COLUMNS.map((col) => (
            <div key={col.title}>
              <p className="text-[10px] font-semibold uppercase tracking-[0.2em] text-ink-700">
                {col.title}
              </p>
              <ul className="mt-4 space-y-2.5 text-sm">
                {col.links.map((link) => (
                  <li key={link.label}>
                    <Link
                      href={link.href}
                      className="text-ink-500 transition-colors hover:text-ink-900"
                    >
                      {link.label}
                    </Link>
                  </li>
                ))}
              </ul>
            </div>
          ))}
        </div>

        <div className="mt-12 flex flex-col gap-3 border-t border-ink-100 pt-6 text-xs text-ink-400 sm:flex-row sm:items-center sm:justify-between">
          <p>© {new Date().getFullYear()} Maison Hospitality Suite — Tous droits réservés.</p>
          <p>Hébergé en France · Conforme RGPD · ISO 27001 en cours</p>
        </div>
      </div>
    </footer>
  );
}
