# Conventions et gouvernance

> **Statut** : lot 18 — soumis à validation
> **Dernière mise à jour** : 8 août 2026
> **Portée** : toute session de développement, humaine ou assistée

---

## 1. Objet de ce document

Définir **ce qui doit être respecté** dans l'organisation du code et la conduite du travail. Pas comment le coder — les technologies changent, ces règles non.

Ce document ne remplace pas [separation-des-portails.md](separation-des-portails.md), qui définit **où sont les frontières**. Celui-ci définit **comment on travaille à l'intérieur**.

---

## 2. Le vocabulaire fait loi

**Règle C1** — Un concept porte le nom que lui donne le [glossaire](../04-glossaire.md), dans le code comme dans les échanges. Un terme absent du glossaire ne s'introduit pas sans y être ajouté.

**Règle C2** — La numérotation **M1 → M42** est le repère commun. Un domaine de code, une fiche, une discussion désignent le même module par le même numéro. La numérotation ne change jamais ([D-002](../00-vision/journal-decisions.md#d-002--référentiel-figé-à-42-modules-numérotation-définitive)).

**Règle C3** — Les termes bannis du [glossaire §10](../04-glossaire.md#10--termes-à-ne-plus-employer) ne réapparaissent pas dans le code. En particulier, **« tenant » désigne toujours l'établissement**, jamais le groupe — c'est la source principale de dérive du modèle.

---

## 3. Organisation du code

**Règle C4** — Le code est organisé **par domaine métier**, aligné sur les 42 modules, jamais par couche technique. Un intervenant qui cherche les réservations trouve un domaine « Réservation », pas un dossier de contrôleurs.

**Règle C5** — Un domaine de code correspond à **un module** ou à un regroupement explicitement documenté. Un domaine sans fiche module correspondante est une anomalie.

**Règle C6** — Les frontières entre les trois niveaux sont **structurelles** ([P14](../00-vision/principes-directeurs.md#p14--la-séparation-des-trois-niveaux-est-structurelle-pas-seulement-conceptuelle)). Le socle partagé ne connaît aucun niveau et ne prend aucune décision d'autorisation.

---

## 4. Où vit une règle métier

C'est la convention la plus violée dans le code actuel, et celle qui coûte le plus cher.

**Règle C7** — Une règle métier vit dans une **unité de traitement à responsabilité unique**, testable **sans interface et sans requête réseau**.

**Règle C8** — Un point d'entrée — contrôleur, écran, tâche planifiée — **valide son entrée, délègue, et restitue**. Il ne décide pas.

**Règle C9** — Une règle métier n'est **jamais** implémentée deux fois : ni une fois par niveau, ni une fois par mode d'usage, ni une fois côté interface et une fois côté service. Une règle dupliquée diverge toujours.

**Comment on vérifie** : toute règle numérotée d'une fiche module doit pouvoir être démontrée par un test qui n'ouvre aucune interface. Si c'est impossible, la règle est au mauvais endroit.

> **Écart de référence** : la logique de check-in et de check-out vit aujourd'hui dans un contrôleur de plus de 300 lignes ([M14-É5](../01-metier/modules/M14-check-in-check-out.md#écarts-avec-le-code-actuel)). Aucune de ses règles n'est vérifiable isolément.

---

## 5. Conventions de données

Non négociables, quelle que soit la technologie.

| # | Règle | Pourquoi |
|---|---|---|
| **C10** | Toute donnée d'exploitation porte l'**identité de son établissement propriétaire** | [P1](../00-vision/principes-directeurs.md#p1--létablissement-est-le-tenant) |
| **C11** | L'**isolation est appliquée à deux niveaux indépendants** : la couche applicative et le stockage. Un oubli dans l'une ne suffit jamais à laisser fuir | [multi-tenant §3](multi-tenant.md#3-la-règle-disolation-fondamentale) |
| **C12** | Les identifiants sont **générables côté terminal**, sans risque de collision — condition du fonctionnement hors-ligne | [offline](offline-powersync.md) |
| **C13** | Les données client et financières ne sont **jamais supprimées physiquement** | [P8](../00-vision/principes-directeurs.md#p8--rien-ne-disparaît) |
| **C14** | Toute donnée productible hors-ligne porte l'identité du **terminal** et de l'**utilisateur**, et les conserve après synchronisation | [ET-19](../01-metier/niveau-etablissement/README.md#terminaux) |
| **C15** | **Un solde ne s'écrit jamais.** On écrit des faits, on calcule le solde | [M34](../01-metier/modules/M34-stocks.md#le-principe-fondateur--solde-recalculé-jamais-décrémenté) |
| **C16** | Le **nombre de décimales et la règle d'arrondi sont des propriétés de la devise**, jamais des constantes | [D-027](../00-vision/journal-decisions.md#d-027--premier-marché--le-cameroun), [D-032](../00-vision/journal-decisions.md#d-032--arrondi-monétaire-au-multiple-de-25-en-franc-cfa) |
| **C17** | Toute opération financière porte une **clé d'idempotence** | [P7](../00-vision/principes-directeurs.md#p7--largent-est-sacré) |
| **C18** | Les données personnelles sensibles sont **chiffrées**, et leur consultation journalisée | [M4-30](../01-metier/modules/M04-administration-securite.md#protection-des-données-personnelles) |

**C15 mérite d'être souligné** : c'est la convention qui, appliquée partout, supprimerait le besoin de résoudre des conflits sur les chambres, les créneaux de spa et les points de fidélité. Un seul module l'applique aujourd'hui.

---

## 6. Événements métier

**Règle C19** — Toute action métier significative **émet un événement**. C'est le langage commun des automatisations, des notifications et du décisionnel.

**Règle C20** — Un module émetteur **ne connaît pas ses consommateurs**. Ajouter une réaction à un événement ne modifie jamais le module qui l'émet.

**Règle C21** — Un événement porte l'**horodatage du fait**, jamais celui de son traitement. Un événement survenu hors-ligne conserve son heure d'origine à la synchronisation ([M41-15](../01-metier/modules/M41-notifications.md#hors-ligne)).

**Règle C22** — Tout traitement lourd déclenché par un événement est **asynchrone** — jamais dans la réponse à l'utilisateur, et **jamais** dans une remontée de synchronisation hors-ligne, qui doit répondre vite.

---

## 7. Erreurs

**Règle C23** — Les erreurs métier portent un **code stable**, jamais interprété depuis un message. Un message change ; un code non.

**Règle C24** — Une erreur métier est **nommée par son cas**, pas par sa cause technique. « Chambre non attribuable » est exploitable ; « contrainte violée » ne l'est pas.

**Règle C25** — Une règle métier refusée produit une erreur **explicite et actionnable** par l'utilisateur. Un refus silencieux est un défaut.

---

## 8. Ce qui doit être prouvé par des tests

Non pas « il faut des tests », mais **quoi** doit être démontré.

| # | Ce qui doit être prouvé | Pourquoi |
|---|---|---|
| **C26** | Chaque **règle numérotée** d'une fiche module | C'est la définition même de la conformité au cadre |
| **C27** | L'**isolation entre établissements** — qu'un accès croisé échoue | [P1](../00-vision/principes-directeurs.md#p1--létablissement-est-le-tenant). C'est le test dont l'absence coûte le plus cher |
| **C28** | La **non-transitivité des droits** — qu'un rôle groupe n'ouvre aucun accès d'exploitation | [P4](../00-vision/principes-directeurs.md#p4--un-droit-à-un-niveau-nen-accorde-jamais-un-autre) |
| **C29** | L'**idempotence** : rejouer une écriture produit le même état final | [P7](../00-vision/principes-directeurs.md#p7--largent-est-sacré) |
| **C30** | La **synchronisation après coupure longue**, sans duplication ni perte | [D-025](../00-vision/journal-decisions.md#d-025--autonomie-hors-ligne--fenêtre-de-travail-de-48-h-file-dattente-sans-limite) |
| **C31** | Les **frontières structurelles** — qu'aucune partie n'en référence une autre | [separation §7](separation-des-portails.md#7-comment-on-vérifie) |
| **C32** | Les **parcours complets** de la chaîne du séjour, de bout en bout | [liaisons §2.1](../01-metier/liaisons-modules.md#21-la-chaîne-du-séjour--celle-qui-produit-le-revenu) |

---

## 9. Gouvernance du travail

**Règle C33** — Toute décision d'architecture nouvelle **s'écrit avant de se coder**, sous forme d'ADR : contexte, options envisagées, décision, conséquences.

**Règle C34** — Toute décision de **cadrage métier ou de périmètre** s'inscrit au [journal des décisions](../00-vision/journal-decisions.md). On ne réécrit jamais une entrée : on en ajoute une qui la supersède.

**Règle C35** — Un écart constaté entre le code et une fiche module est **un défaut du code**, jamais une mise à jour de la documentation ([D-001](../00-vision/journal-decisions.md#d-001--la-documentation-docs-devient-la-référence-obligatoire-au-dessus-du-code-et-des-specs)).

**Règle C36** — Une règle métier ne s'introduit pas par déduction personnelle. On signale l'ambiguïté, on propose des options argumentées, le porteur produit arbitre ([P12](../00-vision/principes-directeurs.md#p12--une-règle-métier-a-une-source-déclarée)).

**Règle C37** — Une fiche module est **mise à jour en même temps** que le code qu'elle décrit, dans le même lot de travail. Une documentation mise à jour « plus tard » ne l'est jamais.

---

## 10. Les interdits

| # | Interdit | Fondement |
|---|---|---|
| **C38** | Une condition portant sur l'identité d'un établissement, d'un groupe ou d'une marque | [P9](../00-vision/principes-directeurs.md#p9--la-personnalisation-est-de-la-donnée-jamais-du-code) |
| **C39** | Une branche, un fork ou un déploiement spécifique par client | P9 |
| **C40** | Une règle qui varie d'un hôtel à l'autre codée en dur — horaire, taux, délai, seuil | P9 |
| **C41** | Un mécanisme transversal qui neutralise le cloisonnement | [X2](separation-des-portails.md#5-les-cinq-interdits) |
| **C42** | Un module métier qui connaît un prestataire nommé | [L4](../01-metier/liaisons-modules.md#5-cloisonnement--ce-qui-ne-circule-jamais) |
| **C43** | Une opération d'exploitation dépendant d'un appel synchrone au groupe ou à la plateforme | [ET-20](../01-metier/niveau-etablissement/README.md#exploitation-et-continuité) |
| **C44** | Une résolution de conflit par écrasement sur une donnée financière | [P7](../00-vision/principes-directeurs.md#p7--largent-est-sacré) |
| **C45** | Une action tracée au nom du client alors qu'elle a été faite par l'éditeur | [A14](permissions.md#8-laccès-support-de-léditeur) |

---

## 11. Écarts constatés avec le code actuel

| # | Écart de convention | Règle | Gravité |
|---|---|---|---|
| ~~**C-É1**~~ | ~~Règles métier dans des contrôleurs volumineux — check-in, check-out, caisse~~ — **fermé pour la caisse (chantier 5, 19 août 2026 — voir [M31-É2](../01-metier/modules/M31-caisse.md#écarts-avec-le-code-actuel)) et pour check-in/check-out (Chantier 8, 22 août 2026 — voir [M14-É5](../01-metier/modules/M14-check-in-check-out.md#écarts-avec-le-code-actuel))**. `CheckInOutController` reste à 315 lignes (orchestration de plusieurs Actions par opération, pas une règle métier supplémentaire identifiée) — le seuil de lignes n'est pas atteint littéralement, la substance de C7/C8 l'est | C7, C8 | ~~Élevée~~ |
| **C-É2** | **Deux modèles d'habilitation concurrents** sans règle de préséance | C1, C9 | **Élevée** |
| ~~**C-É3**~~ | ~~Deux points d'entrée concurrents pour la caisse~~ — **fermé (chantier 5, 19 août 2026)**, voir [M31-É1](../01-metier/modules/M31-caisse.md#écarts-avec-le-code-actuel) | C9 | ~~Élevée~~ |
| **C-É4** | Décimales et devise **figées** dans le stockage, contre C16 | C16 | **Élevée** |
| **C-É5** | Chiffrement des données sensibles **déclaré mais non appliqué** | C18 | **Élevée** |
| **C-É6** | Un domaine de code sans fiche module correspondante, et inversement | C5 | Moyenne |
| **C-É7** | Résolution de conflit **uniforme** par écrasement, y compris sur l'argent | C44 | **Critique** |
| **C-É8** | Aucun test d'isolation croisée entre établissements | C27 | **Élevée** |
| ~~**C-É9**~~ | ~~`RequirePermission::resolvePerimeterId()` traitait `{id}` (nom de paramètre de route le plus courant du dépôt) comme le périmètre d'habilitation~~ — **fermé (23 août 2026)**. Conséquence vivante avant correctif : toute permission `establishment.*`/`group.*` gatée sur une route à `{id}` (au lieu de `{establishmentId}`/`{groupId}`) résolvait un périmètre qui n'était l'identifiant d'aucun rattachement de rôle réel — refus systématique, y compris pour un rôle disposant réellement de la permission. Touchait `GET establishment/rooms/{id}`, `GET establishment/folios/{id}` et toute route au même patron (`show`, `lines`, `audit`, ...) à travers le dépôt — trouvé en construisant la surface de lecture du Folio (M30-É13). `$expectedScope` (le paramètre qui aurait dû piloter la résolution) était reçu par la méthode mais jamais lu. Corrigé : le périmètre établissement/groupe vient du contexte de requête déjà posé par `ScopeToCurrentEstablishment`/`EnsureGroupContext`, ou du paramètre de route nommé explicitement (`{establishmentId}`/`{groupId}`) — jamais d'un `{id}` générique | C9 | ~~Critique~~ |

---

## Documents liés

- [Séparation des portails](separation-des-portails.md) — où sont les frontières
- [Principes directeurs](../00-vision/principes-directeurs.md) · [Glossaire](../04-glossaire.md)
- [Liaisons entre modules](../01-metier/liaisons-modules.md) · [ADR](../decisions/)
