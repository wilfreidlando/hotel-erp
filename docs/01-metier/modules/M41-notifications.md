# M41 — Notifications & workflow

> **Statut** : lot 8 — soumis à validation
> **Module socle** — doit être opérationnel **avant** M6 et M7, qui déclenchent déjà leurs propres alertes

---

## Objectif

> Faire parvenir la bonne information à la bonne personne au bon moment, **sans qu'aucun module métier n'ait à savoir comment une notification est acheminée**.

## Niveaux concernés

| Niveau | Ce que le module y fait |
|---|---|
| **Super Admin** | Alertes de quota, d'impayé, de demande de validation d'établissement, d'accès support ouvert |
| **Groupe** | Alertes de quota, de validation, d'écart de performance entre établissements |
| **Établissement** | Le gros du volume : alertes opérationnelles entre services, et communications au client hébergé |

---

## Règles métier

### Principe de fonctionnement

| # | Règle | Source |
|---|---|---|
| **M41-1** | Une notification est déclenchée par un **événement métier**, jamais par un appel direct depuis un écran | Specs V1 M41 + V3 §11, confirmé |
| **M41-2** | Un module métier déclenche un événement. Il **ne choisit ni le destinataire, ni le canal, ni le moment** | Tranché — déduit de V3 §7.3 |
| **M41-3** | Ajouter une notification à un module existant ne doit **jamais** exiger de modifier M41 | Specs V3 §7.3, confirmé |
| **M41-4** | Le traitement est **asynchrone** : jamais dans la réponse à l'utilisateur, en particulier jamais dans une remontée de synchronisation hors-ligne | Specs V3 §11.2, confirmé |

### Destinataires et canaux

