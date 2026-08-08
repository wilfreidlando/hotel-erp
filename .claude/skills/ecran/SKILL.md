---
name: ecran
description: Créer ou reprendre un écran conforme au cadrage UI/UX — choisir la bonne surface, traiter les six états obligatoires, respecter l'échelle du terminal. À utiliser dès qu'une tâche touche une interface, un composant visuel ou un parcours utilisateur.
argument-hint: [module ou écran concerné]
---

# Créer ou reprendre un écran

Écran concerné : **$1**

## 1. Choisir la surface — la première décision, et la plus structurante

Quatre surfaces, quatre publics, quatre contextes physiques :

| Surface | Contexte réel |
|---|---|
| **Éditeur** | Bureau, forte densité, sessions longues |
| **Groupe** | Bureau, lecture et comparaison, exigence de rigueur des chiffres |
| **Back-office établissement** | Bureau, configuration et pilotage |
| **Terminal** | **Debout, une main, gants possibles, lumière variable, sans réseau** |

**Règles** :
- Un écran appartient à **une seule** surface
- Le terminal n'est **pas** une version étroite du back-office
- Si l'écran semble servir deux surfaces, ce sont **deux écrans** qui se ressemblent
- Un écran ne **change jamais de comportement** selon le niveau de son utilisateur

## 2. Traiter les six états — obligatoire

Un écran n'est pas terminé tant qu'ils ne sont pas tous traités.

| État | Ce qu'il doit montrer |
|---|---|
| **Chargement** | Une structure, pas un vide |
| **Vide** | **Pourquoi** c'est vide, et **quelle action suivante** — jamais « aucun résultat » |
| **Erreur** | Ce qui s'est passé, en **langage métier**, et ce qu'on peut faire |
| **Hors-ligne** | Ce qui reste possible, ce qui ne l'est pas, **et pourquoi** |
| **Droit refusé** | Que l'action existe mais n'est pas permise — jamais un écran blanc |
| **Données périmées** | Que l'information date, et **de quand** |

## 3. Si l'écran est sur terminal

| # | Exigence |
|---|---|
| 1 | Cibles tactiles **dimensionnées pour un doigt ganté** |
| 2 | **Une action principale**, dominante, atteignable au pouce |
| 3 | Actions en **bas d'écran** |
| 4 | **Aucun tableau à défilement horizontal** — des cartes empilées |
| 5 | **Confirmation** avant toute action destructrice ou financière |
| 6 | Retour **immédiat**, sans attente réseau |
| 7 | **Indicateur de synchronisation** : état, opérations en attente, dernière réussite. Échec **non masquable** |
| 8 | **Jamais d'écran vide** parce que le réseau est tombé |

## 4. Langue, montants, dates

- **Aucune chaîne de texte en dur** — français et anglais sont tous deux exigés
- **Aucun montant formaté en dur** avec deux décimales : elles viennent de la **devise**. Le franc CFA n'en a pas
- Un **total à payer** affiche l'arrondi et, quand elle existe, la **ligne d'arrondi**
- Un **chiffre consolidé** affiche période, périmètre et devise
- Les dates s'affichent dans le **fuseau de l'établissement**

## 5. Le vocabulaire — l'interface ne parle que le métier

**Aucun élément technique visible.** Le jargon **hôtelier** est encouragé — c'est celui des utilisateurs. Celui du **développeur** est banni.

Quatre familles : le **vocabulaire** vient du glossaire métier · les **identifiants** sont des références métier, jamais techniques · les **erreurs** disent le cas métier et l'action possible · les **états du système** disent la **conséquence pour l'utilisateur**, jamais le mécanisme.

Exemples : « Vos saisies ne sont pas encore transmises » et non « échec de synchronisation » · « Cette chambre est occupée » et non « contrainte violée » · « Réservation R-2026-000412 » et non un identifiant technique.

Table complète : `docs/03-developpement/ui-ux.md` §8.

## 6. Partager ou non un composant

Un composant n'entre dans le socle partagé que s'il satisfait **les trois** critères :

1. Il représente **le même concept** dans toutes les surfaces
2. Il ne **connaît aucun niveau** — aucune condition, aucun paramètre de surface
3. Il ne prend **aucune décision d'autorisation**

Échouent typiquement : un tableau de bord « qui s'adapte », une liste d'établissements, une enveloppe de navigation paramétrée.

## 7. Vérifier avant de conclure

`docs/03-developpement/definition-of-done.md`, section 6. Puis :

- **Si le réseau tombe pendant que l'utilisateur est sur cet écran, que voit-il ?**
- **Un utilisateur d'un autre niveau peut-il l'atteindre ?**
- **Une règle métier s'est-elle glissée dans cet écran ?**
- **Un mot technique est-il visible quelque part ?** Identifiant, code d'erreur, terme du métier du développeur

## 8. Adaptativité — ne jamais figer

Une surface n'est **pas** figée à une largeur. On ne sait pas sur quel matériel travaillera le client : téléphone, tablette 7 ou 13 pouces, poste de caisse, portable 13 pouces, écran 27.

- Ce qui distingue les surfaces est le **contexte d'usage**, pas la taille d'écran
- Un poste de caisse large reste un **terminal** : cibles tactiles, action dominante
- Une surface étroite **réorganise** son contenu ; elle ne le tronque jamais
- Sur bureau, un tableau trop large **priorise ses colonnes** ; il ne déborde pas la page

## Références

- `docs/03-developpement/ui-ux.md` — surfaces, états, adaptativité, accessibilité
- `docs/03-developpement/direction-visuelle.md` — palette, typographie, échelles, mouvement
- Skill `frontend-design` — méthode de direction visuelle. **L'invoquer avant de concevoir un écran nouveau**, pas pour reprendre un écran existant conforme à la direction
