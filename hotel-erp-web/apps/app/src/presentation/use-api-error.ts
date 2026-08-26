"use client";

import { useCallback } from "react";
import { useToast } from "@/presentation/primitives/toast";

/**
 * useApiError — transforme les erreurs techniques API en messages
 * métier parlables. La règle « l'interface ne parle que le métier »
 * ([D-039](../docs/00-vision/journal-decisions.md)) vaut aussi pour
 * les toasts d'erreur : un `e.message` brut du backend ne doit jamais
 * arriver à l'utilisateur.
 *
 * Trois usages typiques :
 *
 *   const { showError } = useApiError();
 *   mutation.onError = (e) => showError(e, "la mise à jour de la chambre");
 *
 *   const { friendlyMessage } = useApiError();
 *   <EmptyState description={friendlyMessage(e)} />
 *
 *   const { describeError } = useApiError();
 *   const message = describeError(e, "la création de la réservation");
 */
export type ApiErrorKind =
  | "validation"
  | "not_found"
  | "forbidden"
  | "unauthorized"
  | "conflict"
  | "network"
  | "server"
  | "unknown";

export interface ApiErrorHint {
  status?: number;
  code?: string;
  message?: string;
  kind?: string;
}

/**
 * Codes métier stables (voir chaque Action/Controller serveur pour la
 * source) qui méritent un message plus précis que le message générique
 * associé à leur statut HTTP. Complété au fil des chantiers plutôt que
 * répliqué localement dans chaque écran — un seul mécanisme d'erreur
 * pour tout le dépôt (règle du dépôt, `friendlyApiMessage`).
 */
const BUSINESS_ERROR_MESSAGES: Record<string, { kind: ApiErrorKind; title: string; message: string }> = {
  // M9-6/M9-7 — ReservationUnavailableException (chantier 5, lot 7 ;
  // consommé pour la première fois par un écran au chantier 21).
  RESERVATION_UNAVAILABLE: {
    kind: "conflict",
    title: "Plus de disponibilité",
    message:
      "Cette catégorie de chambre n'a plus de disponibilité sur ces dates. Essayez une autre catégorie ou d'autres dates.",
  },
  // M30-8 — BillingController::issueInvoice() refuse une facture déjà émise.
  INVOICE_NOT_DRAFT: {
    kind: "conflict",
    title: "Facture déjà émise",
    message: "Cette facture a déjà été émise — une facture émise est définitive.",
  },
  // M9-26/M9-27 — EnsureGuestNotBlacklistedAction refuse la création
  // d'une réservation pour un client signalé sans motif de dérogation
  // (ou avec un motif vide). L'écran propose déjà le champ de motif à
  // qui de droit (voir GuestSection) — ce message ne sert donc que de
  // filet (ex. session dont les rôles ont changé entre l'ouverture du
  // formulaire et l'envoi).
  BLACKLISTED_GUEST: {
    kind: "validation",
    title: "Client signalé en liste noire",
    message:
      "Ce client est signalé en liste noire de l'établissement. Une dérogation motivée du chef de réception ou du directeur est nécessaire pour confirmer la réservation.",
  },
  // ADR-0063 / M12-12 — EnsureCreditLimitNotExceededAction refuse de
  // facturer sur un compte débiteur au-delà de sa limite de crédit
  // sans motif de dérogation. L'écran de check-out propose déjà le
  // champ de motif à qui de droit (voir CheckOutSheet) — ce message
  // ne sert que de filet.
  CREDIT_LIMIT_EXCEEDED: {
    kind: "validation",
    title: "Limite de crédit dépassée",
    message:
      "Cette facturation dépasserait la limite de crédit du compte débiteur de l'entreprise. Un directeur financier ou un directeur doit fournir un motif de dérogation pour confirmer malgré tout.",
  },
  // ADR-0063 — GroupDepositRequiredException : la politique de groupe
  // active exige un dépôt avant de créer la réservation. L'écran de
  // création de groupe révèle déjà le champ de montant à qui de
  // droit (voir GroupReservationCreateSheet) — ce message ne sert
  // que de filet.
  GROUP_DEPOSIT_REQUIRED: {
    kind: "validation",
    title: "Dépôt requis pour ce groupe",
    message:
      "La politique de groupe de l'établissement exige un dépôt avant de confirmer cette réservation. Indiquez le montant encaissé et le moyen de paiement.",
  },
};

