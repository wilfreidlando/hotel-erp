"use client";

/**
 * Chantier 16 — Vague 3 (UI premium).
 *
 * État de chargement structurel (cf. ui-ux.md §2 — « une structure,
 * pas un vide »). La silhouette de la timeline apparaît en
 * placeholder, pour que l'œil sache déjà où le contenu va
 * s'installer.
 *
 * Direction visuelle D-041 : mouvement minimal, pas de shimmer
 * agressif — un gris très clair qui se retire dès les données
 * arrivées.
 */
export function SetupSkeleton() {
  return (
    <div className="mx-auto max-w-6xl px-8 py-10 animate-pulse">
      <header className="border-b border-line pb-8">
        <div className="flex items-start justify-between gap-12">
          <div className="flex-1">
            <div className="h-3 w-32 rounded bg-paper-sunken" />
            <div className="mt-4 h-9 w-80 rounded bg-paper-sunken" />
            <div className="mt-2 h-4 w-64 rounded bg-paper-sunken" />
            <dl className="mt-6 flex gap-8">
              {[1, 2, 3, 4].map((i) => (
                <div key={i}>
                  <div className="h-2 w-12 rounded bg-paper-sunken" />
                  <div className="mt-2 h-5 w-8 rounded bg-paper-sunken" />
                </div>
              ))}
            </dl>
          </div>
          <div>
            <div className="h-3 w-16 rounded bg-paper-sunken" />
            <div className="mt-3 h-12 w-24 rounded bg-paper-sunken" />
          </div>
        </div>
      </header>

      <section className="mt-10">
        <div className="h-6 w-72 rounded bg-paper-sunken" />
        <div className="mt-2 h-4 w-full max-w-2xl rounded bg-paper-sunken" />
        <ol className="mt-8 space-y-8">
          {[1, 2, 3, 4, 5, 6].map((i) => (
            <li key={i} className="grid grid-cols-[3rem_1fr] gap-x-6">
              <div className="size-10 rounded-full bg-paper-sunken" />
              <div className="space-y-3 pt-2">
                <div className="h-5 w-64 rounded bg-paper-sunken" />
                <div className="h-3 w-full max-w-lg rounded bg-paper-sunken" />
                <div className="h-3 w-48 rounded bg-paper-sunken" />
              </div>
            </li>
          ))}
        </ol>
      </section>
    </div>
  );
}
