import { GroupShell } from "@/presentation/layouts/group/group-shell";
import { DirectorsPage } from "./directors-page";

/**
 * Server Component léger — point d'entrée `/group/directors`.
 *
 * Le rendu réel est porté par le Client Component (TanStack Query,
 * session, formulaires). Enveloppé dans `GroupShell` (garde + sidebar),
 * même pattern que `establishments/page.tsx` et `members/page.tsx`.
 */
export default function Page() {
  return (
    <GroupShell>
      <DirectorsPage />
    </GroupShell>
  );
}
