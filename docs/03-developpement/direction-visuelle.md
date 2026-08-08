# Direction visuelle

> **Statut** : ✅ **Direction arrêtée** — [D-041](../00-vision/journal-decisions.md#d-041--direction-visuelle-arrêtée)
> **Méthode** : skill officiel `frontend-design` (Anthropic, Apache 2.0), installé dans `.claude/skills/frontend-design/`
> **Prérequis** : [ui-ux.md](ui-ux.md)

---

## 1. Le constat qui déclenche cette reprise

Le skill officiel `frontend-design` nomme **trois apparences vers lesquelles la conception assistée converge par défaut**, et qu'il faut reconnaître pour les éviter :

1. Fond crème chaud proche de `#F4F1EA`, serif à fort contraste, accent terracotta
2. Fond quasi noir avec un unique accent vert acide ou vermillon
3. Mise en page type journal, filets d'un pixel, aucun arrondi, colonnes denses

> **La palette actuelle du produit est le défaut n° 1.** Fond ivoire `#faf8f5`, accents or. Ce n'est pas un jugement de goût : c'est la description exacte de ce que le skill identifie comme le résultat par défaut, produit indépendamment du sujet.

Ce n'est pas laid. C'est **générique** — et sur un produit dont l'ambition est d'être exceptionnel, c'est le vrai problème.

---

## 2. Ancrer dans le sujet — ce que ce produit est réellement

La règle première du skill : la direction vient du **monde du sujet**, pas d'un catalogue de tendances.

Le monde de ce produit n'est pas celui du marketing hôtelier. C'est celui des **gens qui font tourner l'hôtel** :

| Artefact réel du métier | Ce qu'il nous apprend |
|---|---|
| **Le tableau des chambres** au mur de la réception | La couleur y est **information pure**. Chaque teinte veut dire un état, rien d'autre |
| **La main courante** — registre à l'encre | Chronologique, immuable, dense. On y écrit, on n'y décore pas |
| **Le folio** — la note qui s'allonge | Des lignes, des chiffres alignés, un total qui doit tomber juste |
| **Les porte-clés numérotés** | Le **numéro** est l'identité. Il se lit d'un coup d'œil, de loin, sans ambiguïté |
| **Le tableau de service** affiché en office | Lecture debout, en passant, en trois secondes |

Ce que ces cinq objets ont en commun : **ce sont des instruments de lecture rapide où la couleur et le chiffre portent l'information**. Aucun n'est décoré. Chaque marque signifie quelque chose.

---

## 3. La thèse

> **L'interface est un instrument, pas une vitrine. Sa beauté vient de la précision, pas de l'ornement.**

Deux partis pris en découlent. Ils sont radicaux, entièrement fonctionnels, et ce sont eux qui rendront le produit reconnaissable.

### Parti pris 1 — La couleur saturée est réservée à l'information d'état

**Tout le reste de l'interface est neutre.** Pas de bouton coloré décoratif, pas d'en-tête aux couleurs d'une marque, pas d'accent de fantaisie.

**Pourquoi ce n'est pas un caprice esthétique** : ce produit affiche simultanément huit statuts de chambre, trois niveaux de gravité d'alerte et quatre états de synchronisation. **Si le décor est coloré, les statuts cessent de se lire.** La contrainte est fonctionnelle avant d'être stylistique — et c'est ce qui la rend défendable.

**Ce que ça produit** : une interface presque monochrome, où **la seule couleur présente est celle qui dit quelque chose**. C'est rare, c'est immédiatement reconnaissable, et personne dans ce secteur ne le fait.

### Parti pris 2 — Les chiffres ont leur propre voix

**Tout chiffre porteur de sens s'affiche dans une famille à chasse fixe** : montants, numéros de chambre, heures, références, taux, quantités, numéros de facture.

**Pourquoi** :

| Bénéfice | Concrètement |
|---|---|
| **Alignement vertical parfait** | Une colonne de montants se lit et se contrôle d'un coup d'œil |
| **Aucune confusion possible** | `0` et `O`, `1` et `l` sur une référence ou un numéro de chambre |
| **Un montant devient un objet visuel** | On le repère avant de le lire |
| **Cohérence de l'écran au ticket imprimé** | Le ticket est déjà à chasse fixe |

**C'est le risque esthétique assumé** de cette direction. Il est justifiable à cent pour cent par l'usage — dans un produit où les chiffres sont la substance même, les traiter typographiquement comme des citoyens de première classe est une décision de fond, pas un effet.

---

## 4. Le système de jetons

### 4.1 Couleur — la base neutre

On quitte l'ivoire chaud, qui est le défaut identifié. On adopte un **neutre très légèrement froid** : plus net, meilleur contraste, moins « papier de luxe ».

| Rôle | Clair | Sombre | Usage |
|---|---|---|---|
| **Encre** | `#12161A` | `#F2F4F6` | Texte principal, boutons primaires |
| **Encre atténuée** | `#4A535C` | `#A8B2BC` | Texte secondaire, libellés |
| **Encre faible** | `#79838D` | `#6E7880` | Texte tertiaire, mentions |
| **Papier** | `#FCFCFD` | `#0D1114` | Fond de page |
| **Papier surélevé** | `#FFFFFF` | `#161B20` | Cartes, panneaux |
| **Papier enfoncé** | `#F4F6F8` | `#0A0D10` | Zones de saisie, en-têtes de tableau |
| **Trait** | `#DDE2E7` | `#242B31` | Séparateurs, contours |
| **Trait marqué** | `#B9C1C9` | `#39424A` | Contours actifs, focus |

**Le bouton primaire est de l'encre pleine.** Pas de couleur de marque. C'est cohérent avec le parti pris 1, et c'est ce qui rend un statut coloré immédiatement visible sur un écran.

### 4.2 Couleur — les statuts

**Fixés sémantiquement. Jamais réutilisés ailleurs.** Un vert dans cette interface veut dire « libre et propre », et rien d'autre.

| Statut de chambre | Clair | Sombre |
|---|---|---|
| Libre et propre | `#1B7F4C` | `#3DBB79` |
| Libre et inspectée | `#0F6B57` | `#2FA88C` |
| Libre et sale | `#B26B00` | `#E09A2B` |
| En cours de nettoyage | `#6B4FBF` | `#9E86E8` |
| Occupée et propre | `#1D5FA8` | `#4E9BE0` |
| Occupée et sale | `#8E3A5C` | `#D0759A` |
| Bloquée | `#5B5F66` | `#8B939B` |
| Hors service / hors d'usage | `#A32B2B` | `#E06666` |

| Signal | Clair | Sombre | Usage |
|---|---|---|---|
| Attention | `#B26B00` | `#E09A2B` | Données périmées, seuil approché |
| Danger | `#A32B2B` | `#E06666` | Alerte bloquante, échec de remontée |
| Confirmation | `#1B7F4C` | `#3DBB79` | Opération réussie, synchronisé |

**Règle** — [U24](ui-ux.md#9-accessibilité--le-minimum-non-négociable) reste absolue : l'information n'est **jamais** portée par la seule couleur. Chaque statut porte aussi un **libellé** et une **forme distinctive**. Le tableau des chambres doit rester lisible en noir et blanc.

### 4.3 Typographie

**Trois rôles, deux familles.**

| Rôle | Famille | Emploi |
|---|---|---|
| **Titre** | La famille d'interface, graisse marquée, interlettrage resserré | Titres de page et de section |
| **Texte** | La famille d'interface | Tout le corps, les libellés, la navigation |
| **Chiffre** | **La famille à chasse fixe** | Tous les chiffres porteurs de sens, sans exception |

**Appariement retenu : A — IBM Plex Sans + IBM Plex Mono** ([D-041](../00-vision/journal-decisions.md#d-041--direction-visuelle-arrêtée)). L'alternative est conservée ci-dessous pour mémoire du raisonnement.

| | ✅ **A — Instrument** *(retenu)* | **B — Registre** *(écarté)* |
|---|---|---|
| Interface | **IBM Plex Sans** | **Geist Sans** |
| Chiffres | **IBM Plex Mono** | **Geist Mono** |
| Caractère | Dessinée pour un univers d'ingénierie. Détails affirmés — la jambe du `a`, le `g`, le `1`. Chaleureuse malgré sa rigueur | Plus contemporaine, plus neutre, très nette en petit corps. Moins de personnalité, plus de discrétion |
| Risque | Reconnaissable — certains la reconnaîtront | Plus proche du neutre par défaut |
| Licence | Ouverte | Ouverte |

**Raison du choix** : le produit est un instrument d'exploitation ; une famille dessinée pour l'ingénierie porte la thèse plutôt que de la subir. Et sa cohérence sans/mono vient d'une seule fonderie, ce qui compte quand les deux cohabitent sur chaque écran.

### 4.4 Échelle typographique

Deux échelles, comme le veut [U16bis](ui-ux.md#6-deux-échelles-et-chacune-adaptative). **Mêmes jetons, valeurs différentes.**

| Rôle | Bureau | Terminal | Écart |
|---|---|---|---|
| Titre de page | 28 / 34 | 34 / 40 | Terminal plus grand |
| Titre de section | 20 / 28 | 24 / 32 | |
| Texte | 14 / 22 | **17 / 26** | **+21 %** — lisibilité debout |
| Libellé | 13 / 18 | 15 / 22 | |
| Mention | 12 / 16 | 14 / 20 | |
| **Chiffre courant** | 14 / 22 | 17 / 26 | Chasse fixe |
| **Chiffre saillant** — montant, numéro de chambre | 20 / 26 | 28 / 34 | Chasse fixe, graisse marquée |

### 4.5 Espacement et cibles

Base de 4 points. Ce qui change entre surfaces, c'est **la densité**, pas l'unité.

| | Bureau | Terminal |
|---|---|---|
| Espacement de base | 8 | 12 |
| Marge interne de carte | 16 | 20 |
| Interligne de liste | 8 | 16 |
| **Cible d'interaction** | 32 min | **48 min**, 56 pour l'action principale |
| Écart entre cibles | 8 | **12 min** — éviter la pression accidentelle |

### 4.6 Formes et profondeur

| Jeton | Valeur | Raison |
|---|---|---|
| Rayon — contrôles | 6 | Assez pour être doux, assez peu pour rester net |
| Rayon — cartes | 10 | |
| Rayon — panneaux | 14 | |
| Élévation | **Trait avant ombre** | Un instrument se lit par ses traits. L'ombre est réservée à ce qui flotte réellement — dialogue, panneau latéral |

### 4.7 Mouvement

**Presque aucun.** C'est un choix, et il est aligné avec l'avertissement du skill : l'animation superflue est ce qui fait qu'une interface *sent* la génération automatique.

| Autorisé | Durée | Pourquoi |
|---|---|---|
| Changement d'état sur le tableau des chambres | 180 ms | **Pour que l'œil voie le changement** — fonctionnel |
| Apparition d'un panneau ou d'un dialogue | 160 ms | Orientation spatiale |
| Retour tactile sur pression | 80 ms | Confirmation d'action |
| Indicateur de synchronisation en cours | continu, discret | Signale une activité réelle |

**Interdit** : apparitions au défilement, animations décoratives d'entrée, transitions de page élaborées, effets de survol ornementaux. Et la préférence système de mouvement réduit est toujours respectée.

---

## 5. L'élément signature

> **Le tableau des chambres.**

C'est l'objet emblématique de l'exploitation hôtelière, et ce doit être l'écran par lequel on reconnaît ce produit. Il concentre les deux partis pris : **la couleur y est purement informative**, et **les numéros de chambre y sont à chasse fixe, saillants**.

Il mérite un traitement soigné à un degré qu'aucun autre écran ne demande : lisible d'un mètre cinquante, dense sans être serré, hiérarchisé par l'état et non par le décor, et **adaptatif** — de la grille murale sur grand écran à la liste par étage sur téléphone, sans jamais perdre la lecture d'état.

**Toute la sobriété du reste de l'interface existe pour que cet écran-là porte.** C'est la règle de retenue du skill : dépenser sa hardiesse à un seul endroit.

---

## 6. Deuxième passe — la critique

Le skill impose de critiquer sa propre proposition avant de coder. Honnêtement :

| Critique | Réponse |
|---|---|
| **Un neutre froid avec un accent d'encre, n'est-ce pas le défaut n° 3 — le style journal ?** | Le défaut n° 3 est caractérisé par les filets d'un pixel, l'absence d'arrondi et les colonnes denses de journal. Ici : des rayons assumés, des cartes, une densité pilotée par l'usage, et **huit couleurs de statut** — un journal n'en a aucune. Ce n'est pas la même famille |
| **Le monospace pour les chiffres, n'est-ce pas un tic de développeur ?** | Ce serait un tic s'il était appliqué au texte. Appliqué aux **seuls chiffres**, dans un produit où l'on aligne des montants et où l'on lit des numéros de chambre toute la journée, c'est une décision fonctionnelle. Le ticket de caisse le fait déjà |
| **Une interface presque monochrome n'est-elle pas triste ?** | C'est le risque réel. Il est compensé par le fait que **les écrans d'exploitation sont massivement colorés** — le tableau des chambres, les alertes, les statuts. La sobriété est celle du décor, pas celle du contenu |
| **La palette actuelle est-elle vraiment à jeter ?** | **Non.** Les jetons d'espacement, l'échelle typographique et les vingt primitives restent valides. Ce qui change est la **palette** et l'**ajout d'une famille à chasse fixe**. C'est une reprise de direction, pas une reconstruction |
| **Est-ce que ça tient en mode sombre ?** | Les valeurs sombres sont fournies. Le parti pris 1 y est même plus fort : sur fond sombre, une couleur de statut ressort davantage |

---

## 7. Ce que cela change concrètement

| Élément | Décision |
|---|---|
| Palette ivoire et or | **Remplacée** par la base neutre froide |
| Jetons d'espacement | **Conservés**, complétés par l'échelle terminal |
| Vingt primitives existantes | **Conservées**, retouchées sur couleur et échelle |
| Familles typographiques | **Ajout d'une famille à chasse fixe** pour les chiffres |
| Échelle typographique | **Dédoublée** — bureau et terminal |
| Cibles d'interaction | **Dédoublées** — 32 et 48 minimum |
| Couleurs de statut | **Créées** — elles n'existaient pas comme système |
| Mouvement | **Restreint** à quatre usages fonctionnels |
| Tableau des chambres | **Élevé au rang d'élément signature** |

---

## 8. Arbitrages — tranchés

| # | Question | Décision |
|---|---|---|
| **1** | Appariement typographique | ✅ **A — IBM Plex Sans + IBM Plex Mono** |
| **2** | Couleur réservée à l'information d'état | ✅ **Retenu.** Aucune couleur de marque. Le bouton primaire est de l'encre pleine |
| **3** | Chasse fixe systématique pour les chiffres | ✅ **Retenu.** Le risque assumé de cette direction |
| **4** | Déclenchement du mode sombre | ✅ **Bascule manuelle** sur terminal |
| **5** | Variante de contraste renforcé pour l'extérieur | ⏳ **Ouvert** — non décidable sur dossier, à évaluer une fois un terminal utilisé en plein soleil |

Détail et raisonnement : [D-041](../00-vision/journal-decisions.md#d-041--direction-visuelle-arrêtée).

---

## Documents liés

- [Cadrage UI/UX](ui-ux.md) — surfaces, états obligatoires, adaptativité
- [Structure cible](structure-cible.md) — ce qui est partagé entre surfaces
- Skill `frontend-design` — `.claude/skills/frontend-design/` (Anthropic, Apache 2.0)
