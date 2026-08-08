# Principes directeurs — non négociables

> **Statut** : socle validé — lot 1
> **Dernière mise à jour** : 8 août 2026
> **Portée** : toute décision métier, d'architecture ou de code, dans toutes les sessions de travail futures

---

## Comment lire ce document

Ces treize principes priment sur toute autre considération : sur le confort d'implémentation, sur le code existant, sur une habitude d'équipe, et sur l'interprétation qu'un assistant IA pourrait faire d'une demande ambiguë.

**Un principe ne se contourne pas, il se change** — et le changer exige un arbitrage explicite du porteur produit, tracé dans le [journal des décisions](journal-decisions.md).

Chaque principe est formulé avec **ce qu'il interdit concrètement**, parce que c'est là que les dérives se produisent : personne ne viole un principe en le contredisant frontalement, on le viole en croyant faire une exception raisonnable.

---

## P1 — L'établissement est le tenant

L'unité d'isolation des données du SaaS est l'**établissement**, et elle seule. Toute donnée d'exploitation appartient à un établissement identifié, sans exception.

**Ce que cela interdit :**
- Créer une table de données métier sans propriétaire établissement identifiable.
- Traiter le groupe comme unité d'isolation, même « pour simplifier ».
- Considérer qu'un utilisateur rattaché à un groupe accède par défaut aux données de ses établissements.

**Comment on vérifie :** toute donnée d'exploitation répond à la question « quel établissement en est propriétaire ? » par un identifiant unique, jamais par « le groupe » ni par « plusieurs ».

**Source :** arbitrage du porteur produit, aligné avec `specs/03-technique-volume-3.md` §5.1.

---

## P2 — Le groupe fédère, il ne possède pas

Le groupe est un **niveau de regroupement au-dessus des établissements**. Il ne porte aucune donnée d'exploitation propre. Ce qu'il affiche est toujours une **consolidation ou une lecture transverse** de données appartenant à ses établissements.

Un client mono-établissement est modélisé comme un groupe avec un seul établissement. **Il n'existe aucun cas particulier.**

**Ce que cela interdit :**
- Stocker une réservation, une facture, une chambre, un folio ou une consommation au niveau groupe.
- Créer un « établissement virtuel siège » pour y ranger des données transverses.
- Répondre à un besoin transverse en dupliquant une donnée d'établissement au niveau groupe.

**Nuance importante — les données propres au groupe existent :** contrats-cadres, référentiel RH groupe, souscription, paramètres de consolidation. Ce ne sont pas des **données d'exploitation hôtelière** : elles ne décrivent ni un séjour, ni une chambre, ni un client, ni une transaction. La frontière est détaillée dans [`docs/02-architecture/multi-tenant.md`](../02-architecture/multi-tenant.md).

**Comment on vérifie :** pour toute donnée affichée au niveau groupe, on doit pouvoir nommer l'établissement d'origine de chaque valeur — ou démontrer qu'il ne s'agit pas d'une donnée d'exploitation.

---

## P3 — Toute donnée consolidée est traçable jusqu'à son établissement

Un indicateur, un total ou une ligne affichés au niveau groupe doivent toujours pouvoir être **détaillés jusqu'à l'établissement d'origine**.

**Ce que cela interdit :**
- Un chiffre consolidé sans possibilité de descendre au détail.
- Un agrégat pré-calculé qui perd la dimension établissement.
- Un comparatif inter-établissements dont on ne peut pas ouvrir une colonne.

**Comment on vérifie :** tout écran de consolidation groupe permet d'atteindre, en partant d'un chiffre, la liste des établissements qui le composent.

**Source :** `specs/01-fonctionnel-volume-1.md` §Module 40, règle de gestion (confirmé).

---

## P4 — Un droit à un niveau n'en accorde jamais un autre

Les autorisations ne sont **pas transitives**. Un rôle au niveau groupe n'accorde aucun droit opérationnel dans un établissement. Un rôle dans un établissement n'accorde aucun droit dans un autre établissement du même groupe. Un rôle plateforme n'accorde aucun droit d'exploitation.

**Ce que cela interdit :**
- « Le responsable de groupe est forcément admin de ses hôtels. » Non.
- « Le directeur d'un hôtel du groupe peut consulter les autres. » Non, sauf droit explicite.
- Hériter des permissions par cascade descendante dans la hiérarchie.

