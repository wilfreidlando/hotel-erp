# M32 — Comptabilité générale

> **Statut** : lot 14 — soumis à validation
> **⚠ Périmètre arbitré** : le produit **alimente** la comptabilité, il ne **tient** pas les livres ([D-036](../../00-vision/journal-decisions.md#d-036--la-comptabilité-alimente-un-logiciel-externe-elle-ne-tient-pas-les-livres))
> **Prérequis** : [M30](M30-facturation.md), [M31](M31-caisse.md), [M33](M33-achats.md)

---

## Objectif

> Faire en sorte qu'**aucune opération financière n'échappe au déversement comptable**, et remettre au comptable de l'établissement une matière **complète, tracée et exploitable** dans son propre logiciel.

**Le produit n'est pas un logiciel comptable** ([D-036](../../00-vision/journal-decisions.md#d-036--la-comptabilité-alimente-un-logiciel-externe-elle-ne-tient-pas-les-livres)). Il est la source qui alimente celui du client ou de son cabinet.

## Niveaux concernés

**Établissement uniquement.** Chaque établissement tient sa comptabilité. Le groupe **consolide** les états financiers ; il ne tient pas de comptabilité propre — sauf si le groupe est lui-même une entité juridique avec sa propre activité, ce qui sort du périmètre de ce module ([P2](../../00-vision/principes-directeurs.md#p2--le-groupe-fédère-il-ne-possède-pas)).

---

## Règles métier

### Déversement

| # | Règle | Source |
|---|---|---|
| **M32-1** | Les opérations de **facturation, caisse et achats** sont déversées **automatiquement** en comptabilité, selon un plan comptable paramétré | Specs V1 M32, confirmé |
| **M32-2** | Le déversement est **exhaustif** : aucune opération financière ne reste hors comptabilité | Déduit de M32-1, à valider |
| **M32-3** | Le **plan comptable** appliqué reste cohérent avec la réglementation du pays d'exploitation | Specs V1 M32, confirmé |
| **M32-4** | Chaque écriture référence l'**opération d'origine**, permettant de remonter de l'écriture au séjour ou à la facture | Déduit de [P3](../../00-vision/principes-directeurs.md#p3--toute-donnée-consolidée-est-traçable-jusquà-son-établissement), à valider |
| **M32-5** | La **ligne d'arrondi** dispose de son propre compte, distinct des remises et des suppléments | Tranché — [D-032](../../00-vision/journal-decisions.md#d-032--arrondi-monétaire-au-multiple-de-25-en-franc-cfa) |

### Immutabilité

| # | Règle | Source |
|---|---|---|
| **M32-6** | **Aucune écriture validée ne peut être supprimée.** Seule une écriture de correction peut être passée | Specs V1 M32, confirmé |
| **M32-7** | Une écriture validée ne peut être modifiée | Tranché — [P8](../../00-vision/principes-directeurs.md#p8--rien-ne-disparaît) |
| **M32-8** | Une période comptable **close** n'accepte plus d'écriture. Une régularisation passe par la période ouverte | Déduit du métier, à valider |

### Restitution et export

| # | Règle | Source |
|---|---|---|
| **M32-9** | L'**export** vers le logiciel comptable du client est **complet, rejouable et au format standard** du référentiel applicable | Tranché — [D-036](../../00-vision/journal-decisions.md#d-036--la-comptabilité-alimente-un-logiciel-externe-elle-ne-tient-pas-les-livres) |
| **M32-10** | Les comptes **clients et fournisseurs** sont suivis individuellement | Specs V1 M32, confirmé |
| **M32-11** | Le **lettrage** rapproche les écritures d'un compte auxiliaire | Déduit du code, confirmé conforme aux usages |
| **M32-12** | Une **consultation** des écritures — par journal, par compte, par période — est disponible pour vérifier le déversement. Ce n'est pas un état légal | Tranché — D-036 |
| **M32-13** | Un **intervenant comptable externe** dispose d'un accès en consultation et en export, **sans droit d'écriture** | Tranché — D-036 |

**Hors périmètre, en application de [D-036](../../00-vision/journal-decisions.md#d-036--la-comptabilité-alimente-un-logiciel-externe-elle-ne-tient-pas-les-livres)** : états légaux et liasse fiscale · déclarations · rapprochement bancaire complet · immobilisations et amortissements · budgets prévisionnels. Ces fonctions restent documentées dans les cahiers des charges et pourront être reprises sans reprise du déversement, qui en est le prérequis.

### Provisions

| # | Règle | Source |
|---|---|---|
| **M32-15** | La **dette de points de fidélité** est provisionnée | Tranché — [M26](M26-fidelite.md#liaisons) |
| **M32-16** | Les **créances douteuses** sont provisionnées avant passage en perte | Déduit de [M30-23](M30-facturation.md#paiement-et-créances), à valider |

---

## Données manipulées

| Entité | Rôle |
|---|---|
| **Plan comptable** | Comptes disponibles, avec leur type |
| **Journal** | Regroupement d'écritures par nature : ventes, achats, caisse, banque, opérations diverses |
| **Écriture** | Mouvement débit-crédit équilibré, référençant son opération d'origine |
| **Lettrage** | Rapprochement d'écritures d'un compte auxiliaire |
| **Période comptable** | Exercice ou mois, avec son état ouvert ou clos |
| **Rapprochement bancaire** | Correspondance entre relevé et écritures |
| **Immobilisation** | Bien amortissable et son plan d'amortissement |
| **Budget** | Prévision par compte et par période |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M32 ← M30 | Facturation | Ventes, avoirs, créances, provisions |
| M32 ← M31 | Caisse | Mouvements et écarts de caisse |
| M32 ← M33 | Achats | Factures fournisseurs, règlements |
| M32 ← M34 | Stocks | Valorisation, écarts d'inventaire |
| M32 ← M26 | Fidélité | Provision de la dette de points |
| M32 ← M35 | RH | Éléments de paie |
| M32 ← M6 | Configuration | Plan comptable, taxes |
| M32 → M5 | Intégrations | Export vers un logiciel externe |
| M32 → M40 | BI | États financiers, marge, rentabilité |
| M32 → Groupe | — | Consolidation des états financiers |

---

## Comportement hors-ligne

**En ligne strictement** ([offline §5.4](../../02-architecture/offline-powersync.md#54-modules-strictement-en-ligne)).

**Justification, et elle est catégorique** : **aucune écriture comptable ne doit naître hors du contrôle du serveur.** Une écriture est un acte engageant, soumis à un plan comptable, à un équilibre débit-crédit et à une période. Deux terminaux produisant des écritures hors-ligne sur la même période produiraient une comptabilité invérifiable.

**Ce que cela n'empêche pas** : les opérations d'exploitation qui **alimenteront** la comptabilité — facture, encaissement, consommation — fonctionnent hors-ligne. Le déversement comptable se fait à la reconnexion, à partir d'opérations déjà idempotentes. La comptabilité est **en aval**, jamais sur le chemin critique de l'exploitation.

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Consulter les états | Comptable, directeur financier, direction |
| Passer une écriture manuelle | Comptable — **motif obligatoire** |
| Valider une écriture | Comptable |
| Lettrer | Comptable |
| Rapprocher la banque | Comptable, directeur financier |
| **Clore une période** | Directeur financier — **irréversible, tracé** |
| Paramétrer le plan comptable | Directeur financier — **action sensible** |
| Exporter | Comptable |
| Consolider au niveau groupe | Contrôleur de gestion groupe — **en lecture** |

---

## Écarts avec le code actuel

> **Le module est à l'état d'amorce** : un plan de comptes, un journal, un lettrage et trois actions. L'essentiel manque.

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M32-É1** | **Le déversement n'est établi que pour la facturation. Caisse, achats et stocks ne déversent pas.** C'est l'écart le plus grave du module : une comptabilité incomplète donne une fausse assurance | **Critique** | Tranché — M32-1, M32-2 |
| **M32-É2** | Aucun **export** vers un logiciel externe — le livrable central de [D-036](../../00-vision/journal-decisions.md#d-036--la-comptabilité-alimente-un-logiciel-externe-elle-ne-tient-pas-les-livres) | **Élevée** | Tranché — M32-9 |
| **M32-É3** | Aucune **période comptable** ni clôture. Rien n'empêche d'écrire sur un exercice passé | **Élevée** | Tranché — M32-8 |
| **M32-É4** | Aucune **consultation** des écritures permettant de vérifier le déversement | **Moyenne** | Tranché — M32-12 |
| **M32-É5** | Aucun rôle d'**intervenant comptable externe** en consultation seule | **Moyenne** | Tranché — M32-13 |
| **M32-É7** | Aucune **provision** : ni dette de fidélité, ni créances douteuses | **Moyenne** | Tranché — M32-15, M32-16 |
| **M32-É8** | L'**immutabilité** d'une écriture validée n'est pas garantie structurellement | **Élevée** | Tranché — M32-6, M32-7 |
| **M32-É9** | Aucun compte dédié à la **ligne d'arrondi** | **Moyenne** | Tranché — M32-5 |

**Ce qui est conforme** : un **plan de comptes** avec typage · un **journal** avec ses natures · le **lettrage**, qui est une brique difficile et bien vue · une action de passage d'écriture · une action de génération d'écritures depuis une facture.

---

## Zones ouvertes

**Q1 — Quel référentiel comptable ?** Le Cameroun applique le référentiel comptable de l'espace économique auquel il appartient. Le plan de comptes, les états obligatoires et le format des déclarations en découlent. **À faire établir par un comptable local avant toute mise en production** — c'est le prérequis de tout le module, et je ne consigne ici aucune donnée chiffrée pour la même raison qu'en [D-027](../../00-vision/journal-decisions.md#d-027--premier-marché--le-cameroun).

*Question tranchée* : le produit **alimente** la comptabilité, il ne la tient pas ([D-036](../../00-vision/journal-decisions.md#d-036--la-comptabilité-alimente-un-logiciel-externe-elle-ne-tient-pas-les-livres)). Le raccordement prime sur la profondeur : compléter le déversement de la caisse, des achats et des stocks passe avant toute fonction comptable nouvelle.

**Q2 — Quel format d'export ?** Il dépend des logiciels réellement utilisés par les cabinets comptables locaux. *Ma recommandation : un format tabulaire standard et documenté, plus un ou deux formats natifs des logiciels les plus répandus sur le marché cible.* **À établir par enquête auprès des premiers clients.**

**Q3 — Quelle fréquence de déversement ?** En temps réel à chaque opération, ou par lot quotidien ? *Ma recommandation : écriture produite en temps réel, export par lot à la demande* — cela garantit l'exhaustivité sans imposer un rythme au comptable.
