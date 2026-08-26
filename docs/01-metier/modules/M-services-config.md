# M-services-config — Services génériques configurables par établissement (POS unifié)

> **Statut** : 25 août 2026 — cahier des charges, à planifier
> **Prérequis** : [M19](M19-point-de-vente.md), [M20](M20-room-service.md), [M17](M17-minibar.md), [M22](M22-salles-conference.md), [M30](M30-facturation.md)
>
> **Note 25 août 2026** : M21 (Spa) et M23 (Événements) sont supprimés et
> absorbés respectivement par M-services-config (spa comme service
> générique) et M22 (événements comme cas d'usage d'une réservation de
> salle). Voir [M21-spa-bien-etre](M21-spa-bien-etre.md) et
> [M23-evenements](M23-evenements.md) pour la justification.
> **Niveau** : Établissement

---

## Objectif

> Permettre à un établissement de **vendre n'importe quel service
> additionnel** (spa, blanchisserie, parking, excursions, boutique,
> pressing, etc.) à travers un **point de vente unifié** —
> configurable, configurable par l'établissement, sans qu'on ait à
> connaître tous les services possibles à l'avance.

### Le point clé de cette révision (porteur produit, 25 août 2026)

Le porteur produit a clarifié la **distinction** entre deux familles
de modules :

| Famille | Modules | Nature |
|---|---|---|
| **Modules spécialisés** (à part entière) | [M19 — POS / Restaurant / Bar](M19-point-de-vente.md), [M20 — Room Service](M20-room-service.md), [M17 — Minibar](M17-minibar.md), [M22 — Salles de conférence](M22-salles-conference.md) | Ces modules ont leur **propre cycle de vie**, leur propre UI, leur propre catalogue. Le POS M19 a son catalogue `pos_items` ; le Room Service a `room_service_items` ; le Minibar a `minibar_inventory_items` ; la Salle a `conference_rooms`. **Ces modules ne sont pas absorbés** par M-services-config. |
| **Services génériques** (POS unifié) | Spa, blanchisserie, pressing, parking, excursions, boutique d'accueil, location de salle extérieure, etc. | Ces services passent par un **POS unifié de services**. L'établissement les **configure** dans son catalogue et les vend à la volée. C'est ce module. |

Le **M-services-config** gère donc uniquement la **deuxième
famille** : les services génériques que l'établissement vend au comptoir
ou via une borne de service. Les modules spécialisés conservent leur
**indépendance** et leur cycle de vie propre.

### Spa : tout passe par M-services-config (M21 supprimé)

Le **spa** n'est plus un module à part. Tous les produits spa
(huiles, massages courts, accès piscine, etc.) et tous les services
spa sont désormais des **services génériques** vendus via
M-services-config, catégorie `SPA`.

Si l'établissement veut un **booking spa** (rendez-vous avec
praticien, créneau, durée), c'est un futur chantier qui **étend**
M-services-config avec un sous-type `category = SPA_BOOKING`. Pas
de module séparé.

---

## Niveaux concernés

Établissement uniquement. Le siège (groupe) ne gère pas le
catalogue des établissements.

---

## Trois types de clients pour la facturation

C'est un concept clé introduit par le porteur produit. Un système
de service doit distinguer trois types de clients :

| Type de client | Description | Mode de facturation |
|---|---|---|
| **Client en séjour** | Client hébergé à l'hôtel, qui consomme un service additionnel (spa, pressing, parking, etc.) | Ses consommations s'ajoutent à son folio de séjour (`folio_type = GUEST`). Au check-out, la facture consolidée couvre tout. |
| **Client enregistré, sans séjour** | Client connu de l'hôtel (a déjà séjourné, a une fiche `Guest`) qui revient pour un service. Pas de séjour en cours. | Ses consommations vont sur un **folio de passage** dédié (peut être `GUEST` ou `PERSONAL`). Paiement direct à chaque service. |
| **Personne de passage** | Quelqu'un qui consomme un service sans être enregistré. Le serveur saisit le nom, le contact, et c'est tout. | Paiement direct, **aucune fiche `Guest` créée** par défaut — traçabilité minimale. |

