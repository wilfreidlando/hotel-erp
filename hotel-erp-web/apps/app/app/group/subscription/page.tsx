import { GroupShell } from "@/presentation/layouts/group/group-shell";
import SubscriptionPage from "./subscription-page";

/**
 * /group/subscription — état de la souscription du groupe (portail siège).
 *
 * Surface `(group)` — distincte du portail établissement (cf. ADR-0031).
 *
 * Architecture en deux pièces :
 *   - ce Server Component léger : enveloppe la page dans `GroupShell`
 *     (auth gate + sidebar + bandeau). Aucun fetch serveur ici :
 *     l'écran est une vue consultation, la donnée vient du client ;
 *   - `subscription-page.tsx` (Client Component) : applique le contrat
 *     à six états et délègue au hook `useGroupSubscription`.
 *
 * Pourquoi cette séparation ? Le hook est désactivé par défaut tant
 * que le câblage backend n'est pas corrigé (audit du 9 août 2026,
 * C-1). Aucune donnée n'a donc à être matérialisée côté serveur —
 * l'écran rend son état vide motivé sans round-trip réseau.
 */
export default function Page() {
  return (
    <GroupShell>
      <SubscriptionPage />
    </GroupShell>
  );
}