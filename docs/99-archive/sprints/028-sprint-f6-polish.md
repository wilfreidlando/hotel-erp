# Sprint F6 (Frontend) — Polish

> **Statut** : Planifié  
> **Date** : 02/08/2026  
> **Durée estimée** : 3-4 jours-homme  
> **Branche** : `feat/frontend/polish`  
> **Trigger** : Sprint final après M2 + F1-F5.

---

## Objectif

Finitions pour atteindre une qualité production-ready.

**Tickets** :

### F6-T1 — Documentation Night Audit
- Page `/admin/night-audit` ou entrée dans `/support` qui explique la commande, le cron, les outputs attendus, les erreurs courantes.

### F6-T2 — Aligner `currentEstablishmentId` vs `establishmentId`
**Fichier** : `apps/app/app/(terminal)/kds/page.tsx:41`

Vérifier le type `Session` dans `packages/auth/src/types/session.ts` et aligner partout.

### F6-T3 — Currency FX consumer
**Fichier** : `apps/app/src/presentation/formatters.ts`

Créer `formatCurrencyAmount(amount, currency, establishmentId)` qui :
- Lit `Currency.is_base` pour l'établissement
- Si la devise n'est pas la base, applique le taux de change
- Affiche le résultat avec le symbol correct

### F6-T4 — Workflow Configuration UI
**Fichier** : `apps/app/app/(backoffice)/configuration/components/configuration-tabs.tsx`

Ajouter un onglet "Workflows" (déjà mentionné dans les commentaires ligne 43-44). Consomme le backend `WorkflowDefinition` + `WorkflowStep` + `WorkflowTransition`.

### F6-T5 — Page "À propos / Status"
**Fichier** : `apps/app/app/status/page.tsx` (nouveau)

Page publique qui affiche :
- Version de l'app
- Statut des services (API, PowerSync, Reverb)
- Crédits / mention légale
- Liens documentation (ces sprint docs)

---

## Effort

| Ticket | Estimation |
|---|---|
| F6-T1 — Night Audit doc | 0.5j |
| F6-T2 — Session alignment | 0.5j |
| F6-T3 — FX | 1j |
| F6-T4 — Workflow UI | 1j |
| F6-T5 — Status page | 0.5j |
| **Total** | **~3.5j** |

---

## Conformité post-F6

| Capacité | Backend | Frontend | Conformité DCD |
|---|---|---|---|
| Check-in/out complet | ✅ M14 + M2 | ✅ F2 | ✅ |
| Night audit | ✅ M2-T1 | ✅ F6-T1 doc | ✅ |
| Room charge auto | ✅ M2-T2 | ✅ F3 folio | ✅ |
| Taxe de séjour | ✅ M2-T3 | ✅ F3 folio | ✅ |
| Facturation auto | ✅ M2-T4 | ✅ F3 folio + invoices | ✅ |
| Early/Late | ✅ M2-T5 | ✅ F2-T4 | ✅ |
| No-show | ✅ M2-T6 | ✅ F2-T3 | ✅ |
| Welcome email | ✅ M2-T7 | ✅ Notifications UI | ✅ |
| Survey | ✅ M2-T8 | ✅ F3-T5 | ✅ |
| Offline-first | ✅ Backend sync | ✅ F1 | ✅ Phase 1 |
| Real-time | ✅ Reverb | ✅ F4 | ✅ |
| Configuration | ✅ Backend CRUD | ✅ UI 10 onglets | ✅ |
| State machine | ✅ canTransitionTo | ✅ F5 miroirs | ✅ |
| Zod validation | ✅ FormRequest | ✅ F5 | ✅ |
| Audit trail | ✅ Observer | ✅ F3-T6 | ✅ |
| Idempotency | ✅ Backend | ✅ F2-T1 | ✅ |
| Tests isolation | — | ✅ F5-T3 | ✅ |

---

## Roadmap complète post-F6

### Sprint G1 (futur) — Groups/Multi-tenant branding
- Charte graphique par marque (Module 6)
- Moteur de thème dynamique (couleurs, logos)
- Sous-domaine par groupe

### Sprint G2 — Distribution / Channel Manager
- Booking.com, Expedia, Airbnb webhooks
- Sync availability bidirectionnelle
- Rate parity monitoring

### Sprint G3 — Marketing Automation
- Workflows "if...then..." (Module 38)
- Segments dynamiques
- Campagnes email/SMS

### Sprint G4 — Moteur d'exécution Workflow
- Exécution réelle des `WorkflowDefinition`
- Tables `workflow_executions` + `workflow_step_logs`
- UI de monitoring