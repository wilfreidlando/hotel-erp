import { EstablishmentsListingPage } from "./establishments-page";

/**
 * Server Component léger — point d'entrée `/group/establishments`.
 *
 * Le rendu réel est porté par le Client Component qui consomme
 * `GroupClient.listEstablishments()` (cf. `features/group-establishments/`).
 * Le shell serveur `app/group/layout.tsx` filtre déjà les sessions
 * sans rattachement groupe ; ce fichier ne ré-effectue pas la garde.
 *
 * Aucune logique métier ici — par construction, un Server Component
 * ne peut pas appeler `useSessionContext` ni `GroupClient` (le client
 * HTTP est lié à la session navigateur).
 */
export default function EstablishmentsPage() {
  return <EstablishmentsListingPage />;
}