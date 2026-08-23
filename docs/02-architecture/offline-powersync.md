# Stratégie hors-ligne

> **Statut** : lot 7 — soumis à validation, **verdict module par module à valider**
> **Dernière mise à jour** : 8 août 2026
> **Fonde** : [P6](../00-vision/principes-directeurs.md#p6--un-hôtel-ne-ferme-jamais), [P7](../00-vision/principes-directeurs.md#p7--largent-est-sacré)
> **Prérequis de lecture** : [niveau Établissement](../01-metier/niveau-etablissement/README.md)

---

## 1. Objet de ce document

Répondre à trois questions, module par module :

1. **Ce module fonctionne-t-il sans réseau ?** Et surtout : **pourquoi**.
2. **Que se passe-t-il quand deux terminaux ont modifié la même chose ?**
3. **Combien de temps un terminal peut-il tenir sans connexion ?**

**Aucun module n'est hors-ligne par défaut.** Le hors-ligne coûte cher — en complexité, en tests, en cas limites métier. Il se justifie module par module, jamais « parce que ça peut servir ».

---

## 2. Les deux flux, à ne jamais confondre

C'est la distinction fondatrice, et la source de la plupart des erreurs de conception sur ce sujet.

```
                        SERVEUR
                           │
        ┌──────────────────┼──────────────────┐
        │                  │                  │
    DESCENDANT         (réseau)           MONTANT
        │                  │                  │
        ▼                  │                  ▲
┌───────────────┐          │          ┌───────────────┐
│  FENÊTRE      │          │          │  FILE         │
│  DE TRAVAIL   │          │          │  D'ATTENTE    │
│               │          │          │               │
│ Ce dont le    │          │          │ Ce que le     │
│ terminal a    │          │          │ terminal a    │
│ BESOIN pour   │          │          │ PRODUIT et    │
│ travailler    │          │          │ qui n'est pas │
│               │          │          │ confirmé      │
│ · bornée      │          │          │               │
│ · périssable  │          │          │ · JAMAIS      │
│ · remplaçable │          │          │   bornée      │
│               │          │          │ · JAMAIS      │
│               │          │          │   purgée      │
└───────────────┘          │          └───────────────┘
                        TERMINAL
```

| | Fenêtre de travail (descendant) | File d'attente (montant) |
|---|---|---|
| **Contenu** | Chambres, réservations à venir, cartes, tarifs, fiches des clients attendus | Commandes prises, check-in effectués, statuts changés, encaissements |
| **Origine** | Le serveur | Le terminal |
| **Bornée ?** | **Oui** — on ne synchronise pas l'historique complet sur une tablette | **Non** — jamais |
| **Périssable ?** | **Oui** — au-delà de la fenêtre, elle est périmée et doit être signalée comme telle | **Non** — une écriture non confirmée est conservée indéfiniment |
| **Perdable ?** | Oui, sans conséquence : elle se reconstruit à la reconnexion | **Jamais.** Sa perte est une perte de travail réel |

**Règle O1 — La file d'attente est sacrée.** Une écriture produite sur un terminal est conservée **jusqu'à confirmation explicite du serveur**, quel que soit le temps écoulé. Aucune purge par ancienneté, aucune limite de volume, aucune éviction. Un terminal qui perd sa file perd du travail réel : des commandes servies, des encaissements effectués, des chambres nettoyées.

**Règle O2 — La fenêtre de travail est jetable.** Elle est dimensionnée, périssable et entièrement reconstructible depuis le serveur. On peut l'effacer sans rien perdre.

---

## 3. Autonomie dans le temps : 2 jours

**Règle O3** — La fenêtre de travail est dimensionnée pour **48 heures d'exploitation autonome**. C'est l'engagement de service : un établissement coupé du réseau pendant deux jours continue de fonctionner normalement.

### Ce qui se passe au-delà

Le terminal ne s'arrête pas — ce serait contraire à [P6](../00-vision/principes-directeurs.md#p6--un-hôtel-ne-ferme-jamais). Il entre en **confiance dégradée**.

| # | Règle |
|---|---|
| **O4** | Au-delà de 48 h sans synchronisation, le terminal **signale visiblement** que ses données de référence sont périmées. L'utilisateur doit le savoir sans avoir à le chercher |
| **O5** | Les opérations **sans risque partagé** (voir §4) restent pleinement disponibles, sans restriction, indéfiniment |
| **O6** | Les opérations **à risque partagé** exigent une **confirmation explicite** de l'utilisateur, informé que la donnée de référence est périmée |
| **O7** | La file d'attente continue d'accepter des écritures sans limite (O1). L'autonomie de production n'est jamais bornée — seule la fiabilité de la référence l'est |

**Pourquoi 48 h et pas plus** : au-delà de deux jours, la disponibilité des chambres, les tarifs et les statuts divergent trop pour qu'une décision commerciale prise localement soit fiable. Ce n'est pas une limite technique, c'est une limite de **confiance métier**.

**Pourquoi le terminal ne s'arrête pas pour autant** : un hôtel coupé du réseau depuis trois jours a encore des clients à accueillir, des chambres à nettoyer et des repas à servir. Refuser de fonctionner serait le pire des comportements.

---

## 4. Les trois classes de risque

Toute opération hors-ligne appartient à une classe. **La classe détermine la stratégie de conflit** — pas le module, pas l'écran.

### Classe A — Fait local

L'opération constate un fait qui s'est produit **à cet endroit, à ce moment**, et que personne d'autre ne peut contredire.

> Une chambre a été nettoyée. Une commande a été prise à la table 12. Un incident technique a été signalé. Un objet a été trouvé.

- **Conflit possible ?** Non, par construction.
- **Stratégie** : ajout pur. L'écriture est acceptée telle quelle.
- **Autonomie** : **illimitée**. Ces opérations restent fiables même après une semaine hors réseau.

### Classe B — Ressource partagée

L'opération **consomme ou réserve** une ressource dont la disponibilité est établie ailleurs.

> Une réservation consomme une chambre. Un allotement consomme un quota. Une consommation consomme du stock.

- **Conflit possible ?** Oui, et il est réel : la ressource a pu être consommée entre-temps par un autre canal.
- **Stratégie** : **revalidation à la remontée**, avec rejet possible et proposition d'alternative.
- **Autonomie** : fiable dans la fenêtre de 48 h, à confirmation explicite au-delà (O6).

### Classe C — Argent

L'opération engage un mouvement financier.

> Un encaissement. L'émission d'une facture. Une imputation sur folio. Un avoir.

- **Conflit possible ?** Non — mais le **doublon** l'est, et c'est pire.
- **Stratégie** : **exactement une fois**. Clé d'idempotence obligatoire. Jamais d'écrasement, jamais de résolution par « le dernier qui écrit gagne ».
- **Autonomie** : **illimitée**. Un encaissement effectué il y a cinq jours reste un encaissement effectué.

**Règle O8** — Une opération de classe C n'est **jamais** arbitrée par une règle de conflit. Elle est soit appliquée une fois, soit reconnue comme déjà appliquée. Il n'existe pas de troisième cas.

**Règle O9** — Une opération qui relève de plusieurs classes prend la stratégie **la plus stricte**. Un check-in avec encaissement est de classe C.

---

## 5. Verdict module par module

**C'est la partie à valider.** Chaque verdict porte sa justification métier. Quatre modes possibles :

| Mode | Signification |
|---|---|
| **Complet** | Le module fonctionne intégralement sans réseau. Le hors-ligne est son mode nominal |
| **Écriture** | Le module accepte des écritures hors-ligne, avec revalidation à la remontée |
| **Lecture** | Les données sont consultables hors-ligne ; toute écriture exige le réseau |
| **En ligne** | Le module n'est pas disponible sans réseau |

### 5.1 Modules hors-ligne complet

| Module | Classe | Justification métier |
|---|---|---|
| **M2 — Chambres (statuts)** | A | Le statut d'une chambre est constaté sur place. C'est le socle de lecture de tous les terminaux terrain |
| **M14 — Check-in / Check-out** | C | Un client se présente à la réception, réseau ou non. Le moment le plus critique de l'expérience client ne peut pas dépendre du réseau |
| **M15 — Housekeeping** | A | Usage terrain par nature, dans des zones de couverture médiocre : fond de couloir, sous-sol, cage d'escalier |
| **M16 — Maintenance** | A | Idem. Un technicien intervient dans un local technique, rarement bien couvert |
| **M17 — Minibar** | A | Relevé constaté en chambre, pendant la tournée de nettoyage |
| **M19 — Restaurant / Bar (POS)** | C | Terrasse, salle, cave à vin. Une prise de commande qui attend le réseau est une prise de commande perdue |
| **M20 — Room Service** | C | Prolongement du point de vente, même contrainte |
| **M31 — Caisse** | C | Ouverture, fermeture, comptage : opérations locales par nature. Le rapprochement se fait à la reconnexion |
| **M30 — Facturation (folio)** | C | Le folio doit accepter des imputations et permettre l'émission d'une facture hors réseau. La consolidation comptable se fait en ligne |
| **M28 — Réclamations** | A | Une réclamation se recueille au moment où le client la formule. La différer, c'est la perdre |
| **M36 — Sécurité physique** | A | Incidents et objets trouvés : constats terrain, souvent dans des zones non couvertes |
| **M18 — Blanchisserie** | A | Demande de pressing recueillie en chambre pendant la tournée. *Extension au-delà des specs — à valider* |

### 5.2 Modules en écriture hors-ligne, avec revalidation

| Module | Classe | Justification et risque |
|---|---|---|
| **M9 — Réservations** | B | Un walk-in se présente pendant une coupure : on doit pouvoir le loger. **Mais la disponibilité a pu changer.** Revalidation obligatoire à la remontée, avec rejet possible et proposition de relogement |
| **M34 — Stocks (consommation)** | B | Les consommations sont enregistrées comme des **faits ajoutés**, jamais comme un décrément direct. Le solde est recalculé côté serveur. C'est ce qui rend un solde négatif impossible par construction |

### 5.3 Modules en lecture hors-ligne

Le terminal en a besoin pour travailler, mais ne les modifie jamais hors réseau.

| Module | Justification |
|---|---|
| **M3 — Catégories de chambres** | Référentiel nécessaire à l'affectation et à la tarification. Modifié rarement, jamais en terrain |
| **M6 — Configuration (politiques, taxes)** | Une facture émise hors-ligne doit appliquer les bonnes taxes et la bonne politique. La configuration se modifie en back-office, jamais sur un terminal |
| **M8 — Tarification** | Un check-in ou une prolongation de séjour a besoin du tarif applicable. La construction tarifaire est un métier de back-office |
| **M24 — CRM / fiche client** | La réception doit reconnaître le client attendu : préférences, niveau de fidélité, alerte liste noire. **La modification exige le réseau** — une fusion de doublons hors-ligne serait ingérable |
| **M25 — Préférences client** | Restituées à la réception et au housekeeping pour préparer la chambre |
| **M26 — Fidélité** | Le niveau doit être visible pour adapter l'accueil. L'attribution et la consommation de points exigent le réseau |
| **M39 — Documents** | **Cas particulier** : la *capture* d'une pièce d'identité au check-in doit fonctionner hors-ligne, le dépôt étant différé. Le reste de la gestion documentaire est en ligne |

### 5.4 Modules strictement en ligne

| Module | Justification |
|---|---|
| **M1 — Établissements** | Administration, jamais un usage terrain |
| **M4 — Administration & sécurité** | Attribuer un rôle ou enrôler un terminal hors-ligne serait un trou de sécurité. L'**authentification** d'un utilisateur déjà connu sur un terminal enrôlé reste possible hors-ligne — voir §7 |
| **M5 — Intégrations** | Une intégration tierce suppose le réseau par définition |
| **M7 — Abonnements SaaS** | Relation commerciale, niveau plateforme |
| **M10 — Distribution multicanale** | Synchronisation avec des canaux externes : le réseau est l'objet même du module |
| **M11 — Booking Engine** | Le client réserve depuis internet |
| **M12 — Gestion commerciale** · **M13 — Sales CRM** | Cycle commercial de back-office |
| **M21 — Spa** · **M22 — Salles** · **M23 — Événements** | La réservation de créneau est une ressource partagée gérée depuis un poste fixe. **L'encaissement d'une prestation passe par le point de vente**, donc hors-ligne par M19 |
| **M27 — Réputation** | Enquêtes et avis externes, en ligne par nature |
| **M29 — Self-service client** | Le client est sur internet |
| **M32 — Comptabilité générale** | Aucune écriture comptable ne doit naître hors du contrôle du serveur |
| **M33 — Achats** | Circuit de validation multi-acteurs : le réseau est nécessaire au circuit lui-même |
| **M35 — RH** | Back-office |
| **M37 — RSE** | Relevés périodiques, sans urgence |
| **M38 — Marketing Automation** | Envois et segments, en ligne |
| **M40 — BI** | Consolidation serveur |
| **M41 — Notifications** | **Cas particulier** : l'envoi exige le réseau, mais un événement déclenché hors-ligne doit être **mis en file et émis à la reconnexion**. Rien ne se perd |
| **M42 — IA** | Calcul serveur, jamais dans une urgence opérationnelle |

---

## 6. Stratégies de conflit par domaine

Dérivées des classes (§4), et alignées avec les specs (`specs/03-technique-volume-3.md` §8.3, confirmé).

| Domaine | Classe | Stratégie | Pourquoi |
|---|---|---|---|
| Commandes de point de vente | C | Idempotence sur l'identifiant. Aucune fusion | Une commande est créée par un seul terminal ; le risque réel est le doublon après nouvelle tentative |
| Statuts de chambre | A | Dernier constat gagne, horodatage serveur faisant foi | Enjeu faible, conflit rare, historique complet conservé |
| Tâches de housekeeping | A | Ajout pur | Deux agents ne nettoient pas la même chambre |
| Tickets de maintenance | A | Ajout pur | Deux signalements du même incident sont deux faits, pas un conflit |
| Stocks | B | **Aucun conflit possible par construction** : événements de consommation en ajout seul, solde recalculé serveur | Interdit tout solde négatif issu d'écritures concurrentes |
| Réservations | B | **Revalidation de la disponibilité à la remontée.** Rejet possible avec proposition de relogement | La disponibilité a pu changer pendant la coupure |
| Folio et imputations | C | Idempotence sur l'identifiant de ligne | Une ligne imputée deux fois est une erreur de facturation |
| Paiements et encaissements | C | **Clé d'idempotence obligatoire. Jamais d'écrasement** | Argent réel. Sémantique exactement-une-fois non négociable |
| Caisse | C | Rapprochement à la reconnexion, écarts déclarés | Le comptage physique fait foi |
| Fiches clients | — | Lecture seule hors-ligne : pas de conflit possible | Une fusion de doublons hors-ligne serait ingérable |

---

## 7. Trois questions que la matrice ne couvre pas

### 7.1 L'authentification hors-ligne

Un réceptionniste doit pouvoir prendre son poste pendant une coupure. Mais **M4 est strictement en ligne**.

**Règle O10** — Un utilisateur **déjà connu** du terminal peut s'authentifier hors-ligne sur un terminal **déjà enrôlé**, avec ses permissions telles qu'elles étaient à la dernière synchronisation. Ce qui reste impossible hors-ligne : enrôler un terminal, créer un utilisateur, attribuer ou modifier une habilitation.

**Règle O11** — Une **révocation** d'utilisateur ou de terminal est prioritaire sur tout : elle prend effet dès la première reconnexion, et invalide les données locales du terminal révoqué ([ET-18](../01-metier/niveau-etablissement/README.md#terminaux)).

**Le risque assumé** : un utilisateur révoqué pendant une coupure conserve son accès jusqu'à la reconnexion du terminal. Il est borné par la fenêtre de 48 h, tracé, et la contrepartie — un hôtel incapable de faire travailler son personnel pendant une panne — serait pire.

### 7.2 Les documents capturés hors-ligne

Une pièce d'identité scannée au check-in pendant une coupure doit être **conservée localement** et déposée à la reconnexion. Elle relève de la **file d'attente** (O1) : jamais purgée, jamais perdue.

**Règle O12** — Un document capturé hors-ligne est chiffré localement et suit le sort de la file d'attente. La révocation du terminal le détruit avec le reste des données locales.

### 7.3 Les notifications déclenchées hors-ligne

Un événement métier survenu hors-ligne — chambre prête, incident critique, seuil de stock atteint — doit produire sa notification.

**Règle O13** — Une notification déclenchée par un événement hors-ligne est émise **à la reconnexion**, avec l'horodatage de l'**événement d'origine**, jamais celui de la synchronisation. Une notification datée de la reconnexion serait mensongère et fausserait tout diagnostic ultérieur.

---

## 8. Le contrat de remontée

> **La section qui manquait.** Le §2 décrit les deux flux ; celui-ci spécifie ce que doit garantir le flux montant. Son absence a permis qu'un circuit d'écriture locale soit ouvert **sans destination** — voir [D-038](../00-vision/journal-decisions.md#d-038--aucune-écriture-locale-sans-circuit-de-remontée-prouvé).

### 8.1 La règle de non-régression

> **Règle O14 — Aucun domaine n'ouvre l'écriture locale tant que son circuit de remontée n'existe pas et n'est pas prouvé par un test de bout en bout.**

Le point de remontée serveur et sa preuve **précèdent toujours** la première écriture locale. Jamais l'inverse.

**Pourquoi cette règle et pas une autre** : un circuit hors-ligne totalement absent ne perd rien — il ne produit rien. Un circuit qui **écrit sans remonter** produit de la donnée qu'il détruit. **La moitié implémentée est plus dangereuse que l'absence complète.**

### 8.2 Les quatre exigences du contrat

| # | Exigence | Ce qu'elle empêche |
|---|---|---|
| **O15** | Chaque domaine autorisé à écrire hors-ligne dispose d'un **point de remontée serveur** correspondant, capable de recevoir ses opérations | Qu'un domaine écrive dans le vide |
| **O16** | Une opération n'est **retirée de la file qu'après confirmation explicite** du serveur. Jamais avant, jamais sur simple absence d'erreur | Qu'une opération soit perdue en croyant l'avoir transmise |
| **O17** | Un **échec de remontée n'est jamais silencieux**. Il est visible de l'utilisateur du terminal et remonté à l'exploitant | Qu'une panne de synchronisation dure des jours sans que personne ne le sache |
| **O18** | Le terminal **affiche en permanence** le nombre d'opérations en attente et l'heure de la dernière synchronisation réussie | Que le défaut soit invisible — c'est l'exigence qui aurait révélé le problème actuel en une journée d'usage |

**O18 mérite d'être souligné.** Un compteur d'opérations en attente qui monte sans jamais redescendre se remarque immédiatement, par n'importe quel réceptionniste. Une fonction de remontée vide, non. **La visibilité est le seul mécanisme de détection qui ne dépende pas de la vigilance des développeurs.**

### 8.3 Propriétés attendues de la remontée

| # | Propriété | Fondement |
|---|---|---|
| **O19** | **Ordonnée** — les opérations remontent dans l'ordre où elles ont été produites | Une ligne de folio ne peut pas précéder l'ouverture du folio |
| **O20** | **Transactionnelle** — un ensemble d'opérations liées remonte ensemble ou pas du tout | Une vente et ses lignes forment un tout |
| **O21** | **Idempotente** — une nouvelle tentative après coupure ne produit jamais de doublon | [P7](../00-vision/principes-directeurs.md#p7--largent-est-sacré), [ET-23](../01-metier/niveau-etablissement/README.md#exploitation-et-continuité) |
| **O22** | **Revalidée** — les opérations de classe B sont revalidées métier à l'arrivée, avec rejet possible | [§4](#classe-b--ressource-partagée) |
| **O23** | **Rapide** — le traitement lourd est différé, pour ne pas bloquer la file du terminal | Specs V3 §11.2, confirmé |
| **O24** | **Traçable** — chaque opération remontée conserve l'identité du terminal et de l'utilisateur d'origine | [ET-19](../01-metier/niveau-etablissement/README.md#terminaux) |

### 8.4 Ce que doit prouver le test de bout en bout

Un domaine n'est déclaré « hors-ligne » qu'après démonstration des cinq points suivants. C'est la condition d'ouverture de l'écriture locale (O14).

| # | Ce qui doit être prouvé |
|---|---|
| **1** | Une écriture produite hors réseau **arrive** côté serveur après reconnexion |
| **2** | Une **coupure pendant la remontée** ne perd ni ne duplique aucune opération |
| **3** | Un **rejet métier** (classe B) est présenté à l'utilisateur, pas silencieusement absorbé |
| **4** | Une **déconnexion longue** — plusieurs jours — remonte l'intégralité de la file |
| **5** | Le **compteur d'opérations en attente** revient à zéro après une synchronisation réussie |

---

## 9. Écarts identifiés avec le code actuel

| # | Écart constaté | Gravité |
|---|---|---|
| **O-É0** | **Le circuit de remontée est rompu.** La fonction chargée de transmettre au serveur les opérations produites localement est **vide**, et son commentaire affirme faussement que le moteur s'en charge. **Aucune écriture locale ne remonte, jamais.** Or six domaines écrivent réellement en local — statuts de chambre, ventes de point de vente, réservations, tickets de maintenance, mouvements d'inventaire, et **lignes de folio**. Une consommation imputée pendant une coupure reste sur la tablette et n'est **jamais facturée** | **Critique** |
| **O-É0bis** | **Quatre domaines sur six écrivent sans destination** : seuls les chambres et les réservations disposent d'un point de remontée serveur. Ni folio, ni point de vente, ni maintenance, ni inventaire. Le code le reconnaît lui-même par des mentions de report | **Critique** |
| **O-É0ter** | ~~Aucune visibilité du nombre d'opérations en attente ni de la dernière synchronisation réussie.~~ — **partiellement corrigé** (Chantier 5, audit du 20 août 2026, fermé le 23 août 2026) : le compteur (`setOfflinePendingWrites`) n'était mis à jour que depuis `uploadData()`, donc jamais pendant une coupure réseau elle-même — une écriture hors-ligne s'empilait bien localement, mais restait invisible jusqu'à la reconnexion. Corrigé par une requête réactive PowerSync (`db.watch`) sur `pending_mutations`, indépendante de la connectivité. L'alarme rouge non masquable se déclenchait aussi dès `pending > 0`, y compris juste après reconnexion avec une file en cours de retransmission normale — confondant l'état nominal « N saisies à transmettre » avec un échec. Corrigée : réservée aux lignes réellement bloquées (`status = 'failed'` ET tentatives épuisées). Voir `offline-provider.tsx`. **Reste ouvert** : ces deux correctifs sont vérifiés par lecture de code et par un test navigateur partiel (bascule réseau réelle, en-tête « En ligne »/« Hors ligne » correctement reflété) — la preuve complète (une écriture réelle mise en file pendant une coupure, remontée à la reconnexion) reste bloquée par **O-É9** ci-dessous | **Élevée**, réduite |
| **O-É9** | **Les sync rules PowerSync ne couvrent qu'une seule table (`rooms`), en lecture seule** — `docker/powersync/sync-rules.yaml` est explicitement documenté comme une « preuve de mécanisme », pas la traduction complète des 7 buckets avec filtrage par rôle décrits dans `docs/architecture/powersync-sync-rules.yml` (jamais convertis au format que le service PowerSync sait lire). Conséquence concrète, trouvée en tentant réellement le test de bout en bout du §8.4 : **aucune donnée réservation/folio/point de vente/inventaire/maintenance n'a jamais pu être synchronisée vers un client Terminal**, quel que soit l'état du code applicatif — les repositories PowerSync (`packages/repositories`) supposent des tables locales que le serveur ne leur envoie jamais. La traduction complète est **sa propre tâche, distincte** : elle doit être vérifiée contre `tests/Feature/MultiTenant/PowerSyncIsolationTest.php` avant toute activation, une erreur de filtrage par établissement dans ce fichier étant directement une fuite de données inter-établissements | **Critique** |
| **O-É10** | **Le rôle Postgres `powersync` perdait silencieusement son accès à toute table créée après le tout premier démarrage du conteneur** — `01-create-roles.sql` posait `ALTER DEFAULT PRIVILEGES IN SCHEMA public GRANT SELECT ON TABLES TO powersync` sans `FOR ROLE app_user` : cette clause ne s'applique qu'aux tables créées ensuite **par le rôle qui exécute cette instruction elle-même** (le superutilisateur du script d'initialisation), jamais à celles créées plus tard par `app_user`, le rôle qui exécute réellement les migrations Laravel. Résultat, confirmé dans les logs du service PowerSync : une boucle indéfinie de `permission denied for table rooms` toutes les ~20-30 secondes, sans qu'aucune réplication n'ait jamais pu progresser — **corrigé** (Chantier 5, 23 août 2026) : `ALTER DEFAULT PRIVILEGES FOR ROLE app_user IN SCHEMA public GRANT SELECT ON TABLES TO powersync`, appliqué au script et à la base de dev déjà initialisée. Un défaut connexe, distinct : `NEXT_PUBLIC_POWERSYNC_URL` n'existait dans aucun fichier `.env.local*` — le navigateur retombait sur un repli en dur (`http://localhost:8080`) qui ne correspond à aucun port publié par `docker-compose.local.yml` (le port réellement exposé est `LOCAL_POWERSYNC_PORT=8082`) — corrigé dans le même lot | ~~Critique~~ — corrigé |
| **O-É1** | Les modules de classe C — check-in, point de vente, caisse, folio — ne fonctionnent pas hors-ligne de bout en bout. Le schéma de synchronisation couvre pourtant onze tables | **Élevée** |
| **O-É2** | Aucune notion de **fenêtre de travail dimensionnée** ni de péremption des données de référence. Rien ne signale à l'utilisateur que ses données sont périmées | **Élevée** |
| **O-É3** | Aucune notion de **classe de risque** : la résolution de conflit est traitée uniformément par « le dernier qui écrit gagne », y compris là où l'argent est en jeu | **Critique** |
| **O-É4** | Aucun mécanisme de **revalidation métier à la remontée** pour les opérations de classe B. Une réservation prise hors-ligne serait acceptée sans vérification de disponibilité | **Élevée** |
| **O-É5** | L'authentification hors-ligne n'est pas traitée : un terminal déconnecté ne peut pas faire prendre son poste à un utilisateur | **Élevée** |
| **O-É6** | La capture de documents hors-ligne n'est pas traitée | **Moyenne** |
| **O-É7** | Les notifications déclenchées hors-ligne ne sont pas traitées : l'horodatage de l'événement d'origine risque d'être perdu | **Moyenne** |
| **O-É8** | La documentation existante contenait une **erreur de recopie** : trois modules y étaient notés « non disponible en ligne » au lieu de « non disponible hors-ligne » | **Documentaire** — corrigé |

---

## 10. Zones ouvertes

### Q1 — Un établissement peut-il restreindre le hors-ligne ?

Un hôtel urbain très bien connecté pourrait vouloir désactiver le mode hors-ligne pour réduire la surface de risque — notamment sur les opérations de classe B. Est-ce un paramétrage d'établissement, ou le hors-ligne est-il toujours actif là où il est prévu ?

### Q2 — Que voit un client dont la réservation hors-ligne est rejetée ?

La revalidation peut rejeter une réservation prise pendant une coupure, plusieurs heures après. Le client est déjà dans l'hôtel. Le processus de relogement — proposition automatique, escalade au chef de réception, geste commercial — est un **sujet produit**, pas technique. À traiter dans la fiche M9.

### Q3 — Combien de temps conserve-t-on une file d'attente non remontée ?

La règle O1 dit « indéfiniment ». En pratique, un terminal perdu ou définitivement hors service conserve des écritures qui ne remonteront jamais. Faut-il une alerte au bout de N jours sans synchronisation d'un terminal connu ? *Ma recommandation : une alerte à l'établissement dès 48 h sans synchronisation d'un terminal actif, sans jamais purger sa file.*

### Q4 — Le mode hors-ligne du point de vente couvre-t-il l'impression ?

Un ticket de caisse imprimé localement pendant une coupure porte-t-il un numéro définitif, ou un numéro provisoire régularisé à la synchronisation ? La règle de non-trou dans la numérotation des documents comptables (specs V1 M6) rend la question sérieuse. À trancher dans les fiches M19 et M30.

---

## Documents liés

- [Niveau Établissement](../01-metier/niveau-etablissement/README.md) · [processus P6](../01-metier/niveau-etablissement/processus.md)
- [Principes directeurs](../00-vision/principes-directeurs.md) — P6, P7
- [Journal des décisions](../00-vision/journal-decisions.md) — D-025
