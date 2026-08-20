# M4 — Administration & sécurité des accès

> **Statut** : lot 8 — soumis à validation
> **Module socle** — requis par chaque action de chaque module
> **Prérequis** : [permissions.md](../../02-architecture/permissions.md)

---

## Objectif

> Garantir que **chaque action du système est faite par quelqu'un d'identifié, qui en avait le droit, et qu'on peut le prouver** — tout en respectant les obligations de protection des données personnelles.

## Niveaux concernés

**Les trois.** C'est le seul module dans ce cas, et c'est sa raison d'être : chaque niveau a ses propres habilitations, mais le mécanisme est unique.

| Niveau | Ce que le module y fait |
|---|---|
| **Super Admin** | Équipe éditeur, rôles plateforme exclusifs, accès support, audit des accès cross-tenant |
| **Groupe** | Rattachements groupe, désignation des directeurs, audit des actions groupe |
| **Établissement** | Utilisateurs, rôles internes, terminaux, seuils, audit d'exploitation, conformité RGPD |

---

## Règles métier

### Habilitations

| # | Règle | Source |
|---|---|---|
| **M4-1** | Un droit résulte toujours d'un **rattachement explicite** — utilisateur, périmètre, rôle, date, révocable. Jamais de la position dans la hiérarchie | Tranché — [P4](../../00-vision/principes-directeurs.md#p4--un-droit-à-un-niveau-nen-accorde-jamais-un-autre) |
| **M4-2** | Trois périmètres d'habilitation : plateforme, groupe, établissement. Un rôle ne vaut que dans le sien | Tranché — [permissions §2](../../02-architecture/permissions.md#2-les-trois-périmètres-dhabilitation) |
| **M4-3** | Un utilisateur peut détenir plusieurs habilitations, y compris à des niveaux différents. Elles restent **strictement indépendantes** | Tranché — permissions A1 |
| **M4-4** | Les permissions effectives dans un périmètre sont l'**union** des rôles détenus **dans ce périmètre**. Jamais l'union entre périmètres | Tranché — permissions A2 |
| **M4-5** | ~~Le catalogue de rôles est **fermé**. Un rôle peut être affiné **par retrait** de permissions, jamais par ajout~~ | Supersédé par [D-046](../../00-vision/journal-decisions.md#d-046--composition-libre-de-rôles-personnalisés-ajout-et-retrait-aux-trois-périmètres--supersède-d-021) — la composition est désormais **libre** (ajout et retrait) aux trois périmètres. Le catalogue de rôles reste la base (rôles système non modifiables), mais chaque dirigeant peut créer des rôles personnalisés et les composer librement |
| **M4-6** | Le rôle **plateforme est exclusif** : un membre de l'équipe éditeur en détient exactement un | Tranché — [D-011](../../00-vision/journal-decisions.md#d-011--le-vendor-staff-nest-pas-un-quatrième-acteur-cest-le-catalogue-de-rôles-du-périmètre-plateforme) |
| **M4-7** | Nul n'accorde une permission qu'il ne détient pas. Nul n'accorde hors de son périmètre. Nul ne s'auto-attribue une habilitation | Tranché — permissions G1 à G3 |
| **M4-8** | Le responsable de groupe désigne le **directeur d'établissement**, et lui seul. Tous les autres rôles sont attribués depuis l'établissement | Tranché — [D-020](../../00-vision/journal-decisions.md#d-020--le-responsable-de-groupe-désigne-le-directeur-détablissement-et-lui-seul) |
| **M4-9** | Une habilitation expirée cesse de produire effet sans intervention. Une habilitation révoquée n'est pas effacée | Tranché — permissions G7, [P8](../../00-vision/principes-directeurs.md#p8--rien-ne-disparaît) |
| **M4-10** | Un utilisateur n'accède qu'aux établissements pour lesquels il dispose d'un droit explicite | Specs V1 M4, confirmé |

### Authentification

| # | Règle | Source |
|---|---|---|
| **M4-11** | Une authentification renforcée est exigée pour les comptes sensibles — comptabilité, direction, équipe éditeur pouvant exercer un accès support — et pour l'enrôlement d'un terminal | Specs V1 M4, confirmé |
| **M4-12** | Un utilisateur **déjà connu** d'un terminal **déjà enrôlé** peut s'authentifier hors-ligne, avec ses permissions de la dernière synchronisation | Tranché — [O10](../../02-architecture/offline-powersync.md#71-lauthentification-hors-ligne) |
| **M4-13** | Une révocation d'utilisateur ou de terminal est prioritaire : elle prend effet dès la première reconnexion | Tranché — O11 |
| **M4-14** | Une politique de mots de passe et une gestion des sessions sont appliquées. Un utilisateur voit et révoque ses sessions actives | Specs V1 M4, confirmé |

### Seuils de validation

| # | Règle | Source |
|---|---|---|
| **M4-15** | Un seuil est du **paramétrage** par établissement, jamais codé en dur | Tranché — [P9](../../00-vision/principes-directeurs.md#p9--la-personnalisation-est-de-la-donnée-jamais-du-code) |
| **M4-16** | Le dépassement d'un seuil **ne bloque pas** : il déclenche un circuit de validation. L'action reste en attente, ni perdue ni exécutée | Tranché — permissions A9 |
| **M4-17** | Le validateur n'est **jamais** le demandeur. Aucune auto-validation | Tranché — permissions A10 |
| **M4-18** | Un seuil ne peut être supprimé que par le rôle d'administration le plus élevé du périmètre | Specs V1 M6, confirmé |

### Traçabilité

| # | Règle | Source |
|---|---|---|
| **M4-19** | Le journal d'audit est **append-only** : jamais modifié, jamais effacé | Tranché — [P8](../../00-vision/principes-directeurs.md#p8--rien-ne-disparaît) |
| **M4-20** | Chaque action sensible est journalisée avec auteur, terminal d'origine, horodatage, et motif le cas échéant — y compris réalisée hors-ligne puis synchronisée | Specs V1 M4, confirmé |
| **M4-21** | Toute attribution, modification et révocation d'habilitation est journalisée | Tranché — permissions A3 |
| **M4-22** | Un accès support de l'éditeur est journalisé à l'ouverture **et à chaque consultation**, et reste **visible du client** | Tranché — [D-012](../../00-vision/journal-decisions.md#d-012--paramètres-de-laccès-support-de-léditeur) |
| **M4-23** | **L'usurpation d'identité est interdite.** Un intervenant plateforme agit toujours sous sa propre identité | Tranché — D-012, permissions A14 |

### Protection des données personnelles

| # | Règle | Source |
|---|---|---|
| **M4-24** | Les données personnelles ne sont conservées que pour la durée légale ou contractuelle définie | Specs V1 M4, confirmé |
| **M4-25** | Une demande de droit à l'oubli déclenche une **anonymisation encadrée** : neutralisation des champs identifiants, conservation des agrégats financiers non identifiants nécessaires à la comptabilité | Specs V1 M4 + V3 §12.3, confirmé |
| **M4-26** | L'anonymisation n'est exécutée **qu'après vérification** de l'absence d'obligation légale de conservation — litige en cours, facture récente | Specs V2 M4, confirmé |
| **M4-27** | Une demande de droit d'accès produit un export structuré de l'ensemble des données détenues sur la personne | Specs V3 §12.3, confirmé |
| **M4-28** | Toute suppression ou anonymisation de donnée client est tracée, y compris lorsqu'elle résulte d'une demande RGPD | Specs V1 M4, confirmé |
| **M4-29** | Une demande de droit à l'oubli doit se propager à **toutes les fiches appariées** du groupe | Tranché — [D-009](../../00-vision/journal-decisions.md#d-009--guest-360--la-fiche-client-appartient-à-létablissement-le-groupe-tient-un-annuaire-de-correspondance) — modalités à préciser en M24 |
| **M4-30** | Les champs particulièrement sensibles — numéro de pièce d'identité, coordonnées bancaires — sont chiffrés au niveau applicatif | Specs V3 §12.2, confirmé |

---

## Données manipulées

| Entité | Rôle |
|---|---|
| **Utilisateur** | Compte d'accès à la plateforme |
| **Rôle** | Ensemble nommé de permissions, catalogue **système** global + rôles personnalisés (D-046) composables librement par ajout/retrait  |
| **Permission** | Droit unitaire : module · objet · action |
| **Habilitation** | Rattachement utilisateur × périmètre × rôle, daté et révocable |
| **Invitation** | Proposition de rejoindre un périmètre, nominative, à durée limitée, à usage unique |
| **Session** | Connexion active, consultable et révocable |
| **Seuil de validation** | Limite au-delà de laquelle une action part en validation |
| **Demande de validation** | Action en attente d'approbation |
| **Entrée d'audit** | Trace append-only d'une action sensible |
| **Demande RGPD** | Droit d'accès ou droit à l'oubli, avec son état de traitement |
| **Accès support** | Habilitation temporaire de l'éditeur, motivée et à expiration |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M4 → **tous** | — | L'autorisation de chaque action, et sa trace |
| M4 ← M1 | Établissements | Périmètres, départements, terminaux |
| M4 ↔ M6 | Configuration | Les seuils de validation et les circuits sont paramétrés en M6, appliqués par M4 |
| M4 → M41 | Notifications | Alerte de sécurité, demande de validation en attente, accès support ouvert |
| M4 → M39 | Documents | Droits d'accès aux documents, durées de conservation |
| M4 ← M7 | Abonnements | Un groupe suspendu perd l'accès fonctionnel |
| M4 ↔ M24 | CRM | Anonymisation et export des données d'un client hébergé |

---

## Comportement hors-ligne

**En ligne, sauf l'authentification.**

| Fonction | Mode | Pourquoi |
|---|---|---|
| Authentification d'un utilisateur connu sur terminal enrôlé | **Hors-ligne** | Un réceptionniste doit pouvoir prendre son poste pendant une coupure |
| Vérification des permissions | **Hors-ligne**, sur l'état de la dernière synchronisation | Sans elle, aucune action terrain n'est possible |
| Journalisation d'audit | **Hors-ligne**, remontée différée | Une action hors-ligne doit laisser une trace, sinon la traçabilité a un trou |
| Enrôler un terminal, créer un utilisateur, attribuer un rôle | **En ligne** | Créer un droit hors du contrôle du serveur est un trou de sécurité |
| Traitement RGPD | **En ligne** | Opération irréversible, jamais dans l'urgence |

**Risque assumé** : un utilisateur révoqué pendant une coupure conserve son accès jusqu'à la reconnexion du terminal. Borné par la fenêtre de 48 h, tracé, et la contrepartie — un hôtel incapable de faire travailler son personnel pendant une panne — serait pire.

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Gérer l'équipe éditeur | Super administrateur |
| Désigner un directeur d'établissement | Responsable de groupe |
| Attribuer les rôles d'exploitation | Directeur ou administrateur d'établissement |
| Enrôler ou révoquer un terminal | Administrateur d'établissement — action sensible |
| Consulter le journal d'audit | Directeur, administrateur, et l'éditeur sur son propre périmètre |
| Traiter une demande RGPD | Rôle de conformité désigné dans l'établissement |
| Exercer un accès support | Super administrateur, Support plateforme, Ingénierie plateforme |

---

## Écarts avec le code actuel

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M4-É1** | **Le périmètre groupe n'existe pas** : une habilitation exige obligatoirement un établissement. À l'inscription, le rôle de niveau groupe est donc attribué rattaché à un établissement | **Bloquant** | 🟨 **En correction — chantier 7 engagé (9 août 2026)**. `RoleScope` (platform/group/establishment), pivot `user_groups`, `user_roles.establishment_id` nullable avec contrainte CHECK anti-double-périmètre (`V49`, vert). Catalogue cible 5+5+21 rôles posé par `EstablishmentRole`/`GroupRole`/`VendorRole`, mais son seedage n'est pas encore prouvé par test (voir plan — vague 0.9). Détail : [plan — chantier 7](../../05-execution/plan.md#chantier-7--niveau-groupe) |
| **M4-É2** | **Deux modèles d'habilitation coexistent** sans règle de préséance : un rôle en texte libre sur le rattachement utilisateur-établissement, et un modèle rôles/permissions structuré. Le code documente lui-même le premier comme « legacy » tout en continuant à l'alimenter | **Élevée** | Tranché — M4-1 |
| **M4-É3** | L'accès de l'éditeur est un **contournement global et permanent** de l'isolation, sans motif, sans durée, sans accord ni visibilité côté client | **Élevée** | Tranché — M4-22 |
| **M4-É4** | Le rôle de support porte la capacité d'**usurper l'identité** d'un utilisateur client | **Élevée** | Tranché — M4-23 |
| **M4-É5** | **Aucune fonction RGPD** n'existe : ni anonymisation, ni export de données, ni suivi des demandes, ni purge par durée de conservation | **Élevée** | Tranché — M4-25 à M4-28 |
| **M4-É6** | Les **seuils de validation** existent comme donnée mais ne sont reliés à aucun circuit d'approbation : aucun mécanisme ne met une action en attente | **Moyenne** | Tranché — M4-16 |
| **M4-É7** | Le catalogue de rôles est plus pauvre que les besoins métier : ni chef de réception, ni night auditor, ni responsable de point de vente, ni directeur financier, ni responsable qualité, ni aucun rôle de périmètre groupe | **Faible** | 🟨 **En correction (9 août 2026)** — les enums `EstablishmentRole` (21 rôles), `GroupRole` (5 rôles) et `VendorRole` (5 rôles) posent le catalogue cible de [permissions §4](../../02-architecture/permissions.md#4-catalogue-des-rôles). Le seedage effectif en base (31 rôles attendus) n'est pas encore prouvé par un test qui invoque réellement le seeder — voir plan, vague 0.9 |
| **M4-É8** | L'authentification hors-ligne n'est pas traitée : un terminal déconnecté ne peut pas faire prendre son poste à un utilisateur | **Élevée** | Tranché — M4-12 |
| **M4-É9** | Le chiffrement applicatif des champs sensibles est **déclaré mais pas appliqué** : le champ de pièce d'identité est masqué en sortie sans être chiffré en base | **Élevée** | Tranché — M4-30 |
| **M4-É10** | Le mécanisme d'invitation exige un établissement de rattachement, ce qui le rend inutilisable pour inviter un prospect ou un utilisateur de périmètre groupe | **Moyenne** | Tranché — [D-024](../../00-vision/journal-decisions.md#d-024--lentrée-se-fait-sur-invitation-après-accord-commercial) |

**Ce qui est conforme** : authentification, sessions révocables, authentification renforcée par second facteur, réinitialisation de mot de passe, invitations, journal d'audit append-only et partitionné, attribution et révocation de rôles avec traçabilité.

---

## Zones ouvertes

**Q1 — Lequel des deux modèles d'habilitation fait foi ?** Le modèle structuré est le seul compatible avec la cible. Reste à décider du sort de l'autre : suppression, ou conservation en lecture pendant une transition. *Ma recommandation : le modèle structuré fait foi immédiatement, l'autre est supprimé — deux sources de vérité sur les droits est un risque de sécurité, pas une dette de confort.*

**Q2 — Qui porte la responsabilité RGPD dans un établissement ?** Aucun rôle du catalogue n'est explicitement responsable de la conformité. Faut-il un rôle dédié, ou est-ce une permission attachée au directeur ?

**Q3 — Quelle durée de conservation par défaut, et par type de donnée ?** M4-24 renvoie à « la durée légale ou contractuelle », qui varie par juridiction. C'est du paramétrage M6, mais les valeurs par défaut doivent être définies.

**Q4 — Une habilitation peut-elle être suspendue plutôt que révoquée ?** Cas réel : arrêt maladie, congé long. Suspendre évite de reconstruire les droits au retour. À trancher.
