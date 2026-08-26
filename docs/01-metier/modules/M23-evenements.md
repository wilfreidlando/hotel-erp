# M23 — Gestion des événements (supprimé — absorbé par M22)

> **Statut** : **supprimé le 25 août 2026 — absorbé par [M22](M22-salles-conference.md)**.
>
> **Raison** : un événement dans un hôtel est un cas d'usage d'une
> **réservation de salle de conférence** (mariage, réception, banquet,
> séminaire) qui mobilise **simultanément** un ou plusieurs créneaux
> M22 (la salle + pauses café) et un flux M19 (restauration au
> comptoir ou room service) et/ou M20 (room service) et/ou M17
> (minibar). L'événement n'a pas de cycle de vie propre distinct de
> la salle qui l'héberge — c'est un **scénario d'usage** de M22 +
> éventuellement M19/M20/M17, pas un module séparé.
>
> Conséquence : toute référence à un « événement » est absorbée par
> M22. La fiche M22 reçoit un complément sur les usages événementiels
> (mariage, banquet, réception privée, cocktail, lancement produit).
> Le code du `Event` modèle (`app/Domain/Services/Models/Event.php`)
> reste en place comme **mémo technique** (potentielle sémantique future
> pour un cas multi-établissements), mais **n'est plus exposé
> opérationnellement**.

## Pourquoi M23 a été fusionné

- **M22 salle de conférence** est le bon contenant : une salle se
  réserve, on y associe un type d'usage (`wedding`, `banquet`, `cocktail`,
  `corporate`, `séminaire`, etc.), on y attache des créneaux, des pauses
  café, un effectif. Le mariage ou le banquet est un `ConferenceBooking`
  avec `status = CONFIRMED` et `expected_attendees > 30`.
- **M19 POS** gère la restauration au comptoir et la vente de
  boissons pendant l'événement. C'est le bon outil — c'est un point
  de vente, c'est ce qu'il fait.
- **M20 Room service** gère la prestation en chambre pour les
  participants hébergés sur place.
- **M17 Minibar** gère les prises en chambre.
- **M30 Facturation** consolide tout cela en une facture unique à
  l'événement ou par participant.

Le découpage M22+M19+M20+M17+M30 est plus simple et **reflète la
manière dont un opérateur hôtelier raisonne** : « je réserve la
salle, je note les extras, je consolide en fin de mois ».

## Ce qui reste à reporter (chantier futur M22)

- Liaison M22 ↔ M19/M20/M17 : un `ConferenceBooking` doit pouvoir
  poster automatiquement des `ServiceOrder.source = CONFERENCE` pour
  les prestations annexes (pauses café, room service des participants).
- Liaison M22 ↔ M30 : consolidation en facture globale de l'événement
  (multi-folios, multi-réservations).
- Modèle de « facture proforma » — voir
  [M12-B2B-workflow](M12-B2B-workflow.md) pour le cycle B2B complet
  (BC → PR → BL → FC) qui inclut la proforma.
- Configuration de l'établissement des services qu'il propose
  (voir M-services-config) — chaque hôtel peut activer/désactiver
  Room Service, Spa, etc. et configurer ses horaires et tarifs.

## Documents liés

- [M22 — Salles de conférence (et événements)](M22-salles-conference.md)
- [M19 — POS / Restaurant / Bar](M19-point-de-vente.md)
- [M20 — Room Service](M20-room-service.md)
- [M17 — Minibar](M17-minibar.md)
- [M30 — Facturation](M30-facturation.md)
- [audit-ux-fb-service-2026-08-25.md](../audit-ux-fb-service-2026-08-25.md)
- [ADR-0062 — Settlement Service unique](../../decisions/0062-settlement-service-unique.md)
