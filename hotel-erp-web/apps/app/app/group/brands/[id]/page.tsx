/**
 * Server Component léger — la fiche Marque passe par un Client
 * Component pour rester réactive (TanStack Query). Enveloppé dans
 * `GroupShell` (garde + sidebar) — voir le correctif du 9 août 2026
 * sur `establishments/page.tsx`.
 */
import { GroupShell } from "@/presentation/layouts/group/group-shell";
import { BrandDetailPage } from "./brand-detail-page";

export default function Page({ params }: { params: Promise<{ id: string }> }) {
  return (
    <GroupShell>
      <BrandDetailPage params={params} />
    </GroupShell>
  );
}