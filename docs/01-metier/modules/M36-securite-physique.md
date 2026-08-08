# M36 — Sécurité physique

> ## ✂ Périmètre réduit
> **Conservé** : le **registre d'incidents de sécurité** et le **registre des objets trouvés** — deux registres utiles au quotidien.
> **Écarté** : badges, contrôle d'accès physique, historique des accès aux zones sensibles ([D-037](../../00-vision/journal-decisions.md#d-037--périmètre-des-modules-transverses--trois-réductions-deux-reports-une-priorité)).

> **Statut** : lot 15 — soumis à validation
> **Prérequis** : [M14](M14-check-in-check-out.md), [M4](M04-administration-securite.md)

---

## Objectif

> Garder une trace opposable de ce qui s'est passé — **un incident, un objet trouvé** — pour qu'aucun événement de sûreté ne repose sur la mémoire de quelqu'un.

## Pourquoi le périmètre est réduit

| Conservé | Pourquoi |
|---|---|
| **Registre d'incidents** | Utile tous les jours, peu coûteux, et c'est en réalité une **main courante spécialisée**. Un incident non consigné est un incident qui n'a pas eu lieu — jusqu'au litige |
| **Registre des objets trouvés** | Un hôtel en traite en permanence. C'est un registre simple avec une valeur immédiate, et un motif de réclamation fréquent quand il est mal tenu |

| Écarté | Pourquoi |
|---|---|
| Badges et droits d'accès physiques | Dépend d'intégrations matérielles ([M5](M05-integrations.md)) non engagées |
| Historique des accès aux zones sensibles | Même dépendance. Sans serrure connectée, il n'y a rien à historiser |

**Une remarque de conception** : le registre d'incidents et la main courante de M14 ont la même nature — un journal chronologique immuable. *Voir Q1.*

## Niveaux concernés

**Établissement uniquement.** Le groupe consolide le volume et la gravité des incidents comme indicateur, jamais le détail.

---

## Règles métier

### Incidents

