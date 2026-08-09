# Briefing d'agent — comment ouvrir et conduire une session

> **Pour qui** : toi, quand tu ouvres une session avec un assistant pour faire avancer le produit.
> **Ce que ça contient** : des prompts prêts à copier, le déroulé d'une session, et ce qui doit l'arrêter net.

---

## 1. Le prompt d'ouverture — à copier tel quel

Remplace `[N]` par le numéro du chantier. Rien d'autre à modifier.

```
Tu interviens sur un ERP hôtelier multi-tenant et hors-ligne, marché cible
le Cameroun. Le produit n'est pas en production.

AVANT TOUTE CHOSE, lis dans cet ordre :
  1. docs/README.md
  2. docs/00-vision/principes-directeurs.md — 14 règles non négociables
  3. docs/04-glossaire.md — vocabulaire figé
  4. docs/05-execution/plan.md — où on en est
  5. docs/02-architecture/conventions.md

Puis restitue-moi en cinq phrases : ce qu'est le produit, ses trois niveaux,
l'écart le plus grave du code aujourd'hui, ce que dit le chantier [N], et ce
que tu comptes faire. Je valide avant que tu touches quoi que ce soit.

RÈGLE QUI PRIME SUR TOUT : la documentation docs/ fait foi. Un écart entre
le code et une fiche module est un défaut du CODE, jamais une mise à jour
de la fiche. Le code existant a été produit sans gouvernance et ne respecte
pas le métier voulu — lis-le pour comprendre le comportement actuel, jamais
pour en déduire une règle.

Tu ne tranches JAMAIS seul une ambiguïté métier. Tu signales, tu proposes
des options argumentées, j'arbitre.

Ouvre le chantier [N] du plan d'exécution.
```

**Pourquoi la restitution en cinq phrases** : c'est le seul moyen fiable de savoir si l'agent a réellement lu le cadre ou s'il a survolé. S'il se trompe sur les trois niveaux ou sur l'écart le plus grave, **il n'a pas lu** — recommence, ne le laisse pas coder.

---

## 2. Le déroulé d'une session

```
1. LECTURE          docs/ dans l'ordre + la fiche du module concerné
                    │
2. RESTITUTION      cinq phrases → tu valides
                    │
3. CADRAGE          l'agent identifie les règles numérotées concernées
                    │  ambiguïté ? → il s'arrête et te demande
                    ▼
4. TRAVAIL          skill /module ou /ecran selon la nature
                    │
5. PREUVE           un test par règle touchée + la preuve attendue du chantier
                    │
6. MISE À JOUR      fiche module + docs/05-execution/plan.md, MÊME LOT
                    │
7. CLÔTURE          skill /conformite + rapport (voir §4)
```

**L'étape 6 est celle qui périme le cadre quand elle saute.** Si l'agent te dit « je mettrai la doc à jour après », c'est déjà trop tard.

---

## 3. Les six phrases à retenir pour reprendre la main

Quand tu doutes de ce que fait l'agent, l'une de ces six phrases suffit :

| Situation | Ce que tu dis |
|---|---|
| Il code sans avoir lu | *« Restitue-moi le cadre en cinq phrases avant de continuer. »* |
| Il invente une règle métier | *« Cette règle vient d'où ? Fiche, numéro, source. »* |
| Il tranche une ambiguïté seul | *« Tu ne tranches pas. Donne-moi les options et le coût de chacune. »* |
| Il déclare fini | *« Passe /conformite et montre-moi la preuve attendue du chantier. »* |
| Il oublie la doc | *« La fiche module et le plan sont-ils à jour dans ce lot ? »* |
| Il propose un contournement | *« C'est un des cinq interdits. Lis separation-des-portails §5. »* |

---

## 4. Le rapport de clôture à exiger

Un chantier n'est pas fini parce que l'agent le dit. Exige ce rapport, dans cet ordre :

```
1. RÈGLES TOUCHÉES     numéro + fiche, pour chacune
2. PREUVE              la preuve attendue du chantier : satisfaite ou non
3. TESTS               ce qui a été écrit, ce qui passe, ce qui échoue
4. ÉCARTS FERMÉS       ceux du plan, nommément
5. ÉCARTS DÉCOUVERTS   nouveaux, ajoutés à la fiche du module concerné
6. ARBITRAGES          ceux qui t'attendent, avec options et recommandation
7. DOC MISE À JOUR     fiches modifiées + état du chantier dans le plan
```

**Si le point 2 n'est pas satisfait, le chantier n'est pas clos.** Peu importe que le code marche.

---

## 5. Les sept pièges propres à ce produit

Ce sont les erreurs que les assistants commettent **sur ce produit précisément**. Elles paraissent toutes raisonnables sur le moment.

| # | Piège | Ce qu'il faut dire |
|---|---|---|
| **1** | *« Le responsable de groupe est forcément admin de ses hôtels, c'est plus simple »* | Un rôle groupe n'accorde **jamais** de droit d'exploitation. P4 |
| **2** | *« On crée un établissement siège pour ranger les données transverses »* | Le groupe ne possède **aucune** donnée d'exploitation. P2 |
| **3** | *« On met un drapeau qui laisse passer le support »* | L'accès éditeur est une **habilitation temporaire**, pas un contournement. D-012 |
| **4** | Employer « tenant » pour le groupe | **Tenant = établissement**, toujours. C'est la dérive n° 1 |
| **5** | Décimales figées à deux, devise par défaut européenne | Décimales et arrondi sont des **propriétés de la devise**. Franc CFA : aucune décimale, arrondi au multiple de 25 |
| **6** | Ouvrir une écriture locale sans point de remontée | **Interdit absolu.** C'est le défaut D-038, qui détruit de la donnée |
| **7** | Écrire un solde plutôt qu'un fait | Le module Stocks montre la bonne façon. C'est le modèle à reprendre partout |

