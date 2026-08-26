# Audit UX des flux F&B et Service — état au 25 août 2026

> Document de **diagnostic**, pas de prescription. Les points ci-dessous
> décrivent l'état du code existant (`apps/app/src/features/...` et
> `apps/app/app/(backoffice)/...`), les frictions identifiées, et les
> questions ouvertes à arbitrer avec le porteur produit **avant** toute
> nouvelle ligne de code.
>
> Le périmètre couvert : POS (restaurant, bar, plan de salle, caisse),
> Room Service (côté serveur), Minibar, Spa, Blanchisserie, Conférences.
> **Pas** le périmètre check-in / check-out / réservations
> — un agent dédié y travaille en parallèle.
>
> **Note 25 août 2026** : M23 (Événements) a été **absorbé par M22**
> (Salles de conférence) — un événement privé (mariage, banquet,
> réception) est un cas d'usage de M22, pas un module séparé. Deux
> nouveaux modules conceptuels sont introduits :
> [M12-B2B-workflow](modules/M12-B2B-workflow.md) (cycle B2B complet
> bon de commande → proforma → bon de livraison → facture) et
> [M-services-config](modules/M-services-config.md)
> (POS de services unifié — services génériques configurables par
> établissement : spa produits, blanchisserie à l'unité, parking,
> excursions, boutique, etc.)
> de clients, négociation tarifaire Cameroun, etc.).

---

## 1. POS Restaurant — constats UI

### 1.1 Écran d'entrée (`services-workspace.tsx`)

- Le serveur voit une **grille CSS** de cartes-tables : section + numéro + places, badge de statut (Libre / Occupée / Réservée / À nettoyer).
- Pour les tables occupées, la carte porte un récapitulatif (numéro de vente, couverts, articles, total).
- **Pas de plan de salle visuel** : pas de coordonnées (`x`, `y`), pas de zones dessinées, pas de drag-and-drop.
- **Pas de regroupement par section** : la grille aplatit toutes les tables ; la section n'est qu'un texte minuscule au-dessus du numéro.
- **Pas d'indicateur d'âge** : combien de temps la table est occupée, combien de temps le client attend son addition.
- L'état `dirty` (« À nettoyer ») est affiché en badge `muted` mais **n'a pas d'action dans cet écran** — il faut basculer du côté Housekeeping.

### 1.2 Modale d'ajout d'article (`sale-detail-page.tsx:610-671`)

L'article est rendu comme une **liste texte à plat** :

```tsx
<li className="flex cursor-pointer items-center justify-between p-3 ...">
  <div>
    <p>{it.name}</p>
    <p className="text-xs">{it.kind === "DRINK" ? "Bar" : "Cuisine"} · {price}</p>
  </div>
  {selected === it.id && <ArrowRight />}
</li>
```

- **Pas de miniature**, **pas de badge de station** coloré, **pas d'allergènes** visibles (le modèle les porte : `pos_items.allergens`).
- **Pas de filtre par catégorie** (entrées / plats / desserts / vins). Une seule barre de recherche texte.
- **Pas de recherche par code article / SKU / code-barres**.
- **Slice dur à 30 résultats** : au-delà l'article n'est plus visible.
- **Pas de raccourcis clavier** (PLU, raccourcis `c/p`).
- Tri serveur : KITCHEN avant BAR, alphabétique. Pas de regroupement visible.

### 1.3 Plan de salle — verdict

Il n'y a **pas** de plan visuel. Le commentaire JSDoc du composant
annonce un « table plan vs. counter list » selon la variante, mais le
rendu est uniquement une grille CSS uniforme. Le modèle `PosTable` ne
porte pas de coordonnées.

### 1.4 Workflow d'envoi en cuisine / bar

- **Bulk only** : la modale d'ajout n'envoie qu'en masse (`sendAllLinesToKitchen` qui itère sur le single-line endpoint en boucle).
- **Pas d'envoi par ligne** dans l'UI.
- **Pas de modification de ligne** post-envoi (quantité, instructions, modificateurs).
- **Pas de notes** sur une ligne (`pos_lines.notes` existe).
- Le **statut `served`** (`markLineServed`) existe côté backend mais **n'a pas de bouton dans l'UI**.

### 1.5 Paiement / Split / Transfert

