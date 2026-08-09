/**
 * Server Component léger — l'écran Marques est entièrement piloté côté
 * client (TanStack Query + formulaires). Le rôle de ce wrapper est de
 * présenter la porte d'entrée à Next.js ; toute la logique vit dans
 * `brands-page.tsx`.
 */
import { BrandsPage } from "./brands-page";

export default function Page() {
  return <BrandsPage />;
}