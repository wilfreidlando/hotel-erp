import Link from "next/link";
import { ArrowRight, BedDouble, CalendarCheck, Receipt, ShieldCheck, Sparkles, Globe } from "lucide-react";
import { Button, Badge } from "@/presentation/primitives";
import { getSession } from "@/application/auth/session-server";

/**
 * Public landing page (Vol.1 — homepage).
 *
 * Auth-aware: an authenticated user gets a personalized hero with a
 * shortcut to their dashboard; an anonymous visitor sees the marketing
 * hero + CTAs.
 *
 * Server component — no client JS shipped for anonymous visits.
 */
export default async function HomePage() {
  const session = await getSession();

  if (session) {
    const target = session.isPlatformAdmin ? "/platform/dashboard" : "/dashboard";
    return <SignedInHero name={session.user.name} role={session.isPlatformAdmin ? "Plateforme" : "Établissement"} target={target} />;
  }

  return <PublicHero />;
}

function PublicHero() {
  return (
    <main className="min-h-screen bg-canvas">
      {/* Top bar */}
      <header className="border-b border-ink-100">
        <div className="mx-auto flex max-w-6xl items-center justify-between px-6 py-4">
          <Link href="/" className="flex items-center gap-2">
            <div className="flex h-9 w-9 items-center justify-center rounded-md bg-ink-950 text-gold-500">
              <BedDouble className="h-4 w-4" />
            </div>
            <span className="font-display text-base font-medium tracking-tight text-ink-900">Maison</span>
            <span className="text-[10px] uppercase tracking-[0.25em] text-gold-700">Hospitality Suite</span>
          </Link>
          <nav className="flex items-center gap-2">
            <Button asChild variant="ghost" size="sm">
              <Link href="/login">Se connecter</Link>
            </Button>
            <Button asChild variant="gold" size="sm" rightIcon={<ArrowRight className="h-4 w-4" />}>
              <Link href="/login">Démarrer l&apos;essai</Link>
            </Button>
          </nav>
        </div>
      </header>

      {/* Hero — split, full-bleed left dark panel + right glass card form */}
      <section className="grid min-h-[calc(100vh-65px)] grid-cols-1 lg:grid-cols-2">
        <div className="relative hidden flex-col justify-between overflow-hidden bg-ink-950 p-12 text-ivory lg:flex">
          <div aria-hidden className="absolute -right-40 -top-40 h-[600px] w-[600px] rounded-full bg-gold-500/10 blur-3xl" />
          <div aria-hidden className="absolute -left-32 bottom-0 h-[400px] w-[400px] rounded-full bg-gold-500/5 blur-3xl" />

          <div className="relative z-10 flex items-center gap-3">
            <div className="flex h-10 w-10 items-center justify-center rounded-md bg-gold-500 text-ink-950">
              <BedDouble className="h-5 w-5" />
            </div>
            <div>
              <p className="font-display text-lg leading-tight">Maison</p>
              <p className="text-[10px] uppercase tracking-[0.25em] text-gold-300">Hospitality Suite</p>
            </div>
          </div>

          <div className="relative z-10 max-w-md">
            <p className="text-micro uppercase tracking-[0.25em] text-gold-300">Plateforme de gestion</p>
            <h1 className="mt-4 font-display text-display-xl leading-[1.05] text-ivory-50">
              L&apos;art de recevoir,
              <br />
              <span className="text-gold-gradient">reimaginé.</span>
            </h1>
            <div className="mt-8 gold-accent w-32" />
            <p className="mt-8 text-base leading-relaxed text-ivory-200">
              Pensé pour les établissements qui transforment chaque séjour en expérience.
              Réservations, opérations, facturation — orchestrés d&apos;un seul geste.
            </p>
          </div>

          <div className="relative z-10 flex items-center gap-2 text-xs text-ivory-300">
            <ShieldCheck className="h-4 w-4 text-gold-300" />
            <span>Chiffrement de bout en bout · Conformité RGPD · ISO 27001</span>
          </div>
        </div>

        {/* Right — value props + CTAs */}
        <div className="flex flex-col justify-center p-8 sm:p-12">
          <div className="mx-auto w-full max-w-md">
            <p className="text-micro uppercase tracking-[0.25em] text-gold-700 lg:hidden">Maison Hospitality Suite</p>
            <h2 className="mt-2 font-display text-display-md text-ink-900">
              Tout ce dont un établissement à 1 ou 50 hôtels a besoin.
            </h2>
            <p className="mt-3 text-sm leading-relaxed text-ink-500">
              Une plateforme unique pour piloter le quotidien et le stratégique — du check-in
              à la facturation, du yield management aux rapports BI.
            </p>

            <ul className="mt-6 space-y-3">
              <Feature icon={<CalendarCheck className="h-4 w-4" />} title="Réservations multicanales" body="Direct, OTA, groupes, entreprises — un seul planning consolidé." />
              <Feature icon={<BedDouble className="h-4 w-4" />} title="Chambres et services" body="Floor plan, housekeeping, POS restaurant/bar, room service, minibar." />
              <Feature icon={<Receipt className="h-4 w-4" />} title="Facturation et ledgers" body="Folios, paiements partiels, avoirs, city ledger, rapports." />
              <Feature icon={<Sparkles className="h-4 w-4" />} title="Yield & Marketing" body="Règles de yield automatiques, codes promo, segments CDP, campagnes." />
              <Feature icon={<Globe className="h-4 w-4" />} title="Offline-first" body="PowerSync intégré — les terminaux opèrent sans réseau, synchronisation auto." />
            </ul>

            <div className="mt-8 flex flex-col gap-3 sm:flex-row">
              <Button asChild variant="primary" size="lg" fullWidth rightIcon={<ArrowRight className="h-4 w-4" />}>
                <Link href="/login">Se connecter</Link>
              </Button>
              <Button asChild variant="outline" size="lg" fullWidth>
                <Link href="/login">Demander une démo</Link>
              </Button>
            </div>
            <p className="mt-4 text-center text-xs text-ink-400">
              Essai gratuit 30 jours · Aucune carte requise
            </p>
          </div>
        </div>
      </section>
    </main>
  );
}

