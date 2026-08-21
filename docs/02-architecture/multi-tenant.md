# Modèle multi-tenant — isolation et consolidation

> **Statut** : lot 2 — soumis à validation
> **Dernière mise à jour** : 8 août 2026
> **Fonde** : [P1](../00-vision/principes-directeurs.md#p1--létablissement-est-le-tenant), [P2](../00-vision/principes-directeurs.md#p2--le-groupe-fédère-il-ne-possède-pas), [P3](../00-vision/principes-directeurs.md#p3--toute-donnée-consolidée-est-traçable-jusquà-son-établissement), [P4](../00-vision/principes-directeurs.md#p4--un-droit-à-un-niveau-nen-accorde-jamais-un-autre), [P5](../00-vision/principes-directeurs.md#p5--trois-portails-trois-périmètres-cloisonnés)
> **Décisions applicables** : [D-006](../00-vision/journal-decisions.md#d-006--trois-niveaux-dautorité--la-marque-est-un-attribut-du-groupe), [D-007](../00-vision/journal-decisions.md#d-007--la-souscription-est-rattachée-au-groupe-et-porte-un-quota-détablissements), [D-008](../00-vision/journal-decisions.md#d-008--laccès-de-léditeur-aux-données-dexploitation-est-limité-au-support-tracé), [D-009](../00-vision/journal-decisions.md#d-009--guest-360--la-fiche-client-appartient-à-létablissement-le-groupe-tient-un-annuaire-de-correspondance)

---

## 1. Objet de ce document

Répondre à une seule question, de façon non ambiguë : **à qui appartient chaque donnée du système, et qui a le droit de la voir ?**

C'est le document que doit lire tout intervenant avant de créer la moindre donnée nouvelle. Une erreur d'appartenance ne se rattrape pas : elle se propage dans les écrans, dans les droits, dans les exports, et finit par obliger à reprendre le modèle.

---

## 2. Le modèle en une lecture

```
        ┌──────────────────────────────────────────────────────┐
        │  NIVEAU 1 — SUPER ADMIN (éditeur de la plateforme)   │
        │  Groupes clients · Plans · Souscriptions · Support   │
        └──────────────────────────────────────────────────────┘
                                 │  crée / valide
                                 ▼
        ┌──────────────────────────────────────────────────────┐
        │  NIVEAU 2 — GROUPE  (fédère, ne possède pas)         │
        │  Souscription + quota · Consolidation · RH groupe    │
        │  Annuaire de correspondance client                   │
        │  Marques (attribut de regroupement, pas un niveau)   │
        └──────────────────────────────────────────────────────┘
                    │                    │                │
                    ▼                    ▼                ▼
        ┌───────────────┐  ┌───────────────┐  ┌───────────────┐
        │ ÉTABLISSEMENT │  │ ÉTABLISSEMENT │  │ ÉTABLISSEMENT │
        │  = TENANT     │  │  = TENANT     │  │  = TENANT     │
        │               │  │               │  │               │
        │ Réservations  │  │ Réservations  │  │ Réservations  │
        │ Chambres      │  │ Chambres      │  │ Chambres      │
        │ Folios        │  │ Folios        │  │ Folios        │
        │ Clients       │  │ Clients       │  │ Clients       │
        │ Housekeeping  │  │ Housekeeping  │  │ Housekeeping  │
        │ ...           │  │ ...           │  │ ...           │
        │               │  │               │  │               │
        │ Départements  │  │ Départements  │  │ Départements  │
        │ Utilisateurs  │  │ Utilisateurs  │  │ Utilisateurs  │
        │ Terminaux     │  │ Terminaux     │  │ Terminaux     │
        └───────────────┘  └───────────────┘  └───────────────┘
             ◄─── cloison étanche ───►  ◄─── cloison étanche ───►
```

**Trois faits à retenir :**

1. La **cloison étanche** est entre établissements, pas entre groupes. Deux établissements du même groupe sont aussi isolés l'un de l'autre que deux établissements de groupes concurrents.
2. Le groupe n'est **pas** un conteneur de données : c'est un **point de vue** sur ses établissements, plus quelques données qui ne sont pas de l'exploitation hôtelière (§4.B).
3. Département, utilisateur et terminal ne sont **pas** des niveaux d'autorité : ce sont des objets appartenant à un établissement, au même titre qu'une chambre.

---

## 3. La règle d'isolation fondamentale

> **Toute donnée d'exploitation appartient à un et un seul établissement, identifié explicitement.**

Trois corollaires, non négociables :

| # | Corollaire |
|---|---|
| **I1** | Une donnée d'exploitation sans propriétaire établissement identifiable **n'a pas le droit d'exister**. « Elle est partagée » n'est pas une réponse. |
| **I2** | Une donnée d'exploitation appartenant à **plusieurs** établissements n'a pas le droit d'exister non plus. Si un besoin l'exige, c'est qu'il faut plusieurs enregistrements, un par établissement, reliés entre eux. |
| **I3** | L'accès à une donnée d'exploitation se fonde **toujours** sur un rattachement explicite de l'utilisateur à l'établissement propriétaire. Jamais sur son rôle dans le groupe, jamais sur sa position dans la hiérarchie. |

**Défense en profondeur.** L'isolation est actuellement portée par **une seule couche** : la couche applicative. Les middlewares `EnsurePlatformAdmin`, `EnsureGroupContext`, `ScopeToCurrentEstablishment` et `PermissionChecker` valident le périmètre et les permissions à **chaque requête**. Un oubli dans le code applicatif peut laisser fuir la donnée — c'est pourquoi les tests (Pest, Vitest, Playwright) doivent couvrir explicitement les cas d'isolation par périmètre.

> **Note d'août 2026 — RLS désactivée.** La couche RLS PostgreSQL (ADR-0002) qui servait historiquement de deuxième barrière est **désactivée** sur toutes les tables `public.*`. Le mécanisme `app.*` (custom_variable_classes) a été retiré en PostgreSQL 15+ et n'est plus fonctionnel sur PG 16. Réintroduire un mécanisme équivalent (`SET ROLE`, table de contexte applicative, `ALTER ROLE … BYPASSRLS` conditionnel par session) reste un chantier à part. D'ici là : **chaque requête doit passer par un middleware de périmètre**, et le code applicatif ne doit jamais faire d'accès direct à la base hors controller authentifié. Le test suivant illustre la position de l'invariant dans la base de code : `hotel-erp-api/app/Http/Middleware/EnsurePlatformAdmin.php`, `hotel-erp-api/app/Http/Middleware/EnsureGroupContext.php`, `hotel-erp-api/app/Http/Middleware/ScopeToCurrentEstablishment.php`, `hotel-erp-api/app/Domain/Identity/Services/PermissionChecker.php`.

**Extension aux terminaux.** La règle vaut aussi pour la synchronisation hors-ligne : un terminal ne reçoit que les données de son établissement de rattachement, et la révocation d'un terminal lui retire immédiatement ce droit, y compris sur les données déjà présentes localement.

---

## 4. Classification des données — les quatre familles

Toute donnée du système appartient à exactement une de ces quatre familles.

### A — Donnée d'exploitation → appartient à un **établissement**

C'est la très grande majorité du système. Tout ce qui décrit un séjour, un espace physique, une transaction, une consommation, un client hébergé ou une tâche opérationnelle.

Réservations · chambres et leurs statuts · catégories · tarifs et grilles · folios et lignes de folio · factures, avoirs, paiements, caisse · clients hébergés et leurs préférences · tâches de housekeeping · tickets de maintenance · commandes de point de vente · stocks et mouvements · achats et réceptions · écritures comptables · réclamations · enquêtes de satisfaction · documents rattachés à un séjour · départements · utilisateurs rattachés · terminaux · journal d'audit des actions d'exploitation.

### B — Donnée propre au groupe → appartient à un **groupe**

Elle existe indépendamment de l'exploitation : elle décrirait encore quelque chose de réel si tous les établissements du groupe fermaient demain.

| Donnée | Pourquoi elle est au groupe |
|---|---|
| **Souscription et quota** | Le contrat commercial lie l'éditeur au groupe, pas à un hôtel ([D-007](../00-vision/journal-decisions.md#d-007--la-souscription-est-rattachée-au-groupe-et-porte-un-quota-détablissements)) |
| **Identité juridique du groupe** | Raison sociale, identifiant fiscal, pays de rattachement |
| **Marques** | Identité commerciale regroupant des établissements ([D-006](../00-vision/journal-decisions.md#d-006--trois-niveaux-dautorité--la-marque-est-un-attribut-du-groupe)) |
| **Annuaire de correspondance client** | Établit que deux fiches d'établissements différents désignent la même personne. Ne contient pas les données client (§6) |
| **Rattachements et rôles au niveau groupe** | Qui est responsable du groupe |
| **Modèles publiés par le groupe** | Politiques types, standards de service, chartes graphiques, modèles de documents mis à disposition des établissements (§7) |
| **Contrats-cadres B2B** | Accord négocié au niveau groupe, applicable dans plusieurs établissements (§7) |
| **Référentiel RH groupe** | Collaborateurs du siège, collaborateurs mutualisés entre établissements |
| **Paramètres de consolidation** | Périmètres de comparaison, regroupements analytiques, devise de consolidation |
| **Journal d'audit des actions groupe** | Traçabilité des actions faites au niveau groupe |

**Test de validité :** si une donnée de la famille B commence à décrire un séjour, une chambre, une transaction ou une consommation, c'est qu'elle a été mal classée. Elle relève de la famille A.

### C — Donnée plateforme → appartient à l'**éditeur**

Groupes clients · catalogue des plans · facturation SaaS · consommation de quotas · comptes de l'équipe plateforme · demandes de support et accès support accordés · configuration globale de la plateforme · journal d'audit des accès de l'éditeur.

### D — Référentiel global partagé → **sans propriétaire**

Données identiques pour tous les clients du SaaS, en lecture seule pour eux : devises et pays, fuseaux horaires, langues, catalogue des rôles types, catalogue des permissions, taxonomies techniques.

**Règle** : un référentiel global ne contient **jamais** de donnée métier d'un client. Le jour où un client a besoin de sa propre variante, cette variante est une donnée de famille A ou B — pas une modification du référentiel.

---

## 5. Le test d'appartenance

À appliquer dans cet ordre, dès qu'une donnée nouvelle est envisagée. **La première réponse « oui » tranche.**

| # | Question | Si oui |
|---|---|---|
| **1** | Cette donnée décrit-elle un séjour, un espace physique, une transaction, une consommation, un client hébergé, un employé d'exploitation ou une tâche opérationnelle ? | **Famille A** — elle appartient à un établissement |
| **2** | Cette donnée existerait-elle encore si tous les établissements du groupe fermaient ? | **Famille B** — elle appartient au groupe |
| **3** | Cette donnée décrit-elle la relation commerciale entre l'éditeur et ses clients, ou le fonctionnement de la plateforme ? | **Famille C** — elle appartient à l'éditeur |
| **4** | Cette donnée est-elle strictement identique pour tous les clients du SaaS et non modifiable par eux ? | **Famille D** — référentiel global |

**Si aucune réponse n'est « oui », la donnée est mal conçue.** Ne pas trancher au jugé : signaler l'ambiguïté et la faire arbitrer ([P12](../00-vision/principes-directeurs.md#p12--une-règle-métier-a-une-source-déclarée)).

**Piège fréquent :** la tentation de répondre « les deux » à la question 1 et à la question 2. Exemple : un contrat négocié avec une entreprise, applicable dans trois hôtels du groupe. Le **contrat** est famille B ; les **réservations** qui en découlent, les **factures** et les **commissions** sont famille A, une série par établissement. Ce sont deux objets distincts, pas un objet à double appartenance.

---

## 6. Ce que le groupe agrège, et comment

### Trois règles de consolidation

| # | Règle |
|---|---|
| **C1** | **Une consolidation ne crée jamais de donnée nouvelle.** Elle lit, additionne, compare et présente. Ce qu'elle affiche n'existe nulle part ailleurs qu'en tant que somme de données d'établissements. |
| **C2** | **Un instantané pré-calculé est un cache, jamais une source.** Il doit être entièrement reconstructible à partir des données d'établissements, être daté, et conserver la dimension établissement. S'il ne peut pas être reconstruit, c'est qu'il est devenu une donnée — donc mal classé. |
| **C3** | **Tout chiffre affiché au niveau groupe est ouvrable jusqu'à l'établissement.** Un total sans détail accessible est un défaut, pas une simplification. |

### Ce qui remonte vers le groupe

Toujours en **lecture**, toujours avec la dimension établissement conservée.

| Ce qui remonte | Forme au niveau groupe |
|---|---|
| Indicateurs de performance (occupation, ADR, RevPAR, GOPPAR) | Consolidation et comparatif inter-établissements |
| Chiffre d'affaires par service et par canal | Consolidation, ventilable par établissement, marque, ville, pays |
| Volumétrie d'exploitation (arrivées, départs, nuitées) | Consolidation |
| Production commerciale par partenaire B2B | Consolidation d'un contrat-cadre sur ses établissements d'application |
| Indicateurs de satisfaction et de réputation | Consolidation, comparatif |
| Indicateurs RSE (consommations d'eau, d'énergie) | Consolidation |
| Consommation des quotas de la souscription | Total groupe, ventilable par établissement |
| Existence d'une fiche client appariée | **Uniquement le fait de l'appariement**, pas le contenu de la fiche (§7) |
| Effectifs et masse salariale | Consolidation, sans descendre au dossier individuel sauf droit explicite |

**Ce qui ne remonte jamais :** le détail opérationnel du quotidien. Le groupe ne voit pas le planning de ménage de demain, ni le room rack en temps réel, ni les commandes en cours au bar. Ces écrans appartiennent à l'exploitation ([P5](../00-vision/principes-directeurs.md#p5--trois-portails-trois-périmètres-cloisonnés)).

---

## 7. L'annuaire de correspondance client

Application concrète de [D-009](../00-vision/journal-decisions.md#d-009--guest-360--la-fiche-client-appartient-à-létablissement-le-groupe-tient-un-annuaire-de-correspondance).

### Le mécanisme

1. Chaque établissement crée et possède **sa** fiche client. Une même personne physique séjournant dans trois hôtels du groupe a **trois fiches**, chacune appartenant à son établissement.
2. Le groupe tient un **annuaire** qui déclare : « ces trois fiches désignent la même personne ». L'annuaire contient les correspondances, **pas les données client**.
3. La vue Guest 360° est **construite à la demande** : on interroge l'annuaire pour connaître les fiches appariées, puis on lit chaque fiche dans son établissement, et on présente l'ensemble.

### Ce que cela garantit et ce que cela coûte

| Garanti | Coût assumé |
|---|---|
| Le groupe ne détient aucune donnée personnelle : rien à sécuriser, rien à purger au niveau groupe | La vue 360° est plus coûteuse à construire qu'une lecture directe |
| Chaque élément affiché reste attribuable à l'établissement qui l'a produit ([P3](../00-vision/principes-directeurs.md#p3--toute-donnée-consolidée-est-traçable-jusquà-son-établissement)) | L'appariement des identités devient un mécanisme à part entière : fiabilité, doublons, fusion, dé-fusion |
| Un établissement qui quitte le groupe emporte ses fiches ; l'annuaire perd une correspondance, pas une donnée | Une correction d'appariement erroné doit être possible et tracée |
| Une demande de droit à l'oubli s'exécute établissement par établissement, sans zone d'ombre au niveau groupe | La propagation d'une demande RGPD doit être orchestrée sur toutes les fiches appariées |

### Ce que l'annuaire ne fait pas

- Il **ne fusionne pas** les fiches : chaque établissement garde la sienne, avec ses propres préférences observées et son propre historique.
- Il **n'accorde aucun droit** : savoir qu'une fiche existe dans l'établissement B ne donne pas le droit de la lire depuis l'établissement A. La consultation transverse suppose un droit explicite ([I3](#3-la-règle-disolation-fondamentale)).
- Il **ne s'étend pas au-delà du groupe** : aucun appariement entre groupes clients différents, jamais.

---

## 8. Ce qui descend du groupe vers l'établissement

C'est le point le plus délicat du modèle, et il appelle un arbitrage (voir §11, question Q1).

### Règle de principe

> **Rien ne descend automatiquement dans les données d'exploitation d'un établissement.**
> Le groupe **publie un modèle**, l'établissement **l'adopte**.

Un groupe peut publier une politique d'annulation type, un modèle de facture, une charte graphique de marque, un standard de service ou un contrat-cadre B2B. Ces objets sont de famille B. Ils ne deviennent applicables dans un établissement qu'après adoption, et l'objet appliqué dans l'établissement est de famille A.

### Pourquoi cette règle

Trois raisons, dans cet ordre d'importance :

1. **Autonomie d'exploitation.** Un directeur d'hôtel reste responsable de ce qui s'applique chez lui. Une modification faite au siège ne doit pas changer silencieusement les conditions d'une réservation en cours.
2. **Traçabilité.** Une réservation doit pouvoir dire sous quelles conditions exactes elle a été prise, même si la politique du groupe a changé depuis.
3. **Cohérence avec les règles métier existantes.** Les specs prévoient déjà, pour toute modification de politique, un choix explicite sur son application aux réservations déjà confirmées (`specs/01-fonctionnel-volume-1.md` §Module 6). Ce choix n'a de sens que si l'établissement détient l'objet appliqué.

### Ce qui descend, et sous quelle forme

| Objet publié par le groupe | Forme dans l'établissement |
|---|---|
| Politique type (annulation, garantie, no-show...) | Politique adoptée, appartenant à l'établissement |
| Modèle de document (facture, contrat, communication) | Modèle adopté, personnalisable localement |
| Charte graphique de marque | Appliquée à l'affichage, non modifiable localement si le groupe l'impose |
| Standard de service | Référentiel de contrôle qualité adopté |
| Contrat-cadre B2B | Conditions applicables ; les réservations, factures et commissions restent locales |
| Tarif négocié groupe | Grille applicable localement ; le tarif appliqué à une réservation reste local |
| Collaborateur mutualisé | Rattachement à l'établissement, avec un rôle accordé explicitement |

---

## 9. Cycle de vie d'un établissement

Application de [D-007](../00-vision/journal-decisions.md#d-007--la-souscription-est-rattachée-au-groupe-et-porte-un-quota-détablissements).

```
   [Groupe]                    [Super Admin]                [Établissement]
      │
      │ crée (dans son quota)
      ▼
  ┌─────────┐   validation    ┌────────┐   mise en      ┌────────┐
  │ EN      │ ──────────────► │ VALIDÉ │ ─────────────► │ ACTIF  │
  │ ATTENTE │                 │        │  exploitation  │        │
  └─────────┘ ◄────────────── └────────┘                └────────┘
      │           refus                                    │    ▲
      │                                                    │    │
      │                                          pause ────┘    │ reprise
      ▼                                                    ▼    │
  ┌─────────┐                                         ┌──────────┐
  │ ABANDON │                                         │ EN PAUSE │
  └─────────┘                                         └──────────┘
                                                            │
                                                  archivage │
                                                            ▼
                                                      ┌──────────┐
                                                      │ ARCHIVÉ  │
                                                      └──────────┘
```

**Règles attachées :**

| # | Règle |
|---|---|
| **E1** | Le responsable de groupe crée un établissement **dans la limite du quota** de sa souscription. |
| **E2** | Un établissement créé est **en attente** : il existe, il n'est pas exploitable, il ne consomme pas encore de ressource opérationnelle. |
| **E3** | La **validation du Super Admin** est obligatoire pour passer en état validé. Un refus est motivé et tracé. |
| **E4** | Un établissement ne peut être **mis en exploitation** tant que sa devise et ses taxes ne sont pas définies (`specs/01-fonctionnel-volume-1.md` §Module 1, confirmé). |
| **E5** | Un établissement peut être **mis en pause** (hors saison) ou **archivé**. Ses données sont conservées intégralement dans les deux cas. |
| **E6** | Un établissement archivé reste **traçable en consolidation historique** : les chiffres passés du groupe ne changent pas rétroactivement. |

*Zones ouvertes* : comportement en cas de dépassement de quota, sort des établissements excédentaires après une baisse de forfait, effet d'une souscription suspendue sur les établissements actifs, et possibilité de transférer un établissement d'un groupe à un autre. À traiter dans la fiche M7 (lot 8) et le niveau Groupe (lot 5).

---

## 10. Écarts identifiés avec le code actuel

Constatés le 8 août 2026, en lecture seule. **Aucune correction n'est demandée ici** : ce document sert de référence pour une mission de développement ultérieure.

| # | Écart constaté | Gravité | Règle violée | Statut |
|---|---|---|---|---|
| **É1** | La table des clients hébergés (`guests`) **ne porte aucun rattachement à un établissement ni à un groupe**, et n'a **aucune politique d'isolation**. Elle est globale à toute la plateforme : tout établissement de tout groupe client voit les clients de tous les autres. Un champ `external_id` est commenté « CDP cross-establishment link ». | **Critique** | [I1](#3-la-règle-disolation-fondamentale), [P1](../00-vision/principes-directeurs.md#p1--létablissement-est-le-tenant), [D-009](../00-vision/journal-decisions.md#d-009--guest-360--la-fiche-client-appartient-à-létablissement-le-groupe-tient-un-annuaire-de-correspondance) | Tranché — le modèle cible est §7 |
| **É2** | Le statut de liste noire est porté par cette même fiche globale : un signalement dans un hôtel bloque le client **dans tous les établissements de tous les groupes clients** de la plateforme. | **Critique** | [I1](#3-la-règle-disolation-fondamentale) | Périmètre exact de la liste noire à trancher (fiche M24, lot 13) |
| **É3** | Un rôle ne peut être attribué qu'**avec un établissement obligatoire**. Le catalogue déclare pourtant un rôle d'administrateur de groupe, qui n'est donc attribuable qu'établissement par établissement. **Le responsable de groupe n'est pas représentable.** | **Bloquant** | [P4](../00-vision/principes-directeurs.md#p4--un-droit-à-un-niveau-nen-accorde-jamais-un-autre), §2 | Tranché — modèle à définir au lot 3 |
| **É4** | Deux modèles d'habilitation coexistent : un rôle stocké en texte libre sur le rattachement utilisateur-établissement, et un modèle rôles/permissions structuré. Deux vérités sur « quel rôle a cet utilisateur ici ». | **Élevée** | [P13](../00-vision/principes-directeurs.md#p13--le-vocabulaire-est-figé) | À trancher au lot 3 |
| **É5** | Le groupe n'a **aucun portail** : sa gestion est réservée à l'éditeur, et le seul écran de consolidation est une page greffée dans le portail établissement, qui contourne l'isolation. | **Élevée** | [P5](../00-vision/principes-directeurs.md#p5--trois-portails-trois-périmètres-cloisonnés) | Tranché — cible au lot 5 |
| **É6** | La souscription est rattachée à l'**établissement**, pas au groupe. Aucune notion de quota d'établissements. | **Élevée** | [D-007](../00-vision/journal-decisions.md#d-007--la-souscription-est-rattachée-au-groupe-et-porte-un-quota-détablissements) | Tranché |
| **É7** | La création d'un établissement est **directe et immédiate**, sans état d'attente ni validation de l'éditeur. | **Moyenne** | [E2, E3](#9-cycle-de-vie-dun-établissement) | Tranché |
| **É8** | Un compte de l'équipe plateforme dispose d'un **contournement complet et permanent** de l'isolation sur l'ensemble des accès, sans motif ni limite de durée, et sans que le client en soit informé. | **Élevée** | [D-008](../00-vision/journal-decisions.md#d-008--laccès-de-léditeur-aux-données-dexploitation-est-limité-au-support-tracé), [P5](../00-vision/principes-directeurs.md#p5--trois-portails-trois-périmètres-cloisonnés) | Tranché |
| **É9** | Un type d'acteur supplémentaire existe dans le code (accès multi-tenants contractuel), absent des specs et du modèle cible. | **Moyenne** | §2 | **Ouvert** — à trancher au lot 4 |
| **É10** | Le programme de fidélité et les points sont rattachés à l'établissement, sans mécanisme de portée groupe. | **Faible** | — | **Ouvert** — cohérent avec §7, à confirmer à la fiche M26 (lot 13) |

---

## 11. Zones ouvertes — arbitrages demandés

### Q1 — Publication / adoption, ou référence directe ?

La règle §8 impose que le groupe **publie** un modèle et que l'établissement **l'adopte**, l'objet appliqué appartenant alors à l'établissement. L'alternative serait que l'établissement **référence directement** l'objet du groupe.

| | Publication / adoption *(ma recommandation)* | Référence directe |
|---|---|---|
| Autonomie de l'établissement | Préservée | Réduite : le siège change, l'hôtel subit |
| Traçabilité d'une réservation passée | Garantie | Fragile : l'objet référencé a pu changer |
| Modification groupe sur 200 hôtels | Coûteuse : propagation à orchestrer | Immédiate |
| Conformité à [P2](../00-vision/principes-directeurs.md#p2--le-groupe-fédère-il-ne-possède-pas) | Totale | Partielle : un objet groupe agit dans l'exploitation |

**Une variante existe** : publication/adoption avec **propagation assistée** — le groupe modifie son modèle et déclenche une proposition de mise à jour aux établissements l'ayant adopté, chacun validant. Elle conserve les avantages de la première colonne en réduisant son coût. C'est ce que je recommande si le volume d'établissements devient un sujet.

### Q2 — Un établissement peut-il changer de groupe ?

Un hôtel vendu, un établissement transféré d'une filiale à une autre. Trois options : interdit ; possible avec transfert intégral de l'historique ; possible avec coupure (l'historique reste à l'ancien groupe, le nouvel établissement repart à zéro). Impacte la consolidation historique et l'annuaire de correspondance client.

### Q3 — Consultation inter-établissements au sein d'un groupe

Les specs mentionnent un « droit de consolidation explicitement accordé » permettant à un établissement de voir les données d'un autre (`specs/01-fonctionnel-volume-1.md` §Module 1). Ce droit existe-t-il dans la cible, et pour quels cas d'usage concrets ? Cas réels probables : un client transféré d'un hôtel à un autre du groupe, une centrale de réservation groupe, un directeur multi-sites. À préciser au lot 3.

---

## Documents liés

- [Permissions — modèle de rôles sur les 3 niveaux](permissions.md) *(lot 3)*
- [Stratégie hors-ligne](offline-powersync.md) *(lot 7)*
- [Principes directeurs](../00-vision/principes-directeurs.md)
- [Journal des décisions](../00-vision/journal-decisions.md)
- [Glossaire](../04-glossaire.md)
