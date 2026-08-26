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
| ~~**M30-É1**~~ | ~~Les lignes de facture ne sont pas construites depuis le folio~~ dans le chemin générique — **fermé (Chantier 4, 22 août 2026)** : `CreateInvoiceAction::resolveLines()` interroge désormais `FolioCharge` filtré par `FolioChargeSource::invoiceScope()` (nouvelle méthode, mapping unique source→scope réutilisé par `SplitFolioByServiceAction::bucketByService()` — au passage, corrige un bug latent où `TAX` n'avait aucun panier, undefined-array-key sur toute facture avec taxe de séjour). `POST establishment/billing/invoices` ne peut plus produire de facture à zéro ligne pour un scope portant réellement des imputations | ~~Critique~~ | Fermé — M30-7 |
| **M30-É2** | Aucun **arrondi** au multiple de 25, aucune ligne d'arrondi. Montants en deux décimales figées, devise par défaut européenne | **Élevée** | ✅ **Fermé pour une facture unique (Chantier 3, 21 août 2026)** — `Invoice::recomputeTotals()` calcule le sous-total et les taxes exactement (aucun arrondi intermédiaire, M30-14), puis arrondit le total à payer au multiple propre à la devise (`Currency::roundTotal()` — 25 pour XAF) et matérialise l'écart dans `rounding_adjustment`, affiché comme ligne distincte sur le PDF et exposé par l'API (jamais absorbé dans le total, M30-15). Le nombre de décimales affiché (API, PDF, texte de repli) suit désormais `Currency::decimal_places`, plus la constante `2` (M30-16). **Non fermé** : le cas où un même folio est ventilé en plusieurs factures ([Q2](#zones-ouvertes)) — arbitrage comptable requis, non tranché, chaque facture de ce chantier est indépendante par construction. Preuve : `InvoiceRoundingTest` |
| ~~**M30-É3**~~ | ~~La taxe de séjour n'a pas de calcul dédié avec exonérations par âge et statut de résidence~~ — **fermé (Chantier 4, 22 août 2026)** : `Tax::exemptionMinAge()`, `Tax::exemptNationalities()` et `Tax::isGuestExempt()` lisent la configuration depuis `Tax.settings` (JSONB) — aucun seuil d'âge ni liste de nationalités codé en dur (interdit AGENTS.md), absence de configuration = aucune exonération. `PostNightlyRoomChargeAction` consulte l'exonération du client avant de calculer la taxe de la nuitée | ~~Élevée~~ | Fermé — M30-13 |
| **M30-É4** | Aucune distinction entre encaissement **confirmé** et **en attente**, alors que le Mobile Money est asynchrone par nature | **Élevée** | Tranché — M30-20 |
| ~~**M30-É5**~~ | ~~L'immutabilité d'une facture émise n'est pas garantie structurellement~~ — **fermé (Chantier 4, 22 août 2026)** : `Invoice::booted()` intercepte `saving` et rejette toute mutation des champs financiers/identifiants (`IMMUTABLE_AFTER_ISSUANCE`) dès que le statut d'origine n'est plus `draft` ; `InvoiceLine`/`InvoiceTax` interceptent `updating`/`deleting` et rejettent dès que la facture parente n'est plus en brouillon. Garanti structurellement (niveau modèle), pas seulement par convention applicative — nouvelle exception `InvoiceImmutableException` → `INVOICE_IMMUTABLE` (409) | ~~Élevée~~ | Fermé — M30-8 |
| **M30-É6** | Aucune garantie d'absence de trou dans la numérotation, en particulier hors-ligne | **Élevée** | Tranché — M30-10 |
| ~~**M30-É7**~~ | ~~Le compte débiteur est **orphelin** : il référence un partenaire dont la table n'existe pas~~ — **fermé (Chantier 14, 23 août 2026)** : table `partners` créée, `CityLedgerAccount::partner()` ajoutée, FK `city_ledger_accounts.partner_id → partners.id` posée (`restrictOnDelete`) | ~~Élevée~~ | Fermé — [M12-É1](M12-gestion-commerciale.md#écarts-avec-le-code-actuel) |
| **M30-É8** | Aucune relance programmée ni passage en perte tracé sur les créances | **Moyenne** | Tranché — M30-22, M30-23 |
| **M30-É9** | Le hors-ligne n'est pas opérationnel. **Progrès partiel** (chantier 5, Lot 3, 19 août 2026) : `postCharge`/`recordPayment`/`close` ont désormais un point de remontée réel et idempotent (`FolioController`, `establishment/folios/{id}/*`), prouvé par 14 tests contre une vraie base — jusqu'ici ces routes n'existaient pas du tout, ni même en ligne. Reste non prouvé : le drainage réel côté client (`pending_mutations` → `uploadData()`) avec un vrai client PowerSync déconnecté/reconnecté, et la péremption de configuration à 48 h (O4) | **Élevée** | Tranché — §Hors-ligne |
| **M30-É10** | Les mentions réglementaires et le multi-langue ne sont pas appliqués à la facture | **Moyenne** | Tranché — M30-11, M30-12 |
| ~~**M30-É11**~~ | ~~Aucun écran ne permet d'émettre une facture depuis le folio, ni de la consulter.~~ — **corrigé** (chantier 21, 2026-08-20) : nouvel écran `/billing/[id]` (`invoice-detail-page.tsx`) affiche la facture, ses lignes et ses taxes, propose « Émettre la facture » (`useIssueInvoice()`, confirmation explicite avant émission — M30-8, une facture émise est immuable) quand elle est en brouillon, et « Télécharger le PDF ». Les lignes de la liste de factures (`billing-page.tsx`) ouvrent désormais cet écran. Le bouton « Nouvelle facture », mort, est devenu « Facture d'un séjour » (`find-stay-invoice-dialog.tsx`) : il ne **crée** rien — la facture de séjour consolidée est déjà générée automatiquement au check-out (`ConsolidateFolioIntoInvoiceAction`, appelée par `CheckInOutController::checkOut`, lignes construites depuis le folio, correctement — voir M30-É1) — il la **retrouve** par référence de réservation. `useCreateInvoice()` reste **délibérément sans appelant réel** : `POST establishment/billing/invoices` n'a ni route ni méthode de contrôleur côté serveur (vérifié — seuls `issueInvoice`, `getInvoice`, `listInvoices`, `downloadPdf` existent dans `BillingController`), et le construire sans corriger M30-É1 créerait des factures à zéro ligne. Fermer complètement l'usage de ce hook est donc conditionné à la fermeture de M30-É1 (Chantier 4) | ~~Critique~~ | Résolu (chantier 21, 2026-08-20) |

| **M30-É12** | **Front — état Erreur absent sur factures/créances/city-ledger** (retombait sur l'état Vide, indiscernable d'une liste réellement vide) et **`prompt()` natif du navigateur pour saisir le motif d'une passation en perte** (action financière) — hors i18n, hors design system, sans confirmation stylée. Constat élargi en creusant : comme pour les réservations (voir [M9-É20](M09-reservations.md#écarts-avec-le-code-actuel)), aucune route `establishment/billing/*` d'écriture ne porte de garde de permission côté serveur | **Élevée (front) / à trancher (backend)** | **Front fermé (chantier 24, 21 août 2026)** — état Erreur dédié sur les trois onglets ; le `prompt()` remplacé par un `ConfirmDialog` avec champ motif (même patron que l'émission de facture). **Absence de garde de permission côté backend : signalée, non tranchée** — même raison que M9-É20 |
| ~~**M30-É13**~~ | ~~La surface API du folio est massivement incomplète.~~ — **fermé (23 août 2026)**. `FolioController` gagne `index` (`GET establishment/folios?reservation_id=X&status=`), `store` (`POST establishment/folios` — ouverture d'un folio additionnel M3, jusqu'ici uniquement possible au check-in), `show` (`GET .../{id}`), `lines` (`GET .../{id}/lines` — les `FolioCharge`, chronologiques ; nouvelle `FolioLineResource` dérive le badge `kind` attendu par l'écran depuis `FolioChargeSource::toFolioLineKind()`, source unique de vérité), `audit` (`GET .../{id}/audit`, même patron que `ReservationController::audit()` mais via `AuditLogResource` — décodage JSON réel des colonnes jsonb). Au passage, deux défauts trouvés en construisant et en vérifiant réellement en navigateur, fermés dans le même lot : (1) **`OpenFolioInput` ne déclarait pas `folio_type`/`city_ledger_account_id`** alors que `OpenFolioAction` les lisait depuis toujours — le sélecteur M3 (`FolioTypeSelector`) ne pouvait jamais ouvrir autre chose qu'un folio GUEST, silencieusement (l'opérateur `??` sur une propriété non déclarée ne fatal pas, retombe sur le défaut) ; (2) **`RequirePermission::resolvePerimeterId()` traitait `{id}` comme le périmètre d'habilitation** — bloquait `show`/`lines`/`audit` pour tout rôle, y compris ceux disposant réellement de la permission ; découvert en vérifiant ces routes avec un compte réel, corrige un défaut cross-cutting bien plus large que le folio (voir [C-É9](../../02-architecture/conventions.md#11-écarts-constatés-avec-le-code-actuel)). En vérifiant l'écran consommateur (`/reservations/{id}`), un troisième défaut sans lien avec le folio a été trouvé et fermé : six pages Next.js (`reservations/[id]`, `reservations/[id]/folio`, `billing/[id]`, `establishments/[id]/setup`, `surveys/[token]`, `workflows/[id]`) lisaient `params.id` de façon synchrone, invalide depuis que Next.js a rendu `params` asynchrone — la page de détail réservation ne recevait donc jamais d'id réel, et affichait toujours « Cette réservation n'existe pas ou vous n'y avez pas accès » **avant même d'atteindre le folio** ; c'est ce défaut, pas le folio, qui produisait le symptôme observé au moment où M30-É13 a été rédigé. Front : `FolioLineKind`/`FOLIO_LINE_KIND_LABEL` gagnent `PARKING`/`LAUNDRY` (types de charge réels sans équivalent jusqu'ici) ; `AuditTimeline` lisait `e.occurred_at`, un champ qu'aucune des deux implémentations d'audit (brute ou via `AuditLogResource`) n'a jamais renvoyé (`created_at` de tout temps) — corrigé. Vérifié de bout en bout par requêtes API réelles (compte `receptionist`, qui détient `establishment.folio.read` — le compte `administrator` de démo ne l'a pas, signalé ci-dessous comme zone ouverte, pas une régression) et par un geste navigateur réel sur `/reservations/{id}` (compte `owner`) confirmant le rendu correct de l'écran une fois les trois défauts précédents levés | ~~Critique~~ | Fermé |

| **M30-É14** | **`BillingController::refundPayment()` mutait le paiement d'origine en place** (`status` écrasé à `refunded` directement sur la ligne existante) — violation directe de la règle « écrire un fait, jamais un solde » (`AGENTS.md`) : un paiement remboursé perdait sa trace d'origine, aucune ligne distincte, `Payment::KIND_REFUND`/`PaymentRefunded` déclarés depuis toujours mais jamais utilisés. `RefundPolicy` (M6-É1) n'était par ailleurs consultée nulle part | **Critique** | ✅ **Fermé (Chantier 30, 25 août 2026)** — nouvelle `RefundPaymentAction` : le paiement d'origine reste `CAPTURED`, inchangé ; le remboursement est une **nouvelle ligne** `kind=REFUND`, montant négatif, créée via `RecordPaymentAction` (même point d'entrée unique du grand livre, réutilisé plutôt que dupliqué). Refuse si l'original n'est pas `CAPTURED` (`PaymentNotRefundableException`, 422) ou si le moyen demandé n'est pas dans `RefundPolicy.allowed_refund_methods` (`RefundMethodNotAllowedException`, 422 — le sentinel `original_payment_method` autorise toujours le remboursement par le même moyen que l'encaissement) ; absence de politique active = permissif, comportement inchangé. Bogue trouvé en testant réellement : `RecordPaymentAction` refusait tout paiement sans `folio_id`/`invoice_id` sauf `STANDALONE_CASH` — un remboursement hérite légitimement l'absence de cible d'une vente comptoir autonome qu'il compense, désormais exempté au même titre. Preuve par exécution réelle (tinker) : remboursement total d'une vente comptoir (original inchangé, nouvelle ligne `-montant`), remboursement par le moyen d'origine autorisé, remboursement par un moyen non listé rejeté, remboursement d'un paiement déjà non-`CAPTURED` rejeté |

| **M30-É15** | **`ConsolidateFolioIntoInvoiceAction` (le seul point réel de facturation automatique, au check-out) ne consolidait que le folio le plus récemment clos d'une réservation** (`orderByDesc('closed_at')->first()`) — sur une réservation à plusieurs folios (M3, ex. `GUEST` + `CITY`), les charges de tous les folios sauf le dernier n'étaient **jamais facturées**, silencieusement. La facture produite codait par ailleurs `city_ledger_account_id: null` en dur, quel que soit le folio d'origine — perdant le rattachement compte débiteur posé par l'écran `FolioTypeSelector`. Détail du circuit compte débiteur complet : voir [M12-É7](M12-gestion-commerciale.md#écarts-avec-le-code-actuel) | **Critique** | ✅ **Fermé (ADR-0063, 25 août 2026)** — boucle sur **tous** les folios clos, une facture par folio, chacune héritant du rattachement de son folio d'origine. `SplitFolioByServiceAction` corrigée de la même façon. Preuve : `ConsolidateFolioIntoInvoiceActionTest` (5 cas — multi-folios entièrement consolidés, rattachement jamais croisé, solde de compte recalculé, dépassement de limite refusé puis autorisé avec motif) |
| **M30-É16** | **`RecordPaymentAction` seule ne met jamais à jour `Folio.balance_cents`** — elle ne connaît que `Invoice`. `PostPaymentAction` (second temps obligatoire, déjà documenté sur sa propre classe : « the actual Payment is created upstream — this action only creates the junction and updates the running balance ») est le seul point qui le fait. Trouvé deux fois dans le même lot : d'abord en construisant le dépôt de groupe (M9-É30, `CreateGroupReservationAction` n'enchaînait pas `PostPaymentAction`), puis en auditant les autres appelants de `RecordPaymentAction` avec `folio_id` — `RefundPaymentAction` (M30-É14, fermée plus tôt le même jour) avait exactement le même trou : un remboursement ciblant un folio ne faisait jamais redescendre son solde dû | **Moyenne** | ✅ **Fermé pour les deux appelants connus** — `CreateGroupReservationAction` et `RefundPaymentAction` enchaînent désormais `PostPaymentAction` (montant négatif pour un remboursement, `Folio::applyPayment()` relève alors correctement le solde sans logique de signe dédiée). **Signalé** : ce piège n'est documenté nulle part ailleurs que sur la classe `PostPaymentAction` elle-même ; tout futur appelant de `RecordPaymentAction` avec `folio_id` doit être vérifié au cas par cas, aucun garde-fou structurel (ex. un flag obligatoire) ne l'impose aujourd'hui |

**Ce qui est conforme** : folio avec imputations, règlements et clôture équilibrée · **folios multiples par séjour, chacun facturé (M30-É15)** · sources d'imputation typées · facture avec lignes et ventilation des taxes · **ventilation du folio par service** · avoirs avec lignes · paiements avec clé d'idempotence · **créances, désormais réellement alimentées à l'échéance dépassée (M12-É7)** · **génération de document PDF réellement installée et fonctionnelle** · événements émis · **écran de détail de facture, émission et téléchargement du PDF (M30-É11)** · **lignes de facture construites depuis le folio, taxe de séjour avec exonérations configurables, immutabilité structurelle après émission (M30-É1, M30-É3, M30-É5)** · **remboursement en écriture de fait, jamais de mutation, moyen autorisé configurable (M30-É14)** · **facturation à un compte débiteur avec limite de crédit vérifiée (M12-É7)**.

---

## Zones ouvertes

**Q2 — Le rôle `administrator` doit-il lire les folios ?** (23 août 2026, en fermant M30-É13) Le rôle établissement `administrator` (assigné au compte propriétaire de démo) ne porte pas `establishment.folio.read` dans le catalogue RBAC — les écritures folio (`postCharge`/`recordPayment`/`close`) sont déjà réservées à `receptionist`/`director` uniquement, donc l'absence de `administrator` sur le volet lecture est peut-être un choix cohérent (séparation des tâches, un administrateur configure l'établissement sans opérer la réception) plutôt qu'un oubli. *Signalé, non tranché — composition du catalogue RBAC, à confirmer avec le porteur produit avant de considérer que c'est un défaut.*

**Q1 — Numérotation hors-ligne : plages réservées par terminal.** C'est la troisième fois que la question se pose ([M6-Q2](M06-configuration.md#zones-ouvertes), [M14-Q2](M14-check-in-check-out.md#zones-ouvertes), [M19-Q1](M19-point-de-vente.md#zones-ouvertes)). *Ma recommandation ferme : réserver des plages de numéros par terminal.* Un numéro provisoire modifié après remise au client n'est pas acceptable, et la règle d'absence de trou est non négociable. Les plages non consommées se justifient par une note explicative à la clôture d'exercice — c'est un usage comptable admis.

**Q2 — L'arrondi s'applique-t-il par facture ou par folio ?** Si un folio est ventilé en trois factures, arrondir chacune fait que leur somme peut s'écarter du folio, ce qui viole M30-6. *Ma recommandation : arrondir **chaque facture** — c'est elle qu'on paie —, et faire porter l'écart cumulé par la ligne d'arrondi de chacune. La règle M30-6 s'entend alors sur les montants **avant arrondi**, ce qui doit être écrit noir sur blanc sur les documents.* **À valider avec un comptable.** *(Toujours ouvert au 21 août 2026 — le Chantier 3 a construit le mécanisme d'arrondi par document et l'a délibérément **laissé non branché** sur `SplitFolioByServiceAction` tant que cette question n'est pas tranchée, pour ne pas figer une réponse de fait à une question comptable.)*

**Q3 — Combien de temps un encaissement peut-il rester en attente ?** M30-20 interdit de le compter comme encaissé. Mais un client ne peut pas rester au comptoir. *Ma recommandation : autoriser le départ avec un encaissement en attente couvert par la garantie, requalifier en créance après un délai paramétrable, et alerter.*
