# M37 — RSE & développement durable

> ## ⏹ Hors périmètre
> Ses deux éléments utiles sont **réaffectés** ailleurs ([D-037](../../00-vision/journal-decisions.md#d-037--périmètre-des-modules-transverses--trois-réductions-deux-reports-une-priorité)).
> Aucun développement n'est engagé sur ce module.

> **Statut** : lot 15 — soumis à validation

---

## Objectif d'origine

> Suivre et valoriser l'engagement environnemental et social de l'établissement, comme critère de choix pour la clientèle et pour les certifications.

## Pourquoi il est hors périmètre

| Raison | Détail |
|---|---|
| **Faible poids commercial sur le marché cible** | Les certifications environnementales ne sont pas, aujourd'hui, un critère déterminant de choix d'un hébergement au Cameroun. Elles le sont sur les marchés européens et pour une clientèle affaires internationale |
| **Aucune dépendance** | Aucun module d'exploitation n'a besoin de M37 pour fonctionner |
| **Aucune obligation réglementaire connue** | À la différence de la fiche de police ou de la facturation |
| **Ses éléments utiles relèvent d'ailleurs** | Voir la réaffectation ci-dessous — ce qui reste après réaffectation est de la communication, pas de l'exploitation |

## Réaffectation de ses éléments utiles

C'est le cœur de cette fiche : **rien de ce qui sert n'est perdu**, mais rien n'est rangé au mauvais endroit.

| Élément d'origine | Réaffecté à | Pourquoi |
|---|---|---|
| **Suivi des consommations d'eau et d'énergie** | [M40](M40-business-intelligence.md#indicateurs-attendus), règle M40-14 | Ce n'est pas de la RSE, c'est du **contrôle de gestion**. Sur un marché où les coupures imposent des groupes électrogènes, le coût énergétique est un poste de charge majeur — le suivre a une valeur économique immédiate, indépendamment de toute démarche environnementale |
| **Option « je refuse le changement de linge quotidien »** | [M25](M25-preferences-client.md) et [M15](M15-housekeeping.md), règle M15-15 | C'est une **préférence client** qui produit une **consigne de housekeeping**. Elle n'a pas besoin d'un module pour exister |
| **Reporting RSE consolidé groupe** | [M40](M40-business-intelligence.md) si réactivé | Une consolidation de plus, sans mécanisme propre |

## Règles suspendues

Conservées pour être réactivables telles quelles.

| # | Règle suspendue | Source |
|---|---|---|
| **M37-1** | Suivi des certifications environnementales et de leur validité | Specs V1 M37 |
| **M37-2** | Une certification affichée doit être **adossée à un justificatif valide et à jour** dans le système documentaire | Specs V1 M37 |
| **M37-3** | Valorisation de l'impact du refus de changement de linge auprès du client | Specs V1 M37 |
| **M37-4** | Reporting RSE consolidé pour le groupe | Specs V1 M37 |

---

## Ce que la réactivation exigerait

| # | Exigence | Module porteur |
|---|---|---|
| **M37-R1** | Un suivi de consommations par fluide, par période et par établissement | [M40](M40-business-intelligence.md) — partiellement couvert par M40-14 |
| **M37-R2** | Un référentiel de certifications avec dates de validité et justificatifs archivés | [M39](M39-gestion-documentaire.md) |
| **M37-R3** | Une alerte à l'approche de l'expiration d'une certification | [M41](M41-notifications.md) |
| **M37-R4** | Une restitution client de l'impact | Suppose un canal vers le client — voir [D-029](../../00-vision/journal-decisions.md#d-029--le-client-hébergé-ne-se-connecte-pas-au-système) |

**Le point à retenir** : une fois M40-14 et M15-15 livrés, la réactivation de M37 se réduit à **un référentiel de certifications et une alerte d'expiration**. C'est peu — ce qui confirme que M37 était surtout un regroupement thématique, pas un module fonctionnel.

---

## Comportement hors-ligne

**Sans objet.**

---

## Écarts avec le code actuel

> **Le module n'existe pas — c'est conforme à la décision.**

Deux points de vigilance sur les éléments réaffectés :

| # | Point de vigilance | Statut |
|---|---|---|
| **M37-É1** | Le suivi des consommations d'eau et d'énergie est porté par M40-14 et **n'existe pas** | Ouvert — [M40-É8](M40-business-intelligence.md#écarts-avec-le-code-actuel) |
| **M37-É2** | L'option de refus du changement de linge est portée par M15-15 et **n'est pas transmise** au housekeeping | Ouvert — [M15-É5](M15-housekeeping.md#écarts-avec-le-code-actuel) |

---

## Zones ouvertes

**Q1 — Quand reconsidérer ?** Deux déclencheurs possibles : une clientèle affaires internationale exigeant une certification, ou une réglementation locale imposant un reporting environnemental. *Ma recommandation : réévaluer à l'apparition de l'un des deux, pas avant.*

**Q2 — Le suivi énergétique mérite-t-il d'aller plus loin que M40-14 ?** Sur un marché à coupures fréquentes, le coût du carburant d'un groupe électrogène est un poste significatif et mal maîtrisé. Un suivi fin — consommation par période, coût au kilowattheure, part de l'autoproduction — aurait une **valeur économique réelle**, très supérieure à sa valeur RSE. *Ma position : c'est le seul élément de M37 qui mériterait d'être creusé, et il relève du contrôle de gestion.* **À évaluer avec les premiers exploitants.**
