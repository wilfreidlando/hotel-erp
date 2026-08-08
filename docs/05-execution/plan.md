# Plan d'exécution et avancement

> ## ⚠ Fichier unique — source de vérité de l'avancement
> **Le plan et l'état sont dans le même fichier, volontairement.** Deux fichiers séparés divergent toujours.
>
> **Règle absolue** : l'état d'un chantier se met à jour **dans le même lot** que le code. Un avancement mis à jour « plus tard » est faux dès le lendemain — c'est exactement ce qui a périmé le plan précédent.

**Dernière mise à jour** : 8 août 2026 · **Branche de travail** : `develop`

---

## Comment lire ce document

| État | Signification |
|---|---|
| ⬜ **À faire** | Non commencé |
| 🟨 **En cours** | Engagé — le nom de qui l'a engagé et la date sont indiqués |
| ✅ **Fait** | Terminé **et prouvé** — la preuve attendue est satisfaite |
| ⛔ **Bloqué** | En attente d'un arbitrage ou d'un prérequis |

**Un chantier n'est jamais « fait » sans sa preuve.** La colonne *Preuve attendue* n'est pas indicative : c'est la condition de clôture.

---

## Vue d'ensemble

| # | Chantier | Phase | État | Dépend de |
|---|---|---|---|---|
| **0** | Garde-fous mécaniques | Fondation | ⬜ | — |
| **1** | Isolation de la fiche client | Sécurité | ⬜ | 0 |
| **2** | Chambre occupée non attribuable | Sécurité | ⬜ | 0 |
| **3** | Devise, décimales et arrondi | Marché | ⬜ | 0 |
| **4** | Folio → facture : la chaîne du revenu | Revenu | ⬜ | 3 |
| **5** | Circuit de remontée hors-ligne | Hors-ligne | ⬜ | 0 |
| **6** | Gestion documentaire (M39) | Socle | ⬜ | 0 |
| **7** | Niveau Groupe | Structure | ⬜ | 0 |
| **8** | Règles métier hors des points d'entrée | Structure | ⬜ | 0 |
| **9** | Raccordement des stocks | Raccordement | ⬜ | 8 |
| **10** | Déversement comptable complet | Raccordement | ⬜ | 4, 9 |
| **11** | Notifications multi-canal (M41) | Socle | ⬜ | 6 |
| **12** | Direction visuelle et échelles | Interface | ⬜ | 0 |
| **13** | Décisionnel et consolidation (M40) | Pilotage | ⬜ | 7 |
| **14** | Partenaires et compte débiteur (M12) | Commercial | ⬜ | 4 |

**Avancement global** : 0 / 15

---

## Pourquoi cet ordre

Il n'est pas arbitraire. Trois critères, dans cet ordre de priorité :

| # | Critère | Ce qu'il produit |
|---|---|---|
| **1** | **Ce qui empêche de recréer de la dette** | Le chantier 0 vient avant tout — corriger sans garde-fous, c'est réintroduire en corrigeant |
| **2** | **Ce qui coûte plus cher chaque jour d'attente** | La devise touche toute la chaîne financière : chaque module écrit entre-temps est à reprendre |
| **3** | **Ce qui bloque un autre chantier** | Le circuit de remontée bloque tout travail terminal ; le niveau Groupe bloque le décisionnel |

**Un cas qui mérite explication** : le circuit de remontée hors-ligne est un écart **critique**, mais il arrive en position 5. Parce qu'il n'est **pas encore actif** — le terminal n'est pas exploité. Il doit être réglé **avant le premier usage réel d'un terminal**, pas avant tout le reste. À l'inverse, la fiche client globale est un trou **actif dès le deuxième client**.

---

## Phase Fondation

### Chantier 0 — Garde-fous mécaniques ⬜

> **Objectif** — Rendre les frontières du cadre **vérifiables par la machine**, pour qu'aucun chantier ultérieur ne les franchisse sans que ce soit visible.

