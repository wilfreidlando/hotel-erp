import { Building2, Castle, Home, Palmtree, Quote, Star } from "lucide-react";

/**
 * Use-cases — "by hotel type". Shows that Maison fits the
 * reality of every segment of the hospitality industry.
 */
export function UseCasesSection() {
  const cases = [
    {
      icon: <Building2 className="h-5 w-5" />,
      title: "Hôtels indépendants",
      body: "1 à 5 hôtels, 1 directeur, 5 à 25 utilisateurs. La plateforme s'adapte à votre taille et grandit avec vous.",
      quote: "« On a divisé par 3 le temps de check-in. »",
      author: "Hélène, Directrice — Sunrise Hospitality",
    },
    {
      icon: <Castle className="h-5 w-5" />,
      title: "Chaines & groupes",
      body: "Pilotez 5 à 50 établissements avec un tableau de bord groupe, un référentiel client unifié, et une BI consolidée.",
      quote: "« La vue groupe a changé notre pilotage. »",
      author: "Karim, VP Opérations — Golden Coast",
    },
    {
      icon: <Home className="h-5 w-5" />,
      title: "Résidences & aparthôtels",
      body: "Séjours longue durée, facturation mensuelle, contrats corporate, états des lieux digitalisés.",
      quote: "« Le séjour long + housekeeping automatique, c'est unique. »",
      author: "Mathieu, Directeur général — Les Toits de Paris",
    },
    {
      icon: <Palmtree className="h-5 w-5" />,
      title: "Resorts & spas",
      body: "POS multi-points, room service, minibar, spa, conciergerie — tout converge vers le folio client unique.",
      quote: "« Le guest folio unique, c'est ce qui manquait. »",
      author: "Sophie, Directrice — Domaine des Pins",
    },
  ];

  return (
    <section id="use-cases" className="border-y border-ink-100 bg-canvas py-24">
      <div className="mx-auto max-w-7xl px-6">
        <header className="mx-auto max-w-2xl text-center">
          <p className="text-micro uppercase tracking-[0.25em] text-gold-700">
            Conçu pour tous les établissements
          </p>
          <h2 className="mt-3 font-display text-display-lg text-ink-900">
            Du boutique-hôtel à la chaîne internationale.
          </h2>
          <p className="mt-4 text-base text-ink-500">
            Maison s&apos;adapte à la réalité opérationnelle de votre
            établissement — pas l&apos;inverse.
          </p>
        </header>

        <div className="mt-12 grid grid-cols-1 gap-4 md:grid-cols-2">
          {cases.map((c) => (
            <article
              key={c.title}
              className="rounded-2xl border border-ink-100 bg-canvas p-6 transition-shadow hover:shadow-soft"
            >
              <div className="flex items-center gap-3">
                <div className="flex h-10 w-10 items-center justify-center rounded-md bg-canvas-subtle text-gold-700">
                  {c.icon}
                </div>
                <h3 className="font-display text-xl text-ink-900">{c.title}</h3>
              </div>
              <p className="mt-3 text-sm leading-relaxed text-ink-500">
                {c.body}
              </p>
              <blockquote className="mt-5 flex items-start gap-2 border-t border-ink-100 pt-4 text-sm">
                <Quote className="mt-0.5 h-4 w-4 shrink-0 text-gold-600" aria-hidden />
                <div>
                  <p className="italic text-ink-700">{c.quote}</p>
                  <p className="mt-1 flex items-center gap-1 text-[11px] text-ink-500">
                    {[1, 2, 3, 4, 5].map((i) => (
                      <Star
                        key={i}
                        className="h-3 w-3 fill-gold-500 text-gold-500"
                        aria-hidden
                      />
                    ))}
                    <span className="ml-1">{c.author}</span>
                  </p>
                </div>
              </blockquote>
            </article>
          ))}
        </div>
      </div>
    </section>
  );
}
