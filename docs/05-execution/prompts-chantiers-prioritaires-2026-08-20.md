# Prompts d'engagement — chantiers prioritaires issus de l'audit de fondation (20 août 2026)

> Ce document contient des **prompts prêts à copier-coller** pour engager un chantier avec un agent de développement, sans qu'il ait à redécouvrir le contexte ni à improviser un périmètre. Chaque prompt est **auto-suffisant** : il porte son contexte, ses limites, ses interdits et sa preuve de clôture.
>
> **Règle d'usage** : un seul de ces prompts à la fois, conformément à la [règle de conduite 1](plan.md#règles-de-conduite-dun-chantier) de `plan.md`. Ne pas en donner deux à des agents différents en parallèle sans avoir vérifié l'indépendance des fichiers touchés (section « Périmètre » de chaque prompt).
>
> Ordre proposé ci-dessous — **une proposition, pas un arbitrage tranché** (règle 2 : le porteur produit arbitre la priorité finale entre ces chantiers et ceux déjà ouverts : 1, 5, 6, 7, 12, 15, 16, 17, 18).

---

## 1. Chantier 19 — Sécurité active

```
Tu travailles sur le dépôt hotel-erp. Avant toute chose, lis CLAUDE.md et AGENTS.md à la racine
du dépôt — ils contiennent des règles non négociables qui priment sur tout le reste, y compris
sur ce prompt si contradiction apparente (dans ce cas, arrête-toi et signale).

MISSION : engager et clore le Chantier 19 tel que documenté dans
docs/05-execution/plan.md, section "Chantier 19 — Sécurité active : RBAC unifié,
autorisation abonnement, isolation stockage, cloisonnement portails".

AVANT D'ÉCRIRE UNE LIGNE DE CODE, lis dans l'ordre :
1. docs/05-execution/plan.md — section Chantier 19 (Objectif, Écarts fermés, Preuve attendue)
2. docs/01-metier/modules/M04-administration-securite.md — écarts M4-É11, M4-É12, M4-É13
3. docs/01-metier/modules/M07-abonnements-saas.md — écart M7-É11
4. docs/01-metier/modules/M39-gestion-documentaire.md — écart M39-É10
5. docs/02-architecture/separation-des-portails.md — écart S-É6

PÉRIMÈTRE EXACT (quatre correctifs indépendants, à traiter dans cet ordre — chacun est
petit, ne les fusionne pas en un seul commit informe) :

  a) M4-É12 (mot de passe en clair dans les logs) :
     hotel-erp-api/app/Http/Requests/Api/V1/Identity/LoginRequest.php:29-37
     → supprimer le bloc file_put_contents('php://stderr', ...) de débogage.
     Rien d'autre à toucher dans ce fichier.

  b) M7-É11 (endpoints d'abonnement sans autorisation) :
     hotel-erp-api/routes/api.php:315-322
     → protéger POST subscription/{suspend,reactivate,cancel,change-plan,subscribe}
       par le même mécanisme que le groupe de routes "platform.admin" déjà en place
       plus haut dans le même fichier (regarde comment les routes plans/*, quelques
       lignes au-dessus, sont protégées — même patron, ne l'invente pas).
     → écrire un test Feature qui prouve qu'un utilisateur non-Super-Admin reçoit 403
       sur chacune de ces 5 routes.

  c) M39-É10 (fuite tenant dans MediaAttachmentService) :
     hotel-erp-api/app/Domain/Media/Services/MediaAttachmentService.php,
     méthode resolveEstablishmentId() (~ligne 280-299)
     → remplacer la résolution par "premier établissement actif" par le TenancyContext
       réel de la requête (regarde comment les autres services du domaine Media/Document
       résolvent le tenant — DocumentStorageService est la référence).
     → écrire un test qui prouve qu'un utilisateur multi-établissements uploadant depuis
       le contexte B ne peut jamais produire un media_attachments.establishment_id = A.

  d) S-É6 / M4-É13 (routage groupe → établissement non gardé) :
     hotel-erp-web/apps/app/middleware.ts
     → étendre la garde pour bloquer les routes back-office (/dashboard, /rooms, etc.)
       et terminal quand la session ne porte qu'un contexte groupe (pas de claim
       établissement `eid`), symétriquement à la garde déjà posée pour /platform et
       /group dans le même fichier.
     → apps/app/app/group/dashboard/page.tsx, bouton "Ouvrir" (~ligne 258-260) :
       le comportement exact après ton changement de middleware doit être décidé par toi
       en cohérence avec la garde (redirection propre, pas un blocage brutal sans message).

INTERDITS EXPLICITES :
- Ne touche à AUCUN autre fichier que ceux listés ci-dessus et leurs tests associés.
- Ne corrige AUCUN autre écart trouvé en chemin — note-le dans le fiche module concernée
  (section Écarts) et dans plan.md (règle de conduite 5), n'y touche pas toi-même.
- Ne renumérote AUCUN écart existant.
- Si l'un des quatre points ci-dessus soulève une ambiguïté de conception (pas seulement
  d'implémentation), ARRÊTE-TOI et signale — ne tranche pas seul (règle de conduite 6).

DÉFINITION DE TERMINÉ (à parcourir avant de déclarer le chantier fait — voir aussi
docs/03-developpement/definition-of-done.md) :
- [ ] Les 4 correctifs sont livrés, chacun avec son test qui prouve le comportement corrigé
- [ ] vendor/bin/pint --test, phpstan analyse, php artisan test passent (API)
- [ ] npm run typecheck, npm run test:arch passent (Web)
- [ ] docs/01-metier/modules/M04-administration-securite.md, M07-abonnements-saas.md,
      M39-gestion-documentaire.md : les écarts fermés sont marqués comme tels, DANS LE
      MÊME LOT que le code (règle 4)
- [ ] docs/02-architecture/separation-des-portails.md : S-É6 marqué fermé
- [ ] docs/05-execution/plan.md : Chantier 19 passé ⬜ → ✅ dans la Vue d'ensemble ET
      dans son propre en-tête de section, avec la preuve d'exécution réelle (comme les
      autres chantiers déjà clos le font — reprends leur format, ne l'invente pas)
```

