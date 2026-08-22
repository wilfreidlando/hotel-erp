# M6 — Configuration & paramétrage avancé

> **Statut** : lot 8 — soumis à validation
> **Module socle** — consommé par Tarification, Réservations, Facturation, Achats, Marketing dès leur premier écran

---

## Objectif

> Permettre à chaque établissement d'adapter le comportement de la plateforme **sans développement spécifique**, en portant sous forme de données nommées et réutilisables tout ce qui varie d'un hôtel à l'autre.

## Niveaux concernés

| Niveau | Ce que le module y fait |
|---|---|
| **Groupe** | **Publie** des modèles : politiques types, modèles de documents, chartes de marque, standards de service |
| **Établissement** | **Détient et applique** sa configuration : taxes, politiques, plages tarifaires, numérotation, modèles, workflows, seuils |
| Super Admin | Référentiels globaux uniquement — devises, langues, pays. Jamais la configuration métier d'un client ([I-SA5](../niveau-super-admin/README.md#4-interdits-explicites)) |

---

## Règles métier

### Les politiques — l'objet central du module

| # | Règle | Source |
|---|---|---|
| **M6-1** | Une politique est un **objet nommé, autonome et réutilisable**, pas une règle ressaisie à chaque tarif ou réservation | Specs V1 M6, confirmé |
| **M6-2** | Une politique peut être rattachée à **plusieurs tarifs** simultanément | Specs V1 M6, confirmé |
| **M6-3** | Sa modification se répercute sur tous les tarifs qui la référencent, **sauf choix explicite de non-rétroactivité au moment du changement** | Specs V1 M6, confirmé |
| **M6-4** | Un tarif ne peut être publié sans qu'une **politique d'annulation** et une **politique de garantie** lui soient explicitement rattachées | Specs V1 M6, confirmé — outillé le 17 août 2026 par [`ADR-0044`](../../decisions/0044-rate-plans-required-policies.md). Colonnes FK `cancellation_policy_id` + `guarantee_policy_id` NOT NULL sur `rate_plans` ; `PublishRatePlanAction` lève `RatePlanMissingPoliciesException` si l'une manque |
| **M6-5** | Une modification de configuration ne s'applique **jamais** rétroactivement aux réservations déjà confirmées, sauf décision explicite et tracée | Specs V1 M6, confirmé |

**Les treize politiques attendues** (Specs V1 M6, confirmé) :

| Politique | Ce qu'elle porte |
|---|---|
| Annulation | Délai d'annulation gratuite, pénalité, caractère remboursable |
| Garantie | Dépôt ou empreinte bancaire, délai de prise de garantie |
| No-show | Délai de requalification automatique, pénalité |
| Modification | Conditions de changement de dates, chambre ou catégorie, frais, délai minimal |
| **Transfert et suspension** | Conditions de transfert vers un autre établissement du groupe, durée maximale de suspension d'un séjour |
| **Overbooking** | Taux maximal autorisé par établissement et par période |
| Enfants et lits supplémentaires | Âge de gratuité, tarif enfant, nombre maximal de lits d'appoint |
| Animaux | Acceptation, supplément, catégories de chambres éligibles |
| Âge minimum | Pour réserver, ou pour occuper seul une chambre |
| **Groupe** | Effectif minimal déclenchant un allotement, conditions de paiement spécifiques |
| Caution et dommages | Montant standard, procédure de retenue |
| Early check-in / late check-out | Horaires standards, conditions et suppléments |
| **Remboursement** | Délai de traitement, moyens autorisés |

*Les quatre en gras n'existent pas dans le code — voir écarts.*

### Fiscalité et devises

| # | Règle | Source |
|---|---|---|
| **M6-6** | Les taxes sont paramétrées **par établissement** : TVA par catégorie de prestation, taxe de séjour, taxes locales additionnelles, taux et exonérations | Specs V1 M6, confirmé |
| **M6-7** | Un établissement ne peut être mis en exploitation sans devise ni taxes définies | Specs V1 M1, confirmé |
| **M6-8** | La taxe de séjour se calcule par nuitée et par personne, avec gestion des exonérations selon l'âge et le statut de résidence | Specs V1 M30, confirmé |
| **M6-8bis** | Le **nombre de décimales est une propriété de la devise**, jamais une constante du système. Le franc CFA s'exprime en unités entières | Tranché — [D-027](../../00-vision/journal-decisions.md#d-027--premier-marché--le-cameroun) |
| **M6-8ter** | La **règle d'arrondi est un paramètre de la devise**. En franc CFA : arrondi au **multiple de 25** sur le total à payer, jamais au milieu d'un calcul, avec une **ligne d'arrondi explicite** pour que la somme des lignes reste réconciliable | Tranché — [D-032](../../00-vision/journal-decisions.md#d-032--arrondi-monétaire-au-multiple-de-25-en-franc-cfa) |
| **M6-8quater** | Les obligations fiscales et déclaratives du pays d'exploitation sont du **paramétrage**. Leur liste et la forme des documents réglementaires doivent être **vérifiées auprès d'un fiscaliste local** avant mise en production | Tranché — D-027 |

