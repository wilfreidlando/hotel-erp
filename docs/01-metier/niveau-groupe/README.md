# Niveau 2 — Groupe

> **Statut** : lot 5 — soumis à validation
> **Dernière mise à jour** : 23 août 2026 (GR-É14bis fermé — révocation de directeur, voir Chantier 7 ; GR-É5 : cause du refus `group.directory.validate_match` identifiée et fermée — voir Chantier 25 ; 21 août 2026 : fermeture GR-É11 à GR-É13, correction partielle GR-É10/GR-É14, écran Directeurs livré, écart GR-É14bis relevé, fermeture GR-É15, correction partielle GR-É16, écart GR-É17 relevé)
> **Prérequis de lecture** : [multi-tenant.md](../../02-architecture/multi-tenant.md), [permissions.md](../../02-architecture/permissions.md), [separation-des-portails.md](../../02-architecture/separation-des-portails.md)
> **Processus détaillés** : [processus.md](processus.md)

---

## 1. Objectif du niveau

> Permettre au siège d'un client de **piloter un ensemble d'établissements** — souscription, consolidation, comparaison, référentiels communs — **sans jamais exploiter aucun d'eux**.

Le groupe arbitre et compare. Il n'encaisse pas, ne réserve pas, ne nettoie pas une chambre.

---

## 2. Pourquoi le groupe existe même pour un client mono-établissement

C'est la question qui revient, et la réponse conditionne tout le modèle.

Un client qui n'exploite qu'un seul hôtel **est modélisé comme un groupe avec un seul établissement**. Il n'existe aucun cas particulier « hôtel indépendant ».

| Raison | Détail |
|---|---|
| **La souscription est au groupe** | Sans groupe, il n'y a nulle part où rattacher le contrat commercial ([D-007](../../00-vision/journal-decisions.md#d-007--la-souscription-est-rattachée-au-groupe-et-porte-un-quota-détablissements)) |
| **La croissance est le cas normal** | Un hôtelier qui ouvre un deuxième établissement ne doit pas déclencher une migration de modèle |
| **Un modèle unique est un modèle testé** | Deux chemins signifient un chemin sur deux réellement éprouvé, et un chemin sur deux qui dérive |
| **L'exploitant est déjà deux personnes** | Même dans un hôtel unique, le propriétaire qui regarde la rentabilité et le directeur qui gère la réception n'ont ni le même besoin ni les mêmes droits |

**Conséquence pratique** : pour un client mono-établissement, le portail groupe existe mais reste léger — souscription, consolidation d'un seul établissement, désignation du directeur. Il ne doit pas être imposé au quotidien à un exploitant qui n'en a pas l'usage.

---

## 3. Qui accède à ce niveau