---

## 2. Chantier 21 — Raccordement du parcours cœur (réservation + facture)

```
Tu travailles sur le dépôt hotel-erp. Avant toute chose, lis CLAUDE.md et AGENTS.md à la
racine du dépôt.

MISSION : engager et clore le Chantier 21 tel que documenté dans docs/05-execution/plan.md,
section "Chantier 21 — Raccordement du parcours cœur : création de réservation et émission
de facture depuis l'écran".

AVANT D'ÉCRIRE UNE LIGNE DE CODE, lis dans l'ordre :
1. docs/05-execution/plan.md — section Chantier 21
2. docs/01-metier/modules/M09-reservations.md — écart M9-É12 et TOUTES les règles
   numérotées M9-N (en particulier celles sur la disponibilité, déjà vérifiées côté
   backend par le Chantier 5 Lot 7 — ne les redéduis pas, elles sont déjà tranchées)
3. docs/01-metier/modules/M30-facturation.md — écart M30-É11 et les règles M30-5 à M30-13

PÉRIMÈTRE EXACT :

  a) Création de réservation (M9-É12) :
     - hotel-erp-web/apps/app/src/features/reservations/presentation/reservation-list-page.tsx
       (boutons "Nouvelle réservation" lignes ~88-91 et ~125, actuellement sans handler)
     - Le hook useCreateReservation existe déjà (use-reservations.ts:78) — NE PAS EN
       ÉCRIRE UN SECOND. Construis l'écran/formulaire qui l'appelle.
     - Le backend (CreateReservationAction, avec revalidation de disponibilité) est
       complet et testé — NE MODIFIE RIEN côté hotel-erp-api pour ce point.
     - Vérifie packages/domain-types/src/reservation.ts (CreateReservationInput) pour
       le contrat exact avant d'écrire le formulaire — ne devine pas les champs.

  b) Émission de facture (M30-É11) :
     - hotel-erp-web/apps/app/src/features/billing/presentation/billing-page.tsx
       (bouton "Nouvelle facture" ligne ~70, mort)
     - Les hooks useCreateInvoice (use-billing.ts:56) et useIssueInvoice (:75, appel :82)
       existent déjà — NE PAS EN ÉCRIRE DE SECONDS.
     - Le backend (routes/api.establishment.php:412-414, GET/POST invoices/*) est
       complet — NE MODIFIE RIEN côté hotel-erp-api pour ce point, sauf si l'exécution
       réelle révèle un bug (dans ce cas : corrige, documente dans M30 "dette éliminée
       en cours de route", comme le font les lots déjà clos du Chantier 5 — regarde
       leur style d'écriture dans plan.md avant de rédiger le tien).

INTERDITS EXPLICITES :
- Ne construis PAS d'écran Terminal pour ces deux fonctions dans ce chantier — le
  Terminal a ses propres défauts de raccordement offline (voir plan.md, section
  Chantier 5, "Avertissement de l'audit de fondation du 20 août 2026"), hors périmètre ici.
- Ne touche PAS au Chantier 4 (Folio → facture, chaîne backend) — c'est un chantier
  séparé, ⬜, avec ses propres fichiers (app/Domain/Billing, app/Domain/Reservation).
- Si le formulaire de création de réservation révèle une règle métier non déductible du
  code (ex. calcul de nuitées configurable, déjà signalé comme différé au Chantier 5
  Lot 7) — ARRÊTE-TOI et signale, ne décide pas seul.

DÉFINITION DE TERMINÉ :
- [ ] Un parcours navigateur réel crée une réservation depuis /reservations
- [ ] Un parcours navigateur réel émet et télécharge une facture depuis un folio soldé
- [ ] npm run typecheck, npm run test:arch, npm run test:unit passent
- [ ] M09-reservations.md, M30-facturation.md : écarts M9-É12/M30-É11 fermés, même lot
- [ ] plan.md : Chantier 21 ✅, preuve d'exécution rédigée dans son style habituel
```

