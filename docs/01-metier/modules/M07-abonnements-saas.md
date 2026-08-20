# M7 — Abonnements & facturation SaaS

> **Statut** : lot 8 — soumis à validation
> **Module socle** — détermine le droit d'usage de la plateforme
> **Prérequis** : [niveau Super Admin](../niveau-super-admin/README.md), [niveau Groupe](../niveau-groupe/README.md)

---

## Objectif

> Gérer la relation commerciale entre l'éditeur et ses clients — offres, souscriptions, quotas, facturation — **sans jamais interférer avec l'exploitation hôtelière**.

Le second membre de la phrase est une contrainte forte : un problème commercial ne doit jamais empêcher un client d'accueillir un client.

## Niveaux concernés

| Niveau | Ce que le module y fait |
|---|---|
| **Super Admin** | Catalogue des offres · invitations · suivi des souscriptions · facturation · relances · suspension |
| **Groupe** | Consultation de sa souscription, de sa consommation et de ses factures · demandes de mise à niveau · plafonds internes |
| **Établissement** | Rien en propre. Il **subit** les effets de la souscription du groupe |

**Point structurant** : la souscription est rattachée au **groupe** ([D-007](../../00-vision/journal-decisions.md#d-007--la-souscription-est-rattachée-au-groupe-et-porte-un-quota-détablissements)). C'est un écart majeur avec le code actuel.

---

## Règles métier

### Offres et souscriptions

| # | Règle | Source |
|---|---|---|
| **M7-1** | Un plan définit le tarif, le cycle de facturation et les quotas inclus. **Tous les modules sont disponibles à tout établissement, quel que soit le plan** | Specs V1 M7 (modules activés), précisée par [D-048](../../00-vision/journal-decisions.md#d-048--un-plan-ne-segmente-plus-par-module--tous-les-modules-sont-disponibles-à-tout-établissement--précise-m7-1) le 17 août 2026 |
| **M7-2** | La souscription est rattachée au **groupe**, jamais à un établissement | Tranché — [D-007](../../00-vision/journal-decisions.md#d-007--la-souscription-est-rattachée-au-groupe-et-porte-un-quota-détablissements) |
| **M7-3** | La souscription porte un **quota d'établissements**. Un groupe ne peut créer au-delà | Tranché — D-007 |
| **M7-4** | Les quotas de notifications et de stockage sont **globaux au groupe**, la consommation restant ventilable par établissement | Tranché — [D-016](../../00-vision/journal-decisions.md#d-016--les-quotas-de-notifications-et-de-stockage-sont-globaux-au-groupe) |
| **M7-5** | Le groupe peut fixer des **plafonds internes** par établissement. C'est du paramétrage groupe, pas une clause du plan | Tranché — D-016 |
| **M7-6** | États d'une souscription : essai · actif · suspendu · résilié | Specs V1 M7, confirmé |
| **M7-7** | Une **période d'essai** à durée limitée est possible. C'est une **condition négociée**, pas un mécanisme automatique | Tranché — [D-024](../../00-vision/journal-decisions.md#d-024--lentrée-se-fait-sur-invitation-après-accord-commercial) |
| **M7-8** | Un changement de forfait **à la hausse** s'applique immédiatement avec proratisation ; **à la baisse**, à la prochaine échéance | Specs V1 M7, confirmé |
| **M7-9** | Les quotas sont réinitialisés au début de chaque période de facturation, sauf accord de report | Specs V1 M7, confirmé |

### Entrée et invitations

| # | Règle | Source |
|---|---|---|
| **M7-10** | Il n'existe **aucune inscription publique**. Toute création de groupe procède d'une invitation valide | Tranché — [D-024](../../00-vision/journal-decisions.md#d-024--lentrée-se-fait-sur-invitation-après-accord-commercial) |
| **M7-11** | Une invitation est **nominative, à durée limitée, révocable et à usage unique**. Elle porte l'offre convenue | Tranché — D-024 |
| **M7-12** | Le propriétaire confirme le plan négocié ; il ne le choisit pas librement dans un catalogue | Tranché — D-024 |
| **M7-13** | Un établissement au-delà du premier est **en attente** jusqu'à validation de l'éditeur | Tranché — D-007 |

### Quotas et dépassements

| # | Règle | Source |
|---|---|---|
| **M7-14** | La consommation est mesurée en continu et comparée au quota | Specs V1 M7, confirmé |
| **M7-15** | À l'approche du seuil, une alerte part **au client et à l'éditeur**, avec proposition de mise à niveau | Specs V1 M7 + V2, confirmé |
| **M7-16** | Le dépassement se traite par facturation à l'usage **ou** par blocage, selon la politique attachée au plan | Specs V1 M7, confirmé |
| **M7-17** | Un dépassement ne bloque **jamais** une opération d'exploitation critique — check-in, encaissement, facturation. Seules les fonctions non critiques dégradent | Tranché — [SA-17](../niveau-super-admin/README.md#quotas-et-alertes) |
| **M7-18** | La vérification du droit d'usage **ne peut pas être un appel synchrone** au niveau plateforme au moment d'une opération d'exploitation | Tranché — [ET-20](../niveau-etablissement/README.md#exploitation-et-continuité) |

### Impayé, suspension, résiliation

| # | Règle | Source |
|---|---|---|
| **M7-19** | En cas d'impayé au-delà du délai contractuel, la souscription passe en **suspendu** | Specs V1 M7, confirmé |
| **M7-20** | Un groupe suspendu **conserve l'intégralité de ses données** pendant la période de grâce et perd l'accès fonctionnel | Specs V1 M7, confirmé |
| **M7-21** | La suspension est **réversible par le seul règlement**, sans perte ni dégradation d'aucune donnée | Tranché — [SA-8](../niveau-super-admin/README.md#clients-et-souscriptions) |
| **M7-22** | À la résiliation, le groupe **perd l'accès** à la plateforme. Ses données sont **conservées**, non supprimées | Tranché — [D-015](../../00-vision/journal-decisions.md#d-015--la-résiliation-coupe-laccès-sans-supprimer-les-données) |

### Facturation SaaS

| # | Règle | Source |
|---|---|---|
| **M7-23** | La facturation SaaS est **strictement distincte** de la facturation hôtelière (M30). Deux cycles, deux numérotations, deux destinataires | Specs V1 M7, confirmé |
| **M7-24** | Une facture d'abonnement est émise automatiquement en fin de période et transmise au groupe | Specs V1 M7, confirmé |
| **M7-25** | À l'entrée en cours de période, une première facture est émise **au prorata** jusqu'à la prochaine échéance standard | Specs V2 M7, confirmé |
| **M7-26** | La facturation SaaS respecte le nombre de décimales de la devise de facturation | Tranché — [D-027](../../00-vision/journal-decisions.md#d-027--premier-marché--le-cameroun) |

---

## Données manipulées

| Entité | Rôle | Famille |
|---|---|---|
| **Plan** | Offre commerciale : quotas, tarif, cycle, période d'essai (D-048 — ne segmente plus par module) | C |
| **Invitation d'entrée** | Ouverture d'accès nominative, portant l'offre convenue | C |
| **Souscription** | Engagement d'un groupe sur un plan : dates, état, quotas | B et C |
| **Consommation de quota** | Mesure de l'usage sur la période, ventilable par établissement | B |
| **Plafond interne** | Limite fixée par le groupe à un établissement | B |
| **Facture SaaS** | Facture d'abonnement émise par l'éditeur au groupe | C |
| **Demande de validation d'établissement** | Établissement créé, en attente d'approbation | C |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M7 → M1 | Établissements | Quota d'établissements · validation des créations |
| M7 → M4 | Sécurité | Un groupe suspendu perd l'accès fonctionnel |
| M7 ↔ M41 | Notifications | Consommation du quota d'envoi · alertes de quota, de validation, d'impayé |
| M7 ↔ M39 | Documents | Consommation du quota de stockage |
| M7 → **tous** | — | Suspension pour impayé : perte d'accès fonctionnel (D-048 — plus de segmentation par module en amont) |

---

## Comportement hors-ligne

**En ligne strictement.**

**Mais la conséquence la plus importante du module est une contrainte hors-ligne.** M7-18 interdit de vérifier le droit d'usage par un appel synchrone au moment d'une opération d'exploitation. Un terminal hors-ligne ne peut pas demander à la plateforme si le groupe est à jour de ses paiements — et ne doit jamais avoir à le faire.

**Conséquence de conception** : l'état d'usage — souscription active, quotas restants — fait partie de la **fenêtre de travail** descendante du terminal, au même titre que les tarifs. Il est donc, comme elle, potentiellement périmé de 48 h. C'est assumé : mieux vaut un établissement qui exploite deux jours de trop qu'un hôtel bloqué au comptoir.

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Créer et modifier un plan | Super administrateur |
| Émettre une invitation d'entrée | Super administrateur, Commercial éditeur |
| Valider ou refuser un établissement | Super administrateur |
| Suspendre pour impayé | Super administrateur, Finance éditeur |
| Émettre et suivre les factures SaaS | Finance éditeur |
| Consulter sa souscription et sa consommation | Responsable de groupe, Contrôleur de gestion groupe |
| Demander une mise à niveau | Responsable de groupe |
| Fixer un plafond interne | Responsable de groupe |

---

## Écarts avec le code actuel

Le module est **fonctionnellement riche** mais rattaché au mauvais niveau.

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M7-É1** | La souscription est rattachée à l'**établissement**, pas au groupe. Tout le modèle commercial en découle faussé | **Élevée** | Tranché — M7-2 |
| **M7-É2** | Le plan porte pourtant déjà un **quota d'établissements**. Rattaché à un établissement, ce quota n'a aucun sens et n'est vérifié nulle part | **Élevée** | Tranché — M7-3 |
| **M7-É3** | Aucune **validation** d'établissement : la création est directe et immédiate | **Élevée** | Tranché — M7-13 |
| **M7-É4** | L'entrée se fait par une **inscription ouverte** avec choix libre d'un plan public, sans invitation ni accord préalable | **Élevée** | Tranché — M7-10 à M7-12 |
| **M7-É5** | La consommation de quota n'est **alimentée par aucun module** : ni les notifications, ni le stockage documentaire ne la remontent | **Élevée** | Tranché — M7-14 |
| **M7-É6** | Aucune garantie que le dépassement ne bloque pas une opération critique. La politique de dépassement propose un blocage sans distinguer les fonctions critiques | **Élevée** | Tranché — M7-17 |
| **M7-É7** | Le droit d'usage n'est pas exposé dans la fenêtre de travail hors-ligne | **Moyenne** | Tranché — M7-18 |
| **M7-É8** | Aucune notion de **plafond interne** par établissement | **Faible** | Tranché — M7-5 |
| **M7-É9** | Aucune procédure de résiliation ni de fin de vie d'un groupe | **Moyenne** | Tranché — M7-22 |
| **M7-É10** | **Aucune souscription ne devient `suspended` sans action humaine.** `SuspendSubscriptionAction` (`app/Domain/Subscription/Actions/SuspendSubscriptionAction.php:41`) est le seul écrivain de l'état `suspended`, et ses deux seuls appelants sont des points d'entrée HTTP déclenchés à la main (`SubscriptionController@suspend`, `PlatformController.php:202`). Aucune tâche planifiée, aucun job, aucun écouteur ne rapproche une facture SaaS échue du délai contractuel pour opérer la transition : **M7-19 n'est exécuté par aucun code** — la seule façon pour un abonnement de passer en suspendu est une décision manuelle du Super Admin dans son portail. Le middleware `EnsureSubscriptionActive` (`app/Http/Middleware/EnsureSubscriptionActive.php:78`) bloque correctement l'écriture d'un groupe **déjà** suspendu (423 `SUBSCRIPTION_SUSPENDED`), mais rien ne rend jamais un groupe suspendu de lui-même. ⚠️ *Précision d'audit, 20 août 2026 : le volet « renouvellement » initialement rattaché à cet écart — commande `subscriptions:renew-due` non planifiée, en contradiction avec [plan.md, chantier 15 sous-lot 6](../../05-execution/plan.md#chantier-15--portail-super-admin--refonte-rbac-dynamique-global-et-facturation-saas-) — **est infirmé**. La commande est bien planifiée, toutes les heures, dans `app/Providers/AppServiceProvider.php:88-100` — et non dans `routes/console.php`, qui ne porte que `establishments:reactivate-paused` : c'est une lecture partielle de ce seul fichier qui a produit le faux positif, le dépôt planifiant à deux endroits distincts. La transition essai → actif à l'échéance est elle aussi couverte (`RenewSubscriptionAction.php:46-48`, déclenchée par `current_period_ends_at <= maintenant`). `plan.md` est exact sur ce point, et aucune régression n'est constatée.* | **Élevée** | **Constaté par audit (20 août 2026)** — non tranché |
| **M7-É11** | **Les points d'entrée d'administration d'abonnement ne sont protégés par aucune autorisation.** `routes/api.php:315-322` déclare `POST subscription/` (souscrire), `change-plan`, `suspend`, `reactivate` et `cancel` sous `auth:sanctum` **seul** — sans `platform.admin`, sans `require.permission`, sans policy. Les méthodes correspondantes n'effectuent aucun contrôle de leur côté : elles lisent un `subscription_id` **dans le corps de la requête** et l'exécutent tel quel (`SubscriptionController.php:104-118`, `:123-135`, `:140-154`), sans jamais vérifier que la souscription visée relève du groupe de l'appelant. Le commentaire du contrôleur annonce pourtant « super admin only » (`SubscriptionController.php:101`). **Conséquence** : n'importe quel utilisateur authentifié — y compris un compte d'exploitation d'un établissement — peut suspendre, réactiver, résilier ou changer le plan de **n'importe quel groupe** de la plateforme en désignant son identifiant. La garantie M7-19 / M7-21 (suspension réservée à l'éditeur, réversible par le seul règlement) est annulée en pratique. Le même défaut avait été corrigé le 11 août 2026 sur les routes de plans voisines (`api.php:309`), sans être étendu à ce groupe de routes | **Critique — faille de sécurité active** | ✅ **Fermé (20 août 2026, Chantier 19)** — les 5 routes `POST subscription/{subscribe, change-plan, suspend, reactivate, cancel}` sont désormais regroupées sous le middleware `['auth:sanctum', 'platform.admin']` (`routes/api.php` :327) — le même patron que `plans/*` quelques lignes au-dessus, qui avait été corrigé le 11 août 2026 mais sans être étendu à ce groupe. Le `SubscriptionController` n'effectue plus de contrôle applicatif de second niveau, comme documenté dans son commentaire d'origine (« super admin only ») : la garde au niveau routeur est désormais la seule défense. Preuve : `tests/Feature/Subscription/SubscriptionAdminGuardTest.php` (5 tests Pest) — un utilisateur d'exploitation authentifié (`is_platform_admin = false`, rattaché à un établissement) reçoit 403 sur chacune des 5 routes, et l'état métier sous-jacent (souscription, plan) est inchangé après l'appel. La granularité fine `platform.subscription.manage` (Commercial / Finance éditeur autorisés ou non) reste un chantier distinct, documenté hors séquence. |
| **M7-É12** | **Les quotas mesurés ne sont presque jamais opposés à une action** — précise **M7-É5**. `RecordQuotaUsageAction` (`app/Domain/Subscription/Actions/RecordQuotaUsageAction.php`) est correctement implémentée — verrou, événement `QuotaExceeded`, politique `OVERAGE_BLOCK` — mais **n'a aucun appelant dans `app/`** : code mort, jamais invoqué en dehors de ses propres tests. Le quota d'établissements, seul quota réellement vérifié quelque part (`AddHotelToGroupAction.php:82`), est contournable : l'écran groupe de création d'établissement appelle `POST /api/v1/group/establishments` (`hotel-erp-web/apps/app/src/features/group-establishments/use-mutations.ts:20`) → `EstablishmentController@store` (`:58`) → `CreateEstablishmentAction`, qui **ne vérifie aucun quota** ; seule la route `POST group/establishments/add-hotel` (`routes/api.group.php:115`), non employée par l'écran actuel, passe par l'action gardée. Le quota d'utilisateurs (`included_users`) n'est lu que par les Actions de plan elles-mêmes, jamais opposé à la création d'un utilisateur — recoupe **Q4** ci-dessous. `StorageQuotaService` (M39) mesure sans jamais bloquer, mais c'est **assumé par M39-6** : ce n'est pas un écart | **Élevée** | **Constaté par audit (20 août 2026)** — non tranché |
| **M7-É13** | **Le droit d'usage n'est pas révoqué dans le circuit hors-ligne à la suspension** — précise **M7-É7**. `IssuePowerSyncTokenController` (`app/Http/Controllers/Api/V1/Sync/IssuePowerSyncTokenController.php:67-79`) émet un jeton de réplication PowerSync dont la charge utile ne porte que l'utilisateur, l'établissement et le terminal — **aucun état d'abonnement** — pour une durée de vie par défaut d'une heure (`powersync.jwt_ttl_seconds`, 3600 s). À la suspension d'un groupe, un terminal déjà raccordé au flux continue donc de lire et d'écrire jusqu'à l'expiration de son jeton. Ce cas est **distinct** de la fenêtre de 48 h assumée par M7-18 : celle-ci porte sur la fraîcheur de la donnée transportée, celui-ci sur le **canal de réplication lui-même**. Aucune règle existante ne le couvre | **Moyenne** | **Constaté par audit (20 août 2026)** — non tranché |
| **M7-É14** | **Aucun traitement d'interface du refus d'accès pour abonnement inactif.** *Côté établissement* : `packages/api-client/src/http-client.ts` n'intercepte que le 401 (`:231`, `:329`) ; aucun écran de `hotel-erp-web/apps/app/` ne traite les codes émis par `EnsureSubscriptionActive` — `SUBSCRIPTION_SUSPENDED` (423), `SUBSCRIPTION_CANCELLED` et `NO_SUBSCRIPTION` (402). Un utilisateur d'un groupe suspendu reçoit donc le message brut du serveur, **en anglais, non traduit**, sans bannière ni écran de blocage explicite — contraire à l'interdit « aucun élément technique visible dans l'interface ». *Côté groupe* : `apps/app/app/group/subscription/subscription-page.tsx:220,246` affiche un badge d'état en lecture seule, sans liste des établissements impactés ni rappel des jours de grâce restants — le responsable de groupe ne voit pas la conséquence opérationnelle de la suspension sur ses hôtels | **Moyenne** | **Constaté par audit (20 août 2026)** — non tranché |

**Ce qui est conforme** : catalogue de plans avec quotas de notifications, de stockage, d'utilisateurs **et d'établissements** · politique de dépassement (blocage ou facturation) · période d'essai · cycle complet souscrire, changer de plan, suspendre, réactiver, résilier, renouveler · génération de factures · mesure de consommation de quota · événements de dépassement et de changement d'état.

---

## Zones ouvertes

**Q1 — Durée maximale de conservation après résiliation.** [D-015](../../00-vision/journal-decisions.md#d-015--la-résiliation-coupe-laccès-sans-supprimer-les-données) conserve sans limite. Une conservation indéfinie entre en tension avec le principe RGPD de limitation de durée. À fixer **contractuellement**, avec les modalités de restitution. **À régler avant mise en production commerciale.**

**Q2 — Que se passe-t-il si un forfait est réduit sous le nombre d'établissements existants ?** Bloquer la baisse, forcer l'archivage d'établissements, ou facturer le dépassement ? *Ma recommandation : bloquer la baisse tant que le nombre d'établissements actifs dépasse le quota cible — c'est le seul comportement qui n'entraîne pas de perte d'exploitation subie.*

**Q3 — Que devient une invitation non utilisée ?** Durée de validité par défaut, comportement à l'expiration, possibilité de réémission.

**Q4 — Le quota d'utilisateurs est-il maintenu ?** Le plan en porte un, mais aucune règle documentée ne l'exploite. Est-ce une dimension commerciale retenue, ou un reliquat ? *Ma position : à supprimer si aucune intention commerciale — un quota non appliqué est une promesse implicite qu'on ne tient pas.*