### Documents et numérotation

| # | Règle | Source |
|---|---|---|
| **M6-9** | La numérotation des documents est personnalisable : préfixe, format, remise à zéro annuelle ou continue | Specs V1 M6, confirmé |
| **M6-10** | La numérotation des documents comptables ne peut **jamais** comporter de trou ni de doublon, y compris après une modification de paramétrage | Specs V1 M6, confirmé |
| **M6-11** | Les modèles de documents — factures, contrats, fiches de police — et de communications — courriel, SMS — sont personnalisables **par établissement et par langue** | Specs V1 M6, confirmé |
| **M6-12** | Un modèle est prévisualisable avant publication | Specs V2 M6, confirmé |

### Plages tarifaires et charte

| # | Règle | Source |
|---|---|---|
| **M6-13** | Les plages tarifaires (saisons) sont définies ici et consommées par la Tarification | Specs V1 M6, confirmé |
| **M6-14** | La charte graphique du portail client et du moteur de réservation est paramétrable par établissement ou par marque | Specs V1 M6, confirmé |

### Workflows et seuils

| # | Règle | Source |
|---|---|---|
| **M6-15** | Un workflow de validation est configurable sans développement : processus concerné, conditions de déclenchement, étapes, approbateurs | Specs V1 M6, confirmé |
| **M6-16** | Un workflow s'applique aux **nouveaux** enregistrements concernés, pas aux enregistrements en cours | Specs V1 M6, confirmé |
| **M6-17** | Un seuil de validation managériale ne peut être supprimé que par le rôle d'administration le plus élevé du périmètre | Specs V1 M6, confirmé |
| **M6-18** | Toute modification de paramétrage sensible — taxe, numérotation, politique, seuil — est journalisée avec auteur et date | Specs V1 M6, confirmé |

### Adoption des modèles du groupe