| # | Règle | Source |
|---|---|---|
| **M41-5** | Une notification vise un **rôle ou un service**, pas une personne nommée en dur. Le destinataire réel se résout au moment de l'envoi | Déduit, à valider — voir Q1 |
| **M41-6** | Canaux prévus : notification interne, courriel, SMS, WhatsApp, notification poussée | Specs V1 M41, confirmé |
| **M41-7** | Chaque utilisateur configure son canal de réception **par type d'alerte** | Specs V1 M41, confirmé |
| **M41-8** | Une **alerte critique** — sécurité, VIP, facture impayée — ne peut pas être désactivée par l'utilisateur. Seul son canal de réception est modifiable | Specs V1 M41, confirmé |
| **M41-9** | Les modèles de communication et les canaux disponibles sont paramétrés en M6, par établissement et par langue | Specs V1 M6, confirmé |
| **M41-17** | Une notification destinée à un rôle **groupe** (ex. validation/refus d'un établissement) vit dans un canal distinct de `notifications`, scopé établissement. Le mécanisme établissement ne peut pas servir un destinataire qui navigue en contexte groupe — même RLS, même `BelongsToTenant`, aucune donnée d'exploitation établissement ne doit devenir visible au niveau groupe | Tranché — [ADR-0035](../../decisions/0035-group-notification-channel.md) |

### Quotas

| # | Règle | Source |
|---|---|---|
| **M41-10** | Les envois consomment le **quota du groupe** — globalement, la consommation restant ventilable par établissement | Tranché — [D-016](../../00-vision/journal-decisions.md#d-016--les-quotas-de-notifications-et-de-stockage-sont-globaux-au-groupe) |
| **M41-11** | À l'approche du seuil, une alerte part au client **et** à l'éditeur | Specs V1 M7, confirmé |
| **M41-12** | Un quota épuisé ne bloque **jamais** une opération d'exploitation critique. Il peut suspendre l'envoi de notifications non essentielles | Tranché — [SA-17](../niveau-super-admin/README.md#quotas-et-alertes) |
| **M41-13** | Une notification critique (M41-8) est émise **même en dépassement de quota** | Déduit de M41-8 et M41-12, à valider |

### Hors-ligne

| # | Règle | Source |
|---|---|---|
| **M41-14** | Un événement survenu hors-ligne produit sa notification **à la reconnexion**. Rien ne se perd | Tranché — [O13](../../02-architecture/offline-powersync.md#73-les-notifications-déclenchées-hors-ligne) |
| **M41-15** | La notification porte l'horodatage de l'**événement d'origine**, jamais celui de la synchronisation | Tranché — O13 |
| **M41-16** | Une notification devenue sans objet à la reconnexion — « chambre prête » pour un séjour déjà terminé — n'est pas émise. La règle de péremption est définie par type | Déduit, à valider — voir Q2 |

---

## Catalogue des alertes attendues

Non exhaustif, issu des specs V1 M41 (confirmé) et des modules déjà documentés.

| Domaine | Alertes |
|---|---|
| **Séjour** | Réservation créée, confirmée, annulée · check-in imminent · check-out en retard · no-show requalifié · VIP attendu · anniversaire client |
| **Chambres** | Chambre prête · chambre sale · chambre bloquée pour maintenance |
| **Opérations** | Tâche de ménage assignée ou terminée · ticket de maintenance ouvert ou résolu · maintenance préventive programmée |
| **Finance** | Paiement reçu · facture émise · facture impayée · échéance de créance · écart de caisse à valider |
| **Stocks** | Seuil bas atteint · rupture |
| **Validation** | Demande en attente d'approbation · demande validée ou refusée |
| **Sécurité** | Incident grave · accès support ouvert · terminal révoqué · connexion suspecte |
| **Plateforme** | Quota approché ou dépassé · souscription suspendue · établissement à valider |
| **Qualité** | Avis négatif · réclamation grave · enquête de satisfaction à envoyer |

---

## Données manipulées

| Entité | Rôle |
|---|---|
| **Notification** | Alerte destinée à un ou plusieurs utilisateurs : type, contenu, gravité, état de lecture |
| **Préférence de notification** | Choix de canal par utilisateur et par type d'alerte |
| **Modèle de communication** | Gabarit courriel ou SMS, détenu par M6 |
| **Journal d'envoi** | Trace des envois effectués, de leurs échecs et de leur consommation de quota |
| **File d'envoi différé** | Notifications d'événements survenus hors-ligne, en attente de reconnexion |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M41 ← **tous** | — | Les événements métier qui déclenchent une alerte |
| M41 ← M6 | Configuration | Modèles de communication, canaux disponibles, langues |
| M41 ← M4 | Sécurité | Préférences par utilisateur, rôles destinataires |
| M41 ↔ M7 | Abonnements | Consommation de quota d'envoi · alertes de quota |
| M41 → M5 | Intégrations | Passerelles d'envoi SMS, WhatsApp, notification poussée |
| M41 → M38 | Marketing | Distinction stricte : M41 est **opérationnel**, M38 est **commercial** — voir Q3 |

---

## Comportement hors-ligne

**Émission en ligne, déclenchement possible hors-ligne.**

| Fonction | Mode |
|---|---|
| Déclenchement d'un événement notifiable | **Hors-ligne** — mis en file locale |
| Envoi effectif vers un canal externe | **En ligne** |
| Consultation des notifications déjà reçues | **Hors-ligne** — celles présentes dans la fenêtre de travail |
| Configuration des préférences | **En ligne** |

**Le point qui compte** : une chambre déclarée prête pendant une coupure doit produire sa notification à la réception, avec l'heure réelle de la fin du ménage. Une notification datée de la reconnexion serait mensongère et fausserait tout diagnostic ultérieur — c'est M41-15.

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Recevoir une notification | Tout utilisateur, selon son rôle et son périmètre |
| Configurer ses préférences de canal | Chaque utilisateur, pour lui-même |
| Désactiver un type d'alerte non critique | Chaque utilisateur, pour lui-même |
| Désactiver une alerte critique | **Personne** |
| Éditer les modèles de communication | Administrateur d'établissement (via M6) |
| Consulter le journal d'envoi | Administrateur d'établissement, éditeur pour les quotas |

---

## Écarts avec le code actuel

Le module existe à l'état d'ébauche : un service de distribution, un modèle de notification et un catalogue de vingt-et-un types.

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M41-É1** | **Un seul canal existe : la notification interne.** Ni courriel, ni SMS, ni WhatsApp, ni notification poussée. Le module ne porte pas de notion de canal | **Élevée** | Tranché — M41-6 |
| **M41-É2** | **Aucune préférence de notification** : ni par utilisateur, ni par type d'alerte. La règle M41-7 n'a aucun support | **Élevée** | Tranché — M41-7 |
| **M41-É3** | Aucune distinction entre alerte **critique** et alerte ordinaire, donc aucune garantie de non-désactivation | **Moyenne** | Tranché — M41-8 |
| **M41-É4** | Aucun lien avec le **quota** de la souscription : les envois ne sont pas comptés | **Élevée** | Tranché — M41-10 |
| **M41-É5** | Le destinataire est un **utilisateur nommé**, pas un rôle ou un service. Un changement d'organisation casse les notifications | **Élevée** | Tranché — M41-5 |
| **M41-É6** | Aucun traitement du déclenchement **hors-ligne** ni de la conservation de l'horodatage d'origine | **Moyenne** | Tranché — M41-14, M41-15 |
| **M41-É7** | Aucun **journal d'envoi** : impossible de savoir ce qui a été envoyé, à qui, par quel canal, avec quel résultat | **Moyenne** | Tranché — §Données |
| **M41-É8** | Le catalogue couvre vingt-et-un types, principalement liés au séjour et aux opérations. Manquent les alertes de sécurité, de validation, de plateforme et de qualité | **Faible** | Tranché — §Catalogue |
| **M41-É9** | **Le canal temps réel est câblé côté client, mais rien n'est jamais diffusé côté serveur** — voir le détail ci-dessous | **Élevée** | Constaté par audit |

### M41-É9 — Le canal temps réel est câblé côté client mais rien n'est jamais diffusé côté serveur

Le client existe et est sérieux : `hotel-erp-web/apps/app/src/application/realtime/reverb-provider.tsx` (WebSocket natif, reconnexion, ping), monté dans `backoffice-layout.tsx`, consommé par la cloche de notification (`topbar.tsx`) sur un canal `private-establishment.{id}` pour les événements `notification.new` / `notification.read`.

Mais côté serveur, `grep -rn "ShouldBroadcast" app/` ne retourne aucun résultat : `NotificationDispatcher::dispatch()` (`app/Support/Notifications/NotificationDispatcher.php:122`) fait `$this->events->dispatch('notification.broadcast.'.$userId, ...)` — un événement Laravel **interne**, à nom dynamique, sans aucun listener, qui ne touche jamais le driver Reverb.

Les canaux déclarés dans `routes/channels.php` sont nommés `establishment.{id}` sans le préfixe `private-` attendu côté client — désaccord supplémentaire, même si le mécanisme de diffusion était câblé.

En pratique, le centre de notifications fonctionne uniquement par un **polling 30 secondes** (`topbar.tsx`), documenté dans son propre commentaire comme un simple repli — c'est en réalité le seul chemin qui fonctionne.

### Couverture réelle événement → notification (audit du 20 août 2026)

**Le fait structurant** : l'auto-discovery Laravel des listeners est explicitement désactivée (`bootstrap/app.php`, `withEvents(discover: false)`), motivée par [ADR-0036](../../decisions/0036-disable-laravel-event-auto-discovery.md) pour éviter le double déclenchement. **Tout câblage événement → notification passe donc par un seul point** : `app/Providers/DomainServiceProvider.php::registerDomainListeners()` (~lignes 276-418). Un événement qui n'y est pas explicitement listé ne notifie jamais personne, même si l'événement est bien émis côté domaine.

Aucun listener trouvé n'est orphelin — tous ceux qui sont écrits sont enregistrés. Le problème n'est donc **pas un défaut de câblage**, mais l'**absence de listener** pour des événements pourtant émis, ou l'absence de l'événement lui-même.

| Domaine | Alerte attendue | État réel |
|---|---|---|
| Séjour | Réservation créée | ✅ fonctionnel (`ReservationCreated` → `NotifyOnReservationCreated`) |
| Séjour | Réservation confirmée | ⚠️ orpheline — `ConfirmReservationAction.php:85` émet, type `RESERVATION_CONFIRMED` jamais consommé |
| Séjour | Réservation annulée | ⚠️ orpheline — `CancelReservationAction.php:54`, type `RESERVATION_CANCELLED` inutilisé |
| Séjour | Check-in / check-out | ✅ fonctionnels |
| Séjour | No-show requalifié | ⚠️ orpheline — `MarkNoShowAction.php:73`, type `NO_SHOW_PENALTY_POSTED` inutilisé |
| Séjour | Check-in imminent · VIP attendu · anniversaire | ❌ jamais émis, aucun événement ni tâche planifiée |
| Chambres | Prête / sale / bloquée | ✅ seul bloc entièrement complet (5 listeners `NotifyOnRoom*`) |
| Opérations | Ticket maintenance ouvert | ✅ fonctionnel |
| Opérations | Ticket maintenance résolu | ⚠️ orpheline — `ResolveMaintenanceTicketAction.php:53`, type inutilisé |
| Opérations | Tâche ménage assignée/terminée | ⚠️ orpheline — `HousekeepingTaskCompleted` (`CompleteHousekeepingTaskAction.php:60`) sans listener notification (seul l'événement homonyme du domaine Room est câblé) |
| Opérations | Maintenance préventive | ❌ jamais émis |
| **Finance** | **Paiement reçu** | ⚠️ **orpheline** — `RecordPaymentAction.php:106` + `PostPaymentAction.php:51` émettent, type `PAYMENT_RECEIVED` jamais consommé. Aucun contrôle croisé sur l'encaissement |
| Finance | Facture émise | ⚠️ orpheline — `InvoiceIssued` ne déclenche que l'écriture comptable, aucune notification |
| **Finance** | **Facture impayée / échéance** | ❌ **jamais émis** — aucun événement, aucune commande planifiée d'échéancier |
| Finance | Écart de caisse | ⚠️ orpheline — `CloseCashSessionAction.php:69` |
| Stocks | Seuil bas / rupture | ✅ seule chaîne financière/opérationnelle complète (`StockLevelLow`/`StockOutOfStock`) |
| Validation | Demande en attente (achats) | ⚠️ orpheline — `PurchaseRequestSubmitted`, sans listener |
| Validation | Validée/refusée | ✅ pour établissement · ⚠️ orpheline pour achats |
| **Sécurité** | **Terminal révoqué** | ⚠️ orpheline — `RevokeTerminalAction.php:44` |
| **Sécurité** | **Accès support ouvert** | ❌ **jamais émis** — aucun événement `SupportAccess*` dans tout le dépôt |
| **Sécurité** | **Connexion suspecte** | ❌ **jamais émis** — zéro occurrence de `suspicious`/`failed_login` |
| Sécurité | Incident grave | ❌ jamais émis |
| Plateforme | Quota dépassé | ⚠️ orpheline — `QuotaExceeded` émis (`RecordQuotaUsageAction.php:92`), sans listener |
| Plateforme | Quota approché | ❌ jamais émis — pas de seuil d'approche, seulement le dépassement (M41-11 sans support) |
| Plateforme | Souscription suspendue | ⚠️ orpheline — `SuspendSubscriptionAction.php:46` |
| **Plateforme** | **Établissement à valider** | ❌ **jamais émis** — `EstablishmentIncomplete` sans listener. Le Super Admin n'est jamais prévenu qu'un dossier attend (l'alerte de validation/refus existe, mais pas celle de la demande entrante) |
| Qualité | Avis négatif / réclamation | ❌ `app/Domain/Complaint/` et `app/Domain/Reputation/` n'ont aucun dossier `Events/` — modèles muets |

**Bilan chiffré** : ~16 listeners de notification pour ~140 événements de domaine définis. 11 alertes fonctionnelles, ~12 événements orphelins, ~10 alertes jamais émises.

**Ce qui est conforme** : le principe de déclenchement par événement métier est respecté — des écouteurs distincts réagissent aux événements sans que les modules émetteurs connaissent la notification · un service de distribution centralisé existe · les notifications portent une gravité et un lien vers l'objet concerné.

---

## Zones ouvertes

**Q1 — Une notification vise-t-elle un rôle ou une personne ?** M41-5 pose « un rôle ou un service ». C'est plus robuste — un changement de personnel ne casse rien — mais suppose de résoudre les destinataires à l'envoi et de gérer les cas sans destinataire. *Ma recommandation : cibler le rôle, avec une règle de repli explicite vers le directeur d'établissement si personne ne porte le rôle visé.*

**Q2 — Que faire d'une notification devenue sans objet à la reconnexion ?** M41-16 pose le principe d'une péremption par type. Reste à la définir : une alerte « chambre prête » pour un séjour déjà terminé n'a plus d'objet, mais une alerte « incident de sécurité » en garde un quel que soit le délai.

**Q3 — Où passe la frontière entre M41 et M38 ?** M41 est **opérationnel** (interne, non consenti, parfois non désactivable). M38 est **commercial** (externe, soumis au consentement RGPD). Une confirmation de réservation envoyée au client est-elle opérationnelle ou commerciale ? *Ma position : opérationnelle — elle est nécessaire à l'exécution du contrat, donc hors consentement marketing.* À confirmer, l'enjeu est de conformité.

**Q4 — Une notification externe engage-t-elle l'établissement ?** Un SMS annonçant une chambre prête à un client engage l'hôtel. Faut-il une trace probante de l'envoi et de son contenu exact ? *Ma recommandation : oui, dans le journal d'envoi, avec le contenu rendu.*
