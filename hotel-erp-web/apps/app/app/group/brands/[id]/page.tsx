/**
 * Server Component léger — la fiche Marque passe par un Client
 * Component pour rester réactive (TanStack Query).
 */
import { BrandDetailPage } from "./brand-detail-page";

export default function Page({ params }: { params: Promise<{ id: string }> }) {
  return <BrandDetailPage params={params} />;
}