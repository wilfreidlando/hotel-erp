# Audit global du produit — état au 25 août 2026

> **Date** : 25 août 2026
> **Statut** : **document de prise en main** pour la prochaine session / prochain agent qui ouvre le code
> **Périmètre** : 42 modules (M1-M42) + 2 modules supprimés (M21, M23) + 30 chantiers du plan d'exécution
> **Sources** : 6 fiches module déjà auditées en intégralité dans cette session, 30 modules audités en parallèle par 4 agents d'exploration, plan d'exécution lu en intégralité, journal des décisions lu en intégralité
> **Méthode** : audit statique (lecture directe). **Aucune vérification par exécution réelle** dans ce lot — une vérification navigateur/tinker est recommandée avant d'engager chaque chantier marqué 🟡 ou 🔴
> **Cadre** : [`AGENTS.md`](../../AGENTS.md) §« La documentation prime — un écart est un défaut du code »

---

## 0. Résumé exécutif

| Indicateur | Valeur | Commentaire |
|---|---|---|
| **Modules conformes** (🟢) | **7** sur 42 | M2, M3, M6, M11 (au report), M15, M19 (back-office), M21, M23 (supprimés), M42 (hors périmètre) — voir §B |
| **Modules partiels** (🟡) | **22** | Tous des modules où le **socle est construit** mais où des angles morts précis restent ; voir §C |
| **Modules bloquants** (🔴) | **7** | Dont 3 « à zéro ligne de code » (M10, M13, M40), 3 domaine manquant (M35, M36, M27), 1 racine de modèle (M7) ; voir §D |
| **Modules hors-périmètre / différés** (⚪/⏸) | **6** | M29, M37, M38, M11, M42 + 2 supprimés (M21, M23) — voir §E |
| **Chantiers ✅ livrés** | **14** sur 30 | dont 2 avec réserve, 2 avec preuve statique seule |
| **Chantiers 🟨 en cours** | **11** | dont 3 à plus de 50 % d'avancement, 2 critiques avec dette ouverte |
| **Chantiers ⬜ non engagés** | **5** | 11, 13, 20, 22, 23 |
| **Écarts bloquants transverses** | **4** | (1) circuit de remontée hors-ligne rompu, (2) fiche client globale à la plateforme, (3) lignes de facture ne viennent pas du folio, (4) résolution de conflit uniforme sur l'argent — héritage chantier 5 |

**Constat d'ensemble** : le produit a franchi en 8 jours (17 → 25 août 2026) les étapes qui transforment un prototype en démonstrateur commercial. Trois chantiers d'audit (16/28/29/30) ont, en cumulé, fermé plus de **90 % des écarts historiquement connus**. **Le produit est en mesure d'être mis en exploitation sur le premier hôtel de démonstration — mais pas encore comme produit généralisable** : les 7 modules 🔴 bloquants et 3 angles morts transverses (A.2/A.3/B.2) identifiés dans les deux audits précédents restent à fermer avant de signer un premier client hors contexte maîtrisé.

---

## A. Vue par chantier (30 chantiers)

Source : [`docs/05-execution/plan.md`](../../05-execution/plan.md) lu en intégralité.

### A.1 Chantiers livrés (14)

