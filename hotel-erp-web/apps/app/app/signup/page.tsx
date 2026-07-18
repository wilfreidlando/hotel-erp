import { fetchPublicPlans } from "@/application/marketing/fetch-plans";
import { TopNav } from "@/presentation/marketing/top-nav";
import { SiteFooter } from "@/presentation/marketing/site-footer";
import { SignupWizard } from "@/features/signup/presentation/signup-wizard";

/**
 * Public signup page (Sprint 6B-1).
 *
 * The page is a Server Component that:
 *   1. Fetches the public plan catalog (server-side, with static
 *      fallback) so the wizard can render the 3 plans.
 *   2. Reads the `?plan=starter|professional|enterprise` query
 *      string (set by the marketing CTAs) to pre-select the
 *      default plan.
 *   3. Renders the 3-step SignupWizard (client) which performs
 *      the actual POST /auth/signup, persists the session and
 *      redirects to /onboarding.
 */
type PlanCode = "starter" | "professional" | "enterprise";

function isPlanCode(value: string | undefined): value is PlanCode {
  return value === "starter" || value === "professional" || value === "enterprise";
}

export default async function SignupPage({
  searchParams,
}: {
  searchParams: Promise<{ plan?: string }>;
}) {
  const params = await searchParams;
  const plans = await fetchPublicPlans();
  const defaultPlanCode: PlanCode = isPlanCode(params.plan) ? params.plan : "starter";

  return (
    <div className="flex min-h-screen flex-col bg-canvas">
      <TopNav />
      <main className="flex-1 bg-canvas-subtle/40 px-6 py-12 sm:py-16">
        <div className="mx-auto max-w-2xl">
          <header className="mb-8 text-center">
            <p className="text-micro uppercase tracking-[0.25em] text-gold-700">
              Démarrer votre essai
            </p>
            <h1 className="mt-2 font-display text-display-md text-ink-900">
              Créez votre espace Maison en 2 minutes.
            </h1>
            <p className="mt-2 text-sm text-ink-500">
              3 étapes, aucune carte bancaire requise, vous pouvez tester
              toutes les fonctionnalités pendant votre période d&apos;essai.
            </p>
          </header>
          <SignupWizard plans={plans} defaultPlanCode={defaultPlanCode} />
          <p className="mt-6 text-center text-xs text-ink-400">
            Déjà un compte ?{" "}
            <a href="/login" className="font-medium text-gold-700 hover:underline">
              Se connecter
            </a>
            .
          </p>
        </div>
      </main>
      <SiteFooter />
    </div>
  );
}
