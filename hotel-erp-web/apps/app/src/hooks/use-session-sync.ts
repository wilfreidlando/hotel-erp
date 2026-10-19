"use client";

import * as React from "react";

/**
 * D-094 (G.1.4.4) — Synchronisation de session entre onglets.
 *
 * Utilise `BroadcastChannel` pour notifier tous les onglets ouverts
 * sur le même origin quand un événement de session se produit.
 * Sans ça, un `signOut` dans l'onglet 1 laisse l'onglet 2 afficher
 * une UI authentifiée fantôme (le state React n'est pas partagé).
 *
 * Événements émis :
 *   - `logout` : l'onglet émetteur a déclenché signOut. Tous les
 *     autres onglets doivent vider leur state local.
 *   - `login`  : un nouvel onglet vient de se connecter. Les
 *     autres onglets peuvent afficher une notification (hors scope
 *     actuel — laissons le state se rafraîchir à la prochaine
 *     navigation).
 *
 * Note : `BroadcastChannel` n'est pas supporté par Safari < 15.4.
 * Pour ces navigateurs, on retombe sur `storage` events (qui ont
 * l'inconvénient de ne pas être perçus dans l'onglet émetteur).
 * Le fallback est best-effort : on n'attend pas la perfection.
 */
type SessionSyncEvent =
  | { kind: "logout"; at: number }
  | { kind: "login"; at: number };

const CHANNEL_NAME = "hotel-erp:session-sync:v1";

interface UseSessionSyncOptions {
  onLogoutFromOtherTab?: () => void;
  enabled?: boolean;
}

export function useSessionSync(opts: UseSessionSyncOptions = {}): void {
  const { onLogoutFromOtherTab, enabled = true } = opts;

  // Ref vers le callback pour éviter les closures stale.
  const onLogoutRef = React.useRef(onLogoutFromOtherTab);
  React.useEffect(() => {
    onLogoutRef.current = onLogoutFromOtherTab;
  }, [onLogoutFromOtherTab]);

  React.useEffect(() => {
    if (!enabled) return undefined;
    if (typeof window === "undefined") return undefined;

    let channel: BroadcastChannel | null = null;
    let storageHandler: ((e: StorageEvent) => void) | null = null;

    try {
      if (typeof BroadcastChannel !== "undefined") {
        channel = new BroadcastChannel(CHANNEL_NAME);
        channel.addEventListener("message", (e: MessageEvent<SessionSyncEvent>) => {
          if (e.data?.kind === "logout") {
            onLogoutRef.current?.();
          }
        });
      } else {
        // Fallback Safari < 15.4 : storage events. Le `key`
        // `hotel-erp:session-sync:logout` est posé/supprimé par
        // `emitLogout()`.
        storageHandler = (e: StorageEvent): void => {
          if (e.key === `${CHANNEL_NAME}:logout` && e.newValue) {
            onLogoutRef.current?.();
          }
        };
        window.addEventListener("storage", storageHandler);
      }
    } catch {
      // Best-effort : on ne propage pas l'exception.
    }

    return () => {
      if (channel) channel.close();
      if (storageHandler) window.removeEventListener("storage", storageHandler);
    };
  }, [enabled]);
}

/**
 * Émet un événement `logout` à tous les autres onglets. À appeler
 * depuis le handler de signOut après le clear local. Best-effort.
 */
export function emitLogout(): void {
  if (typeof window === "undefined") return;
  const payload: SessionSyncEvent = { kind: "logout", at: Date.now() };
  try {
    if (typeof BroadcastChannel !== "undefined") {
      const channel = new BroadcastChannel(CHANNEL_NAME);
      channel.postMessage(payload);
      // Le channel reste ouvert brièvement pour que le message soit
      // délivré avant la fermeture. 50 ms suffit sur tous les
      // navigateurs modernes.
      window.setTimeout(() => channel.close(), 50);
    } else {
      // Fallback : on pose/supprime une clé `localStorage`. Le
      // `storage` event est perçu par les autres onglets mais PAS
      // l'onglet émetteur.
      localStorage.setItem(`${CHANNEL_NAME}:logout`, String(payload.at));
      // Nettoie après 100 ms pour éviter l'accumulation de clés.
      window.setTimeout(
        () => localStorage.removeItem(`${CHANNEL_NAME}:logout`),
        100,
      );
    }
  } catch {
    // best-effort
  }
}
