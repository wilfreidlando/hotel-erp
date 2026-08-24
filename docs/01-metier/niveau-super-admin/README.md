# Niveau 1 — Super Admin (éditeur de la plateforme)

> **Statut** : lot 4 — soumis à validation
> **Dernière mise à jour** : 20 août 2026 (écarts SA-É9 à SA-É12, audit de fondation du portail)
> **Prérequis de lecture** : [multi-tenant.md](../../02-architecture/multi-tenant.md), [permissions.md](../../02-architecture/permissions.md), [separation-des-portails.md](../../02-architecture/separation-des-portails.md)
> **Processus détaillés** : [processus.md](processus.md)

---

## 1. Objectif du niveau

> Permettre à l'éditeur d'exploiter commercialement et techniquement sa plateforme — clients, offres, souscriptions, quotas, support — **sans jamais devenir un utilisateur de l'hôtellerie**.

C'est la ligne à ne pas franchir, et elle définit tout le reste : l'éditeur vend et opère un service ; il ne gère pas d'hôtel.

---

## 2. Qui accède à ce niveau

Cinq rôles, **exclusifs** entre eux — un membre de l'équipe éditeur en détient exactement un ([permissions §4](../../02-architecture/permissions.md#périmètre-plateforme), règle A4bis).

| Rôle | Ce qu'il fait | Peut exercer un accès support |
|---|---|---|
| **Super administrateur** | Administration complète : groupes, plans, souscriptions, validation des établissements, composition de l'équipe, configuration globale | Oui |
| **Support plateforme** | Traite les demandes de support client, consulte le journal d'audit d'exploitation | Oui — c'est son métier |
| **Finance éditeur** | Souscriptions, facturation SaaS, relances, export comptable, suspension pour impayé | Non |
| **Commercial éditeur** | Groupes clients, pipeline, indicateurs business, environnements de démonstration | Non |
| **Ingénierie plateforme** | Journal d'audit technique, indicateurs de fonctionnement, activation de fonctionnalités | Oui — diagnostic technique uniquement |

---

## 3. Périmètre — ce que ce niveau gère

| Domaine | Contenu |
|---|---|
| **Clients** | Suivi du cycle de vie des groupes clients, créés en libre-service par leurs propriétaires. L'éditeur **ne crée pas** les groupes ([D-023](../../00-vision/journal-decisions.md#d-023--lentrée-dans-la-plateforme-est-en-libre-service--le-propriétaire-crée-son-groupe-et-son-premier-établissement)) |
| **Offres commerciales** | Catalogue des plans : modules inclus, quotas (établissements, notifications, stockage), tarifs, visibilité |
| **Souscriptions** | Cycle de vie complet : essai, activation, changement de forfait, suspension, réactivation, résiliation |
| **Quotas** | Définition par plan, mesure de la consommation réelle, alertes de seuil, traitement des dépassements |
| **Facturation SaaS** | Émission des factures d'abonnement, suivi des règlements, relances, passage en impayé |
| **Validation des établissements** | Approbation ou refus motivé de chaque établissement créé par un groupe |
| **Support** | Réception des demandes, octroi et expiration des accès support, historique |
| **Équipe éditeur** | Invitation, changement de rôle, révocation des membres de l'équipe |
| **Configuration plateforme** | Référentiels globaux, catalogue des rôles, activation de fonctionnalités, paramètres techniques |
| **Vision business** | Indicateurs agrégés : nombre de groupes, d'établissements actifs, revenu récurrent, taux de conversion d'essai, résiliations |

---

## 4. Interdits explicites

C'est la partie la plus importante de ce document.

