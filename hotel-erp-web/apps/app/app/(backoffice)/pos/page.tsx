"use client";

import * as React from "react";
import Link from "next/link";
import {
  Card, CardHeader, CardTitle, CardContent, CardDescription,
  PageHeader,
} from "@/presentation/primitives";
import {
  UtensilsCrossed, GlassWater, ChefHat, Banknote, MonitorSmartphone,
  DoorOpen, Truck, ChevronRight,
} from "lucide-react";
import { BrandMark } from "@/presentation/branding/brand-mark";

/**
 * POS entry point — the gateway for in-house F&B services.
 *
 * The architecture is:
 *   Restaurant (parent service) — multivente, plan de salle
 *     ├── Cuisine (KDS) — affichage cuisine, sortie des plats
 *     └── Bar (KDS)     — affichage bar, sortie des boissons
 *   Bar (independent service) — comptoir, sans salle
 *   Caisse (cash session) — sessions de caisse (fond, Z de clôture)
 *
 *   ← "Cuisine/Bar" shown together in the parent is intentional:
 *      the Restaurant service dispatches to BOTH stations.
 *   →  When the user picks the standalone "Bar" service, it is
 *      a counter-only service (no tables, no plan de salle).
 */
export default function PosEntryPage() {
  const services: Array<{
    href: string;
    title: string;
    description: string;
    icon: React.ComponentType<{ className?: string }>;
    badge?: string;
  }> = [
    {
      href: "/pos/restaurant",
      title: "Service Restaurant",
      description: "Plan de salle, prise de commande multivente, dispatch cuisine & bar.",
      icon: UtensilsCrossed,
      badge: "Service principal",
    },
    {
      href: "/pos/bar",
      title: "Service Bar",
      description: "Comptoir et ventes directes (consommations au bar, room service).",
      icon: GlassWater,
    },
    {
      href: "/pos/kds",
      title: "Cuisine & Bar (écrans)",
      description: "Affichage pour la cuisine et le bar — sortie des plats et boissons.",
      icon: ChefHat,
    },
    {
      href: "/pos/cash",
      title: "Caisse",
      description: "Sessions de caisse, fond, Z de clôture, écart.",
      icon: Banknote,
    },
  ];

  return (
    <main className="mx-auto max-w-6xl p-6 lg:p-8">
      <header className="mb-8 flex items-center gap-4">
        <BrandMark size="md" />
        <div>
          <p className="mb-1 text-micro uppercase tracking-[0.2em] text-gold-700">
            Module 19
          </p>
          <h1 className="font-display text-display-md text-ink-900">
            Point de vente
          </h1>
          <p className="mt-2 max-w-2xl text-sm text-ink-500 leading-relaxed">
            Accès aux différents services de restauration et d'encaissement.
            Chaque service est autonome mais partage la même session de caisse.
          </p>
        </div>
      </header>

      <div className="grid grid-cols-1 gap-6 md:grid-cols-2">
        {services.map((s) => (
          <Link key={s.href} href={s.href} className="group">
            <Card className="h-full transition-all hover:shadow-elevated">
              <CardHeader>
                <div className="flex items-start gap-4">
                  <div className="rounded-md bg-canvas-subtle p-3 text-ink-700 transition-colors group-hover:bg-gold-50 group-hover:text-gold-700">
                    <s.icon className="h-6 w-6" />
                  </div>
                  <div className="flex-1">
                    <div className="flex items-center justify-between">
                      <CardTitle>{s.title}</CardTitle>
                      {s.badge && (
                        <span className="rounded-full bg-gold-100 px-2 py-0.5 text-[10px] font-medium uppercase tracking-wider text-gold-700">
                          {s.badge}
                        </span>
                      )}
                    </div>
                    <CardDescription className="mt-2">{s.description}</CardDescription>
                  </div>
                  <ChevronRight className="h-5 w-5 text-ink-300 transition-colors group-hover:text-gold-500" />
                </div>
              </CardHeader>
            </Card>
          </Link>
        ))}
      </div>

      <div className="mt-8 grid grid-cols-1 gap-6 md:grid-cols-3">
        <Card variant="flat">
          <CardContent>
            <div className="flex items-start gap-3">
              <DoorOpen className="h-5 w-5 text-ink-400" />
              <div>
                <p className="text-sm font-medium text-ink-900">Plan de salle</p>
                <p className="text-xs text-ink-500">
                  Visualisation en temps réel des tables et de leur statut.
                </p>
              </div>
            </div>
          </CardContent>
        </Card>
        <Card variant="flat">
          <CardContent>
            <div className="flex items-start gap-3">
              <MonitorSmartphone className="h-5 w-5 text-ink-400" />
              <div>
                <p className="text-sm font-medium text-ink-900">Multivente</p>
                <p className="text-xs text-ink-500">
                  Plusieurs ventes ouvertes en parallèle sur la même borne.
                </p>
              </div>
            </div>
          </CardContent>
        </Card>
        <Card variant="flat">
          <CardContent>
            <div className="flex items-start gap-3">
              <Truck className="h-5 w-5 text-ink-400" />
              <div>
                <p className="text-sm font-medium text-ink-900">Room service</p>
                <p className="text-xs text-ink-500">
                  Dispatch direct vers la chambre, imputation automatique sur le folio.
                </p>
              </div>
            </div>
          </CardContent>
        </Card>
      </div>
    </main>
  );
}
