# Audit configuration / tarification / mise en service d'un établissement

> **Date** : 25 août 2026
> **Périmètre** : M1 (Établissements), M6 (Configuration & paramétrage avancé), M8 (Tarification), M12 (Gestion commerciale — volet B2B), P1 niveau Établissement (Mise en exploitation), P1 niveau Super Admin (Entrée d'un nouveau client), P2 niveau Super Admin (Validation), et les seeders d'amorçage
> **Lecture** : 6 fiches module lues en intégralité, 13 modèles audités, 11 actions, 4 controllers, 2 seeders, 2 listeners, 3 migrations, 4 commandes
> **Cadre** : [`AGENTS.md`](../../AGENTS.md) §« La documentation prime — un écart est un défaut du code »
> **Statut** : audit de conformité code ↔ doc. Aucun code modifié dans ce lot

---

## 0. Résumé exécutif

| Axe | Verdict |
|---|---|
| **Mise en service d'un établissement** (P1) | 🟡 **Incohérent** — le code couvre les 6 pré-requis côté *UI* (checklist), mais le backend n'en force que 2, le pipeline de seed par défaut a 3 dépendances silencieuses, et l'écran `/configuration` n'expose pas l'onglet **Taxes** que la checklist pointe |
| **Configuration M6** | 🟢 **Très avancé** — 9/13 politiques seedées, 4 construites le 25 août 2026, câblage M6→exploitation F&B complet (Chantier Settlement) — **sauf 4 angles morts listés §B** |
| **Tarification M8** | 🟢 **Avancé** — plancher, yield, promo, saison, statut, canaux, pension tous opérationnels et vérifiés (Chantier 28, 24 août 2026) — **sauf 2 angles morts listés §C** |
| **Mise en service M12/B2B** | 🟠 **Dette majeure** — partenaires, contrats et compte débiteur livrés (Chantier 14 + ADR-0063) — **la primauté du tarif négocié (M8-6/M12-5) n'est pas implémentée** : pas de `partner_id` sur `rate_plans` |

**Constat d'ensemble** : trois chantiers d'audit (Chantier 16, 28, 30) ont, en 8 jours, fermé l'essentiel des écarts. **Le produit est en mesure d'être mis en exploitation sur le premier hôtel de démonstration — mais pas encore comme produit généralisable** : il reste 3 angles morts que le porteur produit doit trancher avant de signer un premier client hors contexte maîtrisé.

---

## A. Mise en service d'un établissement (P1 niveau Établissement)

### A.1 Ce que la documentation prescrit (P1)

[Processus P1 — niveau Établissement](../niveau-etablissement/processus.md#p1--mise-en-exploitation-dun-établissement) fixe un **ordre contraignant** en 8 étapes, dont 6 reprises en checklist dashboard (`/establishments/setup`) :

| # | Pré-requis (checklist UI) | Code | Statut |
|---|---|---|---|
| 01 | **Structure physique** (bâtiments/ailes/étages) | `RoomWithoutStructureException` au check-in, voir [M1-7/M1-É1] | ✅ Garanti backend + UI |
| 02 | **Devise et taxes** (M1-12) | `ActivateEstablishmentAction` lève `EstablishmentNotReadyException` si `tax_id` ou `currency` vide sur l'objet *établissement* | 🟡 **Incomplet** — voir A.2 |
| 03 | **Politiques d'annulation + garantie** (M6-4/ADR-0044) | `PublishRatePlanAction` lève `RatePlanMissingPoliciesException` | ✅ Garanti backend + UI |
| 04 | **Numérotation des documents** (≥ 3 séquences : facture, avoir, fiche de police) | Compteur SQL direct dans `EstablishmentSetupResource::checklist()` | 🟡 **Incomplet** — voir A.3 |
| 05 | **Premier tarif publié** | Idem #03 (dépendance) | ✅ Garanti |
| 06 | **Organisation interne** (≥ 1 administrateur) | Compteur SQL direct | 🟡 **Non garanti backend** — voir A.4 |

### A.2 A2 — `ActivateEstablishmentAction` ne vérifie que 2 champs, pas les 6 pré-requis

**Fichier** : [`app/Domain/Establishment/Actions/ActivateEstablishmentAction.php:25-58`](../../../../hotel-erp-api/app/Domain/Establishment/Actions/ActivateEstablishmentAction.php)

```php
// Lignes 28-34 — SEULS champs contrôlés :
if (empty($establishment->tax_id))      { $missing[] = 'tax_id'; }
if (empty($establishment->currency))   { $missing[] = 'currency'; }
```

**Écart avec la checklist** (UI `/establishments/setup`) : la checklist calcule 6 pré-requis, mais l'API `POST /establishment/{id}/activate` n'en force que 2 sur l'objet *établissement lui-même*. Conséquence : un appelant qui contourne l'UI peut activer un établissement sans structure physique, sans politique, sans séquence, sans tarif, sans administrateur. **L'isolation par tenant tient, l'activation ne tient pas ses promesses.**

**Écart avec M6-7** (taxes) : la règle **M6-7** dit *« les taxes sont paramétrées par établissement »* et **M6-8quater** dit *« les obligations fiscales et déclaratives du pays d'exploitation sont du paramétrage »*. Le code vérifie `establishment.tax_id` (numéro fiscal de l'entreprise) mais **ne vérifie pas qu'une ligne `taxes` existe** — c'est le seeder par défaut qui s'en charge. Si le seeder échoue en silence (cf. M6-É20), l'établissement peut être activé sans aucune taxe applicable.

**Recommandation** :
1. Remplacer le contrôle à 2 champs par la **réplique serveur** de `EstablishmentSetupResource::checklist()` (même agrégations SQL) — un seul service, appelé par l'écran, le controller et la commande, garantit une source de vérité unique.
2. Ajouter la ligne fiscale (`tax_id`) **et** l'existence d'au moins une taxe `STATUS_ACTIVE` (cf. M6-7/M6-8quater) aux pré-requis.
3. Décider si l'absence d'un tarif publié est un blocage d'activation ou un simple avertissement — c'est un choix produit.

### A.3 A3 — L'onglet « Taxes » du Setup pointe vers une URL morte

**Fichiers** :
- [`resources/Group/EstablishmentSetupResource.php:131`](../../../../hotel-erp-api/app/Http/Resources/Group/EstablishmentSetupResource.php) — `'actionHref' => '/configuration?tab=taxes'`
- [`app/(backoffice)/configuration/components/`](../../../../hotel-erp-web/apps/app/app/(backoffice)/configuration/components/) — **aucun `taxes-tab.tsx`** (lecture du répertoire, 25 août 2026)

Composants présents côté `/configuration` :

```
approval-workflows-tab.tsx
configuration-tabs.tsx
currencies-tab.tsx
document-templates-tab.tsx
email-templates-tab.tsx
rate-periods-tab.tsx
role-thresholds-tab.tsx
sms-templates-tab.tsx
whatsapp-templates-tab.tsx
```

**L'onglet Taxes n'existe pas** alors qu'il est l'un des six pré-requis de la checklist. Conséquence : un opérateur qui clique sur « Configurer la fiscalité » depuis la mise en service arrive sur l'onglet par défaut, qui n'a rien à voir avec les taxes. Le **CRUD de Tax est implémenté** (actions `CreateTaxAction`/`UpdateTaxAction`/`DeleteTaxAction` + routes `POST /policies/tax`) — c'est **l'onglet qui manque**.

**C'est l'écart M6-É8 partiellement récurrent** : corrigé pour les 12 types de `policies` (Chantier 29), mais le **type `tax` est implémenté en backend sans façade front**.

**Recommandation** : ajouter `taxes-tab.tsx` (et le brancher dans `configuration-tabs.tsx`). Le `DefaultConfigurationSeeder` ne pose que 2 lignes (TVA 19,25 % + taxe de séjour 2 %) ; l'écran doit permettre la création/édition/suppression conformément à M6-7.

### A.4 A4 — L'organisation interne n'est pas un pré-requis backend

**Fichier** : [`resources/Group/EstablishmentSetupResource.php:177-181`](../../../../hotel-erp-api/app/Http/Resources/Group/EstablishmentSetupResource.php) — la checklist UI marque `organisationComplete` quand `$adminUsers > 0`, mais `ActivateEstablishmentAction` ne vérifie rien de tel.

**Risque** : un établissement peut être activé sans aucun administrateur. À la première connexion, personne ne peut accorder d'habilitation, et le seul utilisateur (le directeur auto-nommé à la création, s'il existe) est seul face à l'exploitation.

