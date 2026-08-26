# ADR-0063 — Circuit compte débiteur (facturation à terme) et réservation de groupe

- **Statut** : Accepté
- **Date** : 2026-08-25
- **Décideurs** : Porteur produit / agent Claude (session Chantier 30, suite)
- **Contexte** : le porteur produit a demandé la construction de la réservation de groupe (M9, plusieurs chambres liées à un même séjour, schéma `is_master`/`parent_reservation_id` jusqu'ici anticipé mais jamais câblé) avec une option de tarif de groupe, et a demandé un audit du fonctionnement pour les entreprises qui réservent un groupe et paient parfois à terme (M12, compte débiteur).

  L'audit a montré que le circuit « facturer sur compte débiteur, payer plus tard » (M12-11, M12-12) **n'existe structurellement nulle part**, pour aucune réservation, groupe ou pas :
  - `CityLedgerAccount.balance` n'est **jamais mis à jour** — colonne toujours à sa valeur seedée.
  - `CityLedgerAccount::isOverLimit()` n'est utilisé qu'à l'**affichage** — jamais vérifié avant de facturer (M12-12 non appliquée).
  - Les deux seuls points de création de facture réels (`ConsolidateFolioIntoInvoiceAction` au check-out, `SplitFolioByServiceAction`) codent en dur `city_ledger_account_id: null`.
  - `Payment::METHOD_CITY_LEDGER` est déclaré, jamais utilisé.
  - `Receivable::create` n'apparaît nulle part — les créances que l'écran Facturation affiche et permet de relancer/passer en perte ne peuvent jamais être alimentées.

  Le rattachement à un partenaire, lui, fonctionne déjà : `CreateReservationAction` résout le contrat actif du partenaire et impose son tarif négocié (M12-É4, fermé). Le trou est uniquement sur le règlement à terme, pas sur la tarification négociée.

  Deux décisions ont été soumises au porteur produit et arbitrées :
  1. Construire le circuit compte débiteur dans le même lot que la réservation de groupe, plutôt que livrer un groupe qu'une entreprise ne pourrait pas réellement utiliser. **Retenu.**
  2. Le tarif de groupe est une remise automatique portée par `GroupBookingPolicy`, appliquée dès `min_rooms_for_group_rate` atteint — plutôt qu'un code promotionnel saisi manuellement. **Retenu.**

  **Correction en cours de conception** : le porteur produit a signalé qu'un groupe n'est pas toujours une entreprise (des particuliers voyageant ensemble en sont un aussi), en croyant qu'une fonctionnalité de **transfert vers un folio** existait pour ce cas. Vérifié : **aucune Action, aucun endpoint de transfert de folio ou de charge n'existe dans le dépôt.** Ce qui existe déjà, plus précis que prévu à l'écriture de la V1 de cette ADR : un écran fonctionnel (`FolioTypeSelector`) permet d'ouvrir, en plus du folio `GUEST`, un folio `CITY` (avec un compte débiteur choisi), `PERSONAL` ou `GROUP` sur une réservation (M3, multi-folios) — et de poster une charge précise sur le folio de son choix, donc de mettre soit tout un séjour, soit une seule consommation, sur l'entreprise. Le vrai défaut n'est pas l'absence de mécanisme, mais sa rupture en aval : `ConsolidateFolioIntoInvoiceAction` (le seul point réel de facturation au check-out) ne consolide que le **folio le plus récemment clos** de la réservation (`orderByDesc('closed_at')->first()`), pas une boucle sur tous — un folio `CITY` clos avant le folio `GUEST` voit ses charges **jamais facturées**, silencieusement. Et le folio consolidé garde `city_ledger_account_id: null` en dur, quel que soit le folio d'origine. La section 2 ci-dessous est corrigée en conséquence : le rattachement au compte débiteur se lit sur le **folio**, jamais reconstruit depuis `reservation.partner_id`.

  **Hors périmètre de ce lot, signalé** : une consolidation multi-personnes où le folio d'un client absorbe les charges d'une autre réservation (le cas « un particulier paie pour tout le groupe d'amis ») n'existe pas et n'est pas construite ici — chaque réservation garde son propre folio. Rien n'empêche aujourd'hui qu'un même payeur règle successivement plusieurs folios à son check-out (`RecordPaymentAction` ne vérifie pas l'identité du payeur), donc le besoin reste couvert au prix d'un règlement par chambre plutôt qu'un règlement unique consolidé. Une vraie fonctionnalité de transfert de charge entre folios resterait un chantier distinct si le porteur produit la priorise.

## Décision

### 1. Le solde d'un compte débiteur est **calculé, jamais muté**

Conforme à la règle du dépôt (« écrire un fait, jamais un solde ») déjà appliquée à `Payment`/`Invoice`. `CityLedgerAccount::recomputeBalance()` (même patron que `Invoice::recomputeTotals()`) recalcule `balance` comme la somme de `Invoice.balance` de toutes les factures **non annulées, non soldées** rattachées au compte. Appelé chaque fois qu'une facture est rattachée à un compte ou qu'un règlement la fait progresser vers le solde. Aucune ligne n'incrémente `balance` directement.

### 2. Le compte débiteur d'une facture vient de son **folio d'origine**, jamais reconstruit ailleurs

`Invoice.city_ledger_account_id` **hérite** de `Folio.city_ledger_account_id` — le champ que l'écran `FolioTypeSelector` pose déjà à l'ouverture d'un folio `CITY`. Aucune résolution automatique depuis `reservation.partner_id` : l'opérateur choisit explicitement, folio par folio, ce qui va sur le compte de l'entreprise et ce qui reste à la charge du client — c'est ce qui permet qu'« une seule consommation » aille sur l'entreprise sans y mettre tout le séjour. `ConsolidateFolioIntoInvoiceAction` boucle désormais sur **tous** les folios clos de la réservation (plus seulement le dernier) et produit une facture par folio, chacune héritant du rattachement de son folio — corrige au passage la perte silencieuse de charges d'un folio secondaire déjà décrite ci-dessus. `SplitFolioByServiceAction` propage de la même façon le rattachement du folio qu'elle scinde.

Facturer à un compte débiteur n'est pas un paiement — c'est un **rattachement**, l'encours reste ouvert. Une facture rattachée n'est **pas marquée payée** : elle reçoit une échéance (`Invoice.due_at = maintenant + CityLedgerAccount.payment_terms_days`) et reste `issued`, avec son solde intact — c'est la définition même de « payer plus tard ». Aucun `Payment` n'est créé à ce stade ; `Payment::METHOD_CITY_LEDGER` reste réservé au jour où un connecteur de paiement l'utilisera pour un règlement compte-à-compte, pas pour ce rattachement.

### 3. La limite de crédit se vérifie **avant** rattachement, avec dérogation tracée

Nouvelle `EnsureCreditLimitNotExceededAction`, même patron que `EnsureGuestNotBlacklistedAction`/`EnsureCheckInGuaranteeAction` (M9) : si `balance_actuel + montant_facture > credit_limit`, refuse (`CreditLimitExceededException`, 422) sauf si un motif de dérogation est fourni par un rôle habilité. Rôle habilité résolu via `RoleThreshold` (`permission = 'waive_credit_limit'`), repli sur `finance_director`/`director` si non configuré — même mécanisme que M9-É28 (dérogation liste noire), premier réemploi de ce patron hors M9.

### 4. Une créance (`Receivable`) est **auto-créée à l'échéance dépassée**, jamais à la facturation

Conforme au docblock déjà écrit sur le modèle `Receivable` (« Auto-created when an invoice becomes overdue ») — jamais respecté jusqu'ici faute de tout appelant. Nouvelle commande planifiable `billing:flag-overdue-receivables` (même patron que `reservations:requalify-overdue-no-shows`, Chantier 30 Phase A) : pour toute facture `city_ledger_account_id` non nul, `due_at` dépassée, `status != paid`, sans créance ouverte existante, crée une `Receivable` (`STATUS_IN_COLLECTION`). Quand la facture est ensuite réglée (`RecordPaymentAction`, méthode normale — virement, espèces), la créance associée passe `STATUS_SETTLED`.

### 5. La réservation de groupe est une **mère + des filles**, réutilisant `CreateReservationAction` sans le dupliquer

Nouvelle `CreateGroupReservationAction` : crée une réservation mère (`is_master=true`, référence `GRP-…`), puis appelle `CreateReservationAction` **inchangée** pour chaque chambre demandée (`parent_reservation_id` renseigné). Transaction unique — un échec sur une chambre annule tout le groupe (pas de groupe à moitié posé). `partner_id`, s'il est fourni au niveau du groupe, est propagé à chaque réservation fille — le tarif négocié s'applique alors uniformément aux N chambres sans logique spécifique au groupe. Le compte débiteur, lui, reste un choix par **folio** (§2) : rien à câbler côté groupe, l'opérateur ouvre un folio `CITY` sur chaque chambre à facturer à l'entreprise au moment voulu, exactement comme pour une réservation individuelle.

### 6. Le tarif de groupe est une **remise de politique**, jamais cumulée avec un tarif déjà négocié

Nouveau champ `GroupBookingPolicy.group_rate_discount_percent` (nullable — absent = aucune remise, comportement inchangé). Dès que le nombre de chambres du groupe atteint `min_rooms_for_group_rate`, la remise s'applique à chaque réservation fille — **sauf** si un contrat partenaire actif a déjà imposé son propre tarif négocié (M12-É4) : le tarif négocié prime et n'est jamais réduit une seconde fois par la remise de groupe. Choix pris pour rester cohérent avec la règle déjà actée « le tarif négocié prime » plutôt que d'inventer une règle de cumul non demandée — signalé ici plutôt que décidé silencieusement dans le code.

## Conséquences

- `CityLedgerAccount.balance` cesse d'être une colonne morte ; toute lecture reflète l'encours réel.
- Le crédit accordé à un partenaire est réellement borné, avec traçabilité de toute dérogation (qui, pourquoi, quand) — même exigence que la dérogation liste noire.
- Les créances et leur relance (déjà construites côté écran) deviennent enfin alimentées par un vrai fait métier.
- La réservation de groupe et le compte débiteur ne s'entremêlent pas structurellement : le groupe fournit `partner_id` à chaque réservation fille, le reste (tarif négocié, compte débiteur, limite de crédit) suit le chemin déjà emprunté par une réservation individuelle. Aucun mécanisme transversal nouveau.
- Portée non couverte par ce lot, signalée : le contrat-cadre de niveau Groupe (M12-É6, dépend du niveau Groupe qui n'existe pas encore) et la commission partenaire (M12) restent hors périmètre, comme documenté dans la fiche M12.