**Comment on vérifie :** pour tout accès accordé, on doit pouvoir citer le rattachement explicite qui le fonde. « Il est responsable du groupe » n'est jamais une justification suffisante pour accéder à une donnée d'exploitation.

**Cas particulier tranché :** un utilisateur peut légitimement cumuler un rôle groupe et un rôle établissement. Ce sont alors **deux rattachements distincts**, accordés séparément, révocables séparément.

---

## P5 — Trois portails, trois périmètres cloisonnés

Chaque niveau dispose de son portail. Un portail n'affiche jamais les objets d'un autre niveau « pour rendre service ».

| Portail | Ne doit jamais afficher |
|---|---|
| Super Admin (éditeur) | Les données d'exploitation d'un établissement, hors accès support encadré (voir ci-dessous) |
| Groupe | Les écrans d'exploitation quotidienne d'un établissement (planning ménage, room rack, prise de commande) |
| Établissement | Les données d'un autre établissement, même du même groupe |

**Accès support de l'éditeur — le seul cas d'exception, strictement encadré :**
1. il est **motivé** par une demande de support identifiée ;
2. il est **limité dans le temps** ;
3. il est **tracé** dans le journal d'audit ;
4. il est **visible du client**, qui sait qu'un intervenant plateforme a accédé à ses données.

Hors de ce cadre, l'éditeur ne voit que des compteurs agrégés et de la donnée de souscription.

**Ce que cela interdit :** un accès permanent, silencieux ou illimité de l'éditeur aux données d'exploitation — même tracé.

---

## P6 — Un hôtel ne ferme jamais

Les modules déclarés hors-ligne restent **pleinement opérationnels sans réseau**, avec synchronisation automatique au retour de la connexion. Pour ces modules, le mode hors-ligne est le mode nominal, pas un mode dégradé.

**Ce que cela interdit :**
- Un écran de terminal qui affiche un état vide ou une erreur quand le réseau tombe.
- Une action opérationnelle qui attend une réponse serveur pour se confirmer à l'écran.
- Déclarer un module « offline » sans avoir arbitré sa stratégie de conflit.

**Ce que cela n'autorise pas :** rendre un module hors-ligne parce que « ça peut servir ». **Aucun module n'est hors-ligne par défaut** : chaque cas est justifié métier et arbitré individuellement dans [`docs/02-architecture/offline-powersync.md`](../02-architecture/offline-powersync.md).

---

## P7 — L'argent est sacré

Toute opération financière — paiement, encaissement, imputation sur folio, facture, avoir — est **idempotente**, **jamais écrasée** et **jamais dupliquée**, y compris après une coupure réseau et une nouvelle tentative.

**Ce que cela interdit :**
- Résoudre un conflit sur une donnée financière par « le dernier qui écrit gagne ».
- Recalculer un solde en écrasant une valeur plutôt qu'en rejouant les mouvements.
- Supprimer une facture. On émet un avoir qui référence la facture d'origine.
- Un trou ou un doublon dans une numérotation de document comptable.

**Comment on vérifie :** rejouer deux fois la même opération financière produit exactement le même état final qu'une seule exécution.

---

## P8 — Rien ne disparaît

Les données client et financières ne sont **jamais supprimées physiquement**. Toute action sensible est journalisée de façon **append-only** : le journal d'audit ne se modifie pas et ne s'efface pas.

**Ce que cela interdit :**
- Une suppression définitive d'une fiche client, d'une réservation, d'une facture, d'un mouvement de caisse.
- Corriger une écriture passée en la modifiant : on ajoute une écriture de correction.
- Modifier une entrée de main courante après coup : on ajoute une nouvelle entrée.

**Seule exception :** l'**anonymisation** au titre du droit à l'oubli (RGPD), qui neutralise les champs identifiants tout en conservant les agrégats financiers non identifiants nécessaires à la comptabilité. L'anonymisation est elle-même tracée.

---

## P9 — La personnalisation est de la donnée, jamais du code

Une seule version du produit sert tous les clients. Les différences entre établissements — politiques, taxes, numérotation, modèles de documents, workflows de validation, seuils, langues, charte graphique — sont du **paramétrage en base**.

