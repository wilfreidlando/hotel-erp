/**
 * Server Component léger — l'écran Marques est entièrement piloté côté
 * client (TanStack Query + formulaires). Le rôle de ce wrapper est de
 * présenter la porte d'entrée à Next.js ; toute la logique vit dans
 * `brands-page.tsx`. Enveloppé dans `GroupShell` (garde + sidebar) —
 * voir le correctif du 9 août 2026 sur `establishments/page.tsx`.
 */
import { GroupShell } from "@/presentation/layouts/group/group-shell";
import { BrandsPage } from "./brands-page";

export default function Page() {
  return (
    <GroupShell>
      <BrandsPage />
    </GroupShell>
  );
}