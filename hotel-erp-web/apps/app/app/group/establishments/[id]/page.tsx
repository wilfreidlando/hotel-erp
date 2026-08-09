import { GroupShell } from "@/presentation/layouts/group/group-shell";
import { EstablishmentDetailPage } from "./establishment-detail-page";

/**
 * Server Component léger — point d'entrée `/group/establishments/[id]`.
 *
 * Le rendu réel est porté par le Client Component
 * `EstablishmentDetailPage`, qui consomme
 * `GroupClient.getEstablishment(id)`. Aucune logique métier ici.
 * Enveloppé dans `GroupShell` (garde + sidebar) — voir le correctif
 * du 9 août 2026 sur `establishments/page.tsx`.
 */
export default async function Page({
  params,
}: {
  params: Promise<{ id: string }>;
}) {
  const { id } = await params;
  return (
    <GroupShell>
      <EstablishmentDetailPage id={id} />
    </GroupShell>
  );
}