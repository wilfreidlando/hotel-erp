# M12-B2B-workflow — Cycle de vente entreprise (bon de commande → proforma → bon de livraison → facture)

> **Statut** : 25 août 2026 — cahier des charges, à planifier
> **Prérequis** : [M12 — Gestion commerciale](M12-gestion-commerciale.md), [M30 — Facturation](M30-facturation.md), [M22 — Salles de conférence](M22-salles-conference.md), [M-services-config](M-services-config.md)
> **Niveau** : Établissement (et groupe pour les contrats-cadres)

---

## Objectif

> Modéliser le **cycle complet** d'une vente B2B à une entreprise cliente
> (séminaire, mission, hébergement de groupe) — depuis la réception du
> **bon de commande** de l'entreprise jusqu'à la **facture finale**, en
> passant par la **proforma** de confirmation, le **bon de livraison**
> quotidien, et la **facturation à terme** sur compte débiteur
> entreprise. Le tout **rattaché au Partner** et à son
> **CityLedgerAccount** existants.

### Pourquoi ce module est **dans M12** et pas un module séparé

La proforma n'est pas un document isolé — c'est **un état dans le cycle
de vente B2B entreprise**. Le câblage existe déjà :

- `Partner` (M12) : la fiche entreprise
- `PartnerContract` (M12) : les conditions négociées (M12-2, M12-3)
- `CityLedgerAccount` (M12) : le compte débiteur de l'entreprise (ADR-0063)
- `Invoice` (M30) : la facture finale, qui a déjà `customer_kind =
  COMPANY` et `customer_id = partner.id` (M12-9 via `customer_id`)
- `DocumentSequence` (M6) : la numérotation personnalisable (Vol.1 §Module 6)

Tout est en place. Il manque le **fil conducteur** : la chaîne
`Bon de commande → Proforma → Bon de livraison → Facture` qui les
relie.

---

## Niveaux concernés

