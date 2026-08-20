/**
 * Mappings statut → variant du design system (Badge / StatusBadge).
 *
 * Les libellés en langage métier et la couleur associée sont définis
 * ici **une seule fois** pour éviter la dérive entre composants et
 * pages. Aucune chaîne de libellé ou classe de couleur ne doit
 * apparaître en dur dans un composant consommateur — ce fichier est
 * la source de vérité.
 *
 * Référence : D-039 (l'interface ne parle que le métier hôtelier),
 * D-044 (palette Ember — gold/coral réservé à l'accent).
 */
import type { StatusVariant } from "@/presentation/primitives";

/**
 * Mapping pour le cycle de vie d'un établissement (M1). Les libellés
 * sont en français — le produit s'affiche en français et en anglais
 * via i18n, mais les composants partagés comme `StatusBadge` sont
 * neutres et reçoivent le label traduit par leur parent si nécessaire.
 */
export const ESTABLISHMENT_STATUS_LABELS: Record<string, string> = {
  draft: "Brouillon",
  pending_validation: "En attente de validation",
  active: "Actif",
  paused: "En pause",
  archived: "Archivé",
  rejected: "Refusé",
};

export const ESTABLISHMENT_STATUS_VARIANTS: Record<string, StatusVariant> = {
  draft: "muted",
  pending_validation: "warning",
  active: "success",
  paused: "neutral",
  archived: "muted",
  rejected: "danger",
};

/**
 * Mapping pour les états d'un pré-requis P1 (chantier 16). Trois
 * états seulement — c'est la simplification volontaire de l'ordre
 * P1 : complet, à renseigner, bloqué.
 */
export const REQUIREMENT_STATE_LABELS: Record<string, string> = {
  complete: "Renseigné",
  incomplete: "À renseigner",
  blocked: "Bloqué par une étape précédente",
};

export const REQUIREMENT_STATE_VARIANTS: Record<string, StatusVariant> = {
  complete: "success",
  incomplete: "warning",
  blocked: "muted",
};