---

## 3. Chantier 22 — Qualité continue : gates CI/CD bloquants

```
Tu travailles sur le dépôt hotel-erp. Avant toute chose, lis CLAUDE.md et AGENTS.md.

MISSION : engager et clore le Chantier 22 tel que documenté dans docs/05-execution/plan.md,
section "Chantier 22 — Qualité continue : gates CI/CD bloquants".

AVANT DE TOUCHER À .gitlab-ci.yml, lis :
1. docs/05-execution/plan.md — section Chantier 22 ET section Chantier 18 (infrastructure
   déjà livrée — NE LA CASSE PAS, tu ajoutes des jobs, tu ne réécris pas ce qui existe)
2. docs/decisions/0047-infra-multi-environnements.md (ADR-0047)
3. .gitlab-ci.yml actuel — comprends sa structure avant d'y toucher

PÉRIMÈTRE EXACT :
- Ajouter à .gitlab-ci.yml des jobs qui s'exécutent AVANT les jobs de déploiement existants
  (deploy-dev, deploy-staging, deploy-prod) et qui les bloquent en cas d'échec :
  - API : vendor/bin/pint --test · vendor/bin/phpstan analyse --memory-limit=512M ·
    php artisan test --compact
  - Web : npm run typecheck:all · npm run test:arch · npm run test:unit
- Ces jobs doivent tourner sur CHAQUE push, pas seulement sur main (contrairement aux
  déploiements, qui restent conditionnés comme aujourd'hui — NE CHANGE PAS les conditions
  de déclenchement des jobs de déploiement existants).
- Utilise les mêmes images/services Docker que le reste du pipeline si possible — vérifie
  d'abord s'il existe déjà un moyen de lancer ces commandes en CI (le Makefile a des
  cibles `make artisan CMD=...` — regarde si elles sont réutilisables plutôt que de
  dupliquer une logique d'exécution).

INTERDITS EXPLICITES :
- Ne touche à AUCUN fichier hors .gitlab-ci.yml (et éventuellement Makefile si une cible
  manque réellement pour exposer une des six commandes — vérifie d'abord qu'aucune
  n'existe déjà avant d'en ajouter).
- Ne modifie PAS docker-compose.deploy.yml ni les autres livrables du Chantier 18.
- Si les tests actuels du dépôt échouent quand tu les rends bloquants (dette de test
  pré-existante), NE LES CORRIGE PAS dans ce chantier — documente l'échec comme "dette
  signalée, non traitée" dans plan.md, et pose le job en mode non-bloquant temporaire
  UNIQUEMENT pour cette suite précise, avec une raison explicite et une date. Signaler
  au porteur produit plutôt que de forcer un vert artificiel.

DÉFINITION DE TERMINÉ :
- [ ] Un commit qui casse un test fait échouer la pipeline avant tout déploiement
      (prouvé par un test délibérément cassé puis retiré, ou une preuve équivalente)
- [ ] Les jobs de déploiement existants fonctionnent toujours à l'identique
- [ ] plan.md : Chantier 22 ✅, preuve d'exécution rédigée
```