**Imprime cette table ou garde-la à portée.** Ce sont les sept phrases qui reviendront.

---

## 6. Ce qui doit arrêter net une session

L'agent doit s'arrêter **et te demander**, pas décider. Si tu le vois passer outre, reprends la main immédiatement.

| # | Situation |
|---|---|
| **1** | Une **règle métier ambiguë** ou absente des fiches |
| **2** | Une **décision d'architecture** non couverte par un ADR existant |
| **3** | Un écart qui demande de **modifier une fiche module** — donc de rouvrir un arbitrage |
| **4** | Une modification de **`specs/`** — le garde-fou l'escalade automatiquement |
| **5** | Un chantier dont **le prérequis externe manque** — avis comptable, avis juridique |
| **6** | La découverte d'un **écart critique nouveau** |

---

## 7. Prompt de reprise — quand une session a été interrompue

```
Session interrompue. Avant de reprendre :

1. Lis docs/05-execution/plan.md et dis-moi quel chantier est en cours.
2. Lis le dernier commit (git log -1) et dis-moi ce qui a été fait.
3. Compare : la fiche module et l'état du chantier sont-ils cohérents
   avec le code ? S'ils divergent, c'est là qu'on reprend — on remet
   la doc en phase AVANT de continuer le code.
4. Puis dis-moi ce qui reste à faire pour satisfaire la preuve attendue.

Ne reprends pas le code tant que je n'ai pas validé ton constat.
```

---

## 8. Prompt de vérification croisée — faire auditer un agent par un autre

Le garde-fou le plus efficace, et le moins coûteux. À utiliser quand un chantier est déclaré fini.

```
Tu ne codes pas. Tu vérifies.

Un autre agent a travaillé sur le chantier [N]. Lis :
  · docs/05-execution/plan.md — la preuve attendue du chantier
  · les fiches modules concernées
  · git diff sur le travail réalisé

Puis passe le skill /conformite sur ce périmètre.

Rends-moi : les points bloquants échoués d'abord, puis les autres par
catégorie, puis ce qui est conforme, puis un verdict — conforme,
conforme avec réserves, ou non conforme.

Ne propose aucune correction. Vérifier et corriger sont deux temps
distincts.
```

**Pourquoi ça marche** : un agent qui vérifie le travail d'un autre n'a aucun attachement à ce qui a été écrit. Il trouve ce que le premier a laissé passer.

---

## 9. Ce que l'agent a déjà à disposition

Il n'a pas besoin que tu le lui rappelles — le cadre est chargé automatiquement. Mais sache que ça existe, pour pouvoir le lui demander :

| Ressource | Ce que c'est |
|---|---|
| `CLAUDE.md` | Chargé à chaque session — instructions, interdits, les trois questions de clôture |
| `.claude/rules/` | Chargées **selon les fichiers touchés** — service, interfaces, documentation |
| `/module` | Travailler un module métier de bout en bout |
| `/ecran` | Créer ou reprendre un écran |
| `/adr` | Formaliser une décision **avant** de coder |
| `/conformite` | Vérifier avant de déclarer terminé |
| `/frontend-design` | Concevoir une direction visuelle — avant un écran nouveau |
| `/webapp-testing` | Piloter et vérifier l'application dans un navigateur |
| Hooks | Écriture dans `specs/` escaladée · chantier en cours affiché à l'ouverture · rappel de clôture en fin de tâche |

---

## 10. L'ordre dans lequel ouvrir les chantiers

Repris du [plan](plan.md), avec ce qui bloque chacun.

| # | Chantier | Prêt ? |
|---|---|---|
| **0** | Garde-fous mécaniques | ✅ **Prêt** — aucun prérequis |
| **2** | Chambre occupée non attribuable | ✅ Prêt — le moins coûteux des critiques |
| **1** | Isolation de la fiche client | ✅ Prêt |
| **5** | Circuit de remontée hors-ligne | ✅ Prêt |
| **8** | Règles métier hors des points d'entrée | ✅ Prêt |
| **12** | Direction visuelle et échelles | ✅ Prêt — direction arrêtée en D-041 |
| **7** | Niveau Groupe | ✅ Prêt — mais lourd, à découper |
| **3** | Devise, décimales et arrondi | ⏳ **Avis comptable** — arrondi par facture ou par folio ? |
| **6** | Gestion documentaire | ⏳ **Avis juridique** — catégories et durées de conservation |
| **10** | Déversement comptable | ⏳ **Avis comptable** — référentiel et format d'export |
| **4, 9, 11, 13, 14** | — | Dépendent des précédents |

**Si tu ne sais pas par où commencer** : chantier **0**, puis **2**. Le premier empêche de recréer de la dette, le second corrige un risque d'exploitation réel pour un coût minime.

---

## Documents liés

- [Plan d'exécution](plan.md) — les 15 chantiers et leur état
- [Vérifications automatiques](verifications-automatiques.md) — contenu du chantier 0
- [Définition de terminé](../03-developpement/definition-of-done.md) · [Onboarding](../ONBOARDING.md)
