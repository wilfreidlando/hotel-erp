# Sprint E1 — Production readiness

> **Phase** : E (Production)
> **Effort** : 10 jours-homme
> **Dépendances** : A ✅, B ✅, C ✅, D ✅
> **Status** : ⬜ Pending

## Objectif

Préparer le produit pour le déploiement en production : load tests, security audit, documentation utilisateur, pilote.

À l'issue : le produit passe les 15 critères de l'ADR-0030 section "Critères production-ready".

## Tâches

### E1.1 — Load tests k6 (3 h)

Scénarios :
- 100 terminaux × 50 rooms × 2000 réservations actives
- Vérifier p95 < 200 ms sur `/rooms-rack`, `/reservations`, `/quote`
- Vérifier que le sync PowerSync tient 100 req/s
- Vérifier que la queue Horizon tient 1000 jobs/s

Fichier : `tests/load/k6-suite.js`. CI : exécution mensuelle + avant chaque release.

### E1.2 — Security audit externe (2 j)

Engager un cabinet externe pour :
- Audit de code (top 10 OWASP)
- Penetration testing
- Review de la configuration Docker
- Review des policies RBAC

Documenter les findings dans `docs/security/audit-2026-XX.md`.

### E1.3 — Documentation utilisateur (2 j)

- Guide de démarrage rapide
- Manuel réception
- Manuel housekeeping
- Manuel manager
- Manuel comptable
- Manuel revenue manager
- FAQ

Hébergés sur un wiki interne (Notion/Confluence).

### E1.4 — Formation pilote (1 j)

- 1 hôtel pilote (10 chambres, 1 terminal)
- Formation des équipes sur site
- 2 semaines de bêta-test
- Feedback → corrections

### E1.5 — Documentation technique finale (1 j)

- `docs/DEPLOYMENT.md` : procédure de déploiement
- `docs/RUNBOOK.md` : opérations courantes (reset DB, restore backup, etc.)
- `docs/INCIDENT-RESPONSE.md` : procédures en cas d'incident

### E1.6 — Release checklist (0.5 j)

- ✅ Tous les critères ADR-0030 satisfaits
- ✅ Tous les findings HOTFIX-CHECKLIST fermés
- ✅ Couverture tests ≥ 80 %
- ✅ 0 régression
- ✅ Documentation utilisateur complète
- ✅ Audit sécurité externe clos
- ✅ Pilote validé
- ✅ Release notes publiées

## Critère d'acceptation

- ✅ Load tests passent les seuils (p95 < 200 ms)
- ✅ Security audit externe signé
- ✅ Documentation utilisateur complète
- ✅ Hôtel pilote validé sur 2 semaines
- ✅ Runbook + deployment docs
- ✅ Release notes v1.0.0 publiées

**PRODUIT PRODUCTION-READY.** 🎉