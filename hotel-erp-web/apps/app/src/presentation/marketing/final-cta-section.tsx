import {
  BedDouble,
  Sparkles,
  ArrowRight,
  ShieldCheck,
} from "lucide-react";
import { MarketingCta } from "./marketing-cta";

/**
 * FinalCta — Sprint Polish Marketing.
 *
 * Full-bleed dark panel with a HUGE editorial headline. Single
 * primary CTA. The supporting copy is short and the trust
 * signals are honest ("sans carte, 14 jours, RGPD").
 *
 * The gold gradient background is a single radial — no
 * photos, no icons, no noise. Lets the typography carry the
 * whole page-weight.
 */
export function FinalCtaSection() {
  return (
    <section className="relative overflow-hidden bg-ink-950 py-32 text-ivory">
      <div
        aria-hidden
        className="absolute inset-0 bg-[radial-gradient(ellipse_at_center,rgba(212,175,55,0.20),transparent_55%)]"
      />
      <div
        aria-hidden
        className="pointer-events-none absolute inset-0 opacity-[0.03] mix-blend-overlay"
        style={{
          backgroundImage:
            "url(\"data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='3'/%3E%3C/filter%3E%3Crect width='200' height='200' filter='url(%23n)'/%3E%3C/svg%3E\")",
        }}
      />

      <div className="relative z-10 mx-auto max-w-4xl px-6 text-center">
        <span className="inline-flex items-center gap-1.5 rounded-full border border-gold-700/40 bg-gold-500/10 px-3 py-1 text-[10px] font-medium uppercase tracking-[0.2em] text-gold-300">
          <Sparkles className="h-3 w-3" />
          14 jours · sans carte · annulable
        </span>

        <h2 className="mt-8 font-display text-5xl font-light leading-[0.95] tracking-tight text-ivory-50 sm:text-6xl lg:text-7xl">
          Prêt à reprendre{" "}
          <span className="italic text-gold-gradient">le contrôle</span>
          <br />
          de votre établissement&nbsp;?
        </h2>

        <p className="mx-auto mt-8 max-w-xl text-lg leading-relaxed text-ivory-200">
          Créez votre hôtel en 2 minutes. La trial de 14 jours vous donne
          accès à toutes les fonctionnalités — pas de carte bancaire, pas
          d&apos;engagement, on vous recontacte seulement si vous le demandez.
        </p>

        <div className="mt-10 flex flex-col items-center justify-center gap-3 sm:flex-row">
          <MarketingCta
            label="Démarrer l'essai gratuit"
            plan="professional"
            size="lg"
            variant="gold"
            className="shadow-[0_10px_40px_-10px_rgba(212,175,55,0.6)]"
          />
          <MarketingCta
            label="Parler à un conseiller"
            plan="enterprise"
            size="lg"
            variant="outline"
            className="border-ivory/30 bg-transparent text-ivory hover:bg-ivory/5"
          />
        </div>

        <div className="mt-10 flex flex-wrap items-center justify-center gap-x-6 gap-y-2 text-xs text-ivory-300">
          <span className="inline-flex items-center gap-1.5">
            <ShieldCheck className="h-3.5 w-3.5 text-gold-300" />
            RGPD-ready · DPA prêt à signer
          </span>
          <span className="inline-flex items-center gap-1.5">
            <BedDouble className="h-3.5 w-3.5 text-gold-300" />
            Support par des hôteliers, pour des hôteliers
          </span>
        </div>
      </div>
    </section>
  );
}