**Conséquence technique** : un service doit accepter un `folio_id`
**nullable** sur chaque vente, et un mode de règlement direct
(`Payment::KIND_STANDALONE_CASH` — déjà en place, cf.
`SettlementService::resolveKind()`).

---

## Règles métier

| # | Règle | Source |
|---|---|---|
| **M-SC-1** | Un établissement peut **ajouter, désactiver, ou retirer** un service générique de son catalogue. La suppression est logique (soft delete), jamais physique — l'historique reste intact | Décision 25 août 2026 |
| **M-SC-2** | Chaque service porte un **type** : `SERVICE_PRODUCT` (pressing, parking, excursion, boutique) ou `SERVICE_BOOKING` (cas du spa pris comme produit de service, pas comme rendez-vous). Le type `SERVICE_BOOKING` est distinct de M21 (vrai booking avec practitioner) | Décision 25 août 2026 |
| **M-SC-3** | Le catalogue est **seedé par défaut** avec les services génériques typiques d'un hôtel camerounais : pressing, parking, excursions, boutique d'accueil. L'opérateur désactive ceux qu'il ne propose pas | Contexte Cameroun |
| **M-SC-4** | Quand l'opérateur **ajoute un service custom** (ex : « pressing rapide », « location de VTT »), il définit : nom, description, prix, taxes applicables, mode de règlement (folio / direct), horaires | Décision 25 août 2026 |
| **M-SC-5** | Chaque service a une **hiérarchie de taxes** : la taxe configurée sur l'article (M6) s'applique à la ligne. Pas de double taxation | Conformité M30 |
| **M-SC-6** | L'opérateur peut **lier un service à un folio type** par défaut (folio de passage, folio de séjour). Quand un service est vendu, le système propose le bon folio selon le type de client | Décision 25 août 2026 |
| **M-SC-7** | Les **horaires de service** (M20-4) sont portés au niveau de chaque service : disponibilité par jour de la semaine, plages horaires. Un service désactivé par horaire n'apparaît pas dans le menu | Décision 25 août 2026 |
| **M-SC-8** | Une **annulation de service** est une action simple : marquer l'agrégat avec un statut `cancelled` et un motif obligatoire. Aucune écriture comptable, aucune cascade | Pratique courante |
| **M-SC-9** | Si l'opérateur veut **facturer un élément non pris en compte** par les modules standard (pourboire, service additionnel exceptionnel), il peut **ajouter une ligne libre** à un folio (`FolioCharge`) ou à une facture (`InvoiceLine`) au moment de la clôture | Décision 25 août 2026 |
| **M-SC-10** | Le service rendu alimente le **folio du client** (en séjour → folio `GUEST`, sans séjour → folio de passage). C'est la même mécanique que M19 (POS) — un service générique est **une vente de plus** | Décision 25 août 2026 |
| **M-SC-11** | Le stock (M34) est décrémenté si le service est lié à un `stock_item` (ex : bouteille d'eau minérale en vente, produit cosmétique de la boutique). Sinon (pressing, parking), pas de décrément | Conformité ADR-0029 |

---

## Architecture proposée

### Distinction claire avec M19 (POS Restaurant/Bar)

| Aspect | M19 (POS Restaurant/Bar) | M-services-config (POS services) |
|---|---|---|
| **Domaine** | Restauration, bar | Services génériques (spa, blanchisserie, parking, etc.) |
| **Table des articles** | `pos_items` | `service_items` (catalogue générique) |
| **Agrégat de vente** | `PosSale` | `ServiceSale` (ou réutilise `PosSale` avec `channel = SERVICE`) |
| **Lignes** | `pos_sale_lines` | `service_sale_lines` (ou `pos_sale_lines` avec `service_item_id`) |
| **Workflow** | Ouverture table, ajout articles, envoi cuisine, encaissement | Vente à la volée (pas de table, pas de KDS — sauf pour les produits à préparer) |
| **UI** | `service-workspace.tsx` (plan de salle / counter list) | `service-pos.tsx` (POS générique de services) |
| **Catalogue par défaut** | Articles de restauration seedés (plats, boissons) | Services génériques seedés (pressing, parking, excursions, boutique) |

### Distinction claire avec M18 (Blanchisserie)

M18 ne couvre désormais **que le linge de l'hôtel** (draps,
serviettes, nappes — un stock en rotation adjacent à M15
housekeeping). Le **linge du client** (pressing à l'unité) est un
**service générique** vendu par M-services-config (catégorie
`LAUNDRY`). Le **pressing sur mesure** (commande déposée →
traitement → prêt → livré → payée) est un futur module
`M-new-laundry-workflow` à part.

C'est à arbitrer. M-services-config couvre le **produit générique
sans cycle de vie** (pressing à l'unité, prix fixe). Un vrai
**pressing sur mesure** nécessitera un module M18 dédié avec cycle
de vie complet.

### Modèle `Service` (catalogue générique)

```php
final class Service extends Model
{
    public string $name;                       // "Pressing chemise", "Bouteille eau 50cl"
    public string $description;
    public ServiceCategory $category;          // LAUNDRY | PARKING | EXCURSION | SHOP | OTHER
    public string $currency;
    public Money $default_price;              // prix catalogue par défaut
    public ServiceBillingMode $billing_mode;   // FOLIO | DIRECT
    public ?int $duration_minutes;             // optionnel — pour les services à durée
    public bool $is_active;
    public ?string $stock_item_id;             // optionnel — pour le décrément stock
    public array $custom_fields;               // JSON libre
    public string $tenant_id;                  // BelongsToTenant
}
```

### Modèle `ServiceSale` (vente de service)

```php
final class ServiceSale extends Model
{
    public string $number;                     // SRV-2026-000001
    public string $partner_id;                 // nullable — walk-in n'a pas de partner
    public ?string $folio_id;                  // GUEST / PERSONAL / null si walk-in
    public ?string $reservation_id;            // si le client est en séjour
    public string $channel;                    // FOLIO | DIRECT
    public string $status;                     // open | paid | cancelled
    public string $currency;
    public array $lines;                       // [{service_id, label, quantity, unit_price, amount}]
    public float $total;
    public float $paid_amount;
    public float $balance;
    public string $tenant_id;
}
```

### Seeder par défaut — Cameroun

```php
// DefaultServicesSeeder — applique à chaque nouvel établissement
$defaults = [
    ['name' => 'Pressing chemise', 'category' => 'LAUNDRY', 'default_price' => 2500],
    ['name' => 'Pressing costume', 'category' => 'LAUNDRY', 'default_price' => 5000],
    ['name' => 'Pressing robe', 'category' => 'LAUNDRY', 'default_price' => 4500],
    ['name' => 'Pressing rapide (1h)', 'category' => 'LAUNDRY', 'default_price' => 5000],
    ['name' => 'Lavage simple (kg)', 'category' => 'LAUNDRY', 'default_price' => 3000],
    ['name' => 'Parking jour', 'category' => 'PARKING', 'default_price' => 5000],
    ['name' => 'Parking nuit', 'category' => 'PARKING', 'default_price' => 3000],
    ['name' => 'Excursion 1/2 journée', 'category' => 'EXCURSION', 'default_price' => 15000],
    ['name' => 'Excursion journée', 'category' => 'EXCURSION', 'default_price' => 25000],
    ['name' => 'Eau minérale 50cl', 'category' => 'SHOP', 'default_price' => 1000, 'stock_item_id' => ...],
    ['name' => 'Soda 33cl', 'category' => 'SHOP', 'default_price' => 1500, 'stock_item_id' => ...],
    ['name' => 'Café / Thé', 'category' => 'SHOP', 'default_price' => 2500],
    ['name' => 'Bières locales', 'category' => 'SHOP', 'default_price' => 2500, 'stock_item_id' => ...],
    ['name' => 'Cigarettes', 'category' => 'SHOP', 'default_price' => 1500],
    ['name' => 'Chargeur téléphone', 'category' => 'SHOP', 'default_price' => 3000],
    ['name' => 'Adaptateur prise', 'category' => 'SHOP', 'default_price' => 2500],
    ['name' => 'Casier (par jour)', 'category' => 'OTHER', 'default_price' => 1000],
];
```

L'opérateur désactive ce qu'il ne propose pas. Il peut en ajouter
d'autres (pressing rapide premium, location de VTT, etc.).

---

## Comportement hors-ligne

Le POS de service est **hors-ligne enabled** (M-class B —
événements ajoutés, solde recalculé serveur), comme le POS M19. Les
ventes s'enregistrent localement puis se synchronisent.

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Voir le catalogue | Tout personnel de l'établissement |
| Ajouter / modifier / désactiver un service | Directeur, administrateur, responsable POS |
| Vendre un service | Réceptionniste, serveur d'étage, voiturier, tout personnel autorisé au POS |
| Configurer les horaires | Responsable du service |

> **Note permissions** : un service « sensible » (ex : pressing
> avec accès aux chambres, ou excursion avec un transfert d'argent)
> sera marqué `is_sensitive = true` et restreint à un sous-ensemble de
> rôles. Voir [M04 — Administration & sécurité](M04-administration-securite.md).

---

## Écarts avec le code actuel

> **À créer entièrement.** Le concept de catalogue générique
> n'existe pas — chaque module spécialisé a son propre table
> (`pos_items`, `room_service_items`, `minibar_inventory_items`,
> `spa_services`, `conference_rooms`).

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M-SC-É1** | Aucun modèle `Service` (catalogue générique) | Élevée | Tranché — chantier futur |
| **M-SC-É2** | Aucun modèle `ServiceSale` (vente de service) | Élevée | Tranché — chantier futur |
| **M-SC-É3** | Aucun écran POS unifié de services (`/services/pos`) | Élevée | Tranché — chantier futur |
| **M-SC-É4** | Aucun `DefaultServicesSeeder` | Élevée | Tranché — chantier futur |
| **M-SC-É5** | Aucune permission `establishment.services.sell` | Élevée | Tranché — chantier futur |
| **M-SC-É6** | Aucun décrément stock pour les services génériques (pressing n'a pas de stock_item_id ; eau minérale si) | Moyenne | Tranché — chantier futur |

---

## Contexte Cameroun / Afrique — principes de négociation

Le porteur produit a partagé le contexte opérationnel du marché
cible qui doit être respecté par le système :

1. **La négociation est systématique.** Le prix d'un service peut
   être fixé selon un barème, mais on peut enregistrer un autre prix
   pour un client spécifique.

2. **Les arrangements tarifaires** sont nombreux et locaux. Le
   système doit supporter une **saisie libre des montants** sans
   contraindre au prix catalogue.

3. **Le paiement peut être cash, mobile money, ou facturation à
   terme** (cf. ADR-0063 sur le compte débiteur).

Ces principes sont déjà reflétés dans les modules existants (M19
override de prix, M12 compte débiteur, M30 facture). Le module
M-services-config les **centralise et les expose** à l'opérateur.

---

## Zones ouvertes — questions à arbitrer avec le porteur produit

**Q1 — Le POS de service doit-il être un écran séparé du POS
restaurant/bar, ou un onglet du même écran ?** *Ma
recommandation : un écran séparé (`/services/pos`) avec son propre
workspace — un serveur d'étage qui vend un pressing à un client n'est
pas dans le même état mental qu'un serveur de restaurant qui prend
une commande table 12.*

**Q2 — Un service de pressing peut-il être vendu **à l'avance**
(prospect qui réserve et paie en ligne) ou uniquement **sur place**
(client à la réception) ?** *Ma recommandation : uniquement sur
place en V1. La réservation de services à l'avance (pressing
planifié, spa avec créneau) passera par un futur module
M-new-reservation-service ou par une extension de M-services-config
(`category = SPA_BOOKING`).*

**Q3 — Le pressing sur mesure** (chemise avec amidon, costume avec
repassage intégral) nécessite-t-il un workflow de **commande** (déposé
→ en traitement → prête → livrée → payée) plutôt qu'une simple
vente comptoir ?** *Ma recommandation : oui, c'est un futur module
M-new-laundry-workflow à part. Pour la V1, M-services-config gère
le pressing à prix fixe (ex : « pressing chemise 2 500 XAF »).*

**Q4 — Les services de parking et voiturier doivent-ils être liés à
un numéro de plaque d'immatriculation ?** *Ma recommandation : oui
comme champ optionnel. C'est une trace utile (qui paie le parking
de quelle voiture). Pas une obligation.*

**Q5 — Le service « chambre supplémentaire » (ex : client veut une
deuxième chambre pour un visiteur) doit-il passer par M-services-config
ou par M9 (réservation) ?** *Ma recommandation : par M9 (réservation)
— c'est une chambre, pas un service. M-services-config gère les
services autour de la chambre (repas, boissons, services), pas la
chambre elle-même.*

**Q6 — Le service « facture proforma » (cf. [M12-B2B-workflow](M12-B2B-workflow.md))
doit-il être considéré comme un service générique ou comme un document
de cycle B2B ?** *Ma recommandation : comme un document de cycle B2B,
pas un service. C'est un document déclaratif entreprise, pas un
produit à vendre. La proforma est **strictement B2B** — toujours
rattachée à un Partner, jamais émise pour un particulier. Voir
M12-B2B-workflow §Q5 et §Q6 : un client en séjour ou un walk-in
régularise sa note via une facture ordinaire (M30), pas une
proforma.*

**Q7 — Un client en séjour peut-il consommer un service générique
(spa) **en chambre** (comme le room service) ou doit-il se déplacer
au comptoir spa ?** *Ma recommandation : les deux, configurable par
service. Un service `mobile` (pressing) est livré en chambre, un
service `on_site` (parking, excursion) est vendu au comptoir. Le
champs `is_mobile` sur le service pilote ce comportement.*

---

## Documents liés

- [M19 — POS / Restaurant / Bar](M19-point-de-vente.md)
- [M20 — Room Service](M20-room-service.md)
- [M17 — Minibar](M17-minibar.md)
- [M21 — Spa, piscine, salle de sport](M21-spa-bien-etre.md)
- [M22 — Salles de conférence (et événements)](M22-salles-conference.md)
- [M30 — Facturation](M30-facturation.md)
- [M12 — Gestion commerciale](M12-gestion-commerciale.md)
- [M12-B2B-workflow — Cycle B2B entreprise](M12-B2B-workflow.md)
- [M34 — Stocks](M34-stocks.md)
- [M04 — Administration & sécurité](M04-administration-securite.md)
- [audit-ux-fb-service-2026-08-25.md](../audit-ux-fb-service-2026-08-25.md)
- [ADR-0029 — Stock coupling POS/Minibar/Maintenance](../../decisions/0029-stock-coupling-pos-minibar-maintenance.md)
- [ADR-0062 — Settlement Service unique](../../decisions/0062-settlement-service-unique.md)
- [ADR-0063 — City Ledger & Group Reservations](../../decisions/0063-city-ledger-and-group-reservations.md)
- [D-027 — Premier marché : Cameroun](../../00-vision/journal-decisions.md#d-027--premier-marché-le-cameroun)
- [D-031 — Le B2B contractuel passe avant les allotements](../../00-vision/journal-decisions.md#d-031--le-b2b-contractuel-passe-avant-les-allotements)