**Mitigation actuelle** : `D-022` autorise le responsable de groupe à s'auto-désigner directeur du premier établissement du groupe. **Cette exception d'amorçage n'est pas visible côté UI** et n'est pas rejouable — un établissement sans aucun admin reste tel quel.

**Recommandation** : ajouter `adminUsers > 0` aux pré-requis de `ActivateEstablishmentAction` (réplication serveur, cf. A.2). Afficher sur le dashboard de setup un lien explicite vers l'écran de désignation d'un directeur si l'établissement vient d'être créé.

### A.5 A5 — L'événement `EstablishmentCreated` n'est pas émis par les seeders

**Fichier** : [`database/seeders/E2ETenantSeeder.php:86-97`](../../../../hotel-erp-api/database/seeders/E2ETenantSeeder.php)

```php
$establishment = Establishment::firstOrCreate(
    ['code' => $establishmentCode],
    [
        'brand_id' => ...,
        'currency' => 'EUR',  // codé en dur, cf. M6-C1
        'country_code' => 'FR',
        'timezone' => 'Europe/Paris',
        'is_active' => true,
    ],
);
```

**Écart avec P1 (chemin nominal)** : `CreateEstablishmentAction` (le seul point d'entrée conçu pour cela) émet `EstablishmentCreated` → le listener `SeedDefaultConfigurationOnEstablishmentCreated` se branche et seed la configuration de base (devise, taxes, politiques, saison, langues, paiements). **`E2ETenantSeeder` court-circuite ce chemin en utilisant `Establishment::firstOrCreate` directement** — l'événement n'est pas émis, les listeners ne tournent pas, l'établissement de test n'a ni taxes ni politiques ni rate period.

**C'est exactement le défaut M6-É18** (cinq des six établissements de démo n'avaient aucun workflow) **répliqué sur la configuration** : le seeder n'utilise pas le point d'entrée nominal, donc rien d'automatique ne s'exécute.

