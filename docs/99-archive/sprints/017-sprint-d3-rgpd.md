# Sprint D3 — RGPD complet

> **Phase** : D (Transversal)
> **Effort** : 4 jours-homme
> **Dépendances** : B ✅
> **Status** : ⬜ Pending

## Objectif

Conformité RGPD complète : right-to-be-forgotten, data export, retention auto.

À l'issue : un guest peut demander l'oubli (anonymisation préservant les agrégats financiers) ; un guest peut exporter ses données ; les données sont auto-purgées selon la politique de rétention.

## Tâches

### D3.1 — Right-to-be-forgotten (1.5 h)

Action `AnonymizeGuestAction` :
- Remplace `first_name`, `last_name`, `email`, `phone`, `id_document_encrypted`, `address` par "[ANONYMIZED]".
- Préserve les agrégats financiers : `total_stays`, `total_revenue` (pour les rapports comptables).
- Conserve l'historique des réservations avec référence à un guest_id anonymisé.
- Supprime toutes les `guest_emails`, `guest_phones`, `guest_preferences`.
- Émet `GuestAnonymized` event (audit log).

Endpoint :
- `POST /guests/{id}/anonymize` (manager only)
- `POST /guests/{id}/anonymize-request` (self-service via lien email)

### D3.2 — Data export (1 h)

Action `ExportGuestDataAction` génère un JSON avec :
- Toutes les réservations du guest
- Tous les paiements
- Toutes les factures
- Toutes les préférences
- Tous les segments

Endpoint `GET /guests/{id}/data-export` retourne le JSON avec `Content-Disposition: attachment`.

### D3.3 — Retention auto (1 h)

Console command `guests:purge-old-data` :
- Supprime les guests sans réservation depuis > 7 ans (configurable).
- Anonymise les guests sans réservation depuis > 3 ans.
- Cron daily.

Politique configurable dans `Configuration/policies/retention` :
- `guest_data_retention_years` (default 7)
- `guest_anonymize_after_years` (default 3)
- `audit_log_retention_months` (default 84, cf. ADR-0007)

### D3.4 — UI consent + RGPD (0.5 h)

- Bandeau cookies (consent analytics)
- Lien "Mes données" dans le profil guest self-service (M11 — hors-scope V1, juste l'API pour l'instant)
- Page `/(backoffice)/configuration/policies/retention` pour configurer

## Critère d'acceptation

- ✅ Anonymisation préserve les agrégats financiers
- ✅ Export JSON conforme RGPD
- ✅ Cron de purge automatique
- ✅ Politique de rétention configurable
- ✅ Bandeau cookies
- ✅ 0 régression