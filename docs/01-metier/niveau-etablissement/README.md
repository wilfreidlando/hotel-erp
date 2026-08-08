# Niveau 3 — Établissement (le tenant)

> **Statut** : lot 6 — soumis à validation
> **Dernière mise à jour** : 8 août 2026
> **Prérequis de lecture** : [multi-tenant.md](../../02-architecture/multi-tenant.md), [permissions.md](../../02-architecture/permissions.md), [separation-des-portails.md](../../02-architecture/separation-des-portails.md)
> **Processus détaillés** : [processus.md](processus.md)

---

## 1. Objectif du niveau

> Faire tourner un hébergement au quotidien — vendre, accueillir, servir, entretenir, encaisser — **sans dépendre d'aucun autre niveau pour fonctionner**.

C'est le seul niveau où se produit l'exploitation. C'est aussi le seul dont l'indisponibilité arrête réellement quelque chose.

---

## 2. Ce qui distingue ce niveau des deux autres

| | Super Admin | Groupe | **Établissement** |
|---|---|---|---|
| Possède des données d'exploitation | Non | Non | **Oui — toutes** |
| Unité d'isolation | Non | Non | **Oui — c'est le tenant** |
| Fonctionne sans réseau | Non | Non | **Oui, pour ses modules terrain** |
| Son arrêt bloque l'exploitation | Non | Non | **Oui** |
| Nombre de rôles | 5 | 5 | **21** |

**Deux conséquences structurantes :**

