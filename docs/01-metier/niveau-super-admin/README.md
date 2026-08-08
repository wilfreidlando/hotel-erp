# Niveau 1 — Super Admin (éditeur de la plateforme)

> **Statut** : lot 4 — soumis à validation
> **Dernière mise à jour** : 8 août 2026
> **Prérequis de lecture** : [multi-tenant.md](../../02-architecture/multi-tenant.md), [permissions.md](../../02-architecture/permissions.md), [separation-des-portails.md](../../02-architecture/separation-des-portails.md)
> **Processus détaillés** : [processus.md](processus.md)

---

## 1. Objectif du niveau

> Permettre à l'éditeur d'exploiter commercialement et techniquement sa plateforme — clients, offres, souscriptions, quotas, support — **sans jamais devenir un utilisateur de l'hôtellerie**.

C'est la ligne à ne pas franchir, et elle définit tout le reste : l'éditeur vend et opère un service ; il ne gère pas d'hôtel.

---

## 2. Qui accède à ce niveau

Cinq rôles, **exclusifs** entre eux — un membre de l'équipe éditeur en détient exactement un ([permissions §4](../../02-architecture/permissions.md#périmètre-plateforme), règle A4bis).

| Rôle | Ce qu'il fait | Peut exercer un accès support |
|---|---|---|
| **Super administrateur** | Administration complète : groupes, plans, souscriptions, validation des établissements, composition de l'équipe, configuration globale | Oui |
| **Support plateforme** | Traite les demandes de support client, consulte le journal d'audit d'exploitation | Oui — c'est son métier |
| **Finance éditeur** | Souscriptions, facturation SaaS, relances, export comptable, suspension pour impayé | Non |
| **Commercial éditeur** | Groupes clients, pipeline, indicateurs business, environnements de démonstration | Non |
| **Ingénierie plateforme** | Journal d'audit technique, indicateurs de fonctionnement, activation de fonctionnalités | Oui — diagnostic technique uniquement |

---

## 3. Périmètre — ce que ce niveau gère

| Domaine | Contenu |
|---|---|
| **Clients** | Création et cycle de vie des groupes clients, identité juridique, désignation du premier responsable de groupe |
| **Offres commerciales** | Catalogue des plans : modules inclus, quotas (établissements, notifications, stockage), tarifs, visibilité |
| **Souscriptions** | Cycle de vie complet : essai, activation, changement de forfait, suspension, réactivation, résiliation |
| **Quotas** | Définition par plan, mesure de la consommation réelle, alertes de seuil, traitement des dépassements |
| **Facturation SaaS** | Émission des factures d'abonnement, suivi des règlements, relances, passage en impayé |
| **Validation des établissements** | Approbation ou refus motivé de chaque établissement créé par un groupe |
| **Support** | Réception des demandes, octroi et expiration des accès support, historique |
| **Équipe éditeur** | Invitation, changement de rôle, révocation des membres de l'équipe |
| **Configuration plateforme** | Référentiels globaux, catalogue des rôles, activation de fonctionnalités, paramètres techniques |
| **Vision business** | Indicateurs agrégés : nombre de groupes, d'établissements actifs, revenu récurrent, taux de conversion d'essai, résiliations |

---

## 4. Interdits explicites

C'est la partie la plus importante de ce document.

