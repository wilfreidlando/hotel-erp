"use client";

import * as React from "react";
import {
  BedDouble,
  CalendarCheck,
  Receipt,
  Sparkles,
  Wrench,
  Wifi,
  ArrowRight,
} from "lucide-react";
import { cn } from "@hotel-erp/utils";
import { Card, CardContent } from "@/presentation/primitives";

/**
 * Features — Sprint Polish Marketing.
 *
 * Reduced from 12 to 6 cards (1 row of 3 on desktop). Each
 * card has a *visual* at the top (CSS-only mini-mockup that
 * matches the real product) instead of just an icon. The card
 * body holds the title + a 1-line body. Hover raises the card
 * with a subtle shadow + the arrow turns gold.
 */
export function FeaturesGrid() {
  return (
    <section className="bg-canvas py-24">
      <div className="mx-auto max-w-7xl px-6">
        <header className="mx-auto max-w-2xl text-center">
          <p className="text-micro uppercase tracking-[0.25em] text-gold-700">
            Le produit
          </p>
          <h2 className="mt-3 font-display text-display-lg text-ink-900">
            Un back-office complet. Zéro PowerPoint.
          </h2>
          <p className="mt-4 text-base text-ink-500">
            6 modules pour couvrir 100% des opérations. Pas de feature
            bloat, pas de plugin tiers — tout est dans la plateforme.
          </p>
        </header>

        <div className="mt-16 grid grid-cols-1 gap-6 md:grid-cols-2 lg:grid-cols-3">
          <Feature
            icon={BedDouble}
            visual={<VisualFloorPlan />}
            category="Opérations"
            title="Chambres & housekeeping"
            body="Floor plan temps réel, planning de nettoyage, inspection gouvernante, signalement maintenance en un tap."
          />
          <Feature
            icon={CalendarCheck}
            visual={<VisualReservations />}
            category="Opérations"
            title="Réservations multicanales"
            body="Direct, OTA, groupes, entreprises. Un seul planning consolidé, sans double-booking, même offline."
          />
          <Feature
            icon={Sparkles}
            visual={<VisualYield />}
            category="Pilotage"
            title="Yield & marketing"
            body="Plans tarifaires, saisons, codes promo, yield rules automatiques. Pas de tableur, pas de PMS à acheter en plus."
          />
          <Feature
            icon={Receipt}
            visual={<VisualBilling />}
            category="Pilotage"
            title="Facturation & paiements"
            body="Folios clients, paiements partiels, avoirs, city ledger, export comptable. Stripe intégré."
          />
          <Feature
            icon={Wifi}
            visual={<VisualOffline />}
            category="Plateforme"
            title="Offline-first"
            body="PowerSync intégré — la réception et le POS opèrent sans réseau, synchronisation transparente au retour."
          />
          <Feature
            icon={Wrench}
            visual={<VisualSecurity />}
            category="Plateforme"
            title="Sécurité & RGPD"
            body="Chiffrement bout en bout, journal d'audit append-only, MFA obligatoire, droit à l'oubli, DPA prêt à signer."
          />
        </div>
      </div>
    </section>
  );
}

function Feature({
  icon: Icon,
  visual,
  category,
  title,
  body,
}: {
  icon: React.ComponentType<{ className?: string }>;
  visual: React.ReactNode;
  category: string;
  title: string;
  body: string;
}) {
  return (
    <Card className="group overflow-hidden border-ink-100 transition-all duration-300 hover:-translate-y-0.5 hover:border-gold-300 hover:shadow-elevated">
      {/* Visual mockup */}
      <div className="relative h-40 overflow-hidden border-b border-ink-100 bg-canvas-subtle/40">
        {visual}
        <span className="absolute left-3 top-3 inline-flex items-center gap-1.5 rounded-full border border-ink-100 bg-canvas/95 px-2 py-0.5 text-[9px] font-medium uppercase tracking-wider text-ink-600 backdrop-blur">
          <Icon className="h-2.5 w-2.5" /> {category}
        </span>
      </div>
      <CardContent className="p-6">
        <h3 className="font-display text-lg text-ink-900">{title}</h3>
        <p className="mt-2 text-sm leading-relaxed text-ink-600">{body}</p>
        <div className="mt-4 inline-flex items-center gap-1 text-xs font-medium text-ink-400 transition-colors group-hover:text-gold-700">
          En savoir plus
          <ArrowRight className="h-3 w-3 transition-transform group-hover:translate-x-0.5" />
        </div>
      </CardContent>
    </Card>
  );
}

// ─── Mini visuals (CSS only) ─────────────────────────────────────────────

function VisualFloorPlan() {
  return (
    <div className="grid h-full grid-cols-6 gap-1 p-3">
      {Array.from({ length: 12 }).map((_, i) => {
        const status = ["clean", "occupied", "dirty", "clean", "occupied", "occupied", "clean", "dirty", "occupied", "clean", "clean", "occupied"][i];
        const room = 101 + i;
        return (
          <div
            key={i}
            className={cn(
              "flex flex-col items-center justify-center rounded text-[8px] font-mono font-semibold",
              status === "clean" && "bg-emerald-100 text-emerald-700",
              status === "occupied" && "bg-ink-900 text-gold-300",
              status === "dirty" && "bg-ruby-100 text-ruby-700",
            )}
          >
            {room}
          </div>
        );
      })}
    </div>
  );
}

