# M6 — Configuration & paramétrage avancé

> **Statut** : lot 8 — soumis à validation
> **Module socle** — consommé par Tarification, Réservations, Facturation, Achats, Marketing dès leur premier écran

---

## Objectif

> Permettre à chaque établissement d'adapter le comportement de la plateforme **sans développement spécifique**, en portant sous forme de données nommées et réutilisables tout ce qui varie d'un hôtel à l'autre.

## Niveaux concernés

| Niveau | Ce que le module y fait |
|---|---|
| **Groupe** | **Publie** des modèles : politiques types, modèles de documents, chartes de marque, standards de service |
| **Établissement** | **Détient et applique** sa configuration : taxes, politiques, plages tarifaires, numérotation, modèles, workflows, seuils |
| Super Admin | Référentiels globaux uniquement — devises, langues, pays. Jamais la configuration métier d'un client ([I-SA5](../niveau-super-admin/README.md#4-interdits-explicites)) |

---

## Règles métier

### Les politiques — l'objet central du module

| # | Règle | Source |
|---|---|---|
| **M6-1** | Une politique est un **objet nommé, autonome et réutilisable**, pas une règle ressaisie à chaque tarif ou réservation | Specs V1 M6, confirmé |
| **M6-2** | Une politique peut être rattachée à **plusieurs tarifs** simultanément | Specs V1 M6, confirmé |
| **M6-3** | Sa modification se répercute sur tous les tarifs qui la référencent, **sauf choix explicite de non-rétroactivité au moment du changement** | Specs V1 M6, confirmé |
| **M6-4** | Un tarif ne peut être publié sans qu'une **politique d'annulation** et une **politique de garantie** lui soient explicitement rattachées | Specs V1 M6, confirmé — outillé le 17 août 2026 par [`ADR-0044`](../../decisions/0044-rate-plans-required-policies.md). Colonnes FK `cancellation_policy_id` + `guarantee_policy_id` NOT NULL sur `rate_plans` ; `PublishRatePlanAction` lève `RatePlanMissingPoliciesException` si l'une manque |
| **M6-5** | Une modification de configuration ne s'applique **jamais** rétroactivement aux réservations déjà confirmées, sauf décision explicite et tracée | Specs V1 M6, confirmé |

**Les treize politiques attendues** (Specs V1 M6, confirmé) :

| Politique | Ce qu'elle porte |
|---|---|
| Annulation | Délai d'annulation gratuite, pénalité, caractère remboursable |
| Garantie | Dépôt ou empreinte bancaire, délai de prise de garantie |
| No-show | Délai de requalification automatique, pénalité |
| Modification | Conditions de changement de dates, chambre ou catégorie, frais, délai minimal |
| **Transfert et suspension** | Conditions de transfert vers un autre établissement du groupe, durée maximale de suspension d'un séjour |
| **Overbooking** | Taux maximal autorisé par établissement et par période |
| Enfants et lits supplémentaires | Âge de gratuité, tarif enfant, nombre maximal de lits d'appoint |
| Animaux | Acceptation, supplément, catégories de chambres éligibles |
| Âge minimum | Pour réserver, ou pour occuper seul une chambre |
| **Groupe** | Effectif minimal déclenchant un allotement, conditions de paiement spécifiques |
| Caution et dommages | Montant standard, procédure de retenue |
| Early check-in / late check-out | Horaires standards, conditions et suppléments |
| **Remboursement** | Délai de traitement, moyens autorisés |

*Les quatre en gras existent depuis le 25 août 2026 (M6-É1) — créées, jamais seedées par défaut, pas encore consommées par M9/M30.*

### Fiscalité et devises

| # | Règle | Source |
|---|---|---|
| **M6-6** | Les taxes sont paramétrées **par établissement** : TVA par catégorie de prestation, taxe de séjour, taxes locales additionnelles, taux et exonérations | Specs V1 M6, confirmé |
| **M6-7** | Un établissement ne peut être mis en exploitation sans devise ni taxes définies | Specs V1 M1, confirmé |
| **M6-8** | La taxe de séjour se calcule par nuitée et par personne, avec gestion des exonérations selon l'âge et le statut de résidence | Specs V1 M30, confirmé |
| **M6-8bis** | Le **nombre de décimales est une propriété de la devise**, jamais une constante du système. Le franc CFA s'exprime en unités entières | Tranché — [D-027](../../00-vision/journal-decisions.md#d-027--premier-marché--le-cameroun) |
| **M6-8ter** | La **règle d'arrondi est un paramètre de la devise**. En franc CFA : arrondi au **multiple de 25** sur le total à payer, jamais au milieu d'un calcul, avec une **ligne d'arrondi explicite** pour que la somme des lignes reste réconciliable | Tranché — [D-032](../../00-vision/journal-decisions.md#d-032--arrondi-monétaire-au-multiple-de-25-en-franc-cfa) |
| **M6-8quater** | Les obligations fiscales et déclaratives du pays d'exploitation sont du **paramétrage**. Leur liste et la forme des documents réglementaires doivent être **vérifiées auprès d'un fiscaliste local** avant mise en production | Tranché — D-027 |