| # | Interdit | Pourquoi |
|---|---|---|
| **I-SA1** | Consulter une réservation, un folio, une facture hôtelière, une fiche client ou un mouvement de caisse d'un établissement — hors [accès support](processus.md#p6--demande-de-support-et-accès-support) | L'éditeur n'a aucune raison métier d'y accéder. Les compteurs agrégés suffisent à son activité |
| **I-SA2** | Agir dans l'exploitation d'un établissement : encaisser, facturer, modifier une réservation, changer un statut de chambre | Engage une responsabilité qu'aucune des deux parties ne veut porter ([permissions A13](../../02-architecture/permissions.md#8-laccès-support-de-léditeur)) |
| **I-SA3** | Usurper l'identité d'un utilisateur client | Détruit la valeur probante du journal d'audit ([permissions A14](../../02-architecture/permissions.md#8-laccès-support-de-léditeur)) |
| **I-SA4** | Attribuer un rôle d'exploitation dans un établissement | Relève du groupe et de l'établissement ([permissions G4, G5](../../02-architecture/permissions.md#10-gouvernance--qui-peut-accorder-quoi)) |
| **I-SA5** | Modifier la configuration métier d'un établissement : politiques, taxes, tarifs, numérotation, modèles de documents | C'est du paramétrage client, pas du paramétrage plateforme |
| **I-SA6** | Supprimer les données d'un client, y compris après résiliation, hors procédure contractuelle de fin de conservation | [P8](../../00-vision/principes-directeurs.md#p8--rien-ne-disparaît) |
| **I-SA7** | Accéder aux données d'un groupe pour alimenter une analyse commerciale nominative sur un autre groupe | Concurrence et confidentialité |

**Règle de lecture** : en cas de doute sur une fonctionnalité du portail éditeur, poser la question « est-ce que cet écran ferait sens si je ne vendais pas un logiciel hôtelier, mais n'importe quel autre logiciel en abonnement ? ». Si la réponse est non, l'écran est probablement au mauvais niveau.

---

## 5. Objets gérés

Tous de **famille C** au sens de la [classification des données](../../02-architecture/multi-tenant.md#4-classification-des-données--les-quatre-familles), sauf mention contraire.

| Objet | Description |
|---|---|
| **Groupe client** | L'entité cliente de l'éditeur. Porte l'identité juridique et la souscription |
| **Plan** | Offre commerciale : modules inclus, quotas, tarif, cycle de facturation, visibilité au catalogue |
| **Souscription** | Engagement d'un groupe sur un plan : dates, statut, quota d'établissements |
| **Consommation de quota** | Mesure de l'usage réel sur la période en cours, ventilable par établissement |
| **Facture SaaS** | Facture d'abonnement émise par l'éditeur au groupe. **Distincte de la facturation hôtelière** |
| **Demande de validation d'établissement** | Établissement créé par un groupe, en attente d'approbation |
| **Demande de support** | Sollicitation d'un client, avec son objet et son état |
| **Accès support** | Habilitation temporaire en lecture sur un établissement : motif, accord, durée, expiration |
| **Membre de l'équipe éditeur** | Utilisateur porteur d'un rôle plateforme exclusif |
| **Journal d'audit plateforme** | Trace append-only des actions de l'éditeur, en particulier des accès support |

---

## 6. Règles de gestion

### Clients et souscriptions

| # | Règle | Source |
|---|---|---|
| **SA-1** | L'éditeur **ne crée pas** les groupes clients. Après accord commercial, il émet une **invitation** ; c'est le propriétaire qui crée lui-même son groupe et son premier établissement, et devient de ce fait le premier responsable de groupe | [D-024](../../00-vision/journal-decisions.md#d-024--lentrée-se-fait-sur-invitation-après-accord-commercial) |
| **SA-1bis** | Le rôle de l'éditeur à l'entrée est de **qualifier** le prospect, de convenir de l'offre et d'**ouvrir l'accès**. Il n'intervient ni dans la création du groupe, ni dans celle du premier établissement | D-024 |
| **SA-1ter** | Il n'existe **aucune page d'inscription publique**. Toute création de groupe procède d'une invitation valide, nominative, à durée limitée, révocable et à usage unique. L'invitation porte l'offre convenue | D-024 |
| **SA-2** | La souscription est rattachée au **groupe**, jamais à un établissement | D-007 |
| **SA-3** | La souscription porte un **quota d'établissements**. Un groupe ne peut créer au-delà de ce quota | D-007 |
| **SA-4** | Un groupe peut démarrer par une **période d'essai gratuit à durée limitée** | Specs V1 M7, confirmé |
| **SA-5** | Un changement de forfait **à la hausse** s'applique immédiatement avec proratisation ; **à la baisse**, à la prochaine échéance de facturation | Specs V1 M7, confirmé |
| **SA-6** | Les quotas sont réinitialisés au début de chaque période de facturation, sauf accord contractuel explicite de report | Specs V1 M7, confirmé |
| **SA-7** | Un groupe dont la souscription est **suspendue** conserve l'intégralité de ses données pendant la période de grâce contractuelle, mais perd l'accès fonctionnel | Specs V1 M7, confirmé |
| **SA-8** | La suspension pour impayé est réversible par le seul règlement : elle ne détruit ni ne dégrade aucune donnée | [P8](../../00-vision/principes-directeurs.md#p8--rien-ne-disparaît) |
| **SA-9** | Une résiliation ouvre une période de conservation contractuelle, à l'issue de laquelle les données sont restituées puis supprimées selon la procédure convenue | Déduit — à confirmer, voir §11 |

### Validation des établissements

| # | Règle | Source |
|---|---|---|
| **SA-10** | Tout établissement **au-delà du premier** est **en attente** et non exploitable jusqu'à validation. Le premier établissement, créé à l'inscription, est immédiatement exploitable | [D-023](../../00-vision/journal-decisions.md#d-023--lentrée-dans-la-plateforme-est-en-libre-service--le-propriétaire-crée-son-groupe-et-son-premier-établissement) |
| **SA-11** | La validation ou le refus relèvent du Super administrateur. Un refus est **motivé** et notifié au groupe | D-007 |
| **SA-12** | Un établissement en attente **ne consomme pas** le quota tant qu'il n'est pas validé, mais il est décompté du quota disponible pour éviter les créations en rafale | Déduit — à confirmer, voir §11 |
| **SA-13** | La validation ne vaut pas mise en exploitation : celle-ci reste conditionnée à la définition de la devise et des taxes de l'établissement | Specs V1 M1, confirmé |

### Quotas et alertes

| # | Règle | Source |
|---|---|---|
| **SA-14** | La consommation est mesurée en continu et comparée au quota du plan | Specs V1 M7, confirmé |
| **SA-15** | À l'approche d'un seuil, une alerte est envoyée **au client et à l'éditeur**, avec proposition de mise à niveau | Specs V1 M7 + V2 parcours 2, confirmé |
| **SA-16** | Le dépassement se traite au choix par facturation à l'usage ou par blocage temporaire, selon la politique commerciale attachée au plan | Specs V1 M7, confirmé |
| **SA-17** | Un dépassement de quota ne bloque **jamais** une opération d'exploitation critique — check-in, encaissement, facturation. Seules les fonctions non critiques dégradent | Déduit de [P6](../../00-vision/principes-directeurs.md#p6--un-hôtel-ne-ferme-jamais) — à confirmer, voir §11 |

### Support et traçabilité

> **SA-18 à SA-22 superseded par [D-045](../../00-vision/journal-decisions.md#d-045--léditeur-na-aucun-mécanisme-daccès-à-lexploitation-dun-établissement-encadré-ou-non--supersède-le-mécanisme-de-d-012) (11 août 2026).** Elles décrivaient une habilitation d'accès support encadrée (motif, accord, 24 h, visibilité). Le porteur produit a tranché différemment : **l'éditeur n'a aucun mécanisme d'accès à l'exploitation d'un établissement**, ni contournement, ni habilitation temporaire. Si un établissement a besoin d'aide, il crée lui-même un compte utilisateur temporaire et en transmet les accès. Tableau conservé ci-dessous à titre d'archive de ce qui avait été envisagé — ne fait plus foi.

| # | Règle (archivée, ne fait plus foi) | Source |
|---|---|---|
| ~~SA-18~~ | ~~Tout accès de l'éditeur aux données d'exploitation est motivé, limité à 24 h, tracé, visible du client, en lecture seule~~ | D-012, superseded D-045 |
| ~~SA-19~~ | ~~L'accord préalable du client est requis. Une procédure d'urgence permet l'ouverture sans accord…~~ | D-012, superseded D-045 |
| **SA-20** | L'usurpation d'identité d'un utilisateur client est **interdite** — reste vrai à plus forte raison : le mécanisme lui-même n'existe plus | D-012, permissions A14, D-045 |
| ~~SA-21~~ | ~~Le client consulte à tout moment les accès support en cours…~~ — sans objet, plus aucun accès plateforme à consulter | D-012, superseded D-045 |
| **SA-22** | Toute action de l'éditeur est journalisée de façon append-only | [P8](../../00-vision/principes-directeurs.md#p8--rien-ne-disparaît) |

### Équipe éditeur

| # | Règle | Source |
|---|---|---|
| **SA-23** | Le rôle plateforme est **exclusif** : un membre en détient exactement un | [D-011](../../00-vision/journal-decisions.md#d-011--le-vendor-staff-nest-pas-un-quatrième-acteur-cest-le-catalogue-de-rôles-du-périmètre-plateforme) |
| **SA-24** | Seul le Super administrateur invite, change le rôle ou révoque un membre de l'équipe | Déduit du code, confirmé conforme |
| **SA-25** | Un compte disposant de la capacité d'accès support exige une **authentification renforcée** | Specs V1 M4, confirmé |
| **SA-26** | La révocation d'un membre est immédiate et met fin à tous ses accès support en cours | Déduit |

---

## 7. Écrans attendus

Dérivés des specs V2 §Module 7 (confirmé) et complétés par les décisions D-007, D-008 et D-012.

| Écran | Contenu |
|---|---|
| **Tableau de bord éditeur** | Indicateurs agrégés : groupes, établissements actifs, revenu récurrent, essais en cours, résiliations. **Aucune donnée d'exploitation** |
| **Groupes clients** | Liste et fiche : identité juridique, souscription, établissements rattachés, responsables |
| **Catalogue des offres** | Plans avec modules inclus, quotas, tarifs, visibilité |
| **Fiche souscription** | Plan souscrit, statut, échéance, historique des changements, quota d'établissements |
| **Consommation des quotas** | Suivi temps réel par groupe, ventilable par établissement, avec seuils d'alerte |
| **Facturation SaaS** | Factures émises, statut de règlement, relances, impayés |
| **File de validation des établissements** | Demandes en attente, avec l'information nécessaire à la décision et la saisie du motif en cas de refus |
| **Demandes de support** | File, état, historique — sans accès aux données du client (D-045, aucun lien vers un « accès support » : ce mécanisme n'existe plus) |
| **Rôles & permissions** | Catalogue des rôles plateforme, matrice de permissions, composition libre de rôles personnalisés ([D-046](../../00-vision/journal-decisions.md#d-046--composition-libre-de-rôles-personnalisés-ajout-et-retrait-aux-trois-périmètres--supersède-d-021)) |
| **Équipe éditeur** | Membres, rôles (catalogue et personnalisés), invitations, révocations |
| **Journal d'audit plateforme** | Actions de l'éditeur, filtrables |

**Écran retiré** : « Accès support » (habilitation, expiration, historique) — sans objet depuis [D-045](../../00-vision/journal-decisions.md#d-045--léditeur-na-aucun-mécanisme-daccès-à-lexploitation-dun-établissement-encadré-ou-non--supersède-le-mécanisme-de-d-012) : aucun mécanisme d'accès plateforme à l'exploitation n'existe plus, encadré ou non.

**Écran explicitement absent** : toute vue d'exploitation — réservations, chambres, folios, clients hébergés. Y compris en lecture, y compris « pour aider ». Et, depuis [D-047](../../00-vision/journal-decisions.md#d-047--lécran--enseignes--est-retiré-du-portail-plateforme--supersède-larbitrage-sa-é6-du-11-août-2026) : l'écran « Enseignes » — la Marque reste gérée exclusivement au niveau groupe.

---

## 8. Modules concernés

| Module | Rôle à ce niveau |
|---|---|
| **M7 — Abonnements & facturation SaaS** | Module principal du niveau |
| **M4 — Administration & sécurité** | Équipe éditeur, authentification renforcée, journal d'audit, accès support |
| **M1 — Établissements** | Validation des créations, consultation de la hiérarchie |
| **M41 — Notifications** | Alertes de quota, notifications d'accès support, relances d'impayé |
| **M5 — Intégrations** | Référentiel des connecteurs disponibles sur la plateforme. **L'activation par établissement relève de l'établissement** |
| **M40 — BI** | Indicateurs business de l'éditeur, sur ses propres données commerciales |

---

## 9. Comportement hors-ligne

**Aucun.** Ce niveau exige une connexion.

**Justification métier** : le portail éditeur est un back-office administratif et commercial. Aucun de ses usages n'est un usage terrain, aucun n'a de criticité d'exploitation, aucun ne se déroule dans un contexte de connectivité incertaine. Une indisponibilité momentanée n'empêche aucun hôtel de fonctionner — c'est précisément la propriété que garantit le mode hors-ligne des terminaux ([P6](../../00-vision/principes-directeurs.md#p6--un-hôtel-ne-ferme-jamais)).

**Corollaire à retenir** : une panne de la plateforme éditeur ne doit **jamais** bloquer l'exploitation d'un établissement. La vérification des droits d'usage liés à la souscription ne peut pas dépendre d'un appel synchrone au niveau plateforme au moment d'un check-in ou d'un encaissement.

---

## 10. Liaisons avec les autres niveaux

| Sens | Ce qui circule | Forme |
|---|---|---|
| Éditeur → Groupe | Création du groupe, désignation du premier responsable | Acte administratif |
| Éditeur → Groupe | Plan souscrit, quotas, statut de souscription | Détermine ce que le groupe peut faire |
| Éditeur → Groupe | Validation ou refus motivé d'un établissement | Débloque ou non la mise en exploitation |
| Éditeur → Groupe | Alertes de quota, factures SaaS, relances | Notifications |
| Groupe → Éditeur | Demande de création d'établissement | Entre dans la file de validation |
| Groupe → Éditeur | Demande de support, accord d'accès | Ouvre un accès support |
| Établissement → Éditeur | Compteurs de consommation de quota | **Agrégés uniquement**, jamais le détail d'exploitation |
| Éditeur → Établissement | Accès support | Habilitation temporaire en lecture, jamais un contournement |

**Ce qui ne circule jamais** : les données d'exploitation d'un établissement vers le portail éditeur, hors accès support.

---

## 11. Écarts identifiés avec le code actuel

| # | Écart constaté | Gravité | Règle |
|---|---|---|---|
| **SA-É1** | La souscription est rattachée à l'**établissement**, pas au groupe. Aucune notion de quota d'établissements | **Élevée** | SA-2, SA-3 |
| **SA-É2** | La création d'un établissement est **directe et immédiate**, sans état d'attente ni validation | **Élevée** | SA-10, SA-11 |
| ~~SA-É3~~ | ✅ **Résolu le 11 août 2026 (D-045)** — l'accès de l'éditeur était un contournement global et permanent. Le bypass `is_platform_admin` a été retiré de `ScopeToCurrentEstablishment` : il n'existe plus **aucun** mécanisme d'accès, encadré ou non | — | D-045 |
| ~~SA-É4~~ | ✅ **Résolu le 11 août 2026 (D-045)** — la permission `platform.group.impersonate` a été retirée | — | D-045 |
| **SA-É5** | L'administration du groupe est **enfermée dans le portail éditeur** : c'est l'éditeur qui gère les groupes, pas leurs responsables | **Élevée** | [D-013](../../00-vision/journal-decisions.md#d-013--les-trois-niveaux-sont-structurellement-séparés-dans-le-code) |
| ~~SA-É6~~ | ✅ **Résolu le 17 août 2026 (D-047)** — l'écran « Enseignes » (lecture seule consolidée, arbitrage du 11 août 2026) est **retiré** du portail plateforme : plus aucun écran de niveau groupe (marques) n'y est exposé | — | D-047 |
| ~~SA-É7~~ | ✅ **Résolu** — le mécanisme de demande de support (file de tickets, réponse, changement de statut, sans accès aux données) est implémenté et fonctionnel côté API et écran. Reste une dette documentaire distincte, non bloquante : aucune règle numérotée ne fixe le cycle de vie du ticket (statuts, SLA, priorisation) — à écrire dans une prochaine fiche | — | D-045 |
| **SA-É8** | Aucune procédure de fin de vie d'un groupe client : résiliation, conservation, restitution, suppression | **Moyenne** | SA-9 |
| **SA-É9** | **Deux capacités commerciales structurantes sont absentes de l'écran.** Aucun écran d'invitation d'un groupe — le tunnel d'entrée commercial, cœur du modèle ([M7-10, M7-11](../modules/M07-abonnements-saas.md)) — et aucune **fiche souscription détaillée** : ni échéance, ni historique des changements, ni quota d'établissements, ni changement de forfait. `/platform/all-subscriptions` n'est qu'une liste, sans détail | **Élevée** | SA-1, SA-1ter, SA-5, §7 |
| **SA-É10** | **Plusieurs écrans cassent une démonstration en exploration libre.** `app/platform/roles/page.tsx` rend `PlatformRolesPage` sans l'envelopper dans `PlatformShell`, contrairement aux dix autres routes — la navigation disparaît entièrement au clic. `app/platform/audit-logs/page.tsx` affiche des identifiants techniques bruts, des noms de classes PHP et deux blocs `<pre>` de JSON brut (`old_values` / `new_values`) : la structure de la base est exposée directement à l'écran. `subscriptions/platform-all-subscriptions-page.tsx:81` déclenche la suspension d'un abonnement par un `window.prompt()` du navigateur (« Raison de la suspension (audit log) : »), sans confirmation ni gestion d'erreur, et affiche en sous-titre des noms de tables réelles (`subscriptions`, `establishments`, `plans`) | **Élevée** | [U41](../../03-developpement/ui-ux.md#11-ce-qui-est-interdit), [U6](../../03-developpement/ui-ux.md#2-ce-que-le-terminal-impose-et-que-le-bureau-nimpose-pas), [D-039](../../00-vision/journal-decisions.md#d-039--linterface-ne-parle-que-le-métier-hôtelier) |
| **SA-É11** | **Bug systématique cassant tous les messages d'erreur non-401.** Six écrans — `dashboard`, `tenants`, `groups`, `billing`, `validation`, `audit-logs` — appellent `friendlyApiMessage(error.message)` au lieu de `friendlyApiMessage(error)` : en passant une chaîne au lieu de l'objet, le code perd le statut HTTP et affiche toujours un message générique, y compris pour un droit refusé ou une panne serveur. Par ailleurs, **aucun état hors-ligne ni donnée-périmée n'existe nulle part sur ce portail** | **Moyenne** | [U39](../../03-developpement/ui-ux.md#8-le-vocabulaire-visible--linterface-ne-parle-que-le-métier), [ui-ux §4](../../03-developpement/ui-ux.md#4-les-états-obligatoires-de-tout-écran) |
| **SA-É12** | **Portail entièrement en français codé en dur.** L'infrastructure de traduction existe (`src/i18n/i18n.tsx`) et sert ailleurs dans le produit, mais aucun fichier de `src/features/platform/` ni `platform-shell.tsx` ne l'utilise : 100 % des chaînes du portail éditeur sont écrites en dur. S'y ajoutent des statuts techniques affichés bruts (`past_due`, `trialing`, `sso`, `sla_24_7`) et des références documentaires visibles à l'écran (« (SA-10) », « (D-048) », « Module 4 ») | **Moyenne** | [U17, U32](../../03-developpement/ui-ux.md#7-langue-montants-formats), U41 |

| **SA-É13** *(nouveau)* | **Un rôle personnalisé composé sur `/platform/roles` (D-046/ADR-0037) ne pouvait être attribué à personne** — `VendorStaffAction`/`UpdateVendorStaffInput`/`InviteVendorStaffInput` n'acceptaient qu'un `VendorRole` catalogue (5 valeurs figées) ; la composition libre plateforme restait décorative, exactement le risque qu'ADR-0037 §5 signalait. Les `authorize()` de `InviteVendorStaffRequest`/`UpdateVendorStaffRequest` comparaient en outre `vendor_role === 'super_admin'` en dur, bloquant même un membre détenant `platform.team.*` via un rôle personnalisé | **Élevée** | ✅ **Fermé (23 août 2026, Chantier 26)** — `invite()`/`updateRole()` acceptent désormais soit `vendor_role` (catalogue) soit `role_id` (personnalisé, `scope=platform`), jamais les deux (`prohibits` de part et d'autre). `syncPlatformUserRole()` rattache `user_roles` au rôle réellement choisi ; pour un rôle personnalisé, la colonne legacy `vendor_role` reste `null` (source de vérité déplacée, ADR-0037 §3.1). `authorize()` des deux Requests délègue à `PermissionChecker::can($user, 'platform.team.invite'|'update_role')`. `/platform/team` (front) gate désormais ses actions par `useHasPermission` et propose les rôles personnalisés dans son sélecteur. Vérifié par exécution réelle (tinker, cycle complet création → attribution custom → bascule catalogue → vérification `effectivePermissions`, cleanup). Nettoyage attenant : middleware mort `EnsureVendorRole`/alias `vendor` supprimé (aucune route ne le référençait plus depuis la migration `vendor:*` → `require.permission:platform.*`) ; doublon `features/platform/roles/platform-roles-page.tsx` (395 lignes, non importé) supprimé. **Dette non traitée** : la colonne `users.vendor_role` reste en base à titre transitoire (ADR-0037 §5, hors périmètre de ce lot) ; SA-É10 (`/platform/roles` hors `PlatformShell`) n'a pas été retouché. |

*SA-É9 à SA-É12 relevés le 20 août 2026, audit de fondation du portail plateforme, écran par écran, avant démonstration externe. SA-É13 relevé et fermé le 23 août 2026, Chantier 26.*

---

## 12. Zones ouvertes — arbitrages demandés

*Questions tranchées* : le mandat de mise en service ([D-014](../../00-vision/journal-decisions.md#d-014--mandat-de-mise-en-service--laccompagnement-à-linstallation-est-une-habilitation-pas-une-exception)), le sort d'un groupe résilié ([D-015](../../00-vision/journal-decisions.md#d-015--la-résiliation-coupe-laccès-sans-supprimer-les-données)), la portée des quotas ([D-016](../../00-vision/journal-decisions.md#d-016--les-quotas-de-notifications-et-de-stockage-sont-globaux-au-groupe)) et le point d'entrée en libre-service ([D-023](../../00-vision/journal-decisions.md#d-023--lentrée-dans-la-plateforme-est-en-libre-service--le-propriétaire-crée-son-groupe-et-son-premier-établissement)).

### Q1 — Durée maximale de conservation après résiliation

[D-015](../../00-vision/journal-decisions.md#d-015--la-résiliation-coupe-laccès-sans-supprimer-les-données) a tranché : la résiliation coupe l'accès sans supprimer les données. Une conservation **sans limite** entre toutefois en tension avec le principe RGPD de limitation de la durée de conservation.

Il reste à fixer **contractuellement** une durée maximale et les modalités de restitution au client. Sujet commercial autant que technique. **À régler avant toute mise en production commerciale.**

### Q2 — Un dépassement de quota peut-il bloquer une opération d'exploitation ?

J'ai posé SA-17 : jamais pour une opération critique — check-in, encaissement, facturation. Le blocage ne peut porter que sur des fonctions non critiques (envoi de notifications non essentielles, dépôt de nouveaux documents). Confirme, ou dis-moi où tu places la limite.

### Q3 — Que devient une invitation non utilisée ?

Une invitation est nominative, à durée limitée, révocable et à usage unique (SA-1ter). Reste à fixer sa durée de validité par défaut, ce qui se passe à son expiration (relance automatique, réémission manuelle, abandon), et si le prospect peut demander lui-même sa réémission. Sujet mineur, à préciser dans la fiche M7.

---

## Documents liés

- [Processus du niveau Super Admin](processus.md)
- [Niveau Groupe](../niveau-groupe/) *(lot 5)*
- [Niveau Établissement](../niveau-etablissement/) *(lot 6)*
- [Modèle multi-tenant](../../02-architecture/multi-tenant.md) · [Permissions](../../02-architecture/permissions.md) · [Séparation des portails](../../02-architecture/separation-des-portails.md)
