import { EstablishmentDetailPage } from "./establishment-detail-page";

/**
 * Server Component léger — point d'entrée `/group/establishments/[id]`.
 *
 * Le rendu réel est porté par le Client Component
 * `EstablishmentDetailPage`, qui consomme
 * `GroupClient.getEstablishment(id)`. Aucune logique métier ici.
 */
export default async function Page({
  params,
}: {
  params: Promise<{ id: string }>;
}) {
  const { id } = await params;
  return <EstablishmentDetailPage id={id} />;
}