---

## 4. Chantier 6, Lot 6 — Sécurité effective du stockage (suite du Chantier 6 déjà ouvert)

```
Tu travailles sur le dépôt hotel-erp. Avant toute chose, lis CLAUDE.md et AGENTS.md.

MISSION : livrer le Lot 6 du Chantier 6 (déjà 🟨, Lots 0 à 3bis livrés), tel que
documenté dans docs/05-execution/plan.md, section "Chantier 6 — Stockage documentaire
(M39)", ligne du Lot 6. NE ROUVRE PAS les lots 0-3bis, marqués ✅ — tu ajoutes, tu ne
refais pas.

ATTENTION — CHEVAUCHEMENT AVEC LE CHANTIER 19 : si le Chantier 19 (prompt séparé dans ce
même document) a déjà été exécuté, M39-É10 (fuite tenant dans MediaAttachmentService) est
déjà fermé — NE LE RETRAITE PAS ici, vérifie d'abord son statut dans
docs/01-metier/modules/M39-gestion-documentaire.md avant de commencer.

AVANT D'ÉCRIRE UNE LIGNE DE CODE, lis dans l'ordre :
1. docs/01-metier/modules/M39-gestion-documentaire.md en ENTIER, en particulier :
   - section 9 "Stockage et chiffrement (résumé)" ET son avertissement
   - écarts M39-É8, M39-É9, M39-É11, M39-É13 (M39-É10 : voir avertissement ci-dessus)
2. docs/decisions/0051-stockage-chiffrement-repos.md (ADR-0051) — tu vas probablement
   devoir écrire un ADR complémentaire ou amender celui-ci si tu changes le choix
   "bucket public" (M39-É9) — RÈGLE 4 DU DÉPÔT : ADR AVANT CODE. Ne code pas ce point
   avant d'avoir écrit et fait valider (au moins signalé) la décision.

PÉRIMÈTRE EXACT (quatre correctifs, traite-les dans cet ordre) :

  a) M39-É8 (chiffrement au repos non implémenté) :
     app/Domain/Document/Services/DocumentStorageService.php, méthode create()
     → implémenter réellement le chiffrement au repos promis par M39-12/ADR-0051 §3.3
       (SSE-S3 côté option d'upload, a minima — vérifie la configuration du disque
       s3_documents dans config/filesystems.php).

  b) M39-É9 (bucket public, URL non expirante) — DÉCISION D'ARCHITECTURE REQUISE AVANT
     CODE : le bucket public + URL stable était un choix ASSUMÉ dans ADR-0051 §3.4. Le
     changer (URLs signées, expiration) est un revirement d'ADR, pas une correction de
     bug. ÉCRIS D'ABORD une note d'amendement à ADR-0051 (ou un nouvel ADR qui le
     supersède), signale le changement de trade-off au porteur produit, PUIS code
     seulement si le signal est positif ou si la consigne "corrige et documente" de ce
     prompt te semble suffisante — en cas de doute, ARRÊTE-TOI et signale plutôt que de
     deviner.

  c) M39-É11 (PDF de factures hors du stockage central + legacy RoomCategoryPhoto) :
     - app/Domain/Billing/Actions/GenerateInvoicePdfAction.php et
       app/Domain/Subscription/Actions/GenerateSubscriptionInvoicePdfAction.php :
       migrer vers StoreDocumentAction avec une catégorie appropriée (regarde comment
       UploadSupplierInvoiceAction, déjà livré au Lot 3bis, consomme StoreDocumentAction
       — même patron, ne l'invente pas).
     - Supprimer le code mort : app/Domain/RoomCategory/Actions/UploadPhotoAction.php,
       app/Http/Controllers/Api/V1/RoomCategoryPhotoController.php, le modèle
       RoomCategoryPhoto, sa Resource, les deux factories dupliquées, l'import résiduel
       dans routes/api.php:33. Vérifie d'abord qu'aucune route ni test actif n'en dépend
       encore (le module a déjà été partiellement migré par un chantier concurrent —
       vérifie l'état réel avant de supprimer quoi que ce soit, ne suppose pas).

  d) M39-É13 (whitelist MIME serveur) :
     app/Http/Controllers/Api/V1/DocumentsController.php (store, appendVersion)
     → ajouter une règle mimes: aux FormRequest concernées, cohérente avec les types
       déjà acceptés côté front (identity-document-upload.tsx : jpeg, png, webp, pdf).

INTERDITS EXPLICITES :
- Pas d'antivirus/scan de contenu dans ce lot (hors périmètre, non arbitré — signale-le
  comme dette si tu le juges nécessaire, ne l'implémente pas toi-même sans validation).
- Ne touche pas au Lot 5 (capture hors-ligne), toujours gelé en attendant la clôture du
  Chantier 5.
- M39-É12 (quota sous-comptant les médias) est gravité Faible — hors périmètre de ce lot
  sauf si tu as du temps en fin de lot ; ne le priorise pas avant a/b/c/d.

DÉFINITION DE TERMINÉ :
- [ ] Un test prouve qu'un blob déposé n'est pas lisible en clair sur S3
- [ ] La décision M39-É9 est actée par un ADR (amendement ou nouveau) AVANT tout code
      qui en dépend
- [ ] Les PDF de factures passent par M39, plus par app/pdfs/ local
- [ ] RoomCategoryPhoto n'existe plus nulle part dans le dépôt (modèle, contrôleur,
      Resource, factories, imports)
- [ ] Un upload avec un type MIME hors liste est rejeté par le serveur, pas seulement le
      client
- [ ] php artisan test passe (Document + Billing + Subscription + RoomCategory)
- [ ] M39-gestion-documentaire.md : écarts fermés, même lot ; plan.md : Lot 6 du
      Chantier 6 marqué ✅
```