function VisualReservations() {
  return (
    <div className="space-y-1 p-3">
      {[
        { day: "Lun", pct: 60 },
        { day: "Mar", pct: 78 },
        { day: "Mer", pct: 92 },
        { day: "Jeu", pct: 88 },
        { day: "Ven", pct: 95 },
        { day: "Sam", pct: 100 },
        { day: "Dim", pct: 72 },
      ].map((d) => (
        <div key={d.day} className="flex items-center gap-2">
          <span className="w-6 text-[9px] font-medium text-ink-500">{d.day}</span>
          <div className="h-1.5 flex-1 overflow-hidden rounded-full bg-canvas">
            <div
              className="h-full rounded-full bg-gold-500"
              style={{ width: `${d.pct}%` }}
            />
          </div>
          <span className="w-6 text-right font-mono text-[9px] tabular-nums text-ink-700">
            {d.pct}%
          </span>
        </div>
      ))}
    </div>
  );
}

function VisualYield() {
  return (
    <div className="space-y-1.5 p-3">
      {[
        { code: "BAR", price: "120 €", tone: "muted" },
        { code: "CORPO", price: "98 €", tone: "muted" },
        { code: "WEEKEND", price: "155 €", tone: "gold" },
        { code: "LAST-MIN", price: "75 €", tone: "ruby" },
      ].map((p) => (
        <div
          key={p.code}
          className="flex items-center justify-between rounded border border-ink-100 bg-canvas px-2.5 py-1.5"
        >
          <span className="font-mono text-[10px] font-semibold text-ink-700">{p.code}</span>
          <span
            className={cn(
              "rounded px-1.5 py-0.5 text-[9px] font-medium",
              p.tone === "gold" && "bg-gold-50 text-gold-700",
              p.tone === "ruby" && "bg-ruby-50 text-ruby-700",
              p.tone === "muted" && "bg-canvas-subtle text-ink-600",
            )}
          >
            {p.price}
          </span>
        </div>
      ))}
    </div>
  );
}

function VisualBilling() {
  return (
    <div className="space-y-1 p-3 font-mono text-[10px]">
      <div className="flex items-center justify-between rounded bg-canvas border border-ink-100 px-2.5 py-1.5">
        <span className="text-ink-500">Chambre 201</span>
        <span className="font-semibold text-ink-900">2 nuits</span>
        <span className="text-ink-900">240 €</span>
      </div>
      <div className="flex items-center justify-between rounded bg-canvas border border-ink-100 px-2.5 py-1.5">
        <span className="text-ink-500">Pet-déj</span>
        <span className="font-semibold text-ink-900">× 2</span>
        <span className="text-ink-900">32 €</span>
      </div>
      <div className="flex items-center justify-between rounded bg-canvas border border-ink-100 px-2.5 py-1.5">
        <span className="text-ink-500">Taxe séjour</span>
        <span className="font-semibold text-ink-900">× 2</span>
        <span className="text-ink-900">5,40 €</span>
      </div>
      <div className="mt-1 flex items-center justify-between rounded bg-ink-900 px-2.5 py-1.5 text-ivory">
        <span className="text-[10px] font-medium uppercase tracking-wider">Total</span>
        <span className="font-display text-xs">277,40 €</span>
      </div>
    </div>
  );
}

function VisualOffline() {
  return (
    <div className="grid h-full place-items-center p-6">
      <div className="relative">
        <div className="h-16 w-16 rounded-full border-2 border-emerald-500 bg-emerald-50" />
        <div className="absolute inset-0 grid place-items-center">
          <Wifi className="h-7 w-7 text-emerald-700" />
        </div>
        <div className="absolute -right-2 -top-1 rounded-full border border-canvas bg-canvas px-1.5 py-0.5 text-[8px] font-semibold uppercase text-emerald-700">
          3 actions
        </div>
      </div>
      <p className="mt-3 text-center text-[10px] text-ink-500">
        Synchronisé à la reconnexion
      </p>
    </div>
  );
}

function VisualSecurity() {
  return (
    <div className="grid h-full place-items-center p-6">
      <div className="flex flex-col items-center gap-2">
        <div className="flex h-12 w-12 items-center justify-center rounded-full border-2 border-gold-500 bg-gold-50 text-gold-700">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
            <rect x="3" y="11" width="18" height="11" rx="2" />
            <path d="M7 11V7a5 5 0 0110 0v4" />
          </svg>
        </div>
        <p className="font-mono text-[10px] font-medium text-ink-700">AES-256</p>
        <p className="font-mono text-[9px] text-ink-500">Chiffrement at rest</p>
      </div>
    </div>
  );
}