### Documents et numérotation

| # | Règle | Source |
|---|---|---|
| **M6-9** | La numérotation des documents est personnalisable : préfixe, format, remise à zéro annuelle ou continue | Specs V1 M6, confirmé |
| **M6-10** | La numérotation des documents comptables ne peut **jamais** comporter de trou ni de doublon, y compris après une modification de paramétrage | Specs V1 M6, confirmé |
| **M6-11** | Les modèles de documents — factures, contrats, fiches de police — et de communications — courriel, SMS — sont personnalisables **par établissement et par langue** | Specs V1 M6, confirmé |
| **M6-12** | Un modèle est prévisualisable avant publication | Specs V2 M6, confirmé |

### Plages tarifaires et charte

| # | Règle | Source |
|---|---|---|
| **M6-13** | Les plages tarifaires (saisons) sont définies ici et consommées par la Tarification | Specs V1 M6, confirmé |
| **M6-14** | La charte graphique du portail client et du moteur de réservation est paramétrable par établissement ou par marque | Specs V1 M6, confirmé |

### Workflows et seuils

| # | Règle | Source |
|---|---|---|
| **M6-15** | Un workflow de validation est configurable sans développement : processus concerné, conditions de déclenchement, étapes, approbateurs | Specs V1 M6, confirmé |
| **M6-16** | Un workflow s'applique aux **nouveaux** enregistrements concernés, pas aux enregistrements en cours | Specs V1 M6, confirmé |
| **M6-17** | Un seuil de validation managériale ne peut être supprimé que par le rôle d'administration le plus élevé du périmètre | Specs V1 M6, confirmé |
| **M6-18** | Toute modification de paramétrage sensible — taxe, numérotation, politique, seuil — est journalisée avec auteur et date | Specs V1 M6, confirmé |

### Adoption des modèles du groupe

