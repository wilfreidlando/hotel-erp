# Définition de terminé

> **Statut** : lot 19 — soumis à validation
> **Usage** : à parcourir **avant de déclarer un travail fini**, pas après

---

## Pourquoi cette liste existe

Un travail « qui marche » n'est pas un travail terminé. Sur ce produit, quatre choses sont systématiquement oubliées et coûtent cher à rattraper : **l'isolation**, **le hors-ligne**, **les états d'écran**, et **la mise à jour de la fiche module**.

Cette liste est courte volontairement. Chaque point est vérifiable.

---

## 1. Toujours — quel que soit le travail

| # | Vérification |
|---|---|
| **1.1** | La **fiche module** est à jour, **dans le même lot** ([C37](../02-architecture/conventions.md#9-gouvernance-du-travail)) |
| **1.2** | Toute règle métier ajoutée porte son **numéro** et sa **source** dans la fiche |
| **1.3** | Le **vocabulaire du glossaire** est respecté, y compris dans le code ([C1](../02-architecture/conventions.md#2-le-vocabulaire-fait-loi)) |
| **1.4** | Aucune **condition sur l'identité** d'un établissement, d'un groupe ou d'une marque ([C38](../02-architecture/conventions.md#10-les-interdits)) |
| **1.5** | Aucune **règle qui varie d'un hôtel à l'autre** codée en dur — elle est du paramétrage |
| **1.6** | Toute décision d'architecture nouvelle a son **ADR, écrit avant le code** |
| **1.7** | Toute décision de cadrage est au **journal des décisions** |

---

## 2. Dès qu'une donnée est touchée

| # | Vérification |
|---|---|
| **2.1** | La donnée a passé le **test d'appartenance** — famille A, B, C ou D ([multi-tenant §5](../02-architecture/multi-tenant.md#5-le-test-dappartenance)) |
| **2.2** | Si donnée d'exploitation : elle porte l'**établissement propriétaire** |
| **2.3** | L'**isolation est appliquée aux deux niveaux** — applicatif et stockage ([C11](../02-architecture/conventions.md#5-conventions-de-données)) |
| **2.4** | Un **test prouve qu'un accès croisé échoue** ([C27](../02-architecture/conventions.md#8-ce-qui-doit-être-prouvé-par-des-tests)) |
| **2.5** | Données client ou financières : **jamais de suppression physique** |
| **2.6** | Données personnelles sensibles : **chiffrées**, consultation **journalisée** |
| **2.7** | Montants : **décimales et arrondi issus de la devise**, jamais constants ([C16](../02-architecture/conventions.md#5-conventions-de-données)) |
| **2.8** | Un solde n'est **jamais écrit** — on écrit un fait, on calcule le solde ([C15](../02-architecture/conventions.md#5-conventions-de-données)) |

---

## 3. Dès qu'une règle métier est touchée

| # | Vérification |
|---|---|
| **3.1** | La règle vit dans une unité **testable sans interface et sans réseau** ([C7](../02-architecture/conventions.md#4-où-vit-une-règle-métier)) |
| **3.2** | Le point d'entrée **valide, délègue, restitue** — il ne décide pas |
| **3.3** | La règle n'est implémentée **qu'une fois** — pas une par niveau, pas une par surface |
| **3.4** | Un test **démontre la règle numérotée** de la fiche |
| **3.5** | Un refus produit une erreur **explicite, en langage métier**, avec un **code stable** |
| **3.6** | L'action émet son **événement métier**, avec l'horodatage du **fait** |
| **3.7** | Si l'action est sensible : elle est **journalisée** avec auteur, terminal et motif |
| **3.8** | Si un **seuil** s'applique : le dépassement met l'action **en attente**, il ne la bloque pas |

---

## 4. Dès qu'une opération financière est touchée

| # | Vérification |
|---|---|
| **4.1** | L'opération porte une **clé d'idempotence** |
| **4.2** | Un test prouve que **rejouer produit le même état final** |
| **4.3** | **Aucune résolution de conflit par écrasement** |
| **4.4** | Un document émis est **immuable** — la correction passe par un avoir |
| **4.5** | La **numérotation** ne peut ni trouer ni doubler, **y compris hors-ligne** |
| **4.6** | Un encaissement **non confirmé** n'est jamais compté comme encaissé |
| **4.7** | L'écriture **déverse en comptabilité** |

---

## 5. Dès que le hors-ligne est touché

> **Le point le plus systématiquement oublié.** Un domaine qui écrit en local sans remontée détruit de la donnée.

| # | Vérification |
|---|---|
| **5.1** | La **classe de risque** de chaque opération est identifiée — A, B ou C |
| **5.2** | La **stratégie de conflit** découle de la classe, pas du module |
| **5.3** | Le **point de remontée serveur existe** pour ce domaine ([O15](../02-architecture/offline-powersync.md#82-les-quatre-exigences-du-contrat)) |
| **5.4** | Une opération n'est **retirée de la file qu'après confirmation** du serveur |
| **5.5** | Un **échec de remontée est visible** de l'utilisateur et de l'exploitant |
| **5.6** | L'écran porte l'**indicateur de synchronisation** — état, file en attente, dernière réussite |
| **5.7** | **Les cinq preuves** du test de bout en bout sont faites ([offline §8.4](../02-architecture/offline-powersync.md#84-ce-que-doit-prouver-le-test-de-bout-en-bout)) |
| **5.8** | Les opérations de **classe B sont revalidées** à l'arrivée, avec rejet **présenté à l'utilisateur** |

**Règle bloquante** : si 5.3 n'est pas satisfait, **l'écriture locale ne s'ouvre pas**. Aucune exception ([D-038](../00-vision/journal-decisions.md#d-038--aucune-écriture-locale-sans-circuit-de-remontée-prouvé)).

---

## 6. Dès qu'un écran est touché

| # | Vérification |
|---|---|
| **6.1** | Les **six états** sont traités : chargement, vide, erreur, hors-ligne, droit refusé, données périmées ([ui-ux §4](ui-ux.md#4-les-états-obligatoires-de-tout-écran)) |
| **6.2** | L'état **vide** dit pourquoi, et quelle est l'action suivante |
| **6.3** | L'écran appartient à **une seule surface** et n'est atteignable que depuis elle |
| **6.4** | Il ne **change pas de comportement** selon le niveau de son utilisateur |
| **6.5** | **Aucune chaîne de texte en dur** — tout est traduisible ([U17](ui-ux.md#7-langue-montants-formats)) |
| **6.6** | **Aucun montant formaté en dur** avec deux décimales |
| **6.7** | Un chiffre consolidé affiche **période, périmètre et devise** |
| **6.8** | Les dates s'affichent dans le **fuseau de l'établissement** |
| **6.9** | **Aucun élément technique visible** : ni identifiant technique, ni code d'erreur, ni terme du métier du développeur |
| **6.10** | Un **état du système** est exprimé par sa **conséquence pour l'utilisateur**, jamais par son mécanisme |
| **6.11** | Le vocabulaire employé est celui du **métier hôtelier** — jargon hôtelier encouragé, jargon technique banni |

### Si l'écran est sur terminal

| # | Vérification |
|---|---|
| **6.12** | Cibles tactiles **dimensionnées pour un doigt ganté** |
| **6.13** | **Une action principale**, visuellement dominante, atteignable au pouce |
| **6.14** | **Aucun tableau à défilement horizontal** — des cartes |
| **6.15** | **Confirmation** avant toute action destructrice ou financière |
| **6.16** | **Jamais d'écran vide** parce que le réseau est tombé |
| **6.17** | Retour **immédiat** à chaque action, sans attente réseau |

---

## 7. Dès qu'une permission est touchée

| # | Vérification |
|---|---|
| **7.1** | Le **périmètre** est correct : plateforme, groupe ou établissement |
| **7.2** | Un test prouve la **non-transitivité** — un rôle groupe n'ouvre aucun accès d'exploitation |
| **7.3** | Le rôle vient du **catalogue fermé**. Un affinage se fait par **retrait**, jamais par ajout |
| **7.4** | Aucune **auto-attribution**, aucune **auto-validation** |
| **7.5** | L'attribution et la révocation sont **journalisées** |
| **7.6** | Aucun **contournement transversal** n'a été introduit |

---

## 8. Avant de déclarer terminé — les trois questions

À se poser dans cet ordre. Une réponse insatisfaisante suffit à ne pas livrer.

| # | Question |
|---|---|
| **1** | **Si le réseau tombe maintenant, que se passe-t-il ?** Écran vide, erreur, ou fonctionnement normal ? Et ce qui est écrit, où va-t-il ? |
| **2** | **Un autre établissement peut-il voir cette donnée ?** Si vous ne pouvez pas le prouver par un test, la réponse est peut-être oui |
| **3** | **Cette règle est-elle vérifiable sans ouvrir l'interface ?** Sinon, elle est au mauvais endroit |

---

## Documents liés

- [Conventions](../02-architecture/conventions.md) · [Cadrage UI/UX](ui-ux.md) · [Structure cible](structure-cible.md)
- [Hors-ligne](../02-architecture/offline-powersync.md) · [Multi-tenant](../02-architecture/multi-tenant.md) · [Permissions](../02-architecture/permissions.md)
