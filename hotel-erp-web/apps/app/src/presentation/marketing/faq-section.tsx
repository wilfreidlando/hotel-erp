/**
 * FAQ section. Uses native <details>/<summary> for SEO
 * (Google indexes the content even when collapsed) and zero-JS
 * interactivity — the marketing site stays a Server Component.
 */
const FAQ_ITEMS: { q: string; a: React.ReactNode }[] = [
  {
    q: "Combien de temps prend la mise en service ?",
    a: (
      <>
        Pour un établissement indépendant, la mise en service prend 2 à 5 jours :
        configuration des chambres, import des tarifs existants, formation de
        l&apos;équipe (2h en visio). Pour un groupe, comptez 2 à 4 semaines
        selon le nombre d&apos;établissements et l&apos;historique à migrer.
      </>
    ),
  },
  {
    q: "Puis-je migrer depuis mon PMS actuel ?",
    a: (
      <>
        Oui. Nous fournissons un import CSV / Excel pour les chambres, les
        tarifs et l&apos;historique des réservations. Pour les migrations
        complexes (Opera, Mews, Cloudbeds), notre équipe vous accompagne
        gratuitement sur les plans Professional et Enterprise.
      </>
    ),
  },
  {
    q: "Que se passe-t-il à la fin de l'essai ?",
    a: (
      <>
        Vous choisissez : convertir en plan payant, ou stopper. Aucune carte
        requise pour l&apos;essai. Si vous ne faites rien, votre compte passe en
        lecture seule après la période d&apos;essai — vos données restent
        accessibles 90 jours, exportables à tout moment.
      </>
    ),
  },
  {
    q: "L'application fonctionne-t-elle sans internet ?",
    a: (
      <>
        Oui pour la réception, le POS, le housekeeping et la maintenance. Les
        terminaux continuent d&apos;opérer hors-ligne grâce à PowerSync — les
        actions sont synchronisées dès que le réseau revient. L&apos;accès
        comptable, la distribution et la BI requièrent une connexion.
      </>
    ),
  },
  {
    q: "Puis-je annuler à tout moment ?",
    a: (
      <>
        Oui. L&apos;annulation prend effet à la fin de la période de
        facturation en cours. Pas de frais de résiliation, pas de préavis. Vos
        données restent exportables 90 jours après la fin du contrat.
      </>
    ),
  },
  {
    q: "Maison est-il conforme RGPD ?",
    a: (
      <>
        Oui. Nous hébergeons vos données en France (Scaleway) ou en Europe (AWS
        Frankfurt), avec un DPA (Data Processing Agreement) signé à
        l&apos;onboarding. Le droit à l&apos;oubli, l&apos;export de données et
        le registre des traitements sont disponibles depuis votre console.
      </>
    ),
  },
  {
    q: "Proposez-vous une API publique ?",
    a: (
      <>
        L&apos;API REST est ouverte à tous les clients (read &amp; write). La
        documentation OpenAPI est générée automatiquement et accessible depuis
        votre console. Les webhooks sortants (notifications temps réel) sont
        disponibles sur les plans Professional et Enterprise.
      </>
    ),
  },
  {
    q: "Comment se passe le support ?",
    a: (
      <>
        Support email inclus sur tous les plans (réponse sous 24h ouvrées).
        Support chat prioritaire sur Professional (réponse sous 4h). Support
        téléphonique 24/7 et gestionnaire de compte dédié sur Enterprise
        (SLA 99,9 %, temps de réponse &lt; 1h).
      </>
    ),
  },
];

export function FaqSection() {
  return (
    <section id="faq" className="border-y border-ink-100 bg-canvas-subtle/40 py-24">
      <div className="mx-auto max-w-3xl px-6">
        <header className="text-center">
          <p className="text-micro uppercase tracking-[0.25em] text-gold-700">
            Questions fréquentes
          </p>
          <h2 className="mt-3 font-display text-display-lg text-ink-900">
            Tout ce que vous devez savoir avant de démarrer.
          </h2>
        </header>

        <div className="mt-10 space-y-3">
          {FAQ_ITEMS.map((item, i) => (
            <details
              key={i}
              className="group rounded-xl border border-ink-100 bg-canvas px-5 py-4 transition-shadow open:shadow-soft"
            >
              <summary className="flex cursor-pointer list-none items-center justify-between gap-4 text-left">
                <span className="text-base font-medium text-ink-900">
                  {item.q}
                </span>
                <span
                  aria-hidden
                  className="flex h-6 w-6 shrink-0 items-center justify-center rounded-full border border-ink-200 text-ink-500 transition-transform group-open:rotate-45"
                >
                  +
                </span>
              </summary>
              <div className="mt-3 text-sm leading-relaxed text-ink-600">
                {item.a}
              </div>
            </details>
          ))}
        </div>
      </div>
    </section>
  );
}
