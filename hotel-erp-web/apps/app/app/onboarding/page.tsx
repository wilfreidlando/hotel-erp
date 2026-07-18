import Link from "next/link";
import { ArrowRight, BedDouble, Building2, Sparkles, Users } from "lucide-react";
import { TopNav } from "@/presentation/marketing/top-nav";
import { SiteFooter } from "@/presentation/marketing/site-footer";
import { Button, Card, CardContent, CardHeader, CardTitle, CardDescription, Badge } from "@/presentation/primitives";

/**
 * Post-signup onboarding hub (Sprint 6B-1.1).
 *
 * After a successful self-service signup the client is redirected
 * here. The first 3 cards cover the per-hotel setup (rooms, tariff,
 * team). The 4th card is the chain-friendly action — for owners
 * who manage more than one hotel, this is the entry point to the
 * "add another hotel" flow.
 */
export default function OnboardingPage() {
  const steps = [
    {
      key: "rooms",
      title: "Configurer vos chambres",
      body: "Créez vos catégories (Standard, Deluxe, Suite…) et vos chambres physiques.",
      icon: BedDouble,
      status: "recommended" as const,
      href: "/rooms",
    },
    {
      key: "pricing",
      title: "Définir vos tarifs",
      body: "Un plan BAR + vos saisons. Maison suggère des tarifs moyens marché.",
      icon: Sparkles,
      status: "recommended" as const,
      href: "/pricing",
    },
    {
      key: "team",
      title: "Inviter votre équipe",
      body: "Réception, gouvernante, technique… avec les bons rôles.",
      icon: Users,
      status: "optional" as const,
      href: "/identity",
    },
    {
      key: "chain",
      title: "Ajouter d'autres hôtels",
      body: "Vous gérez une chaîne ? Ajoutez un 2ᵉ, 3ᵉ hôtel — chacun hérite d'un essai gratuit de 14 jours.",
      icon: Building2,
      status: "optional" as const,
      href: "/establishments",
    },
  ];

  return (
    <div className="flex min-h-screen flex-col bg-canvas">
      <TopNav />
      <main className="flex-1 bg-canvas-subtle/40 px-6 py-12">
        <div className="mx-auto max-w-3xl">
          <header className="mb-8 text-center">
            <div className="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-gold-50 text-gold-700 ring-1 ring-gold-200">
              <Sparkles className="h-7 w-7" />
            </div>
            <p className="mt-4 text-micro uppercase tracking-[0.25em] text-gold-700">
              Bienvenue chez Maison
            </p>
            <h1 className="mt-2 font-display text-display-md text-ink-900">
              Votre premier établissement est en ligne.
            </h1>
            <p className="mt-2 text-sm text-ink-500">
              Quelques étapes facultatives pour configurer votre espace — vous
              pouvez aussi explorer le produit directement.
            </p>
          </header>

          <div className="space-y-3">
            {steps.map((s) => (
              <Card key={s.key}>
                <CardHeader className="flex flex-row items-start gap-4">
                  <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-md bg-canvas-subtle text-gold-700">
                    <s.icon className="h-5 w-5" aria-hidden />
                  </div>
                  <div className="flex-1">
                    <div className="flex items-center gap-2">
                      <CardTitle className="text-base">{s.title}</CardTitle>
                      {s.status === "recommended" && (
                        <Badge variant="gold">Recommandé</Badge>
                      )}
                      {s.status === "optional" && (
                        <Badge variant="muted">Optionnel</Badge>
                      )}
                    </div>
                    <CardDescription className="mt-1">{s.body}</CardDescription>
                  </div>
                  <Link
                    href={s.href}
                    className="inline-flex items-center gap-1 text-xs font-medium text-gold-700 hover:underline"
                  >
                    {s.key === "chain" ? "Ajouter" : "Configurer"}
                    <ArrowRight className="h-3 w-3" />
                  </Link>
                </CardHeader>
              </Card>
            ))}
          </div>

          <Card className="mt-6">
            <CardContent className="flex flex-col items-center gap-3 p-6 text-center">
              <p className="text-sm text-ink-700">
                Votre console opérationnelle est déjà prête. Vous pouvez commencer
                à utiliser Maison immédiatement.
              </p>
              <Button asChild variant="primary" size="md" rightIcon={<ArrowRight className="h-4 w-4" />}>
                <Link href="/dashboard">Aller au tableau de bord</Link>
              </Button>
            </CardContent>
          </Card>
        </div>
      </main>
      <SiteFooter />
    </div>
  );
}