| | |
|---|---|
| **Écarts fermés** | Aucun directement — il empêche les suivants de se rouvrir |
| **Portée** | Tests d'architecture · hooks d'assistant · intégration continue |
| **Preuve attendue** | Les vérifications listées dans [verifications-automatiques.md](verifications-automatiques.md) s'exécutent et **échouent** sur les écarts connus aujourd'hui |
| **Référence** | [verifications-automatiques.md](verifications-automatiques.md) |

**Pourquoi en premier, sans exception** — Une règle en prose ne bloque rien. La documentation le dit elle-même : *« une frontière qui n'est pas vérifiée mécaniquement redevient une intention en quelques semaines »*. Commencer par corriger sans garde-fous, c'est réintroduire de la dette en la corrigeant.

**Point d'attention** : les vérifications doivent **échouer** au départ. Un jeu de tests qui passe immédiatement sur un code truffé d'écarts ne vérifie rien.

---

## Phase Sécurité

### Chantier 1 — Isolation de la fiche client ⬜

> **Objectif** — Faire que la fiche client appartienne à un établissement, et que la liste noire cesse de franchir les frontières.

| | |
|---|---|
| **Écarts fermés** | M24-É1, M24-É2, M9-É1, X4, É1, É2 — **quatre écarts critiques** |
| **Règles cibles** | [M24-1 à M24-6](../01-metier/modules/M24-crm-cdp.md#propriété-et-périmètre), [M24-20 à M24-22](../01-metier/modules/M24-crm-cdp.md#liste-noire) |
| **Preuve attendue** | Un test prouve qu'un établissement **ne peut pas** lire la fiche client d'un autre · un signalement de liste noire dans un établissement **ne bloque pas** ailleurs |
| **Référence** | [M24](../01-metier/modules/M24-crm-cdp.md), [D-009](../00-vision/journal-decisions.md#d-009--guest-360--la-fiche-client-appartient-à-létablissement-le-groupe-tient-un-annuaire-de-correspondance), [D-033](../00-vision/journal-decisions.md#d-033--la-liste-noire-est-établissement--le-groupe-reçoit-une-alerte-informative) |

**Bonne nouvelle** : le profil par établissement existe déjà avec la bonne forme. C'est la **fiche d'identité** qui doit descendre au même niveau — la structure d'accueil est là.

**Hors périmètre de ce chantier** : l'annuaire de correspondance groupe. Il vient avec le chantier 7.

---

### Chantier 2 — Chambre occupée non attribuable ⬜

> **Objectif** — Empêcher qu'une chambre habitée soit attribuée à un autre client.

| | |
|---|---|
| **Écarts fermés** | M2-É1, M9-É7, M2-É3 |
| **Règles cibles** | [M2-10, M2-11](../01-metier/modules/M02-chambres.md#statuts) · ajout de l'état **en cours de nettoyage** |
| **Preuve attendue** | Un test prouve qu'une chambre **occupée** est refusée à l'attribution · l'état *en cours de nettoyage* existe et est produit par le démarrage d'une tâche de ménage |
| **Référence** | [M2](../01-metier/modules/M02-chambres.md), [M15-7](../01-metier/modules/M15-housekeeping.md#cycle-dune-tâche) |

**Le moins coûteux des chantiers critiques.** Correction ciblée, effet immédiat sur un risque d'exploitation réel.

---

## Phase Marché

### Chantier 3 — Devise, décimales et arrondi ⬜

> **Objectif** — Faire du nombre de décimales et de la règle d'arrondi des **propriétés de la devise**, et non des constantes du système.

| | |
|---|---|
| **Écarts fermés** | M8-É2, M9-É6, M19-É2, M30-É2, M31-É8, M33-É6, M34-É6 |
| **Règles cibles** | [M6-8bis, M6-8ter](../01-metier/modules/M06-configuration.md#fiscalité-et-devises), [M30-14 à M30-16](../01-metier/modules/M30-facturation.md#taxes-et-montants) |
| **Preuve attendue** | Un montant en franc CFA **ne porte aucune décimale** · un total à payer est arrondi au multiple de 25 · une **ligne d'arrondi explicite** apparaît · la somme des lignes reste réconciliable |
| **Référence** | [D-027](../00-vision/journal-decisions.md#d-027--premier-marché--le-cameroun), [D-032](../00-vision/journal-decisions.md#d-032--arrondi-monétaire-au-multiple-de-25-en-franc-cfa) |

**Pourquoi si tôt** — Ce chantier touche **sept modules**. Chaque module écrit ou modifié avant lui devra être repris. Le coût de report est linéaire dans le temps, contrairement aux autres chantiers.

**Arbitrage encore ouvert** : l'arrondi s'applique-t-il par facture ou par folio quand un folio est ventilé ? Voir [M30-Q2](../01-metier/modules/M30-facturation.md#zones-ouvertes). **À trancher avec un comptable avant de commencer.**

---

## Phase Revenu

### Chantier 4 — Folio → facture : la chaîne du revenu ⬜

> **Objectif** — Faire que la facture soit **construite depuis le folio**, et que la chaîne du séjour boucle de bout en bout.

| | |
|---|---|
| **Écarts fermés** | M30-É1, X1, M30-É3, M30-É5, M14-É6 |
| **Règles cibles** | [M30-5 à M30-13](../01-metier/modules/M30-facturation.md#facture) |
| **Preuve attendue** | **La somme des factures ventilées est strictement égale au total du folio** · une facture émise est immuable · la taxe de séjour est calculée avec ses exonérations · aucune consommation non imputée ne passe la clôture |
| **Référence** | [M30](../01-metier/modules/M30-facturation.md), [M14](../01-metier/modules/M14-check-in-check-out.md) |

**Le cœur du produit.** Tant que ce chantier n'est pas fait, l'établissement ne peut pas facturer de façon fiable — et c'est la raison d'être d'un système de gestion hôtelière.

---

## Phase Hors-ligne

### Chantier 5 — Circuit de remontée hors-ligne ⬜

> **Objectif** — Rétablir la transmission des écritures locales vers le serveur, et la **rendre visible**.

| | |
|---|---|
| **Écarts fermés** | O-É0, O-É0bis, O-É0ter, X0, U-É2 |
| **Règles cibles** | [O14 à O24](../02-architecture/offline-powersync.md#8-le-contrat-de-remontée), [U8](ui-ux.md#2-ce-que-le-terminal-impose-et-que-le-bureau-nimpose-pas) |
| **Preuve attendue** | **Les cinq preuves** du [test de bout en bout](../02-architecture/offline-powersync.md#84-ce-que-doit-prouver-le-test-de-bout-en-bout) · l'indicateur de synchronisation affiche état, file en attente et dernière réussite |
| **Référence** | [D-038](../00-vision/journal-decisions.md#d-038--aucune-écriture-locale-sans-circuit-de-remontée-prouvé) |

**Règle bloquante attachée à ce chantier** : tant qu'il n'est pas terminé, **aucune écriture locale nouvelle ne s'ouvre** sur aucun domaine. Les six domaines qui écrivent déjà sont soit raccordés, soit fermés en écriture locale.

**À faire avant le premier usage réel d'un terminal en établissement.**

---

## Phase Socle

### Chantier 6 — Gestion documentaire (M39) ⬜

> **Objectif** — Créer le stockage documentaire, sans lequel ni la fiche de police ni la facture archivée n'existent.

| | |
|---|---|
| **Écarts fermés** | M39-É1 à M39-É7, M14-É2, M14-É3, X14 |
| **Preuve attendue** | Une fiche de police est **générée et conservée** au check-in · une pièce d'identité est capturée, chiffrée, avec consultation journalisée · une facture émise est archivée · une échéance de conservation déclenche une alerte |
| **Référence** | [M39](../01-metier/modules/M39-gestion-documentaire.md) |

**Trois modules en dépendent** : M14 check-in, M30 facturation, M13 contractualisation. C'est ce qui en fait un socle et non un module de confort.

**À vérifier avant de commencer** : les catégories documentaires et leurs durées légales au Cameroun, **auprès d'un juriste local**.

---

### Chantier 11 — Notifications multi-canal (M41) ⬜

> **Objectif** — Donner à M41 des canaux réels, des destinataires par rôle, et un lien avec le quota.

| | |
|---|---|
| **Écarts fermés** | M41-É1 à M41-É8, X12 |
| **Preuve attendue** | Une alerte part par au moins un canal externe · le destinataire est résolu **par rôle** et non par personne nommée · un envoi consomme le quota · un événement hors-ligne produit sa notification **à la reconnexion, horodatée au fait** |
| **Référence** | [M41](../01-metier/modules/M41-notifications.md) |

**Dépend de M5** pour au moins un canal externe — SMS ou messagerie, prioritaires sur le marché cible.

---

## Phase Structure

### Chantier 7 — Niveau Groupe ⬜

> **Objectif** — Faire exister le niveau qui n'existe pas : périmètre d'habilitation, portail, consolidation.

| | |
|---|---|
| **Écarts fermés** | GR-É1 à GR-É9, M1-É1, M1-É3, M4-É1, P-É1, S-É1, U-É3, X13 — **l'écart bloquant du produit** |
| **Règles cibles** | [permissions §2](../02-architecture/permissions.md#2-les-trois-périmètres-dhabilitation), [niveau Groupe](../01-metier/niveau-groupe/README.md) |
| **Preuve attendue** | Un rôle groupe s'attribue **sans établissement** · un test prouve qu'il **n'ouvre aucun accès d'exploitation** · le portail groupe existe comme surface distincte · l'annuaire de correspondance client fonctionne |
| **Référence** | [niveau Groupe](../01-metier/niveau-groupe/README.md), [D-009](../00-vision/journal-decisions.md#d-009--guest-360--la-fiche-client-appartient-à-létablissement-le-groupe-tient-un-annuaire-de-correspondance) |

**Le chantier le plus lourd.** Il touche les habilitations, la structure des interfaces, le modèle de données et la consolidation. À découper en sous-lots au moment de l'engager.

---

### Chantier 8 — Règles métier hors des points d'entrée ⬜

> **Objectif** — Rendre les règles métier vérifiables sans interface.

| | |
|---|---|
| **Écarts fermés** | M14-É5, M31-É1, M31-É2, C-É1, C-É3, S-É3, S-É6 |
| **Règles cibles** | [C7, C8, C9](../02-architecture/conventions.md#4-où-vit-une-règle-métier) |
| **Preuve attendue** | Le check-in, le check-out et la caisse ont **chacun une unité testable sans interface** · un seul point d'entrée par opération de caisse · un test par règle numérotée |
| **Périmètre** | Check-in / check-out · caisse · toute règle découverte dans un point d'entrée |

**Condition de vérifiabilité** de tout le reste. Une règle qu'on ne peut pas tester isolément ne peut pas être prouvée conforme.

---

## Phase Raccordement

### Chantier 9 — Raccordement des stocks ⬜

> **Objectif** — Faire que les modules consommateurs alimentent réellement le stock.

| | |
|---|---|
| **Écarts fermés** | M34-É1, M19-É6, M17-É1, X2 |
| **Preuve attendue** | Une vente de point de vente, un relevé minibar, une consommation de produits d'entretien et une pièce de maintenance **produisent chacun un mouvement de stock** · le solde se recalcule · un seuil bas déclenche son alerte |
| **Référence** | [M34](../01-metier/modules/M34-stocks.md) |

**Le module le mieux conçu du système ne reçoit rien.** Raccorder coûte bien moins cher que construire.

---

### Chantier 10 — Déversement comptable complet ⬜

> **Objectif** — Faire qu'aucune opération financière n'échappe à la comptabilité, et produire un export exploitable.

| | |
|---|---|
| **Écarts fermés** | M32-É1, M32-É2, M32-É4, M32-É5, M33-É2, X3 |
| **Preuve attendue** | Caisse, achats et stocks **déversent** · chaque écriture référence son opération d'origine · un export complet et rejouable est produit · un rôle de consultation externe existe |
| **Référence** | [M32](../01-metier/modules/M32-comptabilite.md), [D-036](../00-vision/journal-decisions.md#d-036--la-comptabilité-alimente-un-logiciel-externe-elle-ne-tient-pas-les-livres) |

**À établir avant de commencer** : le référentiel comptable applicable, **par un comptable local**.

---

## Phase Interface

### Chantier 12 — Direction visuelle et échelles ⬜

> **Objectif** — Appliquer la direction visuelle et dédoubler les échelles bureau / terminal.

| | |
|---|---|
| **Écarts fermés** | U-É1, U-É1bis, U-É4, U-É5, U-É6, S-É2 |
| **Preuve attendue** | Deux échelles existent et sont appliquées · aucune chaîne de texte en dur · aucun montant formaté en dur · les six états d'écran sont traités sur les écrans repris · adaptativité continue sans rupture |
| **Référence** | [direction-visuelle.md](direction-visuelle.md), [ui-ux.md](ui-ux.md) |

**Débloqué** — la direction visuelle est arrêtée ([D-041](../00-vision/journal-decisions.md#d-041--direction-visuelle-arrêtée)) : IBM Plex Sans + Mono, couleur réservée à l'état, chasse fixe systématique pour les chiffres, mode sombre en bascule manuelle.

Reste ouvert sans bloquer : la variante de contraste renforcé pour l'extérieur, à évaluer sur le terrain.

---

## Phase Pilotage

### Chantier 13 — Décisionnel et consolidation (M40) ⬜

> **Objectif** — Donner au portail groupe ce qu'il doit afficher.

| | |
|---|---|
| **Écarts fermés** | M40-É1 à M40-É8 |
| **Preuve attendue** | Un indicateur consolidé **s'ouvre jusqu'à l'établissement** · il porte sa date d'arrêté, son périmètre et sa devise · un comparatif signale les établissements exclus |
| **Référence** | [M40](../01-metier/modules/M40-business-intelligence.md) |

---

### Chantier 14 — Partenaires et compte débiteur (M12) ⬜

> **Objectif** — Créer la table de partenaires absente et rendre le compte débiteur opérationnel.

| | |
|---|---|
| **Écarts fermés** | M12-É1 à M12-É4, M30-É7, X11 |
| **Preuve attendue** | Un partenaire existe · un contrat porte ses conditions · un compte débiteur est rattaché à un partenaire réel · un tarif négocié prime sur le tarif public |
| **Référence** | [M12](../01-metier/modules/M12-gestion-commerciale.md), [D-031](../00-vision/journal-decisions.md#d-031--le-b2b-contractuel-passe-avant-les-allotements) |

**Avant les allotements de M9**, conformément à D-031.

---

## Ce qui n'est pas dans ce plan

| Élément | Raison |
|---|---|
| M10 Distribution — connecteurs | Contournables ([D-030](../00-vision/journal-decisions.md#d-030--la-distribution-est-un-modèle-de-canaux-flexible--aucun-canal-nest-structurant)). Seul le modèle de canaux est à construire, au moment où un canal réel apparaît |
| M11 Booking Engine · M38 Marketing | Différés |
| M29 Self-service · M37 RSE · M42 IA | Hors périmètre |
| M35 RH · M36 Sécurité physique | Périmètre réduit — à engager après la phase Raccordement |
| Allotements, overbooking, suspension de séjour (M9) | Après le chantier 14 |

---

## Règles de conduite d'un chantier

| # | Règle |
|---|---|
| **1** | **Un seul chantier en cours à la fois**, sauf indépendance démontrée |
| **2** | Un chantier commence par la **lecture des fiches modules** qu'il touche |
| **3** | Un chantier n'est **jamais** déclaré fait sans sa **preuve attendue** satisfaite |
| **4** | Les **fiches modules** et **cet avancement** sont mis à jour **dans le même lot** que le code |
| **5** | Un écart **découvert** en cours de chantier s'ajoute à la fiche du module concerné, et ici s'il justifie un chantier |
| **6** | Un arbitrage nécessaire **arrête le chantier** — on signale, on ne tranche pas seul |
| **7** | La [définition de terminé](definition-of-done.md) est parcourue avant clôture |

---

## Documents liés

- [Vérifications automatiques](verifications-automatiques.md) — le contenu du chantier 0
- [Définition de terminé](../03-developpement/definition-of-done.md) · [Liaisons](../01-metier/liaisons-modules.md)
- [Journal des décisions](../00-vision/journal-decisions.md)