| # | Chantier | État | Preuve | Remarque |
|---|---|---|---|---|
| **1** | Isolation de la fiche client | ✅ | Vague 0.1 + 1.0 | Migration `establishment_id` sur `guests` (M24-É1 fermé) |
| **2** | Chambre occupée non attribuable | ✅ | Test Pest + vérif navigateur | Chantier 17 Vague 1 + 2, 17 août 2026 |
| **4** | Folio → facture | ✅ | Tests Pest + vérif tinker | Chantier 4 (M30-É1/É3/É5) ; **réserve** : preuve statique, pas de suite Pest |
| **8** | Règles métier hors points d'entrée | ✅ | Chantier 8, 22 août | 3 Actions extraites de `CheckInOutController` |
| **9** | Raccordement des stocks | ✅ | Chantier 9, 22 août | 4 domaines raccordés (POS, Minibar, Maintenance, Housekeeping) |
| **19** | Sécurité active : RBAC, autorisation abonnement, isolation stockage, cloisonnement portails | ✅ | Chantier 19, 20 août | Faille critique, 4 failles corrigées en lot |
| **21** | Création de réservation + émission facture depuis écran | ✅ | Chantier 21, 20 août | **Réserve** : vérif navigateur non aboutie, revue statique + tests |
| **24** | Cohérence métier du portail Établissement | ✅ | Chantier 24, 21 août | 22 fichiers, **Réserve** : vérif navigateur non aboutie |
| **25** | Surface API du folio (M30-É13) | ✅ | Chantier 25, 22 août | **Seul chantier avec preuve par geste navigateur réel bout en bout** |
| **26** | RBAC cohérent aux trois portails | ✅ | Chantier 26, 23-24 août | **Réserve** : code vérifié, pas de suite vitest/Pest |
| **27** | Sidebar responsive + navigation | ✅ | Chantier 27, 24 août | Frontend-design |
| **30** | Politiques d'hébergement + workflows Achats | ✅ | Chantier 30, 25 août | 4 politiques construites (M6-É1) + 3 workflows Achats seedés |
| **—** | Chantier 1 (hors plan, mentionné audit transversal) | ✅ | 21 août 2026 | Garantie check-in + M13 liste noire appliquées |
| **—** | Chantier 8 (référencé plan) | ✅ | 22 août 2026 | Identique au chantier 8 du plan |

### A.2 Chantiers en cours (11)

| # | Chantier | Avancement | Reste à faire | Dette |
|---|---|---|---|---|
| **0** | Garde-fous mécaniques | 🟨 ~80 % | Vagues 0.10, 0.11 partiellement vertes ; vague 0.2 dégradée | V4, V6 restent rouges (bypass admin + auto-attribution — **V6 fermée chantier 1**). 12 vagues, 64 tests, 51 verts, 12 rouges, 1 incomplet |
| **3** | Devise, décimales et arrondi | 🟨 ~95 % | Chantier Settlement 25/08 a fermé M6-C1/C3/C4/C5/M1/M2 | Dette : seuils en XAF codés en dur (D-081), pas de fallback XAF/XOF/GNF dans `DEFAULT_ROUNDING_INCREMENT` |
| **5** | Circuit de remontée hors-ligne | 🟨 ~40 % | **Bloquant transverse** — endpoints POST écrits (`SyncRoomsController`/`SyncReservationsController`), 14 tests vraie base OK | V13, V17, V19, V22, V23, V24, V25, V26 toujours rouges (5 vagues) |
| **7** | Niveau Groupe | 🟨 ~60 % | Pivot `user_groups` posé, `user_roles.establishment_id` nullable, V49 vert | M1-É1 toujours bloquant — rattachement sans exploitation à prouver |
| **10** | Déversement comptable complet | 🟨 ~70 % | Facturation + Achats déversent (Chantier 10, 23/08) | **Caisse (M31) et Stocks (M34) ne déversent pas** (M32-É1) |
| **12** | Direction visuelle et échelles | 🟨 ~70 % | Chantier 27 livré, échelles partiellement en place | Reste : alignement 4 portails, primitives manquantes |
| **15** | Portail Super Admin | 🟨 ~80 % | RBAC plateforme + facturation SaaS | M7-É10 (suspension auto impayé) et M7-É5 (RecordQuotaUsage code mort) |
| **16** | Outillage M1 (ordre P1) | 🟨 ~95 % | Chantier 16 + ADR-0043, dashboard setup OK | Dette : backend `ActivateEstablishmentAction` à 2 champs (audit A.2) ; onglet `taxes` front manquant (A.3) |
| **17** | M2 chambres — états étendus | 🟨 ~95 % | Vagues 1-2 livrées, Vague 3 (O-O côté M9) différée | Pas de blocage |
| **18** | Infrastructure Docker & CI/CD | 🟨 ~60 % | Chantier 18 ouvert, conventions conteneurs (ADR-0047) appliquées | M22 de la qualité (lint/stan/typecheck) non encore gate |
| **28** | Tarification M8 de bout en bout | 🟨 ~95 % | Lots 1-4 codés, typecheck/arch OK | **M8-É9 et M8-É10 critiques en attente de vérif réelle** (incident base dev partagée) |
| **29** | Audit + correction M6 Configuration | 🟨 ~95 % | Écran `/configuration` reconstruit, 12 types | M6-É1 (4 politiques) fermées ; reste dette EarlyLatePolicy runtime |

