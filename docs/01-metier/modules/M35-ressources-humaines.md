# M35 — Ressources humaines

> ## ✂ Périmètre réduit
> **Conservé** : le **planning de service** et la **présence** — dont l'exploitation dépend directement.
> **Écarté** : contrats, congés, évaluations, préparation de la paie ([D-037](../../00-vision/journal-decisions.md#d-037--périmètre-des-modules-transverses--trois-réductions-deux-reports-une-priorité)).

> **Statut** : lot 15 — soumis à validation
> **Prérequis** : [M4](M04-administration-securite.md), [M15](M15-housekeeping.md)

---

## Objectif

> Savoir **qui travaille quand**, pour que les modules d'exploitation puissent planifier — et savoir **qui a réellement travaillé**, pour que les heures soient exploitables ailleurs.

## Pourquoi le périmètre est réduit

| Ce qui est conservé | Pourquoi |
|---|---|
| **Planning de service** | M15 en dépend explicitement : le plan de nettoyage tient compte de l'effectif disponible. M23 aussi, pour le personnel mobilisé sur un événement |
| **Présence** | Sans elle, le planning est une intention, pas un fait. Elle alimente aussi le coût réel d'un événement et le contrôle des sessions de caisse |

| Ce qui est écarté | Pourquoi |
|---|---|
| Dossiers et contrats de travail | Métier en soi, données très sensibles, souvent déjà tenues par un cabinet ou sur papier |
| Congés et absences | Utile, mais aucun module d'exploitation n'en dépend pour fonctionner |
| Évaluations de performance | Aucune dépendance, forte charge de conception |
| Préparation de la paie | Métier réglementé, variable par pays. Même logique que [D-036](../../00-vision/journal-decisions.md#d-036--la-comptabilité-alimente-un-logiciel-externe-elle-ne-tient-pas-les-livres) : mieux vaut **alimenter** un outil de paie que prétendre la préparer |

**Ce que cela veut dire concrètement** : un employé existe dans le système comme **utilisateur rattaché à un établissement et à un département** (M4), avec un planning et des présences. Il n'a pas de dossier RH.

## Niveaux concernés

| Niveau | Ce que le module y fait |
|---|---|
| **Établissement** | Plannings de service, présences, effectif disponible |
| **Groupe** | **Consolidation des effectifs** · référentiel des collaborateurs mutualisés entre établissements |

---

## Règles métier

### Planning

| # | Règle | Source |
|---|---|---|
| **M35-1** | Un planning est établi **par service** — réception, housekeeping, restauration, technique | Specs V1 M35, confirmé |
| **M35-2** | Le planning est établi selon l'**activité prévisionnelle** : taux d'occupation, arrivées, départs, événements | Specs V1 M35, confirmé |
| **M35-3** | Un planning **ne peut être validé** s'il ne couvre pas l'**effectif minimum requis** par service selon l'activité prévue | Specs V1 M35, confirmé |
| **M35-4** | L'effectif minimum par service est du **paramétrage** (M6) | Déduit de M35-3 et [P9](../../00-vision/principes-directeurs.md#p9--la-personnalisation-est-de-la-donnée-jamais-du-code), à valider |
| **M35-5** | Le planning est consultable **par le collaborateur concerné** | Déduit, à valider |

### Présence

| # | Règle | Source |
|---|---|---|
| **M35-6** | La présence effective est enregistrée : prise et fin de service | Specs V1 M35, confirmé |
| **M35-7** | Un écart entre planifié et réalisé est **visible**, jamais silencieux | Déduit de M35-6, à valider |
| **M35-8** | La présence est un **fait local, immuable une fois consigné**. Une correction se fait par ajout | Tranché — [P8](../../00-vision/principes-directeurs.md#p8--rien-ne-disparaît) |
| **M35-9** | La présence alimente le coût réel d'un **événement** (M23) et le rattachement d'une **session de caisse** (M31) | Déduit, à valider |

### Collaborateurs mutualisés

| # | Règle | Source |
|---|---|---|
| **M35-10** | Un collaborateur intervenant dans plusieurs établissements reçoit une **habilitation par établissement**. Le rattachement groupe ne suffit jamais | Tranché — [GR-26](../niveau-groupe/README.md#clients-et-rh) |
| **M35-11** | Son planning est établi **par établissement**. Le groupe consolide sa charge totale | Déduit de M35-10, à valider — voir Q2 |

### Règles écartées

Conservées ici pour être réactivables telles quelles ([D-037](../../00-vision/journal-decisions.md#d-037--périmètre-des-modules-transverses--trois-réductions-deux-reports-une-priorité)).

| Règle écartée | Source |
|---|---|
| Dossiers employés et contrats de travail | Specs V1 M35 |
| Gestion des congés et absences, avec répercussion sur le planning | Specs V1 M35 |
| Un congé ne peut être posé sur une période déjà planifiée sans régularisation | Specs V1 M35 |
| Évaluations périodiques de performance | Specs V1 M35 |
| Consolidation des éléments variables de paie | Specs V1 M35 |

---

## Données manipulées

| Entité | Rôle |
|---|---|
| **Planning de service** | Affectation d'un collaborateur à un service, sur un créneau |
| **Effectif minimum** | Seuil paramétré par service et par niveau d'activité |
| **Présence** | Prise et fin de service effectives, immuables |
| **Collaborateur mutualisé** | Personne intervenant dans plusieurs établissements du groupe |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M35 → M15 | Housekeeping | **Effectif disponible pour le plan de nettoyage** |
| M35 → M23 | Événements | Personnel mobilisé, coût réel |
| M35 → M21 | Spa | Disponibilité des praticiens |
| M35 → M31 | Caisse | Rattachement d'une session à un caissier et un shift |
| M35 ← M9, M14 | Réservations, Check-in/out | Activité prévisionnelle guidant le planning |
| M35 ← M4 | Sécurité | Utilisateurs, départements, habilitations |
| M35 ← M6 | Configuration | Effectif minimum par service |
| M35 → M40 | Décisionnel | Effectifs consolidés, productivité |
| M35 ↔ Groupe | — | Collaborateurs mutualisés, consolidation des effectifs |

---

## Comportement hors-ligne

**Lecture hors-ligne. Écriture de présence hors-ligne.**

| Fonction | Mode | Classe |
|---|---|---|
| Consulter le planning du jour | **Hors-ligne** | — |
| Enregistrer une prise ou une fin de service | **Hors-ligne** | **A** — fait local |
| Établir ou modifier un planning | **En ligne** | — |

**Pourquoi la présence doit fonctionner hors-ligne** : une femme de chambre prend son service dans les étages, un technicien au sous-sol. Le pointage ne peut pas dépendre de la couverture réseau — sinon il se fait sur papier et se perd.

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Établir un planning | Chef de service, gouvernante, chef de réception |
| Valider un planning | Directeur — refusé si l'effectif minimum n'est pas couvert |
| Consulter son propre planning | Chaque collaborateur |
| Enregistrer sa présence | Chaque collaborateur |
| Consulter les présences d'un service | Chef de service |
| Consulter les effectifs consolidés | Responsable RH groupe, direction |

---

## Écarts avec le code actuel

> **Le module n'existe pas.** Aucun domaine, aucune table, aucun planning, aucune présence.

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M35-É1** | Aucun **planning de service**. Conséquence directe : [M15-É4](M15-housekeeping.md#écarts-avec-le-code-actuel) — le plan de nettoyage ne peut pas tenir compte de l'effectif disponible | **Élevée** | Tranché — M35-1 |
| **M35-É2** | Aucune **présence**, donc aucun rattachement fiable d'une session de caisse à un shift | **Moyenne** | Tranché — M35-6, M35-9 |
| **M35-É3** | Aucun **effectif minimum** ni contrôle à la validation du planning | **Moyenne** | Tranché — M35-3 |
| **M35-É4** | Aucun **collaborateur mutualisé** au niveau groupe | **Faible** | Tranché — M35-10 |

---

## Zones ouvertes

**Q1 — Le pointage est-il déclaratif ou contrôlé ?** Un pointage déclaratif sur mobile est simple mais falsifiable ; un pointage contrôlé — badge, terminal fixe, position — est plus fiable mais plus lourd et socialement sensible. *Ma recommandation : déclaratif sur terminal enrôlé, ce qui trace l'appareil et le lieu sans surveillance individuelle.* [ET-19](../niveau-etablissement/README.md#terminaux) fournit déjà cette trace.

**Q2 — Comment planifier un collaborateur mutualisé sans double affectation ?** Son planning est établi par établissement (M35-11), mais rien n'empêche deux établissements de le planifier au même moment. *Ma recommandation : une **vue de charge consolidée au niveau groupe**, informative et non bloquante* — bloquer supposerait qu'un établissement contraigne l'autre, ce que le modèle interdit.

**Q3 — Quand réactiver le périmètre écarté ?** Congés et absences sont les premiers candidats : ils ont un effet direct sur le planning. *Ma recommandation : les réactiver dès que les plannings sont utilisés quotidiennement — pas avant.*