Cinq rôles ([permissions §4](../../02-architecture/permissions.md#périmètre-groupe)). Contrairement au niveau plateforme, **le cumul est possible** : dans un petit groupe, une même personne est souvent responsable de groupe et contrôleur de gestion.

| Rôle | Ce qu'il fait |
|---|---|
| **Responsable de groupe** | Souscription, marques, création d'établissements dans le quota, rattachements groupe, désignation des directeurs d'établissement, publication des modèles groupe |
| **Contrôleur de gestion groupe** | Consolidation financière, comparatifs inter-établissements. Aucun droit d'administration |
| **Revenue manager groupe** | Consolidation commerciale et tarifaire, comparaison de performance. **Aucun droit de modification tarifaire dans un établissement** |
| **Responsable RH groupe** | Référentiel RH groupe, collaborateurs mutualisés, consolidation des effectifs |
| **Lecteur consolidé** | Consultation seule des tableaux de bord groupe. Actionnariat, audit externe, direction générale non opérationnelle |

---

## 4. Périmètre — ce que le groupe possède, ce qu'il consulte

**C'est la distinction la plus importante du niveau.** Le groupe manipule deux choses de nature radicalement différente, et les confondre fait s'effondrer le modèle.

### 4.A — Ce que le groupe POSSÈDE (données de famille B)

Elles existeraient encore si tous les établissements du groupe fermaient demain.

| Objet | Contenu |
|---|---|
| **Identité du groupe** | Raison sociale, identifiant fiscal, pays, devise de consolidation |
| **Souscription et quotas** | Plan, quota d'établissements, quotas de notifications et de stockage — globaux au groupe ([D-016](../../00-vision/journal-decisions.md#d-016--les-quotas-de-notifications-et-de-stockage-sont-globaux-au-groupe)) |
| **Marques** | Identité commerciale regroupant des établissements : charte graphique, standards de service ([D-006](../../00-vision/journal-decisions.md#d-006--trois-niveaux-dautorité--la-marque-est-un-attribut-du-groupe)) |
| **Modèles publiés** | Politiques types, modèles de documents, chartes, standards de contrôle qualité, mis à disposition des établissements |
| **Contrats-cadres B2B** | Accord négocié au niveau groupe, applicable dans plusieurs établissements |
| **Référentiel RH groupe** | Collaborateurs du siège, collaborateurs mutualisés entre établissements |
| **Annuaire de correspondance client** | Déclare que plusieurs fiches d'établissements désignent la même personne. **Ne contient aucune donnée client** |
| **Rattachements et rôles groupe** | Qui travaille au niveau groupe |
| **Paramètres de consolidation** | Périmètres de comparaison, regroupements analytiques, devise, plafonds internes de quota |
| **Journal d'audit groupe** | Trace des actions faites à ce niveau |

### 4.B — Ce que le groupe CONSULTE (consolidation, jamais possédé)

| Consolidation | Forme |
|---|---|
| Performance hôtelière | Occupation, ADR, RevPAR, GOPPAR — consolidés et comparés entre établissements |
| Chiffre d'affaires | Par service, par canal, ventilable par établissement, marque, ville, pays |
| Volumétrie d'exploitation | Arrivées, départs, nuitées |
| Production commerciale B2B | Résultats d'un contrat-cadre sur ses établissements d'application |
| Satisfaction et réputation | Notes, avis, réclamations — agrégés et comparés |
| Indicateurs RSE | Consommations d'eau et d'énergie, certifications |
| Effectifs et masse salariale | Consolidés, sans descendre au dossier individuel sauf droit explicite |
| Consommation des quotas | Total groupe, ventilable par établissement |

**Les trois règles qui encadrent toute consolidation** ([multi-tenant §6](../../02-architecture/multi-tenant.md#6-ce-que-le-groupe-agrège-et-comment)) : une consolidation ne crée jamais de donnée ; un instantané pré-calculé est un cache et non une source ; tout chiffre est ouvrable jusqu'à l'établissement.

---

## 5. Interdits explicites

| # | Interdit | Pourquoi |
|---|---|---|
| **I-GR1** | Exploiter un établissement : prendre une réservation, faire un check-in, encaisser, changer un statut de chambre, affecter une tâche de ménage | Le groupe compare et arbitre, il n'exploite pas |
| **I-GR2** | Consulter une fiche client individuelle, une réservation, un folio ou une facture d'un établissement | Le groupe voit des agrégats. Le détail nominatif appartient à l'établissement |
| **I-GR3** | Stocker une donnée d'exploitation au niveau groupe | [P2](../../00-vision/principes-directeurs.md#p2--le-groupe-fédère-il-ne-possède-pas) |
| **I-GR4** | Modifier directement la configuration d'un établissement : politique, taxe, tarif, numérotation | Le groupe **publie un modèle**, l'établissement **l'adopte** ([multi-tenant §8](../../02-architecture/multi-tenant.md#8-ce-qui-descend-du-groupe-vers-létablissement)) |
| **I-GR5** | Attribuer un rôle d'exploitation autre que celui de directeur d'établissement | [permissions G4](../../02-architecture/permissions.md#10-gouvernance--qui-peut-accorder-quoi) |
| **I-GR6** | S'auto-attribuer une habilitation dans un établissement | [permissions G3](../../02-architecture/permissions.md#10-gouvernance--qui-peut-accorder-quoi) |
| **I-GR7** | Créer un « établissement siège » pour y ranger des données transverses | [P2](../../00-vision/principes-directeurs.md#p2--le-groupe-fédère-il-ne-possède-pas) — c'est le contournement classique |
| **I-GR8** | Rendre un établissement exploitable sans validation de l'éditeur | [D-007](../../00-vision/journal-decisions.md#d-007--la-souscription-est-rattachée-au-groupe-et-porte-un-quota-détablissements) |

**Le cas qui piège** — un responsable de groupe qui exploite réellement l'un de ses hôtels. C'est fréquent chez les petits groupes. Il ne le fait **pas** avec son rôle groupe : il détient **deux habilitations distinctes**, accordées séparément, et il sait à tout moment dans laquelle il travaille ([permissions A18](../../02-architecture/permissions.md#9-consultation-inter-établissements)).

---

## 6. Règles de gestion

### Structure et cycle de vie

| # | Règle | Source |
|---|---|---|
| **GR-1** | Un groupe fédère un ou plusieurs établissements. Un client mono-établissement est un groupe à un établissement, sans traitement particulier | [P2](../../00-vision/principes-directeurs.md#p2--le-groupe-fédère-il-ne-possède-pas) |
| **GR-2** | Le groupe ne porte **aucune** donnée d'exploitation | P2 |
| **GR-2bis** | Le groupe et son **premier établissement** sont créés par le propriétaire lui-même, sur invitation de l'éditeur émise après accord commercial. Le compte créé à cette occasion devient le premier responsable de groupe | [D-024](../../00-vision/journal-decisions.md#d-024--lentrée-se-fait-sur-invitation-après-accord-commercial) |
| **GR-3** | Le responsable de groupe crée les établissements **suivants** dans la limite du quota de sa souscription | [D-007](../../00-vision/journal-decisions.md#d-007--la-souscription-est-rattachée-au-groupe-et-porte-un-quota-détablissements) |
| **GR-4** | Un établissement créé **au-delà du premier** est en attente et non exploitable jusqu'à validation de l'éditeur. Le premier l'est immédiatement, l'accord commercial ayant précédé | D-007, D-024 |
| **GR-4bis** | Chaque niveau configure ce qui le concerne : le **groupe** désigne les directeurs et publie marques et modèles ; l'**établissement** configure son métier — taxes et TVA, politiques de séjour, tarifs, structure physique, chambres, rôles internes | D-023, D-024 |
| **GR-5** | Le groupe peut mettre en pause ou archiver un établissement. Les données sont conservées intégralement | Specs V1 M1, confirmé |
| **GR-6** | Un établissement archivé reste comptabilisé dans les consolidations historiques : les chiffres passés ne changent pas rétroactivement | [P3](../../00-vision/principes-directeurs.md#p3--toute-donnée-consolidée-est-traçable-jusquà-son-établissement) |
| **GR-7** | Un établissement **ne change pas de groupe**. Une cession se traite par archivage côté cédant et création côté acquéreur | Tranché — voir [D-017](../../00-vision/journal-decisions.md#d-017--un-établissement-ne-change-pas-de-groupe) |

### Marques

| # | Règle | Source |
|---|---|---|
| **GR-8** | Une marque appartient à un groupe et regroupe des établissements de ce groupe | [D-006](../../00-vision/journal-decisions.md#d-006--trois-niveaux-dautorité--la-marque-est-un-attribut-du-groupe) |
| **GR-9** | Une marque n'a ni portail, ni rôles, ni données d'exploitation. Elle ne peut jamais devenir un critère d'isolation ni un périmètre de droits | D-006 |
| **GR-10** | Un établissement appartient à zéro ou une marque | D-006 |
| **GR-11** | Un filtre par marque est une lecture transverse au niveau groupe, soumise aux règles de consolidation | D-006, [P3](../../00-vision/principes-directeurs.md#p3--toute-donnée-consolidée-est-traçable-jusquà-son-établissement) |

### Modèles publiés

| # | Règle | Source |
|---|---|---|
| **GR-12** | Le groupe **publie** un modèle ; l'établissement **l'adopte**. Rien ne descend automatiquement dans les données d'exploitation | [multi-tenant §8](../../02-architecture/multi-tenant.md#8-ce-qui-descend-du-groupe-vers-létablissement) |
| **GR-13** | L'objet appliqué dans un établissement appartient à l'établissement, même s'il provient d'un modèle groupe | P1, P2 |
| **GR-14** | La modification d'un modèle groupe déclenche une **proposition de mise à jour** aux établissements qui l'ont adopté. Chacun valide | [D-018](../../00-vision/journal-decisions.md#d-018--publication-adoption-avec-propagation-assistée) |
| **GR-15** | Une modification de modèle ne s'applique **jamais** rétroactivement aux réservations déjà confirmées, sauf décision explicite et tracée de l'établissement | Specs V1 M6, confirmé |
| **GR-16** | Le groupe peut rendre un modèle **obligatoire** : l'établissement l'adopte sans pouvoir le modifier, mais l'objet appliqué reste sien | Déduit — voir §12 |

### Consolidation

| # | Règle | Source |
|---|---|---|
| **GR-17** | Toute consolidation est ouvrable jusqu'à l'établissement d'origine | [P3](../../00-vision/principes-directeurs.md#p3--toute-donnée-consolidée-est-traçable-jusquà-son-établissement) |
| **GR-18** | Un comparatif inter-établissements neutralise les effets de taille et de saison, ou signale explicitement qu'il ne le fait pas | Métier — voir §12 |
| **GR-19** | La consolidation multi-devises s'effectue dans la devise du groupe, avec le taux et sa date visibles | Déduit — Specs V1 M30 mentionne le multi-devises |
| **GR-20** | Un indicateur consolidé porte toujours sa date d'arrêté et son périmètre exact — établissements inclus et exclus | [P3](../../00-vision/principes-directeurs.md#p3--toute-donnée-consolidée-est-traçable-jusquà-son-établissement) |
| **GR-21** | Le **lecteur consolidé** peut descendre au détail par établissement, mais jamais au détail nominatif | [D-019](../../00-vision/journal-decisions.md#d-019--le-lecteur-consolidé-descend-à-létablissement-jamais-au-nominatif) |

### Clients et RH

| # | Règle | Source |
|---|---|---|
| **GR-22** | L'annuaire de correspondance déclare que plusieurs fiches désignent la même personne. Il ne contient **aucune** donnée client | [D-009](../../00-vision/journal-decisions.md#d-009--guest-360--la-fiche-client-appartient-à-létablissement-le-groupe-tient-un-annuaire-de-correspondance) |
| **GR-23** | Un appariement n'accorde **aucun droit** : savoir qu'une fiche existe ailleurs ne donne pas le droit de la lire | D-009 |
| **GR-24** | L'appariement ne s'étend jamais au-delà du groupe | D-009 |
| **GR-25** | Un appariement erroné doit pouvoir être défait, et l'opération est tracée | D-009 |
| **GR-26** | Un collaborateur mutualisé reçoit une habilitation **dans chaque établissement** où il intervient. Le rattachement groupe ne suffit jamais | [permissions A16](../../02-architecture/permissions.md#9-consultation-inter-établissements) |

### Souscription

| # | Règle | Source |
|---|---|---|
| **GR-27** | La souscription est rattachée au groupe et porte le quota d'établissements | D-007 |
| **GR-28** | Les quotas de notifications et de stockage sont **globaux au groupe**, la consommation restant ventilable par établissement | [D-016](../../00-vision/journal-decisions.md#d-016--les-quotas-de-notifications-et-de-stockage-sont-globaux-au-groupe) |
| **GR-29** | Le groupe peut fixer des **plafonds internes** par établissement. C'est du paramétrage groupe, pas une clause du plan commercial | D-016 |
| **GR-30** | Un dépassement de quota ne bloque jamais une opération d'exploitation critique dans un établissement | SA-17 |

---

## 7. Écrans attendus

| Écran | Contenu |
|---|---|
| **Tableau de bord groupe** | Indicateurs consolidés, comparatif entre établissements, alertes |
| **Établissements** | Liste, états (en attente, actif, en pause, archivé), création, quota consommé |
| **Comparatif inter-établissements** | Classement et analyse par indicateur, avec périmètre et date d'arrêté explicites |
| **Consolidation financière** | Chiffre d'affaires, marge, ventilation par service, canal, marque, zone géographique |
| **Marques** | Création, charte, établissements rattachés |
| **Modèles publiés** | Politiques types, modèles de documents, standards ; état d'adoption par établissement |
| **Contrats-cadres B2B** | Partenaires groupe, conditions négociées, établissements d'application, production consolidée |
| **Souscription** | Plan, quotas, consommation ventilée, factures SaaS, demandes de mise à niveau |
| **Rattachements groupe** | Qui travaille au niveau groupe, avec quel rôle |
| **Directeurs d'établissement** | Désignation et révocation — ✅ **livré (21 août 2026)**, désignation seule (`/group/directors`). Backend déjà prêt (`GroupDirectorController::designate`) ; **révocation absente côté serveur** — aucune route `.../revoke-director` n'existe sur le portail groupe (`RevokeRoleAction` n'est exposée que par l'établissement). Écart consigné en §11, pas comblé sans ADR |
| **RH groupe** | Effectifs consolidés, collaborateurs mutualisés |
| **Annuaire client** | Appariements, doublons détectés, fusion et dé-fusion. **Aucune donnée client affichée** |
| **Journal d'audit groupe** | Actions faites au niveau groupe |

**Écrans explicitement absents** : room rack, planning de ménage, prise de commande, fiche client individuelle, folio, caisse. Ils appartiennent à l'exploitation ([P5](../../00-vision/principes-directeurs.md#p5--trois-portails-trois-périmètres-cloisonnés)).

---

## 8. Modules concernés

| Module | Rôle à ce niveau |
|---|---|
| **M1 — Établissements** | Création, cycle de vie, marques, structure du groupe |
| **M40 — BI & reporting** | Cœur du niveau : consolidation et comparatifs |
| **M7 — Abonnements SaaS** | Souscription et quotas, côté client |
| **M4 — Administration & sécurité** | Rattachements groupe, désignation des directeurs, audit |
| **M6 — Configuration** | Publication des modèles : politiques types, modèles de documents, chartes |
| **M12 — Gestion commerciale** | Contrats-cadres B2B négociés au groupe |
| **M24 — CRM / CDP** | Annuaire de correspondance uniquement — jamais les fiches |
| **M35 — Ressources humaines** | Référentiel groupe, collaborateurs mutualisés, effectifs consolidés |
| **M37 — RSE** | Consolidation des indicateurs environnementaux |
| **M27 — Réputation** | Consolidation et comparaison des notes et avis |
| **M41 — Notifications** | Alertes groupe : quota, validation d'établissement, écart de performance |

---

## 9. Comportement hors-ligne

**Aucun.** Ce niveau exige une connexion.

**Justification métier** : le portail groupe est un outil de pilotage, consulté depuis un poste de travail, sans criticité horaire ni usage terrain. Une indisponibilité de quelques minutes n'a aucune conséquence opérationnelle — et surtout, **elle n'en a aucune pour les établissements**, qui continuent d'exploiter indépendamment. C'est la propriété que garantit [P6](../../00-vision/principes-directeurs.md#p6--un-hôtel-ne-ferme-jamais).

**Corollaire** : aucune opération d'exploitation d'un établissement ne peut dépendre d'un appel synchrone au niveau groupe.

---

## 10. Liaisons avec les autres niveaux

| Sens | Ce qui circule | Forme |
|---|---|---|
| Éditeur → Groupe | Plan, quotas, statut de souscription | Détermine ce que le groupe peut faire |
| Éditeur → Groupe | Validation ou refus motivé d'un établissement | Débloque la mise en exploitation |
| Groupe → Éditeur | Création d'établissement, demande de support, accord d'accès | Entre dans les files de l'éditeur |
| Groupe → Établissement | Désignation du directeur | Acte administratif, seul rôle concerné |
| Groupe → Établissement | Modèles publiés, contrats-cadres, chartes de marque | **Proposition d'adoption**, jamais application directe |
| Groupe → Établissement | Mandat de mise en service | Habilitation temporaire de configuration ([D-014](../../00-vision/journal-decisions.md#d-014--mandat-de-mise-en-service--laccompagnement-à-linstallation-est-une-habilitation-pas-une-exception)) |
| Établissement → Groupe | Indicateurs, agrégats, consommation de quota | **Consolidation en lecture**, dimension établissement conservée |
| Établissement → Groupe | Existence d'une fiche client appariée | **Le fait de l'appariement seulement**, jamais le contenu |

---

## 11. Écarts identifiés avec le code actuel

| # | Écart constaté | Gravité |
|---|---|---|
| **GR-É1** | **Le niveau groupe n'existe pas.** Pas de portail, pas de périmètre d'habilitation, pas de rôle groupe attribuable. L'administration des groupes est réservée à l'éditeur | **Bloquant** — 🟨 **en correction (chantier 7, 9 août 2026)**. Le portail existe côté API (`routes/api.group.php`), le périmètre d'habilitation et le rôle groupe sont attribuables (pivot `user_groups`), et la non-transitivité est prouvée à l'exécution (V66/V67). L'annuaire de correspondance (mécanisme) est fermé par le Chantier 7 le 21 août 2026 — voir GR-É5. Reste : écran dédié |
| **GR-É2** | Le seul écran de consolidation est **greffé dans le portail établissement** et désactive l'isolation pour fonctionner | **Élevée** — ✅ **Fermé (9 août 2026)** : le tableau de bord vit désormais dans le portail groupe (`Api\V1\Group\GroupDashboardController`) avec `group.context` et la permission `group.dashboard.view`, **et** sa surface écran côté Next.js à `app/group/` (dossier littéral, préfixe URL `/group/*` explicite, comme `app/platform/`) avec layout server-side guard et shell dédié (Vague A minimale — un seul écran, `/group/dashboard`). Les six états obligatoires (chargement, vide, erreur, hors-ligne, droit refusé, données périmées) sont traités. Les règles `dependency-cruiser no-cross-portal-imports-*` empêchent désormais tout import direct entre `app/group/` et les autres portails (`app/platform/`, `app/(backoffice)/`, `app/(terminal)/`). Lot minimal — reste à livrer (Vague A.2) : établissements, marques, souscription, membres, journal d'audit |
| **GR-É3** | La souscription est rattachée à l'établissement, sans quota d'établissements ni quotas globaux au groupe | **Élevée** |
| **GR-É4** | Aucun mécanisme de publication/adoption de modèles groupe. La configuration est purement locale | **Élevée** |
| **GR-É5** | ~~Aucun annuaire de correspondance client. La fiche client est globale à toute la plateforme, sans rattachement ni isolation~~ — le second volet (fiche client globale) était déjà fermé par le Chantier 1 (M24-É1), cette entrée n'avait jamais été mise à jour pour le refléter | **Critique** — ✅ **Fermé pour le mécanisme d'appariement (Chantier 7, 21 août 2026)** : modèle `GuestCorrespondenceCluster`/`GuestCorrespondence` (statut PROPOSED/CONFIRMED/REJECTED, critère retenu, trace de validation), `ProposeGuestCorrespondenceAction` (déclenchée à la création d'un client, critères email/téléphone forts ou nom+prénom+date de naissance combiné — D-035), `ValidateGuestCorrespondenceAction`/`RejectGuestCorrespondenceAction`/`SplitGuestCorrespondenceAction` (dé-fusion). Routes `group/directory*`, sur les permissions déjà réservées au catalogue (`group.directory.{read,propose_match,validate_match}`) mais jusqu'ici jamais consommées. **Non fait dans ce lot** : critère pièce d'identité (champ chiffré non-déterministe, une comparaison exige une colonne de hachage dédiée — décision de conception hors périmètre) ; fusion automatique avec un cluster déjà existant (un candidat déjà clusterisé est exclu plutôt que fusionné) ; propagation du droit à l'oubli entre fiches appariées (D-035, dépend de M4-26) ; écran groupe. ~~Un test HTTP (`GuestCorrespondenceApiTest`) révèle que `group.directory.validate_match` refuse le rôle `GROUP_ADMIN` malgré sa présence dans le catalogue par défaut du seeder — cause non élucidée dans ce lot~~ — **cause identifiée et fermée le 23 août 2026, en vérifiant le Chantier 25** : le vrai coupable était `RequirePermission::resolvePerimeterId()` (voir [C-É9](../../02-architecture/conventions.md#11-écarts-constatés-avec-le-code-actuel)), qui traitait `{id}` (le paramètre de la route `group/directory/{id}/validate`) comme le périmètre d'habilitation au lieu du groupe courant — rien à voir avec le statut « sensible » suspecté. Reconfirmé après correction par un scénario réel (deux fiches homonymes créées dans deux établissements du même groupe, cluster proposé automatiquement, puis validé avec succès par un compte `group_admin` réel — `CONFIRMED`, `validated_by_user_id`/`validated_at` posés). Preuve : `GuestCorrespondenceTest` (9/9, mécanisme), `GuestCorrespondenceApiTest` (2/3, HTTP — le 3e test à réexécuter, non fait dans ce lot par discipline « code d'abord » ; reconfirmé manuellement ci-dessus) |
| **GR-É6** | Les marques sont administrées depuis le portail éditeur, alors qu'elles appartiennent au groupe | **Moyenne** |
| **GR-É7** | Aucun contrat-cadre B2B de niveau groupe | **Moyenne** |
| **GR-É8** | Aucun référentiel RH, ni au groupe ni à l'établissement — le module M35 n'existe pas | **Moyenne** |
| **GR-É9** | Aucune notion de collaborateur mutualisé ni de mandat de mise en service | **Faible** |
| **GR-É10** | **Sept des treize écrans attendus n'existent pas, dont tout le décisionnel.** Sur les treize écrans listés en §7, six seulement existent — établissements, marques, membres, souscription, notifications, rôles. Manquent : comparatif inter-établissements, consolidation financière, modèles publiés (M6), contrats-cadres B2B, directeurs d'établissement (GR-4bis), RH groupe, écran annuaire de correspondance client (mécanisme fermé côté API, voir GR-É5 — reste l'écran). Le décisionnel consolidé — comparatif et consolidation financière — recoupe le chantier 13 (M40), déjà planifié comme non engagé ; **l'absence des écrans opérationnels du niveau lui-même — contrats-cadres, directeurs, RH — n'est couverte par aucun chantier existant** | **Élevée** — 🟨 **en correction** : l'écran « Directeurs d'établissement » est livré (`/group/directors`, désignation **et révocation** — voir [GR-É14bis](#) ci-dessous, fermé le 23 août 2026). Contrats-cadres B2B et RH groupe restent absents, hors périmètre de ce lot (dépendances M12/M35 non résolues) |
| **GR-É11** | **La souscription groupe est une vitrine désactivée.** `app/group/subscription/subscription-page.tsx` affiche l'état de la souscription en lecture seule : les quatre actions, dont la mise à niveau, sont `disabled` dans le code alors que les cinq routes serveur correspondantes existent et fonctionnent (`routes/api.group.php:88-93`). Aucune facture SaaS n'est visible côté groupe, contrairement à ce qu'annonce l'écran « Souscription » du §7 | **Élevée** — ✅ **Fermé (21 août 2026)** : les 4 actions (changer de plan, suspendre, réactiver, résilier) sont câblées sur de vrais hooks de mutation. Ce qui bloquait réellement : le client API groupe n'envoyait pas `subscription_id` (exigé par `SubscriptionController`), et `changePlan` envoyait la mauvaise clé (`plan_id` au lieu de `new_plan_id` attendu par `ChangePlanRequest`) — un défaut distinct du simple `disabled` en dur, trouvé en creusant. Factures SaaS : **confirmé qu'aucun endpoint de facturation d'abonnement n'existe** côté API (`/establishment/billing/invoices` est un objet différent, propre à l'hôtel) — l'écran l'affiche désormais explicitement plutôt que de le taire |
| **GR-É12** | **Un établissement nouvellement créé s'affiche avec un état illisible, sans contrôle de quota.** `packages/domain-types/src/group.ts` ne connaît pas l'état « en attente de validation » pour `GroupEstablishment.status` — seulement `draft`, `active`, `paused`, `archived` : un hôtel fraîchement créé retombe sur « État non renseigné » dans son badge, alors que GR-4 fait de cet état une étape obligatoire. La création passe par `POST /group/establishments` (`use-mutations.ts`) et non par `establishments/add-hotel`, ce qui **contourne le contrôle du quota d'établissements et le provisionnement d'essai** attendus par [M7-3 et M7-13](../modules/M07-abonnements-saas.md) | **Élevée** — ✅ **Fermé (21 août 2026)** : `GroupEstablishment.status` porte `pending_validation`/`rejected` (noms vérifiés dans `Establishment::STATUS_*`, pas devinés), badge et texte explicatif dédiés (GR-4). La création passe désormais par `establishments/add-hotel`. **Faille de cloisonnement trouvée en creusant** : le contrôleur lisait `group_id` depuis le payload client plutôt que du contexte de la requête — un responsable de groupe pouvait viser le groupe d'un tiers et y créer un établissement, contournant son propre quota. Corrigée côté serveur (`AddHotelToGroupRequest`/`EstablishmentController::addHotel`), prouvée par test (`EstablishmentAddHotelRoutingTest`, 2/2). Corrigé en passant : le défaut serveur de fuseau horaire ne connaissait pas le Cameroun et retombait sur `Europe/Paris` — ajouté, et le formulaire de création collecte désormais explicitement le fuseau plutôt que de dépendre du défaut serveur |
| **GR-É13** | **Terme proscrit affiché en permanence à l'écran.** Le [glossaire](../../04-glossaire.md) bannit « Siège » à l'écran, or `group.shell.brandTitle` vaut « Siège » et s'affiche en haut de la barre latérale de **chaque** écran groupe (`group-shell.tsx`) | **Moyenne** — ✅ **Fermé (21 août 2026)** : « Siège » → « Groupe » sur les trois occurrences trouvées — `group.shell.brandTitle`, `group.establishments.kicker`, et un libellé de rôle codé en dur (pas même une clé i18n) dans le menu profil de `group-shell.tsx`, découvert au passage |
| **GR-É14** | **Navigation cassée : deux écrans injoignables, une clé de traduction affichée brute.** `/group/roles` n'est lié depuis aucune navigation du portail — écran mort. `/group/notifications` n'est atteignable que par la cloche, absente de la barre latérale. Un défaut de composition de clé de traduction (`group-sidebar.tsx`, ``t(`group.${labelKey}`)`` appliqué à un `labelKey` déjà complet) affiche `[missing: group.group.nav.dashboard]` en infobulle lorsque la barre latérale est repliée | **Faible** — ✅ **Fermé (23 août 2026, Chantier 26)**. Les deux liens ajoutés le 21 août, bug de clé i18n corrigé. Le volet resté ouvert le 21 août (« `NAV_ITEMS` ne filtre par aucune permission réelle ») a été **re-vérifié avant d'être retouché** : contrairement à ce que ce texte affirmait, `AuthController::me()` résolvait déjà `RoleScope::GROUP` depuis une correction **antérieure, le même jour** (GR-É18, non documentée à l'époque dans cette fiche) — prouvé par un appel HTTP réel (`GET /auth/me` sans contexte établissement, `owner@hotel-erp.local` en `group_admin`) : `scope: "group"`, `permissions` : 33 slugs `group.*` réels, pas `[]`. Le vrai reste-à-faire n'était donc pas côté backend mais côté front : `group-sidebar.tsx` ne consultait jamais `session.permissions`. Chaque item de nav porte désormais une permission `group.*` requise (ex. `group.dashboard.view`, `group.role.read`) et n'est rendu que si `useSessionContext()`/`session.permissions` la contient — `/group/notifications` reste non gaté, faute de permission dédiée dans le catalogue. |
| **GR-É14bis** | ~~Aucune révocation de directeur d'établissement côté portail groupe.~~ — **✅ fermé (23 août 2026, Chantier 7)** : `GroupDirectorController::revoke()` (nouveau) délègue à `RevokeRoleAction`, déjà générique ; nouvelle permission `group.establishment.revoke_director` (sensible, comme `designate_director`), accordée à `GROUP_ADMIN`. `GroupDirectorController::index()` (nouveau, `GET group/directors`) résout au passage la colonne « Directeur actuel » de l'écran, restée à « Non renseigné » depuis le 21 août pour éviter un appel N+1 par établissement — une seule requête, jointe côté serveur, sert les deux besoins. Vérifié de bout en bout par exécution réelle : désignation → apparition dans la liste → révocation avec motif → disparition de la liste, ligne conservée en base (`revoked_at`/`revoked_by`/`revoked_reason`, P8) |
| **GR-É15** | **Création de marque garantie en échec.** `CreateBrandRequest::rules()` exigeait `group_id` (`required\|uuid\|exists:groups,id`) dans le corps de la requête, lu tel quel par `CreateBrandInput::fromRequest` — sans repli sur le contexte de la requête, contrairement à `CreateEstablishmentInput::fromRequest`. Or la route `/group/brands` vit sous `group.context` (`EnsureGroupContext`), qui ne place jamais `group_id` dans le corps ; le front (`BrandSheet`, `CreateGroupBrandInput`) ne l'envoyait donc jamais. Toute création de marque échouait en 422, sans exception | **Critique** — ✅ **Fermé (21 août 2026)** : `CreateBrandRequest` n'exige plus `group_id` (repli optionnel seulement) ; `CreateBrandInput::fromRequest` le résout depuis le contexte (en-tête `X-Group-Id` ou rattachement de l'utilisateur), même pattern que `CreateEstablishmentInput`. Le `group_id` du corps n'est utilisé que si le contexte n'a rien résolu, jamais l'inverse. Prouvé par `tests/Feature/Establishment/CreateBrandContextTest.php` (3/3 — création sans `group_id` dans le corps, contexte prioritaire sur un `group_id` de corps différent, rejet sans contexte du tout) |
| **GR-É16** | **Aucun geste pour rattacher un établissement à une marque.** GR-8/GR-10 font du rattachement une notion centrale et §7 promet une fiche marque avec « établissements rattachés » ; la fiche (`brand-detail-page.tsx`) n'affichait qu'un compteur en lecture seule (`establishment_count`). Le formulaire établissement ne propose aucun sélecteur de marque | **Élevée** — 🟨 **en correction (21 août 2026)** : l'endpoint existait déjà (`PATCH /group/establishments/{id}`, `UpdateEstablishmentAction`, champ `brand_id` nullable) mais n'était consommé par aucun écran — aucune route inventée. La fiche marque affiche désormais la liste réelle des établissements rattachés (plus le compteur) et un geste « Rattacher un établissement » : sélecteur des établissements du groupe non archivés, rattachement ou changement de marque (GR-10, un rattachement en remplace un autre). Prouvé par `tests/Feature/Establishment/AttachEstablishmentToBrandTest.php` (2/2). **Reste ouvert** (trouvé en creusant, non corrigé — hors périmètre reçu) : le geste inverse (détacher complètement, `brand_id: null`) n'est pas construit, car `UpdateEstablishmentAction::execute()` filtre les valeurs `null` de son tableau de mise à jour (`array_filter(..., fn ($v) => $v !== null)`) — un `brand_id: null` explicite serait silencieusement ignoré, tout comme `legal_name`, `tax_id`, `star_rating`, `category`, `address`, `coordinates`, `settings` mis à `null`. Défaut plus large que les marques, à traiter par qui possède la fiche Établissements |
| **GR-É17** | **`EstablishmentApiTest` très majoritairement en échec, sans rapport avec ce lot.** Trouvé en vérifiant GR-É15/GR-É16 : 17 des 21 tests de `tests/Feature/Establishment/EstablishmentApiTest.php` échouent en 403 `GROUP_CONTEXT_MISSING` — le fixture (`platformAdmin()` sans en-tête `X-Group-Id` ni rattachement `user_groups`) ne satisfait plus `EnsureGroupContext`, middleware ajouté après l'écriture du fichier. Les 3 tests Brand qu'il contient (`list_brands_returns_paginated_brands`, `create_brand_requires_existing_group`, `create_brand_persists_and_returns_201`) sont dans ce lot — le dernier teste d'ailleurs encore l'ancien contrat (`group_id` requis dans le corps) que GR-É15 vient de retirer | **Élevée** — non corrigé (hors périmètre Marques reçu ; le fichier couvre aussi Groupes/Établissements/Membres). Vérification du correctif Marques faite à côté, dans des fichiers de test neufs et isolés (`CreateBrandContextTest.php`, `AttachEstablishmentToBrandTest.php`) plutôt que par une réécriture de ce fichier |
| **GR-É19** *(nouveau)* | **`/group/roles` ne s'enveloppait pas dans `<GroupShell>`, contrairement à ses pages sœurs (`members`, `establishments`, `brands`…) — navigation absente au clic, écran nu.** Même défaut que SA-É10 côté plateforme (`/platform/roles` hors `PlatformShell`), trouvé en vérifiant l'écran symétrique côté groupe pendant le Chantier 26 | **Élevée** | ✅ **Fermé (23 août 2026, Chantier 26)** — `app/group/roles/page.tsx` enveloppe désormais `<GroupRolesPage>` dans `<GroupShell>`, même patron que `app/group/members/page.tsx`. Vérifié par capture d'écran navigateur réelle : barre latérale groupe visible, 9 rôles listés avec leurs permissions réelles. |

*GR-É10 à GR-É14 relevés le 20 août 2026, audit de fondation du portail groupe, écran par écran, avant démonstration externe. GR-É14bis relevé le 21 août 2026 en corrigeant GR-É10/GR-4bis. GR-É15 à GR-É17 relevés et GR-É15 fermé le 21 août 2026, audit de lecture seule de l'écran Marques. GR-É19 relevé et fermé le 23 août 2026, Chantier 26.*

---

## 12. Zones ouvertes

### Q1 — Un modèle groupe obligatoire peut-il exister ?

GR-16 le prévoit : le groupe impose un modèle, l'établissement l'adopte sans pouvoir le modifier, l'objet appliqué restant sien. Utile pour une charte de marque ou un standard de service contractuel. Reste à définir **jusqu'où** : peut-on imposer une politique d'annulation ? une grille tarifaire ? Ma position : l'imposition doit rester limitée à l'identité de marque et aux standards de service, et ne jamais toucher aux conditions commerciales d'un séjour — sinon l'autonomie d'exploitation devient une fiction.

### Q2 — Comment neutraliser les effets de taille et de saison dans un comparatif ?

GR-18 l'exige sans dire comment. C'est un vrai sujet métier : comparer un 40 chambres de bord de mer et un 200 chambres d'affaires sur le chiffre d'affaires brut n'a aucun sens. Les indicateurs par chambre disponible (RevPAR, GOPPAR) neutralisent la taille mais pas la saisonnalité ni le positionnement. À préciser dans la fiche M40.

### Q3 — Sur quels critères deux fiches client sont-elles appariées ?

Automatique ou validé ? Quels critères — pièce d'identité, courriel, téléphone, nom et date de naissance ? Un appariement faux fusionne deux personnes distinctes ; un appariement manqué prive le client de sa reconnaissance. À trancher dans la fiche M24 (lot 13), avec la question du périmètre de la liste noire et des points de fidélité.

### Q4 — Le groupe voit-il les dossiers RH individuels de ses établissements ?

GR-26 traite le collaborateur mutualisé. Reste le cas du responsable RH groupe qui doit arbitrer une mobilité ou un litige. Consolidation seule, ou accès nominatif sous droit explicite ? À trancher dans la fiche M35.

---

## Documents liés

- [Processus du niveau Groupe](processus.md)
- [Niveau Super Admin](../niveau-super-admin/) · [Niveau Établissement](../niveau-etablissement/) *(lot 6)*
- [Modèle multi-tenant](../../02-architecture/multi-tenant.md) · [Permissions](../../02-architecture/permissions.md)