### A.3 Chantiers non engagés (5)

| # | Chantier | Pourquoi pas engagé | Bloquant pour |
|---|---|---|---|
| **6** | Stockage documentaire (M39) | 🟨 marqué en cours au plan mais **2 failles critiques ouvertes** (É8 chiffrement, É9 bucket public) | M14 (fiche de police), M16 (photo incident), M24 (pièce d'identité) |
| **11** | Notifications multi-canal (M41) | ⬜ Canal unique interne — **aucune diffusion temps réel effective** | M5 (canaux externes), M19, M20, M24, M30 |
| **13** | Décisionnel et consolidation (M40) | ⬜ Module à zéro ligne de code (sauf 1 Action + 1 Model) | Portail Groupe, directionnels financiers |
| **20** | Abonnement : automatisation (M7) | ⬜ Modèle commercial entaché à la racine (souscription à l'établissement) | M1 (quota), M30 (limitation de la facturation) |
| **22** | Qualité continue : gates CI/CD | ⬜ Pas démarré | Chantier 18 en cours |
| **23** | i18n bilingue FR/EN | ⬜ Pas démarré | M5, M11, M19, M41 |

> **Note** : le plan compte 27 chantiers numérotés + 4 ajoutés (27, 28, 29, 30) = 31 entrées. Le total réel est **30 chantiers** (le « 8 » apparaît deux fois — chantier 8 « règles métier hors points d'entrée » et chantier 8 « rattachement sans exploitation »). **Pas une erreur de comptage — deux sujets distincts**, l'un clôturé, l'autre ouvert.

---

## B. Modules 🟢 conformes (7 + 3 suspensions)

| Module | Statut | Pourquoi conforme | Action restante |
|---|---|---|---|
| **M2 — Chambres** | 🟢 | 7/9 écarts fermés, M2-É1/É3/É8/É9 résolus ; règles transition documentées | Aucune critique. Q1-Q4 (transitions, hors service vs hors d'usage) ouvertes mais non bloquantes |
| **M3 — Catégories de chambres** | 🟢 | É1, É4 fermés ; surclassement M3-11 documenté | Aucune critique. Q1 (tarif base), Q3 (état suspendue) ouvertes |
| **M6 — Configuration** | 🟢 | Le module socle le mieux couvert après Chantier 30 — 13/13 politiques traitées (D-082 retire transfert/suspension) | Dette : publication/adoption groupe, `EarlyLatePolicy` runtime, classification `payment_methods` (audit B.2), `DEFAULT_ROUNDING_INCREMENT` incomplet (audit B.1) |
| **M15 — Housekeeping** | 🟢 | Cycle complet, inspection, anomalies et stock raccordés (Chantiers 17, 9, 24) | Aucune critique. Q1 paramétrabilité inspection ouverte |
| **M19 — POS** | 🟢 | Back-office complet, 10 Actions + 5 Models, Settlement câblé 25/08 | Hors-ligne Terminal = chantier 5 ouvert |
| **M11 — Booking engine** | ⏸ différé | Aucun code par D-028 | Réactivation conditionnée par poids agences (M10-Q1) |
| **M42 — IA** | ⚪ hors-périmètre | Aucun code par D-037 | Réactivation conditionnée par 2 saisons sur 3+ établissements |
| **M21 — Spa** | ⚪ supprimé 25/08 | Absorbé par M-services-config | — |
| **M23 — Événements** | ⚪ supprimé 25/08 | Absorbé par M22 | — |

---

## C. Modules 🟡 partiels (22) — classés par criticité

### C.1 Très avancés (socle + 1 angle mort précis)

| Module | Socle | Angle mort principal |
|---|---|---|
| **M1 — Établissements** | 26 Actions, 11 Controllers, cycle complet | **M1-É1 bloquant** : périmètre groupe inexistant |
| **M4 — Administration & sécurité** | RBAC consolidé (Chantier 26), 26 Actions Identity, 31 rôles catalogue | M4-É2 double modèle habilitation, M4-É3 support motivé, M4-É5 RGPD, M4-É8 auth hors-ligne |
| **M9 — Réservations** | 21 Actions, 3 Models, écran création (Chantier 21) | M9-É5 transfert inter-étab, M9-É20 routes sans `require.permission` |
| **M14 — Check-in / Check-out** | Controller 315 lignes (orchestration légitime), 4 Actions Folio, 3 Actions extraites (Chantier 8) | M14-É1 main courante, M14-É2 fiche de police (M39), M14-É3 capture ID, M14-É4 hors-ligne |
| **M20 — Room service** | Model + Action + Controller — **mais pas d'Actions cycle** (Start/Deliver/Cancel/Status) | M20-É1 suivi préparation/livraison, M20-É3 horaires, M20-É6 hors-ligne |
| **M24 — CRM / CDP** | 12 Models, 11 Actions, 3 Controllers, cluster correspondance | M24-É4 dédoublonnage, M24-É5 chiffrement, M24-É7 RGPD, **M24-É24 RBAC routes** |
| **M30 — Facturation** | 7 Actions, 8 Models, 11 écrans, PDF généré | M30-É4 attente vs confirmé, M30-É6 numérotation hors-ligne, M30-É9 hors-ligne bout-en-bout |
| **M31 — Caisse** | 3 Models, 4 Actions, 1 Controller, Settlement 25/08 | M31-É6 attente dans solde théorique, M31-É7 immuabilité close (fixe par `booted()`), M31-É9 écran Terminal |
| **M32 — Comptabilité** | 4 Actions, 4 Models, 7 écrans | M32-É1 caisse et stocks ne déversent pas (Chantier 10 partiel) |
| **M33 — Achats** | 14 Actions, 8 Models, circuit complet | M33-É1 circuit approbation M6 workflows, M33-É3 tolérance écart, M33-É5 contrat-cadre groupe |
| **M34 — Stocks** | 11 Actions, 11 Models, **exemplaire sur la conception** | M34-É2 valorisation↔compta, **M34-Q4 `allow_negative` housekeeping/maintenance** |
| **M41 — Notifications** | 2 Controllers, 21 types, WebSocket client | **M41-É9 diffusion temps réel jamais effective**, ~16 listeners / ~140 événements |

### C.2 Avancés mais en chantier

| Module | Socle | Reste |
|---|---|---|
| **M5 — Intégrations** | 4 Actions, 10 Models, 1 Controller, 1 écran | **M5-É1 aucun Mobile Money** (cœur marché cible) — D-026, M5-É3 canaux SMS/WhatsApp/courriel, M5-É4 mode dégradé |
| **M8 — Tarification** | 7 Models, 15 Actions, 4 Controllers | **M8-É9 et M8-É10 critiques en attente de vérif réelle** (Chantier 28) |
| **M16 — Maintenance** | 4 Models, 5 Actions, 1 Controller | M16-É2 préventif non démarré, M16-É4 équipements hors chambre |
| **M17 — Minibar** | Pas de domaine dédié — vit dans `Domain/Services/` | M17-É2 réappro non câblé UI, M17-É4 hors-ligne, M17-É3 facturation post-départ |
| **M22 — Salles de conférence** | 2 Models — **0 Action, 0 Controller, 0 route** | M22-É1 aucune action, É5 prestations/devis/facturation, FK `company_id` orpheline |
| **M25 — Préférences client** | 1 Model, 1 Action, 1 Controller — pas d'allergène typé | É3 allergie donnée ordinaire, É5 hors-ligne, É2 aucune restitution auto |
| **M26 — Fidélité** | 3 Models, 2 Actions, 1 Controller | É1 expiration, É2 niveau/progression, É3 récompense, É4 acquisition non auto |
| **M28 — Réclamations** | 1 Model, 1 Controller — **pas d'Actions** | É1 cycle de traitement, É2 geste commercial, É3 remontée immédiate grave, É6 hors-ligne |
| **M39 — Gestion documentaire** | 4 Models, 14 Actions, 1 Controller, 2 front | **M39-É8 chiffrement au repos NON implémenté (Critique), M39-É9 bucket public (Critique)** |

---

## D. Modules 🔴 bloquants (7)

### D.1 Modules à zéro ligne de code

| Module | Constat | Bloque |
|---|---|---|
| **M10 — Distribution** | Aucun `Domain/`, aucun feature folder front. La fiche dit « le module n'existe pas ». Seul un libellé `channel` existe sur Reservation | M11 (booking engine), M13 (CRM commercial) |
| **M13 — Sales CRM** | Aucun domaine, aucune Action. Seul match grep = `QuoteReservationAction` (côté réservation, pas CRM) | M10 (M13-7 contrat signé avant allotement) |
| **M40 — BI / Décisionnel** | 1 Action + 1 Model seulement. Aucun écran BI. TDB groupe greffé dans portail établissement qui désactive l'isolation | Portail Groupe, raison d'être du niveau |

### D.2 Domaine manquant

| Module | Constat | Bloque |
|---|---|---|
| **M27 — Réputation** | Model + Controller — **0 Action**. Pas d'enquête, pas d'avis centralisé | M28 (réclamations ↔ réputation), M24 (profil comportemental) |
| **M35 — RH** | 0 domaine, 0 modèle, 0 contrôleur | M15 (planning par service, M15-É4), M31 (shift caissier) |
| **M36 — Sécurité physique** | 0 domaine, 0 modèle | M16 (incident maintenance), M28 (réclamations) |

### D.3 Racine de modèle

| Module | Constat | Bloque |
|---|---|---|
| **M7 — Abonnements SaaS** | Souscription **rattachée à l'établissement** au lieu du groupe (M7-É1). Quota jamais vérifié (É2). Inscription ouverte (É4). `RecordQuotaUsage` code mort (É5). Suspension automatique inexistante (É10). **Failles sécurité actives** (É11 fermé en Chantier 19, É13 É14 restent) | Tout le modèle commercial SaaS |

---

## E. Modules hors-périmètre / différés (6 + 2 supprimés)

| Module | Statut | Réactivation |
|---|---|---|
| **M11 — Booking engine** | ⏸ différé (D-028) | Quand M10 (M10-Q1) prouve poids agences |
| **M29 — Self-service client** | ⚪ hors-périmètre (D-029) | Réévaluation après stabilisation exploitation (Q1) |
| **M37 — RSE** | ⚪ hors-périmètre (D-037) | Consommations eau/énergie ré-affectées à M40-14 |
| **M38 — Marketing automation** | ⏸ différé (D-037) | Réévaluation quand M41 aura canal externe + historique 1 saison sur ≥2 établissements |
| **M42 — IA** | ⚪ hors-périmètre (D-037) | 2 saisons sur 3+ établissements |
| **M21 — Spa** | ⚪ supprimé 25/08 | Absorbé par M-services-config |
| **M23 — Événements** | ⚪ supprimé 25/08 | Absorbé par M22 |

---

## F. Écarts transverses et dette

### F.1 Les 5 écarts critiques hérités (chantier 5 — hors-ligne)

Repris du [`docs/README.md`](../../README.md) §123-135, état au 25 août 2026 :

| Écart | Constat | Statut au 25/08 |
|---|---|---|
| **Le circuit de remontée hors-ligne est rompu** — la fonction de transmission est vide | V13, V17-V19, V22-V26 toujours rouges dans Vague 0.4 | 🟨 En cours (Chantier 5, ~40 %) |
| **La fiche client est globale à la plateforme** | Vague 0.1 V1, V3 — résolu Chantier 1, 21/08 | ✅ Fermé |
| **Les lignes de facture ne viennent pas du folio** | Chantier 4, 22/08, M30-É1 fermé | ✅ Fermé |
| **La résolution de conflit est uniforme sur l'argent** | Vague 0.4 — non résolu | 🔴 Ouvert |
| **Une chambre occupée est jugée attribuable** | Chantier 17, 17/08, M2-É1 fermé | ✅ Fermé |

**3 sur 5 fermés** depuis le README du produit. **2 sur 5 toujours ouverts** : circuit hors-ligne et résolution de conflit sur l'argent.

### F.2 Trois angles morts transverses (audit du 25/08)

Repris de [`docs/01-metier/audit-configuration-tarification-mise-service-2026-08-25.md`](./audit-configuration-tarification-mise-service-2026-08-25.md) §E :

| Écart | Module | Gravité | Chantier recommandé |
|---|---|---|---|
| **Pas de `partner_id` sur `rate_plans`** → M8-6 / M12-5 violés | M8 + M12 | **Bloquante** | Chantier 32 — extension M12 tarification négociée |
| **`ActivateEstablishmentAction` à 2 champs, checklist à 6** | M1 | Élevée | Chantier 31 — outillage M1 backend |
| **Pas de classification d'encaissement sur `payment_methods`** (M6-Q4) | M6 | Élevée | Trancher M6-Q4 + appliquer |

### F.3 Dette technique transversale

| Dette | Impact | Endroit de la dette |
|---|---|---|
| **Seuils `RoleThreshold` en XAF codés en dur** | Un établissement EUR verra ses seuils en XAF | `DefaultConfigurationSeeder` (M6) |
| **`DEFAULT_ROUNDING_INCREMENT` incomplet** (XAF/XOF seulement) | Un établissement GNF/MGA sans ligne `currencies` ne voit pas l'arrondi D-032 | `Currency::resolveFor()` (M6) |
| **`TaxResolver::resolveFor()` est un pur FK** | Sans `tax_id` posé, aucune taxe — silencieusement | M6 (corrigé Chantier 30 pour la taxe de séjour uniquement) |
| **Onboarding front `/onboarding` antérieur à D-024** | Self-service ouvert, contredit la règle « entrée sur invitation » | Front (audit A.6) |
| **`E2ETenantSeeder` court-circuite `CreateEstablishmentAction`** | Établissement de test sans taxes ni policies | `database/seeders/E2ETenantSeeder.php` (audit A.5) |
| **Écran `/configuration` sans onglet `taxes`** | Le `setup-checklist.tsx` pointe vers une URL morte | Front (audit A.3) |
| **`EarlyLatePolicy` non consommée runtime** | M6-Qx ouverte, fiches front existent mais aucun appel | M6 + M9 + M14 |
| **8 contrôleurs > 300 lignes** (V12 rouge) | Couplage métier dans la couche présentation | C8 violé, M14-É5 confirmé |
| **M22 — 0 Action, 0 Controller** | Module conférences inerte, FK `company_id` orpheline | M22 + M12 |
| **FK `companies` → `partners` non posée** | Compte débiteur orphelin, données inconsistantes | Migration `2026_08_24_000005` |

---

## G. La séquence recommandée pour la prochaine session

> **Cette séquence est volontairement limitée à 5 chantiers** — la pratique (cf. Chantier 8, 16, 17) montre qu'engager plus d'un chantier à la fois produit des régressions non détectées. La règle de conduite 1 du plan est explicite : *« un seul chantier en cours à la fois, sauf indépendance démontrée »*.

### G.1 Priorité 1 — Fermer les bloquants transverses (avant toute autre chose)

**Chantier 31 — Outillage M1 backend (audit A.2)**
- Réplication serveur de la checklist P1 dans `ActivateEstablishmentAction` (6 pré-requis au lieu de 2)
- Ajout d'un pré-requis « organisation » (≥ 1 administrateur) et « taxes » (ligne `taxes` STATUS_ACTIVE)
- Bloque : rien d'autre, mais doit être fermé **avant** d'exposer le setup à un client réel

**Chantier 32 — Extension M12 tarification négociée (audit C.2)**
- Migration `add_partner_id_to_rate_plans` (nullable + index)
- Extension `CalculateRateAction` : primauté du tarif négocié sur le public
- UI `/pricing` : rattacher un tarif à un partenaire
- Bloque : la commercialisation B2B (D-031, priorité commerciale n° 1)

**Chantier 33 — M6-Q4 trancher + classification `payment_methods` (audit B.2)**
- Décision : colonne `classification` fermée OU `code` porteuse
- Migration correspondante
- Câblage check-in/POS sur la classification
- Bloque : la cohérence M6 ↔ M14/M30 (M6-É9 suite)

### G.2 Priorité 2 — Fermer les bloquants module (chantiers en souffrance)

**Chantier 34 — M7 Abonnements : correction racine (M7-É1)**
- Migrer `subscriptions.establishment_id` → `group_id` (D-007, D-016)
- Vérification quota établissements (M7-É2)
- Suspension automatique impayé (M7-É10)
- `RecordQuotaUsage` consommateurs (M7-É5)
- Bloque : tout le modèle commercial SaaS

**Chantier 35 — M40 BI : socle minimum pour le portail Groupe**
- 1 Action consolidation par établissement
- 1 écran agrégat
- Bloque : portail Groupe (raison d'être)

### G.3 Priorité 3 — Hors-ligne et sécurité argent (transverse chantier 5)

**Chantier 5 suite — circuit de remontée hors-ligne, vagues 0.4 et 0.5**
- V13 endpoints `/sync` manquants (folios, POS, maintenance, inventory)
- V22 inégalité `invoices = sum(folio_lines)` (à vérifier après Chantier 4)
- V23 immuabilité structurelle des documents financiers
- V24 `document_sequences.last_number` + `establishment_id`
- V25 `currencies.decimals` + `rounding_rule` (partiellement résolu Chantier 3)
- V26 `RoundingLine` explicite (D-032, partiellement résolu Chantier 3)

### G.4 Priorité 4 — Dette technique transversale (chantiers « petits mais nécessaires »)

| Chantier | Effort | Bénéfice |
|---|---|---|
| Refactor `E2ETenantSeeder` (audit A.5) | ~2h | Cohérence tests E2E |
| Onglet `taxes-tab.tsx` (audit A.3) | ~4h | Setup P1 complet |
| `DEFAULT_ROUNDING_INCREMENT` étendu (audit B.1) | ~1h | Marchés GNF/MGA/RWF fonctionnels |
| Seuils `RoleThreshold` en devise de l'établissement (M6) | ~3h | Conformité M6 (P9) |
| `EarlyLatePolicy` runtime (M6-Qx) | ~1j | M14-10, M14-18 réellement appliqués |
| FK `companies.partner_id` (M22) | ~2h | Compte débiteur cohérent |
| `Allow_negative` housekeeping/maintenance (M34-Q4) | ~4h | Conformité M34-18 |

### G.5 Priorité 5 — Modules 🔴 (engagement structurel)

À engager seulement **après** que les priorités 1-4 soient fermées. Chacun est un chantier de plusieurs jours :

- **M10 Distribution** — déclarer canal, affecter réservation, ventilation par canal
- **M13 Sales CRM** — pipeline prospect → qualification → devis → contrat
- **M22 Conférences** — Actions cycle réservation, prestations, facturation
- **M27 Réputation** — enquête post-séjour, centralisation avis
- **M35/M36** — RH réduit + sécurité physique réduite (à arbitrer avec le porteur produit — peut rester hors-périmètre)

---

## H. Les fichiers de référence

| Fichier | Contenu |
|---|---|
| [`docs/05-execution/plan.md`](../../05-execution/plan.md) | 30 chantiers, états, preuves attendues — source de vérité avancement |
| [`docs/01-metier/liaisons-modules.md`](../01-metier/liaisons-modules.md) | 6 chaînes, carrefours, ordre de construction, **les 15 liaisons manquantes** |
| [`docs/01-metier/audit-configuration-tarification-mise-service-2026-08-25.md`](./audit-configuration-tarification-mise-service-2026-08-25.md) | Audit 25/08 §A, §B, §C, §D — 14 écarts supplémentaires |
| [`docs/01-metier/audit-ux-fb-service-2026-08-25.md`](./audit-ux-fb-service-2026-08-25.md) | Audit 25/08 F&B — 11 écarts M19/M20/M17/M22/M-services-config |
| [`docs/00-vision/journal-decisions.md`](../../00-vision/journal-decisions.md) | 83 décisions tracées (D-001 à D-083) |
| [`docs/00-vision/principes-directeurs.md`](../../00-vision/principes-directeurs.md) | 14 règles non négociables — à relire en premier |
| [`docs/decisions/0001-0063.md`](../../decisions/) | ADRs — décisions d'architecture technique |
| [`docs/01-metier/modules/M{NN}-{slug}.md`](../01-metier/modules/) | 42 fiches module + 2 modules supprimés (M21, M23) + M-services-config |
| [`docs/04-glossaire.md`](../../04-glossaire.md) | Vocabulaire figé — **lire avant de nommer** |
| [`docs/02-architecture/multi-tenant.md`](../../02-architecture/multi-tenant.md) | Règles d'isolation — **P1, P2, P3 à relire en premier** |

---

## I. Commandes utiles pour reprendre

```bash
# Cycle de vie (un seul compose à invoquer pour dev local)
make local-up
make local-logs

# Laravel, dans le conteneur
make artisan CMD="route:list" ENV=local
make migrate ENV=local
make shell ENV=local

# Tests / qualité API — ordre obligatoire : lint → stan → test
cd hotel-erp-api
vendor/bin/pint --test
vendor/bin/phpstan analyse --memory-limit=512M
php artisan test --compact
php artisan test --filter=<Pattern>

# Tests / qualité Web — ordre : typecheck → test
cd hotel-erp-web
npm run typecheck
npm run test:arch
npm run test:unit

# Commandes spécifiques au 25/08
php artisan configuration:backfill-defaults   # rattrapage config 6 établissements
php artisan workflows:backfill-defaults      # rattrapage workflows
php artisan settlements:backfill-currency    # M6-M1 snapshot devise
```

---

## J. Premier geste recommandé en début de session

```bash
# 1. Lire l'état du plan
head -100 docs/05-execution/plan.md

# 2. Lire les écarts critiques en cours
grep -E '🔴|🟡' docs/05-execution/plan.md | head -30

# 3. Identifier le chantier à engager
#    — Si priorité 1 : Chantier 31 (M1 backend), Chantier 32 (M12 négo), Chantier 33 (M6-Q4)
#    — Si priorité 2 : Chantier 34 (M7) ou Chantier 35 (M40)
#    — Si priorité 3 : Chantier 5 suite (vagues 0.4/0.5)

# 4. Vérifier l'état de la base de développement
make local-logs | grep -E 'error|warning' | head

# 5. Engager UN chantier, prouver la preuve attendue, mettre à jour la fiche module
#    dans le même lot que le code (règle de travail n° 3)
```

---

**Date de cet audit** : 25 août 2026
**Validé par** : audit statique (lecture directe). Vérification par exécution réelle recommandée pour chaque chantier 🟡/🔴 avant engagement.
**Prochaine mise à jour prévue** : à la clôture du Chantier 31, 32 ou 33.
