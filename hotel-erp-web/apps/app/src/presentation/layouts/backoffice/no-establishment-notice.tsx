"use client";

import * as React from "react";
import Link from "next/link";
import { Building2, LogOut, MailQuestion, ShieldCheck, Users2 } from "lucide-react";
import { cn } from "@hotel-erp/utils";
import { useT } from "@/i18n/i18n";

/**
 * Écran affiché par `BackofficeShell` quand l'utilisateur est
 * authentifié mais n'a **aucun** rattachement établissement actif
 * (`session.user.establishments` vide). Cette situation survient
 * principalement quand un cookie de routage périmé place l'utilisateur
 * dans le portail exploitation sans que la session locale ne le
 * justifie — cf. écart F3 de l'audit portal-access-frontend
 * (`docs/05-execution/audit-portal-access-frontend-2026-08-21.md`).
 *
 * Conformément à A18 (« un utilisateur acteur de son contexte »), on
 * n'affiche pas l'UI back-office vide : on explique la situation, on
 * propose les sorties légitimes (portail groupe / plateforme si
 * l'utilisateur a les rôles correspondants), et on laisse un bouton
 * de déconnexion propre.
 *
 * Le composant est rendu hors du shell (pas de sidebar / topbar) : il
 * n'a pas de contexte d'exploitation à afficher.
 */
export interface NoEstablishmentNoticeProps {
  user: { name: string; email: string };
  /** L'utilisateur a un rattachement groupe actif — bouton vers /group/dashboard. */
  hasGroupRole: boolean;
  /** L'utilisateur est administrateur plateforme — bouton vers /platform/dashboard. */
  isPlatformAdmin: boolean;
  onSignOut: () => void | Promise<void>;
}

export function NoEstablishmentNotice({
  user,
  hasGroupRole,
  isPlatformAdmin,
  onSignOut,
}: NoEstablishmentNoticeProps) {
  const t = useT();
  const [signingOut, setSigningOut] = React.useState(false);

  const handleSignOut = async () => {
    if (signingOut) return;
    setSigningOut(true);
    try {
      await onSignOut();
    } finally {
      setSigningOut(false);
    }
  };

  return (
    <main
      role="main"
      aria-labelledby="no-establishment-title"
      className="flex min-h-screen items-center justify-center bg-canvas-subtle px-6 py-12"
    >
      <div className="w-full max-w-lg rounded-card border border-line bg-paper-raised p-8 shadow-elevated">
        <div className="flex items-center gap-3">
          <span
            aria-hidden
            className="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-gold-50 text-gold-700 ring-1 ring-gold-200"
          >
            <Building2 className="h-5 w-5" />
          </span>
          <p className="text-micro uppercase tracking-[0.2em] text-gold-700">
            {t("backoffice.noEstablishment.kicker")}
          </p>
        </div>

        <h1
          id="no-establishment-title"
          className="mt-6 font-display text-display-sm text-ink-900"
        >
          {t("backoffice.noEstablishment.title")}
        </h1>

        <p className="mt-3 text-sm leading-relaxed text-ink-600">
          {t("backoffice.noEstablishment.description")}
        </p>

        <p className="mt-3 rounded-md border border-ink-100 bg-canvas-subtle/60 px-3 py-2 text-xs leading-relaxed text-ink-500">
          <ShieldCheck className="mr-1.5 inline h-3.5 w-3.5 text-gold-700" aria-hidden />
          {t("backoffice.noEstablishment.hint")}
        </p>

        <ul className="mt-4 space-y-1.5 text-xs text-ink-500" aria-label={user.name}>
          <li className="flex items-center gap-2">
            <Users2 className="h-3.5 w-3.5 text-ink-400" aria-hidden />
            <span className="truncate">
              <span className="font-medium text-ink-700">{user.name}</span>
              <span className="px-1 text-ink-300">·</span>
              <span>{user.email}</span>
            </span>
          </li>
        </ul>

        <div className="mt-7 flex flex-col gap-2">
          <button
            type="button"
            onClick={handleSignOut}
            disabled={signingOut}
            className={cn(
              "inline-flex items-center justify-center gap-2 rounded-md bg-gold-gradient px-4 py-2.5 text-sm font-medium text-onGold shadow-elevated transition-all",
              "hover:brightness-105 active:brightness-95",
              "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold-500 focus-visible:ring-offset-2 focus-visible:ring-offset-paper-raised",
              "disabled:cursor-not-allowed disabled:opacity-60",
            )}
          >
            <LogOut className="h-4 w-4" aria-hidden />
            {t("backoffice.noEstablishment.signOut")}
          </button>

          {hasGroupRole && (
            <Link
              href="/group/dashboard"
              className={cn(
                "inline-flex items-center justify-center gap-2 rounded-md border border-ink-200 bg-canvas px-4 py-2.5 text-sm font-medium text-ink-900 transition-colors",
                "hover:bg-canvas-subtle hover:border-ink-300",
                "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold-500 focus-visible:ring-offset-2 focus-visible:ring-offset-paper-raised",
              )}
            >
              {t("backoffice.noEstablishment.goToGroup")}
            </Link>
          )}

          {isPlatformAdmin && (
            <Link
              href="/platform/dashboard"
              className={cn(
                "inline-flex items-center justify-center gap-2 rounded-md border border-ink-200 bg-canvas px-4 py-2.5 text-sm font-medium text-ink-900 transition-colors",
                "hover:bg-canvas-subtle hover:border-ink-300",
                "focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold-500 focus-visible:ring-offset-2 focus-visible:ring-offset-paper-raised",
              )}
            >
              {t("backoffice.noEstablishment.goToPlatform")}
            </Link>
          )}

          <p className="mt-1 flex items-center justify-center gap-1.5 text-[11px] text-ink-400">
            <MailQuestion className="h-3 w-3" aria-hidden />
            {t("backoffice.noEstablishment.contactAdmin")}
          </p>
        </div>
      </div>
    </main>
  );
}