| # | Interdit | Pourquoi |
|---|---|---|
| **I-SA1** | Consulter une réservation, un folio, une facture hôtelière, une fiche client ou un mouvement de caisse d'un établissement — hors [accès support](processus.md#p6--demande-de-support-et-accès-support) | L'éditeur n'a aucune raison métier d'y accéder. Les compteurs agrégés suffisent à son activité |
| **I-SA2** | Agir dans l'exploitation d'un établissement : encaisser, facturer, modifier une réservation, changer un statut de chambre | Engage une responsabilité qu'aucune des deux parties ne veut porter ([permissions A13](../../02-architecture/permissions.md#8-laccès-support-de-léditeur)) |
| **I-SA3** | Usurper l'identité d'un utilisateur client | Détruit la valeur probante du journal d'audit ([permissions A14](../../02-architecture/permissions.md#8-laccès-support-de-léditeur)) |
| **I-SA4** | Attribuer un rôle d'exploitation dans un établissement | Relève du groupe et de l'établissement ([permissions G4, G5](../../02-architecture/permissions.md#10-gouvernance--qui-peut-accorder-quoi)) |
| **I-SA5** | Modifier la configuration métier d'un établissement : politiques, taxes, tarifs, numérotation, modèles de documents | C'est du paramétrage client, pas du paramétrage plateforme |
| **I-SA6** | Supprimer les données d'un client, y compris après résiliation, hors procédure contractuelle de fin de conservation | [P8](../../00-vision/principes-directeurs.md#p8--rien-ne-disparaît) |
| **I-SA7** | Accéder aux données d'un groupe pour alimenter une analyse commerciale nominative sur un autre groupe | Concurrence et confidentialité |

**Règle de lecture** : en cas de doute sur une fonctionnalité du portail éditeur, poser la question « est-ce que cet écran ferait sens si je ne vendais pas un logiciel hôtelier, mais n'importe quel autre logiciel en abonnement ? ». Si la réponse est non, l'écran est probablement au mauvais niveau.

---

## 5. Objets gérés

Tous de **famille C** au sens de la [classification des données](../../02-architecture/multi-tenant.md#4-classification-des-données--les-quatre-familles), sauf mention contraire.

| Objet | Description |
|---|---|
| **Groupe client** | L'entité cliente de l'éditeur. Porte l'identité juridique et la souscription |
| **Plan** | Offre commerciale : modules inclus, quotas, tarif, cycle de facturation, visibilité au catalogue |
| **Souscription** | Engagement d'un groupe sur un plan : dates, statut, quota d'établissements |
| **Consommation de quota** | Mesure de l'usage réel sur la période en cours, ventilable par établissement |
| **Facture SaaS** | Facture d'abonnement émise par l'éditeur au groupe. **Distincte de la facturation hôtelière** |
| **Demande de validation d'établissement** | Établissement créé par un groupe, en attente d'approbation |
| **Demande de support** | Sollicitation d'un client, avec son objet et son état |
| **Accès support** | Habilitation temporaire en lecture sur un établissement : motif, accord, durée, expiration |
| **Membre de l'équipe éditeur** | Utilisateur porteur d'un rôle plateforme exclusif |
| **Journal d'audit plateforme** | Trace append-only des actions de l'éditeur, en particulier des accès support |

---

## 6. Règles de gestion

### Clients et souscriptions

| # | Règle | Source |
|---|---|---|
| **SA-1** | Seul le Super administrateur crée un groupe client et désigne son premier responsable de groupe. C'est son unique acte d'attribution hors du périmètre plateforme | [D-007](../../00-vision/journal-decisions.md#d-007--la-souscription-est-rattachée-au-groupe-et-porte-un-quota-détablissements), permissions G5 |
| **SA-2** | La souscription est rattachée au **groupe**, jamais à un établissement | D-007 |
| **SA-3** | La souscription porte un **quota d'établissements**. Un groupe ne peut créer au-delà de ce quota | D-007 |
| **SA-4** | Un groupe peut démarrer par une **période d'essai gratuit à durée limitée** | Specs V1 M7, confirmé |
| **SA-5** | Un changement de forfait **à la hausse** s'applique immédiatement avec proratisation ; **à la baisse**, à la prochaine échéance de facturation | Specs V1 M7, confirmé |
| **SA-6** | Les quotas sont réinitialisés au début de chaque période de facturation, sauf accord contractuel explicite de report | Specs V1 M7, confirmé |
| **SA-7** | Un groupe dont la souscription est **suspendue** conserve l'intégralité de ses données pendant la période de grâce contractuelle, mais perd l'accès fonctionnel | Specs V1 M7, confirmé |
| **SA-8** | La suspension pour impayé est réversible par le seul règlement : elle ne détruit ni ne dégrade aucune donnée | [P8](../../00-vision/principes-directeurs.md#p8--rien-ne-disparaît) |
| **SA-9** | Une résiliation ouvre une période de conservation contractuelle, à l'issue de laquelle les données sont restituées puis supprimées selon la procédure convenue | Déduit — à confirmer, voir §11 |

### Validation des établissements

| # | Règle | Source |
|---|---|---|
| **SA-10** | Tout établissement créé par un groupe est **en attente** et non exploitable jusqu'à validation | D-007 |
| **SA-11** | La validation ou le refus relèvent du Super administrateur. Un refus est **motivé** et notifié au groupe | D-007 |
| **SA-12** | Un établissement en attente **ne consomme pas** le quota tant qu'il n'est pas validé, mais il est décompté du quota disponible pour éviter les créations en rafale | Déduit — à confirmer, voir §11 |
| **SA-13** | La validation ne vaut pas mise en exploitation : celle-ci reste conditionnée à la définition de la devise et des taxes de l'établissement | Specs V1 M1, confirmé |

### Quotas et alertes

| # | Règle | Source |
|---|---|---|
| **SA-14** | La consommation est mesurée en continu et comparée au quota du plan | Specs V1 M7, confirmé |
| **SA-15** | À l'approche d'un seuil, une alerte est envoyée **au client et à l'éditeur**, avec proposition de mise à niveau | Specs V1 M7 + V2 parcours 2, confirmé |
| **SA-16** | Le dépassement se traite au choix par facturation à l'usage ou par blocage temporaire, selon la politique commerciale attachée au plan | Specs V1 M7, confirmé |
| **SA-17** | Un dépassement de quota ne bloque **jamais** une opération d'exploitation critique — check-in, encaissement, facturation. Seules les fonctions non critiques dégradent | Déduit de [P6](../../00-vision/principes-directeurs.md#p6--un-hôtel-ne-ferme-jamais) — à confirmer, voir §11 |

### Support et traçabilité

| # | Règle | Source |
|---|---|---|
| **SA-18** | Tout accès de l'éditeur aux données d'exploitation est **motivé, limité à 24 h, tracé, visible du client, en lecture seule** | [D-012](../../00-vision/journal-decisions.md#d-012--paramètres-de-laccès-support-de-léditeur) |
| **SA-19** | L'accord préalable du client est requis. Une procédure d'urgence permet l'ouverture sans accord en cas d'incident bloquant avéré, avec notification immédiate et motif obligatoire, réservée au Super administrateur | D-012 |
| **SA-20** | L'usurpation d'identité d'un utilisateur client est **interdite** | D-012, permissions A14 |
| **SA-21** | Le client consulte à tout moment les accès support en cours et l'historique des accès passés sur ses établissements | D-012 |
| **SA-22** | Toute action de l'éditeur est journalisée de façon append-only, y compris les consultations en accès support | [P8](../../00-vision/principes-directeurs.md#p8--rien-ne-disparaît) |

### Équipe éditeur

| # | Règle | Source |
|---|---|---|
| **SA-23** | Le rôle plateforme est **exclusif** : un membre en détient exactement un | [D-011](../../00-vision/journal-decisions.md#d-011--le-vendor-staff-nest-pas-un-quatrième-acteur-cest-le-catalogue-de-rôles-du-périmètre-plateforme) |
| **SA-24** | Seul le Super administrateur invite, change le rôle ou révoque un membre de l'équipe | Déduit du code, confirmé conforme |
| **SA-25** | Un compte disposant de la capacité d'accès support exige une **authentification renforcée** | Specs V1 M4, confirmé |
| **SA-26** | La révocation d'un membre est immédiate et met fin à tous ses accès support en cours | Déduit |

---

## 7. Écrans attendus

Dérivés des specs V2 §Module 7 (confirmé) et complétés par les décisions D-007, D-008 et D-012.

| Écran | Contenu |
|---|---|
| **Tableau de bord éditeur** | Indicateurs agrégés : groupes, établissements actifs, revenu récurrent, essais en cours, résiliations. **Aucune donnée d'exploitation** |
| **Groupes clients** | Liste et fiche : identité juridique, souscription, établissements rattachés, responsables |
| **Catalogue des offres** | Plans avec modules inclus, quotas, tarifs, visibilité |
| **Fiche souscription** | Plan souscrit, statut, échéance, historique des changements, quota d'établissements |
| **Consommation des quotas** | Suivi temps réel par groupe, ventilable par établissement, avec seuils d'alerte |
| **Facturation SaaS** | Factures émises, statut de règlement, relances, impayés |
| **File de validation des établissements** | Demandes en attente, avec l'information nécessaire à la décision et la saisie du motif en cas de refus |
| **Demandes de support** | File, état, historique, lien vers l'accès support éventuel |
| **Accès support** | Accès en cours, expiration, historique complet. Visible aussi côté client |
| **Équipe éditeur** | Membres, rôles, invitations, révocations |
| **Journal d'audit plateforme** | Actions de l'éditeur, filtrables, en particulier les accès support |

**Écran explicitement absent** : toute vue d'exploitation — réservations, chambres, folios, clients hébergés. Y compris en lecture, y compris « pour aider ».

---

## 8. Modules concernés

| Module | Rôle à ce niveau |
|---|---|
| **M7 — Abonnements & facturation SaaS** | Module principal du niveau |
| **M4 — Administration & sécurité** | Équipe éditeur, authentification renforcée, journal d'audit, accès support |
| **M1 — Établissements** | Validation des créations, consultation de la hiérarchie |
| **M41 — Notifications** | Alertes de quota, notifications d'accès support, relances d'impayé |
| **M5 — Intégrations** | Référentiel des connecteurs disponibles sur la plateforme. **L'activation par établissement relève de l'établissement** |
| **M40 — BI** | Indicateurs business de l'éditeur, sur ses propres données commerciales |

---

## 9. Comportement hors-ligne

**Aucun.** Ce niveau exige une connexion.

**Justification métier** : le portail éditeur est un back-office administratif et commercial. Aucun de ses usages n'est un usage terrain, aucun n'a de criticité d'exploitation, aucun ne se déroule dans un contexte de connectivité incertaine. Une indisponibilité momentanée n'empêche aucun hôtel de fonctionner — c'est précisément la propriété que garantit le mode hors-ligne des terminaux ([P6](../../00-vision/principes-directeurs.md#p6--un-hôtel-ne-ferme-jamais)).

**Corollaire à retenir** : une panne de la plateforme éditeur ne doit **jamais** bloquer l'exploitation d'un établissement. La vérification des droits d'usage liés à la souscription ne peut pas dépendre d'un appel synchrone au niveau plateforme au moment d'un check-in ou d'un encaissement.

---

## 10. Liaisons avec les autres niveaux

| Sens | Ce qui circule | Forme |
|---|---|---|
| Éditeur → Groupe | Création du groupe, désignation du premier responsable | Acte administratif |
| Éditeur → Groupe | Plan souscrit, quotas, statut de souscription | Détermine ce que le groupe peut faire |
| Éditeur → Groupe | Validation ou refus motivé d'un établissement | Débloque ou non la mise en exploitation |
| Éditeur → Groupe | Alertes de quota, factures SaaS, relances | Notifications |
| Groupe → Éditeur | Demande de création d'établissement | Entre dans la file de validation |
| Groupe → Éditeur | Demande de support, accord d'accès | Ouvre un accès support |
| Établissement → Éditeur | Compteurs de consommation de quota | **Agrégés uniquement**, jamais le détail d'exploitation |
| Éditeur → Établissement | Accès support | Habilitation temporaire en lecture, jamais un contournement |

**Ce qui ne circule jamais** : les données d'exploitation d'un établissement vers le portail éditeur, hors accès support.

---

## 11. Écarts identifiés avec le code actuel

| # | Écart constaté | Gravité | Règle |
|---|---|---|---|
| **SA-É1** | La souscription est rattachée à l'**établissement**, pas au groupe. Aucune notion de quota d'établissements | **Élevée** | SA-2, SA-3 |
| **SA-É2** | La création d'un établissement est **directe et immédiate**, sans état d'attente ni validation | **Élevée** | SA-10, SA-11 |
| **SA-É3** | L'accès de l'éditeur est un **contournement global et permanent**, sans motif, sans durée, sans accord ni visibilité côté client | **Élevée** | SA-18, SA-19, SA-21 |
| **SA-É4** | Le rôle de support porte la capacité d'**usurper l'identité** d'un utilisateur client | **Élevée** | SA-20 |
| **SA-É5** | L'administration du groupe est **enfermée dans le portail éditeur** : c'est l'éditeur qui gère les groupes, pas leurs responsables | **Élevée** | [D-013](../../00-vision/journal-decisions.md#d-013--les-trois-niveaux-sont-structurellement-séparés-dans-le-code) |
| **SA-É6** | Le portail éditeur expose des écrans qui relèvent du niveau groupe (marques, tableau de bord de groupe) | **Moyenne** | §4, séparation X3 |
| **SA-É7** | Aucun mécanisme de demande de support ni d'accès support encadré n'existe : il n'y a que le contournement permanent | **Moyenne** | SA-18 |
| **SA-É8** | Aucune procédure de fin de vie d'un groupe client : résiliation, conservation, restitution, suppression | **Moyenne** | SA-9 |

---

## 12. Zones ouvertes — arbitrages demandés

### Q1 — L'éditeur peut-il configurer un client pendant sa mise en service ?

Les specs décrivent un onboarding où l'éditeur configure les accès, les rôles et les intégrations du client (`specs/02-ecrans-parcours-volume-2.md`, scénario Super Admin). C'est incompatible avec I-SA4 et I-SA5, mais le besoin commercial est réel : un client qui signe veut une plateforme prête à l'emploi, pas un formulaire vide.

**Ma recommandation** — un **mandat de mise en service** : habilitation temporaire, explicite, **accordée par le responsable de groupe**, limitée à la configuration (structure, rôles initiaux, intégrations), **excluant toute donnée d'exploitation et toute opération financière**, expirant à une date convenue, entièrement tracée. Le modèle tient : c'est une habilitation, pas une exception.

Les deux alternatives sont moins bonnes : l'interdiction stricte reporte sur le client une charge d'installation qu'il n'a pas les compétences d'assumer le premier jour ; l'accès de configuration permanent recrée le contournement qu'on vient de supprimer.

### Q2 — Que devient un groupe après résiliation ?

Durée de conservation, format et délai de restitution des données, moment et modalité de la suppression définitive, sort des obligations légales de conservation qui pèsent sur le client (factures, fiches de police). Sujet contractuel autant que technique. À trancher avant toute mise en production commerciale.

### Q3 — Un dépassement de quota peut-il bloquer une opération d'exploitation ?

J'ai posé SA-17 : jamais pour une opération critique — check-in, encaissement, facturation. Le blocage ne peut porter que sur des fonctions non critiques (envoi de notifications non essentielles, dépôt de nouveaux documents). Confirme, ou dis-moi où tu places la limite.

### Q4 — Quotas au groupe ou par établissement ?

Le quota d'établissements est nécessairement au groupe. Pour les notifications et le stockage : quota global au groupe, que le groupe répartit librement, ou quota par établissement ? *Ma recommandation : quota global au groupe*, cohérent avec D-007, plus simple commercialement, et laissant au groupe la liberté d'allouer.

---

## Documents liés

- [Processus du niveau Super Admin](processus.md)
- [Niveau Groupe](../niveau-groupe/) *(lot 5)*
- [Niveau Établissement](../niveau-etablissement/) *(lot 6)*
- [Modèle multi-tenant](../../02-architecture/multi-tenant.md) · [Permissions](../../02-architecture/permissions.md) · [Séparation des portails](../../02-architecture/separation-des-portails.md)
