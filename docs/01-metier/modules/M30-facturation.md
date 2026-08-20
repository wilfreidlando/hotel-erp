# M30 — Facturation

> **Statut** : lot 14 — soumis à validation
> **Le module où « l'argent est sacré » se joue concrètement**
> **Prérequis** : [M6](M06-configuration.md), [M14](M14-check-in-check-out.md), [M39](M39-gestion-documentaire.md), [P7](../../00-vision/principes-directeurs.md#p7--largent-est-sacré)

---

## Objectif

> Émettre des documents financiers **exacts, complets, conformes et opposables** — et faire en sorte qu'aucun montant consommé ne sorte du système sans être facturé.

## Niveaux concernés

**Établissement uniquement.** Le groupe consolide le chiffre d'affaires ; il ne voit jamais une facture.

---

## Règles métier

### Folio

| # | Règle | Source |
|---|---|---|
| **M30-1** | Un **folio** est ouvert à l'arrivée et porte **toutes** les consommations du séjour, en temps réel | Specs V1 M14 + M30, confirmé |
| **M30-2** | Un séjour peut porter **plusieurs folios** — client, société, accompagnant | Déduit du code, confirmé conforme aux usages |
| **M30-3** | Chaque imputation porte sa **source** : hébergement, restauration, minibar, spa, blanchisserie, service en chambre, supplément, taxe | Déduit du code, confirmé |
| **M30-4** | Un folio se **clôture équilibré** : le total imputé égale le total réglé, ou le solde bascule en créance | Déduit de M30-15, confirmé |

### Facture

| # | Règle | Source |
|---|---|---|
| **M30-5** | La facture est **consolidée** ou **ventilée par service**, au choix du client ou de l'établissement | Specs V1 M30, confirmé |
| **M30-6** | **La somme des factures ventilées est toujours strictement égale au montant total du folio consolidé** | Specs V1 M30, confirmé |
| **M30-7** | Les lignes de facture sont **construites depuis le folio**, jamais saisies indépendamment | Déduit de M30-6, voir écart M30-É1 |
| **M30-8** | Une facture émise est **immuable**. Une correction passe par un **avoir** | Tranché — [P8](../../00-vision/principes-directeurs.md#p8--rien-ne-disparaît) |
| **M30-9** | Un **avoir référence systématiquement la facture d'origine** qu'il corrige | Specs V1 M30, confirmé |
| **M30-10** | La numérotation ne comporte **jamais de trou ni de doublon**, y compris après modification de paramétrage ou émission hors-ligne | Specs V1 M6, confirmé |
| **M30-11** | La facture porte les **mentions réglementaires** du pays d'exploitation et le classement de l'établissement | Specs V1 M1, confirmé |
| **M30-12** | Elle est produite dans la **langue** applicable, depuis un modèle de M6 | Specs V1 M6, confirmé |

### Taxes et montants

| # | Règle | Source |
|---|---|---|
| **M30-13** | La **taxe de séjour** est calculée automatiquement selon les règles locales — âge, statut de résidence — et **ne peut être omise** | Specs V1 M30, confirmé |
| **M30-14** | Les calculs — taxes, remises, proratas — sont effectués **exactement, sans arrondi intermédiaire** | Tranché — [D-032](../../00-vision/journal-decisions.md#d-032--arrondi-monétaire-au-multiple-de-25-en-franc-cfa) |
| **M30-15** | Le **total à payer** est arrondi au multiple de 25 en franc CFA, avec une **ligne d'arrondi explicite** portant son propre libellé et son propre compte | Tranché — D-032 |
| **M30-16** | Le nombre de décimales est une **propriété de la devise** | Tranché — [D-027](../../00-vision/journal-decisions.md#d-027--premier-marché--le-cameroun) |
| **M30-17** | La gestion **multi-devises** est possible pour la clientèle internationale, avec taux et date de taux visibles | Specs V1 M30, confirmé |

### Paiement et créances

| # | Règle | Source |
|---|---|---|
| **M30-18** | Les **paiements multiples** sur une même facture sont possibles | Specs V1 M30, confirmé |
| **M30-19** | Toute opération de paiement porte une **clé d'idempotence**. Jamais d'écrasement, jamais de doublon | Tranché — [P7](../../00-vision/principes-directeurs.md#p7--largent-est-sacré) |
| **M30-20** | Un encaissement **en attente de confirmation** — Mobile Money — n'est **jamais** compté comme encaissé. Le folio distingue explicitement les deux états | Tranché — [M5-12](M05-integrations.md#paiement--cas-particulier-du-marché-cible) |
| **M30-21** | Un **compte débiteur** permet la facturation à terme. Il ne peut dépasser sa limite de crédit sans validation de la direction financière | Specs V1 M30, confirmé |
| **M30-22** | Un solde impayé après le départ bascule en **créance**, avec statut de recouvrement et relances programmées | Specs V1 M30, confirmé |
| **M30-23** | Une créance ne peut être **passée en perte** que par un profil disposant du droit financier correspondant, avec **motif obligatoire** | Specs V1 M30, confirmé |

---

## Données manipulées

| Entité | Rôle |
|---|---|
| **Folio** | Compte du séjour : imputations, règlements, solde, état |
| **Imputation** | Ligne de consommation avec sa source et sa taxe |
| **Facture** | Document émis, immuable, numéroté, daté |
| **Ligne de facture** | Détail construit depuis le folio |
| **Taxe de facture** | Ventilation par taux et par nature |
| **Avoir** | Document de correction référençant une facture |
| **Paiement** | Règlement avec moyen, référence, clé d'idempotence, état |
| **Compte débiteur** | Facturation à terme : limite, solde, délai |
| **Créance** | Solde impayé après départ, avec son suivi de recouvrement |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M30 ← M14 | Check-in/out | Ouverture et clôture du folio |
| M30 ← M9 | Réservations | Nuitées, pénalités d'annulation et de no-show |
| M30 ← M17, M18, M19, M20, M21, M22, M23 | Consommations | Toutes les imputations |
| M30 ← M6 | Configuration | Taxes, numérotation, modèles, devises |
| M30 → M31 | Caisse | Encaissement |
| M30 → M32 | Comptabilité | Écritures |
| M30 ↔ M12 | Gestion commerciale | Compte débiteur, facturation à terme, créances |
| M30 → M39 | Documents | Archivage de la facture émise |
| M30 → M26 | Fidélité | Séjour facturé déclenchant l'acquisition de points |
| M30 → M5 | Intégrations | Encaissement électronique |
| M30 → M41 | Notifications | Facture émise · impayé · relance |
| M30 → M40 | BI | Chiffre d'affaires, ventilation, encours |

---

## Comportement hors-ligne

**Émission complète hors-ligne — classe C** ([offline §5.1](../../02-architecture/offline-powersync.md#51-modules-hors-ligne-complet)).

**Justification** : un client part, il faut lui remettre une facture. Le folio doit accepter des imputations et permettre l'émission d'une facture sans réseau. La consolidation comptable, elle, se fait en ligne.

| Fonction | Mode |
|---|---|
| Imputer une consommation sur le folio | **Hors-ligne** |
| Calculer taxes et total | **Hors-ligne** — depuis la configuration locale |
| Émettre la facture | **Hors-ligne** — voir Q1 sur la numérotation |
| Encaisser en espèces | **Hors-ligne** |
| Encaisser par voie électronique | **En ligne** |
| Émettre un avoir | **Hors-ligne** — classe C |
| Basculer en créance, relancer | **En ligne** |
| Déverser en comptabilité | **En ligne** |

**Les deux invariants** : idempotence de toute écriture financière, et **jamais de résolution de conflit par écrasement**. Un encaissement rejoué après coupure est reconnu comme déjà appliqué, jamais dupliqué.

**Le risque de la configuration périmée** : au-delà de 48 h hors-ligne, une facture peut appliquer un taux de taxe obsolète. Le terminal signale la péremption ([O4](../../02-architecture/offline-powersync.md#3-autonomie-dans-le-temps--2-jours)), et la régularisation éventuelle passe par un avoir.

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Imputer sur un folio | Réception, points de vente |
| Émettre une facture | Réception, comptabilité |
| Émettre un avoir | Chef de réception, comptabilité — **motif obligatoire** |
| Accorder une remise | Selon seuil, jusqu'au directeur |
| Ouvrir un compte débiteur | Directeur financier |
| Autoriser un dépassement de limite | Directeur financier — **tracé** |
| Passer une créance en perte | Directeur financier — **motif obligatoire, tracé** |
| Modifier la numérotation | Administrateur — **action sensible** |

---

## Écarts avec le code actuel

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M30-É1** | **Les lignes de facture ne sont pas construites depuis le folio.** La fonction de résolution est un point non résolu explicitement laissé en suspens dans le code. Conséquence directe : **M30-6 ne peut pas être garantie** — rien n'assure que la somme des factures ventilées égale le total du folio | **Critique** | Tranché — M30-7 |
| **M30-É2** | Aucun **arrondi** au multiple de 25, aucune ligne d'arrondi. Montants en deux décimales figées, devise par défaut européenne | **Élevée** | Tranché — M30-14 à M30-16 |
| **M30-É3** | La **taxe de séjour** n'a pas de calcul dédié avec exonérations par âge et statut de résidence | **Élevée** | Tranché — M30-13 |
| **M30-É4** | Aucune distinction entre encaissement **confirmé** et **en attente**, alors que le Mobile Money est asynchrone par nature | **Élevée** | Tranché — M30-20 |
| **M30-É5** | L'**immutabilité** d'une facture émise n'est pas garantie structurellement | **Élevée** | Tranché — M30-8 |
| **M30-É6** | Aucune garantie d'absence de trou dans la numérotation, en particulier hors-ligne | **Élevée** | Tranché — M30-10 |
| **M30-É7** | Le compte débiteur est **orphelin** : il référence un partenaire dont la table n'existe pas | **Élevée** | Tranché — [M12-É1](M12-gestion-commerciale.md#écarts-avec-le-code-actuel) |
| **M30-É8** | Aucune relance programmée ni passage en perte tracé sur les créances | **Moyenne** | Tranché — M30-22, M30-23 |
| **M30-É9** | Le hors-ligne n'est pas opérationnel. **Progrès partiel** (chantier 5, Lot 3, 19 août 2026) : `postCharge`/`recordPayment`/`close` ont désormais un point de remontée réel et idempotent (`FolioController`, `establishment/folios/{id}/*`), prouvé par 14 tests contre une vraie base — jusqu'ici ces routes n'existaient pas du tout, ni même en ligne. Reste non prouvé : le drainage réel côté client (`pending_mutations` → `uploadData()`) avec un vrai client PowerSync déconnecté/reconnecté, et la péremption de configuration à 48 h (O4) | **Élevée** | Tranché — §Hors-ligne |
| **M30-É10** | Les mentions réglementaires et le multi-langue ne sont pas appliqués à la facture | **Moyenne** | Tranché — M30-11, M30-12 |
| **M30-É11** | **Aucun écran ne permet d'émettre une facture depuis le folio**, alors que le serveur sait le faire. Le bouton « Nouvelle facture » de l'écran de facturation n'a **aucun comportement** — il est présent, cliquable, et ne déclenche rien (`hotel-erp-web/apps/app/src/features/billing/presentation/billing-page.tsx:70`). Les deux points d'appel existent bien côté client — `useCreateInvoice()` (`use-billing.ts:56`) et `useIssueInvoice()` (`use-billing.ts:75`, appel `issueInvoice` ligne 82) — mais **ne sont consommés par aucun écran**. Il n'existe par ailleurs **aucun écran de détail de facture** : la route `/billing/[id]` n'existe pas, une ligne de la liste des factures ne s'ouvre pas, et le PDF — pourtant réellement généré côté serveur — n'est **atteignable depuis aucun écran**. Conséquence : le cycle fondateur du produit (réservation → arrivée → imputations au folio → départ → **facture**) **se rompt à sa dernière étape**. Le départ (`check-out-sheet.tsx`) bloque correctement tant que le solde du folio n'est pas nul — conforme à M30-4 — mais **rien ensuite ne permet de remettre sa facture au client**. Le raccordement serveur, lui, existe et a été prouvé : le chantier 5 (Lot 3 — Folio) a livré `POST establishment/folios/{id}/close` et corrigé au passage `BillingController::issueInvoice()`, qui échouait fatalement à **chaque** appel faute de déclarer la requête qu'il utilisait. **Seul le raccordement à l'écran manque.** Trou symétrique de celui constaté côté création de réservation ([M9](M09-reservations.md#écarts-avec-le-code-actuel)) | **Critique** — le cycle métier fondateur du produit ne se termine jamais côté écran | Constaté par audit (20 août 2026), non tranché |

**Ce qui est conforme** : folio avec imputations, règlements et clôture équilibrée · **folios multiples par séjour** · sources d'imputation typées · facture avec lignes et ventilation des taxes · **ventilation du folio par service** · avoirs avec lignes · paiements avec clé d'idempotence · créances · **génération de document PDF réellement installée et fonctionnelle** · événements émis.

---

## Zones ouvertes

**Q1 — Numérotation hors-ligne : plages réservées par terminal.** C'est la troisième fois que la question se pose ([M6-Q2](M06-configuration.md#zones-ouvertes), [M14-Q2](M14-check-in-check-out.md#zones-ouvertes), [M19-Q1](M19-point-de-vente.md#zones-ouvertes)). *Ma recommandation ferme : réserver des plages de numéros par terminal.* Un numéro provisoire modifié après remise au client n'est pas acceptable, et la règle d'absence de trou est non négociable. Les plages non consommées se justifient par une note explicative à la clôture d'exercice — c'est un usage comptable admis.

**Q2 — L'arrondi s'applique-t-il par facture ou par folio ?** Si un folio est ventilé en trois factures, arrondir chacune fait que leur somme peut s'écarter du folio, ce qui viole M30-6. *Ma recommandation : arrondir **chaque facture** — c'est elle qu'on paie —, et faire porter l'écart cumulé par la ligne d'arrondi de chacune. La règle M30-6 s'entend alors sur les montants **avant arrondi**, ce qui doit être écrit noir sur blanc sur les documents.* **À valider avec un comptable.**

**Q3 — Combien de temps un encaissement peut-il rester en attente ?** M30-20 interdit de le compter comme encaissé. Mais un client ne peut pas rester au comptoir. *Ma recommandation : autoriser le départ avec un encaissement en attente couvert par la garantie, requalifier en créance après un délai paramétrable, et alerter.*