| # | Règle | Source |
|---|---|---|
| **M36-1** | Un incident de sécurité est **déclaré, qualifié et suivi jusqu'à sa clôture** | Specs V1 M36, confirmé |
| **M36-2** | Un incident **grave** est **remonté immédiatement à la direction**, indépendamment du circuit standard | Specs V1 M36, confirmé |
| **M36-3** | Un incident est **immuable une fois consigné**. Le suivi se fait par ajout | Tranché — [P8](../../00-vision/principes-directeurs.md#p8--rien-ne-disparaît) |
| **M36-4** | Un incident porte son **auteur, son horodatage et son lieu** | Déduit de M36-3, à valider |
| **M36-5** | Un incident impliquant un client est **rattaché à sa fiche** et visible au séjour suivant | Déduit de [M28-11](M28-reclamations.md#mémoire), à valider |
| **M36-6** | Un incident peut ouvrir une **réclamation** (M28) ou un **ticket de maintenance** (M16) | Déduit, à valider |

### Objets trouvés

| # | Règle | Source |
|---|---|---|
| **M36-7** | Un objet trouvé est enregistré avec ses **caractéristiques**, sa **localisation** et la **date de découverte** | Specs V1 M36, confirmé |
| **M36-8** | Il est conservé dans l'attente d'une **réclamation par son propriétaire** | Specs V1 M36, confirmé |
| **M36-9** | La **restitution** est tracée : à qui, quand, par qui | Déduit de M36-8, à valider |
| **M36-10** | Un objet non réclamé au-delà d'une **durée paramétrée** suit une procédure définie | Déduit du métier, à valider — voir Q2 |
| **M36-11** | Un objet trouvé dans une chambre peut être **rapproché du client qui l'occupait**, jamais de l'occupant courant | Tranché — même raisonnement que [M17-Q3](M17-minibar.md#zones-ouvertes) |

### Règles écartées

| Règle écartée | Source |
|---|---|
| Gestion des badges et des droits d'accès physiques | Specs V1 M36 |
| Historique des accès aux zones sensibles | Specs V1 M36 |

---

## Données manipulées

| Entité | Rôle |
|---|---|
| **Incident de sécurité** | Nature, gravité, lieu, auteur, horodatage, état |
| **Suivi d'incident** | Entrées successives, en ajout pur |
| **Objet trouvé** | Description, lieu, date, état de conservation |
| **Restitution** | Trace de la remise au propriétaire |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M36 ↔ M14 | Check-in/out | Main courante · rattachement d'un incident à un séjour |
| M36 → M28 | Réclamations | Incident devenant réclamation |
| M36 → M16 | Maintenance | Incident nécessitant une intervention technique |
| M36 ↔ M24 | CRM | Rattachement à la fiche client |
| M36 → M39 | Documents | Photographies d'incident |
| M36 → M41 | Notifications | **Incident grave remonté immédiatement** |
| M36 → M4 | Sécurité | Traçabilité |
| M36 → M40 | Décisionnel | Volume et gravité des incidents |

---

## Comportement hors-ligne

**Hors-ligne complet — classe A** ([offline §5.1](../../02-architecture/offline-powersync.md#51-modules-hors-ligne-complet)).

**Justification** : incidents et objets trouvés sont des **constats terrain**, souvent dans des zones non couvertes — parking, sous-sol, escalier de service, abords. Et comme pour une réclamation : *un constat différé est un constat perdu*.

**Pourquoi la classe A** : deux déclarations du même incident sont **deux faits**, pas un conflit. Le rapprochement est une décision humaine.

**Autonomie illimitée** — un incident consigné il y a une semaine hors-ligne reste un fait valide.

| Fonction | Mode |
|---|---|
| Déclarer un incident | **Hors-ligne** |
| Ajouter un suivi | **Hors-ligne** |
| Enregistrer un objet trouvé | **Hors-ligne** |
| Photographier | **Hors-ligne** — file d'attente ([M39-17](M39-gestion-documentaire.md#hors-ligne)) |
| Tracer une restitution | **Hors-ligne** |
| Alerter la direction sur un incident grave | **En ligne** — mise en file, émission à la reconnexion avec l'horodatage d'origine ([M41-15](M41-notifications.md#hors-ligne)) |

**Le point de vigilance** : un incident **grave** déclaré hors-ligne ne déclenchera son alerte qu'à la reconnexion. Sur le terrain, l'escalade immédiate reste **humaine** — le système trace, il ne remplace pas le fait d'aller prévenir la direction.

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Déclarer un incident | **Tout utilisateur d'exploitation** |
| Qualifier la gravité | Responsable sécurité, chef de réception |
| Suivre et clore | Responsable sécurité |
| Enregistrer un objet trouvé | Tout utilisateur d'exploitation |
| Restituer un objet | Réception — **tracé** |
| Consulter le registre | Responsable sécurité, direction, réception |

---

## Écarts avec le code actuel

> **Le module n'existe pas.**

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M36-É1** | Aucun **registre d'incidents** de sécurité | **Moyenne** | Tranché — M36-1 |
| **M36-É2** | Aucun **registre des objets trouvés** | **Moyenne** | Tranché — M36-7 |
| **M36-É3** | Aucune remontée immédiate d'un incident grave | **Moyenne** | Tranché — M36-2 |
| **M36-É4** | Aucun rattachement d'un incident à une fiche client ou à un séjour | **Faible** | Tranché — M36-5 |

---

## Zones ouvertes

**Q1 — Le registre d'incidents et la main courante sont-ils un seul objet ?** Les deux sont des journaux chronologiques immuables, alimentés par tous les services, rattachés à un séjour ou à un lieu. *Ma recommandation : **un seul journal**, avec une qualification distinguant l'entrée courante de l'incident de sécurité.* Deux journaux parallèles se traduiraient par des événements consignés dans l'un ou dans l'autre selon l'humeur — et donc par un historique incomplet des deux côtés. **C'est la décision la plus structurante de cette fiche.**

**Q2 — Que devient un objet non réclamé ?** Durée de conservation, puis remise à une autorité, don, ou destruction. La réponse dépend de la réglementation locale et de la valeur de l'objet. *Ma recommandation : durée paramétrable, procédure de sortie tracée avec motif.* **À vérifier localement pour les objets de valeur.**

**Q3 — Faut-il photographier systématiquement un objet trouvé ?** Cela facilite l'identification et protège l'établissement en cas de contestation. *Ma recommandation : oui, dès que M39 permet la capture* — le coût est nul, le bénéfice en litige est réel.
