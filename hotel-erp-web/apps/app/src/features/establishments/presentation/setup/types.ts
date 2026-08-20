/**
 * Chantier 16 — Vague 3 (UI premium).
 *
 * Les types de la vue « Mise en exploitation » vivent dans le
 * package partagé `@hotel-erp/api-client` (`EstablishmentSetupView`,
 * `SetupRequirementState`). Ce fichier-ci n'a plus de raison d'être :
 * les composants de `setup/` importent directement depuis le
 * barrel pour éviter le couplage et la dérive de types.
 *
 * Référence : ADR-0043 §3.3.
 */
export {};
