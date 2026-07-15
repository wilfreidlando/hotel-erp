import Image from "next/image";
import { getLocale, getTranslations } from "next-intl/server";
import { OfflineRetryButton } from "./offline-retry-button";

/**
 * Static "you are offline" fallback served by the Service Worker.
 *
 * - Server component: the page is shipped fully rendered (no client JS
 *   beyond the small RetryButton), so it can be served from the
 *   precache even on a cold offline boot.
 * - The illustration reuses the existing brand SVG.
 * - The copy is inline (fr/en) so we don't have to add a new
 *   `messages.offline.*` namespace for a page that's only rendered in
 *   one of two failure modes. Switching to a catalog key is a 3-line
 *   change later.
 */

type OfflineCopy = {
  title: string;
  description: string;
  hint: string;
};

const COPY: Record<"fr" | "en", OfflineCopy> = {
  fr: {
    title: "Vous êtes hors ligne",
    description:
      "Impossible de joindre le serveur. Vérifiez votre connexion internet puis réessayez.",
    hint: "Les données saisies hors ligne seront synchronisées automatiquement dès que le réseau sera rétabli.",
  },
  en: {
    title: "You are offline",
    description:
      "We can't reach the server. Check your internet connection, then try again.",
    hint: "Anything you enter offline will sync automatically as soon as the network is back.",
  },
};

export default async function OfflinePage() {
  // getLocale narrows to the union we know about; the fr/en catalog
  // exists for every supported locale so the fallback is unreachable
  // in practice.
  const rawLocale = await getLocale();
  const copy = COPY[rawLocale as "fr" | "en"] ?? COPY.fr;

  // Pull the "Retry" label from the common catalog so the wording
  // stays consistent with the rest of the app (and so future copy
  // changes don't drift between this page and the rest of the UI).
  const tCommon = await getTranslations("common");
  const retryLabel = tCommon("retry");

  return (
    <main
      className="flex min-h-screen w-full items-center justify-center px-4 py-12"
      style={{
        backgroundColor: "var(--color-bg)",
        color: "var(--color-ink)",
      }}
      data-testid="offline-page"
    >
      <div className="w-full max-w-md text-center">
        {/* Illustration: the existing brand mark, enlarged. We use
            the <Image> component (not raw <img>) so the optimised
            variant is served when online; the same URL also lives in
            the SW precache so it still works offline. */}
        <div
          className="mx-auto mb-8 flex h-24 w-24 items-center justify-center rounded-2xl"
          style={{
            backgroundColor: "var(--color-surface-2)",
            boxShadow: "0 1px 2px rgba(26, 26, 26, 0.04)",
          }}
          aria-hidden
        >
          <Image
            src="/logo.svg"
            alt=""
            width={72}
            height={72}
            priority
            className="h-[72px] w-[72px]"
          />
        </div>

        <h1
          className="mb-3 font-serif text-3xl font-semibold tracking-tight"
          style={{ color: "var(--color-ink)" }}
        >
          {copy.title}
        </h1>

        <p
          className="mx-auto mb-2 max-w-sm text-base leading-relaxed"
          style={{ color: "var(--color-ink-2)" }}
        >
          {copy.description}
        </p>

        <p
          className="mx-auto mb-10 max-w-sm text-xs leading-relaxed"
          style={{ color: "var(--color-ink-3)" }}
        >
          {copy.hint}
        </p>

        <div className="flex items-center justify-center">
          <OfflineRetryButton label={retryLabel} />
        </div>
      </div>
    </main>
  );
}
