# Fiches modules

> **Statut** : ✅ **42 fiches sur 42** — lots 15 et 16 terminés
> **Dernière mise à jour** : 8 août 2026

---

## Ce qu'est une fiche module

La description **exhaustive et non ambiguë** d'un module métier : ce qu'il fait, sous quelles règles, avec quelles données, en liaison avec quels autres modules, et ce qui le sépare aujourd'hui du code existant.

Une fiche module est la **référence obligatoire** avant tout développement sur ce module. Elle prime sur le code existant et sur les specs d'origine ([D-001](../../00-vision/journal-decisions.md#d-001--la-documentation-docs-devient-la-référence-obligatoire-au-dessus-du-code-et-des-specs)).

## Format imposé

Chaque fiche comporte, dans cet ordre :

| Section | Contenu |
|---|---|
| **Objectif** | Une phrase. Sans ambiguïté |
| **Niveau(x) concerné(s)** | Super Admin, Groupe, Établissement — et ce que fait le module à chaque niveau |
| **Règles métier** | Liste numérotée et exhaustive. Chaque règle porte sa **source** |
| **Données manipulées** | Entités principales, sans détail d'implémentation |
| **Liaisons** | Entrées et sorties de données, dépendances vers d'autres modules |
| **Comportement hors-ligne** | Concerné ou non, et **pourquoi** |
| **Rôles et permissions** | Qui peut quoi |
| **Écarts avec le code actuel** | Avec statut : *tranché* ou *à trancher* |
| **Zones ouvertes** | Questions en attente |

**Source d'une règle** — trois valeurs possibles, toujours indiquées :

- *Specs, confirmé* — la règle vient des cahiers des charges et reste valide
- *Déduit, à valider* — la règle est déduite du code ou du métier, et attend confirmation
- *Tranché* — la règle résulte d'un arbitrage, avec renvoi au [journal des décisions](../../00-vision/journal-decisions.md)

## Numérotation

