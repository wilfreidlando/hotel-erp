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

## Ce qui reste vrai, ce qui a été écarté

Bilan établi au terme de la reconstruction documentaire (8 août 2026), après confrontation des trois volumes au code et aux arbitrages du porteur produit.

### Ce qui reste intégralement valide

- **La cartographie des 42 modules** et leur numérotation — reprise telle quelle
- **La très grande majorité des règles de gestion métier** du Volume 1 — elles constituent le socle des 42 fiches, marquées *« Specs, confirmé »*
- **Les principes d'architecture** du Volume 3 : isolation par établissement, écritures idempotentes, journal append-only, événements métier, contrôleurs fins
- **La matrice hors-ligne** du Volume 1 §2.3 — étendue de 13 à 42 modules, jamais contredite
- **Les écrans et parcours** du Volume 2 — repris dans les fiches modules

### Ce qui a été corrigé

| Élément des specs | Correction | Décision |
|---|---|---|
| Hiérarchie à 7 niveaux avec la **Marque** comme niveau d'autorité | **3 niveaux d'autorité** ; la marque devient un attribut de regroupement du groupe | [D-006](../docs/00-vision/journal-decisions.md#d-006--trois-niveaux-dautorité--la-marque-est-un-attribut-du-groupe) |
| Abonnement « par groupe **/** établissement » | Rattaché au **groupe**, avec quota d'établissements | [D-007](../docs/00-vision/journal-decisions.md#d-007--la-souscription-est-rattachée-au-groupe-et-porte-un-quota-détablissements) |
| Fiche client `establishment_id` « **ou groupe** » | **Possédée par l'établissement**, annuaire de correspondance au groupe | [D-009](../docs/00-vision/journal-decisions.md#d-009--guest-360--la-fiche-client-appartient-à-létablissement-le-groupe-tient-un-annuaire-de-correspondance) |
| Onboarding : l'éditeur crée le groupe, l'établissement, les rôles et les intégrations | Le **propriétaire crée**, sur invitation après accord commercial | [D-024](../docs/00-vision/journal-decisions.md#d-024--lentrée-se-fait-sur-invitation-après-accord-commercial) |
| Statuts de chambre à plat, dont « Réservée » | Modèle à deux dimensions — occupation × propreté. « Réservée » n'est pas un statut de chambre | [M2](../docs/01-metier/modules/M02-chambres.md#modèle-de-statut-retenu) |
| Empreinte bancaire supposée disponible partout | **Elle ne l'est pas** sur le marché cible. Dépôt, pré-paiement et caution sont des alternatives de plein exercice | [D-026](../docs/00-vision/journal-decisions.md#d-026--marché-cible-africain--le-paiement-se-limite-à-poser-labstraction-sans-connecteur) |
| Montants décimaux partout | Le **nombre de décimales est une propriété de la devise**. Le franc CFA n'a pas de sous-unité | [D-027](../docs/00-vision/journal-decisions.md#d-027--premier-marché--le-cameroun) |

### Ce qui a été écarté du périmètre

Toujours **documenté**, jamais effacé — un module écarté est un module dont on connaît la place.

| Élément | Statut | Décision |
|---|---|---|
| Self-service client, check-in en ligne, clé mobile, assistant conversationnel | Le **client ne se connecte pas au système** | [D-029](../docs/00-vision/journal-decisions.md#d-029--le-client-hébergé-ne-se-connecte-pas-au-système) |
| Booking Engine (M11), Marketing automation (M38) | Implémentation **différée** | [D-028](../docs/00-vision/journal-decisions.md#d-028--le-booking-engine-m11-est-documenté-mais-son-implémentation-est-différée), [D-037](../docs/00-vision/journal-decisions.md#d-037--périmètre-des-modules-transverses--trois-réductions-deux-reports-une-priorité) |
| RSE (M37), Intelligence artificielle (M42) | **Hors périmètre** | D-037 |
| RH (M35), Sécurité physique (M36) | Périmètre **réduit** à ce dont l'exploitation dépend | D-037 |
| Comptabilité complète — états légaux, liasse, immobilisations, budgets | Le produit **alimente** la comptabilité, il ne la tient pas | [D-036](../docs/00-vision/journal-decisions.md#d-036--la-comptabilité-alimente-un-logiciel-externe-elle-ne-tient-pas-les-livres) |
| Connecteurs d'agences de vente en ligne | **Contournables** sur le marché cible. Modèle de canaux flexible, aucun connecteur engagé | [D-030](../docs/00-vision/journal-decisions.md#d-030--la-distribution-est-un-modèle-de-canaux-flexible--aucun-canal-nest-structurant) |

### Ce que les specs ne couvraient pas et qui a été ajouté

- L'**authentification hors-ligne** — un réceptionniste doit pouvoir prendre son poste pendant une coupure
- La **capture de documents hors-ligne** — une pièce d'identité scannée au check-in
- Les **notifications déclenchées hors-ligne**, horodatées à l'événement d'origine
- Les **trois classes de risque** déterminant la stratégie de conflit
- Le **mandat de mise en service** et l'**accès support encadré**
- L'**annuaire de correspondance** client et ses règles d'appariement

## Modification de ce dossier

Ces documents sont **historiques**. On ne les corrige pas pour les faire coïncider avec la cible actuelle : ce serait effacer la trace de l'évolution du produit. Toute divergence constatée se documente dans `docs/`, pas ici.
