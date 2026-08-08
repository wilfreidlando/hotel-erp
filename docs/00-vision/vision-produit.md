# Vision produit

> **Statut** : socle validé — lot 1
> **Dernière mise à jour** : 8 août 2026
> **Sources** : `specs/01-fonctionnel-volume-1.md` §2 (confirmé) · arbitrages du porteur produit (voir [journal des décisions](journal-decisions.md))

---

## 1. Ce qu'est le produit

Un **ERP SaaS de gestion hôtelière multi-tenant**, couvrant l'intégralité de l'exploitation d'un hébergement touristique : hébergement, restauration, événementiel, relation client, finance, achats, ressources humaines et pilotage.

Il s'adresse indifféremment à :

- un **hôtel indépendant** (un seul établissement) ;
- un **groupe ou une chaîne** multi-établissements, éventuellement multi-marques ;
- une **résidence, un appart-hôtel, une auberge, un resort, un village vacances, un motel**.

Il n'existe **aucun cas particulier « hôtel indépendant »** : un client avec un seul établissement est modélisé exactement comme un groupe, avec un seul établissement rattaché. Cette règle est structurante — voir [principe P2](principes-directeurs.md#p2--le-groupe-fédère-il-ne-possède-pas).

## 1bis. Marché cible

> **Le marché visé est l'Afrique, et le Cameroun comme premier pays d'exploitation** ([D-026](journal-decisions.md#d-026--marché-cible-africain--le-paiement-se-limite-à-poser-labstraction-sans-connecteur), [D-027](journal-decisions.md#d-027--premier-marché--le-cameroun)).

Ce n'est pas un détail commercial : c'est ce qui explique et justifie les choix structurants du produit.

| Réalité du marché | Conséquence produit |
|---|---|
| Coupures de réseau et d'électricité fréquentes | Le hors-ligne n'est pas un différenciant, c'est une **condition d'exploitation** |
| Le **Mobile Money** domine, souvent devant la carte bancaire | L'encaissement est **asynchrone** par nature ; l'empreinte bancaire préalable n'est pas toujours disponible |
| Paysage de paiement **fragmenté** par pays et par opérateur, sans agrégateur unique | On pose une abstraction de paiement, on n'engage aucun connecteur avant d'avoir choisi un prestataire |
| **Le franc CFA n'a pas de sous-unité** | Le nombre de décimales est une propriété de la **devise**, jamais une constante du système. Toute la chaîne financière en dépend |
| Le Cameroun est **officiellement bilingue** | Le bilinguisme français / anglais est une exigence de **conformité**, pas de confort |
| Diversité réglementaire par pays | Taxes, fiche de police, mentions de facture et devises sont du **paramétrage**, jamais du code |

**Conséquence sur la prise de garantie** — Les cahiers des charges supposent l'empreinte bancaire disponible partout. Elle ne l'est pas ici. Les politiques de garantie doivent prévoir des alternatives réelles — dépôt en espèces, pré-paiement, caution — et ce n'est pas un cas secondaire.

**Ce qui reste vrai** — Le produit n'est pas un produit camerounais. Il reste multi-pays par construction. Le Cameroun est le marché de **référence de conception et de validation**, pas une limite fonctionnelle.

---

## 2. Positionnement concurrentiel

Le produit se mesure à Oracle Opera PMS, Mews, Cloudbeds, Hotelogix et Protel. La différenciation **ne repose pas sur le nombre de fonctionnalités** — les éditeurs cités en proposent déjà beaucoup — mais sur quatre axes.

| Axe différenciant | Ce que cela veut dire concrètement |
|---|---|
| **Fiabilité opérationnelle sans réseau** | Les modules d'exploitation (réception, restaurant, housekeeping, maintenance, caisse) restent pleinement utilisables sans connexion internet. Un hôtel ne ferme jamais, même quand le réseau ou l'électricité tombent. Déterminant sur les marchés où la connectivité reste irrégulière. |
| **Connaissance client (Guest 360°)** | L'historique des séjours, les préférences, les habitudes de consommation et le niveau de fidélité constituent une mémoire opérationnelle exploitée à chaque visite, pas un simple archivage. |
| **Personnalisation sans développement spécifique** | Politiques d'hôtel, taxes, numérotation, modèles de documents, workflows de validation : tout est du paramétrage en base, jamais du code par client. Une seule version du produit sert tous les clients. |
| **Trois portails cohérents, un seul produit** | Éditeur, groupe et établissement disposent chacun d'un portail adapté à leur métier, sans que le groupe devienne un « super établissement » ni que l'éditeur devienne un utilisateur hôtelier. |

## 3. Les trois niveaux, en une phrase chacun

Le produit est organisé en **trois niveaux d'autorité**, chacun avec son portail. C'est l'ossature de tout le reste — détail dans [`docs/01-metier/`](../01-metier/) et [`docs/02-architecture/multi-tenant.md`](../02-architecture/multi-tenant.md).

| Niveau | Qui | Ce qu'il pilote |
|---|---|---|
| **1 — Super Admin** | L'éditeur du SaaS | La plateforme elle-même : groupes clients, souscriptions, plans, configuration plateforme, vision business globale. |
| **2 — Groupe** | Le siège d'un client | Le regroupement d'établissements : consolidation, comparatifs inter-établissements, RH groupe, souscription, création d'établissements dans son quota. |
| **3 — Établissement** | La direction d'un hôtel | L'exploitation : réservations, chambres, facturation, housekeeping, clients, personnel, et les rôles internes. |

**L'établissement est le tenant.** L'isolation des données du SaaS se fait à ce niveau et à aucun autre. Le groupe fédère des tenants sans en être un.

## 4. Périmètre fonctionnel — 42 modules

Numérotation **figée** : un module garde son numéro pour toute la vie du produit, même s'il est renommé ou reporté. Cette numérotation est le vocabulaire commun entre le métier, le code et les futures sessions de développement.

| Partie | Modules |
|---|---|
| **Fondations de la plateforme** | M1 Établissements · M2 Chambres · M3 Types & catégories de chambres · M4 Administration & sécurité des accès · M5 Intégrations & écosystème · M6 Configuration & paramétrage avancé · M7 Abonnements & facturation SaaS |
| **Commercialisation & distribution** | M8 Tarification & revenue management · M9 Réservations · M10 Distribution multicanale · M11 Booking engine · M12 Gestion commerciale (agences, TO, entreprises) · M13 Sales CRM (B2B & groupes) |
| **Opérations hôtelières** | M14 Check-in / check-out · M15 Housekeeping · M16 Maintenance · M17 Minibar · M18 Blanchisserie |
| **Restauration & services annexes** | M19 Restaurant / bar (point de vente) · M20 Room service · M21 Spa, piscine & salle de sport · M22 Salles de conférence · M23 Événements |
| **Relation client & fidélisation** | M24 CRM hôtelier & CDP · M25 Préférences client · M26 Programme de fidélité · M27 Réputation & satisfaction · M28 Réclamations & récupération · M29 Self-service client |
| **Finance & comptabilité** | M30 Facturation · M31 Caisse · M32 Comptabilité générale · M33 Achats · M34 Stocks |
| **Ressources humaines** | M35 Ressources humaines |
| **Sûreté, conformité & RSE** | M36 Sécurité physique · M37 RSE & développement durable |
| **Pilotage, intelligence & communication** | M38 Marketing automation · M39 Gestion documentaire · M40 Business intelligence & reporting · M41 Notifications & workflow · M42 Intelligence artificielle |

Une fiche par module est produite dans [`docs/01-metier/modules/`](../01-metier/modules/). Chaque fiche indique son **niveau de rattachement**, ses règles de gestion, ses liaisons et son comportement hors-ligne.

## 5. Écosystème applicatif

Le produit n'est pas une application unique mais un back-office et un ensemble d'usages terrain.

| Usage | Nature | Contexte d'emploi |
|---|---|---|
| Back-office établissement | Poste de travail | Direction, revenue management, comptabilité, configuration |
| Back-office groupe | Poste de travail | Siège : consolidation, comparatifs, RH groupe |
| Portail éditeur | Poste de travail | Équipe plateforme : tenants, souscriptions, plans |
| Terminal réception | Tablette / poste, **hors-ligne** | Check-in, check-out, encaissement |
| Terminal restaurant / bar | Tablette, **hors-ligne** | Prise de commande, encaissement |
| Terminal housekeeping | Mobile, **hors-ligne** | Suivi terrain des chambres |
| Terminal maintenance | Mobile, **hors-ligne** | Tickets d'intervention |
| ~~Portail client (guest)~~ | — | **Hors périmètre** ([D-029](journal-decisions.md#d-029--le-client-hébergé-ne-se-connecte-pas-au-système)) — le client ne se connecte pas au système |

Le comportement hors-ligne de chaque module est arbitré individuellement — voir [`docs/02-architecture/offline-powersync.md`](../02-architecture/offline-powersync.md). **Aucun module n'est déclaré offline par défaut.**

## 6. Ce qui est explicitement hors périmètre de la V1

Décidé lors de la phase produit d'origine (`specs/03-technique-volume-3.md` §1.1) et maintenu. L'architecture ne ferme pas la porte à ces évolutions, mais aucun outillage n'est construit pour elles maintenant.

| Hors périmètre V1 | Pourquoi |
|---|---|
| Intégration aux GDS (Amadeus, Sabre, Galileo, Travelport) | Coût de certification et d'exploitation disproportionné tant que la clientèle affaires internationale n'est pas visée |
| SDK public pour intégrateurs tiers | Nécessite une API stabilisée et un engagement de support qui n'ont pas lieu d'être avant la mise en production |
| Marketplace d'extensions | Dépend du SDK |
| Automatisation totale par IA | L'IA reste une aide à la décision : toute recommandation passe par une validation humaine (voir [P11](principes-directeurs.md#p11--lia-propose-lhumain-décide)) |
| **Tout accès authentifié du client hébergé** — portail self-service (M29), check-in en ligne, clé mobile, commande depuis une application | Le produit est à ce stade un **outil de personnel**, pas une plateforme client ([D-029](journal-decisions.md#d-029--le-client-hébergé-ne-se-connecte-pas-au-système)). Les communications sortantes vers le client restent en place |
| **Booking Engine (M11)** | Documenté, implémentation différée ([D-028](journal-decisions.md#d-028--le-booking-engine-m11-est-documenté-mais-son-implémentation-est-différée)) |

## 7. Ce que ce produit refuse d'être

Formulé en négatif, parce que c'est là que les dérives se produisent.

- **Ce n'est pas un logiciel qu'on fork par client.** Toute demande d'adaptation client se traite par du paramétrage (M6) ou devient une fonctionnalité du produit. Jamais une branche, jamais un `if ($establishment->id === ...)`.
- **Ce n'est pas un outil de siège avec des annexes.** L'établissement est autonome dans son exploitation. Le groupe consolide et arbitre, il ne pilote pas la réception à distance.
- **Ce n'est pas un outil en ligne avec un mode dégradé.** Pour les modules déclarés hors-ligne, le mode hors-ligne est le mode nominal, pas une roue de secours.
- **Ce n'est pas un système où l'éditeur se sert dans les données de ses clients.** L'accès de l'équipe plateforme aux données d'exploitation est encadré, limité et visible du client.

---

## Documents liés

- [Principes directeurs](principes-directeurs.md) — les règles non négociables qui découlent de cette vision
- [Journal des décisions](journal-decisions.md) — l'historique chronologique des arbitrages
- [Glossaire](../04-glossaire.md) — le vocabulaire commun
