# M21 — Spa, piscine & salle de sport (supprimé — absorbé par M-services-config)

> **Statut** : **supprimé le 25 août 2026 — absorbé par [M-services-config](M-services-config.md)**.
>
> **Raison** : le spa, la piscine et la salle de sport sont des
> **services** que l'établissement vend à ses clients. Ils n'ont pas
> de cycle de vie propre distinct des autres services configurables
> (pressing, parking, excursions, boutique). Un soin spa vendu au
> comptoir (huile, massage court, accès piscine) est un **produit
> générique** — il s'enregistre, se vend, se facture comme un service
> standard. Un soin spa avec prise de rendez-vous et durée peut être
> porté par la catégorie `category = SPA` du M-services-config avec
> un champ `duration_minutes` optionnel.
>
> M21 n'a jamais été implémenté en code (cf. diagnostic
> `audit-ux-fb-service-2026-08-25.md` §8.1) : seuls les modèles
> `spa_services`, `spa_resources`, `spa_practitioners`, `spa_bookings`
> existent, sans Action, sans Controller, sans route. La fusion avec
> M-services-config est sans coût.
>
> Si l'implémentation du **booking spa** (réservation d'un créneau
> avec un praticien) devient nécessaire dans un futur chantier, ce
> sera une **extension** du M-services-config avec un type
> `category = SPA_BOOKING` (différent de `category = SPA_PRODUCT`
> qui reste un service comptoir). Pas de module séparé.

## Pourquoi M21 a été fusionné

- Le **spa en tant que produit** (huile de massage, gommage, etc.
  vendu au comptoir ou ajouté au folio d'un résident) est un
  **produit générique**. Il s'enregistre, se facture et se suit en
  stock (le cas échéant) via M-services-config.
- Le **spa en tant que service avec durée** (massage 60 min, accès
  piscine 1 jour) est un **service à durée**. Le champ
  `duration_minutes` du catalogue M-services-config le porte.
- Le **spa en tant que booking** (réservation d'un créneau avec
  praticien, ressource) reste un **chantier futur** si le marché le
  demande. Pour l'instant, un client qui veut un massage se présente
  à l'accueil et se fait servir dans la limite des disponibilités.
  L'établissement ne perd pas de fonctionnalité par rapport à l'existant.

Conséquence : M-services-config devient l'**unique point d'entrée**
des services vendus par l'hôtel. Les modules M19/M20/M17/M22
(restaurant, room service, minibar, conférence) restent
**indépendants** parce qu'ils ont des cycles de vie propres
(multivente, livraison en chambre, etc.) qui ne sont pas comparables
à un service générique.

## Documents liés

- [M-services-config — POS de services unifié](M-services-config.md)
- [M19 — POS / Restaurant / Bar](M19-point-de-vente.md)
- [M20 — Room Service](M20-room-service.md)
- [M17 — Minibar](M17-minibar.md)
- [M30 — Facturation](M30-facturation.md)
- [audit-ux-fb-service-2026-08-25.md](../audit-ux-fb-service-2026-08-25.md)
- [ADR-0062 — Settlement Service unique](../../decisions/0062-settlement-service-unique.md)