**Ce que cela interdit :**
- Une branche, un fork ou un déploiement spécifique par client.
- Une condition dans le code portant sur l'identité d'un établissement, d'un groupe ou d'une marque.
- Coder en dur une règle qui varie d'un hôtel à l'autre (heure de check-in, taux de taxe, délai d'annulation, seuil de validation).

**Corollaire d'ordonnancement :** un module de gestion ne se construit pas avant le module socle qui porte sa configuration. Construire l'inverse conduit systématiquement à coder en dur ce qui devait être configurable, puis à tout recâbler.

---

## P10 — L'API avant l'écran

Toute capacité métier est exposée par une interface de programmation **avant** d'avoir une interface graphique. Aucune règle métier ne vit dans une interface.

**Ce que cela interdit :**
- Une règle de gestion implémentée uniquement côté interface (validation, calcul, contrôle d'autorisation).
- Un écran qui accède directement à la base sans passer par le contrat exposé.
- Deux implémentations divergentes d'une même règle, une par canal.

**Comment on vérifie :** toute règle de gestion documentée dans une fiche module est vérifiable sans ouvrir d'interface graphique.

---

## P11 — L'IA propose, l'humain décide

Aucune recommandation produite par l'intelligence artificielle n'est appliquée sans validation humaine. Toute recommandation est accompagnée d'une **explication compréhensible par un utilisateur non technique**.

**Ce que cela interdit :**
- Un ajustement tarifaire automatique appliqué sans validation.
- Un avantage financier (surclassement, geste commercial, remise) déclenché automatiquement au-delà des limites paramétrées.
- Une recommandation présentée sans ses facteurs justificatifs.

---

## P12 — Une règle métier a une source déclarée

Toute règle documentée indique d'où elle vient : **confirmée par les specs**, **déduite du code existant** (donc à valider), ou **tranchée par arbitrage** (avec renvoi au journal des décisions).

**Ce que cela interdit :**
- Introduire une règle métier sans source, par déduction personnelle ou par analogie avec un autre produit.
- Recopier un comportement du code existant comme s'il s'agissait d'une règle métier validée. **Le code actuel a été produit sans gouvernance claire et ne fait jamais autorité sur le métier.**
- Trancher seul une ambiguïté métier. On la signale, on propose des options argumentées, le porteur produit arbitre.

---

## P13 — Le vocabulaire est figé

Un concept porte **un seul nom**, dans la documentation, dans les échanges et dans le code. Le [glossaire](../04-glossaire.md) fait autorité.

**Ce que cela interdit :**
- Employer « tenant », « client », « hôtel », « propriété » ou « site » comme synonymes flottants d'établissement.
- Employer « groupe », « chaîne », « siège » ou « marque » de façon interchangeable.
- Introduire un terme nouveau sans l'ajouter au glossaire.

**Numérotation des modules :** la numérotation M1 → M42 est **définitive**. Un module conserve son numéro même renommé, fusionné ou reporté. Aucune renumérotation n'est autorisée.

---

## P14 — La séparation des trois niveaux est structurelle, pas seulement conceptuelle

Les trois niveaux ne sont pas seulement cloisonnés dans les écrans : ils constituent **trois parties distinctes du système**. Ce qu'ils partagent est partagé **délibérément**, jamais par commodité.

**Ce que cela interdit :**
- Un écran ou un service qui change de comportement selon le niveau de l'utilisateur qui l'appelle.
- Un mécanisme transversal qui contourne le cloisonnement « pour un cas particulier ».
- Greffer une fonctionnalité d'un niveau dans la partie d'un autre parce que c'est plus rapide.

**Pourquoi ce principe existe :** une règle de cloisonnement qui ne s'appuie sur aucune frontière structurelle finit toujours par être contournée « juste cette fois ». La frontière doit être un fait, pas une intention.

**Coût assumé :** une part de duplication apparente entre les trois parties. Elle est acceptée : la fusion de deux niveaux dans un même composant est précisément le mécanisme par lequel le cloisonnement se perd.

Détail dans [`docs/02-architecture/separation-des-portails.md`](../02-architecture/separation-des-portails.md).

---

## Documents liés

- [Vision produit](vision-produit.md) — d'où découlent ces principes
- [Journal des décisions](journal-decisions.md) — l'historique des arbitrages
- [Glossaire](../04-glossaire.md) — le vocabulaire figé par P13
