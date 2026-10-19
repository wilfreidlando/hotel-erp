"use client";

import * as React from "react";

/**
 * D-094 (G.1.4.3) — Détecte l'inactivité de l'utilisateur et appelle
 * `onIdle` après `timeoutMs` millisecondes sans activité détectée.
 *
 * "Activité" = mouvement de souris, touche pressée, clic, scroll,
 * ou touch. Les listeners sont attachés à `window` (passif) pour
 * ne pas interférer avec le comportement des éléments.
 *
 * Le timer est réinitialisé sur chaque activité. Quand l'utilisateur
 * revient d'inactivité, le timer repart pour `timeoutMs` à partir
 * de la dernière interaction.
 *
 * `enabled = false` (par ex. pas de session) suspend le hook —
 * utile quand le `SessionProvider` n'a pas de session à protéger.
 *
 * @param timeoutMs inactivité avant déclenchement (ms)
 * @param onIdle callback à appeler
 * @param enabled active/désactive le hook
 */
export function useIdleTimeout(
  timeoutMs: number,
  onIdle: () => void,
  enabled: boolean = true,
): void {
  // Ref stable vers le callback pour éviter de recréer le timer à
  // chaque render (le callback peut dépendre de state externe).
  const onIdleRef = React.useRef(onIdle);
  React.useEffect(() => {
    onIdleRef.current = onIdle;
  }, [onIdle]);

  React.useEffect(() => {
    if (!enabled) return undefined;

    let timer: number | null = null;

    const reset = (): void => {
      if (timer !== null) window.clearTimeout(timer);
      timer = window.setTimeout(() => {
        onIdleRef.current();
      }, timeoutMs);
    };

    const events: (keyof DocumentEventMap)[] = [
      "mousemove",
      "mousedown",
      "keydown",
      "scroll",
      "touchstart",
    ];

    // Passive listeners — ne bloquent jamais le rendu, cf. MDN.
    const opts: AddEventListenerOptions = { passive: true };
    for (const evt of events) {
      window.addEventListener(evt, reset, opts);
    }

    // Démarrage initial.
    reset();

    return () => {
      if (timer !== null) window.clearTimeout(timer);
      for (const evt of events) {
        window.removeEventListener(evt, reset);
      }
    };
  }, [timeoutMs, enabled]);
}
