import {
  BedDouble,
  Tag,
  Users,
  Check,
  ArrowRight,
  Sparkles,
} from "lucide-react";

/**
 * HowItWorks — 3 steps to operational (Sprint Polish Marketing).
 *
 *   1. Sign up + create your first hotel (60 seconds)
 *   2. The onboarding wizard walks you through rooms, tariffs,
 *      team (5 minutes)
 *   3. Open the dashboard. Offline-first means the front desk
 *      can scan a check-in even if the Wi-Fi dies.
 *
 * Numbered steps, generous whitespace, gold accent on the
 * number circle. Designed to read in 5 seconds.
 */
export function HowItWorks() {
  const steps = [
    {
      n: 1,
      icon: Sparkles,
      title: "Créez votre hôtel",
      body: "Email + nom de l'hôtel + pays. La trial de 14 jours démarre immédiatement, sans carte bancaire.",
      cta: { label: "Démarrer", href: "/signup?plan=starter" },
    },
    {
      n: 2,
      icon: BedDouble,
      title: "Configurez votre setup",
      body: "Le wizard 4 étapes crée vos catégories de chambres, vos chambres physiques, votre plan tarifaire et invite votre équipe.",
      cta: null,
    },
    {
      n: 3,
      icon: Users,
      title: "Recevez vos premiers clients",
      body: "Le front desk scanne un check-in même hors-ligne. La facturation, le reporting et le yield tournent en arrière-plan.",
      cta: null,
    },
  ];

  return (
    <section className="bg-canvas-subtle/40 py-24">
      <div className="mx-auto max-w-7xl px-6">
        <header className="mx-auto max-w-2xl text-center">
          <p className="text-micro uppercase tracking-[0.25em] text-gold-700">
            Comment ça marche
          </p>
          <h2 className="mt-3 font-display text-display-lg text-ink-900">
            De l&apos;inscription à la première réservation, en 10 minutes.
          </h2>
          <p className="mt-4 text-base text-ink-500">
            Pas de migration de 6 mois. Pas de consultant. Pas de PowerPoint.
            Vous créez votre hôtel, vous configurez, vous ouvrez.
          </p>
        </header>

        <ol className="mt-16 grid grid-cols-1 gap-6 lg:grid-cols-3">
          {steps.map((s) => (
            <li
              key={s.n}
              className="group relative flex flex-col rounded-2xl border border-ink-100 bg-canvas p-7 transition-shadow hover:shadow-elevated"
            >
              {/* Step number — large gold display */}
              <span
                aria-hidden
                className="absolute -top-5 left-7 flex h-10 w-10 items-center justify-center rounded-full bg-ink-950 font-display text-base text-gold-300 ring-4 ring-canvas"
              >
                {s.n.toString().padStart(2, "0")}
              </span>

              <span className="mt-3 flex h-10 w-10 items-center justify-center rounded-md bg-canvas-subtle text-gold-700">
                <s.icon className="h-5 w-5" aria-hidden />
              </span>

              <h3 className="mt-5 font-display text-xl text-ink-900">
                {s.title}
              </h3>
              <p className="mt-2 text-sm leading-relaxed text-ink-600">
                {s.body}
              </p>

              {s.cta && (
                <a
                  href={s.cta.href}
                  className="mt-5 inline-flex items-center gap-1 text-sm font-medium text-gold-700 hover:text-gold-800"
                >
                  {s.cta.label}
                  <ArrowRight className="h-3.5 w-3.5" />
                </a>
              )}

              {/* Connecting line (desktop only, between cards) */}
              {s.n < 3 && (
                <span
                  aria-hidden
                  className="absolute -right-3 top-1/2 hidden h-px w-6 -translate-y-1/2 bg-ink-200 lg:block"
                />
              )}
            </li>
          ))}
        </ol>
      </div>
    </section>
  );
}
