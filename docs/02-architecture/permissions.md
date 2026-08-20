# Rôles et permissions — modèle sur les trois niveaux

> **Statut** : lot 3 — fondation rôles/permissions posée (chantier 17, 17 août 2026)
> **Dernière mise à jour** : 17 août 2026
> **Fonde** : [P4](../00-vision/principes-directeurs.md#p4--un-droit-à-un-niveau-nen-accorde-jamais-un-autre), [P5](../00-vision/principes-directeurs.md#p5--trois-portails-trois-périmètres-cloisonnés), [P8](../00-vision/principes-directeurs.md#p8--rien-ne-disparaît)
> **Prérequis de lecture** : [multi-tenant.md](multi-tenant.md)
> **Implémentation** : [ADR-0032](decisions/0032-granular-rbac-three-perimeters.md), [ADR-0037](decisions/0037-rbac-dynamique-composable.md), [D-046](../00-vision/journal-decisions.md#d-046--composition-libre-de-rôles-personnalisés-ajout-et-retrait-aux-trois-périmètres--supersède-d-021)

---

## 1. Objet de ce document

Définir **qui a le droit de faire quoi, et où** — de façon telle qu'aucun accès ne puisse être justifié par « il est haut placé » ou « c'est son groupe ».

Le modèle repose sur une idée unique dont tout le reste découle :

> **Un droit n'est jamais une conséquence de la position dans la hiérarchie. Il est toujours la conséquence d'un rattachement explicite, accordé par quelqu'un, à une date, révocable.**

---

## 2. Les trois périmètres d'habilitation

Un rôle s'accorde **sur un périmètre**, et ne vaut que là.

| Périmètre | Sur quoi il porte | Ce qu'il ne donne jamais |
|---|---|---|
| **Plateforme** | La relation commerciale éditeur ↔ groupes, les plans, les souscriptions, le support | Aucun accès d'exploitation, hors [accès support](#8-laccès-support-de-léditeur) |
| **Groupe** | La consolidation, la souscription, les marques, le référentiel RH groupe, la création d'établissements, l'administration des rattachements du groupe | Aucun droit opérationnel dans un établissement |
| **Établissement** | Toute l'exploitation : réservations, chambres, folios, facturation, housekeeping, clients hébergés, personnel, configuration locale | Aucun accès à un autre établissement, même du même groupe |

### La non-transitivité, énoncée sans ambiguïté

| Affirmation fausse | Pourquoi elle est fausse |
|---|---|
| « Le responsable de groupe est forcément administrateur de ses hôtels. » | Un rôle groupe ne descend pas. S'il lui faut un accès d'exploitation, il faut le lui accorder explicitement dans l'établissement concerné. |
| « Le directeur d'un hôtel peut consulter les autres hôtels du groupe. » | Non. Chaque établissement est cloisonné. Voir [§9](#9-consultation-inter-établissements). |
| « Le Super Admin voit tout, c'est normal, c'est lui l'éditeur. » | Non. Voir [§8](#8-laccès-support-de-léditeur). |
| « L'administrateur d'établissement peut modifier la souscription. » | Non, elle est au groupe. |

### Comment le groupe consolide sans droit d'exploitation

C'est la question qui piège tout le monde : si un rôle groupe n'accorde aucun droit d'exploitation, comment le responsable de groupe voit-il le chiffre d'affaires de ses hôtels ?

> **La consolidation n'est pas une lecture des données d'exploitation par un utilisateur. C'est un service du système, déclenché sous contrôle d'une permission de périmètre groupe, qui produit un résultat agrégé.**

L'utilisateur groupe n'obtient jamais l'accès aux enregistrements d'exploitation : il obtient le **résultat** de la consolidation. Le détail par établissement reste accessible ([P3](../00-vision/principes-directeurs.md#p3--toute-donnée-consolidée-est-traçable-jusquà-son-établissement)) mais toujours sous la même forme agrégée, jamais sous forme d'accès aux écrans d'exploitation.

Conséquence pratique : le portail groupe ne propose ni room rack, ni planning de ménage, ni prise de commande, ni fiche client individuelle. Ces objets n'y ont pas leur place.

---

## 3. Anatomie d'une habilitation

Une habilitation est la donnée qui matérialise le rattachement. Elle porte, au minimum :

| Élément | Rôle |
|---|---|
| **L'utilisateur** | Qui |
| **Le périmètre** | Plateforme, ou un groupe précis, ou un établissement précis |
| **Le rôle** | Quel jeu de permissions |
| **Le département** *(facultatif, établissement uniquement)* | Affine le contexte opérationnel sans changer les permissions |
| **Qui a accordé, et quand** | Traçabilité |
| **Date d'expiration** *(facultative)* | Habilitations temporaires : saisonniers, intérim, accès support |
| **Révocation : qui, quand, pourquoi** | Une habilitation révoquée n'est pas effacée ([P8](../00-vision/principes-directeurs.md#p8--rien-ne-disparaît)) |

**Règle A1** — Un utilisateur peut détenir **plusieurs habilitations**, y compris sur des périmètres de niveaux différents. Elles restent **strictement indépendantes** : accordées séparément, révoquées séparément, sans interaction.

**Règle A2** — Les permissions effectives dans un périmètre sont **l'union** des permissions des rôles détenus **dans ce périmètre**. Jamais l'union entre périmètres.

**Règle A3** — Toute attribution, modification et révocation d'habilitation est **journalisée**, sans exception.

---

## 4. Catalogue des rôles

Le catalogue est **global et stable** : les rôles portent partout le même nom et le même sens. Ce qui est propre à chaque client, c'est **qui détient quel rôle où** — jamais la définition du rôle.

### Périmètre plateforme

| Rôle | Ce qu'il fait | Accès support possible |
|---|---|---|
| **Super administrateur** | Administration complète de la plateforme : groupes, plans, souscriptions, validation des créations d'établissements, composition de l'équipe éditeur, configuration globale | Oui |
| **Support plateforme** | Traite les demandes de support client. Consulte le journal d'audit d'exploitation. Ne modifie ni les plans ni les souscriptions | Oui — c'est son métier |
| **Finance éditeur** | Souscriptions, facturation SaaS, relances, export comptable. Peut suspendre un groupe pour impayé | Non |
| **Commercial éditeur** | Groupes clients, pipeline, indicateurs business (MRR, ARR), création d'environnements de démonstration | Non |
| **Ingénierie plateforme** | Journal d'audit technique, indicateurs de fonctionnement, activation de fonctionnalités. Aucun accès à la facturation | Oui — diagnostic technique uniquement |

**Règle A4bis** — Le rôle plateforme est **exclusif** : un membre de l'équipe éditeur en détient exactement un. Il n'y a pas de cumul de rôles au périmètre plateforme, contrairement aux périmètres groupe et établissement. Ce rôle unique peut être l'un des cinq rôles catalogue ci-dessus, ou un rôle personnalisé composé pour la plateforme (voir composition libre, ci-dessous).

**Composition libre aux trois périmètres — [D-046](../00-vision/journal-decisions.md#d-046--composition-libre-de-rôles-personnalisés-ajout-et-retrait-aux-trois-périmètres--supersède-d-021), [ADR-0037](../decisions/0037-rbac-dynamique-composable.md).** Les cinq rôles plateforme ci-dessus, comme les rôles catalogue groupe et établissement plus bas, restent le vocabulaire par défaut, stable et partagé. En plus de ce catalogue, chaque périmètre peut composer un rôle personnalisé en ajoutant **et** en retirant librement des permissions de son propre périmètre (jamais d'un autre) — ceci remplace la règle « retrait seul » qui prévalait jusqu'ici (D-021, réponse historique à la Q2 ci-dessous). Les rôles catalogue eux-mêmes restent non modifiables.

### Périmètre groupe

| Rôle | Ce qu'il fait |
|---|---|
| **Responsable de groupe** | Administration du groupe : souscription, marques, création d'établissements dans le quota, attribution des rattachements groupe, désignation des directeurs d'établissement |
| **Contrôleur de gestion groupe** | Consolidation financière et comparatifs inter-établissements. Aucun droit d'administration |
| **Revenue manager groupe** | Consolidation commerciale et tarifaire, comparatifs de performance. Aucun droit de modification tarifaire dans un établissement |
| **Responsable RH groupe** | Référentiel RH groupe, collaborateurs mutualisés, consolidation des effectifs |
| **Lecteur consolidé** | Consultation seule des tableaux de bord groupe. Rôle d'observation (actionnariat, audit externe, direction générale non opérationnelle) |

### Périmètre établissement

| Rôle | Ce qu'il fait |
|---|---|
| **Directeur d'établissement** | Direction générale de l'établissement. **Désigné depuis le niveau groupe** |
| **Administrateur d'établissement** | Configuration locale, rattachements et rôles internes, terminaux, départements |
| **Réceptionniste** | Réservations, check-in/check-out, folio, encaissement, main courante |
| **Chef de réception** | Réception + arbitrages courants et dérogations dans les limites paramétrées |
| **Night auditor** | Clôture de journée, contrôles de nuit, main courante |
| **Gouvernante** | Planning de nettoyage, inspection qualité, remise en stock vendable |
| **Agent d'étage** | Mise à jour du statut des chambres, signalement d'anomalies, relevé minibar |
| **Responsable technique** | Tickets de maintenance, planification préventive, blocage de chambre |
| **Agent de maintenance** | Exécution et clôture des interventions |
| **Serveur / barman** | Point de vente : ouverture de vente, commande, encaissement, report sur folio |
| **Responsable de point de vente** | Point de vente + annulations, remises, cartes et menus |
| **Caissier** | Ouverture et fermeture de caisse, contrôle, déclaration d'écart |
| **Comptable** | Facturation, comptabilité, city ledger, créances, rapprochements |
| **Directeur financier** | Comptabilité + validations financières sensibles (limites de crédit, passage en perte) |
| **Revenue manager** | Grilles tarifaires, yield, promotions, rate shopping |
| **Commercial** | Partenaires B2B, contrats, devis, pipeline, allotements |
| **Économe / responsable stock** | Stocks, magasins, inventaires, seuils |
| **Responsable achats** | Demandes d'achat, bons de commande, réception, rapprochement fournisseur |
| **Responsable RH établissement** | Dossiers, plannings, congés, présence, éléments variables de paie |
| **Responsable qualité** | Réclamations, enquêtes de satisfaction, réputation, gestes commerciaux |
| **Responsable sécurité** | Incidents de sécurité, accès physiques, objets trouvés |

**Règle A4** — Un rôle ne se crée pas au cas par cas pour contourner une permission manquante. Si un besoin réel n'entre dans aucun rôle, c'est le catalogue qui évolue, pour tous.

*Zone ouverte* : la possibilité pour un établissement de composer des rôles sur mesure à partir de permissions unitaires — voir [§12, Q2](#12-zones-ouvertes--arbitrages-demandés).

---

## 5. Les permissions

### Nommage

Une permission se désigne par un triplet stable et lisible : **module · objet · action**.

> `réservations · réservation · annuler` — `facturation · avoir · émettre` — `housekeeping · tâche · assigner` — `groupe · consolidation · consulter` — `plateforme · souscription · suspendre`

**Règle A5** — Le nom d'une permission est **stable à vie**. On n'en change pas le sens : on en crée une nouvelle et on retire l'ancienne.

**Règle A6** — Une permission n'est jamais implicite. Une action qui n'est couverte par aucune permission est **interdite**, y compris pour un directeur.

### Les permissions sensibles

Certaines actions engagent l'argent, la conformité ou la réputation. Elles se distinguent par trois traits cumulés : elles sont **journalisées** avec leur motif, elles peuvent exiger un **second facteur d'authentification**, et elles peuvent être soumises à un **seuil de validation** ([§6](#6-seuils-de-validation-managériale)).

| Domaine | Exemples d'actions sensibles |
|---|---|
| Argent | Annuler une facture, émettre un avoir, accorder une remise, passer une créance en perte, valider un écart de caisse, modifier une limite de crédit |
| Séjour | Déroger à l'obligation de garantie, forcer une réservation malgré une liste noire, dépasser le taux d'overbooking |
| Données personnelles | Consulter une pièce d'identité, exporter des données client, exécuter une anonymisation, positionner ou lever une liste noire |
| Configuration | Modifier une taxe, une numérotation de document, une politique, un seuil de validation |
| Accès | Accorder ou révoquer une habilitation, enrôler ou révoquer un terminal, exercer un accès support |

**Règle A7** — Un seuil de validation managériale ne peut être supprimé que par un rôle disposant des droits d'administration les plus élevés du périmètre (`specs/01-fonctionnel-volume-1.md` §Module 6, confirmé).

---

## 6. Seuils de validation managériale

Certaines permissions ne sont pas binaires : l'utilisateur a le droit d'agir **jusqu'à un montant ou une limite**, au-delà desquels une validation d'un niveau supérieur est requise.

**Règle A8** — Un seuil est du **paramétrage** ([P9](../00-vision/principes-directeurs.md#p9--la-personnalisation-est-de-la-donnée-jamais-du-code)), défini par établissement, jamais codé en dur.

**Règle A9** — Le dépassement d'un seuil ne bloque pas : il **déclenche un circuit de validation**. L'action reste en attente, elle n'est ni perdue ni exécutée.

**Règle A10** — Le validateur ne peut jamais être le demandeur. **Aucune auto-validation**, quel que soit le rôle.

Exemples de seuils attendus : montant maximal d'un geste commercial, montant maximal d'une remise, écart de caisse tolérable sans justification, montant d'une demande d'achat déclenchant une approbation, dérogation à une politique de garantie.

---

## 7. Le terminal, porteur de droits distincts

Un terminal n'est pas un utilisateur, et ses droits ne se confondent pas avec ceux de la personne qui l'utilise.

| Règle | Énoncé |
|---|---|
| **T1** | Un terminal est rattaché à **un** établissement. Il ne reçoit et n'émet jamais de données d'un autre établissement. |
| **T2** | Un terminal porte ses propres droits de synchronisation : quelles données descendent sur lui, quelles écritures il peut remonter. |
| **T3** | Les droits effectifs d'une action sont **l'intersection** des droits de l'utilisateur et de ceux du terminal. Un réceptionniste sur une tablette de bar n'y encaisse pas une facture d'hébergement. |
| **T4** | L'enrôlement d'un terminal est une action sensible, qui peut exiger un second facteur. |
| **T5** | La révocation d'un terminal est **immédiate et totale** : il perd son droit de synchronisation **y compris sur les données déjà présentes localement** (`specs/01-fonctionnel-volume-1.md` §Module 4, confirmé). |
| **T6** | Toute action réalisée hors-ligne porte l'identité du terminal **et** celle de l'utilisateur, et les conserve après synchronisation. |

---

## 8. L'accès support de l'éditeur

Application de [D-008](../00-vision/journal-decisions.md#d-008--laccès-de-léditeur-aux-données-dexploitation-est-limité-au-support-tracé). C'est la **seule** dérogation au cloisonnement, et elle est encadrée par quatre conditions cumulatives.

| # | Condition | Ce qu'elle exclut |
|---|---|---|
| **S1** | **Motivé** — rattaché à une demande de support identifiée | Un accès « pour vérifier quelque chose » |
| **S2** | **Limité dans le temps** — expire automatiquement, sans intervention | Un accès permanent |
| **S3** | **Tracé** — journalisé à l'ouverture, et pour chaque consultation | Une consultation invisible |
| **S4** | **Visible du client** — l'établissement sait qu'un intervenant plateforme accède à ses données | Un accès silencieux |

**Règle A11** — L'accès support est une **habilitation temporaire sur le périmètre de l'établissement concerné**, pas un contournement de l'isolation. Il s'accorde, s'exerce et se révoque comme toute autre habilitation, et n'accorde que les permissions nécessaires au diagnostic.

**Règle A12** — Hors accès support, le portail éditeur ne présente que des **compteurs agrégés** et des données de souscription. Jamais une réservation, jamais une fiche client, jamais un folio.

**Règle A13** — Un accès support est **en lecture seule**. Il ne permet **jamais** d'agir à la place du client sur une opération engageant de l'argent ou une donnée personnelle : encaisser, émettre une facture, anonymiser une fiche, lever une liste noire, modifier une réservation. Le diagnostic est en lecture ; toute correction passe par une action du client, ou par une opération technique documentée et validée par lui.

**Règle A14** — **L'usurpation d'identité est interdite.** Un intervenant plateforme n'agit jamais *sous le compte* d'un utilisateur du client. S'il a besoin de voir ce que voit cet utilisateur, il exerce un accès support sous **sa propre identité**, avec les permissions de lecture correspondantes. Toute trace laissée dans le système porte le nom de l'intervenant plateforme, jamais celui du client.

> Cette règle vise un mécanisme existant dans le code, où le rôle de support est décrit comme pouvant « impersonner un utilisateur ». Une action tracée au nom du client alors qu'elle a été faite par l'éditeur détruit la valeur probante du journal d'audit et rend toute contestation client impossible à arbitrer.

**Règle A15** — Paramètres de l'accès support, arbitrés ([D-012](../00-vision/journal-decisions.md#d-012--paramètres-de-laccès-support-de-léditeur)) :

| Paramètre | Valeur retenue |
|---|---|
| Durée par défaut | **24 heures**, expiration automatique |
| Prolongation | Possible, par un **nouvel accord explicite** du client — jamais tacite |
| Déclenchement | **Accord préalable du client** requis |
| Procédure d'urgence | Ouverture sans accord préalable possible en cas d'incident bloquant avéré, avec **notification immédiate** au client et **motif obligatoire**. Réservée au Super administrateur, journalisée comme telle |
| Portée | **Lecture seule** (A13), limitée à l'établissement concerné par la demande |
| Visibilité | Le client voit l'accès en cours et l'historique des accès passés |

---

## 9. Consultation inter-établissements

Les specs évoquent un « droit de consolidation explicitement accordé » permettant à un établissement de voir les données d'un autre (`specs/01-fonctionnel-volume-1.md` §Module 1). Le besoin est réel dans quatre situations :

| Situation | Besoin réel |
|---|---|
| Transfert d'une réservation vers un autre établissement du groupe | Vérifier la disponibilité et créer la réservation à destination |
| Centrale de réservation groupe | Réserver dans plusieurs établissements depuis un poste unique |
| Directeur multi-sites | Exploiter effectivement deux établissements |
| Personnel mutualisé | Un agent intervenant sur deux établissements proches |

**Règle A16** — Aucun de ces cas ne se traite par un élargissement du périmètre. Ils se traitent **tous** par des habilitations multiples : l'utilisateur reçoit une habilitation dans chaque établissement où il doit agir, avec le rôle adapté à chacun.

**Règle A17** — Le transfert inter-établissements n'est pas une lecture croisée mais **une opération encadrée** : elle s'exécute avec l'accord des deux établissements et laisse une trace dans les deux.

**Règle A18** — Le cumul d'habilitations ne crée jamais de vue fusionnée. Un utilisateur habilité dans trois établissements travaille dans trois contextes distincts, et sait toujours dans lequel il se trouve.

---

## 10. Gouvernance : qui peut accorder quoi

| Règle | Énoncé |
|---|---|
| **G1** | **Nul ne peut accorder une permission qu'il ne détient pas lui-même.** Aucune élévation de privilège par délégation. |
| **G2** | **Nul ne peut accorder hors de son périmètre**, à une exception documentée : le responsable de groupe désigne le directeur d'établissement (voir G4). |
| **G3** | **Nul ne s'auto-attribue une habilitation.** Un responsable de groupe qui a besoin d'un accès d'exploitation se la fait accorder par quelqu'un d'autre. |
| **G4** | Le responsable de groupe désigne le **directeur d'établissement** — et **uniquement** ce rôle. Les autres rôles d'exploitation sont attribués depuis l'établissement. |
| **G5** | Le **premier responsable de groupe** n'est désigné par personne : c'est le compte créé par le propriétaire sur invitation de l'éditeur, qui reçoit à cet instant un rôle groupe **et** un rôle d'administration sur son premier établissement ([D-024](../00-vision/journal-decisions.md#d-024--lentrée-se-fait-sur-invitation-après-accord-commercial)). L'éditeur n'accorde aucune habilitation en dehors du périmètre plateforme. |
| **G6** | Toute attribution et toute révocation sont **journalisées** avec auteur, date et motif le cas échéant. |
| **G7** | Une habilitation **expirée** cesse de produire effet sans intervention. Elle n'est pas supprimée. |

**Chaîne d'amorçage**, sans zone d'ombre :

```
PROPRIÉTAIRE ──crée, sur invitation──►  GROUPE
                                              + PREMIER ÉTABLISSEMENT (actif)
                                              + rôle groupe ET rôle établissement
                                              + souscription d'essai
                                                      │
                                                      │  [G5, D-024]
                                                      ▼
                                          Responsable de groupe
                                                      │
                            crée dans son quota       │  + validation Super Admin
                            (établissements 2 à n)    │
                                                      ▼
                                              Établissement
                                                      │
                                        désigne       │  (G4 : ce rôle uniquement)
                                                      ▼
                                        Directeur d'établissement
                                                      │
                                        attribue      │
                                                      ▼
                                     Tous les rôles d'exploitation
```

**Ce que l'éditeur n'accorde jamais** : aucune habilitation en dehors du périmètre plateforme. Il valide les établissements 2 à n, il n'attribue pas de rôle.

---

## 11. Écarts identifiés avec le code actuel

Constatés le 8 août 2026, en lecture seule.

| # | Écart constaté | Gravité | Règle violée |
|---|---|---|---|
| **P-É1** | Une habilitation exige **obligatoirement un établissement**. Le catalogue déclare pourtant un rôle d'administrateur de groupe, qui n'est donc attribuable qu'établissement par établissement. **Le responsable de groupe n'est pas représentable, et le périmètre groupe n'existe pas.** | **Bloquant** — 🟨 **en correction (chantier 7, 9 août 2026)**. `user_roles.establishment_id` nullable, pivot `user_groups`, contrainte CHECK anti-double-périmètre. La non-transitivité (A1 — habilitations strictement indépendantes) est prouvée à l'exécution : un rôle établissement seul est rejeté par le portail groupe et réciproquement (voir [verifications-automatiques V66/V67](../05-execution/verifications-automatiques.md)) | [§2](#2-les-trois-périmètres-dhabilitation), A1 |
| **P-É2** | **Deux modèles d'habilitation coexistent** : un rôle stocké en texte libre sur le rattachement utilisateur-établissement, et un modèle rôles/permissions structuré. Deux sources de vérité sur « quel rôle a cet utilisateur ici », sans règle de préséance. | **Élevée** — inchangé au 9 août 2026 ; la colonne `user_establishment.role` (texte libre) est toujours NOT NULL en base et toujours alimentée en parallèle du modèle structuré | A2, [P13](../00-vision/principes-directeurs.md#p13--le-vocabulaire-est-figé) |
| **P-É3** | Le compte éditeur dispose d'un **contournement global et permanent** de l'isolation, sans motif, sans durée, sans visibilité côté client. | **Élevée** | S1 → S4, A11 |
| **P-É4** | Le rôle de support éditeur est décrit dans le code comme pouvant **« impersonner un utilisateur »** du client. Une action tracée au nom du client alors qu'elle a été faite par l'éditeur détruit la valeur probante du journal d'audit. | **Élevée** | A14 |
| **P-É4bis** | L'ADR-0020 §4 décrit un acteur « vendor staff » comme un accès contractuel à un sous-ensemble de tenants, via un indicateur sur le rattachement utilisateur-établissement. **Cette description est fausse** : cet indicateur n'existe pas, et le code désigne en réalité par ce terme les rôles internes de l'équipe éditeur. | **Documentaire** | — |
| **P-É5** | Aucun mécanisme de **seuil de validation** avec circuit d'approbation n'est relié aux permissions sensibles. | **Moyenne** | A8, A9, A10 |
| **P-É6** | Les droits du **terminal** ne sont pas croisés avec ceux de l'utilisateur : le terminal sert à l'authentification et à la synchronisation, pas à restreindre l'action. | **Moyenne** | T3 |
| **P-É7** | Le catalogue des rôles est plus pauvre que les besoins métier documentés : pas de chef de réception, de night auditor, de responsable de point de vente, de directeur financier, de responsable qualité, ni aucun rôle de périmètre groupe. | **Faible** | [§4](#4-catalogue-des-rôles) |

---

## 12. Zones ouvertes — arbitrages demandés

*Question tranchée* : le « vendor staff » n'est pas un quatrième acteur — voir [D-011](../00-vision/journal-decisions.md#d-011--le-vendor-staff-nest-pas-un-quatrième-acteur-cest-le-catalogue-de-rôles-du-périmètre-plateforme). Le catalogue plateforme du [§4](#périmètre-plateforme) intègre désormais ses cinq rôles.

### Q1 — Le responsable de groupe peut-il désigner autre chose que le directeur ?

La règle G4 le limite au seul directeur d'établissement, ce qui préserve l'autonomie de l'établissement. **Alternative** : lui permettre de désigner aussi l'administrateur d'établissement, ce qui facilite le déploiement d'un nouvel hôtel mais donne au siège une prise directe sur la configuration locale. *Ma recommandation : s'en tenir à G4, et traiter l'amorçage d'un nouvel établissement comme une habilitation temporaire explicite.*

### Q2 — Rôles composables sur mesure, ou catalogue fermé ? — Tranché, [D-046](../00-vision/journal-decisions.md#d-046--composition-libre-de-rôles-personnalisés-ajout-et-retrait-aux-trois-périmètres--supersède-d-021)

Le catalogue fermé garantissait qu'un « réceptionniste » signifie la même chose partout — précieux pour le support, la formation et la comparaison inter-établissements. La recommandation initiale de ce document (catalogue fermé, affinage par retrait seul, D-021) a été soumise au porteur produit lors de la refonte du portail Super Admin (17 août 2026), qui a tranché différemment : composition **libre** (ajout et retrait) aux trois périmètres, voir §4 ci-dessus et [ADR-0037](../decisions/0037-rbac-dynamique-composable.md). Le risque de variabilité que cette question anticipait est une dette assumée, compensée par la traçabilité systématique de toute composition de rôle.

### Q3 — Que voit un « lecteur consolidé » ?

Rôle d'observation destiné à l'actionnariat, à un audit externe ou à une direction générale non opérationnelle. Faut-il qu'il puisse descendre au détail par établissement ([P3](../00-vision/principes-directeurs.md#p3--toute-donnée-consolidée-est-traçable-jusquà-son-établissement)) ou s'arrêter au chiffre consolidé ?

### Q4 — Cas d'amorçage à un seul administrateur

La règle G3 interdit l'auto-attribution. Que se passe-t-il si un groupe n'a qu'un seul responsable et qu'il lui faut un accès d'exploitation ? Options : accepter une auto-attribution exceptionnelle, tracée et notifiée ; ou exiger l'intervention du support éditeur ; ou imposer au moins deux responsables de groupe.

---

## 7. Fondation UI — composant unique, pas de duplication

ADR-0037 §3.5 prescrit qu'un écran « Rôles & permissions » est construit **une fois** côté frontend et **monté séparément** sur les trois portails. Le composant ne porte pas le scope en signature (règle U15 — un composant partagé ne connaît jamais le niveau qui l'utilise).

### Pattern d'injection

Le composant `<RoleComposer>` (cf. `apps/app/src/features/rbac/presentation/RoleComposer.tsx`) consomme des **props injectés** : `roles`, `permissions`, `assigned`, `isLoading`, `error`, `onCreateRole`, `onTogglePermission`, `onDeleteRole`. Aucun `scope` n'apparaît dans la signature.

Le **portail** qui le monte injecte les hooks du bon scope :

```tsx
// apps/app/app/(platform)/roles/page.tsx
const ds = usePlatformRoles();
return <RoleComposer {...ds} />;

// apps/app/app/group/roles/page.tsx
const ds = useGroupRoles();
return <RoleComposer {...ds} />;

// apps/app/app/(backoffice)/identity/roles/page.tsx
const ds = useEstablishmentRoles();
return <RoleComposer {...ds} />;
```

Aucun composant ne porte `scope` dans son API publique. Le **montage** (la page) choisit les hooks et les passe via prop — c'est l'inversion de dépendance qui satisfait U15.

### Hook unifié côté front : `usePermission(slug)`

Pour les boutons atomiques (un seul acte, masqué ou visible), on utilise `usePermission(slug)` (`apps/app/src/application/rbac/usePermission.ts`) et le composant `<Permission slug="…">…</Permission>` (gate de rendu, `apps/app/src/application/rbac/Permission.tsx`). Les permissions effectives sont hydratées par `GET /auth/me` (cf. backend `AuthController::me()` enrichi) et stockées dans `Session.permissions[]` (`packages/auth/src/session.ts`).

**Règle : fail-closed**. Une session sans permissions hydratées (par exemple pendant le login) retourne `false` — un bouton ne s'affiche jamais par défaut. Pour un bouton qui doit afficher son état « désactivé » (vs absent), utiliser `useHasPermission()` qui retourne `true`/`false` sans neutre.

### Côté backend

Cf. `PermissionChecker::effectivePermissions()` (cache 60 s, fail-closed sur périmètre non résolu). Le mapping rôle ↔ permissions est posé par `RoleAndPermissionCatalogSeeder` (idempotent, replace le catalogue à chaque migration). Le moteur supporte les custom roles (D-046) via `Role::is_custom()` et la composition libre (ajout/retrait).

---

## 8. État de la fondation (chantier 17, 17 août 2026)

| Couche | État | Couverture |
|---|---|---|
| Enums (3 scopes) | ✅ posée | `VendorRole` (5) + `GroupRole` (5) + `EstablishmentRole` (21) + `Permission` (130) |
| Seeder rôle↔permission | ✅ posé | `RoleAndPermissionCatalogSeeder` (idempotent, remplace le catalogue) |
| Moteur `PermissionChecker` | ✅ posé | fail-closed, support override, cache 60 s |
| Middleware `RequirePermission` | ✅ branché | routes plateforme + groupe + établissement (`require.permission:establishment.*`) |
| Listener override | ✅ posé | `EstablishmentPermissionOverrideController` (audit ligne 215 catalogue) |
| `GET /auth/me` permissions effectives | ✅ ajouté | `Session.permissions` + `Session.scope` hydratés au login |
| `usePermission` + `<Permission>` | ✅ posés | `apps/app/src/application/rbac/` |
| `<RoleComposer>` polymorphe | ✅ posé | `apps/app/src/features/rbac/presentation/RoleComposer.tsx` |
| Pages `/platform/roles`, `/group/roles`, `/identity/roles` | ⚠️ partiels | `/platform/roles` existe (à migrer vers RoleComposer) ; `/group/roles` et `/identity/roles` séparés à monter |
| `RoomPolicy`, `RoomCategoryPolicy`, `UserPolicy` | ✅ alignées sur enum | cas M2.1, M2.2, M4.1 fermés |
| `ConfigurationPolicy`, `DepartmentPolicy`, `TerminalPolicy`, `IntegrationPolicy`, `StockItemPolicy`, `PurchaseOrderPolicy`, `SupplierInvoicePolicy` | ⚠️ à aligner | prochaines itérations |
| `MaintenanceTicketPolicy`, `HousekeepingPolicy`, `VendorRolePolicy` | ❌ absent | modèles existants, `Policy` à créer |

---

## Documents liés

- [Modèle multi-tenant](multi-tenant.md)
- [Principes directeurs](../00-vision/principes-directeurs.md)
- [Journal des décisions](../00-vision/journal-decisions.md)
- [Glossaire](../04-glossaire.md)
- [ADR-0032 — RBAC granulaire aux trois périmètres](decisions/0032-granular-rbac-three-perimeters.md)
- [ADR-0037 — Rôles dynamiques composables](decisions/0037-rbac-dynamique-composable.md)
