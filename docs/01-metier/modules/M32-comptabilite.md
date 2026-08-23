# M32 — Comptabilité générale

> **Statut** : Chantier 10 engagé le 23 août 2026 — facturation, règlement fournisseur, consultation et rôle d'intervenant externe livrés ; caisse, stocks et format d'export restent ouverts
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
| **M32-É1** | **Le déversement n'est établi que pour la facturation. Caisse, achats et stocks ne déversent pas.** C'est l'écart le plus grave du module : une comptabilité incomplète donne une fausse assurance | **Critique** | **Partiellement fermé (Chantier 10, 23 août 2026)** — voir note ⓐ |
| **M32-É2** | Aucun **export** vers un logiciel externe — le livrable central de [D-036](../../00-vision/journal-decisions.md#d-036--la-comptabilité-alimente-un-logiciel-externe-elle-ne-tient-pas-les-livres) | **Élevée** | Code présent et de nouveau atteignable (Chantier 10) — le **format** reste ouvert, voir note ⓑ et Q2 |
| **M32-É3** | Aucune **période comptable** ni clôture. Rien n'empêche d'écrire sur un exercice passé | **Élevée** | Tranché — M32-8, toujours ouvert |
| **M32-É4** | Aucune **consultation** des écritures permettant de vérifier le déversement | **Moyenne** | **Fermé (Chantier 10)** — voir note ⓒ |
| **M32-É5** | Aucun rôle d'**intervenant comptable externe** en consultation seule | **Moyenne** | **Fermé (Chantier 10, 23 août 2026)** — mécanisme D-021 §3 (retrait par utilisateur) exposé pour la première fois par un écran, voir note ⓔ |
| **M32-É7** | Aucune **provision** : ni dette de fidélité, ni créances douteuses | **Moyenne** | Tranché — M32-15, M32-16, toujours ouvert |
| **M32-É8** | L'**immutabilité** d'une écriture validée n'est pas garantie structurellement | **Élevée** | Tranché — M32-6, M32-7, toujours ouvert |
| **M32-É9** | Aucun compte dédié à la **ligne d'arrondi** | **Moyenne** | Tranché — M32-5, toujours ouvert |

**Ce qui est conforme** : un **plan de comptes** avec typage · un **journal** avec ses natures · le **lettrage**, qui est une brique difficile et bien vue · une action de passage d'écriture · une action de génération d'écritures depuis une facture.

### Chantier 10 (23 août 2026) — notes de clôture partielle

**ⓐ M32-É1 — facturation et règlement fournisseur déversent réellement, caisse et stocks restent ouverts.**

Avant ce chantier, **rien ne pouvait jamais avoir été déversé, pour aucun module** : le modèle `AccountingEntry` — référencé par l'action de génération, l'action de passage générique, le lettrage et le contrôleur — n'existait tout simplement pas comme classe PHP. Créé, en miroir exact de la migration déjà en place.

Une fois le modèle créé, la génération depuis la facturation (`GenerateInvoiceAccountingAction`) plantait encore : elle référençait un journal `'SALES'` et des comptes `'411'`/`'706'`/`'4457'` qui ne correspondent pas aux codes réellement semés par `AccountingJournalSeeder`/`ChartOfAccountsSeeder` (`'VE'`, `'411000'`/`'706000'`/`'445700'`). Corrigé.

Le listener qui déclenche cette génération à l'émission d'une facture (`PostInvoiceAccountingEntry`) déclarait `implements ShouldQueue` sur la queue `accounting` — **qu'aucun worker de ce dépôt (dev comme prod) n'écoute** (`--queue=default,notifications,exports`). Chaque facture émise produisait un job silencieusement jamais traité : **aucune écriture comptable n'a donc jamais été posée depuis l'écriture de cette classe**, y compris avant ce chantier. Passé en écoute synchrone (inline), sur le même précédent que [ADR-0029 §7](../../decisions/0029-stock-coupling-pos-minibar-maintenance.md) pour les listeners de décrément de stock (« aucune perte d'événement acceptable »).

Côté achats, le **règlement d'une facture fournisseur génère désormais une écriture** (M33-13) : nouvel événement `SupplierInvoicePaid` (`PaySupplierInvoiceAction` n'émettait jusqu'ici aucun événement), nouvelle action `GenerateSupplierPaymentAccountingAction` (débit 401000 Fournisseurs / crédit 512000 Banque — règlement B2B réputé bancaire par défaut faute de champ moyen de paiement sur `SupplierInvoice`, pas un taux inventé), nouveau listener inline (même correctif que ci-dessus, appliqué avant même sa première exécution).

Vérifié de bout en bout par exécution réelle (facture de séjour, check-out réel, écritures 411000/706000/445700 équilibrées et idempotentes ; règlement fournisseur, écritures 401000/512000 équilibrées).

**Restent fermés** : Caisse (M31) — la forme de l'écriture diffère selon qu'il s'agit d'une vente directe point de vente ou d'une charge déjà réglée sur folio, arbitrage non tranché, signalé sans être codé. Stocks (M34) — aucune correspondance compte comptable ↔ type de mouvement n'existe, à concevoir.

**ⓑ M32-É2 — l'export FEC est de nouveau exécutable, mais son format reste celui, français, de l'origine.** `AccountingController::exportFec()` produit un fichier au format FEC (BOI-CF-I-30, droit fiscal français), avec un SIREN factice codé en dur. Ce format préempte la question réellement ouverte en Q2 (« quel format d'export pour le Cameroun ? ») sans jamais avoir été arbitré comme tel — signalé comme **tension non résolue**, pas silencieusement conservé ni remplacé. La route est de nouveau exécutable (elle plantait sur toute valeur d'établissement, cf. ⓒ) mais son contenu ne doit pas être pris comme une réponse à Q2.

**ⓒ M32-É4 — la consultation (plan comptable, grand livre, balance, journal) est fermée : fonctionnelle et cloisonnée.** `AccountingController` (6 méthodes sur 7) résolvait l'établissement courant depuis un en-tête `X-Establishment-Id` fourni par l'appelant — une valeur absente ou vide faisait planter la requête (cast UUID PostgreSQL), et une valeur fournie n'était protégée d'une fuite inter-établissement que par le scope tenant global du modèle (`BelongsToTenant`), jamais explicitement par le contrôleur. `showJournal` ne filtrait même pas par établissement du tout. Les six méthodes lisent désormais l'établissement résolu par `ScopeToCurrentEstablishment` (`current_establishment_id`), à la place de l'en-tête ; `showJournal` filtre désormais explicitement, en défense en profondeur avec le scope global. Vérifié par exécution réelle (plan comptable, grand livre, balance retournent des données réelles et cohérentes avec les écritures posées).

**ⓓ M32-É5 (RBAC) — les sept routes de comptabilité sont désormais gardées par permission ; aucune n'était protégée avant ce chantier** (tout utilisateur établissement authentifié pouvait poser une écriture manuelle ou exporter le FEC). Vérifié par exécution réelle : rôle sans la permission → refus explicite ; rôle `accountant` → accès accordé.

**ⓔ M32-É5 (rôle externe) — fermé : le mécanisme existant (D-021 §3, retrait de permission par utilisateur) reçoit son premier écran, jamais construit avant ce chantier.** `EstablishmentRole::ACCOUNTANT`, tel que semé, porte des droits d'écriture (règlement, émission de facture, clôture de folio, relance de créance, passage d'écriture) — pas le rôle « lecture et export seuls » que M32-13 appelle. Plutôt que d'ouvrir le catalogue fermé de 25 rôles établissement (`EstablishmentRole`, D-021 : « aucun rôle supplémentaire ne peut être créé »), la réponse correcte est de RETIRER ces cinq permissions d'écriture pour un utilisateur précis, sans toucher au rôle catalogue (donc sans affecter les comptables internes) — c'est exactement à ça que sert le mécanisme d'override déjà écrit (`GrantPermissionOverrideAction`/`RevokePermissionOverrideAction`, routes `establishment/users/{id}/permission-overrides`) mais qu'**aucun écran, nulle part dans le dépôt, n'avait jamais appelé**. Ajouté : un panneau « Permissions » sur chaque rôle attribué dans `/identity` (Personnel → Utilisateurs → Rôles), listant les permissions du rôle avec un bouton Retirer/Restaurer par ligne, confirmation avant retrait (`ConfirmDialog`). Vérifié de bout en bout par exécution réelle (navigateur) : retrait d'une permission sur le rôle Réceptionniste d'un compte de test → confirmé absente du set effectif (`PermissionChecker::effectivePermissions()`) → restauration → confirmée de nouveau présente. Configuration recommandée pour un intervenant comptable externe : rôle `ACCOUNTANT`, overrides retirant `establishment.payment.record`, `establishment.payment.receivable.remind`, `establishment.invoice.issue`, `establishment.folio.close`, `establishment.accounting.post`.

**Bugs bloquants trouvés et fermés en vérifiant ⓔ** :
- `UsersClient` (`hotel-erp-web/packages/api-client/src/modules/users.ts`) : **tous** les endpoints (liste/lecture/création/modification/suppression d'utilisateur, mot de passe, rôles, invitations, sessions) appelaient un chemin sans le préfixe `establishment/` (`/users`, `/roles`, `/invitations`, `/sessions`) — aucune route serveur ne répond à ces chemins (404 systématique). L'onglet « Utilisateurs » de `/identity` était donc **entièrement inatteignable** avant ce correctif, pas seulement le nouveau panneau Permissions. Corrigé (préfixe `establishment/` restauré sur les 9 méthodes).
- `packages/api-client/src/modules/establishments.ts` référençait les types `EstablishmentRole`/`EstablishmentRolePermission` sans les importer — `npm run typecheck` échouait sur ce fichier depuis un temps indéterminé. Import manquant ajouté (les deux types existent et sont corrects dans `domain-types/src/establishment.ts`).
- **Dette signalée, non corrigée** : `establishment/roles` (GET) est enregistré deux fois dans `routes/api.establishment.php` — une première fois vers `RoleController::index` (catalogue simple), une seconde fois vers `EstablishmentRoleController::index` (catalogue + composition RBAC, D-046) dans le groupe de routes RBAC. Laravel retient la première déclaration : la seconde est **morte, jamais atteinte**. Sans conséquence pour ⓔ (qui consomme `RoleController::index`, le survivant) mais peut affecter `/identity/roles` (`RoleComposer`), qui consomme `EstablishmentsClient::listRoles()` visant la route ombragée — à vérifier avant de considérer cet écran fiable.

---

## Zones ouvertes

*Question tranchée* : **le référentiel comptable cible est le système comptable OHADA, zone CEMAC** — jamais le FEC français ([D-074](../../00-vision/journal-decisions.md#d-074--référentiel-comptable-cible--système-comptable-ohada-zone-cemac--jamais-le-fec-français)). Le plan de comptes exact, les états obligatoires et le format de déclaration détaillé restent à établir avec un comptable OHADA local avant toute mise en production — cette décision fixe le référentiel, pas les valeurs chiffrées elles-mêmes, pour la même raison qu'en [D-027](../../00-vision/journal-decisions.md#d-027--premier-marché--le-cameroun).

*Question tranchée* : le produit **alimente** la comptabilité, il ne la tient pas ([D-036](../../00-vision/journal-decisions.md#d-036--la-comptabilité-alimente-un-logiciel-externe-elle-ne-tient-pas-les-livres)). Le raccordement prime sur la profondeur : compléter le déversement de la caisse, des achats et des stocks passe avant toute fonction comptable nouvelle.

**Q2 — Quel format d'export ?** Il dépend des logiciels réellement utilisés par les cabinets comptables locaux. *Ma recommandation : un format tabulaire standard et documenté, plus un ou deux formats natifs des logiciels les plus répandus sur le marché cible.* **À établir par enquête auprès des premiers clients.**

**Q3 — Quelle fréquence de déversement ?** En temps réel à chaque opération, ou par lot quotidien ? *Ma recommandation : écriture produite en temps réel, export par lot à la demande* — cela garantit l'exhaustivité sans imposer un rythme au comptable.
