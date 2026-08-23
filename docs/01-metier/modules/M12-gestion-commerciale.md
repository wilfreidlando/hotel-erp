# M12 — Gestion commerciale (agences, tours-opérateurs, entreprises)

> **Statut** : Chantier 14 engagé le 23 août 2026 — partenaires, contrats et priorité du tarif négocié livrés ; commission, production et contrat-cadre groupe restent ouverts
> **⬆ Priorité commerciale n° 1** — passe avant les allotements de M9 ([D-031](../../00-vision/journal-decisions.md#d-031--le-b2b-contractuel-passe-avant-les-allotements))
> **Prérequis** : [M8](M08-tarification.md), [M9](M09-reservations.md), [M30](M30-facturation.md) *(lot 14)*

---

## Objectif

> Gérer les **relations contractuelles B2B** qui apportent une part significative de l'activité, et faire en sorte que chaque réservation issue d'un partenaire applique automatiquement ses conditions négociées.

## Niveaux concernés

| Niveau | Ce que le module y fait |
|---|---|
| **Groupe** | **Contrats-cadres** négociés pour plusieurs établissements ([multi-tenant §8](../../02-architecture/multi-tenant.md#8-ce-qui-descend-du-groupe-vers-létablissement)) |
| **Établissement** | Fiches partenaires locales · contrats locaux · application des conditions · production · commissions · compte débiteur |

**Le piège à ne pas reproduire** : un contrat-cadre appartient au groupe, mais **les réservations, factures et commissions qui en découlent appartiennent chacune à leur établissement**. Un seul objet apparent, deux familles de données ([test d'appartenance](../../02-architecture/multi-tenant.md#5-le-test-dappartenance)).

---

## Règles métier

### Partenaires et contrats

| # | Règle | Source |
|---|---|---|
| **M12-1** | Un partenaire est une agence de voyage, un tour-opérateur ou une entreprise cliente | Specs V1 M12, confirmé |
| **M12-2** | Un contrat porte des **conditions négociées**, une **grille de commission** et une **durée de validité** | Specs V1 M12, confirmé |
| **M12-3** | Un tarif négocié n'est applicable que **pendant la période de validité** du contrat correspondant | Specs V1 M12, confirmé |
| **M12-4** | Les réservations rattachées à un partenaire appliquent **automatiquement** les conditions du contrat | Specs V1 M12, confirmé |
| **M12-5** | Les tarifs négociés **priment** sur les tarifs publics affichés | Specs V1 M8, confirmé |
| **M12-6** | Un contrat-cadre négocié au groupe désigne explicitement ses **établissements d'application** | Tranché — [P5 groupe](../niveau-groupe/processus.md#p5--contrat-cadre-b2b-négocié-au-groupe) |

### Commissions

| # | Règle | Source |
|---|---|---|
| **M12-7** | La commission est calculée sur la base **hors taxes**, sauf mention contraire du contrat | Specs V1 M12, confirmé |
| **M12-8** | Les commissions dues sont calculées automatiquement en fin de période | Specs V1 M12, confirmé |
| **M12-9** | Une commission est calculée sur le chiffre d'affaires **effectivement facturé**, jamais sur un devis | Specs V1 M13, confirmé |
| **M12-10** | Une commission respecte le nombre de décimales de la devise | Tranché — [D-027](../../00-vision/journal-decisions.md#d-027--premier-marché--le-cameroun) |

### Compte débiteur

| # | Règle | Source |
|---|---|---|
| **M12-11** | Un partenaire peut disposer d'un **compte débiteur** permettant la facturation à terme | Specs V1 M30, confirmé |
| **M12-12** | Un compte débiteur ne peut **dépasser sa limite de crédit** sans validation de la direction financière | Specs V1 M30, confirmé |
| **M12-13** | Un solde impayé après le départ du client bascule en **créance** et suit un processus de relance | Specs V1 M30, confirmé |

### Production

| # | Règle | Source |
|---|---|---|
| **M12-14** | La production d'un partenaire — nuitées, chiffre d'affaires apporté — est suivie par établissement | Specs V1 M12, confirmé |
| **M12-15** | Pour un contrat-cadre, le groupe **consolide** la production sur ses établissements d'application, avec ventilation par établissement | Tranché — [GR-17](../niveau-groupe/README.md#consolidation) |

---

## Données manipulées

| Entité | Rôle | Famille |
|---|---|---|
| **Partenaire** | Agence, tour-opérateur ou entreprise cliente | A (local) ou B (groupe) |
| **Contrat** | Conditions négociées, commission, validité, établissements d'application | A ou B |
| **Tarif négocié** | Grille propre au partenaire | A |
| **Commission** | Montant dû au partenaire pour une période | A |
| **Compte débiteur** | Compte de facturation à terme : limite de crédit, solde, délai de paiement | A |
| **Production** | Nuitées et chiffre d'affaires apportés | A |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M12 → M8 | Tarification | Tarifs négociés, prioritaires sur les tarifs publics |
| M12 → M9 | Réservations | Allotements · conditions appliquées automatiquement |
| M12 → M30 | Facturation | Compte débiteur · facturation à terme · créances |
| M12 ← M13 | Sales CRM | Conversion d'un prospect en partenaire après signature |
| M12 → M40 | BI | Production et rentabilité par partenaire et par canal |
| M12 ← Groupe | — | Contrats-cadres, proposés à l'application |

---

## Comportement hors-ligne

**En ligne strictement.**

La gestion contractuelle est un usage de back-office commercial, sans urgence de terrain.

**Mais les conditions négociées doivent descendre en lecture** dans la fenêtre de travail : un client d'entreprise qui se présente pendant une coupure doit bénéficier de son tarif négocié et de son imputation sur compte débiteur. Sans cette information locale, le réceptionniste facture au tarif public — une erreur commerciale difficile à rattraper.

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Créer un partenaire et un contrat | Commercial, directeur commercial |
| Négocier une grille tarifaire | Directeur commercial, revenue manager |
| Ouvrir un compte débiteur | Directeur financier |
| Fixer ou relever une limite de crédit | Directeur financier |
| Autoriser un dépassement de limite | Directeur financier — tracé |
| Consulter la production | Commercial, direction, revenue manager groupe |
| Négocier un contrat-cadre | Responsable de groupe |

---

## Écarts avec le code actuel

> Chantier 14 (23 août 2026) a construit le socle : partenaires, contrats, priorité du tarif négocié à la création d'une réservation. La commission, la production et le contrat-cadre groupe restent à construire.

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M12-É1** | **Aucune table de partenaires.** Or le compte débiteur porte déjà une référence de partenaire — **qui ne pointe vers rien**, sans clé étrangère. Le compte débiteur est structurellement orphelin | **Élevée** | **Fermé** — table `partners` (`App\Domain\Partner\Models\Partner`), FK posée sur `city_ledger_accounts.partner_id` |
| **M12-É2** | Aucun contrat, aucune condition négociée, aucune durée de validité | **Élevée** | **Fermé** — table `partner_contracts` (`PartnerContract`), fenêtre `valid_from`/`valid_until`, `PartnerContract::isValidOn()` |
| **M12-É3** | Aucune grille de commission, aucun calcul de commission | **Élevée** | Partiellement fermé — `commission_mode`/`commission_rate` se saisissent et se persistent sur le contrat (M12-2), mais **aucun calcul automatique en fin de période** (M12-8/M12-9) n'existe encore. Reste ouvert |
| **M12-É4** | Aucun tarif négocié par partenaire, donc aucune priorité sur les tarifs publics | **Élevée** | **Fermé** — `CreateReservationAction` résout le contrat actif du partenaire à la date d'arrivée (`Partner::activeContractFor()`) et impose son `rate_plan_id`, avant même de considérer le tarif transmis par l'appelant. Vérifié par exécution réelle (tinker) : un partenaire sous contrat à 45 000 XAF/nuit obtient une réservation à 90 000 XAF pour 2 nuits, alors que le tarif public (BAR) de l'établissement est à 65 000 XAF/nuit |
| **M12-É5** | Aucun suivi de production par partenaire | **Moyenne** | Ouvert — non engagé dans ce lot |
| **M12-É6** | Aucun contrat-cadre de niveau groupe | **Moyenne** | Ouvert — non engagé dans ce lot, dépend du niveau Groupe (voir [Chantier 7](../../05-execution/plan.md)) |

**Ce qui a été construit (Chantier 14)** :
- Backend : migrations `partners`/`partner_contracts` + liaison `city_ledger_accounts.partner_id`/`reservations.partner_id` (RLS posée, conforme à la convention [D-072](../../00-vision/journal-decisions.md#d-072)) · modèles `Partner`/`PartnerContract` · Actions CRUD (`Create`/`UpdatePartnerAction`, `Create`/`UpdatePartnerContractAction`) · contrôleurs `PartnersController`/`PartnerContractsController` sous `establishment/partners` · 7 permissions RBAC (`establishment.partner.*`, `establishment.partner_contract.*`) attribuées à `SALES` (créer partenaire/contrat), `REVENUE_MANAGER` (négocier une grille), `FINANCE_DIRECTOR`/`DIRECTEUR_FINANCIER` (lecture, pour le compte débiteur) et `DIRECTOR` (catalogue complet) — conforme au tableau « Rôles et permissions » ci-dessus.
- Frontend : écran back-office `/partners` (liste, création/modification de partenaire, gestion des contrats par partenaire), gardé par les six états d'écran obligatoires (chargement, vide, erreur, droit refusé — vérifiés par exécution navigateur réelle) ; entrée de navigation « Partenaires ».
- **Non fait dans ce lot** : aucun écran ne permet encore de **rattacher** un partenaire à une réservation en cours de création (le champ `partner_id` existe côté API/DTO et est consommé par `CreateReservationAction`, mais aucun sélecteur de partenaire n'a été ajouté à l'écran de création de réservation) — à faire au prochain chantier touchant cet écran.

---

## Zones ouvertes

*Question tranchée* : le **B2B contractuel passe avant les allotements** ([D-031](../../00-vision/journal-decisions.md#d-031--le-b2b-contractuel-passe-avant-les-allotements)). L'ordre de construction est : partenaires et contrats → conditions négociées → compte débiteur et facturation à terme → créances → *puis seulement* allotements (M9).

*Questions tranchées* — arbitrage direct du porteur produit, 23 août 2026, à l'engagement du Chantier 14, versé au journal sous [D-073](../../00-vision/journal-decisions.md#d-073--modèle-du-partenaire-b2b-m12--entité-unique-typée-fiche-par-établissement-commission-portée-par-le-contrat) :

**Q1 — Faut-il distinguer entreprise cliente et agence de voyage ?** Tranché : un seul objet partenaire avec un type (`travel_agency` / `tour_operator` / `corporate`) — les conditions et la commission portent la différence, pas la structure.

**Q2 — La commission est-elle déduite ou facturée ?** Tranché : les deux pratiques sont supportées, l'option est portée par le contrat.

**Q3 — Un partenaire est-il partagé entre établissements d'un même groupe ?** Tranché : une fiche par établissement, même modèle que le client hébergé ([D-009](../../00-vision/journal-decisions.md#d-009--guest-360--la-fiche-client-appartient-à-létablissement-le-groupe-tient-un-annuaire-de-correspondance)). Le contrat-cadre groupe (M12-6) reste un objet distinct, propre au groupe.