| # | Règle | Source |
|---|---|---|
| **M6-19** | Le groupe **publie** un modèle ; l'établissement **l'adopte**. L'objet appliqué appartient à l'établissement | Tranché — [D-018](../../00-vision/journal-decisions.md#d-018--publication--adoption-avec-propagation-assistée) |
| **M6-20** | La modification d'un modèle groupe arrive sous forme de **proposition** de mise à jour, que l'établissement valide | Tranché — D-018 |
| **M6-21** | Un modèle rendu obligatoire par le groupe est adopté sans modification locale possible, mais l'objet appliqué reste celui de l'établissement | Tranché — GR-16 |

---

## Données manipulées

| Entité | Rôle |
|---|---|
| **Politique** | Objet nommé portant un jeu de règles, référencé par les tarifs et les réservations |
| **Taxe** | Taux et règles d'application, par catégorie de prestation |
| **Devise** | Devise de référence et devises acceptées |
| **Plage tarifaire** | Période de l'année servant de base aux grilles |
| **Séquence de document** | Compteur de numérotation, avec préfixe, format et règle de remise à zéro |
| **Modèle de document** | Gabarit de facture, contrat, fiche de police, par langue |
| **Modèle de communication** | Gabarit de courriel ou SMS, par langue |
| **Charte graphique** | Logo, couleurs, thème, par établissement ou marque |
| **Workflow** | Circuit de validation : processus, conditions, étapes, approbateurs |
| **Seuil de validation** | Limite déclenchant une validation managériale |
| **Modèle publié par le groupe** | Politique type, modèle ou standard mis à disposition des établissements |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M6 → M8 | Tarification | Politiques rattachées aux tarifs · plages tarifaires |
| M6 → M9 | Réservations | Politiques d'annulation, garantie, no-show, modification, transfert, overbooking, groupe |
| M6 → M14 | Check-in/out | Politiques de garantie, caution, early/late |
| M6 → M30 | Facturation | Taxes · numérotation · modèles de facture |
| M6 → M33 | Achats | Workflows de validation des demandes d'achat |
| M6 → M38 | Marketing | Limites d'avantage financier au-delà desquelles une validation est requise |
| M6 → M39 | Documents | Modèles servant à générer les documents |
| M6 → M41 | Notifications | Modèles de communication, canaux disponibles |
| M6 ↔ M4 | Sécurité | Les seuils sont paramétrés ici, appliqués par M4 |
| M6 ← Groupe | — | Modèles publiés, proposés à l'adoption |

---

## Comportement hors-ligne

**Lecture hors-ligne. Écriture strictement en ligne.**

**Pourquoi la lecture est indispensable** : une facture émise hors-ligne doit appliquer la bonne TVA et la bonne taxe de séjour ; un check-in hors-ligne doit appliquer la bonne politique de garantie ; une prolongation de séjour doit connaître la politique de late check-out. Sans la configuration en local, aucune opération de classe C n'est correcte.

**Pourquoi l'écriture est exclue** : modifier une taxe ou une politique est un acte de back-office, jamais une urgence de terrain. Deux terminaux modifiant la même politique hors-ligne produiraient un conflit sur une donnée dont dépendent des calculs financiers.

**Point de vigilance** : la configuration présente sur un terminal date de la dernière synchronisation. Au-delà de la fenêtre de 48 h, une facture émise hors-ligne peut appliquer un taux périmé. Le terminal doit signaler la péremption ([O4](../../02-architecture/offline-powersync.md#3-autonomie-dans-le-temps--2-jours)).

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Créer et modifier une politique | Administrateur d'établissement, directeur |
| Paramétrer taxes et devises | Administrateur d'établissement, directeur financier |
| Définir les plages tarifaires | Revenue manager, administrateur |
| Configurer la numérotation | Administrateur d'établissement — action sensible |
| Éditer les modèles de documents | Administrateur d'établissement |
| Éditer la charte graphique | Administrateur d'établissement, ou le groupe pour une marque |
| Définir un workflow ou un seuil | Directeur d'établissement |
| Supprimer un seuil | Rôle d'administration le plus élevé uniquement |
| Publier un modèle groupe | Responsable de groupe |

---

## Écarts avec le code actuel

C'est le module socle **le mieux couvert** du système. Les écarts sont ciblés.

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M6-É1** | **Quatre politiques sur treize manquent** : transfert et suspension, overbooking, groupe, remboursement. Elles conditionnent des règles de M9 (transfert inter-établissements, suspension de séjour, taux d'overbooking, seuil d'allotement) et de M30 (remboursement) | **Élevée** | Tranché — M6-1 |
| **M6-É2** | Aucun mécanisme de **publication / adoption** de modèles groupe. La configuration est purement locale, sans lien avec un modèle publié | **Élevée** | Tranché — M6-19 à M6-21 |
| **M6-É3** | Les **seuils de validation** existent comme donnée mais ne sont reliés à aucun circuit d'approbation opérationnel | **Moyenne** | Tranché — M4-16 |
| **M6-É4** | La **charte graphique** n'est pas implémentée comme objet de configuration | **Moyenne** | Tranché — M6-14 |
| **M6-É5** | Le choix de rétroactivité au moment de modifier une politique (M6-3) n'est pas proposé : la modification s'applique sans arbitrage explicite | **Moyenne** | Tranché — M6-3, M6-5 |
| **M6-É6** | La garantie d'absence de trou et de doublon dans la numérotation n'est pas explicitement démontrée, notamment en cas d'émission hors-ligne | **Élevée** | À trancher — voir Q2 |
| **M6-É7** | `currencies.decimal_places` existait mais n'était consulté **nulle part** dans les calculs (seulement par `Currency::format()`, un formateur d'affichage) ; aucune colonne ne portait la règle d'arrondi (M6-8ter) ; la factory de test posait `decimal_places = 2` pour **toutes** les devises, y compris XAF | **Élevée** | ✅ **Fermé pour la facturation (Chantier 3, 21 août 2026)** — `rounding_increment` ajouté ; `Currency::roundTotal()`/`isValidHumanEnteredAmount()` implémentent M6-8ter. **Limite persistante, signalée** : aucune ligne `currencies` n'est créée automatiquement à l'onboarding d'un établissement — `Currency::resolveFor()` retombe alors sur un repli ISO 4217 en mémoire (jamais persisté), correct pour XAF/EUR mais qui ne couvre pas une devise arbitraire non répertoriée. La création automatique d'une ligne `currencies` à l'onboarding reste à faire, hors périmètre de ce chantier |

**Ce qui est conforme** : neuf politiques sur treize · taxes avec résolution centralisée · devises · plages tarifaires · séquences de documents avec remise à zéro · modèles de documents, courriels et SMS · workflows avec étapes, transitions et exécutions · seuils par rôle · méthodes de paiement · jours fériés · langues supportées.

---

## Zones ouvertes

**Q1 — Jusqu'où va le pouvoir d'imposition du groupe ?** M6-21 permet au groupe de rendre un modèle obligatoire. *Ma position : l'imposition doit rester limitée à l'identité de marque et aux standards de service, et ne jamais toucher aux conditions commerciales d'un séjour — sinon l'autonomie d'exploitation devient une fiction.* À confirmer.

**Q2 — Comment garantir la numérotation sans trou en mode hors-ligne ?** M6-10 est absolue, mais un ticket ou une facture émis hors-ligne ne peut pas connaître le prochain numéro global. Deux options : réserver d'avance des plages de numéros par terminal, ou émettre un numéro provisoire régularisé à la synchronisation. La première préserve l'absence de trou au prix de plages inutilisées ; la seconde produit un document dont le numéro change après remise au client. *Ma recommandation : réservation de plages par terminal.* À trancher avec M19 et M30.

**Q3 — Une politique peut-elle être versionnée ?** M6-5 interdit la rétroactivité sur les réservations confirmées. Cela suppose que l'on sache quelle **version** de la politique s'appliquait à chaque réservation. Versionner explicitement, ou figer une copie des conditions dans la réservation ? *Ma recommandation : figer les conditions dans la réservation — c'est ce qui rend la réponse indépendante de l'évolution ultérieure de la politique.*