---

## 5. Chantier 20 — Abonnement : automatisation des états

```
Tu travailles sur le dépôt hotel-erp. Avant toute chose, lis CLAUDE.md et AGENTS.md.

MISSION : engager et clore le Chantier 20 tel que documenté dans docs/05-execution/plan.md,
section "Chantier 20 — Abonnement : automatisation des états et application réelle des
restrictions (M7)".

ATTENTION — CHEVAUCHEMENT AVEC LE CHANTIER 19 : M7-É11 (endpoints sans autorisation) est
traité par le Chantier 19, pas ici. Vérifie son statut avant de commencer, ne le retraite
pas.

AVANT D'ÉCRIRE UNE LIGNE DE CODE, lis :
1. docs/01-metier/modules/M07-abonnements-saas.md — écarts M7-É10, M7-É12, M7-É13,
   M7-É14, ET les règles M7-14 à M7-22
2. docs/05-execution/plan.md — section Chantier 15 (déjà ✅ sur ses 8 sous-lots — la
   facturation SaaS et sa planification existent déjà, tu ne repars pas de zéro)

PÉRIMÈTRE EXACT :

  a) M7-É10 (aucune transition automatique impayé → suspendu) :
     app/Domain/Subscription/Actions/SuspendSubscriptionAction.php (état actuel :
     2 appelants manuels uniquement) — regarde comment RenewDueSubscriptionsCommand
     (app/Console/Commands/) et sa planification dans app/Providers/AppServiceProvider.php
     fonctionnent déjà pour le renouvellement : même patron pour une nouvelle commande
     planifiée qui détecte un impayé au-delà du délai contractuel (M7-19) et appelle
     SuspendSubscriptionAction. Le délai contractuel est un paramètre — NE LE CODE PAS
     EN DUR, vérifie s'il existe déjà un champ dessus sur Plan/Subscription, sinon
     signale l'ambiguïté (c'est exactement le genre de seuil que AGENTS.md interdit de
     figer sans données).

  b) M7-É12 (quota d'établissements contournable) :
     apps/app (front) : la création d'établissement depuis l'écran groupe appelle
     POST /group/establishments (use-mutations.ts:49) au lieu de
     POST /group/establishments/add-hotel, qui seul vérifie le quota (AddHotelToGroupAction).
     → Aligne l'écran sur la route gardée, OU ajoute le contrôle de quota à
       CreateEstablishmentAction directement (choisis l'option qui NE DUPLIQUE PAS
       la logique de quota dans deux endroits — lis les deux Actions avant de décider).

  c) M7-É13 (JWT PowerSync ne révoque pas à la suspension) :
     app/Http/Controllers/Api/V1/.../IssuePowerSyncTokenController.php
     → réduire le TTL par défaut n'est PAS une solution suffisante (ADR pas nécessaire
       pour ça, mais signale ta décision). Vérifie s'il existe un mécanisme de révocation
       de token déjà en place ailleurs dans le dépôt (terminaux révoqués, M4-13) avant
       d'en inventer un nouveau pour ce cas.

  d) M7-É14 (aucun traitement UI du refus d'accès) :
     hotel-erp-web/apps/app/packages/api-client/src/http-client.ts (n'intercepte que 401
     aujourd'hui) → intercepter aussi 402 (NO_SUBSCRIPTION) et 423 (SUBSCRIPTION_SUSPENDED,
     SUBSCRIPTION_CANCELLED — codes réels, PAS "SUBSCRIPTION_INACTIVE" qui n'existe pas
     dans le code, vérifié) et afficher une bannière en langage métier, traduite FR/EN.
     Côté groupe : apps/app/app/group/subscription/subscription-page.tsx — ajouter la
     liste des établissements impactés par une suspension.

INTERDITS EXPLICITES :
- N'invente PAS de valeur de délai contractuel par défaut sans l'avoir signalée.
- Ne touche pas aux 8 sous-lots déjà ✅ du Chantier 15.

DÉFINITION DE TERMINÉ :
- [ ] Un test prouve la transition automatique impayé → suspendu sur une tâche planifiée
- [ ] Le quota d'établissements est vérifié quel que soit le point d'entrée
- [ ] M07-abonnements-saas.md : écarts fermés, même lot ; plan.md : Chantier 20 ✅
```

