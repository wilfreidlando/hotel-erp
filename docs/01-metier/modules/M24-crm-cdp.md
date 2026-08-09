# M24 — CRM hôtelier & Customer Data Platform

> **Statut** : lot 13 — soumis à validation
> **Le cœur différenciant du produit** (`specs/01-fonctionnel-volume-1.md` §9)
> **Prérequis** : [multi-tenant](../../02-architecture/multi-tenant.md), [D-009](../../00-vision/journal-decisions.md#d-009--guest-360--la-fiche-client-appartient-à-létablissement-le-groupe-tient-un-annuaire-de-correspondance)

---

## Objectif

> Reconnaître un client, se souvenir de lui, et anticiper ce qu'il attend — **sans jamais qu'un établissement voie les clients d'un autre sans y être explicitement autorisé**.

## Niveaux concernés

| Niveau | Ce que le module y fait |
|---|---|
| **Établissement** | **Possède** les fiches clients : identité, historique, préférences, comportement, statuts |
| **Groupe** | Tient l'**annuaire de correspondance** — quelles fiches désignent la même personne. **Aucune donnée client** |
| Super Admin | Rien. Une fiche client n'est jamais accessible depuis le portail éditeur, hors accès support encadré |

---

## Règles métier

### Propriété et périmètre

| # | Règle | Source |
|---|---|---|
| **M24-1** | **Chaque établissement possède sa propre fiche client.** Une même personne séjournant dans trois hôtels du groupe a trois fiches | Tranché — [D-009](../../00-vision/journal-decisions.md#d-009--guest-360--la-fiche-client-appartient-à-létablissement-le-groupe-tient-un-annuaire-de-correspondance) |
| **M24-2** | Le groupe tient un **annuaire de correspondance** déclarant que plusieurs fiches désignent la même personne. Il ne contient **aucune donnée client** | Tranché — D-009 |
| **M24-3** | Un appariement **n'accorde aucun droit** : savoir qu'une fiche existe ailleurs ne donne pas le droit de la lire | Tranché — D-009 |
| **M24-4** | Aucun appariement ne franchit la frontière d'un groupe | Tranché — D-009 |
| **M24-5** | La vue **Guest 360°** est construite **à la demande** par lecture des fiches appariées. Elle n'est jamais un enregistrement stocké | Tranché — D-009 |
| **M24-6** | Une même personne physique n'a qu'**une seule fiche active par établissement** — dédoublonnage local | Specs V1 M24, confirmé |

### Appariement

| # | Règle | Source |
|---|---|---|
| **M24-7** | Le système **propose** un appariement, un **humain le valide**. Aucun appariement silencieux | Tranché — [D-035](../../00-vision/journal-decisions.md#d-035--lappariement-de-fiches-client-est-proposé-automatiquement-validé-humainement) |
| **M24-8** | Critères par ordre de force : pièce d'identité · adresse électronique · téléphone · combinaison nom, prénom, date de naissance. Un critère fort suffit ; les faibles se combinent | Tranché — D-035 |
| **M24-9** | Toute validation d'appariement est **tracée** : auteur, date, critère retenu | Tranché — D-035 |
| **M24-10** | La **dé-fusion** est toujours possible et tracée | Tranché — D-035 |

### Contenu de la fiche

| # | Règle | Source |
|---|---|---|
| **M24-11** | La fiche porte identité, nationalité, langues parlées, profession, société et contacts | Specs V1 M24, confirmé |
| **M24-12** | Elle porte l'historique complet des séjours, dépenses, chambres occupées, incidents, avis et paiements | Specs V1 M24, confirmé |
| **M24-13** | Les données personnelles sensibles — pièce d'identité, coordonnées bancaires — sont **chiffrées** | Specs V3 §12.2, confirmé |
| **M24-14** | Toute consultation d'une donnée sensible est **journalisée** | Tranché — [M4-20](M04-administration-securite.md#traçabilité) |

### Comportement et segmentation

| # | Règle | Source |
|---|---|---|
| **M24-15** | Le profil comportemental — fréquence, saisonnalité, dépense moyenne, catégorie habituelle — est **recalculé périodiquement** | Specs V1 M24, confirmé |
| **M24-16** | La segmentation est **dynamique**, sur critères combinés de comportement, valeur et fidélité | Specs V1 M24, confirmé |
| **M24-17** | Un **score de propension** — revenir, dépenser davantage — est une **aide à la décision** | Specs V1 M24, confirmé |
| **M24-18** | Un score ou un segment **n'engage jamais automatiquement une dépense** — remise, surclassement — sans validation d'un utilisateur habilité | Specs V1 M24, confirmé |

### Liste noire

| # | Règle | Source |
|---|---|---|
| **M24-19** | Le statut liste noire porte un **motif obligatoire**, une date et un auteur | Specs V1 M24, confirmé |
| **M24-20** | Il est **bloquant dans l'établissement d'origine** : alerte à la réservation et au check-in, levée par validation managériale tracée | Tranché — [D-033](../../00-vision/journal-decisions.md#d-033--la-liste-noire-est-établissement--le-groupe-reçoit-une-alerte-informative) |
| **M24-21** | Dans les **autres établissements du groupe**, il produit une alerte **informative et non bloquante**, accompagnée du motif, de la date et de l'auteur | Tranché — D-033 |
| **M24-22** | Il ne franchit **jamais** la frontière d'un groupe | Tranché — D-033 |
| **M24-23** | Il ne peut être posé ou levé que par un profil disposant du droit correspondant, et reste tracé | Specs V1 M24, confirmé |

### Conformité

| # | Règle | Source |
|---|---|---|
| **M24-24** | Le consentement du client au traitement et à la communication marketing est enregistré et daté | Specs V1 M4, confirmé |
| **M24-25** | Une demande de droit à l'oubli est exécutée localement, puis **transmise comme demande à traiter** aux établissements appariés — jamais exécutée automatiquement chez eux | Tranché — [D-035](../../00-vision/journal-decisions.md#d-035--lappariement-de-fiches-client-est-proposé-automatiquement-validé-humainement) |
| **M24-26** | Chaque établissement vérifie ses propres obligations de conservation avant d'anonymiser | Tranché — D-035, [M4-26](M04-administration-securite.md#protection-des-données-personnelles) |
| **M24-27** | **Le client n'accède pas à ses données par une interface.** Il exerce ses droits auprès de l'établissement | Tranché — [D-029](../../00-vision/journal-decisions.md#d-029--le-client-hébergé-ne-se-connecte-pas-au-système) |

---

## Données manipulées

| Entité | Rôle | Famille |
|---|---|---|
| **Fiche client** | Identité et contacts, **possédée par un établissement** | A |
| **Profil d'établissement** | Comportement et valeur du client dans cet établissement | A |
| **Préférence** | Élément mémorisé — voir [M25](M25-preferences-client.md) | A |
| **Statut liste noire** | Signalement avec motif, date, auteur | A |
| **Consentement** | Accord daté au traitement et au marketing | A |
| **Segment** | Regroupement dynamique de clients | A |
| **Score de propension** | Estimation, aide à la décision | A |
| **Correspondance** | Déclaration que deux fiches désignent la même personne | **B** |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M24 → M9 | Réservations | Vérification liste noire à la création |
| M24 → M14 | Check-in/out | Alerte liste noire · préférences restituées |
| M24 ↔ M25 | Préférences | Préférences rattachées à la fiche |
| M24 ↔ M26 | Fidélité | Niveau et solde de points |
| M24 ← M30 | Facturation | Historique de dépenses |
| M24 ← M27, M28 | Réputation, Réclamations | Avis et incidents historisés |
| M24 → M38 | Marketing | Segments et scores |
| M24 ↔ M4 | Sécurité | Anonymisation, export, journalisation des accès sensibles |
| M24 ↔ Groupe | — | Annuaire de correspondance |

---

## Comportement hors-ligne

**Lecture hors-ligne. Écriture strictement en ligne.**

| Fonction | Mode | Pourquoi |
|---|---|---|
| Reconnaître le client attendu, voir ses préférences et son niveau | **Hors-ligne** | Le check-in doit personnaliser l'accueil même sans réseau |
| Voir l'alerte liste noire | **Hors-ligne** | C'est une alerte de sécurité, elle ne peut pas dépendre du réseau |
| Créer une fiche minimale au comptoir | **Hors-ligne** | Un walk-in pendant une coupure doit pouvoir être enregistré |
| Fusionner, dé-fusionner, apparier | **En ligne** | Un appariement hors-ligne serait ingérable et dangereux |
| Modifier une fiche existante | **En ligne** | Évite les conflits sur une donnée nominative |
| Anonymiser, exporter | **En ligne** | Opérations irréversibles |

**Le risque de la création hors-ligne** : deux terminaux créent une fiche pour la même personne pendant une coupure. C'est un **doublon**, pas un conflit — il se résout par le dédoublonnage à la reconnexion, avec validation humaine (M24-7).

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Consulter une fiche | Réception, commercial, marketing |
| Consulter une pièce d'identité | Rôle habilité — **journalisé** |
| Créer et modifier une fiche | Réception |
| Poser ou lever une liste noire | Chef de réception, directeur — **motif obligatoire, tracé** |
| Valider un appariement | Rôle habilité au niveau groupe ou établissement |
| Traiter une demande RGPD | Rôle de conformité |
| Consulter la vue 360° | Rôle habilité, dans son établissement |

---

## Écarts avec le code actuel

**Le code contient 80 % de la structure cible, mais ancrée au mauvais niveau.**

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M24-É1** | **La fiche client est globale à toute la plateforme** : aucun rattachement à un établissement ni à un groupe, aucune politique d'isolation. Tout établissement de tout groupe client voit les clients de tous les autres | **Critique** | ✅ **Fermé (chantier 1, commit `f298c56`, vérifié 9 août 2026)** — `guests.establishment_id` NOT NULL + RLS ; `CloisonnementKernelTest::V1` et `::V3` passent. La colonne `external_id` d'appariement inter-établissements ([M24-É3](#écarts-avec-le-code-actuel)) n'est pas affectée et reste à construire — voir chantier 7 |
| **M24-É2** | **La liste noire est portée par cette fiche globale** : un signalement dans un hôtel bloque le client chez tous les clients du SaaS, concurrents compris | **Critique** | 🟨 **Structurellement fermé, non prouvé par test (9 août 2026)** — `blacklist_status` vit désormais sur la ligne `guests` isolée par établissement, donc un signalement ne peut plus techniquement se propager. Mais aucun test dédié n'exerce ce cas (aucune occurrence de « blacklist » dans `tests/`). À ajouter avant de clore le chantier 1 — voir [plan — chantier 1](../../05-execution/plan.md#chantier-1--isolation-de-la-fiche-client) |
| **M24-É3** | **Aucun annuaire de correspondance** de niveau groupe. Un identifiant externe existe, commenté comme lien inter-établissements, mais sans mécanisme ni validation | **Élevée** | Tranché — M24-2 |
| **M24-É4** | Aucun **dédoublonnage** : ni détection, ni proposition, ni fusion, ni dé-fusion | **Élevée** | Tranché — M24-6 à M24-10 |
| **M24-É5** | Le chiffrement des données sensibles est **déclaré mais pas appliqué** : le champ de pièce d'identité est masqué en sortie sans être chiffré en base | **Élevée** | Tranché — M24-13 |
| **M24-É6** | Aucune journalisation des consultations de données sensibles | **Moyenne** | Tranché — M24-14 |
| **M24-É7** | Aucune fonction RGPD : ni anonymisation, ni export, ni propagation | **Élevée** | Tranché — M24-25, dépend de [M4-É5](M04-administration-securite.md#écarts-avec-le-code-actuel) |
| **M24-É8** | Le profil comportemental existe mais **n'est pas recalculé** : aucun traitement ne l'alimente | **Moyenne** | Tranché — M24-15 |
| **M24-É9** | Les segments existent comme entité mais sans mécanisme de calcul dynamique | **Moyenne** | Tranché — M24-16 |

**Ce qui est conforme, et directement réutilisable** : le **profil par établissement** existe déjà avec la bonne forme — nombre de séjours, revenu, valeur moyenne, durée moyenne, catégorie préférée, scores de propension, date du dernier séjour, et **unicité par couple client-établissement**. C'est exactement la structure que D-009 demande pour les données d'exploitation. Il manque à la fiche d'identité de descendre au même niveau. Existent également : contacts multiples, consentements datés, statut liste noire avec motif, auteur et date, événements émis.

---

## Zones ouvertes

**Q1 — Que devient la fiche d'un client externe non hébergé ?** Un client du spa ou du restaurant sans séjour ([M21-10](M21-spa-bien-etre.md#clientèle-externe)). *Ma recommandation : la même fiche, avec un indicateur distinguant résident et externe* — dupliquer le référentiel dupliquerait le dédoublonnage, la liste noire et le traitement RGPD.

**Q2 — Le score de propension est-il utile en V1 ?** Il suppose un volume d'historique que les premiers établissements n'auront pas. *Ma recommandation : le documenter, le construire en dernier* — un score calculé sur trois séjours n'a aucune valeur prédictive et discrédite la fonctionnalité.

**Q3 — Combien de temps conserve-t-on une fiche client sans séjour ?** Un client venu une fois il y a huit ans. La durée de conservation relève de M6, mais la **valeur métier** de la mémoire longue est réelle en hôtellerie. *Ma recommandation : conservation longue de l'historique, anonymisation des seuls champs identifiants à l'échéance* — on garde la mémoire statistique sans garder la personne.
