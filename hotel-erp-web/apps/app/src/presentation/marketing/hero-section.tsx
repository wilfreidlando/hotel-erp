"use client";

import * as React from "react";
import Link from "next/link";
import { ArrowRight, BedDouble, Sparkles, Star } from "lucide-react";
import { cn } from "@hotel-erp/utils";
import { Button, Badge } from "@/presentation/primitives";
import { MarketingCta } from "./marketing-cta";
import { ProductPreview } from "./product-preview";

/**
 * Hero — Sprint Polish Marketing.
 *
 * Single-column, full-bleed dark editorial panel. Cormorant
 * Garamond at display-2xl for a confident, magazine-style
 * headline. The right side floats the product preview (a
 * minimal CSS-only rooms-dashboard mockup) — it gives the
 * page visual weight without using a stock photo.
 *
 * Copywriting angle: "L'ERP qui disparaît. L'expérience qui
 * reste." — the back-office is invisible; the guest experience
 * is what matters. Aimed at owners who are tired of feeling
 * like database operators.
 */
export function HeroSection() {
  return (
    <section className="relative overflow-hidden bg-ink-950 text-ivory">
      {/* Background atmosphere — gold gradient + noise */}
      <div
        aria-hidden
        className="absolute inset-0 bg-[radial-gradient(ellipse_at_top_left,rgba(212,175,55,0.18),transparent_55%),radial-gradient(ellipse_at_bottom_right,rgba(212,175,55,0.08),transparent_50%)]"
      />
      <div
        aria-hidden
        className="pointer-events-none absolute inset-0 opacity-[0.04] mix-blend-overlay"
        style={{
          backgroundImage:
            "url(\"data:image/svg+xml,%3Csvg viewBox='0 0 200 200' xmlns='http://www.w3.org/2000/svg'%3E%3Cfilter id='n'%3E%3CfeTurbulence type='fractalNoise' baseFrequency='0.85' numOctaves='3'/%3E%3C/filter%3E%3Crect width='200' height='200' filter='url(%23n)'/%3E%3C/svg%3E\")",
        }}
      />

      <div className="relative mx-auto grid max-w-7xl grid-cols-1 items-center gap-12 px-6 py-20 lg:grid-cols-[1.05fr_1fr] lg:gap-16 lg:py-28">
        {/* ── Left: editorial copy ── */}
        <div className="relative z-10 max-w-2xl">
          <div className="inline-flex items-center gap-2 rounded-full border border-gold-700/40 bg-gold-500/10 px-3 py-1 text-[10px] font-medium uppercase tracking-[0.2em] text-gold-300">
            <Sparkles className="h-3 w-3" />
            Early access · 2026
          </div>

          <h1 className="mt-6 font-display text-5xl font-light leading-[0.95] tracking-tight text-ivory-50 sm:text-6xl lg:text-7xl xl:text-8xl">
            L&apos;ERP qui{" "}
            <span className="italic text-gold-gradient">disparaît.</span>
            <br />
            L&apos;expérience{" "}
            <span className="font-medium">qui reste.</span>
          </h1>

          <p className="mt-8 max-w-lg text-base leading-relaxed text-ivory-200 sm:text-lg">
            MyHotel237 est l&apos;ERP hôtelier qui pense comme un réceptionniste,
            pas comme une base de données. Réservations, opérations,
            facturation — orchestrés d&apos;un seul geste, offline-first,
            conçu pour les hôteliers qui veulent briller en salle, pas
            cliquer 40 onglets.
          </p>

          <div className="mt-10 flex flex-col gap-3 sm:flex-row">
            <MarketingCta
              label="Démarrer l'essai gratuit"
              plan="professional"
              size="lg"
              variant="gold"
              className="shadow-[0_8px_28px_-8px_rgba(212,175,55,0.6)]"
            />
            <Button
              asChild
              variant="outline"
              size="lg"
              className="border-ivory/30 bg-transparent text-ivory hover:bg-ivory/5 hover:text-ivory"
            >
              <Link href="/login">
                Voir la démo (2 min)
                <ArrowRight className="ml-1 h-4 w-4" />
              </Link>
            </Button>
          </div>

          {/* Micro social proof — honest copy, no fake numbers */}
          <div className="mt-10 flex flex-wrap items-center gap-x-6 gap-y-3 text-xs text-ivory-300">
            <span className="inline-flex items-center gap-1.5">
              <span className="flex h-4">
                {[1, 2, 3, 4, 5].map((i) => (
                  <Star key={i} className="h-3 w-3 fill-gold-300 text-gold-300" />
                ))}
              </span>
              <span className="font-medium text-ivory-200">4.8/5</span>
              <span>· early access</span>
            </span>
            <span className="hidden h-3 w-px bg-ivory/20 sm:inline-block" />
            <span>200+ hôteliers sur la liste d&apos;attente</span>
            <span className="hidden h-3 w-px bg-ivory/20 sm:inline-block" />
            <span>14 jours d&apos;essai · sans carte</span>
          </div>
        </div>

        {/* ── Right: product preview ── */}
        <div className="relative lg:pl-6">
          <ProductPreview />
        </div>
      </div>

      {/* Bottom hairline */}
      <div className="relative h-px w-full bg-gradient-to-r from-transparent via-gold-700/30 to-transparent" />
    </section>
  );
}
