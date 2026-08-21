import Link from "next/link";
import { ArrowRight, BedDouble, CalendarCheck, Receipt, ShieldCheck, Sparkles, Globe } from "lucide-react";
import { Badge } from "@/presentation/primitives";
import { getSession } from "@/application/auth/session-server";
import { fetchPublicPlans } from "@/application/marketing/fetch-plans";
import { TopNav } from "@/presentation/marketing/top-nav";
import { HeroSection } from "@/presentation/marketing/hero-section";
import { TrustBar } from "@/presentation/marketing/trust-bar";
import { HowItWorks } from "@/presentation/marketing/how-it-works";
import { FeaturesGrid } from "@/presentation/marketing/features-grid";
import { PricingSection } from "@/presentation/marketing/pricing-section";
import { UseCasesSection } from "@/presentation/marketing/use-cases-section";
import { SecuritySection } from "@/presentation/marketing/security-section";
import { FaqSection } from "@/presentation/marketing/faq-section";
import { FinalCtaSection } from "@/presentation/marketing/final-cta-section";
import { SiteFooter } from "@/presentation/marketing/site-footer";

/**
 * Public landing page (Sprint Polish Marketing).
 *
 * Flow (revised editorial order):
 *   1. Hero        — full-bleed dark, editorial headline, product preview
 *   2. TrustBar    — audience + trust signals (no fake numbers)
 *   3. HowItWorks  — 3 numbered steps
 *   4. Features    — 6 cards with mini-mockups
 *   5. UseCases    — 4 establishment types with quotes
 *   6. Pricing     — 3 plans + feature comparison table
 *   7. Security    — RGPD + ISO + hébergement
 *   8. FAQ         — 8 questions
 *   9. FinalCta    — full-bleed dark close
 *  10. Footer
 *
 * Server Component throughout — no client JS shipped to anonymous
 * visitors, fast TTFB, SEO-friendly.
 */
export default async function HomePage() {
  const session = await getSession();

  if (session) {
    const target = session.isPlatformAdmin
      ? "/platform/dashboard"
      : session.groupId
        ? "/group/dashboard"
        : "/dashboard";
    return (
      <SignedInHero
        role={session.isPlatformAdmin ? "Plateforme" : session.groupId ? "Groupe" : "Établissement"}
        target={target}
      />
    );
  }

  const plans = await fetchPublicPlans();

  return (
    <div className="min-h-screen bg-canvas">
      <TopNav />
      <main>
        <HeroSection />
        <TrustBar />
        <HowItWorks />
        <FeaturesGrid />
        <UseCasesSection />
        <PricingSection plans={plans} />
        <SecuritySection />
        <FaqSection />
        <FinalCtaSection />
      </main>
      <SiteFooter />
    </div>
  );
}

function SignedInHero({
  role,
  target,
}: {
  role: string;
  target: string;
}) {
  return (
    <main className="flex min-h-screen items-center justify-center bg-canvas-subtle p-6">
      <div className="w-full max-w-md rounded-lg border border-ink-100 bg-canvas p-8 shadow-elevated">
        <div className="flex items-center gap-3">
          <div className="flex h-12 w-12 items-center justify-center rounded-md bg-ink-950 text-gold-500">
            <BedDouble className="h-5 w-5" />
          </div>
          <div>
            <p className="text-micro uppercase tracking-[0.25em] text-gold-700">MYHOTEL237</p>
            <p className="font-display text-base text-ink-900">Bon retour.</p>
          </div>
        </div>
        <div className="mt-4 flex items-center gap-2">
          <Badge variant="gold">{role}</Badge>
          <span className="flex items-center gap-1 text-xs text-ink-500">
            <Sparkles className="h-3 w-3 text-gold-600" /> Session active
          </span>
        </div>
        <div className="mt-6 flex flex-col gap-2">
          <Link
            href={target}
            className="inline-flex h-12 w-full items-center justify-center gap-2 rounded-control bg-gold-gradient px-6 text-sm font-medium tracking-tight text-onGold shadow-elevated transition-all duration-250 ease-elegant hover:brightness-105 active:brightness-95 hover:shadow-gold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold-500 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas"
          >
            <span>Continuer vers votre espace</span>
            <ArrowRight className="h-4 w-4" />
          </Link>
          <Link
            href="/"
            className="inline-flex h-8 items-center justify-center rounded-control px-3 text-xs font-medium tracking-tight text-ink-700 transition-all duration-250 ease-elegant hover:bg-ink-100 hover:text-ink-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold-500 focus-visible:ring-offset-2 focus-visible:ring-offset-canvas"
          >
            Voir la page marketing
          </Link>
        </div>
      </div>
    </main>
  );
}