| Niveau | Ce que le module y fait |
|---|---|
| **Établissement** | Le cycle complet : BC reçu, proforma émise, séjours effectués, BLs quotidiens, facture finale sur compte débiteur. |
| **Groupe** | **Contrats-cadres B2B** négociés pour plusieurs établissements (déjà en M12, [P5 groupe](../niveau-groupe/processus.md#p5--contrat-cadre-b2b-négocié-au-groupe)). Une proforma multi-établissements (ex : un séminaire sur 2 hôtels) reste un chantier à ouvrir. |

---

## Le cycle B2B en 5 phases

### Phase 1 — Réception du **bon de commande** (BC)

L'entreprise cliente envoie un **bon de commande** (BC) à l'hôtel.
C'est l'**intention d'achat** formalisée : nombre de chambres, dates,
type de salle, effectifs, formule repas, etc.

- **Numéro** : `BC-YYYY-NNNNNN` (séquence séparée, posée sur `DocumentSequence::TYPE_PURCHASE_ORDER`).
- **Source** : l'entreprise (Partner) et son contrat-cadre actif (PartnerContract).
- **Statuts** : `received` → `accepted` → `converted_to_proforma` (terminal).
- **Champs BC** : dates, nombre de chambres, catégorie de chambre, salle
  réservée, effectifs, formule repas, extras demandés, prix négocié (s'il
  y a un PartnerContract actif), valid_until.
- **Origine** : le BC peut arriver scanné, par email, ou être saisi
  directement par le commercial de l'hôtel. **Le BC n'a pas d'écriture
  comptable** — c'est un document d'intention.

### Phase 2 — Émission de la **proforma** (PR)

L'hôtel répond au BC par une **proforma**. C'est un document
**déclaratif** (pas une écriture comptable) qui confirme le prix,
les conditions, le détail des prestations.

> **Point clé (porteur produit)** : la proforma est **strictement
> réservée au cycle B2B entreprise**. Une proforma n'a de sens
> **qu'envers un client identifié (Partner) et un contrat-cadre
> actif** (PartnerContract). Pour un client en séjour, un walk-in
> ou un service ponctuel, c'est une **facture ordinaire** (M30),
> pas une proforma. Aucune proforma « pour un particulier ».

- **Numéro** : `PR-YYYY-NNNNNN` (séquence séparée, `DocumentSequence::TYPE_PROFORMA`).
- **Source** : l'établissement, sur la base du BC.
- **`partner_id` obligatoire** : la proforma est **toujours** rattachée à un Partner. Pas de proforma sans Partner — c'est un invariant.
- **`partner_contract_id` optionnel** : si la proforma s'appuie sur un contrat-cadre actif, on le référence. Sinon, c'est un arrangement ad-hoc.
- **`purchase_order_id`** : le BC qui l'a déclenchée (optionnel — une proforma peut être émise sans BC si l'arrangement est verbal).
- **Lignes** : exactement les prestations promises (chambres × nuits, salle,
  repas par personne, pauses café, etc.). Les montants sont **éditables**
  par l'opérateur (négociation).
- **Total** : libre (somme des lignes éditées). **Pas** égal au prix
  catalogue, ni au coût réel du séjour. C'est le montant que l'entreprise
  présente à son employeur pour se faire rembourser.
- **Validité** : 30 jours par défaut (configurable par l'opérateur).
- **Statuts** : `draft` → `sent` → `accepted` (l'entreprise signe) →
  `converted_to_reservation` (terminal) — au-delà, `expired`.

> **Conséquence** : le modèle `Proforma.partner_id` est
> **`NOT NULL`**. Il n'existe pas de proforma sans Partner.

### Phase 3 — Conversion en **réservations** (exécution)

Quand la proforma est acceptée, l'opérateur la **convertit** en
réservations réelles. C'est **exactement le chemin de
`CreateGroupReservationAction` (M12)** qui existe déjà.

- La proforma alimente `CreateGroupReservationInput` :
  `is_master = true` (la mère est la proforma elle-même), les
  chambres deviennent les réservations filles avec `parent_reservation_id`.
- `partner_id` est propagé à toutes les chambres, ce qui déclenche
  l'application du tarif négocié (`Partner::activeContractFor`,
  M12-4) si un contrat est actif.
- La réservation mère (la proforma) porte l'`expected_room_count` et
  le `group_discount_percent` (M12-6).
- Un **folio de groupe** (folio_type = `GROUP`, cf. [M3 — multi-folios](M03-categories-chambres.md#multi-folios-sur-une-réservation)) peut être ouvert
  sur la mère — c'est lui qui reçoit les charges partagées (repas de
  groupe, salle, pauses café). Les folios individuels (`GUEST`) sur
  les chambres filles reçoivent ce qui est personnel.

### Phase 4 — **Bon de livraison** (BL) quotidien ou par événement

Pendant le séjour, pour chaque service **rendu** (repas servi, salle
utilisée, room service livré, etc.), un **bon de livraison** est
émis. C'est la **preuve de service rendu** que l'hôtel remet à
l'entreprise.

- **Numéro** : `BL-YYYY-NNNNNN` (séquence séparée, `DocumentSequence::TYPE_DELIVERY_SLIP`).
- **Lié à** : `proforma_id`, `partner_id`, `reservation_id` (chambre ou salle concernée).
- **Lignes** : les prestations effectivement rendues (pas celles promises
  dans la proforma). **Quantité × prix proforma** (les montants sont
  ceux de la proforma, pas ceux de la facture finale).
- **Statut** : `issued` (signé par le client) → `acknowledged` (l'entreprise
  reconnaît la réception). C'est l'événement qui **déclenche** la
  facturation du groupe : chaque BL consolidé en fin de séjour devient
  une `InvoiceLine` de la `Facture` finale.
- **Pas d'écriture comptable** au BL. Le BL est un document
  déclaratif — la facture, elle, crée l'écriture comptable.

### Phase 5 — **Facture finale** (FC)

En fin de séjour (ou à terme), l'opérateur **consolide toutes les
prestations effectivement rendues** (récoltées via les BLs et les
folio_charges) en une facture finale unique, envoyée à l'entreprise.

- **Numéro** : `FC-YYYY-NNNNNN` (déjà la séquence `DocumentSequence::TYPE_INVOICE`).
- **Lié à** : `partner_id`, `city_ledger_account_id` (depuis le folio CITY
  du groupe), `reservation_id`, `folio_id` (le folio maître GROUP).
- **Total** : consolidation des lignes de prestation réelles, avec
  arrondi D-032 sur la devise. L'arrondi est explicite (ligne
  `rounding_adjustment`), conformément à M30-15.
- **Rattachement** : `city_ledger_account_id` (le compte débiteur
  entreprise). `due_at = today + payment_terms_days` du compte (M12-11).
- **Statut** : `issued` (par défaut, après `ConsolidateFolioIntoInvoiceAction`)
  → `partially_paid` / `paid` au fur et à mesure des règlements, ou
  `overdue` si l'échéance passe. Une `Receivable` est auto-créée
  (cf. ADR-0063 §4).
- **Règle de dérogation** : si `total + balance > credit_limit`, refus
  via `EnsureCreditLimitNotExceededAction` (ADR-0063 §3), sauf motif
  de dérogation d'un manager.

---

## Règles métier

| # | Règle | Source |
|---|---|---|
| **M-B2B-1** | Le bon de commande est le **point d'entrée** de tout cycle B2B | Décision 25 août 2026 |
| **M-B2B-2** | La proforma **ne modifie aucune écriture comptable** : ni le journal, ni le grand livre, ni le compte débiteur, ni le folio | Décision 25 août 2026 |
| **M-B2B-2b** | La proforma est **strictement B2B entreprise** : `partner_id NOT NULL`. Pas de proforma pour un particulier en séjour, un walk-in ou un service ponctuel — c'est une **facture ordinaire** (M30). La proforma n'est jamais émise sans un `Partner` identifié | Décision 25 août 2026 |
| **M-B2B-3** | La proforma liste les **prestations promises** (chambres × nuits, salle, repas) avec des montants **éditables** par l'opérateur (négociation Cameroun) | Décision 25 août 2026 |
| **M-B2B-4** | Le bon de livraison est la **preuve de service rendu** ; il déclenche la facturation | Décision 25 août 2026 |
| **M-B2B-5** | La facture finale **consolide** tous les BLs et les folio_charges du séjour | Décision 25 août 2026 |
| **M-B2B-6** | Une prestation consommée par un employé pour son compte propre va sur son **folio individuel** (`GUEST`), **pas** sur la facture entreprise | Décision 25 août 2026 |
| **M-B2B-7** | Une prestation consommée pour l'événement (salle, repas de groupe) va sur le **folio GROUP** de la mère | Décision 25 août 2026 |
| **M-B2B-8** | Le tarif négocié (PartnerContract) s'applique **automatiquement** à toutes les réservations du BC | M12-4 (déjà câblé) |
| **M-B2B-9** | Le tarif négocié est **non cumulable** avec la remise de groupe (M12-6) — l'un prime, l'autre ne s'applique pas | M12-6 (déjà acté) |

---

## Données manipulées

| Entité | Rôle |
|---|---|
| **PurchaseOrder** (BC) | Bon de commande reçu d'une entreprise. Numéro `BC-YYYY-NNNNNN`. Lié à `partner_id` + `partner_contract_id` (éventuellement). Statut `received` → `accepted` → `converted_to_proforma`. **Aucune écriture comptable.** |
| **Proforma** (PR) | Réponse de l'hôtel au BC. Numéro `PR-YYYY-NNNNNN`. Lié à `purchase_order_id` + `partner_id`. Lignes éditables. Total libre. Validité 30 jours. **Aucune écriture comptable.** |
| **DeliverySlip** (BL) | Preuve de service rendu. Numéro `BL-YYYY-NNNNNN`. Lié à `proforma_id` + `reservation_id` (et `partner_id` par transitivité). Lignes = prestations réelles. Statut `issued` → `acknowledged`. **Aucune écriture comptable** — c'est un input de la facture. |
| **ProformaLine** | Une ligne de prestation dans la proforma. Référence à la prestation d'origine (séjour, room service, minibar, salle, repas). `unit_amount` = prix proforma, `amount` = `unit_amount × quantity`. Éditable. |
| **DeliverySlipLine** | Une ligne de service effectivement rendu dans le BL. Référence à la ligne proforma (pour la réconciliation). |

---

## Liaisons

| Sens | Module | Rôle |
|---|---|---|
| M-B2B → M12 | Gestion commerciale | Un BC, une proforma, un BL sont **toujours** rattachés à un Partner. Le tarif négocié du PartnerContract prime. |
| M-B2B → M30 | Facturation | La facture finale hérite de la proforma et des BLs. Mêmes règles de numérotation, mêmes actions. |
| M-B2B → M22 | Salles de conférence | Un BC peut inclure la location d'une salle de conférence. |
| M-B2B → M-services-config | Catalogue de services | Les lignes d'une proforma sont des références au catalogue de services configurables. |
| M-B2B → M34 | Stocks | Les prestations du BL qui consomment du stock déclenchent les décréments. |

---

## Architecture proposée

### Modèle `PurchaseOrder` (BC)

```php
final class PurchaseOrder extends Model
{
    public string $number;                  // BC-2026-000001
    public string $partner_id;              // FK → partners
    public ?string $partner_contract_id;    // FK → partner_contracts
    public string $status;                  // received | accepted | converted_to_proforma | rejected
    public array $requested_lines;          // JSON libre (ex: [{type: "room_night", qty: 5, ...}])
    public Carbon $valid_until;
    public ?Carbon $converted_proforma_id; // Proforma émise en réponse
}
```

### Modèle `Proforma` (PR)

```php
final class Proforma extends Model
{
    public string $number;                  // PR-2026-000001
    public string $partner_id;
    public ?string $purchase_order_id;      // Le BC qui l'a déclenchée
    public ?string $city_ledger_account_id; // Le compte débiteur entreprise
    public string $status;                  // draft | sent | accepted | converted_to_reservation | expired | rejected
    public string $currency;
    public array $lines;                    // [{service_id, label, quantity, unit_amount, amount}]
    public array $custom_lines;             // Lignes libres (non liées au catalogue)
    public float $total;                    // = sum(lines) — montant que l'entreprise présente
    public ?Carbon $valid_until;
    public ?Carbon $converted_at;           // Quand la proforma a été convertie en séjours
}
```

### Modèle `DeliverySlip` (BL)

```php
final class DeliverySlip extends Model
{
    public string $number;                  // BL-2026-000001
    public string $proforma_id;             // La proforma de référence
    public ?string $reservation_id;         // Chambre / salle / séjour
    public string $status;                  // issued | acknowledged | cancelled
    public array $lines;                    // [{proforma_line_id, label, quantity, unit_amount, amount}]
    public string $acknowledged_by;         // Nom de la personne qui signe
    public ?Carbon $acknowledged_at;
}
```

### 3 nouvelles `DocumentSequence` à créer

```php
// app/Domain/Configuration/Models/DocumentSequence.php
public const TYPE_PURCHASE_ORDER  = 'purchase_order';
public const TYPE_PROFORMA         = 'proforma';
public const TYPE_DELIVERY_SLIP    = 'delivery_slip';
```

### Migration à prévoir (chantier d'implémentation)

```sql
CREATE TABLE purchase_orders (...);
CREATE TABLE proformas (...);
CREATE TABLE delivery_slips (...);
```

---

## Comportement hors-ligne

Le cycle B2B est **full-online** — ce n'est pas de la saisie terrain,
c'est du commercial back-office. Pas de mode hors-ligne pour ce
module.

---

## Rôles et permissions

| Action | Qui |
|---|---|
| **Réceptionner un BC** | Commercial, directeur, réceptionniste senior — toute personne autorisée à manipuler des relations B2B |
| **Émettre une proforma** | Commercial, directeur — le service commercial |
| **Convertir une proforma en séjours** | Commercial, directeur — déclenche `CreateGroupReservationAction` |
| **Émettre un BL** | Serveur d'étage, réceptionniste, maître d'hôtel — quiconque constate qu'un service a été rendu |
| **Faire acquitter un BL** | Le client entreprise (signature) — pas un rôle système, c'est l'extérieur |
| **Émettre la facture finale** | Directeur, finance — la consolidation M30 |
| **Consulter l'historique d'une relation B2B** | Directeur, auditeur (M4) |

> **Note permissions** : 4 nouvelles permissions à créer au moment de
> l'implémentation : `establishment.b2b.purchase_order.receive`,
> `establishment.b2b.proforma.issue`, `establishment.b2b.delivery_slip.issue`,
> `establishment.b2b.invoice.issue`. Les 2 premières sont `is_sensitive = true`
> (falsifiable, manipulé par le commercial). Voir [M04 — Administration &
> sécurité](M04-administration-securite.md) pour le pattern `sensitive`.

---

## Écarts avec le code actuel

> **À créer entièrement.** Aucun des trois documents (BC, PR, BL)
> n'existe. Le câblage de M12 (Partner + CityLedgerAccount + M30 Invoice)
> est complet — c'est **le fil conducteur** entre ces trois qui manque.

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M-B2B-É1** | Aucun modèle `PurchaseOrder` | Élevée | Tranché — chantier futur |
| **M-B2B-É2** | Aucun modèle `Proforma` (la V1 du proforma a été remplacée par cette V2 — cf. historique du module) | Élevée | Tranché — chantier futur |
| **M-B2B-É3** | Aucun modèle `DeliverySlip` | Élevée | Tranché — chantier futur |
| **M-B2B-É4** | Aucun écran de saisie BC / PR / BL | Élevée | Tranché — chantier futur |
| **M-B2B-É5** | Aucune conversion automatique `proforma → CreateGroupReservationAction` | Élevée | Tranché — chantier futur |
| **M-B2B-É6** | Aucun `DocumentSequence::TYPE_PURCHASE_ORDER / TYPE_PROFORMA / TYPE_DELIVERY_SLIP` | Élevée | Tranché — chantier futur |

---

## Contexte Cameroun / Afrique — les cas typiques

### Cas 1 — Séminaire d'entreprise

- L'entreprise X envoie un BC : 10 chambres × 3 nuits + salle
  conférence (50 places) + déjeuner (3 services) + pauses café.
- L'hôtel émet une proforma à 60 000 XAF (tarif négocié majoré car
  l'entreprise demande des chambres en catégorie supérieure et un
  cocktail de clôture).
- L'entreprise signe, les séjours se font.
- Chaque jour, un BL est signé (par le responsable de l'entreprise sur
  place) pour les prestations consommées (repas, pauses café,
  suppléments).
- Au départ, la facture consolidée est émise, à terme (30 jours), sur
  le compte débiteur entreprise.

### Cas 2 — Mission individuelle (consultant, fonctionnaire)

- Le consultant réserve directement (BC = email ou bon oral) — une
  proforma est émise au **montant mission** demandé (ex : 60 000 XAF
  pour 3 nuits à 10 000 XAF + forfait mission 30 000 XAF).
- Le consultant paie lui-même 30 000 XAF (le coût réel du séjour).
- La proforma de 60 000 XAF est remise au consultant pour joindre à
  sa note de frais.
- **Aucune écriture comptable** n'est modifiée par la proforma.

### Cas 3 — Service additionnel non-prévu (extras)

- Pendant le séjour, un employé consomme un room service pour son
  compte personnel (pas pour l'entreprise). Cette consommation va
  sur son **folio personnel** (`folio_type = GUEST`), pas sur le
  folio GROUP de l'entreprise.
- Le BL entreprise ne contient **que** les prestations partagées
  (repas de groupe, salle, pauses café).
- À la facturation, l'entreprise paie uniquement ce qu'elle a
  commandé ; l'employé paie ses extras individuellement au check-out.

---

## Zones ouvertes

**Q1 — Le BC peut-il être reçu en plusieurs fois (un BC pour
l'hébergement, un autre pour la salle) ?** *Ma
recommandation : oui, plusieurs BC peuvent être rattachés à une
même proforma ou à un même séjour. La consolidation se fait au
niveau de la proforma.*

**Q2 — Un BC non signé est-il valide ?** *Ma recommandation : oui
en V1 — l'hôtelier camerounais travaille souvent sur la base d'un
simple email ou appel téléphonique. Le BC n'est qu'un **mémo**.
L'opérateur note l'origine (email, téléphone, scan).*

**Q3 — Un BL refusé par l'entreprise (service contesté) doit-il
être annulé ou simplement écarté de la facture ?** *Ma
recommandation : le BL est annulé (statut `cancelled`, motif
obligatoire) et la prestation correspondante est sortie de la
facture. La traçabilité reste complète.*

**Q4 — Une proforma peut-elle couvrir un séjour multi-établissements
(le groupe possède 2 hôtels) ?** *Ma recommandation : oui, mais c'est
un chantier à part. La proforma multi-établissements nécessite un
mécanisme de répartition des paiements entre établissements — non
traité ici.*

**Q5 — Un client en séjour (sans contrat B2B) peut-il recevoir une
proforma ?** *Ma recommandation : **non.** Le client en séjour
régularise sa note au check-out via une **facture ordinaire** (M30 —
éventuellement avec un **overridden total** si l'arrangement est
particulier). La proforma est **strictement B2B entreprise**,
toujours rattachée à un Partner. C'est la décision de cette session
du 25 août 2026.*

**Q6 — Un particulier en mission (consultant, fonctionnaire) peut-il
bénéficier d'une proforma ?** *Ma recommandation : oui, mais pas via
le M12-B2B-workflow. Le particulier en mission est soit (a) rattaché
à un Partner entreprise qui paye son séjour, soit (b) autonome. En
cas (a), c'est le Partner qui reçoit la proforma (le consultant
n'apparaît que comme guest_name sur les lignes). En cas (b), c'est
une facture ordinaire (M30) — pas de proforma. La proforma est
**toujours** un document B2B.*

**Q7 — Le pressing sur mesure (commande déposée → en traitement →
prête → livrée) doit-il être un service générique du M-services-config
ou un module séparé ?** *Ma recommandation : module séparé
(`M-new-laundry-workflow`) — la V1 du M-services-config gère
seulement le pressing à l'unité (prix fixe). Le workflow déposé
→ traitement → prêt → livré → payée est plus complexe et justifie
un module dédié. Voir [M-services-config §Zones ouvertes](../modules/M-services-config.md#zones-ouvertes--questions-à-arbitrer-avec-le-porteur-produit).*

---

## Documents liés

- [M12 — Gestion commerciale](M12-gestion-commerciale.md)
- [M30 — Facturation](M30-facturation.md)
- [M22 — Salles de conférence (et événements)](M22-salles-conference.md)
- [M-services-config — Catalogue de services configurable par établissement](M-services-config.md)
- [M34 — Stocks](M34-stocks.md)
- [M04 — Administration & sécurité](M04-administration-securite.md)
- [audit-ux-fb-service-2026-08-25.md](../audit-ux-fb-service-2026-08-25.md)
- [ADR-0062 — Settlement Service unique](../../decisions/0062-settlement-service-unique.md)
- [ADR-0063 — City Ledger & Group Reservations](../../decisions/0063-city-ledger-and-group-reservations.md)
- [D-027 — Premier marché : Cameroun](../../00-vision/journal-decisions.md#d-027--premier-marché-le-cameroun)
- [D-031 — Le B2B contractuel passe avant les allotements](../../00-vision/journal-decisions.md#d-031--le-b2b-contractuel-passe-avant-les-allotements)
- [D-073 — Modèle du partenaire B2B (M12)](../../00-vision/journal-decisions.md#d-073--modèle-du-partenaire-b2b-m12-entité-unique-typée-fiche-par-établissement-commission-portée-par-le-contrat)
