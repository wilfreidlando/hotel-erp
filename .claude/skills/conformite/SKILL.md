---
name: conformite
description: Vérifier qu'un travail respecte le cadre du produit — isolation, hors-ligne, argent, permissions, états d'écran, fiche à jour. À utiliser avant de déclarer un travail terminé, ou pour auditer du code existant.
argument-hint: [module, fichier ou périmètre à vérifier]
---

# Vérification de conformité

Périmètre : **$1**

Vérifier dans cet ordre. **Arrêter et signaler dès qu'un point bloquant échoue** — inutile de continuer.

---

## Bloquant — un échec ici arrête tout

| # | Vérification | Référence |
|---|---|---|
| **B1** | Toute donnée d'exploitation porte son **établissement propriétaire** | P1 |
| **B2** | L'isolation est appliquée à **deux niveaux indépendants**, et **un test prouve qu'un accès croisé échoue** | C11, C27 |
| **B3** | Aucun **mécanisme transversal** ne neutralise le cloisonnement | X2 |
| **B4** | Si un domaine **écrit en local** : son **point de remontée existe** et les cinq preuves sont faites | D-038 |
| **B5** | Toute opération financière est **idempotente**, jamais résolue par écrasement | P7 |

---

## Métier

| # | Vérification |
|---|---|
| M1 | Chaque règle implémentée correspond à une **règle numérotée** de la fiche |
| M2 | La règle vit dans une unité **testable sans interface et sans réseau** |
| M3 | La règle n'est implémentée **qu'une fois** |
| M4 | Un **test démontre** chaque règle touchée |
| M5 | Aucune règle **introduite par déduction** sans arbitrage |
| M6 | Aucune **condition sur l'identité** d'un établissement, groupe ou marque |
| M7 | Aucune règle **variable d'un hôtel à l'autre codée en dur** |

---

## Données

| # | Vérification |
|---|---|
| D1 | Le **test d'appartenance** a été appliqué — famille A, B, C ou D |
| D2 | Aucun **solde écrit directement** — des faits, un calcul |
| D3 | Décimales et arrondi issus de la **devise** |
| D4 | Données client et financières : **jamais de suppression physique** |
| D5 | Données sensibles **chiffrées**, consultation **journalisée** |

---

## Permissions

| # | Vérification |
|---|---|
| P1 | Le **périmètre** est correct : plateforme, groupe ou établissement |
| P2 | Un test prouve la **non-transitivité** |
| P3 | Rôle issu du **catalogue fermé**, affiné par **retrait** seulement |
| P4 | Aucune **auto-attribution**, aucune **auto-validation** |
| P5 | Attribution et révocation **journalisées** |

---

## Hors-ligne

| # | Vérification |
|---|---|
| O1 | La **classe de risque** est identifiée — A, B ou C |
| O2 | La stratégie de conflit découle de la **classe**, pas du module |
| O3 | Une opération n'est **retirée de la file qu'après confirmation** serveur |
| O4 | Un **échec de remontée est visible** de l'utilisateur et de l'exploitant |
| O5 | L'écran porte l'**indicateur de synchronisation** |
| O6 | Les opérations de **classe B sont revalidées**, avec rejet présenté |

---

## Écrans

| # | Vérification |
|---|---|
| E1 | Les **six états** sont traités |
| E2 | L'écran appartient à **une seule surface** |
| E3 | Il ne change pas de comportement selon le **niveau** de l'utilisateur |
| E4 | **Aucune chaîne en dur**, **aucun montant en dur** |
| E5 | Si terminal : cibles tactiles, action principale, pas de tableau horizontal, confirmation |
| E6 | Un chiffre consolidé affiche **période, périmètre, devise** |

---

## Documentation

| # | Vérification |
|---|---|
| Doc1 | La **fiche module est à jour** — dans le même lot |
| Doc2 | Les **écarts corrigés** sont retirés, les **écarts découverts** ajoutés |
| Doc3 | Toute décision d'architecture a son **ADR**, écrit **avant** le code |
| Doc4 | Tout arbitrage de cadrage est au **journal** |
| Doc5 | Le **vocabulaire du glossaire** est respecté |

---

## Restitution

Rendre compte ainsi, et pas autrement :

1. **Points bloquants échoués** — s'il y en a, c'est la seule chose qui compte
2. **Points échoués par catégorie**, avec pour chacun : ce qui manque, et la référence de la règle
3. **Ce qui est conforme** — le dire, brièvement. Un audit qui ne relève que les défauts est un audit qu'on cesse de lire
4. **Verdict** : conforme · conforme avec réserves · non conforme

Ne pas proposer de correction dans le même souffle : la vérification et la correction sont deux temps distincts.
