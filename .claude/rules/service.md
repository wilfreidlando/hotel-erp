---
paths:
  - "hotel-erp-api/**"
---

# Règles — service applicatif

Référence complète : `docs/02-architecture/conventions.md` et `docs/03-developpement/structure-cible.md`.

## Où vit une règle métier

Dans une **unité à responsabilité unique, testable sans interface et sans réseau**.

Un point d'entrée **valide, délègue, restitue**. Il ne décide pas. Si un point d'entrée dépasse quelques dizaines de lignes, une règle métier s'y est glissée.

> Contre-exemple présent dans le code : la logique de check-in et de check-out vit dans un point d'entrée de plus de 300 lignes. Aucune de ses règles n'est vérifiable isolément.

## Isolation — non négociable

- Toute donnée d'exploitation porte son **établissement propriétaire**
- L'isolation est appliquée à **deux niveaux indépendants** : couche applicative et stockage
- Un test doit prouver qu'un **accès croisé échoue**
- Aucun mécanisme transversal ne neutralise le cloisonnement — y compris pour l'éditeur

## Données

- **Un solde ne s'écrit jamais.** On écrit un fait, on calcule le solde
- Décimales et arrondi sont des **propriétés de la devise**, jamais des constantes. Le franc CFA n'a pas de sous-unité, l'arrondi est au multiple de 25 sur le total à payer
- Données client et financières : **jamais de suppression physique**
- Données personnelles sensibles : **chiffrées**, consultation **journalisée**
- Identifiants **générables côté terminal**, sans collision possible

## Argent

- Toute opération financière porte une **clé d'idempotence**
- **Jamais de résolution de conflit par écrasement**
- Un document émis est **immuable** — la correction passe par un avoir
- Numérotation **sans trou ni doublon**, y compris hors-ligne

## Hors-ligne

- Chaque domaine autorisé à écrire hors-ligne possède son **point de remontée**
- **Aucune écriture locale ne s'ouvre avant que la remontée existe et soit prouvée**
- La remontée est ordonnée, transactionnelle, idempotente, traçable
- Les opérations de classe B sont **revalidées** à l'arrivée, avec rejet possible

## Événements et erreurs

- Toute action métier significative **émet un événement**, horodaté au **fait** et non au traitement
- Un module émetteur **ne connaît pas ses consommateurs**
- Tout traitement lourd est **asynchrone** — jamais dans une remontée de synchronisation
- Les erreurs portent un **code stable**, nommé par le cas métier et non par la cause technique

## Organisation

- Le code s'organise **par domaine métier**, aligné sur les modules M1 → M42
- Un domaine sans fiche module correspondante est une anomalie
