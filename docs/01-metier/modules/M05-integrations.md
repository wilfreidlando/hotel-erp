# M5 — Intégrations & écosystème

> **Statut** : lot 8 — soumis à validation
> **Module socle** — nécessaire dès qu'un premier module métier a besoin d'un service tiers réel

---

## Objectif

> Ouvrir la plateforme vers les services et équipements tiers de l'hôtellerie, **en isolant complètement les modules métier des prestataires concrets**.

C'est la seconde moitié de l'objectif qui compte. Un module métier ne doit jamais connaître le nom d'un opérateur de paiement ni d'un fabricant de serrures.

## Niveaux concernés

| Niveau | Ce que le module y fait |
|---|---|
| **Super Admin** | Référentiel des types de connecteurs disponibles sur la plateforme |
| **Établissement** | Activation, configuration, test et suivi de **ses** intégrations, selon les équipements réellement installés |
| Groupe | Aucun rôle propre. Un contrat-cadre négocié avec un prestataire reste un objet M12 ; l'activation est locale |

---

## Règles métier

### Principe d'isolation

| # | Règle | Source |
|---|---|---|
| **M5-1** | Un module métier consomme une **capacité abstraite** — encaisser, ouvrir une porte, envoyer un SMS — jamais un prestataire nommé | Tranché — [P10](../../00-vision/principes-directeurs.md#p10--lapi-avant-lécran), [D-026](../../00-vision/journal-decisions.md#d-026--marché-cible-africain--le-paiement-se-limite-à-poser-labstraction-sans-connecteur) |
| **M5-2** | Chaque intégration est activée **établissement par établissement**, selon les équipements réellement installés | Specs V1 M5, confirmé |
| **M5-3** | Une intégration désactivée ou en panne ne doit **jamais** bloquer une opération essentielle — check-in, facturation, encaissement | Specs V1 M5, confirmé |
| **M5-4** | Un incident sur une intégration déclenche une **alerte** et un **mode dégradé** défini | Specs V1 M5, confirmé |
| **M5-5** | Une intégration est testable avant activation. Elle ne passe en actif qu'après un test réussi | Specs V2 M5, confirmé |
| **M5-6** | Les identifiants d'un prestataire sont **chiffrés** et jamais exposés en lecture | Specs V3 §6.8 + §12.2, confirmé |

### Données personnelles

| # | Règle | Source |
|---|---|---|
| **M5-7** | Aucune donnée client n'est transmise à un service tiers **sans base légale ou consentement approprié** | Specs V1 M5, confirmé |
| **M5-8** | Toute transmission de données personnelles vers un tiers est journalisée | Déduit de M4-20, à valider |

### Paiement — cas particulier du marché cible

| # | Règle | Source |
|---|---|---|
| **M5-9** | Le paiement est traité par une **abstraction unique** décrivant l'encaissement, le remboursement, la garantie et la réconciliation. **Aucun connecteur concret n'est engagé** tant qu'un prestataire n'est pas choisi | Tranché — [D-026](../../00-vision/journal-decisions.md#d-026--marché-cible-africain--le-paiement-se-limite-à-poser-labstraction-sans-connecteur) |
| **M5-10** | L'abstraction est conçue pour le **Mobile Money** autant que pour la carte : encaissement **asynchrone** avec confirmation différée, réconciliation par référence d'opérateur | Tranché — D-026 |
| **M5-11** | L'**empreinte bancaire préalable n'est pas supposée disponible**. La garantie doit admettre des alternatives : dépôt en espèces, pré-paiement, caution | Tranché — D-026 |
| **M5-12** | Un encaissement en attente de confirmation n'est **jamais** compté comme encaissé. Le folio distingue explicitement « en attente » et « encaissé » | Déduit de M5-10 et [P7](../../00-vision/principes-directeurs.md#p7--largent-est-sacré), à valider |
| **M5-13** | Toute opération de paiement porte une **clé d'idempotence**. Une nouvelle tentative ne produit jamais un second débit | Tranché — P7 |
| **M5-14** | Un montant transmis à un prestataire respecte le **nombre de décimales de la devise**. Le franc CFA s'exprime en unités entières | Tranché — [D-027](../../00-vision/journal-decisions.md#d-027--premier-marché--le-cameroun) |

---

## Catalogue des intégrations attendues

Issu des specs V1 M5 (confirmé), ordonné par priorité au regard du marché cible.

| Famille | Contenu | Priorité |
|---|---|---|
| **Paiement** | **Mobile Money (prioritaire)** · cartes bancaires · portefeuilles électroniques · espèces | **Abstraction seulement** ([D-026](../../00-vision/journal-decisions.md#d-026--marché-cible-africain--le-paiement-se-limite-à-poser-labstraction-sans-connecteur)) |
| **Messagerie** | SMS · WhatsApp · courriel · notification poussée | Haute — M41 en dépend |
| **Serrures et accès** | Serrures connectées · cartes et badges · contrôle d'accès des espaces communs et parkings | Moyenne |
| **Distribution** | Connecteurs vers les canaux de vente en ligne | Moyenne — dépend de M10 |
| **Équipement en chambre** | Téléviseurs connectés · téléphonie hôtelière | Basse |
| **Libre-service** | Bornes de check-in et check-out | Basse |
| **Systèmes externes** | Comptabilité · CRM tiers · outils décisionnels | Basse |
| **Documents** | Signature électronique | Moyenne — M13 et M14 en dépendent |
| **Migration** | Reprise de données depuis un système existant | Ponctuelle |

---

## Données manipulées

| Entité | Rôle |
|---|---|
| **Type d'intégration** | Capacité abstraite proposée par la plateforme |
| **Intégration** | Activation d'un type pour un établissement : statut, dernière synchronisation réussie |
| **Identifiants** | Secrets du prestataire, chiffrés, jamais lisibles |
| **Configuration** | Options propres à un connecteur pour un établissement |
| **Incident** | Échec de communication ou de synchronisation, avec sa gravité |
| **Contrôle de santé** | Vérification périodique de disponibilité |
| **Point d'appel entrant** | Réception d'événements en provenance d'un tiers |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M5 → M30, M31, M14, M19 | Finance et encaissement | La capacité d'encaisser, de rembourser, de prendre une garantie |
| M5 → M41 | Notifications | Les canaux d'envoi SMS, WhatsApp, notification poussée |
| M5 → M10 | Distribution | Les connecteurs vers les canaux de vente |
| M5 → M2, M14 | Chambres, check-in | Serrures connectées, remise d'accès dématérialisée |
| M5 → M13, M14 | Sales CRM, check-in | Signature électronique |
| M5 → M32 | Comptabilité | Export vers un système comptable externe |
| M5 → M41 | Notifications | Alerte sur incident d'intégration |
| M5 ← M4 | Sécurité | Droits de configuration, journalisation des accès aux identifiants |

---

## Comportement hors-ligne

**En ligne strictement** — une intégration tierce suppose le réseau par définition.

**Ce qui compte réellement, c'est le comportement en mode dégradé** (M5-3). Un terminal hors-ligne ne peut ni encaisser par Mobile Money, ni ouvrir une serrure connectée, ni envoyer un SMS. Il doit néanmoins **continuer à fonctionner** :

| Situation | Comportement attendu |
|---|---|
| Encaissement électronique indisponible | Le folio accepte un règlement en espèces ou l'imputation d'un solde. Le check-out n'est jamais bloqué |
| Serrure connectée injoignable | Remise d'une clé physique ou d'un code de secours, tracée |
| Envoi de message impossible | Mise en file, émission à la reconnexion, avec l'horodatage d'origine ([M41-15](M41-notifications.md#hors-ligne)) |
| Passerelle de paiement en panne, réseau présent | Alerte au responsable, bascule sur un autre moyen accepté |

Le point commun : **l'absence d'un tiers n'arrête jamais l'exploitation.** C'est la traduction de [P6](../../00-vision/principes-directeurs.md#p6--un-hôtel-ne-ferme-jamais) au niveau des intégrations.

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Consulter le catalogue des types disponibles | Administrateur d'établissement |
| Activer et configurer une intégration | Administrateur d'établissement — action sensible |
| Saisir ou modifier des identifiants | Administrateur d'établissement — action sensible, jamais relisible |
| Tester une connexion | Administrateur d'établissement |
| Consulter les incidents | Administrateur, directeur, responsable technique |
| Ajouter un type au catalogue | Ingénierie plateforme |

---

## Écarts avec le code actuel

Le module est **structurellement bien posé**. Les écarts portent sur la couverture et sur le paiement.

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M5-É1** | Le catalogue des types est **très partiel** : paiement par deux prestataires internationaux, deux fabricants de serrures, téléviseur connecté, système externe, générique. **Aucun Mobile Money**, alors que c'est le moyen dominant du marché cible | **Élevée** | Tranché — [D-026](../../00-vision/journal-decisions.md#d-026--marché-cible-africain--le-paiement-se-limite-à-poser-labstraction-sans-connecteur) |
| **M5-É2** | L'abstraction de paiement est **orientée carte** : elle suppose une confirmation synchrone et une empreinte préalable, deux hypothèses fausses en Mobile Money | **Élevée** | Tranché — M5-10, M5-11 |
| **M5-É3** | Aucun canal de messagerie n'est intégré, alors que M41 en dépend pour exister au-delà de la notification interne | **Élevée** | Tranché — §Catalogue |
| **M5-É4** | Le **mode dégradé** n'est pas défini par famille d'intégration : rien ne dit ce qui se passe quand un tiers est indisponible | **Élevée** | Tranché — M5-3 |
| **M5-É5** | Aucune trace des transmissions de données personnelles vers un tiers | **Moyenne** | À trancher — voir M5-8 |
| **M5-É6** | Types absents : signature électronique, bornes libre-service, téléphonie, contrôle d'accès physique, comptabilité externe, CRM tiers, outils décisionnels, reprise de données | **Moyenne** | Tranché — §Catalogue |

**Ce qui est conforme** : activation par établissement · statut et dernière synchronisation · identifiants séparés du reste de la configuration · test de connexion avant activation · journal d'incidents avec gravité · contrôles de santé périodiques · points d'appel entrants · événements de connexion et d'échec émis.

---

## Zones ouvertes

**Q1 — Quel niveau de granularité pour l'abstraction de paiement ?** Une seule capacité « encaisser », ou des capacités distinctes par nature — encaissement immédiat, encaissement asynchrone, garantie, remboursement, réconciliation ? *Ma recommandation : des capacités distinctes.* Le Mobile Money et la carte ne se comportent pas de la même façon, et une abstraction trop large obligerait chaque module métier à connaître les différences — exactement ce qu'on veut éviter.

**Q2 — Comment le folio représente-t-il un encaissement en attente de confirmation ?** M5-12 impose de ne jamais compter comme encaissé un paiement non confirmé. Concrètement : le client peut-il partir avec un paiement en attente ? Quel délai avant requalification en impayé ? À trancher avec M30 et M31, et **c'est un vrai sujet d'exploitation**, pas une question technique.

**Q3 — Les intégrations sont-elles conditionnées par le plan souscrit ?** Le plan porte des activations de fonctionnalités. Certaines intégrations doivent-elles être réservées aux forfaits supérieurs ? Question commerciale, à croiser avec M7.

**Q4 — Quels opérateurs Mobile Money, et dans quel ordre ?** [D-027](../../00-vision/journal-decisions.md#d-027--premier-marché--le-cameroun) fixe le Cameroun comme premier marché. Le paysage y est dominé par les opérateurs de téléphonie, chacun avec sa propre interface, ses délais et ses règles de réconciliation. Le choix des premiers connecteurs à implémenter — et l'ordre — est un arbitrage commercial autant que technique, à faire au moment de la mise en production.
