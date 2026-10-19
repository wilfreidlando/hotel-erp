# M1 — Établissements & hiérarchie

> **Statut** : lot 8 — soumis à validation
> **Module socle** — tous les autres modules en dépendent
> **Prérequis** : [multi-tenant.md](../../02-architecture/multi-tenant.md), [niveau Groupe](../niveau-groupe/README.md), [niveau Établissement](../niveau-etablissement/README.md)

---

## Objectif

> Décrire la structure d'un client — son groupe, ses marques, ses établissements et leur organisation physique et humaine — de façon que **toute donnée d'exploitation du système ait un propriétaire identifié**.

## Niveaux concernés

| Niveau | Ce que le module y fait |
|---|---|
| **Super Admin** | Suivi des groupes clients · validation des établissements 2 à n · émission des invitations d'entrée |
| **Groupe** | Identité du groupe · marques · création des établissements dans le quota · désignation des directeurs |
| **Établissement** | Structure physique (bâtiments, ailes, étages) · départements · terminaux · cycle de vie |

---

## Règles métier

### Structure

| # | Règle | Source |
|---|---|---|
| **M1-1** | Un groupe fédère un ou plusieurs établissements et ne porte aucune donnée d'exploitation | Tranché — [P2](../../00-vision/principes-directeurs.md#p2--le-groupe-fédère-il-ne-possède-pas) |
| **M1-2** | Un client mono-établissement est un groupe à un établissement. Aucun cas particulier | Tranché — [niveau Groupe §2](../niveau-groupe/README.md#2-pourquoi-le-groupe-existe-même-pour-un-client-mono-établissement) |
| **M1-3** | Une marque appartient à un groupe et regroupe des établissements de ce groupe. Elle n'a ni portail, ni rôles, ni données d'exploitation | Tranché — [D-006](../../00-vision/journal-decisions.md#d-006--trois-niveaux-dautorité--la-marque-est-un-attribut-du-groupe) |
| **M1-4** | Un établissement appartient à zéro ou une marque | Tranché — D-006 |
| **M1-5** | Un établissement appartient à un et un seul groupe, et **n'en change jamais** | Tranché — [D-017](../../00-vision/journal-decisions.md#d-017--un-établissement-ne-change-pas-de-groupe) |
| **M1-6** | L'organisation physique est hiérarchique : établissement > bâtiment > aile > étage > chambre | Specs V1 M1, confirmé |
| **M1-7** | La structure physique est déclarée **avant** la création des chambres | Specs V1 M1, confirmé |
| **M1-8** | Un département regroupe des utilisateurs au sein d'un établissement. Il organise le travail sans accorder aucune permission | Tranché — [ET-10](../niveau-etablissement/README.md#organisation-interne) |

### Cycle de vie

| # | Règle | Source |
|---|---|---|
| **M1-9** | Le groupe et son premier établissement sont créés par le propriétaire, sur invitation de l'éditeur émise après accord commercial | Tranché — [D-024](../../00-vision/journal-decisions.md#d-024--lentrée-se-fait-sur-invitation-après-accord-commercial) |
| **M1-10** | Les établissements suivants sont créés par le responsable de groupe **dans la limite du quota**, et restent **en attente** jusqu'à validation de l'éditeur | Tranché — [D-007](../../00-vision/journal-decisions.md#d-007--la-souscription-est-rattachée-au-groupe-et-porte-un-quota-détablissements) |
| **M1-11** | Un refus de validation est **motivé** et notifié au groupe | Tranché — D-007 |
| **M1-12** | Un établissement ne peut être mis en exploitation tant que sa **devise et ses taxes** ne sont pas définies | Specs V1 M1, confirmé |
| **M1-13** | États possibles : en attente · validé · actif · en pause · archivé | Tranché — [multi-tenant §9](../../02-architecture/multi-tenant.md#9-cycle-de-vie-dun-établissement) |
| **M1-14** | La mise en pause bloque toute **nouvelle** réservation sur la période. Les réservations existantes génèrent une alerte de traitement — relogement ou annulation | Specs V2 M1, confirmé |
| **M1-15** | Un établissement en pause repasse automatiquement en actif à la date de réouverture déclarée | Specs V2 M1, confirmé |
| **M1-16** | La mise en pause et l'archivage conservent **intégralement** les données | Specs V1 M1, confirmé |
| **M1-17** | Un établissement archivé reste comptabilisé dans les consolidations historiques du groupe. Les chiffres passés ne changent jamais rétroactivement | Tranché — [GR-6](../niveau-groupe/README.md#structure-et-cycle-de-vie) |

### Identité et réglementation

| # | Règle | Source |
|---|---|---|
| **M1-18** | Un établissement porte : raison sociale, informations légales, coordonnées GPS, logo, fuseau horaire, devise de référence, classement, catégorie, **heure d'arrivée réelle** (`check_in_time`) et **heure de départ réelle** (`check_out_time`) | Specs V1 M1, confirmé |
| **M1-19** | Le classement (nombre d'étoiles) détermine les libellés réglementaires affichés sur les factures et la fiche de police | Specs V1 M1, confirmé |
| **M1-20** | Les données d'un établissement ne sont **jamais** visibles d'un autre, même du même groupe | Tranché — [P1](../../00-vision/principes-directeurs.md#p1--létablissement-est-le-tenant), [I-ET1](../niveau-etablissement/README.md#5-interdits-explicites) |
| **M1-25** | **Les horaires `(check_in_time, check_out_time)` sont la source de vérité du calcul de la nuitée.** Une nuitée court de l'heure d'arrivée du jour N à l'heure de départ du jour N+1. La règle est : `nights = max(1, ceil(durée_en_heures(arrivée → départ) / 24))` — un séjour de 23h59 compte pour 1 nuit, un séjour de 24h01 compte pour 2 nuits. La règle est **pure** (vit dans `App\Domain\Establishment\Support\NightCalculator::count`, sans dépendance à la base) ; la résolution des heures depuis `establishments.check_in_time` / `check_out_time` est isolée dans `NightHoursResolver::resolve(establishmentId)`. Six actions consomment cette règle : `CreateReservationAction`, `QuoteReservationAction`, `UpsertReservationAction`, `ExtendStayAction`, `ShortenStayAction`, `CalculateRateAction`. La commande planifiée `RequalifyOverdueNoShowsCommand` l'utilise pour calculer l'heure d'arrivée effective d'une réservation (date d'arrivée + heure d'arrivée configurée) afin de décider de la requalification en no-show. Aucune contrainte d'inégalité n'est posée : un opérateur peut configurer `check_in_time == check_out_time` (hôtel de jour, auberge de nuit) — `NightCalculator` retourne au minimum 1 nuit quoi qu'il arrive. | Tranché — [D-083](../../00-vision/journal-decisions.md#d-083--le-calcul-de-la-nuitée-utilise-les-horaires-configurés-sur-létablissement) |
| **M1-26** | Les horaires `(check_in_time, check_out_time)` sont **l'horaire réel pratiqué** par l'établissement, **distinct** de l'horaire de référence contractuelle portée par `EarlyLatePolicy.standard_checkin_time` / `standard_checkout_time` (cf. [M6-Qx](M06-configuration.md#zones-ouvertes)). Un établissement peut ouvrir sa réception à 14h (M1-18) tout en facturant un supplément d'arrivée anticipée à partir de 12h (politique Early/Late). | Tranché — 25 août 2026 (porteur produit) |

### Terminaux

| # | Règle | Source |
|---|---|---|
| **M1-21** | Un terminal est identifié individuellement et rattaché à **un** établissement | Specs V1 M1, confirmé |
| **M1-22** | L'enrôlement d'un terminal est une action sensible, pouvant exiger une authentification renforcée | Specs V1 M4, confirmé |
| **M1-23** | La révocation d'un terminal est **immédiate et totale**, y compris sur les données déjà présentes localement | Specs V1 M4, confirmé |
| **M1-24** | Les droits effectifs d'une action sont l'**intersection** des droits de l'utilisateur et de ceux du terminal | Tranché — [ET-16](../niveau-etablissement/README.md#terminaux) |

---

## Données manipulées

| Entité | Rôle | Famille |
|---|---|---|
| **Groupe** | Identité juridique du client, porteur de la souscription | B |
| **Marque** | Enseigne commerciale regroupant des établissements | B |
| **Établissement** | Le tenant. Unité d'isolation de toute donnée d'exploitation | A |
| **Bâtiment / Aile / Étage** | Subdivisions physiques structurant l'emplacement des chambres | A |
| **Département** | Regroupement interne d'utilisateurs | A |
| **Terminal** | Appareil enrôlé, porteur de droits de synchronisation propres | A |
| **Rattachement utilisateur-établissement** | Habilitation d'un utilisateur sur un établissement | A |
| **Demande de validation** | Établissement créé, en attente d'approbation de l'éditeur | C |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M1 → **tous** | — | L'identité de l'établissement propriétaire de chaque donnée |
| M1 → M2 | Chambres | Structure physique : bâtiment, aile, étage |
| M1 → M4 | Sécurité | Périmètre d'habilitation, départements, terminaux |
| M1 → M6 | Configuration | Établissement auquel s'applique tout paramétrage |
| M1 ← M7 | Abonnements | Quota d'établissements, statut de souscription, validation |
| M1 → M30 | Facturation | Identité légale, classement, mentions réglementaires |
| M1 → M40 | BI | Dimension d'analyse de toute consolidation |

---

## Comportement hors-ligne

**En ligne strictement.**

L'administration de la structure est un usage de back-office : créer un établissement, déclarer un bâtiment, enrôler un terminal ne se font jamais dans l'urgence ni sur le terrain.

**Exception à retenir** : les **données de référence** produites par ce module — identité de l'établissement, structure physique, liste des chambres — descendent dans la fenêtre de travail des terminaux, en lecture. Un terminal hors-ligne doit savoir dans quel établissement il se trouve et quelle est sa structure ([offline §5.3](../../02-architecture/offline-powersync.md#53-modules-en-lecture-hors-ligne)).

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Créer le groupe et le premier établissement | Le propriétaire, sur invitation |
| Créer un établissement supplémentaire | Responsable de groupe, dans le quota |
| Valider ou refuser un établissement | Super administrateur |
| Gérer les marques | Responsable de groupe |
| Déclarer la structure physique | Administrateur d'établissement |
| Gérer les départements | Administrateur d'établissement |
| Enrôler ou révoquer un terminal | Administrateur d'établissement — action sensible |
| Mettre en pause ou archiver | Directeur d'établissement ou responsable de groupe |

---

## Écarts avec le code actuel

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M1-É1** | **Le périmètre groupe n'existe pas** : une habilitation exige obligatoirement un établissement. Le rôle d'administrateur de groupe n'est attribuable qu'établissement par établissement | **Bloquant** | 🟨 **En correction — chantier 7 engagé (9 août 2026)**. Le pivot `user_groups` existe et `user_roles.establishment_id` est nullable : un rôle groupe s'attribue désormais sans établissement, prouvé par `RbacApiPlatformGroupTest`. Restent : la preuve de non-transitivité vers l'exploitation, et l'annuaire de correspondance client. Voir [plan — chantier 7](../../05-execution/plan.md#chantier-7--niveau-groupe) |
| **M1-É2** | La création d'un établissement est **directe et immédiate** : ni état d'attente, ni validation de l'éditeur, ni vérification de quota — alors que le plan porte déjà un quota d'établissements | **Élevée** | Tranché — M1-10 |
| **M1-É3** | L'administration des **groupes et des marques** est réservée au portail éditeur. Le responsable de groupe n'y a pas accès | **Élevée** | Tranché — [D-013](../../00-vision/journal-decisions.md#d-013--les-trois-niveaux-sont-structurellement-séparés-dans-le-code) |
| **M1-É4** | Le tableau de bord de groupe est **greffé dans le portail établissement** et désactive l'isolation pour fonctionner | **Élevée** | Tranché — [separation §8](../../02-architecture/separation-des-portails.md#8-écarts-identifiés-avec-le-code-actuel) |
| **M1-É5** | Une action de rattachement d'un établissement à un groupe existe, en contradiction avec M1-5 | **Moyenne** | Tranché — D-017 |
| **M1-É6** | Les droits du terminal ne sont pas croisés avec ceux de l'utilisateur : le terminal sert à l'authentification et à la synchronisation, pas à restreindre l'action | **Moyenne** | Tranché — M1-24 |
| **M1-É7** | La mise en pause ne bloque pas les nouvelles réservations sur la période et ne signale pas les réservations existantes à traiter | **Moyenne** | Tranché — M1-14. **Correction (chantier M9, 2026-08-21)** : le statut « Tranché » ci-dessus, et la ligne « M1-14 » de la table « Écarts fermés le 17 août 2026 » ci-dessous, affirmaient un circuit fonctionnel qui ne l'était pas — `NotifyExistingReservationsOnPause` levait un fatal PHP dès le premier appel (`BaseListener` absent du dépôt), et même une fois ce fatal corrigé, une contrainte CHECK fantôme (`reservations_status_chk`, jamais supprimée par la migration censée le faire) et un événement mal formé (`ReservationAffectedByEstablishmentPause` en conflit de propriété `readonly`) empêchaient toute écriture réelle de `PENDING_REALLOCATION`. Personne n'avait vérifié par un test bout en bout que la pause signalait effectivement une réservation existante. Réellement corrigé et prouvé cette fois — détail et preuve dans [M9-É16](M09-reservations.md#écarts-avec-le-code-actuel) |
| **M1-É8** | Deux modèles de rattachement utilisateur-établissement coexistent sans règle de préséance | **Élevée** | Tranché — voir [M4](M04-administration-securite.md) |

**Ce qui est conforme** : la structure physique complète (bâtiments, ailes, étages) est livrée · les états actif / pause / archivé existent avec leurs événements · l'enrôlement et la révocation de terminal existent · l'isolation par établissement est appliquée sur les tables du module.

**Écarts fermés le 17 août 2026 (chantier 16)** :

| Règle | Constat avant | Après chantier 16 |
|---|---|---|
| **M1-7** | `CreateRoomAction` acceptait `floor_id` null | `CreateRoomAction` lève `RoomWithoutStructureException` si `floor` ou `building` null |
| **M1-12** | `CreateEstablishmentAction` forçait `STATUS_DRAFT` sans signal explicite côté UI | Émet `EstablishmentIncomplete` (informatif) quand devise OU `tax_id` manquent — `STATUS_DRAFT` reste appliqué pour le premier établissement du groupe |
| **M1-14** | `PauseEstablishmentAction` n'émettait aucun signalement pour les réservations futures | Listener `NotifyExistingReservationsOnPause` marque chaque réservation future confirmée en `pending_reallocation` et émet `ReservationAffectedByEstablishmentPause` |
| **M1-15** | Aucune colonne `reopen_at`, aucun scheduler | Colonne `reopen_at` ajoutée, commande planifiée `establishments:reactivate-paused` (quotidien), action `ReactivateEstablishmentAction` |
| **M1-18** | Aucun `logo_url` sur `establishments` | Colonne `logo_url` ajoutée (distinct de `Brand.charter.logo_url`) |
| **M1-19** | `star_rating` en base mais aucun consommateur downstream | Table `regulatory_mentions` (pays × classement), seeder Cameroun, service `RegulatoryMentionResolver` |
| **P1-6** | `rate_plans` sans FK vers les politiques | Colonnes `cancellation_policy_id` + `guarantee_policy_id` FK NOT NULL (en deux temps : nullable d'abord, NOT NULL après backfill) ; action `PublishRatePlanAction` refuse la publication sans les deux |

**Bug runtime résolu** : `POST /establishments/add-hotel` n'était branché à aucune route — l'UI appelait un chemin mort (404). Route ajoutée sous `POST /group/establishments/add-hotel` (espace groupe, conforme à ADR-0031) ; le client API a été mis à jour.

**Bug runtime résolu — structure physique jamais créable (signalé par un test utilisateur réel, 25 août 2026)** : `StructureController` (bâtiments/ailes/étages, écran `/establishments/{id}/buildings`) résout l'établissement via l'en-tête `X-Establishment-Id`, exactement comme tout le reste du portail Établissement — mais ses huit routes étaient enregistrées dans `routes/api.group.php`, sous un préfixe `establishments/{establishmentId}/structure/...` que ce contrôleur ne lit jamais. Le client API appelait de son côté `/establishments/{id}/structure/...` (sans même le préfixe `group/`) : ces routes n'ont donc **jamais été atteignables**, ni depuis l'écran, ni par construction. Déplacées vers `routes/api.establishment.php` (`establishment/structure/*`, sans le paramètre d'URL inutile), mêmes permissions que `setup`/`activate`/`pause` (`establishment.config.read`/`update`). Au passage : aucune création d'étage n'était possible depuis l'écran (un indice affichait crûment `POST /buildings/{id}/floors` — un point d'accroche technique visible à l'écran, interdit) ; un formulaire de création a été ajouté, symétrique à celui des ailes. Vérifié par exécution navigateur réelle : bâtiment → aile → étage créés en séquence, avec succès.

**Bugs runtime résolus (signalés par un test utilisateur réel, 25 août 2026)** : le lien « Mise en service » de la sidebar back-office pointait vers `/establishments/setup` (sans identifiant), résolu par Next.js comme la page `establishments/[id]` avec `id="setup"` — « établissement introuvable » systématique. Nouvelle route littérale `establishments/setup` (priorité sur la route dynamique), qui résout l'établissement de la session courante avant de déléguer au même écran, comme le font déjà `/configuration` et `/terminals`. Une fois la route atteinte, `EstablishmentSetupResource::checklist()` échouait en cascade sur trois colonnes fantômes jamais corrigées après des refontes antérieures : `rate_plans.is_published` (remplacé par `status` — Chantier 28), `document_sequences.type` (la vraie colonne est `document_type` — Chantier 29), `roles.code` (la vraie colonne est `slug`, et le slug cherché, `establishment_admin`, n'existe pas — le vrai est `administrator`). L'écran n'avait donc **jamais pu s'afficher**, quel que soit l'établissement, depuis sa livraison (Chantier 16). Corrigé, vérifié par exécution navigateur réelle (18 chambres, XAF, 02/06 pré-requis renseignés, affichés correctement).

---

## Zones ouvertes

**Q1 — Le décompte du quota se fait-il à la création ou à la validation ?** ✅ **Tranché par D-056** — décompte à la création, libéré en cas de refus motivé.

**Q2 — Que deviennent les réservations futures d'un établissement mis en pause ?** ✅ **Tranché partiellement par D-057** — marquage en `pending_reallocation`, sort final à la main de l'opérateur (relogement, annulation, confirmation en exception). Reste ouvert : le délai d'escalade vers le directeur d'établissement ou le groupe quand une réservation n'est pas traitée.

**Q3 — Un utilisateur peut-il appartenir à plusieurs départements ?** ✅ **Tranché par D-058** — oui, sans conséquence sécurité (ET-10). La table pivot `user_establishment` autorise plusieurs lignes par couple `(user_id, establishment_id)` avec `department_id` distinct.