| # | Règle | Source |
|---|---|---|
| **M6-19** | Le groupe **publie** un modèle ; l'établissement **l'adopte**. L'objet appliqué appartient à l'établissement | Tranché — [D-018](../../00-vision/journal-decisions.md#d-018--publication--adoption-avec-propagation-assistée) |
| **M6-20** | La modification d'un modèle groupe arrive sous forme de **proposition** de mise à jour, que l'établissement valide | Tranché — D-018 |
| **M6-21** | Un modèle rendu obligatoire par le groupe est adopté sans modification locale possible, mais l'objet appliqué reste celui de l'établissement | Tranché — GR-16 |

---

## Données manipulées

| Entité | Rôle |
|---|---|
| **Politique** | Objet nommé portant un jeu de règles, référencé par les tarifs et les réservations |
| **Taxe** | Taux et règles d'application, par catégorie de prestation |
| **Devise** | Devise de référence et devises acceptées |
| **Plage tarifaire** | Période de l'année servant de base aux grilles |
| **Séquence de document** | Compteur de numérotation, avec préfixe, format et règle de remise à zéro |
| **Modèle de document** | Gabarit de facture, contrat, fiche de police, par langue |
| **Modèle de communication** | Gabarit de courriel ou SMS, par langue |
| **Charte graphique** | Logo, couleurs, thème, par établissement ou marque |
| **Workflow** | Circuit de validation : processus, conditions, étapes, approbateurs |
| **Seuil de validation** | Limite déclenchant une validation managériale |
| **Modèle publié par le groupe** | Politique type, modèle ou standard mis à disposition des établissements |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M6 → M8 | Tarification | Politiques rattachées aux tarifs · plages tarifaires |
| M6 → M9 | Réservations | Politiques d'annulation, garantie, no-show, modification, transfert, overbooking, groupe |
| M6 → M14 | Check-in/out | Politiques de garantie, caution, early/late |
| M6 → M30 | Facturation | Taxes · numérotation · modèles de facture |
| M6 → M33 | Achats | Workflows de validation des demandes d'achat |
| M6 → M38 | Marketing | Limites d'avantage financier au-delà desquelles une validation est requise |
| M6 → M39 | Documents | Modèles servant à générer les documents |
| M6 → M41 | Notifications | Modèles de communication, canaux disponibles |
| M6 ↔ M4 | Sécurité | Les seuils sont paramétrés ici, appliqués par M4 |
| M6 ← Groupe | — | Modèles publiés, proposés à l'adoption |

---

## Comportement hors-ligne

**Lecture hors-ligne. Écriture strictement en ligne.**

**Pourquoi la lecture est indispensable** : une facture émise hors-ligne doit appliquer la bonne TVA et la bonne taxe de séjour ; un check-in hors-ligne doit appliquer la bonne politique de garantie ; une prolongation de séjour doit connaître la politique de late check-out. Sans la configuration en local, aucune opération de classe C n'est correcte.

**Pourquoi l'écriture est exclue** : modifier une taxe ou une politique est un acte de back-office, jamais une urgence de terrain. Deux terminaux modifiant la même politique hors-ligne produiraient un conflit sur une donnée dont dépendent des calculs financiers.

**Point de vigilance** : la configuration présente sur un terminal date de la dernière synchronisation. Au-delà de la fenêtre de 48 h, une facture émise hors-ligne peut appliquer un taux périmé. Le terminal doit signaler la péremption ([O4](../../02-architecture/offline-powersync.md#3-autonomie-dans-le-temps--2-jours)).

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Créer et modifier une politique | Administrateur d'établissement, directeur |
| Paramétrer taxes et devises | Administrateur d'établissement, directeur financier |
| Définir les plages tarifaires | Revenue manager, administrateur |
| Configurer la numérotation | Administrateur d'établissement — action sensible |
| Éditer les modèles de documents | Administrateur d'établissement |
| Éditer la charte graphique | Administrateur d'établissement, ou le groupe pour une marque |
| Définir un workflow ou un seuil | Directeur d'établissement |
| Supprimer un seuil | Rôle d'administration le plus élevé uniquement |
| Publier un modèle groupe | Responsable de groupe |

---

## Écarts avec le code actuel

C'est le module socle **le mieux couvert** du système. Les écarts sont ciblés.

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M6-É1** | **Quatre politiques sur treize manquent** : transfert et suspension, overbooking, groupe, remboursement. Elles conditionnent des règles de M9 (transfert inter-établissements, suspension de séjour, taux d'overbooking, seuil d'allotement) et de M30 (remboursement) | **Élevée** | ✅ **Construites (25 août 2026)**, sur demande explicite du porteur produit — même patron que les neuf politiques existantes (`TransferSuspensionPolicy`, `OverbookingPolicy`, `GroupBookingPolicy`, `RefundPolicy` : migration avec RLS posée dans le même lot — jamais après coup —, modèle `BelongsToTenant`, entrée `PolicyController::POLICY_TYPES`, type et libellé front). **Jamais seedées par défaut**, comme Animaux/Âge minimum/Caution : ce sont des objets nommés que l'établissement crée quand il en a besoin (M6-1), pas des politiques universelles. « Groupe » nommé `GroupBookingPolicy`/`group-booking` (réservation de groupe, un allotement) et jamais `GroupPolicy`/`group` — sans aucun rapport avec le niveau Groupe du SaaS, glossaire. Vérifié par exécution réelle : création d'une politique Overbooking via l'écran (201, indice JSON du formulaire correctement propre à chaque type — auparavant câblé en dur sur « annulation » quel que soit le type ouvert, corrigé pour les 13 types dans le même lot) ; cloisonnement inter-établissements prouvé aux deux niveaux (scope applicatif Eloquent et RLS Postgres pure en SQL brut, contournant Eloquent). **Non fait dans ce lot** : aucun domaine métier ne consulte encore ces quatre politiques (M9 pour transfert/suspension/overbooking/allotement, M30 pour remboursement) — la donnée est correctement modélisable et cloisonnée, pas encore consommée. Formulaire toujours un bucket JSON générique, pas de champs dédiés (même limite que les neuf autres, M6-É8) |
| **M6-É2** | Aucun mécanisme de **publication / adoption** de modèles groupe. La configuration est purement locale, sans lien avec un modèle publié | **Élevée** | Tranché — M6-19 à M6-21 |
| **M6-É3** | Les **seuils de validation** existent comme donnée mais ne sont reliés à aucun circuit d'approbation opérationnel | **Moyenne** | Tranché — M4-16 |
| **M6-É4** | La **charte graphique** n'est pas implémentée comme objet de configuration | **Moyenne** | Tranché — M6-14 |
| **M6-É5** | Le choix de rétroactivité au moment de modifier une politique (M6-3) n'est pas proposé : la modification s'applique sans arbitrage explicite | **Moyenne** | Tranché — M6-3, M6-5 |
| **M6-É6** | La garantie d'absence de trou et de doublon dans la numérotation n'est pas explicitement démontrée, notamment en cas d'émission hors-ligne | **Élevée** | À trancher — voir Q2 |
| **M6-É7** | `currencies.decimal_places` existait mais n'était consulté **nulle part** dans les calculs (seulement par `Currency::format()`, un formateur d'affichage) ; aucune colonne ne portait la règle d'arrondi (M6-8ter) ; la factory de test posait `decimal_places = 2` pour **toutes** les devises, y compris XAF | **Élevée** | ✅ **Fermé pour la facturation (Chantier 3, 21 août 2026)** — `rounding_increment` ajouté ; `Currency::roundTotal()`/`isValidHumanEnteredAmount()` implémentent M6-8ter. **Limite comblée le 25 août 2026, voir M6-É20** : `DefaultConfigurationSeeder` seede désormais une ligne `currencies` dérivée de `establishment.currency` à la création — le repli ISO en mémoire reste le filet de sécurité, plus le chemin normal |
| **M6-É8** | **L'écran Politiques n'a jamais fonctionné, pour aucun des 12 types réels.** Trois bogues cumulés, tous confirmés par lecture directe : (1) le client API interrogeait `GET /policies?type=…` alors que le backend exige `GET /policies/{type}` — un segment d'URL, jamais un paramètre de requête — donc 404 systématique, quel que soit le type ; (2) la liste `POLICY_TYPES` côté écran (deposit/no_show/child/extra_bed/smoking/pet/tax/service_fee/city_tax/vat) ne correspondait à aucun type réellement enregistré côté serveur (`cancellation, guarantee, no-show, modification, children, pets, age, early-late, damage-deposit, payment-method, language, public-holiday`) — seuls `cancellation`/`guarantee` coïncidaient ; (3) le formulaire envoyait les champs propres à chaque type dans un bucket `extras` jamais aplati avant l'envoi, alors que `PolicyController::store/update` valide des règles **plates** (ex. cancellation exige `free_cancellation_hours`/`penalty_type` en clé racine) — ces champs étaient donc silencieusement ignorés par la validation Laravel, qui élague les clés en trop sans erreur | **Critique** | ✅ **Fermé (Chantier 29, 24 août 2026)** — URL corrigée, liste des 12 types alignée sur le backend, `extras` aplati au niveau racine avant envoi côté `api-client`. Un DTO dédié par type (12 formulaires réellement adaptés) reste à faire — le bucket JSON générique fonctionne mais reste rugueux pour l'opérateur |
| **M6-É9** | **Aucun `PaymentMethodController` n'existe côté backend** — confirmé, aucune route enregistrée — alors que l'écran « Paiements » se présentait comme pleinement fonctionnel (un commentaire de code le signalait déjà, sans que l'écran soit corrigé). Le mécanisme réel et déjà fonctionnel est le sous-type `payment-method` du dispatch `PolicyController` (table `payment_methods`) | **Critique** | ✅ **Fermé (Chantier 29)** — l'écran et l'`api-client` sont raccordés sur `/policies/payment-method`. **Liaison M6↔M14/M30 signalée, non tranchée** : la table `payment_methods` ne porte aucune colonne classant un moyen configuré dans l'énumération fermée d'encaissement (CASH/CARD/…) qu'utilise le check-in (`payment-dialog.tsx`) pour enregistrer un paiement — celui-ci retombe donc systématiquement sur sa liste par défaut au lieu des moyens réellement configurés par l'établissement. Ajouter une colonne de classification, ou définir que `code` en tient lieu, est un arbitrage produit, pas une correction de raccordement |
| **M6-É10** | **Numérotation des documents : trois champs fictifs et une énumération de types erronée.** Le type `DocumentSequence` portait `suffix`/`next_value`/`is_active`, absents du modèle réel (colonnes réelles : `prefix`, `padding`, `reset_strategy`, `last_value`, `last_year`) — leur affichage produisait des chaînes techniques du type `undefinedpadStart(...)` visibles à l'écran, une violation directe de la règle d'interface. La liste de types de document (`invoice/receipt/quote/credit_note/proforma/reservation`) ne correspondait pas à l'énumération réellement acceptée (`invoice/credit_note/quote/contract/registration_card`) — créer une séquence « Reçu » ou « Proforma » échouait (422), et « Contrat »/« Fiche de police » (pourtant des documents cités en M6-11) étaient inatteignables. Enfin, la remise à zéro (`reset_strategy: yearly\|continuous`, M6-9) était **codée en dur à "yearly"**, sans aucun contrôle à l'écran — impossible de configurer une numérotation continue | **Élevée** | ✅ **Fermé (Chantier 29)** — type aligné sur le modèle réel, énumération de documents corrigée, sélecteur de remise à zéro ajouté à l'écran |
| **M6-É11** | `RoleThreshold.approval_required_above` était typé booléen côté écran (un `Switch`) alors que `CreateRoleThresholdInput.php`/`UpdateRoleThresholdInput.php` déclarent une chaîne (`#[Max(64)] ?string`) — un booléen JS envoyé à cette validation est silencieusement casté en `"1"`/`""` par PHP, sans jamais porter de valeur signifiante | **Moyenne** | ✅ **Type corrigé (Chantier 29)** — la sérialisation envoie désormais `"1"`/`null`. **Non tranché, signalé** : la sémantique réelle de ce champ reste ambiguë — simple indicateur oui/non stocké en chaîne, ou identifiant d'un rôle approbateur ? À arbitrer avant de considérer l'écran réellement fiable sur ce point |
| **M6-É12** | Les vraies règles de validation de `RoleThreshold`/`EmailTemplate`/`Workflow` n'avaient pas pu être comparées de façon fiable lors d'un premier passage d'audit (recherche par motif trop générique) — repris intégralement par lecture directe des classes `Input` (Chantier 29) : aucun écart supplémentaire trouvé sur EmailTemplate ; RoleThreshold a produit M6-É11 ; Workflow a produit M6-É13 | **Faible** | ✅ Fermé — audit complété |
| **M6-É13** | **Le moteur de workflow est vérifié fonctionnel en isolation, mais entièrement déconnecté du reste du produit — plus grave qu'un écran incomplet.** Preuve par exécution réelle (tinker, 24 août 2026) : la création d'une définition, l'évaluation de conditions (`gte`/etc.) et le moteur d'exécution (`ExecuteWorkflowAction` — idempotence, avancement d'étape en étape, `WorkflowExecution` en attente d'approbation) fonctionnent **correctement** quand on les pilote directement. Mais trois défauts cumulés rendaient le moteur inutilisable en pratique : (1) aucune route API pour créer une étape ; (2) `ExecuteWorkflowAction`/`EvaluateWorkflowAction` n'étaient appelées par aucun autre domaine — la liaison M6→M33 affichée en tête de fiche était fausse ; (3) `RoleThreshold` sans aucun lecteur | **Critique** | ✅ **Fermé (Chantier 30, 25 août 2026)**, arbitrage du porteur produit : catalogue **fermé** (pas de création d'étape ni de workflow exposée, jamais nécessaire) — trois workflows Achats seedés automatiquement à la création de l'établissement (`DefaultWorkflowSeeder`, sur `EstablishmentCreated`, même patron que `DefaultConfigurationSeeder`), réglables (seuil, rôle approbateur, actif/inactif) depuis un nouveau panneau dédié (`ApprovalWorkflowsTab`, remplace l'ancien `WorkflowsTab`), jamais créés/supprimés. Câblage réel : `CreatePurchaseRequestAction` déclenche le workflow correspondant au montant ; `ApprovePurchaseRequestAction`/`ApproveSupplierInvoiceAction` vérifient le rôle attendu par l'étape courante et n'approuvent la demande que lorsque le circuit est terminé. **Vérifié par exécution réelle** (tinker) : demande sous et au-dessus du seuil routées vers le bon circuit, rôle non habilité rejeté, circuit à deux étapes complété dans l'ordre. **Trois bogues supplémentaires du moteur découverts et corrigés en l'exerçant réellement pour la première fois** : `advanceFromStep()` appelait `$step->definition()` (méthode inexistante — la vraie relation s'appelle `workflowDefinition()`) et passait un paramètre nommé `currentStepId` à `WorkflowExecution::transitionTo()` qui n'accepte que `toStepId` — le moteur n'avait donc **jamais pu faire avancer un circuit au-delà de sa première étape**, y compris avant ce chantier. |
| **M6-É14** | **Les modèles SMS ont un backend complet (`SmsTemplateController`, CRUD entier, ajouté par un hotfix Sprint HF1ter) mais n'étaient exposés nulle part côté écran** — un commentaire affirmait « SMS retirés, aucune passerelle externe configurée », ce qui confond l'authoring d'un gabarit (aucune dépendance externe) avec l'envoi réel (qui, lui, en dépendrait) | **Moyenne** | ✅ **Fermé (Chantier 29)** — type, `api-client`, hooks et un nouvel onglet « SMS » ajoutés, calqués sur l'onglet Emails déjà fonctionnel |
| **M6-É15** | Le vocabulaire de `GuaranteePolicy.guarantee_type` (none/deposit_percent/deposit_fixed/card_imprint) et celui du type de garantie réellement pris sur une réservation (NONE/CARD/DEPOSIT/AGENCY, `TakeGuaranteeAction`) n'ont jamais été conçus ensemble — deux vocabulaires distincts pour le même concept | **Faible** | 🟨 **Mapping raisonnable posé (Chantier 30)**, voir M9-É24 — non tranché par le porteur produit. Un vocabulaire unifié reste à décider |
| **M6-É16** | **Aucune écriture n'a jamais fonctionné sur le module Configuration pour un utilisateur réel.** Trouvé par vérification navigateur réelle (Chantier 30, pas seulement tinker) : `Gate::authorize('updateWorkflow', …)` — et les sept habilitations équivalentes (`updateTax`, `updateCurrency`, `updateRatePeriod`, `updateDocumentTemplate`, `updateEmailTemplate`, `updateSmsTemplate`, `updateRoleThreshold`) — renvoyait 403 quel que soit le rôle de l'appelant. Deux causes cumulées : (1) **aucune classe de policy n'était enregistrée** pour les 8 modèles couverts par `ConfigurationPolicy` — celle-ci ne suit pas la convention d'auto-découverte de Laravel (`Models\X` → `Policies\XPolicy`, une classe par modèle), utilisée nulle part ailleurs par ce module partagé ; (2) même corrigé, `ConfigurationPolicy::isManager()` testait des slugs de rôle **inexistants** (`admin`/`manager`) au lieu des rôles réels (`administrator`/`director`) | **Critique** | ✅ **Fermé (Chantier 30, 25 août 2026)** — `Gate::policy()` enregistré explicitement pour les 8 modèles dans `DomainServiceProvider::boot()` ; `isManager()` corrigé pour tester `administrator`/`director`, aligné sur la fiche elle-même (tableau « Rôles et permissions »). **Vérifié par exécution navigateur réelle** : seuil, rôle approbateur et statut actif/inactif enregistrés avec succès (200, toast de confirmation), persistants après rechargement. C'est le module socle le mieux couvert du système en apparence — cette panne d'écriture totale, invisible en lecture seule, montre que « l'écran affiche les bonnes données » ne prouve rien sur « l'écran peut les modifier » |
| **M6-É17** | `DefaultWorkflowSeeder` (Chantier 30) utilisait `WorkflowDefinition::query()->updateOrCreate(...)` — filtré par le scope tenant ambiant (`BelongsToTenant`), toujours vide en l'absence de `TenancyContext` (le cas normal depuis un listener en file d'attente ou une commande console). Le premier seeding réussissait par accident (rien à trouver, donc insertion), mais tout réappel — retry, rattrapage — échouait sur une violation de contrainte d'unicité au lieu de mettre à jour | **Élevée** | ✅ **Fermé (Chantier 30)** — `WorkflowDefinition::withoutTenancy()->updateOrCreate(...)`. **Même défaut confirmé dans `DefaultConfigurationSeeder`, fermé le même jour — voir M6-É20** |
| **M6-É18** | **Cinq des six établissements réels de la base de démonstration n'avaient reçu aucun workflow par défaut** — `SeedDefaultWorkflowsOnEstablishmentCreated` n'écoute que l'événement `EstablishmentCreated`, jamais rétroactif pour un établissement déjà présent avant l'ajout du listener. Trouvé par vérification navigateur réelle sur le compte de démonstration `owner@hotel-erp.local` : l'onglet Approbations, pourtant fonctionnel, affichait une liste vide | **Élevée** | ✅ **Rattrapé (Chantier 30)** — nouvelle commande `workflows:backfill-defaults` (idempotente grâce à M6-É17), exécutée une fois pour les 6 établissements existants. Reste disponible pour tout établissement futur restauré depuis une sauvegarde antérieure à ce chantier |
| **M6-É19** | Le référentiel des rôles porte des **doublons** : un même rôle existe sous deux slugs distincts avec le même nom affiché — vraisemblablement un slug anglais et un slug français jamais unifiés. Confirmé précisément en base côté établissement (25 août 2026, requête directe sur `scope='establishment'`, 25 lignes pour 21 noms distincts) : `head_receptionist`/`chef_de_reception` → « Chef de réception », `finance_director`/`directeur_financier` → « Directeur financier », `pos_lead`/`responsable_point_de_vente` → « Responsable de point de vente », `quality_manager`/`responsable_qualite` → « Responsable qualité ». Même famille de doublon côté groupe (`group_controller`/`controleur_gestion_groupe`, etc.), non revérifiée aussi précisément. Effet visible : les sélecteurs de rôle approbateur (Approbations, Seuils) affichaient chaque rôle concerné deux fois | **Moyenne** | ✅ **Fermé (25 août 2026)** — clarification du porteur produit : les sélecteurs ne mélangeaient pas les portails (vérifié, `scope='establishment'` uniquement côté Approbations/Seuils), le doublon venait bien du référentiel lui-même. Vérifié avant suppression : les **8** lignes des 4 paires établissement sont toutes `is_custom=false, owner_establishment_id=NULL` (aucun fork, aucun mécanisme légitime en jeu), **zéro utilisateur assigné** à aucune des 8, et chaque slug français porte un jeu de permissions **sous-ensemble strict ou identique** au slug anglais correspondant (aucune perte). Les 4 slugs français establishment (`chef_de_reception`, `directeur_financier`, `responsable_point_de_vente`, `responsable_qualite`) et leurs 4 équivalents groupe (`controleur_gestion_groupe`, `revenue_manager_groupe`, `responsable_rh_groupe`, `lecteur_consolide`) ont été supprimés — les slugs anglais restent, alignés sur la convention des 17 autres rôles du catalogue (`director`, `receptionist`, `night_auditor`, etc., tous anglais). Le dédoublonnage d'affichage posé plus tôt dans la journée reste en place, désormais redondant avec la donnée propre — filet de sécurité sans coût |
| **M6-É20** *(critique)* | **`DefaultConfigurationSeeder` n'avait jamais tourné avec succès, pour aucun établissement, jamais.** Confirmé en base pour les 6 établissements réels de la démonstration : zéro devise, zéro taxe, zéro politique (annulation/no-show/early-late), zéro saison, zéro langue, zéro moyen de paiement. Deux causes cumulées : (1) même défaut d'idempotence sous scope tenant que `DefaultWorkflowSeeder` (M6-É17) ; (2) **`CancellationPolicy`/`NoShowPolicy`/`EarlyLatePolicy` posaient `'status' => 'active'` alors que leur colonne réelle est `is_active` (booléen)** — `MassAssignmentException` systématique, dès le tout premier appel, jamais seulement un défaut de réappel. L'onglet Devises n'était pas vide par choix : `Currency::resolveFor()` masque l'absence par un repli ISO en mémoire (voir M6-É7), mais rien n'était configurable ; l'onglet Taxes n'a **aucun repli** (`TaxResolver::resolveFor()` ne fait que relire un `tax_id` déjà posé) — **aucune TVA ni taxe de séjour n'a donc jamais été appliquée à une facture, silencieusement, sur ces 6 établissements** | **Critique** | ✅ **Fermé (25 août 2026)**, signalé par un test utilisateur réel. Colonnes corrigées, idempotence corrigée (`withoutTenancy()`), commande `configuration:backfill-defaults` exécutée pour les 6 établissements. **Arbitrages du porteur produit** : (1) l'ancien seed de taxes (TVA 20 %, taxe de séjour « Paris », codées en dur — un taux européen fictif) a d'abord été retiré (conforme à M6-8quater), puis **réintroduit le même jour sur demande explicite** — l'onglet vide bloquait la mise en route plus qu'il ne protégeait ; TVA et taxe de séjour reçoivent désormais une **valeur de départ connue et modifiable** (TVA 19,25 % — taux camerounais en vigueur, public, pas inventé ; taxe de séjour 2 %, valeur de départ raisonnable faute de source unique par commune), sans jamais prétendre à une validation fiscale — la conformité exacte reste la responsabilité de l'établissement. La TVA doit encore être rattachée à chaque article/service par l'opérateur pour s'appliquer (`TaxResolver::resolveFor()` reste un pur FK) ; la taxe de séjour, elle, s'applique automatiquement à chaque nuitée dès qu'elle est active (`PostNightlyRoomChargeAction::resolveActiveTouristTax()`, résolution par type+statut, déjà câblée — non touchée aujourd'hui) ; (2) trois politiques jusque-là hors périmètre du seeder — Garantie, Modification, Enfants (câblées côté consommation au Chantier 30, jamais exercées faute de données) — ont reçu des **valeurs de départ permissives** (aucune garantie exigée, modification libre, enfants sous 5 ans gratuits), explicitement ajustables. Animaux/Âge minimum/Caution restent hors périmètre (aucun consommateur câblé). La devise seedée dérive désormais de `establishment.currency` (jamais EUR/USD codés en dur). Au passage : un tarif publié (« BAR ») avait `cancellation_policy_id`/`guarantee_policy_id` NULL en base malgré `status=active` sur 4 des 6 établissements — violation directe de M6-4/ADR-0044, preuve d'une insertion de démonstration contournant `PublishRatePlanAction` ; corrigé en rattachant aux politiques nouvellement seedées |
| **M6-É21** | `PolicyController`/`DocumentSequenceController` (12 types de politique + Paiements + Numérotation) vérifient une permission RBAC granulaire (`configuration.view`) **sans jamais accorder le passe-droit administrateur/directeur** que porte `ConfigurationPolicy::isManager()` — un troisième mécanisme d'autorisation pour le même module, même défaut que M6-É16, découvert séparément | **Critique** | ✅ **Fermé (25 août 2026)** — même passe-droit ajouté aux deux contrôleurs, cohérent avec `ConfigurationPolicy` |
| **M6-É22** | `PolicyController::index()` appliquait `orderBy('code')` sans distinction à tous les types de politique — `public_holidays` n'a pas de colonne `code` (colonnes réelles : `date`, `name`, `country_code`, `is_recurring`, `surcharge_percent`), 500 systématique sur l'onglet Jour férié | **Moyenne** | ✅ **Fermé (25 août 2026)** — tri par `date` pour ce type, `code` pour les 11 autres |

**Ce qui est conforme** : neuf politiques sur treize (accessibles depuis Chantier 29, plus mal exposées jusque-là) · taxes avec résolution centralisée · devises · plages tarifaires · séquences de documents avec remise à zéro (réellement configurable depuis Chantier 29) · modèles de documents et courriels · seuils par rôle (type corrigé) · méthodes de paiement (raccordées depuis Chantier 29) · jours fériés · langues supportées · **workflows d'achats, désormais réellement modifiables en écriture (Chantier 30)**.

**Bug runtime résolu (signalé par un test utilisateur réel, 25 août 2026)** : `ConfigurationPage` ne pouvait jamais afficher un autre onglet que celui ouvert au chargement — un clic sur « Devises », « Approbations », etc. n'avait visuellement aucun effet, quel que soit l'onglet ciblé. Cause : l'effet qui aligne l'onglet affiché sur le paramètre d'URL `?tab=` dépendait à la fois de l'URL et de l'état local `tab` — chaque clic changeait `tab`, ce qui redéclenchait l'effet, qui remettait aussitôt `tab` à la valeur de l'URL (jamais modifiée par un simple clic), annulant le changement avant qu'il soit visible. Corrigé en ne faisant dépendre l'effet que de l'URL. Vérifié par exécution navigateur réelle sur trois onglets distincts.

---

## Zones ouvertes

**Q1 — Jusqu'où va le pouvoir d'imposition du groupe ?** M6-21 permet au groupe de rendre un modèle obligatoire. *Ma position : l'imposition doit rester limitée à l'identité de marque et aux standards de service, et ne jamais toucher aux conditions commerciales d'un séjour — sinon l'autonomie d'exploitation devient une fiction.* À confirmer.

**Q2 — Comment garantir la numérotation sans trou en mode hors-ligne ?** M6-10 est absolue, mais un ticket ou une facture émis hors-ligne ne peut pas connaître le prochain numéro global. Deux options : réserver d'avance des plages de numéros par terminal, ou émettre un numéro provisoire régularisé à la synchronisation. La première préserve l'absence de trou au prix de plages inutilisées ; la seconde produit un document dont le numéro change après remise au client. *Ma recommandation : réservation de plages par terminal.* À trancher avec M19 et M30.

**Q3 — Une politique peut-elle être versionnée ?** M6-5 interdit la rétroactivité sur les réservations confirmées. Cela suppose que l'on sache quelle **version** de la politique s'appliquait à chaque réservation. Versionner explicitement, ou figer une copie des conditions dans la réservation ? *Ma recommandation : figer les conditions dans la réservation — c'est ce qui rend la réponse indépendante de l'évolution ultérieure de la politique.*

**Q4 — Comment classer un moyen de paiement configuré dans l'énumération fermée d'encaissement ?** (M6-É9, Chantier 29) Le check-in (M14/M30) enregistre un paiement sous une des ~8 catégories fermées (CASH/CARD/BANK_TRANSFER/…), pour la comptabilité. La table `payment_methods` (M6) ne porte aujourd'hui aucune colonne reliant un moyen nommé par l'établissement (ex. « Mobile Money MTN ») à l'une de ces catégories — le check-in retombe donc sur sa liste par défaut, jamais sur les moyens réellement configurés. Deux options : ajouter une colonne `classification` (fermée, une des ~8 valeurs) sur `payment_methods` ; ou définir que `code` en tient lieu directement (imposant alors un vocabulaire de code contraint). *Ma recommandation : colonne dédiée — `code` doit rester un identifiant libre lisible par l'opérateur (ex. « MOBILE_MONEY_MTN »), pas contraint à l'énumération comptable.* À trancher avec M14 et M30.

**Q5 — Que porte réellement `RoleThreshold.approval_required_above` ?** *Tranché — 25 août 2026 : identifiant du rôle habilité à approuver au-dessus du seuil* (une escalade, distincte de `role_code` — le rôle auquel le seuil s'applique). Écran refait en conséquence (`role-thresholds-tab.tsx`) : le `Switch` oui/non est remplacé par un sélecteur de rôle établissement, vide = aucune escalade. Vérifié par exécution navigateur réelle : seuil créé avec `approval_required_above: "director"`, affiché « Au-dessus du seuil : Directeur d'établissement ». **Non fait dans ce lot** : aucun circuit d'approbation n'exploite encore cette valeur pour bloquer réellement une action au-dessus du seuil — la donnée est désormais correctement saisissable et lisible, pas encore consommée (voir M6-É3, distinct du mécanisme de workflows fermé du Chantier 30 pour les Achats).

**Q6 — Quels événements de M33 (Achats) doivent déclencher un workflow, et avec quel contexte ?** *Tranché — Chantier 30, 25 août 2026.* À la soumission (`purchase_request.submitted`), avec le montant total estimé comme contexte — le workflow route l'approbation (chef de service seul, ou chef de service puis direction selon le seuil). Pour la facture fournisseur, à la première tentative d'approbation d'une facture DISPUTED (`supplier_invoice.disputed`) — pas au moment du constat de l'écart lui-même, `ThreeWayMatchAction` levant une exception après avoir écrit le statut dans la même transaction, ce qui annule tout ce qui y a été fait (défaut préexistant signalé, hors périmètre de ce chantier).