1. **L'établissement doit pouvoir fonctionner seul.** Aucune opération d'exploitation ne peut dépendre d'un appel synchrone vers le niveau groupe ou le niveau plateforme. Ni pour vérifier un droit d'usage, ni pour lire une configuration, ni pour valider une règle.
2. **C'est le seul niveau avec un mode hors-ligne.** Et il se subdivise en deux modes d'usage — back-office en ligne et terminal hors-ligne — qui partagent le même périmètre d'autorisation et les mêmes règles métier, mais pas le même mode d'accès aux données ([separation-des-portails §2](../../02-architecture/separation-des-portails.md#2-le-principe--trois-parties-un-socle-partagé)).

---

## 3. Qui accède à ce niveau

Vingt-et-un rôles ([permissions §4](../../02-architecture/permissions.md#périmètre-établissement)), regroupés ici par fonction. Le cumul est possible et fréquent dans les petites structures.

| Fonction | Rôles |
|---|---|
| **Direction** | Directeur d'établissement *(désigné depuis le groupe)* · Administrateur d'établissement |
| **Réception** | Chef de réception · Réceptionniste · Night auditor |
| **Étages** | Gouvernante · Agent d'étage |
| **Technique** | Responsable technique · Agent de maintenance |
| **Restauration** | Responsable de point de vente · Serveur / barman |
| **Finance** | Directeur financier · Comptable · Caissier |
| **Commerce** | Revenue manager · Commercial |
| **Approvisionnement** | Économe / responsable stock · Responsable achats |
| **Support interne** | Responsable RH établissement · Responsable qualité · Responsable sécurité |

**Le département** affine le contexte opérationnel d'un utilisateur — réception, housekeeping, F&B, comptabilité, technique — **sans changer ses permissions** ([permissions §3](../../02-architecture/permissions.md#3-anatomie-dune-habilitation)). Il sert à organiser le travail, pas à autoriser.

---

## 4. Périmètre — ce que l'établissement gère

Tout est de **famille A** au sens de la [classification des données](../../02-architecture/multi-tenant.md#4-classification-des-données--les-quatre-familles) : chaque donnée listée appartient à cet établissement et à lui seul.

| Domaine | Contenu |
|---|---|
| **Structure physique** | Bâtiments, ailes, étages, chambres, catégories, équipements |
| **Configuration métier** | Taxes et TVA, devise, politiques de séjour, plages tarifaires, numérotation des documents, modèles de documents, workflows de validation, seuils |
| **Commercialisation** | Grilles tarifaires, promotions, disponibilité, canaux de distribution, partenaires B2B locaux |
| **Séjour** | Réservations, allotements, check-in, check-out, main courante, transferts, suspensions |
| **Clients hébergés** | Fiches clients, préférences, historique, fidélité, liste noire, réclamations, satisfaction |
| **Opérations** | Housekeeping, maintenance, minibar, blanchisserie, sécurité physique |
| **Restauration et services** | Points de vente, commandes, room service, spa, salles, événements |
| **Finance** | Folios, factures, avoirs, paiements, caisse, créances, city ledger, comptabilité |
| **Approvisionnement** | Stocks, magasins, inventaires, demandes d'achat, commandes fournisseurs, réceptions |
| **Personnel** | Dossiers, plannings, présence, congés, évaluations |
| **Organisation interne** | Départements, utilisateurs, rôles, terminaux |
| **Traçabilité** | Journal d'audit de l'établissement |

---

## 5. Interdits explicites

| # | Interdit | Pourquoi |
|---|---|---|
| **I-ET1** | Accéder aux données d'un autre établissement, **même du même groupe** | [P1](../../00-vision/principes-directeurs.md#p1--létablissement-est-le-tenant). La cloison est entre établissements, pas entre groupes |
| **I-ET2** | Modifier la souscription, le quota ou le plan | Ils appartiennent au groupe |
| **I-ET3** | Créer un établissement, ou modifier son propre rattachement de groupe | Relève du groupe et de l'éditeur |
| **I-ET4** | Supprimer physiquement une donnée client ou financière | [P8](../../00-vision/principes-directeurs.md#p8--rien-ne-disparaît). Seule l'anonymisation RGPD fait exception |
| **I-ET5** | Modifier une entrée de main courante, une écriture comptable validée ou une ligne du journal d'audit | P8. On corrige par ajout, jamais par modification |
| **I-ET6** | Émettre un document comptable avec un trou ou un doublon de numérotation | Specs V1 M6, confirmé |
| **I-ET7** | S'accorder à soi-même une habilitation ou relever son propre seuil de validation | [permissions G3](../../02-architecture/permissions.md#10-gouvernance--qui-peut-accorder-quoi), A10 |
| **I-ET8** | Dépendre d'un appel synchrone au groupe ou à la plateforme pour une opération d'exploitation | §2, SA-17 |
| **I-ET9** | Coder en dur une règle qui varie d'un établissement à l'autre | [P9](../../00-vision/principes-directeurs.md#p9--la-personnalisation-est-de-la-donnée-jamais-du-code) |

---

## 6. Règles de gestion

### Cycle de vie et mise en exploitation

| # | Règle | Source |
|---|---|---|
| **ET-1** | L'établissement est l'unité d'isolation. Toute donnée d'exploitation lui appartient explicitement | [P1](../../00-vision/principes-directeurs.md#p1--létablissement-est-le-tenant) |
| **ET-2** | Un établissement ne peut être mis en exploitation tant que sa **devise et ses taxes** ne sont pas définies | Specs V1 M1, confirmé |
| **ET-3** | La structure physique — bâtiments, ailes, étages — est déclarée **avant** la création des chambres | Specs V1 M1, confirmé |
| **ET-4** | Le classement (nombre d'étoiles) détermine les libellés réglementaires des factures et de la fiche de police | Specs V1 M1, confirmé |
| **ET-5** | L'établissement configure son propre métier : taxes, politiques, tarifs, numérotation, modèles, workflows, seuils | [D-023](../../00-vision/journal-decisions.md#d-023--lentrée-dans-la-plateforme-est-en-libre-service--le-propriétaire-crée-son-groupe-et-son-premier-établissement) |
| **ET-6** | Un établissement peut être **mis en pause** (hors saison) ou **archivé**. Ses données sont conservées intégralement | Specs V1 M1, confirmé |
| **ET-7** | Un établissement **ne change jamais de groupe** | [D-017](../../00-vision/journal-decisions.md#d-017--un-établissement-ne-change-pas-de-groupe) |

### Organisation interne

| # | Règle | Source |
|---|---|---|
| **ET-8** | Le **directeur** est désigné depuis le groupe. **Tous les autres rôles** sont attribués depuis l'établissement | [D-020](../../00-vision/journal-decisions.md#d-020--le-responsable-de-groupe-désigne-le-directeur-détablissement-et-lui-seul) |
| **ET-9** | Un utilisateur ne peut accéder qu'aux établissements pour lesquels il dispose d'un droit explicite | Specs V1 M4, confirmé |
| **ET-10** | Le **département** organise le travail sans accorder de permission | [permissions §3](../../02-architecture/permissions.md#3-anatomie-dune-habilitation) |
| **ET-11** | Un rôle peut être **affiné par retrait** de permissions, jamais par ajout | [D-021](../../00-vision/journal-decisions.md#d-021--catalogue-de-rôles-fermé-affinable-par-retrait-seulement) |
| **ET-12** | Nul ne s'accorde une habilitation à soi-même | [permissions G3](../../02-architecture/permissions.md#10-gouvernance--qui-peut-accorder-quoi) |
| **ET-13** | Un seuil de validation managériale ne peut être supprimé que par le rôle d'administration le plus élevé de l'établissement | Specs V1 M6, confirmé |
| **ET-14** | Le validateur d'un dépassement de seuil n'est jamais le demandeur | [permissions A10](../../02-architecture/permissions.md#6-seuils-de-validation-managériale) |

### Terminaux

| # | Règle | Source |
|---|---|---|
| **ET-15** | Un terminal est rattaché à **un** établissement et ne reçoit jamais les données d'un autre | [permissions T1](../../02-architecture/permissions.md#7-le-terminal-porteur-de-droits-distincts) |
| **ET-16** | Les droits effectifs d'une action sont l'**intersection** des droits de l'utilisateur et de ceux du terminal | permissions T3 |
| **ET-17** | L'enrôlement d'un terminal est une action sensible, pouvant exiger une authentification renforcée | Specs V1 M4, confirmé |
| **ET-18** | La révocation d'un terminal est **immédiate et totale**, y compris sur les données déjà présentes localement | Specs V1 M4, confirmé |
| **ET-19** | Toute action hors-ligne porte l'identité du terminal **et** celle de l'utilisateur, et les conserve après synchronisation | permissions T6 |

### Exploitation et continuité

| # | Règle | Source |
|---|---|---|
| **ET-20** | Aucune opération d'exploitation ne dépend d'un appel synchrone au groupe ou à la plateforme | §2, I-ET8 |
| **ET-21** | Un dépassement de quota ne bloque jamais une opération d'exploitation critique — check-in, encaissement, facturation | SA-17, GR-30 |
| **ET-22** | Les modules déclarés hors-ligne restent **pleinement opérationnels** sans réseau. Le hors-ligne est leur mode nominal | [P6](../../00-vision/principes-directeurs.md#p6--un-hôtel-ne-ferme-jamais) |
| **ET-23** | Toute écriture hors-ligne est **idempotente** : rejouée, elle produit le même état final | [P7](../../00-vision/principes-directeurs.md#p7--largent-est-sacré) |
| **ET-24** | Toute opération financière porte une clé d'idempotence. Jamais d'écrasement, jamais de doublon | P7 |

### Adoption des modèles du groupe

| # | Règle | Source |
|---|---|---|
| **ET-25** | L'établissement **adopte** les modèles publiés par le groupe. L'objet appliqué lui appartient | [D-018](../../00-vision/journal-decisions.md#d-018--publication--adoption-avec-propagation-assistée) |
| **ET-26** | La modification d'un modèle groupe arrive sous forme de **proposition** de mise à jour, que l'établissement valide | GR-14 |
| **ET-27** | Une modification de configuration ne s'applique **jamais** rétroactivement aux réservations déjà confirmées, sauf décision explicite et tracée | Specs V1 M6, confirmé |
| **ET-28** | Un modèle rendu obligatoire par le groupe est adopté sans possibilité de modification locale, mais l'objet appliqué reste celui de l'établissement | GR-16 |

### Traçabilité

| # | Règle | Source |
|---|---|---|
| **ET-29** | Toute action sensible est journalisée avec son auteur, son terminal d'origine et son horodatage — y compris réalisée hors-ligne puis synchronisée | Specs V1 M4, confirmé |
| **ET-30** | La main courante est en lecture seule une fois l'événement consigné. Toute correction se fait par ajout | Specs V1 M14, confirmé |
| **ET-31** | Aucune écriture comptable validée ne peut être supprimée. Seule une écriture de correction est possible | Specs V1 M32, confirmé |
| **ET-32** | Un accès support de l'éditeur est **visible** de l'établissement, en cours comme en historique | [D-012](../../00-vision/journal-decisions.md#d-012--paramètres-de-laccès-support-de-léditeur) |

---

## 7. Les deux modes d'usage

C'est la subdivision interne du niveau, et **la seule frontière correctement posée dans le code actuel**.

| | Back-office | Terminal |
|---|---|---|
| **Usage** | Pilotage, configuration, analyse, comptabilité | Opérations de terrain |
| **Support** | Poste de travail | Tablette, mobile, poste de caisse |
| **Réseau** | Requis | **Non requis** pour les modules déclarés hors-ligne |
| **Modules typiques** | Configuration, tarification, comptabilité, achats, RH, reporting | Réception, restaurant/bar, housekeeping, maintenance, caisse |
| **Identité** | Utilisateur | Utilisateur **et** terminal |

**Ce qui est commun** : le périmètre d'autorisation — un même établissement — et les règles métier. Une règle de gestion ne change pas selon le mode d'usage.

**Ce qui diffère** : le mode d'accès aux données, et le fait que le terminal porte des droits propres qui se croisent avec ceux de l'utilisateur (ET-16).

**Ce qui ne doit jamais arriver** : qu'une règle métier soit implémentée deux fois, une par mode, avec le risque de divergence. La règle est unique ; seul son mode d'exécution diffère.

Le détail module par module — lequel est hors-ligne, pourquoi, et avec quelle stratégie de conflit — relève de [`offline-powersync.md`](../../02-architecture/offline-powersync.md) *(lot 7)*. **Aucun module n'est hors-ligne par défaut.**

---

## 8. Modules concernés

L'établissement porte **la quasi-totalité** des 42 modules. Ceux qui ne lui appartiennent pas sont l'exception :

| Module | Niveau |
|---|---|
| M7 — Abonnements SaaS | Plateforme et groupe |
| M40 — BI consolidée | Groupe *(l'établissement a son propre reporting local)* |
| Annuaire de correspondance client *(partie de M24)* | Groupe |
| Contrats-cadres *(partie de M12)* | Groupe *(l'application et la production restent locales)* |
| Référentiel RH groupe *(partie de M35)* | Groupe |

**Tous les autres modules appartiennent à l'établissement** : M1 à M6, M8 à M39, M41, M42.

---

## 9. Comportement hors-ligne

**C'est le seul niveau concerné.**

**Justification métier** : un hôtel ne ferme pas quand le réseau tombe. Un client se présente à la réception, un serveur prend une commande, une femme de chambre termine un étage, un technicien clôt une intervention — indépendamment de l'état de la connexion. Ces usages se déroulent dans des lieux où la connectivité est structurellement incertaine : sous-sol, terrasse, fond de couloir, et sur des marchés où le réseau et l'électricité restent irréguliers.

**Ce que cela n'autorise pas** : déclarer un module hors-ligne parce que « ça peut servir ». Chaque cas est justifié métier et arbitré individuellement au lot 7, avec sa stratégie de résolution de conflit.

**Les deux propriétés non négociables** : l'idempotence de toute écriture hors-ligne (ET-23) et l'intégrité absolue des opérations financières (ET-24).

---

## 10. Liaisons avec les autres niveaux

| Sens | Ce qui circule | Forme |
|---|---|---|
| Groupe → Établissement | Désignation du directeur | Acte administratif, seul rôle concerné |
| Groupe → Établissement | Modèles publiés, chartes de marque, contrats-cadres | **Proposition d'adoption**, jamais application directe |
| Groupe → Établissement | Mandat de mise en service | Habilitation temporaire de configuration |
| Établissement → Groupe | Indicateurs, agrégats, consommation de quota | **Consolidation en lecture**, dimension établissement conservée |
| Établissement → Groupe | Existence d'une fiche client appariée | Le fait de l'appariement seulement, jamais le contenu |
| Éditeur → Établissement | Accès support | Habilitation temporaire, lecture seule, visible (ET-32) |
| Établissement → Éditeur | Compteurs de consommation | Agrégés uniquement |

**Ce qui ne circule jamais** : quoi que ce soit entre deux établissements, même du même groupe. Un besoin réel — transfert de réservation, centrale de réservation, directeur multi-sites — se traite par **habilitations multiples**, jamais par élargissement de périmètre ([permissions A16](../../02-architecture/permissions.md#9-consultation-inter-établissements)).

---

## 11. Écarts identifiés avec le code actuel

| # | Écart constaté | Gravité |
|---|---|---|
| **ET-É1** | La fiche client n'a **aucun rattachement** à un établissement ni aucune isolation : elle est globale à toute la plateforme, liste noire comprise | **Critique** |
| **ET-É2** | Deux modèles d'habilitation coexistent sans règle de préséance : un rôle en texte libre sur le rattachement, et un modèle rôles/permissions structuré | **Élevée** |
| **ET-É3** | Les droits du **terminal** ne sont pas croisés avec ceux de l'utilisateur : le terminal sert à l'authentification et à la synchronisation, pas à restreindre l'action | **Moyenne** |
| **ET-É4** | Aucun mécanisme de **seuil de validation** avec circuit d'approbation n'est relié aux permissions sensibles | **Moyenne** |
| **ET-É5** | Aucun mécanisme d'**adoption** de modèles groupe : la configuration est purement locale, sans lien avec un modèle publié | **Élevée** |
| **ET-É6** | Le catalogue de rôles est plus pauvre que les besoins : ni chef de réception, ni night auditor, ni responsable de point de vente, ni directeur financier, ni responsable qualité | **Faible** |
| **ET-É7** | Le hors-ligne est **très en retard** sur l'ambition : une poignée de tables au schéma de synchronisation, un seul module réellement opérationnel hors réseau | **Élevée** |
| **ET-É8** | Plusieurs modules d'exploitation n'existent pas : comptabilité générale, RH, sécurité physique, RSE, gestion documentaire, marketing, distribution multicanale | **Élevée** |
| **ET-É9** | La séparation back-office / terminal **est correctement posée** — seule frontière conforme du code actuel | Conforme |

---

## 12. Zones ouvertes

### Q1 — Le directeur peut-il être révoqué par l'établissement ?

Le directeur est désigné depuis le groupe (ET-8). Peut-il être révoqué depuis l'établissement, ou seulement depuis le groupe ? *Ma position : seulement depuis le groupe* — sinon un administrateur d'établissement pourrait révoquer sa propre direction, ce qui inverse la chaîne d'autorité. À confirmer.

### Q2 — Que devient l'exploitation quand un établissement est mis en pause ?

ET-6 prévoit la mise en pause hors saison. Que deviennent les réservations futures déjà confirmées, les folios ouverts, les créances en cours, les habilitations du personnel saisonnier ? À préciser dans la fiche M1 (lot 8).

### Q3 — Un utilisateur peut-il être rattaché à plusieurs départements ?

Les specs l'évoquent (`specs/01-fonctionnel-volume-1.md` §Module 1 : « rattachement des utilisateurs à un ou plusieurs départements »). Comme le département n'accorde aucune permission (ET-10), le multi-rattachement est sans conséquence sur la sécurité — mais il complique les plannings et les statistiques de service. À trancher dans la fiche M4.

### Q4 — Jusqu'où va l'autonomie hors-ligne dans le temps ?

Un terminal peut-il fonctionner hors-ligne pendant une heure, une journée, une semaine ? La réponse détermine le volume de données à conserver localement, la fenêtre de revalidation à la reconnexion, et le risque métier accepté — une réservation prise hors-ligne depuis trois jours peut porter sur une chambre entre-temps vendue. À trancher au lot 7.

---

## Documents liés

- [Processus du niveau Établissement](processus.md)
- [Niveau Super Admin](../niveau-super-admin/) · [Niveau Groupe](../niveau-groupe/)
- [Stratégie hors-ligne](../../02-architecture/offline-powersync.md) *(lot 7)*
- [Multi-tenant](../../02-architecture/multi-tenant.md) · [Permissions](../../02-architecture/permissions.md)
