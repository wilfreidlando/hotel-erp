---
paths:
  - "hotel-erp-web/**"
---

# Règles — interfaces

Référence complète : `docs/03-developpement/ui-ux.md` et `docs/03-developpement/structure-cible.md`.

## Quatre surfaces, pas une application responsive

Éditeur · Groupe · Back-office établissement · **Terminal**.

**Le terminal n'est pas une version étroite du back-office.** C'est une surface distincte : usage debout, une main, gants possibles, lumière variable, **et sans réseau**.

- Un écran appartient à **une seule** surface
- **Aucune surface ne dépend d'une autre.** Toutes dépendent du socle ; le socle ne dépend de rien
- Le socle partagé ne connaît **aucun niveau** et ne prend **aucune décision d'autorisation**
- Un écran ne **change jamais de comportement** selon le niveau de son utilisateur

## Les six états obligatoires

Un écran n'est pas terminé tant qu'ils ne sont pas traités :

**chargement · vide · erreur · hors-ligne · droit refusé · données périmées**

- L'état vide dit **pourquoi** et **quelle est l'action suivante** — jamais « aucun résultat »
- Une erreur métier s'affiche en **langage métier** : « Cette chambre est occupée », pas « contrainte violée »
- **Jamais d'écran vide** parce que le réseau est tombé

## Terminal — exigences propres

- Cibles tactiles **dimensionnées pour un doigt ganté**
- **Une action principale** par écran, dominante, atteignable au pouce
- Actions en **bas d'écran**
- **Aucun tableau à défilement horizontal** — des cartes empilées
- **Confirmation** avant toute action destructrice ou financière
- Retour **immédiat** à chaque action, sans attente réseau
- **Indicateur de synchronisation présent sur tous les écrans** : état, opérations en attente, heure de la dernière réussite. L'état d'échec n'est **jamais masquable**

## Langue, montants, dates

- **Aucune chaîne de texte en dur.** Français et anglais sont tous deux exigés
- **Aucun montant formaté en dur** avec deux décimales — les décimales viennent de la devise
- Un total à payer affiche l'arrondi et, quand elle existe, la **ligne d'arrondi**
- Un chiffre consolidé affiche **période, périmètre et devise**
- Les dates s'affichent dans le **fuseau de l'établissement**

## Accès aux données

- Un écran consomme **toujours la même interface**, sans savoir s'il est en ligne ou hors-ligne
- Le choix de la réalisation se fait **une fois au niveau de la surface**, jamais dans un écran

## Jamais

- Une **règle métier** dans un écran
- Un écran atteignable depuis **deux enveloppes** de niveau différentes
- Masquer un **échec de synchronisation**