function classify(hint: ApiErrorHint | Error | null | undefined): {
  kind: ApiErrorKind;
  title: string;
  message: string;
} {
  const status = hint && "status" in (hint as object) ? (hint as ApiErrorHint).status : undefined;
  const code = hint && "code" in (hint as object) ? (hint as ApiErrorHint).code : undefined;

  if (code && BUSINESS_ERROR_MESSAGES[code]) {
    return BUSINESS_ERROR_MESSAGES[code];
  }
  if (status === 401) {
    return {
      kind: "unauthorized",
      title: "Session expirée",
      message: "Vous n'êtes plus connecté. Reconnectez-vous pour continuer.",
    };
  }
  if (status === 403) {
    return {
      kind: "forbidden",
      title: "Action non autorisée",
      message: "Vous n'avez pas le droit d'effectuer cette action. Voyez votre responsable.",
    };
  }
  if (status === 404) {
    return {
      kind: "not_found",
      title: "Élément introuvable",
      message: "Cet élément n'existe plus ou a été supprimé.",
    };
  }
  if (status === 409) {
    return {
      kind: "conflict",
      title: "Conflit",
      message: "Une autre saisie a modifié ces informations. Actualisez et réessayez.",
    };
  }
  if (status === 422 || status === 400) {
    return {
      kind: "validation",
      title: "Informations manquantes",
      message: "Vérifiez les informations saisies et réessayez.",
    };
  }
  if (typeof status === "number" && status >= 500) {
    return {
      kind: "server",
      title: "Service indisponible",
      message: "Le service n'a pas répondu. Réessayez dans quelques instants.",
    };
  }
  if (code === "NETWORK_ERROR" || code === "ECONNABORTED" || code === "ETIMEDOUT") {
    return {
      kind: "network",
      title: "Service indisponible",
      message: "Le service n'a pas répondu. Réessayez dans quelques instants.",
    };
  }
  return {
    kind: "unknown",
    title: "Une erreur est survenue",
    message: "Réessayez. Si le problème persiste, prévenez votre responsable.",
  };
}

/** Tente d'extraire les indices (status, code) d'une erreur. */
function extractHint(err: unknown): ApiErrorHint {
  if (!err) return {};
  if (typeof err === "object") {
    const anyErr = err as Record<string, unknown>;
    return {
      status: typeof anyErr.status === "number" ? anyErr.status : undefined,
      code: typeof anyErr.code === "string" ? anyErr.code : undefined,
      message: typeof anyErr.message === "string" ? anyErr.message : undefined,
      kind: typeof anyErr.kind === "string" ? anyErr.kind : undefined,
    };
  }
  return { message: String(err) };
}

export function describeApiError(err: unknown, actionContext?: string): {
  kind: ApiErrorKind;
  title: string;
  message: string;
} {
  const hint = extractHint(err);
  const classification = classify(hint);
  if (actionContext) {
    return {
      ...classification,
      message: `${classification.message} (action : ${actionContext})`,
    };
  }
  return classification;
}

/**
 * `friendlyMessage(err)` retourne le message déjà localisé.
 * Variante courte prête à être affichée.
 */
export function friendlyApiMessage(err: unknown, actionContext?: string): string {
  return describeApiError(err, actionContext).message;
}

export function useApiError() {
  const { error } = useToast();

  const showError = useCallback(
    (err: unknown, actionContext?: string) => {
      const friendly = describeApiError(err, actionContext);
      error(friendly.message, friendly.title);
    },
    [error],
  );

  const describeError = useCallback(
    (err: unknown, actionContext?: string) => describeApiError(err, actionContext),
    [],
  );

  const friendlyMessage = useCallback(
    (err: unknown, actionContext?: string) => friendlyApiMessage(err, actionContext),
    [],
  );

  return { showError, describeError, friendlyMessage };
}