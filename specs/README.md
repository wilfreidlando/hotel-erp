# `specs/` — Cahiers des charges d'origine

## Ce que contient ce dossier

Les trois cahiers des charges qui ont guidé la construction initiale du produit, transcrits en markdown pour être lisibles, citables et comparables ligne à ligne.

| Fichier | Contenu | Date d'origine |
|---|---|---|
| [01-fonctionnel-volume-1.md](01-fonctionnel-volume-1.md) | Vision produit, cartographie des 42 modules, règles de gestion métier par module | 12 juillet 2026 |
| [02-ecrans-parcours-volume-2.md](02-ecrans-parcours-volume-2.md) | Écrans attendus, parcours utilisateurs par module, parcours transverses par acteur | 12 juillet 2026 |
| [03-technique-volume-3.md](03-technique-volume-3.md) | Architecture, stack, modèle de données, offline-first/PowerSync, plan de mise en œuvre | 12 juillet 2026 |
| `_origine/*.docx` | Les fichiers Word originaux, **figés**, conservés comme pièces de référence | — |

## Statut : source d'intention, pas source de vérité

**Ces documents décrivent l'intention métier de départ. Ils ne décrivent ni le code actuel, ni la cible arbitrée.**

La référence obligatoire pour tout développement est le dossier [`docs/`](../docs/), qui a été reconstruit à partir de ces specs, du code existant et des arbitrages du porteur du produit. En cas de contradiction entre `specs/` et `docs/` :

> **`docs/` fait foi. `specs/` explique d'où vient la règle.**

Chaque règle documentée dans `docs/` indique sa provenance : confirmée par les specs, déduite du code, ou tranchée par arbitrage.

## Fidélité de la transcription

- La transcription est **fidèle au contenu** : aucun paragraphe n'a été ajouté, supprimé ou reformulé.
- Les tableaux Word sont convertis en tableaux markdown.
- Les blocs de code du Volume 3 (SQL, YAML de sync rules, JavaScript, arborescences) sont reproduits **en texte simple**, sans balisage de bloc de code : la mise en forme d'origine ne permettait pas de délimiter leur fin de façon fiable.
- La numérotation des sections d'origine est conservée.

## Incohérences internes connues des specs

Signalées ici pour qu'elles ne soient pas prises pour des erreurs de transcription :

| # | Incohérence | Traitement retenu |
|---|---|---|
| 1 | Le Volume 1 annonce « 38 modules » (§1.4), en cartographie 42 (§3) ; le Volume 3 en cite 41 (§9.2) | Le référentiel retenu est **42 modules**, numérotés M1 → M42 |
| 2 | Volume 3 §6.4 : la table `guests` porte `establishment_id` « **ou groupe** » — la spec technique n'a pas tranché | Arbitré dans [`docs/02-architecture/multi-tenant.md`](../docs/02-architecture/multi-tenant.md) |
| 3 | Volume 1 §Module 7 : abonnement « par groupe **/** établissement » — ambigu | Arbitré : abonnement au niveau **Groupe** (voir [journal des décisions](../docs/00-vision/journal-decisions.md)) |
| 4 | La hiérarchie de référence des specs compte 7 niveaux (Super Admin > Groupe > Marque > Établissement > Département > Utilisateur > Terminal) | Réduite à **3 niveaux d'autorité** ; voir [journal des décisions](../docs/00-vision/journal-decisions.md) |

## Modification de ce dossier

Ces documents sont **historiques**. On ne les corrige pas pour les faire coïncider avec la cible actuelle : ce serait effacer la trace de l'évolution du produit. Toute divergence constatée se documente dans `docs/`, pas ici.
