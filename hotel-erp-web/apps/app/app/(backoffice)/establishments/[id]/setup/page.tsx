import { EstablishmentSetupPage } from "@/features/establishments/presentation/establishment-setup-page";

/**
 * Chantier 16 — Vague 3 (UI premium).
 *
 * Écran « Mise en exploitation » d'un établissement. C'est l'unique
 * surface qui matérialise l'ordre P1 du niveau Établissement — la
 * page de référence pour un opérateur qui ouvre un nouvel hôtel.
 *
 * Server component : passe l'ID de l'URL au composant client qui
 * chargera l'établissement et son état de mise en exploitation.
 *
 * Référence : ADR-0043 §3.3, M1 processus P1.
 */
export default async function Page({ params }: { params: Promise<{ id: string }> }) {
  const { id } = await params;
  return <EstablishmentSetupPage establishmentId={id} />;
}