function Feature({ icon, title, body }: { icon: React.ReactNode; title: string; body: string }) {
  return (
    <li className="flex items-start gap-3">
      <span className="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-md bg-canvas-subtle text-gold-700">
        {icon}
      </span>
      <div>
        <p className="text-sm font-medium text-ink-900">{title}</p>
        <p className="text-xs text-ink-500">{body}</p>
      </div>
    </li>
  );
}

function SignedInHero({ name, role, target }: { name: string; role: string; target: string }) {
  return (
    <main className="flex min-h-screen items-center justify-center bg-canvas-subtle p-6">
      <div className="w-full max-w-md rounded-lg border border-ink-100 bg-canvas p-8 shadow-elevated">
        <div className="flex items-center gap-3">
          <div className="flex h-12 w-12 items-center justify-center rounded-md bg-ink-950 text-gold-500">
            <BedDouble className="h-5 w-5" />
          </div>
          <div>
            <p className="text-micro uppercase tracking-[0.25em] text-gold-700">Maison</p>
            <p className="font-display text-base text-ink-900">Bon retour, {name}.</p>
          </div>
        </div>
        <div className="mt-4 flex items-center gap-2">
          <Badge variant="gold">{role}</Badge>
          <span className="text-xs text-ink-500">Session active</span>
        </div>
        <div className="mt-6">
          <Button asChild variant="primary" size="lg" fullWidth rightIcon={<ArrowRight className="h-4 w-4" />}>
            <Link href={target}>Continuer vers votre espace</Link>
          </Button>
        </div>
      </div>
    </main>
  );
}
