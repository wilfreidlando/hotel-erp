# Cadrage UI/UX

> **Statut** : lot 19 — soumis à validation
> **Dernière mise à jour** : 8 août 2026
> **Fonde** : [P5](../00-vision/principes-directeurs.md#p5--trois-portails-trois-périmètres-cloisonnés), [P6](../00-vision/principes-directeurs.md#p6--un-hôtel-ne-ferme-jamais), [P14](../00-vision/principes-directeurs.md#p14--la-séparation-des-trois-niveaux-est-structurelle-pas-seulement-conceptuelle)
> **Prérequis** : [separation-des-portails](../02-architecture/separation-des-portails.md), [offline](../02-architecture/offline-powersync.md)

---

## 1. Le principe fondateur

> **Quatre surfaces distinctes, chacune pleinement adaptative.**

Deux idées qui ne s'opposent pas, et qu'il faut tenir ensemble :

**Les surfaces sont distinctes.** Le terminal de réception n'est pas une version étroite du back-office : usages différents, publics différents, contraintes physiques différentes. C'est l'erreur que commet le code actuel.

**Chaque surface est adaptative.** On ne sait pas sur quel matériel travailleront les clients — une tablette de 7 ou de 13 pouces, un poste de caisse, un ordinateur portable de 13 pouces ou un écran de 27. **Aucune surface n'est figée à une largeur.**

| Surface | Plage d'appareils réellement attendue |
|---|---|
| **Portail éditeur** | Ordinateur portable → grand écran. Tablette en consultation |
| **Portail groupe** | Ordinateur portable → grand écran. **Tablette en mobilité, cas réel** — un dirigeant consulte ses chiffres en déplacement |
| **Back-office établissement** | Ordinateur portable → grand écran. Tablette pour les usages de direction |
| **Terminal** | **Téléphone → tablette → poste de caisse**. La plage la plus large et la plus incertaine |

**Règle U0** — Aucune surface n'impose de largeur minimale au-delà de laquelle elle cesse de fonctionner. Une surface trop étroite **réorganise** son contenu ; elle ne le tronque pas et ne le rend pas inaccessible.

**Ce qui distingue les surfaces n'est donc pas la taille d'écran, c'est le contexte d'usage** — et c'est lui qui détermine la densité, l'échelle et la hiérarchie, à taille d'écran égale. Un poste de caisse de 15 pouces reste un terminal : cibles tactiles généreuses, une action dominante. Un ordinateur portable de 13 pouces reste un back-office : densité élevée, navigation profonde.

| Surface | Qui | Où, dans quelles conditions |
|---|---|---|
| **Portail éditeur** | Équipe plateforme | Bureau, écran large, session longue, forte densité d'information |
| **Portail groupe** | Siège d'un client | Bureau, lecture et comparaison, peu d'écrans, forte exigence de rigueur des chiffres |
| **Back-office établissement** | Direction, comptabilité, revenue management | Bureau, configuration et pilotage, sessions longues |
| **Terminal** | Réception, étages, restauration, technique | **Debout, en mouvement, souvent à une main, parfois avec des gants, en pleine lumière ou en pénombre, et sans réseau** |

Les trois premières se ressemblent. **La quatrième n'a rien à voir**, et c'est elle qui porte l'exploitation.

---

## 2. Ce que le terminal impose et que le bureau n'impose pas

Ces exigences ne sont pas des préférences esthétiques. Chacune vient d'une contrainte physique du terrain.

| # | Exigence | Contrainte d'origine |
|---|---|---|
| **U1** | **Cibles tactiles généreuses** — jamais dimensionnées pour un curseur | Doigt, parfois ganté, appareil tenu à une main |
| **U2** | **Une action principale par écran**, visuellement dominante | On ne lit pas un écran quand un client attend au comptoir |
| **U3** | **Contraste élevé et typographie large** | Hall en plein soleil, couloir mal éclairé, écran de mauvaise qualité |
| **U4** | **Zones d'action en bas d'écran** | Sur un appareil tenu à une main, le haut est hors d'atteinte du pouce |
| **U5** | **Aucune saisie longue** — sélection, incrément, choix guidé | On ne tape pas un paragraphe debout |
| **U6** | **Confirmation explicite avant toute action destructrice ou financière** | Une pression accidentelle sur un écran tactile est fréquente |
| **U7** | **Aucun écran vide, jamais** — hors-ligne, le terminal montre ce qu'il sait | [P6](../00-vision/principes-directeurs.md#p6--un-hôtel-ne-ferme-jamais) |
| **U8** | **L'état de synchronisation est visible en permanence** | [O18](../02-architecture/offline-powersync.md#82-les-quatre-exigences-du-contrat) — voir §3 |
| **U9** | **Retour immédiat à chaque action**, sans attente réseau | L'écriture est locale d'abord |
| **U10** | **Reprise instantanée** après verrouillage ou changement d'utilisateur | Un terminal de réception change de mains à chaque relève |

**U8 mérite d'être isolé** : c'est une exigence d'interface qui **protège une exigence métier**. Sans elle, une panne de remontée des données reste invisible pendant des jours — c'est exactement ce qui s'est produit ([D-038](../00-vision/journal-decisions.md#d-038--aucune-écriture-locale-sans-circuit-de-remontée-prouvé)).

---

## 3. L'indicateur de synchronisation — spécification

Le seul composant que **tous** les écrans de terminal doivent porter, sans exception.

### Ce qu'il affiche en permanence

| Élément | Pourquoi |
|---|---|
| **État de connexion** — en ligne, hors-ligne, en cours de synchronisation | L'utilisateur doit savoir dans quel mode il travaille |
| **Nombre d'opérations en attente** | Un compteur qui monte sans redescendre est le signal d'alerte |
| **Heure de la dernière synchronisation réussie** | C'est elle qui révèle une panne silencieuse |

### Les quatre états visuels

| État | Signal | Message implicite |
|---|---|---|
| **Synchronisé** | Discret, neutre | Tout va bien, ne me regarde pas |
| **Hors-ligne, dans la fenêtre** | Visible mais calme | Tu travailles hors réseau, c'est normal, rien n'est perdu |
| **Hors-ligne au-delà de 48 h** | Avertissement | Tes données de référence sont périmées ([O4](../02-architecture/offline-powersync.md#ce-qui-se-passe-au-delà)) |
| **Échec de remontée** | Alerte, persistante, non masquable | Quelque chose ne remonte pas. Préviens ton responsable |

**Règle U11** — L'état d'échec de remontée n'est **jamais** masquable par l'utilisateur, et il est aussi remonté à l'exploitant ([O17](../02-architecture/offline-powersync.md#82-les-quatre-exigences-du-contrat)).

**Règle U12** — Le détail des opérations en attente est **consultable** : quoi, depuis quand. Un compteur sans détail ne permet pas de diagnostiquer.

---

## 4. Les états obligatoires de tout écran

Un écran n'est pas terminé tant que ces six états ne sont pas traités. C'est la source la plus fréquente d'écrans à moitié faits.

| # | État | Ce qu'il doit montrer |
|---|---|---|
| **1** | **Chargement** | Une structure, pas un vide. L'utilisateur voit ce qui arrive |
| **2** | **Vide** | Pourquoi c'est vide, et **quelle est l'action suivante** |
| **3** | **Erreur** | Ce qui s'est passé, en langage métier, et ce qu'on peut faire |
| **4** | **Hors-ligne** | Ce qui reste possible, ce qui ne l'est pas, **et pourquoi** |
| **5** | **Droit refusé** | Que l'action existe mais n'est pas permise — jamais un écran blanc ni une erreur technique |
| **6** | **Données périmées** | Que l'information affichée date, et de quand |

**Règle U13** — Un état vide n'affiche jamais seulement « aucun résultat ». Il dit **pourquoi** et **quoi faire ensuite**.

**Règle U14** — Une erreur métier s'affiche en **langage métier**. « Cette chambre est occupée » et non « contrainte violée ». Les codes stables ([C23](../02-architecture/conventions.md#7-erreurs)) sont pour les journaux, pas pour l'écran.

---

## 5. Ce qui est partagé entre surfaces, ce qui ne l'est pas

Application directe des trois critères de partage ([S1, S2, S3](../02-architecture/separation-des-portails.md#4-ce-qui-est-partageable--délibérément)).

### Partagé — le socle visuel

| Élément | Pourquoi c'est légitimement commun |
|---|---|
| **Jetons de design** — couleurs, espacements, typographie, rayons, ombres | Même concept, aucune connaissance de niveau, aucune décision d'autorisation |
| **Primitives** — bouton, champ, carte, badge, tableau, onglets, panneau | Idem |
| **Formats** — dates, montants, devises, langues | Idem |
| **Iconographie** | Idem |

### Non partagé — ce qui doit rester distinct

| Élément | Pourquoi |
|---|---|
| **Enveloppe et navigation** | Quatre publics, quatre logiques. Une navigation conditionnelle échoue à S2 |
| **Densité et échelle** | Le terminal et le bureau ont des besoins opposés — voir §6 |
| **Composants métier** | Une liste d'établissements côté éditeur, côté groupe et côté multi-sites n'ont ni le même périmètre, ni les mêmes colonnes, ni les mêmes actions |
| **Tableaux de bord** | Trois besoins différents sous une ressemblance visuelle |

**Règle U15** — Un composant partagé ne connaît **jamais** le niveau qui l'utilise. Aucun paramètre « surface », aucune condition sur le rôle. S'il en a besoin, il ne doit pas être partagé.

---

## 6. Deux échelles, et chacune adaptative

C'est la traduction concrète du §1. Les jetons de design sont communs ; **leur échelle d'application dépend du contexte d'usage, pas de la taille d'écran**.

**Règle U16bis** — L'échelle est déterminée par la **surface**, pas par la largeur. Un terminal sur grand écran garde ses cibles tactiles et son action dominante. Un back-office sur tablette garde sa densité.

**Règle U16ter** — À l'intérieur d'une surface, la mise en page **s'adapte en continu** : réorganisation des colonnes, repli de la navigation, empilement des blocs. Aucune rupture brutale, aucun contenu perdu, aucun défilement horizontal de page.

| | Surfaces de bureau | Terminal |
|---|---|---|
| **Densité** | Élevée — on veut voir beaucoup | Faible — on veut voir vite |
| **Taille de texte de base** | Compacte | **Nettement plus grande** |
| **Cibles d'interaction** | Dimensionnées pour un curseur | **Dimensionnées pour un doigt ganté** |
| **Espacement** | Serré | **Aéré** |
| **Actions par écran** | Plusieurs, hiérarchisées | **Une principale, dominante** |
| **Navigation** | Latérale persistante, profonde | **Plate, peu de niveaux, retour toujours accessible** |
| **Tableaux** | Nombreuses colonnes | **Cartes empilées, jamais de défilement horizontal** |

**Règle U16** — Le terminal n'affiche **jamais** un tableau à défilement horizontal. Une ligne de tableau devient une carte — **à toute largeur**, y compris sur un poste de caisse large.

**Règle U16quater** — Sur les surfaces de bureau, un tableau trop large **priorise ses colonnes** : les colonnes essentielles restent, les secondaires se replient dans un détail. Il ne déborde jamais la page.

---

## 7. Langue, montants, formats

Conséquences directes du marché cible ([D-027](../00-vision/journal-decisions.md#d-027--premier-marché--le-cameroun)).

| # | Règle | Fondement |
|---|---|---|
| **U17** | **Le bilinguisme français / anglais est une exigence de conformité**, pas une option. Aucune chaîne de texte n'est écrite en dur dans un écran | D-027 |
| **U18** | Les montants s'affichent avec **le nombre de décimales de la devise**. En franc CFA : **aucune décimale** | [C16](../02-architecture/conventions.md#5-conventions-de-données) |
| **U19** | Un **total à payer** affiche l'arrondi et, quand il existe, **la ligne d'arrondi explicite** | [D-032](../00-vision/journal-decisions.md#d-032--arrondi-monétaire-au-multiple-de-25-en-franc-cfa) |
| **U20** | Un montant consolidé multi-devises affiche **la devise, le taux et sa date** | [M40-5](../01-metier/modules/M40-business-intelligence.md#traçabilité) |
| **U21** | Un indicateur consolidé affiche **sa date d'arrêté et son périmètre** — établissements inclus et exclus | [M40-4](../01-metier/modules/M40-business-intelligence.md#traçabilité) |
| **U22** | Les dates et heures s'affichent dans le **fuseau de l'établissement**, jamais celui du navigateur | Un groupe multi-pays lit des heures d'exploitation, pas les siennes |

**U21 est une exigence d'interface qui protège une règle métier** : un chiffre groupe sans périmètre ni date d'arrêté n'est pas un indicateur, c'est une source de désaccord.

---

## 8. Composants métier attendus

Ceux qui reviennent partout et méritent d'exister une seule fois — **par surface**, pas globalement.

| Composant | Surfaces | Particularité |
|---|---|---|
| **Sélecteur d'établissement** | Groupe, back-office, terminal | Change le **contexte de travail**. Doit être explicite et jamais ambigu ([A18](../02-architecture/permissions.md#9-consultation-inter-établissements)) |
| **Indicateur de synchronisation** | **Terminal uniquement** | Voir §3 |
| **Badge de statut de chambre** | Back-office, terminal | Code couleur stable et identique partout |
| **Carte de séjour** | Terminal | Client, chambre, dates, alertes — l'objet central de la réception |
| **Ligne de folio** | Back-office, terminal | Source, montant, taxe, état de règlement |
| **Alerte bloquante** | Terminal, back-office | Liste noire, garantie manquante, dépassement de seuil — visuellement distincte d'un avertissement |
| **Demande de validation** | Toutes | Une action en attente d'un supérieur ([M4-16](../01-metier/modules/M04-administration-securite.md#seuils-de-validation)) |
| **Traçabilité d'un chiffre** | Groupe | Ouvrir un indicateur consolidé jusqu'à l'établissement ([P3](../00-vision/principes-directeurs.md#p3--toute-donnée-consolidée-est-traçable-jusquà-son-établissement)) |
| **Bandeau d'accès support** | Back-office, terminal | Signale au client qu'un intervenant plateforme accède à ses données ([D-012](../00-vision/journal-decisions.md#d-012--paramètres-de-laccès-support-de-léditeur)) |

**Le bandeau d'accès support est une exigence de conformité** : sans lui, la condition « visible du client » de D-012 n'est pas satisfaite.

---

## 9. Accessibilité — le minimum non négociable

| # | Exigence | Pourquoi ici, concrètement |
|---|---|---|
| **U23** | **Contraste suffisant** sur tous les textes et toutes les cibles | Écrans bon marché, plein soleil, pénombre |
| **U24** | **L'information n'est jamais portée par la seule couleur** | Un statut de chambre doit être lisible en noir et blanc |
| **U25** | **Navigation au clavier complète** sur les surfaces de bureau | Saisie rapide en réception et en comptabilité |
| **U26** | **Cibles d'interaction suffisamment grandes** sur terminal | U1 |
| **U27** | **Textes redimensionnables** sans casse de mise en page | Personnels de tous âges |

---

## 10. Ce qui est interdit

| # | Interdit | Fondement |
|---|---|---|
| **U28** | Un écran qui **change de comportement selon le niveau** de son utilisateur | [X1](../02-architecture/separation-des-portails.md#5-les-cinq-interdits) |
| **U29** | Un écran atteignable depuis **deux enveloppes** de niveau différentes | X3 |
| **U30** | Une **règle métier implémentée dans l'interface** | [C7](../02-architecture/conventions.md#4-où-vit-une-règle-métier) |
| **U31** | Un **écran vide ou en erreur** parce que le réseau est tombé | U7, [P6](../00-vision/principes-directeurs.md#p6--un-hôtel-ne-ferme-jamais) |
| **U32** | Une **chaîne de texte écrite en dur** dans un écran | U17 |
| **U33** | Un **montant formaté en dur** avec deux décimales | U18 |
| **U34** | Une **action destructrice ou financière sans confirmation** sur terminal | U6 |
| **U35** | Un **tableau à défilement horizontal** sur terminal | U16 |
| **U36** | Masquer l'**état d'échec de synchronisation** | U11 |

---

## 11. Écarts avec l'existant

Constatés le 8 août 2026.

| # | Écart | Gravité |
|---|---|---|
| **U-É1** | **Une seule échelle d'interface.** Le terminal est traité comme une version étroite du back-office : mêmes densités, mêmes cibles, mêmes tableaux | **Élevée** |
| **U-É1bis** | L'adaptativité n'est pas systématique : plusieurs écrans supposent une largeur de bureau et se dégradent mal en dessous | **Élevée** |
| **U-É2** | **Aucun indicateur de synchronisation.** L'état de la file d'attente est invisible — c'est ce qui a rendu la rupture du circuit de remontée indétectable | **Élevée** |
| **U-É3** | Une seule enveloppe de niveau existe réellement — celle de l'éditeur. Le groupe n'a **aucune** enveloppe, et son unique écran est greffé dans le back-office établissement | **Bloquante** |
| **U-É4** | Les **états obligatoires** ne sont pas systématiquement traités : plusieurs écrans n'ont ni état vide utile, ni état hors-ligne, ni état de droit refusé | **Moyenne** |
| **U-É5** | Le bilinguisme existe en amorce — deux fichiers de traduction — mais **de nombreuses chaînes restent en dur** | **Élevée** |
| **U-É6** | Les montants sont formatés avec **deux décimales**, incompatible avec le franc CFA | **Élevée** |
| **U-É7** | Aucun **bandeau d'accès support**, donc la condition « visible du client » de D-012 n'est pas satisfaite | **Moyenne** |
| **U-É8** | Aucun composant de **traçabilité d'un chiffre consolidé** | **Moyenne** |

**Ce qui est conforme et réutilisable** : un socle de jetons cohérent — palette, espacements, typographie — et une vingtaine de primitives correctes : bouton, champ, carte, badge, tableau, onglets, panneau, état vide, squelette de chargement, notification. **La base est saine ; c'est son application à quatre surfaces distinctes qui manque.**

---

## 12. Zones ouvertes

**Q1 — La palette actuelle convient-elle aux quatre surfaces ?** Elle est ivoire et or, d'inspiration hôtellerie haut de gamme. Élégante sur un poste de direction, **discutable sur un terminal en plein soleil**, où le contraste prime sur l'élégance. *Ma recommandation : conserver la palette pour les surfaces de bureau, et dériver une variante à fort contraste pour le terminal — mêmes jetons, valeurs adaptées.*

**Q2 — Mode sombre sur terminal ?** Un écran clair en pleine nuit dans un couloir est agressif ; un écran sombre en plein soleil est illisible. *Ma recommandation : bascule manuelle sur terminal, pas de détection automatique* — l'utilisateur connaît ses conditions mieux que le capteur.

**Q3 — Quelle langue par défaut ?** Le français domine, mais le pays est bilingue et une partie de la clientèle est anglophone. *Ma recommandation : langue de l'établissement par défaut, préférence par utilisateur, et documents client dans la langue du client.*

**Q4 — Faut-il un mode « une main » explicite ?** Sur mobile en housekeeping, l'appareil est tenu d'une main et l'autre travaille. *Ma recommandation : concevoir toutes les actions du terminal atteignables au pouce par défaut, plutôt que d'ajouter un mode.* Un mode optionnel n'est jamais activé.

---

## Documents liés

- [Séparation des portails](../02-architecture/separation-des-portails.md) · [Hors-ligne](../02-architecture/offline-powersync.md)
- [Conventions](../02-architecture/conventions.md) · [Principes directeurs](../00-vision/principes-directeurs.md)
- [Structure des interfaces](structure-interfaces.md) · [Définition de terminé](definition-of-done.md)
