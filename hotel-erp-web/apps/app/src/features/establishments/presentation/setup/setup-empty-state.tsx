"use client";

import Link from "next/link";
import { EmptyState } from "@/presentation/primitives";

/**
 * Chantier 16 — Vague 3 (UI premium).
 *
 * État vide. Selon ui-ux.md §2 : « Pourquoi c'est vide, et quelle
 * action suivante ». Toujours une action proposée — ici le retour à
 * la liste des établissements.
 *
 * Réutilise la primitive `EmptyState` du socle partagé pour rester
 * cohérent avec les autres écrans du produit.
 */

interface Props {
  title: string;
  description: string;
  action: { label: string; href: string };
}

export function SetupEmptyState({ title, description, action }: Props) {
  return (
    <div className="mx-auto max-w-3xl px-8 py-16">
      <EmptyState
        title={title}
        description={description}
        action={
          <Link
            href={action.href}
            className="inline-flex items-center h-10 px-4 rounded-md border border-line-strong text-label font-medium text-ink-700 hover:bg-paper transition-colors"
          >
            {action.label}
          </Link>
        }
      />
    </div>
  );
}