**Recommandation** : remplacer `Establishment::firstOrCreate` par l'appel à `CreateEstablishmentAction` (avec un `actor_id` de seeder). Le test E2E gagne la cohérence automatique et démontre le bon chemin aux futurs intégrateurs.

### A.6 A6 — Le parcours d'onboarding front est antérieur à D-024

**Fichier** : [`apps/app/app/onboarding/page.tsx`](../../../../hotel-erp-web/apps/app/app/onboarding/page.tsx) — propose « Configurer vos chambres → Définir vos tarifs → Inviter votre équipe → Ajouter d'autres hôtels » en libre-service.

**Écart avec D-024** : la doc [niveau Super Admin §P1](../niveau-super-admin/processus.md#p1--entrée-dun-nouveau-client--sur-invitation) est sans ambiguïté — *« il n'existe aucune page d'inscription publique. L'entrée passe par un accord commercial, puis une invitation. »* L'**onboarding page est l'ancienne UX self-service**, jamais retirée.

**L'AGENTS.md est explicite** : *« le parcours d'inscription actuel est ouvert et laisse choisir librement un plan parmi les offres publiques : il devra être conditionné à une invitation valide portant l'offre convenue. »* (citation reprise dans [`niveau-super-admin/processus.md:68`](../niveau-super-admin/processus.md)).

**Recommandation** : retirer `/onboarding` ou le rebrancher sur le mécanisme d'invitation. Le `DomainServiceProvider` doit être inspecté pour s'assurer qu'aucun autre chemin ne crée un établissement sans passer par `CreateEstablishmentAction`.

### A.7 A7 — Le statut `pending_validation` n'a pas d'écran de file d'attente côté plateforme

**Fichiers** : [`PlatformEstablishmentValidationController`](../../../../hotel-erp-api/app/Http/Controllers/Api/V1/Platform/PlatformEstablishmentValidationController.php) existe (routes `validate`/`reject`) — bon.

**Manque** : aucun écran `/platform/establishments/pending` n'a été trouvé (à vérifier côté front, hors scope de cet audit). Si la file d'attente SA n'est pas exposée, le statut `pending_validation` (M1-13) **est posé en base par `CreateEstablishmentAction` ligne 64 mais jamais consommé par un opérateur humain** — l'établissement reste bloqué jusqu'à intervention en base.

**Recommandation** : vérifier la présence de l'écran côté front (test utilisateur réel recommandé). Si absent, créer une `PendingEstablishmentsListPage` avec un appel à `GET /platform/establishments?status=pending_validation` et un bouton « Valider / Refuser » câblé sur les endpoints existants.

### A.8 A8 — Le calcul de la nuitée n'est documenté nulle part (résolu — D-083)

> **Écart trouvé pendant cet audit, tranché le 25 août 2026.** Documente un comportement structurant (facturation, disponibilité, no-show) qui ne vivait que dans un docblock PHP.

**Constat** : la règle de calcul de la nuitée est implémentée par `App\Domain\Establishment\Support\NightCalculator::count()` et consommée par 6 actions + 1 commande planifiée :

| Consommateur | Usage |
|---|---|
| `CreateReservationAction` | Calcul du nombre de nuits à la création |
| `QuoteReservationAction` | Devis prospect |
| `UpsertReservationAction` | Mise à jour d'une réservation |
| `ExtendStayAction` | Prolongation de séjour |
| `ShortenStayAction` | Réduction de séjour |
| `CalculateRateAction` | Application des restrictions de durée du tarif |
| `RequalifyOverdueNoShowsCommand` | Calcul de l'heure d'arrivée effective pour la qualification no-show |

Aucune fiche (M1, M6, M9, M14) ne décrivait la formule — elle vivait dans un docblock de 24 lignes. Une politique `EarlyLatePolicy.standard_checkin_time` / `standard_checkout_time` porte **en double** les mêmes heures avec une finalité différente (facturation des suppléments d'arrivée anticipée / départ tardif), sans aucune articulation documentée.

**Tranchage** (porteur produit, 25 août 2026, options complètes dans [`pre-audit-heures-nuitees-2026-08-25.md`](./pre-audit-heures-nuitees-2026-08-25.md)) :

| Question | Décision |
|---|---|
| Localisation de la règle | **M1-25** (complète M1-18, source de vérité) |
| Articulation `Establishment` ↔ `EarlyLatePolicy` | **Option B — deux notions distinctes** : `Establishment` = horaire réel pratiqué ; `EarlyLatePolicy` = référence contractuelle pour la facturation des suppléments |
| Pré-requis P1 | **Inclus dans l'étape 3** (configuration réglementaire), pas un pré-requis distinct |
| Garde-fou horaires invalides | **Aucune contrainte** — base permissive (P9), `NightCalculator` retourne min 1 nuit |
| Entrée au journal | **Oui — D-083** |
| Zone tranchée M6 | **Oui — M6-Qx** |

**Livré** (en plus du présent audit) :
- Règles **M1-25** et **M1-26** ajoutées à [M01-etablissements.md](../modules/M01-etablissements.md#identité-et-réglementation)
- Ligne du catalogue des 13 politiques mise à jour dans [M06-configuration.md](../modules/M06-configuration.md) (politique Early/Late)
- Zone tranchée **M6-Qx** ajoutée à [M06-configuration.md](../modules/M06-configuration.md#zones-ouvertes)
- Étape 3 du processus **P1 niveau Établissement** complétée (mention des horaires, [niveau-etablissement/processus.md](../niveau-etablissement/processus.md))
- Décision **D-083** ajoutée à [journal-decisions.md](../../00-vision/journal-decisions.md#d-083--le-calcul-de-la-nuitée-utilise-les-horaires-configurés-sur-létablissement)

**Dette d'interface** (signalée, hors D-083) : l'écran `/establishments/[id]/setup` (dashboard P1) n'expose pas de raccourci direct vers la modification des horaires. L'opérateur passe par `/establishments` (portail groupe) — l'ergonomie est correcte mais non visible depuis le setup. À améliorer si le porteur produit le juge utile.

---

## B. Configuration M6 — angles morts résiduels

### B.1 Ce qui fonctionne (rappel)

*9 politiques sur 13 seedées automatiquement* (`DefaultConfigurationSeeder`) :
`annulation`, `garantie`, `no-show`, `modification`, `early-late`, `enfants`, `deposit`, `age`, `damage-deposit`, `payment-method`, `language`, `public-holiday` (12 types exposés côté UI depuis le Chantier 29).

*4 politiques construites le 25 août 2026* (M6-É1) : **Overbooking** (M9), **Groupe** (M9, ADR-0063), **Remboursement** (M30), **~Transfert/suspension~** (D-082, retirée du catalogue — pas une politique distincte).

*Câblage M6 ↔ exploitation F&B* (Chantier Settlement) :
- Devise résolue par `Currency::resolveFor()` (M6-É7/M6-C1 fermé)
- `PaymentMethodRule` lit `payment_methods.code` (M6-C3 fermé)
- Seuils `RoleThreshold` seedés par défaut + câblés sur l'exploitation (M6-C5 fermé)
- Snapshot devise + tax sur les 5 lignes F&B (M6-M1/M2 fermé)

### B.2 B1 — `currencies.rounding_increment` n'a pas de fallback cohérent

**Fichier** : [`app/Domain/Configuration/Models/Currency.php:101-104`](../../../../hotel-erp-api/app/Domain/Configuration/Models/Currency.php)

```php
private const array DEFAULT_ROUNDING_INCREMENT = [
    'XAF' => 25.0,
    'XOF' => 25.0,
];
```

**Écart avec D-032** : la règle d'arrondi au multiple de 25 est une **propriété de la devise**, pas du pays. Or le repli n'est posé que pour XAF et XOF. Un établissement qui saisit manuellement `currency.code = 'GNF'` (franc guinéen, qui n'a pas de sous-unité) ne bénéficiera pas du repli.

**Aggravant** : la table `currencies` peut être vide (cf. M6-É20) — `Currency::resolveFor()` instancie un objet transitoire avec `rounding_increment = null` pour toute devise absente du `DEFAULT_*`. La méthode `effectiveRoundingIncrement()` (ligne 162) retombe alors sur `10 ** -decimal_places` = 1 (pour XAF, où `decimal_places = 0`), ce qui **rend l'arrondi effectif inopérant** (multiple de 1, donc rien).

**C'est la réplique exacte de M6-É7** : un établissement XAF dont la ligne `currencies` n'a pas été seedée (avant le 25 août 2026, c'était tous) **ne voyait pas l'arrondi D-032 s'appliquer**. Le filet ISO 4217 dans `DEFAULT_ROUNDING_INCREMENT` n'a que XAF/XOF — il faut étendre le repli aux autres devises du marché cible (GNF, MGA, etc., au minimum) ou **poser `rounding_increment` systématique à la création de l'établissement**.

**Recommandation** :
1. Étendre `DEFAULT_ROUNDING_INCREMENT` à toutes les devises sans sous-unité ciblées par le produit (GNF, MGA, KMF, CDF, RWF, BIF).
2. Garantir par `DefaultConfigurationSeeder` que `rounding_increment` est **toujours non-null** sur la ligne `currencies` créée, pas seulement dérivée du code ISO.

### B.3 B2 — L'API `payment_methods` n'a pas de classification d'encaissement

**Fichier** : [`app/Domain/Configuration/Models/PaymentMethod.php`](../../../../hotel-erp-api/app/Domain/Configuration/Models/PaymentMethod.php) — pas de colonne `classification`.

**Écart avec M6-Q4** (zone ouverte, jamais tranchée) : le check-in (M14/M30) enregistre un paiement sous une des 8 catégories fermées (`CASH/CARD/BANK_TRANSFER/CHECK/MOBILE_MONEY/VOUCHER/CORPORATE/…`). La table `payment_methods` configurée par l'établissement n'a aucun lien avec cette classification. Conséquence : la liste de moyens présentée à l'opérateur au moment d'encaisser ne reflète pas ce qu'il a configuré.

**Le `M6-É9` (corrigé pour l'API) avait signalé le problème** — la colonne de classification n'a pas été ajoutée.

**Recommandation** : trancher M6-Q4 (colonne `classification` fermée vs `code` porteuse) et appliquer. L'encaissement au check-in (M14) et en POS (M19) doivent partager le même référentiel.

### B.4 B3 — `RoleThreshold.approval_required_above` est documenté mais non consommé

**Fichier** : [`app/Domain/Configuration/Models/RoleThreshold.php`](../../../../hotel-erp-api/app/Domain/Configuration/Models/RoleThreshold.php) — champ existe, type corrigé (M6-É11), écran refait (M6-Q5).

**Écart avec M6-É3** (rappel) : *« les seuils de validation existent comme donnée mais ne sont reliés à aucun circuit d'approbation opérationnel »*. **Aucun consommateur runtime** n'a été écrit en dehors des 3 seuils seedés et câblés par le Chantier Settlement :
- `SERVER`/`establishment.pos.apply_adjustment`/`percentage`/`10.00`/`pos_lead`
- `SERVER`/`establishment.pos.apply_adjustment`/`amount`/`25000.00 XAF`/`pos_lead`
- `CASHIER`/`establishment.cashier.close_session`/`amount`/`5000.00 XAF`/`director`

**Dette explicite** mentionnée dans [M6-É25](../../01-metier/modules/M06-configuration.md) : *« les seuils sont en XAF codé en dur dans le seeder (un établissement EUR verra ses seuils en XAF) »* + *« aucun circuit d'approbation n'exploite encore cette valeur pour bloquer réellement une action au-dessus du seuil »*.

**Recommandation** :
1. Dériver la devise des seuils du seeder (pas de constante) — la règle P9 l'interdit.
2. Étendre le mécanisme `RoleThreshold` aux autres modules : remises/gratuités Room Service, M12 (dépassement de la limite de crédit partenaire), etc.
3. Documenter la **sémantique réelle** de `approval_required_above` dans une nouvelle zone tranchée (cf. M6-Q5 qui a tranché le type mais pas le consommateur).

### B.5 B4 — Le workflow d'approbation Achats est fermé, les autres (M19, M31, M20) ne le sont pas

**État** : `M33` (Achats) — circuit complet, vérifié bout en bout le 25 août 2026 (Chantier 30). Trois workflows seedés automatiquement :
- `purchase_request.submitted` — chef de service
- `purchase_request.submitted` + seuil ≥ X — chef de service puis direction
- `supplier_invoice.disputed` — direction

**Écart** : aucun workflow n'est défini pour **M19 (POS — remise/gratuité au-delà du seuil)**, **M20 (room service — dépassement du tarif)**, **M31 (caisse — écart au-delà de X XAF)**, ou **M30 (remboursement exceptionnel)**. Le `AdjustmentThresholdGuard` et le `CashThresholdGuard` lisent les `RoleThreshold` mais ne créent pas de `WorkflowExecution` — **les seuils sont vérifiés, jamais transformés en validation managériale**.

**Recommandation** : appliquer le même patron que M33 à ces 4 domaines — créer 3-4 `WorkflowDefinition` seedés par défaut dans `DefaultConfigurationSeeder`, brancher `TriggerMatchingWorkflowAction` dans les actions concernées.

---

## C. Tarification M8 — angles morts résiduels

### C.1 Ce qui fonctionne (rappel — Chantier 28, 24 août 2026)

*Cycle de vie du tarif* : `DRAFT → ACTIVE → ARCHIVED` (M8-20/D-078), avec `PublishRatePlanAction` (politiques obligatoires), `ArchiveRatePlanAction`, `RestoreRatePlanToDraftAction` (M8-É18, 25 août 2026). Le bouton « Remettre en brouillon » permet un chemin retour depuis l'archivage.

*Moteur de calcul* : `CalculateRateAction` applique successivement `base_rate` → `RatePeriod.adjustment_percent` → `YieldRule` (en direct au devis, ADR-0060) → `FloorPrice` (clamp systématique, ADR-0060/D-077), à l'échelle exacte de la devise (M8-É7 fermé).

*Promotions* : `ApplyPromoCodeAction` (devis) + `RedeemPromoCodeAction` (à la confirmation, jamais au devis — M8-É11). Le **refus de descendre sous le plancher** est garanti (M8-15).

*Immutabilité du prix vendu* (M8-5) : `PersistReservationPricingAction` fige `total_amount`/`tax_amount`/`nightly_rate`/`line_total` à la confirmation. `PostNightlyRoomChargeAction` facture depuis ces valeurs figées, **ne relit jamais** `RatePlan`.

### C.2 C1 — Aucun tarif négocié partenaire (M8-6 / M12-5) n'est implémenté

**Recherche** : `partner_id` sur `rate_plans` → **aucun résultat**. La migration [`2026_08_24_000005_link_partners_to_city_ledger_and_reservations`](../../../../hotel-erp-api/database/migrations/2026_08_24_000005_link_partners_to_city_ledger_and_reservations.php) rattache les partenaires au city_ledger et aux réservations, **pas aux tarifs**.

**Écart** :
- M8-6 — *« un tarif ne peut jamais être inférieur au prix plancher »* — OK, mais le **tarif négocié** lui-même (qui peut être supérieur ou inférieur au prix public) n'existe pas comme objet.
- M8-3 — *« les tarifs sont différenciés par canal : agence, entreprise, groupe, particulier, programme de fidélité »* — la différenciation se fait par `is_public`/`is_sellable_on_ota` (booléens), pas par entité.
- M12-5 — *« les tarifs négociés priment sur les tarifs publics affichés »* — **violation** : aucune primauté n'est appliquée.
- M12-2 — *« un contrat porte une grille de commission et une durée de validité »* — la table `partner_contracts` existe mais le **lien contract → tarif** n'est pas posé.

**C'est l'écart M12 bloquant** : la primauté du tarif négocié est dans la documentation depuis le lot 10, et le module M12 (Chantier 14) a livré partenaires/contrats/compte débiteur sans raccorder la tarification.

**Recommandation** :
1. Ajouter une migration `add_partner_id_to_rate_plans` (nullable + index).
2. Étendre `CalculateRateAction` : si un `partner_id` est fourni et qu'un `RatePlan` actif existe pour (categorie, partner, date), l'utiliser à la place de `RatePlan::query()->where('is_public', true)`.
3. Étendre l'UI `/pricing` pour rattacher un tarif à un partenaire (filière par partenaire, pas par canal booléen).
4. Documenter le **mode de résolution** : un seul tarif candidat par couple (categorie, partner, date) — la primauté est triviale.

### C.3 C2 — La veille concurrentielle n'existe pas (M8-13, déjà reporté)

**Statut** : *« reporté »* dans [M8-É4](../../01-metier/modules/M08-tarification.md) — M8-Q3 *toujours ouverte, non re-tranchée*. Sans objet à fermer dans ce lot, juste à **rappeler** comme dette connue.

### C.4 C3 — Le code promo n'est pas saisissable depuis l'écran de réservation

**Écart** : M8-É12 — *« aucun champ de saisie de code promotionnel n'existe sur l'écran de création de réservation »*. L'API accepte déjà `promo_code` ; seul l'écran manque.

**Recommandation** : ajouter un champ `Code promo` sur le formulaire de nouvelle réservation, à côté de la sélection du tarif. Validation à la saisie, affichage de la réduction en temps réel (réutilisation de `useRatePeriodList`/`useTaxList`).

### C.5 C4 — Le yield ne consulte que l'occupation passée, pas l'historique

**Fichier** : [`app/Domain/Rate/Support/EstablishmentOccupancyResolver.php`](../../../../hotel-erp-api/app/Domain/Rate/Support/EstablishmentOccupancyResolver.php) — non audité en détail, mais le contrôle est fait par nuit avec `occupancyPercentFor()`.

**À vérifier** (hors scope) : la cohérence entre l'occupation consultée et les **réservations déjà confirmées** (incluant les réservations pending reallocation, M1-14, ou les no-show M8-13). Sans test, le yield peut sous-estimer l'occupation effective.

---

## D. Mise en service B2B (M12) — angles morts

### D.1 D1 — Pas de tarif négocié (cf. C2)

Voir C2 — c'est l'écart M12-2/M12-5 le plus visible.

### D.2 D2 — La commission (M12-7 à M12-10) n'est pas implémentée

**Statut** : *« Chantier 14 (23 août 2026) — partenaires, contrats et priorité du tarif négocié livrés »* — annonce de la livraison déjà signalée comme partielle. Le **calcul automatique de commission en fin de période** (M12-8) n'a pas de tâche planifiée. La fiche M12 elle-même est explicite : *« Commission, production et contrat-cadre groupe restent ouverts »* (Statut de la fiche).

**Recommandation** : ajouter une commande `commissions:calculate-monthly` qui agrège la production facturée par partenaire/contrat/établissement et écrit une ligne `commission_calculations` (modèle à créer). Le `commission_calculations.month` devient la base de la facturation de commission (M30 cycle B2B).

### D.3 D3 — Le compte débiteur (M12-11/M12-12) est livré (ADR-0063), mais pas la procédure de relance (M12-13)

**Statut** : `CityLedgerAccount` et `CityLedgerEntry` sont créés (migration [`2026_08_24_000005_link_partners_to_city_ledger_and_reservations`](../../../../hotel-erp-api/database/migrations/2026_08_24_000005_link_partners_to_city_ledger_and_reservations.php)). `M12-12` (dépassement de la limite de crédit) est câblée côté backend.

**Écart** : M12-13 — *« un solde impayé après le départ du client bascule en créance et suit un processus de relance »* — **pas de plan de relance**, pas de tâche planifiée, pas de modèle `dunning_letter`. Le `FlagOverdueReceivablesCommand` existe (liste `app/Console/Commands/FlagOverdueReceivablesCommand.php`) mais **ne fait que signaler** — il n'écrit pas de plan.

**Recommandation** :
1. Étendre `FlagOverdueReceivablesCommand` pour écrire un `dunning_plan` (modèle à créer) à 1ère, 2ème, 3ème relance.
2. Brancher `TriggerMatchingWorkflowAction` sur le passage en `OVERDUE_30_DAYS` (workflow direction financière).
3. Étendre `NotificationDispatcher` (M41) pour envoyer un rappel au partenaire sur chaque palier.

---

## E. Synthèse — ce qui doit être tranché avant premier client réel

| # | Écart | Gravité | Action | Porteur |
|---|---|---|---|---|
| A.2 | `ActivateEstablishmentAction` à 2 champs vs checklist à 6 | **Élevée** | Réplication serveur de la checklist | Tech (Chantier 31) |
| A.3 | Onglet `taxes-tab.tsx` manquant côté `/configuration` | **Élevée** | Créer + brancher | Tech (Chantier 29.2) |
| A.4 | Pré-requis « admin » non garanti backend | **Moyenne** | Ajouter au contrôle d'activation | Tech (Chantier 31) |
| A.5 | Seeders E2E qui court-circuitent `CreateEstablishmentAction` | **Moyenne** | Refactor E2ETenantSeeder | Tech (Sprint F1-T7) |
| A.6 | Onboarding front self-service antérieur à D-024 | **Élevée** | Retrait ou rebranchement sur invitation | Tech + Produit |
| A.7 | Pas d'écran de file d'attente SA `pending_validation` | **Moyenne** | Vérifier + créer si absent | Tech |
| B.1 | `DEFAULT_ROUNDING_INCREMENT` incomplet | **Moyenne** | Étendre aux devises du marché cible | Tech (Chantier 3.2) |
| B.2 | Pas de classification d'encaissement sur `payment_methods` | **Élevée** | Trancher M6-Q4 + appliquer | Produit + Tech |
| B.3 | `RoleThreshold.approval_required_above` non consommé hors Settlement | **Moyenne** | Étendre à M19/M20/M30/M31 | Tech |
| B.4 | Workflows d'approbation absents hors Achats | **Moyenne** | Appliquer le patron M33 à 4 domaines | Tech |
| C.2 | **Pas de tarif négocié partenaire** (M8-6 / M12-5) | **Bloquante** | Migration + extension moteur + UI | Tech (Chantier 32) |
| C.4 | Pas de saisie code promo en réservation | **Faible** | UI uniquement | Tech (Chantier 28.2) |
| D.2 | Commission M12 non calculée | **Élevée** | Modèle + commande planifiée | Tech (Chantier 14.2) |
| D.3 | Pas de plan de relance (M12-13) | **Élevée** | Modèle dunning + extension commande | Tech (Chantier 14.3) |

**Trois écarts bloquants pour la mise en production** :
1. **C.2** — primauté du tarif négocié
2. **A.2** — backend activation plus strict que la checklist
3. **B.2** — classification d'encaissement

**Tout le reste** est traitable en chantier, à intégrer au plan d'exécution [05-execution/plan.md](../../05-execution/plan.md).

---

## F. Méthode et périmètre de cet audit

| Source | Fichiers lus | Profondeur |
|---|---|---|
| **M1** Établissements | [`docs/01-metier/modules/M01-etablissements.md`](../modules/M01-etablissements.md), [état M1-É*], [`CreateEstablishmentAction`](../../../../hotel-erp-api/app/Domain/Establishment/Actions/CreateEstablishmentAction.php), [`ActivateEstablishmentAction`](../../../../hotel-erp-api/app/Domain/Establishment/Actions/ActivateEstablishmentAction.php), [`EstablishmentSetupController`](../../../../hotel-erp-api/app/Http/Controllers/Api/V1/Establishment/EstablishmentSetupController.php), [`EstablishmentSetupResource`](../../../../hotel-erp-api/app/Http/Resources/Group/EstablishmentSetupResource.php) | Intégrale |
| **M6** Configuration | [`docs/01-metier/modules/M06-configuration.md`](../modules/M06-configuration.md), [`Currency`](../../../../hotel-erp-api/app/Domain/Configuration/Models/Currency.php), [`Tax`](../../../../hotel-erp-api/app/Domain/Configuration/Models/Tax.php), [`TaxResolver`](../../../../hotel-erp-api/app/Domain/Configuration/Services/TaxResolver.php), [`DefaultConfigurationSeeder`](../../../../hotel-erp-api/app/Domain/Configuration/Seeders/DefaultConfigurationSeeder.php), [`BackfillDefaultConfigurationCommand`](../../../../hotel-erp-api/app/Console/Commands/BackfillDefaultConfigurationCommand.php), [`SeedDefaultConfigurationOnEstablishmentCreated`](../../../../hotel-erp-api/app/Listeners/Configuration/SeedDefaultConfigurationOnEstablishmentCreated.php) | Intégrale |
| **M8** Tarification | [`docs/01-metier/modules/M08-tarification.md`](../modules/M08-tarification.md), [`RatePlan`](../../../../hotel-erp-api/app/Domain/Rate/Models/RatePlan.php), [`CalculateRateAction`](../../../../hotel-erp-api/app/Domain/Rate/Actions/CalculateRateAction.php) | Intégrale + 6 actions M8 auditées en surface |
| **M12** B2B | [`docs/01-metier/modules/M12-gestion-commerciale.md`](../modules/M12-gestion-commerciale.md), `Partner`, `PartnerContract` (lecture en surface) | Partielle |
| **P1** Mise en exploitation | [`docs/01-metier/niveau-etablissement/processus.md`](../niveau-etablissement/processus.md), [`docs/01-metier/niveau-groupe/processus.md`](../niveau-groupe/processus.md), [`docs/01-metier/niveau-super-admin/processus.md`](../niveau-super-admin/processus.md) | Intégrale |
| **Front** | [`apps/app/app/onboarding/page.tsx`](../../../../hotel-erp-web/apps/app/app/onboarding/page.tsx), [`apps/app/app/(backoffice)/configuration/components/`](../../../../hotel-erp-web/apps/app/app/(backoffice)/configuration/components/) | Répertoire + 1 fichier |
| **Seeders** | [`E2ETenantSeeder`](../../../../hotel-erp-api/database/seeders/E2ETenantSeeder.php) | Intégrale |

**Limites** : aucune exécution de `tinker` ni de navigateur dans ce lot. Les constats sont tirés de la **lecture directe** des fichiers et de la comparaison avec la documentation de référence. Une **vérification par exécution réelle** (comme pratiquée pour les Chantiers 16, 28, 29, 30) est recommandée avant de clore chaque écart.
