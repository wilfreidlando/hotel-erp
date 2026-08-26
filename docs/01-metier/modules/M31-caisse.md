# M31 — Caisse

> **Statut** : lot 14 — soumis à validation
> **Prérequis** : [M30](M30-facturation.md), [M19](M19-point-de-vente.md), [M32](M32-comptabilite.md)

---

## Objectif

> Garantir que **l'argent physique compté à la fin d'un service correspond à ce que le système a enregistré** — et que tout écart est expliqué par quelqu'un.

## Niveaux concernés

**Établissement uniquement.** Le groupe consolide les écarts de caisse comme indicateur de contrôle interne, jamais les mouvements.

---

## Règles métier

### Cycle d'une session

| # | Règle | Source |
|---|---|---|
| **M31-1** | Une session de caisse s'ouvre avec un **fond de caisse déclaré** | Specs V1 M31, confirmé |
| **M31-2** | Une session est rattachée à un **caissier**, un **point d'encaissement** et un **shift** | Déduit du métier, à valider |
| **M31-3** | En fin de service, la caisse est **comptée physiquement** et comparée au solde théorique du système | Specs V1 M31, confirmé |
| **M31-4** | Tout **écart** est déclaré et justifié | Specs V1 M31, confirmé |
| **M31-5** | Un écart supérieur au **seuil paramétré** exige une **validation managériale** | Specs V1 M31, confirmé |
| **M31-6** | Le validateur d'un écart n'est jamais le caissier | Tranché — [A10](../../02-architecture/permissions.md#6-seuils-de-validation-managériale) |
| **M31-7** | Une session close est **immuable**. Une correction passe par une écriture d'ajustement tracée | Tranché — [P8](../../00-vision/principes-directeurs.md#p8--rien-ne-disparaît) |
| **M31-8** | Un **rapport de clôture** est produit à la fermeture, détaillant les mouvements par moyen de paiement | Déduit du code, confirmé conforme aux usages |

### Mouvements

| # | Règle | Source |
|---|---|---|
| **M31-9** | L'historique complet des mouvements de caisse est conservé | Specs V1 M31, confirmé |
| **M31-10** | Chaque mouvement porte son **moyen de paiement**, son origine et son horodatage | Déduit de M31-8, à valider |
| **M31-11** | Les **entrées et sorties d'espèces hors encaissement** — appoint, prélèvement, dépôt en coffre — sont enregistrées comme mouvements distincts | Déduit du métier, à valider — voir Q1 |
| **M31-12** | Le **rendu de monnaie** respecte les coupures réellement disponibles. En franc CFA, le total à payer étant arrondi au multiple de 25, le rendu l'est aussi | Tranché — [D-032](../../00-vision/journal-decisions.md#d-032--arrondi-monétaire-au-multiple-de-25-en-franc-cfa) |

### Rapprochement

| # | Règle | Source |
|---|---|---|
| **M31-13** | Les sessions closes alimentent le **rapprochement comptable** | Specs V1 M31, confirmé |
| **M31-14** | Un encaissement électronique **en attente de confirmation** n'entre pas dans le solde théorique de la session | Tranché — [M30-20](M30-facturation.md#paiement-et-créances) |
| **M31-15** | Une session ne peut être close tant qu'un encaissement en attente n'est pas résolu **ou** explicitement reporté sur la session suivante | Déduit de M31-14, à valider — voir Q2 |

---

## Le point qui rend ce module difficile

> **Une caisse compte de l'argent physique. Le système compte des enregistrements. Les deux divergent toujours un peu.**

Ce qui compte n'est pas d'empêcher l'écart — c'est impossible — mais de le **rendre visible, expliqué et validé**. Un module de caisse qui masque les écarts est pire qu'aucun module : il donne une fausse assurance.

Corollaire : **le comptage physique fait foi**. En cas de divergence, c'est le système qui s'ajuste par une écriture d'écart, jamais le comptage qu'on corrige.

---

## Données manipulées

| Entité | Rôle |
|---|---|
| **Session de caisse** | Ouverture, fond déclaré, caissier, point d'encaissement, état |
| **Mouvement** | Encaissement, appoint, prélèvement, dépôt — avec moyen et horodatage |
| **Comptage** | Décompte physique en fin de service, par coupure |
| **Écart** | Différence constatée, avec son motif et son validateur |
| **Rapport de clôture** | Synthèse par moyen de paiement |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M31 ← M30 | Facturation | Règlements de factures |
| M31 ← M19, M20, M21 | Points de vente | Encaissements directs |
| M31 → M32 | Comptabilité | Rapprochement et écritures de caisse |
| M31 ← M5 | Intégrations | Confirmation d'encaissement électronique |
| M31 → M41 | Notifications | Écart à valider · session non close |
| M31 → M40 | BI | Répartition par moyen de paiement, écarts consolidés |
| M31 ← M35 | RH | Shift et caissier affecté |

---

## Comportement hors-ligne

**Hors-ligne complet — classe C** ([offline §5.1](../../02-architecture/offline-powersync.md#51-modules-hors-ligne-complet)).

**Justification** : ouvrir une caisse, encaisser, compter et clore sont des **opérations locales par nature**. Le comptage physique se fait sur place, avec ou sans réseau. Une caisse qui ne peut pas se clore parce que le réseau est tombé bloque la relève d'équipe.

| Fonction | Mode |
|---|---|
| Ouvrir une session avec fond déclaré | **Hors-ligne** |
| Encaisser en espèces | **Hors-ligne** |
| Enregistrer un mouvement d'espèces | **Hors-ligne** |
| Compter et clore | **Hors-ligne** |
| Déclarer un écart | **Hors-ligne** |
| **Valider un écart au-delà du seuil** | **Hors-ligne** si le responsable est présent et s'authentifie sur le terminal ; sinon en ligne |
| Rapprocher en comptabilité | **En ligne** |

**Stratégie de conflit** : rapprochement à la reconnexion, **le comptage physique faisant foi**. Deux sessions ne peuvent pas porter sur la même caisse au même moment — il n'y a donc pas de conflit, seulement une remontée.

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Ouvrir et clore une session | Caissier, réceptionniste |
| Encaisser | Caissier, réceptionniste, serveur |
| Compter | Caissier |
| Déclarer un écart | Caissier |
| **Valider un écart au-delà du seuil** | Chef de réception, directeur — jamais le caissier |
| Effectuer un prélèvement ou un dépôt | Chef de réception, directeur — tracé |
| Consulter les écarts consolidés | Direction, comptabilité, groupe |

---

## Écarts avec le code actuel

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M31-É1** | **Deux points d'entrée concurrents** pour la caisse : un circuit rattaché aux points de vente et un autre rattaché à la facturation. Deux chemins pour la même opération, sans règle de préséance | **Élevée** | **Résolu le 19 août 2026** (chantier 5, Lot 4). Un troisième doublon existait en réalité côté client (`PosClient`, `BillingClient`, `CheckInClient`) — un seul avait un appelant réel (`PosClient` → `establishment/pos/cash-session/*`, `cash-session-page.tsx`), vérifié par recherche exhaustive. Les deux autres (route `establishment/billing/cash-sessions/*` incluse) supprimés, backend et client, plutôt que conservés « au cas où » (ADR-0050 §2.8) |
| **M31-É2** | La logique vit dans les **contrôleurs**, sans action métier testable isolément | **Élevée** | **Résolu le 19 août 2026** (chantier 5, Lot 4). Extraite dans `App\Domain\Cash` (`OpenCashSessionAction`, `CloseCashSessionAction`), testable sans HTTP. Au passage, corrigé un vrai bug de calcul : le doublon `BillingController` figeait `closing_theoretical` à `opening_float` sans jamais sommer les encaissements réels — l'écart constaté était faux dès la première vente. Le calcul conservé (celui de `PosController`) somme les paiements CASH sur la fenêtre réelle de la session (`opened_at` → maintenant), pas seulement sur la journée calendaire de l'ouverture (l'ancien `whereDate` aurait manqué les paiements passés minuit sur une session de nuit) |
| **M31-É3** | Aucun **seuil d'écart** relié à un circuit de validation | **Élevée** | ✅ **Fermé (Chantier Settlement, 25 août 2026)** — `CashThresholdGuard` (PR #4.1) consulte `RoleThreshold` pour `establishment.cashier.close_session` (type `amount`). Au-delà du seuil, la clôture exige un validateur portant `director` (par défaut). Seuil seedé par `DefaultConfigurationSeeder` à 5 000 XAF (D-081). Le `CloseCashSessionAction` intègre le guard dans la transaction — la clôture et la validation engagent ensemble ou annulent ensemble. |
| **M31-É4** | Aucun **comptage par coupure** : l'écart est déclaré sans détail du décompte physique | **Moyenne** | ✅ **Fermé (Chantier Settlement, 25 août 2026)** — table `cash_session_denominations` (PR #4.2) stocke un row par (`cash_session_id`, `denomination_value`, `count`). `DeclareCashCountAction` crée/upsert idempotent. Le comptage total se reconstitue depuis la somme `count × denomination_value`. |
| **M31-É5** | Aucun mouvement d'espèces hors encaissement — appoint, prélèvement, dépôt en coffre | **Moyenne** | ✅ **Fermé (Chantier Settlement, 25 août 2026)** — table `cash_session_movements` (PR #4.2) avec `direction` (IN / OUT) et `kind` (OPENING_FLOAT, TOPUP, WITHDRAWAL, SAFE_DROP, SAFE_PICKUP, ADJUSTMENT). `DeclareCashMovementAction` enregistre chaque mouvement, pris en compte dans `closing_theoretical`. |
| **M31-É6** | Aucune prise en compte des encaissements **en attente** dans le solde théorique | **Élevée** | Tranché — M31-14, M31-15 |
| **M31-É7** | L'**immutabilité** d'une session close n'est pas garantie | **Élevée** | Tranché — M31-7 |
| **M31-É8** | Aucun arrondi ni rendu de monnaie au multiple de 25 | **Élevée** | ✅ Partiellement fermé (25 août 2026) — `SettlementService::settle()` applique `Currency::roundTotal()` (D-032) sur chaque paiement encaissé par la caisse, avec la ligne d'arrondi explicite accumulée sur `cash_sessions.rounding_adjustment_cents` (migration `2026_08_25_100000_add_rounding_adjustment_to_fb_aggregates`). **Reste hors-périmètre** : le rendu de monnaie (multiple de 25) et le comptage par coupure ne sont pas encore câblés — Vague ultérieure. |
| **M31-É9** | Le hors-ligne n'est pas opérationnel | **Élevée** | **Partiellement résolu le 19 août 2026** (chantier 5, Lot 4). Ouverture et clôture de session portent désormais une clé d'idempotence réelle (`idempotency_key`, `close_idempotency_key`) — un rejeu après coupure retrouve la même session plutôt que d'en ouvrir/clore une seconde, prouvé par 6 tests Pest. **Ce qui reste non couvert** : aucun écran Terminal de caisse n'existe (l'unique écran, `cash-session-page.tsx`, est back-office/en ligne) — la preuve est serveur uniquement, pas un parcours hors-ligne réel bout en bout. `powersync-cash-sessions.repository.ts` n'a pas été construit : sans écran consommateur, ç'aurait été un fichier spéculatif sans preuve possible (`.claude/rules` — ne pas construire au-delà du besoin prouvable) |

**Ce qui est conforme** : une entité session de caisse existe · ouverture, clôture et rapport de clôture sont exposés · la session est rattachée à un établissement.

> **Audit UX du 25 août 2026** : voir [`audit-ux-fb-service-2026-08-25.md` §12.10 / §12.11](../audit-ux-fb-service-2026-08-25.md#12-décisions-arbitrées-25-août-2026) pour les décisions sur la **sidebar non filtrée** (rejeter 403 backend) et l'**absence de switch d'établissement** (un seul tenant actif par session, conforme D-027 Cameroun). Le workspace `cash-session-page.tsx` est complet : fond, comptage par coupure (M31-4), mouvements (M31-5), clôture avec seuil (M31-3), rendu arrondi (M31-8). Le sidebar `/cash` et `/cash/movements` ont des routes dédiées (F7 — corrigé).

---

## Zones ouvertes

**Q1 — Les mouvements d'espèces hors encaissement sont-ils suivis ?** Appoint de fond, prélèvement en cours de service, dépôt en coffre. *Ma recommandation : oui, comme mouvements typés distincts.* Sans eux, tout écart devient inexplicable, et le module perd son objet.

**Q2 — Peut-on clore une session avec un encaissement en attente ?** Le Mobile Money confirme parfois avec plusieurs minutes de retard. *Ma recommandation : autoriser la clôture en **reportant explicitement** l'encaissement en attente sur la session suivante, avec trace.* Bloquer la relève d'équipe pour une confirmation qui traîne n'est pas tenable.

**Q3 — Une caisse est-elle par utilisateur ou par point d'encaissement ?** Les deux modèles existent : caisse nominative (chaque caissier a la sienne) ou caisse de poste (plusieurs caissiers se succèdent). *Ma recommandation : par **point d'encaissement**, avec le caissier responsable de la session en cours* — cela correspond à la réalité d'une réception où plusieurs personnes encaissent sur le même tiroir, et cela rend le comptage de relève possible.
