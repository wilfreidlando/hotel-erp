"use client";

import * as React from "react";
import { cn } from "@hotel-erp/utils";
import { AlertTriangle, RefreshCw, WifiOff, ShieldAlert, Inbox } from "lucide-react";
import { Button } from "./button";
import type { Variant } from "./types";

/**
 * PageError — full-page error state, replaces hand-rolled
 * `<EmptyState title="Erreur de chargement" description={error.message} />`.
 *
 * Never renders the raw `error.message`: it always speaks the user's
 * language and gives the next action. The `kind` lets the page tell
 * us what went wrong without exposing an internal stack frame.
 *
 *   - "load"     → failed to load (network/server). Retry is the next action.
 *   - "empty"    → loaded successfully but nothing to show.
 *   - "denied"   → the action is not allowed for this user.
 *   - "offline"  → device is offline. Show what is still possible.
 *   - "stale"    → data shown is out of date. Refresh.
 *   - "generic"  → fallback. Default copy.
 */
export type PageErrorKind = "load" | "empty" | "denied" | "offline" | "stale" | "generic";

export interface PageErrorProps {
  kind?: PageErrorKind;
  title?: string;
  description?: React.ReactNode;
  /** Optional retry handler. When provided, a "Réessayer" button is shown. */
  onRetry?: () => void;
  /** Optional primary action (e.g. "Voir mes droits", "Aller au tableau de bord"). */
  primaryAction?: { label: string; onClick: () => void };
  /** Optional secondary action. */
  secondaryAction?: { label: string; onClick: () => void };
  className?: string;
}

const KINDS: Record<
  PageErrorKind,
  {
    icon: React.ComponentType<{ className?: string }>;
    tone: Extract<Variant, "danger" | "warning" | "neutral">;
    defaultTitle: string;
    defaultDescription: string;
    retryLabel?: string;
  }
> = {
  load: {
    icon: AlertTriangle,
    tone: "warning",
    defaultTitle: "Nous n'avons pas pu charger cette page",
    defaultDescription:
      "Le service n'a pas répondu. Réessayez dans quelques instants — vos saisies en cours sont conservées.",
    retryLabel: "Réessayer",
  },
  empty: {
    icon: Inbox,
    tone: "neutral",
    defaultTitle: "Rien à afficher pour l'instant",
    defaultDescription: "Aucun élément ne correspond à votre recherche pour le moment.",
  },
  denied: {
    icon: ShieldAlert,
    tone: "danger",
    defaultTitle: "Vous n'avez pas accès à cette section",
    defaultDescription:
      "Demandez à votre responsable d'ajuster vos droits si vous pensez qu'il s'agit d'une erreur.",
  },
  offline: {
    icon: WifiOff,
    tone: "warning",
    defaultTitle: "Vous travaillez sans réseau",
    defaultDescription:
      "Vos saisies sont conservées sur cet appareil et partiront automatiquement à la reconnexion.",
  },
  stale: {
    icon: AlertTriangle,
    tone: "warning",
    defaultTitle: "Ces informations datent de ce matin",
    defaultDescription:
      "Les données affichées peuvent avoir changé. Actualisez pour voir la version la plus récente.",
    retryLabel: "Actualiser",
  },
  generic: {
    icon: AlertTriangle,
    tone: "danger",
    defaultTitle: "Une erreur est survenue",
    defaultDescription: "Réessayez. Si le problème persiste, prévenez votre responsable.",
    retryLabel: "Réessayer",
  },
};

export function PageError({
  kind = "generic",
  title,
  description,
  onRetry,
  primaryAction,
  secondaryAction,
  className,
}: PageErrorProps) {
  const config = KINDS[kind];
  const Icon = config.icon;
  const resolvedTitle = title ?? config.defaultTitle;
  const resolvedDescription = description ?? config.defaultDescription;

  return (
    <div
      role={config.tone === "danger" ? "alert" : "status"}
      className={cn(
        "flex flex-col items-center justify-center gap-5 rounded-lg border border-dashed px-6 py-16 text-center",
        config.tone === "danger" && "border-ruby-200 bg-ruby-50/40",
        config.tone === "warning" && "border-amber-200 bg-amber-50/40",
        config.tone === "neutral" && "border-ink-200 bg-canvas-subtle/40",
        className,
      )}
    >
      <div
        className={cn(
          "rounded-full bg-canvas p-3 ring-1 ring-ink-200",
          config.tone === "danger" && "text-ruby-600 ring-ruby-200",
          config.tone === "warning" && "text-amber-600 ring-amber-200",
          config.tone === "neutral" && "text-ink-400",
        )}
      >
        <Icon className="h-6 w-6" />
      </div>
      <div className="max-w-md">
        <h3 className="font-display text-xl text-ink-900 tracking-tight">{resolvedTitle}</h3>
        <p className="mt-2 text-sm leading-relaxed text-ink-500">{resolvedDescription}</p>
      </div>
      <div className="flex flex-wrap items-center justify-center gap-2">
        {primaryAction && (
          <Button variant="primary" onClick={primaryAction.onClick}>
            {primaryAction.label}
          </Button>
        )}
        {onRetry && (
          <Button
            variant={primaryAction ? "outline" : "primary"}
            onClick={onRetry}
            leftIcon={<RefreshCw className="h-4 w-4" />}
          >
            {config.retryLabel ?? "Réessayer"}
          </Button>
        )}
        {secondaryAction && (
          <Button variant="ghost" onClick={secondaryAction.onClick}>
            {secondaryAction.label}
          </Button>
        )}
      </div>
    </div>
  );
}