**Définitive.** Un module conserve son numéro pour toute la vie du produit, même renommé, fusionné ou reporté ([D-002](../../00-vision/journal-decisions.md#d-002--référentiel-figé-à-42-modules-numérotation-définitive)).

---

## Les 7 modules socles

Ils ne rendent pas de service hôtelier en tant que tel : ils conditionnent le fonctionnement de tous les autres. Un module de gestion développé avant son socle conduit systématiquement à coder en dur ce qui devait être configurable (`specs/03-technique-volume-3.md` §7, confirmé).

| Module | Fiche | Pourquoi il est socle |
|---|---|---|
| **M1** — Établissements | [M01](M01-etablissements.md) | Toute donnée d'exploitation appartient à un établissement. Sans lui, rien n'a de propriétaire |
| **M4** — Administration & sécurité | [M04](M04-administration-securite.md) | Authentification, habilitations et traçabilité sont requises par chaque action |
| **M6** — Configuration | [M06](M06-configuration.md) | Politiques, taxes, plages tarifaires, modèles, seuils : consommés dès le premier écran métier |
| **M41** — Notifications | [M41](M41-notifications.md) | La moitié des modules déclenche une notification. Le construire tard oblige à revenir sur tout |
| **M39** — Gestion documentaire | [M39](M39-gestion-documentaire.md) | Socle de stockage de la fiche de police, des factures et des contrats |
| **M7** — Abonnements SaaS | [M07](M07-abonnements-saas.md) | Détermine le droit d'usage de la plateforme |
| **M5** — Intégrations | [M05](M05-integrations.md) | Registre des connecteurs tiers, nécessaire dès le premier paiement réel |

**Ordre de construction recommandé** : M1 → M4 → M41 (minimal) → M6 → M39 → M7 → M5.

M41 arrive tôt et en version minimale parce que M6 et M7 déclenchent déjà leurs propres alertes : le construire après créerait une dépendance circulaire.

---

## Référentiel d'hébergement — lot 9

| Module | Fiche |
|---|---|
| **M2** — Chambres | [M02](M02-chambres.md) |
| **M3** — Types & catégories | [M03](M03-categories-chambres.md) |

## Commercialisation & distribution — lot 10

| Module | Fiche | Note |
|---|---|---|
| **M8** — Tarification & revenue management | [M08](M08-tarification.md) | — |
| **M9** — Réservations | [M09](M09-reservations.md) | Le module le plus dense du produit |
| **M10** — Distribution multicanale | [M10](M10-distribution.md) | N'existe pas dans le code |
| **M11** — Booking Engine | [M11](M11-booking-engine.md) | ⏸ Documenté, implémentation différée |
| **M12** — Gestion commerciale | [M12](M12-gestion-commerciale.md) — voir aussi [M12-B2B-workflow](M12-B2B-workflow.md) (cycle B2B complet) | Partiellement (chantier 14 — partenaires, contrats, compte débiteur) |
| **M13** — Sales CRM | [M13](M13-sales-crm.md) | N'existe pas dans le code |

## Opérations hôtelières — lot 11

| Module | Fiche | Note |
|---|---|---|
| **M14** — Check-in / check-out | [M14](M14-check-in-check-out.md) | Le moment le plus critique de l'exploitation |
| **M15** — Housekeeping | [M15](M15-housekeeping.md) | Un des modules les mieux construits |
| **M16** — Maintenance | [M16](M16-maintenance.md) | — |
| **M17** — Minibar | [M17](M17-minibar.md) | — |
| **M18** — Blanchisserie (linge hôtel uniquement) | [M18](M18-blanchisserie.md) | N'existe pas dans le code — le linge client (pressing) est dans [M-services-config](M-services-config.md) |

## Restauration & services annexes — lot 12

| Module | Fiche | Note |
|---|---|---|
| **M19** — Restaurant / bar | [M19](M19-point-de-vente.md) | Le module d'exploitation le plus abouti |
| **M20** — Room service | [M20](M20-room-service.md) | — |
| ~~**M21** — Spa, piscine, salle de sport~~ | [~~M21~~ (M21-spa-bien-etre.md)](M21-spa-bien-etre.md) | **Supprimé le 25 août 2026** — absorbé par [M-services-config](M-services-config.md) |
| **M22** — Salles de conférence (et événements) | [M22](M22-salles-conference.md) | Structure sans comportement (M23 absorbé) |

## Relation client & fidélisation — lot 13

| Module | Fiche | Note |
|---|---|---|
| **M24** — CRM hôtelier & CDP | [M24](M24-crm-cdp.md) | Le cœur différenciant du produit |
| **M25** — Préférences client | [M25](M25-preferences-client.md) | — |
| **M26** — Programme de fidélité | [M26](M26-fidelite.md) | — |
| **M27** — Réputation & satisfaction | [M27](M27-reputation.md) | Structure minimale |
| **M28** — Réclamations | [M28](M28-reclamations.md) | Structure sans traitement |
| **M29** — Self-service client | [M29](M29-self-service-client.md) | ⏸ Hors périmètre |

## Finance & comptabilité — lot 14

| Module | Fiche | Note |
|---|---|---|
| **M30** — Facturation | [M30](M30-facturation.md) | Écart critique : lignes non construites depuis le folio |
| **M31** — Caisse | [M31](M31-caisse.md) | Deux points d'entrée concurrents |
| **M32** — Comptabilité générale | [M32](M32-comptabilite.md) | À l'état d'amorce |
| **M33** — Achats | [M33](M33-achats.md) | **Le module le plus complet du système** |
| **M34** — Stocks | [M34](M34-stocks.md) | **Le module le mieux conçu du système** |

## RH, sûreté, RSE — lot 15

| Module | Fiche | Périmètre |
|---|---|---|
| **M40** — Business intelligence | [M40](M40-business-intelligence.md) | ⬆ **Priorité haute** — prérequis du niveau Groupe |
| **M35** — Ressources humaines | [M35](M35-ressources-humaines.md) | ✂ Réduit au planning et à la présence |
| **M36** — Sécurité physique | [M36](M36-securite-physique.md) | ✂ Réduit aux incidents et objets trouvés |
| **M37** — RSE | [M37](M37-rse.md) | ⏹ Hors périmètre — éléments réaffectés |

## Pilotage & intelligence — lot 16

| Module | Fiche | Périmètre |
|---|---|---|
| **M38** — Marketing automation | [M38](M38-marketing-automation.md) | ⏸ Implémentation différée |
| **M42** — Intelligence artificielle | [M42](M42-intelligence-artificielle.md) | ⏹ Hors périmètre V1 |

---

## Statut de périmètre — vue d'ensemble

Six modules sur 42 ne sont pas engagés au périmètre actuel. Tous restent documentés au même niveau d'exigence ([D-037](../../00-vision/journal-decisions.md#d-037--périmètre-des-modules-transverses--trois-réductions-deux-reports-une-priorité), [D-028](../../00-vision/journal-decisions.md#d-028--le-booking-engine-m11-est-documenté-mais-son-implémentation-est-différée), [D-029](../../00-vision/journal-decisions.md#d-029--le-client-hébergé-ne-se-connecte-pas-au-système)).

| Module | Statut | Ce qui déclencherait sa reprise |
|---|---|---|
| **M11** Booking Engine | ⏸ Différé | Un poids réel des agences en ligne |
| **M29** Self-service client | ⏹ Hors périmètre | La charge de réception devenant le facteur limitant |
| **M35** RH | ✂ Réduit | L'usage quotidien des plannings |
| **M36** Sécurité physique | ✂ Réduit | Une intégration de contrôle d'accès |
| **M37** RSE | ⏹ Hors périmètre | Une clientèle exigeant une certification |
| **M38** Marketing | ⏸ Différé | Une saison d'historique + un canal externe |
| **M42** IA | ⏹ Hors périmètre V1 | Deux saisons sur trois établissements |

---

## Documents liés

- [Niveaux métier](../) — Super Admin, Groupe, Établissement
- [Multi-tenant](../../02-architecture/multi-tenant.md) · [Permissions](../../02-architecture/permissions.md) · [Hors-ligne](../../02-architecture/offline-powersync.md)
- [Glossaire](../../04-glossaire.md) · [Journal des décisions](../../00-vision/journal-decisions.md)