- Récapitulatif en colonne droite : sous-total, TVA, remise, service, pourboire, total, payé, reste dû, statut.
- Modale `SettleModal` : **une seule méthode de paiement à la fois**. Le backend accepte jusqu'à 8 paiements (`settlePosSaleSchema.payments` est un array), mais le frontend n'expose qu'un bouton unique — pas de split CB+espèces par exemple.
- `SplitModal` (`sale-detail-page.tsx:763-848`) : **sélection manuelle ligne par ligne** (chaque ligne a un `<select>` pour l'affecter à un groupe). Pas de split « nombre de parts » ou « serveur affecté ».
- Bouton « Sur le folio » conditionné à `s.folio_id` : si la vente a été ouverte en DIRECT sans folio, le bouton **n'apparaît pas** et le serveur ne peut pas router vers un folio plus tard.
- **Pas d'arrondi au multiple de 25** dans la modale de paiement, alors que `M19-13` l'exige et que la caisse l'implémente.
- **Pas de ticket client** (impression / PDF / lien) après encaissement ou transfert.

---

## 2. POS Bar — verdict

`bar-pos-page.tsx` est un **alias strict** de `restaurant-pos-page.tsx`,
avec un filtre `channel = "WALK_IN"`. Aucune différenciation visuelle
significative :

- **Pas de vue « comptoir rapide » tactile** — c'est la même grille en 2 colonnes.
- **Pas de file d'attente / queue** spécifique au bar.
- **Pas de bouton d'encaissement express** sans ouvrir le détail.
- Pas de groupement des ventes ouvertes du bar.

Le serveur bar voit la même chose que le serveur restaurant, avec un
filtre de canal. **Aucun** signe distinctif dans la sidebar ou dans le
plan de salle ne dit « tu es sur le bar ».

---

## 3. POS Floor — verdict

`/pos/floor` est un **alias strict** de `/pos/restaurant` :

```tsx
// apps/app/app/(backoffice)/pos/floor/page.tsx
import { RestaurantPosPage } from "@/features/pos/presentation/restaurant-pos-page";
export default function Page() { return <RestaurantPosPage />; }
```

Aucun fichier dédié au plan de salle visuel. Le commentaire de la
passerelle annonce une « visualisation en temps réel des tables » mais
le code ne fait que re-instancier `service-workspace.tsx`.

---

## 4. POS Cash — constats UI

### 4.1 Ouverture de session

- Champ numérique préchargé à `10000` XAF, step 25 (conforme D-032).
- **Pas de saisie par coupures au démarrage** : on tape un montant brut. La logique « comptage par coupure » n'existe qu'à la clôture.
- Bouton « Démarrer la session » → mutation `client.pos.openCashSession`.

### 4.2 Workspace (session active)

Quatre tuiles métriques : fond, théorique, comptage physique, écart.

- **Comptage par coupure** : grille seedée avec XAF `[10_000, 5_000, 2_000, 1_000, 500]`. Boutons +/− par tuile. `<details>` pour ajouter une coupure custom.
- **Mouvements de caisse** : IN/OUT × TOPUP/WITHDRAWAL/SAFE_DROP/SAFE_PICKUP/ADJUSTMENT. Saisie direction + nature + montant + motif.
- **Calculateur de rendu monnaie intégré** à la clôture (saisie du montant donné, calcul live du change + écart d'arrondi).

### 4.3 Ce qui marche bien

- Une seule session active à la fois (le contrôleur renvoie 409 si une autre est ouverte).
- Arrondi au multiple de 25.
- Écart coloré, tooltip explicite.
- `refetchInterval: 15_000` (plus rapide que les autres écrans POS).

### 4.4 Ce qui manque

- **Pas d'historique des sessions fermées** (la règle « une seule active » est imposée sans alternative — pas de consultation, pas de réouverture).
- **Pas d'export Z-report PDF** : le backend expose `POST /establishment/pos/cash-session/{id}/z-report` mais l'UI n'a pas de bouton.
- **Pas de motif obligatoire** sur les mouvements (l'audit A7 le signalerait).

---

## 5. Room Service — constats UI

### 5.1 Écran workspace (`services-page.tsx` refonte Lot 3)

- **Toolbar** : recherche texte (chambre, référence, nom), sélecteur statut avec **compteurs** par statut, bouton « Rafraîchir », bouton « Nouvelle commande ».
- **Layout 2 colonnes** : Menu (cartes sectionnées, **non cliquables depuis cette vue**) + Commandes (filtre actif appliqué).
- **Carte article menu** : nom + durée prep + allergènes + prix. Bonne densité métier.

### 5.2 Modale de création (`CreateOrderModal`)

- **Champ libre « Numéro de chambre »** (texte, pas de picker depuis M2 chambres).
- **Liste d'articles** avec icône `+` pour ajouter (panier cumulatif en bas).
- Champ « Notes » (allergies, heure de livraison, discrétion).
- Bouton « Envoyer en cuisine » → `client.services.createRoomServiceOrder(...)` avec `room_id: room || null`.

**Problème** : `room_id` est juste la **saisie libre** du serveur. Le backend
accepte n'importe quelle string ; aucune résolution automatique vers
la réservation / le folio. La liaison « commande → folio → résident »
dépend du `deliver` (cf. §5.4), pas de la création.

### 5.3 Workflow de commande (`OrderRow`)

États gérés (enum backend `ServiceOrder` `draft → submitted → accepted → in_progress → ready → delivered` plus `cancelled`) :

| Statut | Boutons affichés |
|---|---|
| `submitted` | Accepter / Annuler |
| `accepted` | Démarrer (in_progress) / Annuler |
| `in_progress` | Prête (ready) |
| `ready` | Marquer livrée (crédit folio + stock décrémenté) |
| `delivered` | message « Livrée · note du client mise à jour · stock sorti des réserves » |
| `cancelled` | (rien) |

### 5.4 Ce qui manque / friction

- **Pas de sélecteur de chambre** depuis le référentiel M2. Le serveur tape un numéro, sans validation UI ni backend.
- **Pas de liaison automatique avec le folio** à la création : la commande est créée avec `room_id` mais sans `folio_id`. Le report sur folio n'arrive qu'à `deliver`.
- **Pas de filtrage par horaire** (M20-4) : `RoomServiceItem` n'expose pas de fenêtres horaires (`is_active` seul). Le workspace ne vérifie rien.
- **Pas de pickup client** : pas de canal « client appelle » traçable.
- **`refetchInterval: 30_000`** : la liste peut montrer des commandes déjà livrées pendant plusieurs secondes.
- Le **bouton « Rafraîchir »** invalide un queryKey qui ne correspond pas à celui utilisé par les hooks (`["services", "room-service"]` vs `["services", "room-service", "items", establishmentId]`) → **cliquer ne déclenche rien**.

---

## 6. Minibar — constats UI + métier

### 6.1 Qui déclare quoi ?

D'après l'énumération `EstablishmentRole` et le seeder `RoleAndPermissionCatalogSeeder` :

- **Seuls** `HOUSEKEEPER` et `HOUSEKEEPER_LEAD` portent `ESTABLISHMENT_MINIBAR_DECLARE`.
- Pas de rôle « réceptionniste » qui déclare.

La fiche M17 confirme : « la consommation est **constatée par
différence** entre l'inventaire de référence et le constat de
tournée » et « pendant le contrôle de chambre, dans la **tournée de
nettoyage** ». **C'est donc la gouvernante** qui déclare, **pas** la
réceptionniste.

### 6.2 À partir de quel signal ?

- L'`action backend DeclareMinibarConsumptionInput` attend `{ establishment_id, room_id, consumptions: [{ product_name, quantity, amount }] }`.
- **Aucun déclencheur automatique** : c'est une **action manuelle** initiée par la gouvernante.

| Signal métier attendu | Implémenté ? |
|---|---|
| Toggle d'une chambre dans le tableau de ménage (`cleaning-board-page`) | **Non** — la bascule d'état d'une chambre ne déclenche pas de popup minibar |
| Inventaire de référence par chambre vs constat | **Non** — `MinibarInventoryItem` existe mais l'UI ne propose pas de comparer |
| Sortie de chambre (check-out) → suggestion | **Non** |
| Réapprovisionnement | **Non** — la remise au niveau de référence n'a pas d'écran dédié |

### 6.3 État UI

- **Le bouton « Nouvelle déclaration »** (minibar-page.tsx:58-61) **n'a pas d'`onClick`** → bouton mort.
- **L'onglet Minibar** dans `services-page.tsx` est lecture seule.
- **Le numéro de chambre est un UUID** (`room_id.slice(0, 8)`) — pas de join vers M2 chambres.
- **Pas de comparaison** avec l'inventaire de référence.
- **Pas de photo / scan / OCR** (mentionné dans les specs V1).

### 6.4 Question ouverte

> **Le client ne se connecte pas (D-029). Comment le minibar est-il
> géré en pratique ?**
>
> Réponse actuelle : la gouvernante **saisit manuellement** les
> produits manquants après chaque passage en chambre. La saisie est
> libre (`product_name`, `quantity`, `amount`) — rien ne la compare à
> un inventaire de référence.
>
> **Améliorations possibles** :
> 1. Écran de référence : pour chaque chambre (catégorie), liste des
>    produits attendus + prix. La gouvernante coche ce qui manque.
> 2. Génération automatique d'une déclaration **à la sortie du ménage**
>    (M15 : la bascule `cleaning_done` crée une déclaration minibar si
>    l'inventaire constaté ≠ l'inventaire de référence).
> 3. OCR / scan code-barres — V2 probable.

---

## 7. Conference — constats UI + métier

### 7.1 Workflow attendu vs livré

| Étape | Implémentée ? |
|---|---|
| Calendrier de disponibilité (M22-1) | **Non** — la page rend une `DataTable` plate |
| Devis → blocage (M22-4, M22-8) | **Non** — pas d'objet Quote côté UI ni backend |
| Configuration de salle (M22-2) | Champ `layout` sur `ConferenceBooking` (lecture seule) |
| Effectif (M22-3) | `expected_attendees` (lecture seule) |
| Matériel (M22-2) | **Non** |
| Pauses café / prestations annexes (M22-7) | **Non** |
| Statuts `provisional → confirmed → in_progress → completed / cancelled` | Lecture seule dans l'UI |
| Bouton « Nouvelle réservation » | **Mort** (pas d'`onClick`) |
| Facturation (M22-10 : résident OU non-résident OU compte débiteur entreprise) | **Non** |

### 7.2 Ce qui manque

- **Aucun écran de création / édition**.
- **Aucun lien M22 ↔ M13** — pas de devis ni de contrat-cadre.
- **Aucune gestion de salle** (`listConferenceRooms` est dans l'api-client `services.ts:182-188` mais **sans contrôleur ni route** backend).
- **Aucune configuration de salle** : `ConferenceRoom` n'a pas d'écran de paramétrage.

### 7.3 Question ouverte

> **Les conférences sont-elles vendues à un client en séjour ?**
>
> La fiche M22-10 distingue trois cas :
> 1. **Résident** : imputation sur son folio.
> 2. **Non-résident particulier** : paiement direct (cash / CB / virement).
> 3. **Entreprise** : imputation sur le compte débiteur (M12).
>
> Côté code : **rien** de tout cela n'est implémenté. La page rend une
> `DataTable` qui ressemble à un journal de réservations, sans workflow
> de facturation.
>
> **Décision attendue** : faut-il traiter la conférence comme un
> **module de vente distinct** (avec devis → facturation → encaissement)
> ou la rattacher à un module plus large (M30 facturation + M13 CRM) ?
> C'est un choix produit, pas une décision technique.

---

## 8. Spa, Events, Laundry — constats transverses

### 8.1 Spa

`spa-page.tsx` : 3 tuiles métriques + table des réservations. Bouton « Nouveau soin » **mort** (pas d'`onClick`). Permissions `ESTABLISHMENT_SPA_BOOK` existe dans le catalogue mais **n'est attribuée à aucun rôle par défaut**. Donc en l'état, **personne ne peut réserver un soin**.

### 8.2 Events

`events-page.tsx` : `useQuery` sur `client.services.listEvents()` **mais aucun contrôleur backend pour les events**. Aucune route `events` dans `api.establishment.php`. L'écran rend un placeholder « Aucun événement planifié » permanent. `ServiceOrder::SOURCE_EVENT` existe côté modèle, sans implémentation.

### 8.3 Laundry

`LaundryTab` dans services-page : `useQuery` sur `client.services.listLaundryOrders({ establishment_id })` **mais aucun contrôleur backend**. L'UI tombe sur `[]` → placeholder permanent. `createLaundryOrder` côté api-client n'a pas de route.

### 8.4 Verdict

> **Spa / Events / Laundry sont des coquilles UI sur un back squelettique.** Aucun workflow de création, aucun workflow de facturation. Les écrans rendent un placeholder permanent ou une `DataTable` vide.

---

## 9. Côté back — acteurs et permissions

### 9.1 Acteur unique

D'après l'audit :

```
$ grep -E "guest_portal|public|client" /hotel-erp-api/routes/*.php
→ aucune route client
```

**Tous** les endpoints « établissement » sont sous `auth:api` via Passport. **Aucun endpoint public / guest**. C'est **conforme à D-029** (« Le client hébergé ne se connecte pas au système »), mais cela signifie que toute opération passe par le personnel authentifié.

### 9.2 Permissions du périmètre F&B

| Slug | Rôles catalogue qui la portent par défaut |
|---|---|
| `establishment.pos.open_sale` | `POS_LEAD`, `SERVER`, `RESPONSABLE_POINT_DE_VENTE`, directeurs |
| `establishment.pos.add_line` | idem |
| `establishment.pos.void_line` | `POS_LEAD`, `RESPONSABLE_POINT_DE_VENTE` (sensitive) |
| `establishment.pos.settle` | `POS_LEAD`, `SERVER`, `RESPONSABLE_POINT_DE_VENTE` |
| `establishment.pos.transfer_to_folio` | idem |
| `establishment.pos.cancel_sale` | `POS_LEAD`, `RESPONSABLE_POINT_DE_VENTE` |
| `establishment.pos.apply_adjustment` | `POS_LEAD`, `RESPONSABLE_POINT_DE_VENTE` |
| `establishment.cashier.open_session` | `POS_LEAD`, `CASHIER`, `NIGHT_AUDITOR`, `RESPONSABLE_POINT_DE_VENTE`, `CHEF_DE_RECEPTION`, `HEAD_RECEPTIONIST` |
| `establishment.cashier.close_session` | idem |
| `establishment.cashier.declare_gap` | `POS_LEAD`, `CASHIER`, `RESPONSABLE_POINT_DE_VENTE` |
| `establishment.cashier.z_report` | idem |
| `establishment.minibar.declare` | `HOUSEKEEPER_LEAD`, `HOUSEKEEPER` |
| **`establishment.room_service.create`** | **Aucun rôle catalogue par défaut** |
| **`establishment.spa.book`** | **Aucun rôle catalogue par défaut** |

### 9.3 Conséquences

- **`establishment.room_service.create` n'est attribuée à personne** par défaut. Si l'UI appelle cet endpoint, le middleware `require.permission` (s'il était posé) rejetterait. Or la route n'est pas gated non plus. Un serveur qui crée une commande room service **passe au travers des permissions par défaut** — c'est un trou d'audit.
- **`establishment.spa.book` idem**.
- **`RECEPTIONIST` ne peut pas ouvrir une vente POS** — choix métier. Mais en pratique, **un réceptionniste ne peut pas non plus enregistrer un room service**, alors que M20-3 indique que la commande peut être saisie par la réception.
- **`HEAD_RECEPTIONIST` peut ouvrir/fermer la caisse** — utile pour les shifts de nuit, mais **ne peut pas encaisser** (pas de `payment.record` par défaut).
- **Aucun rôle par défaut pour Laundry / Conference / Events** — toute tentative d'appel échoue en 403.

---

## 10. Côté tenant / scope

### 10.1 `establishment_id` — d'où vient-il ?

- L'UI envoie `establishment_id` via **header** `X-Establishment-Id` (géré par `HttpClient` dans `packages/api-client`) **et/ou** via query string.
- Côté backend, `TenancyContext::currentEstablishmentId()` est résolu par le middleware `ScopeToCurrentEstablishment` au début de chaque requête.
- Le trait `BelongsToTenant` ajoute un global scope Eloquent et pose `establishment_id` à la création.

### 10.2 Frictions identifiées

- **Cohérence header vs payload** : certaines requêtes envoient `establishment_id` à la fois en header et dans le payload. Si les deux divergent, le comportement dépend du code du contrôleur. **Pas de garantie d'alignement strict documentée.**
- **`getSale($id)` sans filtre** (`PosController.php:114-118`) → `PosSale::findOrFail($id)` : la lecture d'une vente d'un autre établissement n'est protégée que par RLS Postgres. **Couche applicative sans garde explicite.**
- Le store `useEstablishmentId()` (`packages/state/src/establishment-store.ts`) est **global au navigateur**. Si un utilisateur ouvre plusieurs onglets sur des établissements différents, le dernier clic gagne.

### 10.3 Multi-établissement

- **Oui**, un serveur peut travailler dans plusieurs établissements s'il a un `UserRole` actif dans chacun.
- Le rôle peut **différer d'un établissement à l'autre** (ex : serveur dans hôtel A, gouvernante dans hôtel B).
- **Mais** : aucun indicateur visible dans l'UI courante ne rappelle « vous basculez vers l'hôtel B où vous êtes gouvernante, pas serveur ». Le switch fait un `router.refresh()` silencieux.

---

## 11. UI Navigation — `sidebar.tsx`

### 11.1 Constat

**Aucun** filtre par rôle ou permission. La sidebar rend une liste statique
`NAV_SECTIONS` (lignes 93-193). Conséquences :

- Un serveur voit `Caisse` (`/cash`, `/cash/movements`) — alors qu'il n'a probablement pas la permission `cashier.open_session` (sauf `HEAD_RECEPTIONIST`).
- Un serveur voit `Configuration` (`/configuration`) — qu'il ne peut pas modifier.
- Une gouvernante voit `Restaurant / Bar`, `Room service & Spa` — alors qu'elle n'a aucune permission POS.
- Un caissier voit `Housekeeping`, `Maintenance`, `Configuration` — sans droits dessus.

### 11.2 Hooks de gating UI disponibles mais non utilisés

- `usePermission` (`apps/app/src/application/rbac/usePermission.ts`)
- `useHasEstablishmentRole` (`useHasEstablishmentRole.ts`)

```
$ grep "usePermission|useHasEstablishmentRole" \
    apps/app/src/features/pos/presentation/*.tsx \
    apps/app/src/features/services/presentation/*.tsx
→ aucun résultat
```

**Aucun** écran POS ou Service n'utilise de garde par permission ou par rôle. Le gating est uniquement backend (middleware `require.permission`), ce qui veut dire que l'utilisateur clique, voit l'écran, et reçoit un 403 quand il agit.

---

## 12. Décisions arbitrées (25 août 2026)

### 12.1 UI POS : **mini-cards** ✅ exécuté

> Décision : mini-cards article avec placeholder coloré, badge
> station (BAR gold / CUI emerald), SKU visible, chips d'allergènes
> (top 3 + compteur), filtre par catégorie (Tout / Cuisine / Bar /
> Autres), recherche par nom OU code article.

Implémentation : `sale-detail-page.tsx:610-723` (PR courant).
La grille 1-2 colonnes remplace l'ancienne liste à plat. Le backend
n'a pas encore de colonne `image_url` sur `pos_items` — le placeholder
coloré suffit pour la V1 (série suivante pour les photos).

### 12.2 POS Bar : **même vue** ✅ exécuté

> Décision : conserver l'alias strict. Pas de vue différenciée bar vs
> restaurant en V1. Le filtre `channel = WALK_IN` au niveau de
> `service-workspace.tsx` est suffisant.

Le composant est partagé. Le commentaire JSDoc ligne 21-34 de
`service-workspace.tsx` le justifie (« the underlying mechanics are
IDENTICAL across all F&B services »).

### 12.3 Plan de salle : **plus simple** ✅ exécuté

> Décision : conserver la grille CSS actuelle. Pas de coordonnées,
> pas de drag-and-drop, pas de zones dessinées. La grille fonctionne
> et la rendre plus visuelle est une série à part.

Aucun code touché. `PosTable` reste sans `x`/`y`/`width`/`height`.

### 12.4 Room Service : **liaison folio au client qui a un folio en cours** ✅ exécuté

> Décision :
> - **Si le client a un folio en cours** → la commande room service
>   est imputée au folio (M20-7).
> - **Si le service n'est pas lié à la chambre** → il est facturé
>   directement (canal `WALK_IN` côté POS, `STANDALONE_CASH` pour le
>   règlement).

L'existant satisfait déjà ce contrat :

- **Folio en cours** : `TransferPosSaleToFolioAction` et
  `PostServiceOrderToFolioListener` créditent le folio du résident.
  Le `FolioChargeabilityGuard` (série Settlement) refuse un folio
  `CLOSED` ou sans garantie active — c'est le filet de sécurité.
- **Hors chambre** : `Payment::KIND_STANDALONE_CASH` encaît sans
  cible (`folio_id` et `invoice_id` tous deux `null`). Côté POS, le
  canal `WALK_IN` est validé par `OpenPosSaleInput` (lignes 67-78).

Aucun code touché. Le comportement actuel est conforme à la décision.

### 12.5 Room Service : **pas d'horaires** ✅ exécuté

> Décision : pas de filtrage par horaire. `RoomServiceItem`
> fonctionne en `is_active` simple. Aucune fenêtre horaire
> configurable.

Aucun code touché. La fiche module M20-4 reste ouverte à un chantier
futur si le marché le demande.

### 12.6 Minibar : **saisie libre** ✅ exécuté

> Décision : la gouvernante saisit librement `product_name`,
> `quantity`, `amount`. Pas de comparaison avec un inventaire de
> référence pour la V1.

Aucun code touché. Le bouton « Nouvelle déclaration » de
`minibar-page.tsx` reste à câbler (dette pré-existante, hors-scope
audit). À noter pour un chantier futur si M17-11 (réapprovisionnement)
est ouvert.

### 12.7 Conference : **module distinct — documenter pour chantier futur** ✅ exécuté

> Décision : la conference est un **module distinct**. Il doit gérer
> des salles, des réservations, des entreprises, des factures
> globales avec possibilité de paiement progressif (créances).
>
> **Aucun code dans cette session** — c'est un chantier futur.

#### État de l'existant (à reporter)

`ConferenceRoom` et `ConferenceBooking` existent comme modèles seuls.
Aucune Action, aucun Controller, aucune route, aucun RBAC, aucun
écran de création. La page rend une `DataTable` lecture seule. Le
bouton « Nouvelle réservation » est mort (pas d'`onClick`).

Liaisons manquantes identifiées :

- **M22 → M19** (pauses café / room service pendant la conférence) :
  aucune ligne `ConferenceBooking → ServiceOrder.source = CONFERENCE`
  n'est créée.
- **M22 → M30** (facturation) : `folio_id` sur `ConferenceBooking` est
  nullable et inutilisé. Aucun flux de consolidation.
- **M22 → M12** (compte débiteur entreprise, M22-10 cas 3) : le
  champ `company_id` existe mais **n'a pas de FK** vers
  `partners.id`. Contrairement à `reservations.partner_id` qui a
  reçu une FK au Chantier 14, `ConferenceBooking.company_id` reste
  orphelin. **C'est une dette** analogue à celle comblée pour
  `city_ledger_accounts.partner_id`.

#### Folio groupe + créances (M9+M12 — à reporter)

**État de l'existant** :

- `Reservation` porte `is_master`, `parent_reservation_id`,
  `partner_id` (FK vers `partners` posée au Chantier 14).
- `CreateGroupReservationAction` crée une mère + N filles, applique
  le tarif négocié du partenaire (`Partner::activeContractFor`),
  exige un dépôt via `GroupBookingPolicy` (`GroupDepositRequiredException`).
- Multi-folios : `Folio.folio_type ∈ {GUEST, CITY, PERSONAL, GROUP}`,
  contrainte unique `(establishment_id, reservation_id, folio_type)`.
  FK `Folio.city_ledger_account_id → city_ledger_accounts.id`
  (Chantier 14).
- `CityLedgerAccount::recomputeBalance()` calcule le solde ;
  `EnsureCreditLimitNotExceededAction` vérifie le seuil.
- `ConsolidateFolioIntoInvoiceAction` consolide **tous** les folios
  clos d'une réservation (corrige M12-É7 — ne consolidait que le
  dernier folio clos).
- `Receivable::create()` alimenté par scheduler
  `billing:flag-overdue-receivables` (M12-13 fermée).

**Ce qui reste à reporter** :

- **Pas de folio partagé entre mère et filles.** Chaque réservation
  ouvre ses propres folios. `folio_type = GROUP` existe dans
  l'enum mais aucun chemin métier transverse ne l'utilise. Pour une
  facture globale entreprise, l'opérateur ouvre un folio `CITY`
  sur chaque chambre individuellement.
- **Pas de paiement groupé.** Pas d'Action de règlement multi-folios
  en une fois. ADR-0063 §1 l'a explicitement signalé : « le besoin
  reste couvert au prix d'un règlement par chambre ».
- **Pas de navigation mère ↔ filles côté UI.** `is_master` /
  `parent_reservation_id` ne sont pas exposés dans `domain-types` —
  l'écran de consultation ne peut pas afficher « cette réservation fait
  partie d'un groupe ».

**Cas entreprise-séminaire détaillé** (à reporter) :

1. **Réservation groupe entreprise** (`CreateGroupReservationAction`) :
   crée mère + filles, tarif négocié via `partner_id`.
2. **Chambre par participant** : chaque fille a sa propre réservation,
   son propre folio `GUEST`, ses propres charges (M19, M20, M17).
3. **Bon de commande / livraison / facture** : pas implémenté. À
   concevoir — probablement un objet `Quote` lié à la mère, qui se
   transforme en `Order` puis en `Invoice`.
4. **Facture globale** : l'opérateur doit consolider manuellement via
   `ConsolidateFolioIntoInvoiceAction` sur chaque folio `CITY`.
5. **Paiement progressif / échéances** : pas implémenté. Le
   scheduler `billing:flag-overdue-receivables` crée les créances,
   mais aucun workflow de « versement progressif » n'est câblé.
6. **Créances** : alimentées (`Receivable::create`), mais pas
   d'écran de gestion.

#### Services walk-in (M19 §3.4 — à reporter)

**État de l'existant** :

- `folio_id`, `reservation_id`, `guest_id` **nullables** sur tous les
  agrégats d'exploitation (POS, room service, minibar).
- `Payment::KIND_STANDALONE_CASH` autorise un paiement sans cible.
- `SettlementChannel::WALK_IN` existe côté back et côté TS.
- `OpenPosSaleInput` valide `WALK_IN` (folio et reservation imposés
  null) — invariant « pas de mélange des genres ».

**Ce qui reste à reporter (chantier futur — services sans séjour)** :

- **POS walk-in : pas de création de `Guest`.** `OpenPosSaleAction` ne
  dérive pas de fiche client comme `CreateReservationAction` le fait
  depuis le Chantier 2. Conséquence : un client de passage au
  restaurant/bar **n'a aucune trace CRM**.
- **Room Service walk-in** : pas de chemin. `CreateRoomServiceOrderRequest`
  accepte `guest_id` nullable mais aucune distinction walk-in vs résident.
- **Minibar walk-in** : interdit structurellement (`room_id` requis).
- **Spa walk-in** : interdit (`guest_id` requis).
- **Z-report** : `cash_payments_total` ne filtre pas `STANDALONE_CASH`,
  ce qui mélange les cash walk-in avec les cash de règlement folio.
- **Boutique d'accueil, piscine, services spontanés** : pas de
  modèle métier. Faut-il une notion de `Guest::walk_in` ou une
  `WalkInVisit` qui porte les consommations ?
- **`payments.cash_session_id`** : pas de colonne. La réconciliation
  caisse ↔ paiements est temporelle (`whereBetween`), pas attachée à
  la session.

### 12.8 Spa / Events / Laundry : **documenter et reporter** ✅ exécuté

> Décision : aucun code dans cette session. Ces modules sont des
> coquilles UI sur un back squelettique. Reporter à un chantier dédié.

**État de l'existant** :

- Spa : 3 endpoints `list*` câblés (`SpaController.php:21-79`),
  `CreateSpaBooking` câblé (`SpaController::createBooking`), mais
  **aucun rôle catalogue par défaut** ne porte
  `establishment.spa.book` (cf. §9.3 de ce diagnostic). L'UI n'a
  pas de modale de création.
- Events : `Event` modèle existe mais **aucun Controller, aucune
  route**. `events-page.tsx` rend un placeholder permanent.
- Laundry : `LaundryOrder` type existe, `createLaundryOrder` dans
  l'api-client **n'a pas de route**. L'UI tombe sur un placeholder.

À reporter à un chantier dédié avec une analyse marché Cameroun
(sera-t-il pertinent ?).

### 12.9 Permissions `room_service.create` et `spa.book` par défaut ✅ exécuté

> Décision : ajouter `establishment.room_service.create` à `SERVER`
> et `POS_LEAD` par défaut. `establishment.spa.book` reste non attribué
> (la question 12 est tranchée : reporter, donc la perm est laissée
> pour un chantier futur).

Implémentation : `RoleAndPermissionCatalogSeeder.php` lignes 632-637
et 619-631 — ajout de `ESTABLISHMENT_ROOM_SERVICE_CREATE` aux deux
rôles. La route `POST /establishment/services/room-service/orders`
est gated par `require.permission:establishment.room_service.create`.

### 12.10 Sidebar filtrée par rôle : **non, pas de filtre UI** ✅ exécuté

> Décision : ne **pas** filtrer la sidebar par rôle. Laisser le
> backend rejeter en 403.

**Explication** (pour répondre à la question de l'utilisateur) :

- Un utilisateur porte **plusieurs rôles dans le même établissement**.
  Exemple : un serveur qui est aussi réceptionniste le soir. Filtrer
  la sidebar par rôle masquerait des écrans que l'utilisateur a le droit
  d'utiliser dans son autre rôle.
- Un utilisateur porte **plusieurs rôles dans plusieurs établissements**.
  Exemple : serveur à hôtel A, gouvernante à hôtel B. Le rôle
  effectif dépend du **tenant actif**, pas du user globalement.
- Le rôle effectif change à chaque requête (`TenancyContext`), donc
  toute logique UI devrait interroger `useHasEstablishmentRole` à
  chaque render — c'est lourd et sujet aux courses au moment des
  basculements.

Conséquence du choix « pas de filtre UI » : le serveur voit dans sa
sidebar des écrans comme `Caisse` ou `Configuration` qui ne sont pas
dans ses permissions. Quand il clique, l'API renvoie 403. Le toast
affiche un message clair (« Vous n'avez pas la permission requise »).
C'est un coût UX tolérable — le backend est la source de vérité.

### 12.11 Switch d'établissement : **pas de switch portail, juste niveau groupe** ✅ exécuté

> Décision : pas de switch d'établissement dans le portail
> établissement. Un seul établissement actif par session. Le switch
> n'existe qu'au **niveau groupe** (portail groupe, où l'utilisateur
> peut naviguer entre ses groupes).

**Explication** (pour répondre à la question de l'utilisateur) :

- Un **switch d'établissement** aurait permis à un utilisateur de
  naviguer entre hôtel A et hôtel B sans changer de session. Mais :
  1. La pratique hôtelière camerounaise est souvent mono-établissement
     par compte personnel — un serveur travaille dans un hôtel, pas
     dans dix.
  2. Le `EstablishmentSwitcher` (`apps/app/src/presentation/layouts/establishment-switcher.tsx`)
     existe déjà techniquement mais c'est un vestige de conception
     multi-tenant qui n'est pas utilisé.
  3. Quand un utilisateur appartient vraiment à deux établissements,
     il se reconnecte (login séparé). C'est conforme à D-027 (« premier
     marché : Cameroun ») qui cible un hôtel par session.

À reporter dans un chantier : supprimer `EstablishmentSwitcher` du
portail établissement (c'est du code mort) ou le garder pour les rares
cas multi-tenant avec une confirmation explicite (question 11 — rejeté).

### 12.12 Permissions `spa.book` et services walk-in : **reporter** ✅ exécuté

> Décision : reporter à un chantier dédié. Pas d'implémentation
> cette session.

Voir §12.8 (Spa/Events/Laundry reporter) et §12.7.4 (Walk-in
reporter).

**Pour le contexte Cameroun** :

- Spa, piscine, boutique, événements : sont-ils demandés ? À valider
  avec le porteur produit avant tout investissement.
- Walk-in externe sans séjour : pratique réelle, mais le périmètre
  actuel du produit (POS comptoir walk-in) couvre l'usage principal.
  Le reste est marginal.

---

## 13. Clarifications du porteur produit (25 août 2026, après l'audit)

Le porteur produit a explicité plusieurs points de contexte métier
camerounais et africain qui **redéfinissent l'arborescence des
modules de facturation**. Cette section consigne ces décisions pour
qu'un futur chantier ait toute l'information au bon endroit.

### 13.1 Suppression de M23 (Événements)

**Décision** : M23 n'existe plus en tant que module distinct. Un
événement dans un hôtel (mariage, banquet, réception privée,
séminaire, lancement produit) est un **cas d'usage d'une réservation
de salle de conférence (M22) + éventuellement des consommations
associées (M19 / M20 / M17)**. La facture globale est consolidée par
M30 à partir de toutes les sources.

**Voir** : `docs/01-metier/modules/M23-evenements.md` (réécrit pour
documenter la fusion) et `docs/01-metier/modules/M22-salles-conference.md`
(section « Usages événementiels » ajoutée).

### 13.2 Trois types de clients pour la facturation des services

C'est un concept clé introduit par le porteur produit. Un système de
facturation de service doit distinguer :

| Type de client | Description | Mode de facturation |
|---|---|---|
| **Client en séjour** | Client hébergé à l'hôtel, qui consomme des services additionnels (room service, minibar, restaurant, etc.) | Ses consommations s'ajoutent à son folio de séjour (`folio_type = GUEST`). Au check-out, la facture consolidée couvre tout. |
| **Client enregistré, sans séjour** | Client connu de l'hôtel (a déjà séjourné, a une fiche `Guest`) qui revient pour un soin spa, un repas au restaurant, un achat à la boutique. Pas de séjour en cours. | Ses consommations vont sur un **folio de passage** dédié (peut être `GUEST` ou `PERSONAL`). Paiement direct à chaque service. |
| **Personne de passage** | Quelqu'un qui consomme un service sans être enregistré. Le réceptionniste saisit le nom, le contact, et c'est tout. | Paiement direct, **aucune fiche `Guest` créée** par défaut — traçabilité minimale (le service vendu porte un nom libre, comme la M19-`guest_name` actuelle). |

**Conséquence technique** : un module de service doit accepter un
`folio_id` **nullable** sur chaque vente, et un mode de règlement
direct (`Payment::KIND_STANDALONE_CASH` — déjà en place, cf.
`SettlementService::resolveKind()`). Le système doit aussi savoir
**créer un folio à la volée** quand le client est connu (type 2)
mais pas en séjour. C'est le rôle d'un futur écran « Nouvelle vente
au comptoir ».

### 13.3 Annulation simple des services

**Décision** : si un client réserve et annule, c'est une action
simple : marquer l'agrégat (`ServiceOrder`, `PosSale`,
`MinibarConsumption`, etc.) avec un statut `cancelled` et un motif
obligatoire. **Aucune écriture comptable, aucune cascade.**

Si l'opérateur veut facturer un élément non pris en compte par les
modules standard (pourboire, service additionnel exceptionnel), il
peut **ajouter une ligne libre** à un folio (`FolioCharge`) ou à une
facture (`InvoiceLine`) au moment de la clôture.

### 13.4 Catalogue de services configurable par établissement

**Décision** : créer un **point de vente de type service** qui
regroupe tous les autres services que l'établissement peut vendre
(M19, M20, M17, M21, M22, M18). Le système doit être **flexible**
pour chaque établissement qui peut :
- **ajouter** des services custom (pressing, boutique d'accueil,
  location de salle extérieure, excursions, parking, etc.)
- **désactiver** les services qu'il ne propose pas
- **configurer** les tarifs, les taxes, les horaires, le mode de
  règlement (folio / direct / compte débiteur)

**Voir** : [`docs/01-metier/modules/M-services-config.md`](modules/M-services-config.md) — module conceptuel créé entièrement.

**Seeded par défaut** avec les services typiques d'un hôtel camerounais :
POS, Room service, Minibar, Salle de conférence, Spa, Blanchisserie.

### 13.5 Workflow B2B entreprise (révision à partir du contexte du porteur produit)

> **Point clé (porteur produit)** : la **proforma est strictement B2B**.
> Elle est **toujours** rattachée à un `Partner` (entreprise
> cliente) et à un `PartnerContract` actif. Il n'existe **pas** de
> proforma pour un particulier en séjour, un walk-in, ou un service
> ponctuel. Pour ces cas, c'est une **facture ordinaire** (M30)
> éventuellement avec un total override si l'arrangement est
> particulier. La proforma est **le** document B2B, pas un document
> universel. Cette décision a été clarifiée par le porteur produit
> en session du 25 août 2026.

Le porteur produit a explicité en détail le cycle de vente B2B
entreprise. Le document
[`docs/01-metier/modules/M12-B2B-workflow.md`](modules/M12-B2B-workflow.md)
formalise le cycle complet :

```
Bon de commande (BC)  →  Proforma (PR)  →  Bons de livraison (BL)  →  Facture (FC)
       │                       │                      │                       │
       │                       │                      │                       └─ Compte débiteur entreprise (M12)
       │                       │                      │
       │                       │                      └─ Preuve de service rendu
       │                       │
       │                       └─ Document déclaratif (pas d'écriture comptable)
       │
       └─ Intention d'achat de l'entreprise (BC = email scanné ou saisie directe)
```

**Trois nouveaux documents** (`DocumentSequence::TYPE_*` à créer au
chantier) :
- `purchase_order` (BC)
- `proforma` (PR)
- `delivery_slip` (BL)

**Câblage au M12 existant** : la proforma, le BL et la facture sont
**toujours** rattachés à un `Partner` (entreprise) via
`partner_id` + `city_ledger_account_id`. Le tarif négocié du
`PartnerContract` s'applique automatiquement aux séjours dérivés du BC.
**Aucune écriture comptable n'est modifiée par le BC, la PR ou le
BL** — ce sont des documents d'intention, de confirmation et de
preuve. Seule la `Facture` finale (M30) crée l'écriture comptable.

**Trois types de clients** déjà supportés (cf. §13.2) — un
employé qui consomme un service personnel va sur son folio
individuel, pas sur la facture entreprise. La séparation est portée
par `folio_type` (`GUEST` / `PERSONAL` / `CITY` / `GROUP`) et par le
`Payment::KIND_STANDALONE_CASH` quand le règlement est direct.

Voir [`M12-B2B-workflow.md`](../01-metier/modules/M12-B2B-workflow.md) pour le
cahier des charges complet.

### 13.6 Principes de négociation Cameroun / Afrique

Le porteur produit a partagé les principes opérationnels du marché
cible qui doivent être respectés par le système :

1. **La négociation est systématique.** Le prix d'une chambre peut
   être fixé à 10 000 XAF selon le plan tarifaire de l'hôtel, mais
   on peut enregistrer un autre prix (par exemple 7 000 XAF/nuit)
   pour un client spécifique.
2. **Le client en mission exige souvent une facture proforma** d'un
   montant supérieur à son séjour réel (cf. §13.5 et
   [M12-B2B-workflow](../01-metier/modules/M12-B2B-workflow.md)).
3. **Les arrangements tarifaires** sont nombreux et locaux : on
   accueille un client pour 5 nuits en facturant 3, on offre le
   room service pour un mariage, etc. Le système doit supporter une
   **saisie libre des montants** sans contraindre au prix catalogue.
4. **Les paiements peuvent être progressifs** : un client
   d'entreprise paie 50 % à la commande, 50 % au check-out, ou par
   échéances (crédit fournisseur). Le système supporte déjà le compte
   débiteur (cf. [ADR-0063](../../decisions/0063-city-ledger-and-group-reservations.md)) ; il reste à
   câbler le **paiement progressif** (chantier à reporter M12).

Ces principes sont déjà reflétés dans les modules existants (M09
override de prix, M12 compte débiteur, M30 facture). Le module
M-services-config les **centralise et les expose** à l'opérateur.

### 13.7 Permissions admin (clarification)

**Décision** : le super-administrateur plateforme (admin) a un
**passe-droit global** sur toutes les actions. Il n'est **pas** un
rôle d'exploitation et **n'a pas de permissions spécifiques** dans le
catalogue. Le catalogue de permissions est **rôle-spécifique** : il
n'a de sens que pour les rôles qui les utilisent (serveur,
réceptionniste, gouvernante, directeur d'établissement).

L'admin agit par **bypass** via `PermissionChecker::bypassAdmin()`,
jamais par attribution de permissions catalogue. Cela évite la
confusion « admin a la permission X » qui laisserait croire qu'un
directeur d'établissement l'a aussi — alors qu'il ne devrait pas
l'avoir (cf. question 12.10 : la sidebar n'est pas filtrée, le
backend rejette en 403 si le directeur appelle une route admin).

**Voir** : [M04 — Administration & sécurité](modules/M04-administration-securite.md) §Règles métier M4-19 (ajouté).

### 13.8 Synthèse des nouveaux chantiers à ouvrir

Suite à cette session, les chantiers suivants sont à ouvrir dans des
sessions futures :

| Chantier | Modules concernés | Priorité |
|---|---|---|
| **POS de services unifié** (services génériques : spa produits, blanchisserie à l'unité, parking, excursions, boutique) | [M-services-config](modules/M-services-config.md) | Haute |
| Factures proforma + cycle B2B (BC → PR → BL → FC) | [M12-B2B-workflow](modules/M12-B2B-workflow.md) | Moyenne — cas Cameroun |
| Paiement progressif / créances échelonnées | M12, M30 | Moyenne — cas Cameroun |
| M22 Conference (salles/réservations/devise) | M22 | Haute — vente distincte |
| **M18 implémentation** (linge hôtel en rotation, draps/linge/linge de table) | M18 | Basse — à valider avec terrain |
| **Pressing sur mesure** (workflow déposé → traitement → prêt → livré → payé) | futur `M-new-laundry-workflow` | Basse — si le marché le demande |
| **Spa booking** (rendez-vous avec practitioner et durée) | extension de M-services-config (`category = SPA_BOOKING`) | Basse |
| **Walk-in services** (M20/M21 walk-in) | M20 + M-services-config | Basse |

### 13.9 Distinction modules spécialisés vs services génériques (porteur produit, 25 août 2026)

Le porteur produit a explicité la **distinction** entre les modules
spécialisés (M19/M20/M17/M22) et les services génériques
configurables (M-services-config). Cette distinction est centrale
pour bien comprendre l'arborescence des modules de service :

| Module | Type | Cycle de vie | Catalogue |
|---|---|---|---|
| [M19 — POS Restaurant/Bar](modules/M19-point-de-vente.md) | **Spécialisé** | multivente, envoi cuisine, scission, transfert table | `pos_items` (article de restauration) |
| [M20 — Room Service](modules/M20-room-service.md) | **Spécialisé** | commande → accept → start → ready → deliver | `room_service_items` (menu room service) |
| [M17 — Minibar](modules/M17-minibar.md) | **Spécialisé** | consommation constatée → folio | `minibar_inventory_items` (inventaire de référence) |
| [M22 — Conference + Events](modules/M22-salles-conference.md) | **Spécialisé** | réservation → confirmation → occupation → facturation | `conference_rooms` + `conference_bookings` |
| [M-services-config](modules/M-services-config.md) | **Générique (POS de services)** | vente à la volée, configurable par établissement | `services` (pressing, parking, excursions, boutique, spa produits, etc.) |
| ~~[M21 — Spa](modules/M21-spa-bien-etre.md)~~ | *Supprimé le 25 août 2026* — absorbé par M-services-config | — | — |
| [M18 — Blanchisserie](modules/M18-blanchisserie.md) | **Linge hôtel uniquement** (draps, serviettes, nappes — stock en rotation) | draps, serviettes, nappes — adjacent à M15 housekeeping | — |

> **Le M-services-config ne mange pas les modules spécialisés.** Il
> gère uniquement la deuxième famille : les services génériques
> (pressing, parking, excursions, boutique, produits spa vendus au
> comptoir, etc.). Les modules M19/M20/M17/M22 conservent leur
> **indépendance** et leur cycle de vie propre.
>
> **M21 Spa supprimé** : tout ce qui était M21 (produits spa, services
> spa, bookings spa) est désormais dans [M-services-config](modules/M-services-config.md)
> (catégorie `SPA`). Si un **booking spa avec créneau + practitioner**
> devient nécessaire (cycle de vie `scheduled → confirmed →
> in_progress → completed`), c'est un futur chantier qui **étend**
> M-services-config avec un sous-type `category = SPA_BOOKING` —
> pas un module séparé.
>
> **M18 restreint au linge hôtel** : le pressing à l'unité (linge
> client) est aussi dans M-services-config (catégorie `LAUNDRY`). Le
> **pressing sur mesure** (workflow déposé → traitement → prêt → livré)
> est un futur module `M-new-laundry-workflow` à part.
> les **produits spa** vendus au comptoir (huile de massage, etc.),
> pas le rendez-vous spa lui-même. Pour le **pressing sur mesure**
> (workflow déposé → en traitement → prêt → livré), c'est un futur
> module M-new-laundry-workflow à part — la V1 du M-services-config
> ne couvre que le **pressing à l'unité** (prix fixe).
>
> **Voir** : [`M-services-config.md` §Architecture proposée](../modules/M-services-config.md#architecture-proposée) pour la table de comparaison détaillée.

## 14. Documents liés

- [M19 — POS / Restaurant / Bar](../01-metier/modules/M19-point-de-vente.md)
- [M20 — Room Service](../01-metier/modules/M20-room-service.md)
- [M17 — Minibar](../01-metier/modules/M17-minibar.md)
- [M21 — Spa](../01-metier/modules/M21-spa-bien-etre.md)
- [M22 — Salles de conférence (et événements)](../01-metier/modules/M22-salles-conference.md)
- [M23 — Événements (supprimé, absorbé par M22)](../01-metier/modules/M23-evenements.md)
- [M12-B2B-workflow — Cycle B2B entreprise](../01-metier/modules/M12-B2B-workflow.md)
- [M-services-config — Catalogue de services configurable par établissement](../01-metier/modules/M-services-config.md)
- [M31 — Caisse](../01-metier/modules/M31-caisse.md)
- [M09 — Réservations](../01-metier/modules/M09-reservations.md)
- [M12 — Gestion commerciale](../01-metier/modules/M12-gestion-commerciale.md)
- [M30 — Facturation](../01-metier/modules/M30-facturation.md)
- [M04 — Administration & sécurité](../01-metier/modules/M04-administration-securite.md)
- [ADR-0029 — Stock coupling POS/Minibar/Maintenance](../../decisions/0029-stock-coupling-pos-minibar-maintenance.md)
- [ADR-0062 — Settlement Service unique](../../decisions/0062-settlement-service-unique.md)
- [ADR-0063 — City Ledger & Group Reservations](../../decisions/0063-city-ledger-and-group-reservations.md)
- [D-027 — Premier marché : Cameroun](../../00-vision/journal-decisions.md#d-027--premier-marché-le-cameroun)
- [D-029 — Le client hébergé ne se connecte pas au système](../../00-vision/journal-decisions.md#d-029--le-client-hébergé-ne-se-connecte-pas-au-système)
- [D-076 — Rôle catalogue éditable par copie](../00-vision/journal-decisions.md#d-076--un-rôle-catalogue-devient-éditable-par-copie-transparente-sauf-le-rôle-admin-de-chaque-portail)

- [M19 — POS / Restaurant / Bar](../01-metier/modules/M19-point-de-vente.md)
- [M20 — Room Service](../01-metier/modules/M20-room-service.md)
- [M17 — Minibar](../01-metier/modules/M17-minibar.md)
- [M21 — Spa](../01-metier/modules/M21-spa-bien-etre.md)
- [M22 — Salles de conférence](../01-metier/modules/M22-salles-conference.md)
- [M23 — Événements](../01-metier/modules/M23-evenements.md)
- [M31 — Caisse](../01-metier/modules/M31-caisse.md)
- [M09 — Réservations](../01-metier/modules/M09-reservations.md)
- [M12 — Gestion commerciale](../01-metier/modules/M12-gestion-commerciale.md)
- [ADR-0029 — Stock coupling POS/Minibar/Maintenance](../decisions/0029-stock-coupling-pos-minibar-maintenance.md)
- [ADR-0062 — Settlement Service unique](../decisions/0062-settlement-service-unique.md)
- [ADR-0063 — City Ledger & Group Reservations](../decisions/0063-city-ledger-and-group-reservations.md)
- [D-027 — Premier marché : Cameroun](../00-vision/journal-decisions.md#d-027--premier-marché-le-cameroun)
- [D-029 — Le client hébergé ne se connecte pas au système](../00-vision/journal-decisions.md#d-029--le-client-hébergé-ne-se-connecte-pas-au-système)
- [D-076 — Rôle catalogue éditable par copie](../00-vision/journal-decisions.md#d-076--un-rôle-catalogue-devient-éditable-par-copie-transparente-sauf-le-rôle-admin-de-chaque-portail)
