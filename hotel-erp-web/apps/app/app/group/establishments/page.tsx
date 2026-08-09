import { GroupShell } from "@/presentation/layouts/group/group-shell";
import { EstablishmentsListingPage } from "./establishments-page";

/**
 * Server Component léger — point d'entrée `/group/establishments`.
 *
 * Le rendu réel est porté par le Client Component qui consomme
 * `GroupClient.listEstablishments()` (cf. `features/group-establishments/`).
 *
 * Écart trouvé le 9 août 2026 (session parcours-portails, front) :
 * ce fichier ne rendait aucune enveloppe — l'ancien commentaire
 * supposait que `app/group/layout.tsx` fournissait à la fois la garde
 * ET la sidebar. Il ne faisait ni l'un ni l'autre (garde cassée par
 * cookie, jamais de sidebar — voir le commentaire de
 * `app/group/layout.tsx`). Aligné sur `subscription/page.tsx`, seul
 * écran groupe déjà correctement enveloppé.
 */
export default function EstablishmentsPage() {
  return (
    <GroupShell>
      <EstablishmentsListingPage />
    </GroupShell>
  );
}