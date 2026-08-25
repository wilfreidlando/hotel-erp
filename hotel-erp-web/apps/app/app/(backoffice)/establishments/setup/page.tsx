"use client";

import { useSessionContext } from "@/application/session/session-provider";
import { PageSpinner } from "@/presentation/primitives";
import { EstablishmentSetupPage } from "@/features/establishments/presentation/establishment-setup-page";

/**
 * Le lien « Mise en service » de la sidebar (`ÉTABLISSEMENT`) pointe
 * ici sans identifiant — comme `/configuration` ou `/terminals`, il
 * s'agit toujours de l'établissement de la session courante, jamais
 * d'un établissement choisi dans une liste. `/establishments/[id]/setup`
 * reste la route utilisée depuis un contexte où l'identifiant est
 * déjà connu (ex. portail Groupe) ; celle-ci le résout depuis la
 * session avant de déléguer au même écran.
 */
export default function Page() {
  const { session } = useSessionContext();

  if (!session?.establishmentId) {
    return <PageSpinner />;
  }

  return <EstablishmentSetupPage establishmentId={session.establishmentId} />;
}