---

## 6. Chantier 11 — Notifications multi-canal (M41)

```
Tu travailles sur le dépôt hotel-erp. Avant toute chose, lis CLAUDE.md et AGENTS.md.

MISSION : engager le Chantier 11 tel que documenté dans docs/05-execution/plan.md. C'est
le PLUS GROS des chantiers de ce document — n'essaie pas de le clore en un seul lot.
Découpe-le toi-même en sous-lots (proposition ci-dessous), et NE DÉCLARE RIEN "✅" tant
que sa preuve n'est pas satisfaite lot par lot.

AVANT D'ÉCRIRE UNE LIGNE DE CODE, lis EN ENTIER :
docs/01-metier/modules/M41-notifications.md — en particulier la section "Couverture
réelle événement → notification (audit du 20 août 2026)" qui liste PRÉCISÉMENT quels
événements sont orphelins et lesquels n'existent pas du tout. NE REFAIS PAS cette
cartographie, elle est déjà faite et sourcée fichier:ligne.

FAIT STRUCTURANT À RESPECTER : l'auto-discovery Laravel des listeners est désactivée
(ADR-0036). Tout câblage passe par app/Providers/DomainServiceProvider.php,
registerDomainListeners(). N'ajoute JAMAIS un listener sans l'y enregistrer explicitement.

SOUS-LOTS PROPOSÉS (à valider/ajuster toi-même selon ce que tu découvres, mais signale
si tu t'en écartes) :

  Lot 1 — Les alertes financières et sécurité les plus critiques (paiement reçu, facture
  impayée/échéance — celle-ci nécessite une commande planifiée nouvelle, connexion
  suspecte, accès support ouvert, incident grave, établissement à valider). Câbler les
  listeners orphelins existants, ET pour "facture impayée"/"connexion suspecte"/"accès
  support"/"incident grave" : vérifie d'abord si l'ÉVÉNEMENT source existe quelque part
  dans le domaine concerné avant de le créer — plusieurs n'existent nulle part et leur
  création est une décision de conception (quel domaine les émet, à quel moment) à
  signaler si ambiguë.

  Lot 2 — Résolution de destinataire par rôle (M41-5, écart M41-É5 : le destinataire est
  aujourd'hui un utilisateur nommé). NotificationDispatcher::resolveRecipients() est le
  point d'entrée à modifier — lis-le avant de commencer.

  Lot 3 — Canal temps réel (M41-É9) : câbler un vrai ShouldBroadcast côté serveur pour au
  moins les notifications critiques, corriger le nommage de canal (routes/channels.php)
  pour matcher le préfixe private- attendu par reverb-provider.tsx côté client.

  Lot 4 — Le reste du catalogue (alertes opérationnelles restantes : maintenance résolue,
  ménage assigné/terminé, réservation confirmée/annulée, no-show, écart de caisse,
  validation achats).

INTERDITS EXPLICITES :
- Ne câble PAS un canal externe (SMS/WhatsApp) sans que M5 (Intégrations) existe — ce
  chantier dépend de M5 pour au moins un canal externe, vérifie son état avant de t'y
  engager, sinon limite-toi au canal interne + email si déjà câblé.
- Ne crée pas d'événement pour "check-in imminent / VIP attendu / anniversaire" sans
  signaler d'abord — ça implique une tâche planifiée récurrente, une décision de
  fréquence, pas seulement du câblage.

DÉFINITION DE TERMINÉ (par sous-lot, pas globalement) :
- [ ] Chaque sous-lot livré a son test qui prouve qu'une notification est réellement
      créée/envoyée pour l'événement ciblé, pas seulement que l'événement est émis
- [ ] M41-notifications.md : la section "Couverture réelle" est mise à jour au fil des
      lots (les lignes ⚠️/❌ traitées passent à ✅), plan.md à jour dans le même lot
```

---

## Notes pour qui distribue ces prompts

- Chaque prompt suppose que l'agent a accès en écriture au dépôt complet et aux outils
  habituels (lecture/édition de fichiers, exécution de tests, git). Aucun n'autorise de
  commit/push automatique — à toi de relire avant de committer, comme pour tout chantier.
- Les prompts 1 (Chantier 19) et 4 (Chantier 6 Lot 6) partagent un fichier
  (`M39-gestion-documentaire.md`, écart M39-É10) — **ne les lance jamais en parallèle**
  sans avoir vérifié lequel a été fait en premier.
- Les prompts 1 et 5 (Chantier 20) partagent `M07-abonnements-saas.md` (M7-É11 vs
  M7-É10/É12/É13/É14) — même consigne.
- Aucun de ces prompts ne couvre le Chantier 23 (i18n, ~200 écrans) ni le reste du
  Chantier 7 (annuaire de correspondance, écrans groupe manquants) — trop volumineux
  pour un prompt unique, à découper séparément si besoin.
