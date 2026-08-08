# M42 — Intelligence artificielle

> ## ⏹ Hors périmètre V1
> Les trois cas d'usage prioritaires des cahiers des charges sont **inopérants dans le contexte actuel** ([D-037](../../00-vision/journal-decisions.md#d-037--périmètre-des-modules-transverses--trois-réductions-deux-reports-une-priorité)).
> Aucun développement n'est engagé.

> **Statut** : lot 16 — soumis à validation

---

## Objectif d'origine

> Assister la prise de décision et automatiser certaines tâches, en priorisant les cas d'usage à retour sur investissement démontré.

## Pourquoi il est hors périmètre — cas d'usage par cas d'usage

Les cahiers des charges retenaient trois cas prioritaires. Aucun n'est opérant aujourd'hui.

| Cas d'usage prioritaire | Verdict | Raison |
|---|---|---|
| **Tarification dynamique assistée** | Inopérant | Une prévision d'occupation suppose plusieurs saisons d'historique. Sur un établissement qui démarre, la recommandation **produit du bruit** — et une recommandation fausse validée par un revenue manager coûte de l'argent réel |
| **Assistant conversationnel client** | Sans objet | Le client ne se connecte pas au système ([D-029](../../00-vision/journal-decisions.md#d-029--le-client-hébergé-ne-se-connecte-pas-au-système)). Il n'existe aucun canal où l'assistant pourrait s'adresser à lui |
| **Scoring et segmentation comportementale** | Inopérant | Un score de propension calculé sur trois séjours n'a **aucune valeur prédictive**. Il discrédite la fonctionnalité auprès de l'utilisateur, durablement |

La roadmap secondaire des specs — optimisation des tournées de ménage, prévision des besoins d'achat, détection de fraude, assistance à la réponse aux avis — suppose les mêmes volumes de données, absents pour les mêmes raisons.

**Le raisonnement en une phrase** : ce module ne manque pas de technologie, il manque de **données**. Et les données viendront de l'exploitation des autres modules — c'est donc les construire qui prépare M42, pas le construire lui.

---

## Les règles qui restent valides, même sans le module

Ces trois règles sont des **principes**, pas des fonctionnalités. Elles s'appliquent dès qu'une recommandation automatique apparaît quelque part dans le produit, y compris hors de M42.

| # | Règle | Source |
|---|---|---|
| **M42-1** | **Aucune décision tarifaire ou opérationnelle générée automatiquement n'est appliquée sans validation humaine.** L'IA reste une aide à la décision, jamais une automatisation totale | Specs V1 M42, confirmé — [P11](../../00-vision/principes-directeurs.md#p11--lia-propose-lhumain-décide) |
| **M42-2** | Toute recommandation est accompagnée d'une **explication compréhensible par un utilisateur non technique** | Specs V1 M42, confirmé |
| **M42-3** | Le choix de l'utilisateur — validé, ajusté, rejeté — est **conservé**, et sert à améliorer les recommandations ultérieures | Specs V1 M42, confirmé |

**M42-1 vaut déjà aujourd'hui** : elle encadre les règles de rendement automatiques de [M8-12](M08-tarification.md#rendement-et-dynamisme) et les scores de propension de [M24-18](M24-crm-cdp.md#comportement-et-segmentation), qui existent conceptuellement sans être de l'intelligence artificielle. Le principe est plus large que le module.

---

## Ce que la réactivation exigerait

| # | Exigence | État |
|---|---|---|
| **M42-R1** | Un **historique d'exploitation** d'au moins deux saisons complètes, sur plusieurs établissements | Aucun établissement en production |
| **M42-R2** | Des **données fiables** : occupation, prix effectivement pratiqués, annulations, no-shows | Dépend de M9, M14, M30, aujourd'hui incomplets |
| **M42-R3** | Une **explicabilité** réelle de chaque recommandation (M42-2) | À concevoir |
| **M42-R4** | Un **canal client** pour l'assistant conversationnel | Bloqué par [D-029](../../00-vision/journal-decisions.md#d-029--le-client-hébergé-ne-se-connecte-pas-au-système) |
| **M42-R5** | Un cadre de traitement des données personnelles pour tout profilage | Dépend de [M4](M04-administration-securite.md) |

---

## Liaisons — si le module était réactivé

| Sens | Module | Ce qui circulerait |
|---|---|---|
| M42 ↔ M8 | Tarification | Recommandation tarifaire, soumise à validation |
| M42 → M24 | CRM | Scoring et segmentation comportementale |
| M42 → M15 | Housekeeping | Optimisation des tournées |
| M42 → M33, M34 | Achats, Stocks | Prévision des besoins |
| M42 → M27 | Réputation | Assistance à la réponse aux avis |
| M42 ← **tous** | — | L'historique d'exploitation, matière première du module |

---

## Comportement hors-ligne

**Sans objet.** Un calcul de recommandation est serveur par nature, et n'a jamais de criticité opérationnelle — c'est précisément ce qui le distingue des modules d'exploitation.

---

## Écarts avec le code actuel

> **Le module n'existe pas — c'est conforme à la décision.**

Un seul point de vigilance :

| # | Point de vigilance | Statut |
|---|---|---|
| **M42-É1** | Les **scores de propension** existent déjà comme champs sur le profil client, sans être calculés. Un champ vide est préférable à un champ faux — mais il ne doit **jamais** être affiché comme une donnée fiable tant qu'il ne l'est pas | Ouvert — [M24-É8](M24-crm-cdp.md#écarts-avec-le-code-actuel) |

---

## Zones ouvertes

**Q1 — Quel serait le premier cas d'usage réellement rentable ?** *Ma position : aucun des trois cas prioritaires des specs.* Le plus prometteur serait la **prévision des besoins d'achat** — elle repose sur des consommations, données déjà structurées par [M34](M34-stocks.md), qui est le module le mieux conçu du système, et son erreur coûte peu. À l'inverse, une erreur de tarification coûte immédiatement du chiffre d'affaires.

**Q2 — Faut-il conserver les champs de score en attendant ?** *Ma recommandation : les conserver mais ne jamais les afficher tant qu'ils ne sont pas calculés.* Un score affiché à zéro ou vide sera interprété comme une information par l'utilisateur.

**Q3 — Quand reconsidérer ?** *Ma recommandation : après deux saisons d'exploitation réelle sur au moins trois établissements.* Avant, la question n'est pas technique — il n'y a simplement rien à apprendre.
