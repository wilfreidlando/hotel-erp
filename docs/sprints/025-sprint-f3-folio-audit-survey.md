# Sprint F3 (Frontend) — Folio + Audit par entité + Survey satisfaction

> **Statut** : Planifié  
> **Date** : 02/08/2026  
> **Durée estimée** : 10-12 jours-homme  
> **Branche** : `feat/frontend/folio-audit-survey`  
> **Trigger** : Audit (01/08/2026) — aucun client `folios.ts`, pas de page folio, pas de survey UI, audit trail uniquement global.

---

## Objectif

Exposer le folio (charges + payments), l'audit par entité, et le survey satisfaction côté UI.

**Critères d'acceptation** :

- Module client `folios.ts` complet (listFolios, getFolio, postFolioCharge, recordPayment, closeFolio)
- Page `/reservations/[id]/folio` qui liste les `FolioLine` groupés par source, total + solde
- Page `/surveys/[token]` ou modal post-checkout satisfaction
- Tab "Historique" sur `/reservations/[id]` (consomme `getAudit`)
- Tab "Historique" sur le folio

---

## Tickets

### F3-T1 — Module client `folios.ts`
**Fichier** : `packages/api-client/src/modules/folios.ts` (nouveau)

Endpoints exposés par le backend :
- `GET /api/v1/folios` (liste par reservation_id)
- `GET /api/v1/folios/{id}` (détail avec lignes + payments)
- `POST /api/v1/folios/{id}/charges` (poste une charge manuelle)
- `POST /api/v1/folios/{id}/payments` (enregistre un paiement)
- `POST /api/v1/folios/{id}/close` (clôture — si balance = 0)

### F3-T2 — Hooks TanStack Query
**Fichier** : `apps/app/src/features/folio/hooks.ts` (nouveau)

`useFolioList`, `useFolio`, `usePostCharge`, `useRecordPayment`, `useCloseFolio`.

### F3-T3 — Page `/reservations/[id]/folio`
**Fichier** : `apps/app/app/(backoffice)/reservations/[id]/folio/page.tsx` (nouveau)

DataTable avec colonnes :
- Source (ROOM_CHARGE / TOURIST_TAX / POS / MANUAL)
- Description
- Quantité
- Prix unitaire (cents → currency)
- Total
- Date (`occurred_at`)

Header : solde (`balance_cents`), statut (`OPEN`/`CLOSED`), bouton "Clôturer".

### F3-T4 — Page `/reservations/[id]` (détail)
**Fichier** : `apps/app/app/(backoffice)/reservations/[id]/page.tsx` (nouveau)

Tabs :
- Vue d'ensemble (dates, client, status, total)
- Folio (lien vers /folio)
- Historique (audit log via `getAudit`)
- Paiements (liste des `Payment` liés)

### F3-T5 — Survey satisfaction
**Fichier** : `apps/app/app/surveys/[token]/page.tsx` (nouveau)

Page publique (pas d'auth requise, token en URL) :
- Header : "Merci pour votre séjour"
- Stars 1-10
- Commentaire libre (textarea)
- Bouton "Envoyer"
- POST `/api/v1/surveys/{token}` (endpoint à créer côté backend si manquant)

### F3-T6 — Audit par entité
**Fichiers** :
- Tab "Historique" dans `/reservations/[id]/page.tsx` (consomme `client.reservations.getAudit`)
- Tab "Historique" dans `/reservations/[id]/folio/page.tsx` (consomme `client.folios.getAudit`)

Format : liste chronologique `audit_logs` avec action, acteur, old/new JSON.

---

## Effort

| Ticket | Estimation |
|---|---|
| F3-T1 — Module folios | 2j |
| F3-T2 — Hooks | 1j |
| F3-T3 — Page folio | 2j |
| F3-T4 — Page détail | 2j |
| F3-T5 — Survey | 2j |
| F3-T6 — Audit par entité | 2j |
| **Total** | **~11j** |

---

## Dépendances

- **Bloqué par** : le backend doit exposer `GET /folios/{id}/audit` (à vérifier)
- **Bloqué par** : endpoint `/surveys/{token}` côté backend (peut nécessiter un nouveau sprint backend)

---

## Risques

- Le survey token doit être non-devinable (cryptographic random)
- L'audit peut être volumineux (pagination requise)
- Le folio doit respecter le multi-devise (affichage selon `Currency.is_base`)