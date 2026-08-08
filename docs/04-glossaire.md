# Glossaire

> **Statut** : socle validé — lot 1
> **Autorité** : ce glossaire fait foi, en application du [principe P13](00-vision/principes-directeurs.md#p13--le-vocabulaire-est-figé).
> **Sources** : `specs/01-fonctionnel-volume-1.md` §4 · `specs/03-technique-volume-3.md` §17 · arbitrages du [journal des décisions](00-vision/journal-decisions.md)

---

## Comment utiliser ce glossaire

Un concept porte **un seul nom**, dans la documentation, dans les échanges et dans le code. Un terme absent de ce glossaire ne doit pas être introduit sans y être ajouté.

Les termes marqués **⚠️** sont ceux sur lesquels le produit a historiquement dérivé : plusieurs mots désignaient la même chose, ou un même mot désignait plusieurs choses. La section [Termes à ne plus employer](#10--termes-à-ne-plus-employer) donne les correspondances.

---

## 1 — Structure de la plateforme

| Terme | Définition |
|---|---|
| **Plateforme** | L'ensemble du produit SaaS, exploité par l'éditeur et partagé par tous ses clients. Une seule version, une seule base de code. |
| **Éditeur** | L'entreprise qui construit et exploite la plateforme. Opère au niveau Super Admin. Synonyme accepté : *éditeur SaaS*. |
| **Super Admin** ⚠️ | Le **niveau 1** d'autorité : celui de l'éditeur. Gère les groupes clients, les souscriptions, les plans, la configuration plateforme et la vision business globale. N'accède aux données d'exploitation que dans le cadre d'un [accès support](#accès-support). |
| **Groupe** ⚠️ | Le **niveau 2** d'autorité : le niveau de regroupement au-dessus des établissements. Fédère un ou plusieurs établissements, porte la souscription, consolide et compare. **Ne possède aucune donnée d'exploitation hôtelière.** Un client mono-établissement est un groupe avec un seul établissement. |
| **Établissement** ⚠️ | Le **niveau 3** d'autorité et **l'unité d'isolation des données** : un hébergement physiquement et commercialement identifié (hôtel, résidence, auberge, resort, motel, appart-hôtel). C'est le propriétaire de toute donnée d'exploitation. |
| **Tenant** | Synonyme strict d'**établissement**, employé uniquement dans les contextes d'architecture (isolation, cloisonnement). Ne désigne **jamais** le groupe ni le client commercial. |
| **Marque** | Identité commerciale regroupant des établissements au sein d'un groupe (charte graphique, standards de service). **Attribut de regroupement, pas un niveau d'autorité** : ni portail, ni rôles, ni données propres (voir [D-006](00-vision/journal-decisions.md#d-006--trois-niveaux-dautorité--la-marque-est-un-attribut-du-groupe)). |
| **Département** | Regroupement interne d'utilisateurs au sein d'un établissement (réception, housekeeping, F&B, comptabilité, technique). Objet interne à l'établissement, pas un niveau d'autorité. |
| **Terminal** | Appareil physique identifié individuellement et rattaché à un établissement (tablette, poste de caisse, borne, mobile terrain). Porteur de droits de synchronisation propres, révocable. Permet de tracer l'origine d'une action, y compris hors-ligne. |
| **Portail** | L'interface dédiée à un niveau d'autorité. Trois portails : Super Admin, Groupe, Établissement. Un portail n'affiche jamais les objets d'un autre niveau. |
| **Consolidation** | Lecture transverse, au niveau groupe, de données appartenant à ses établissements. Une consolidation ne crée jamais de donnée : elle agrège des valeurs dont chacune reste attribuable à son établissement d'origine. |
| **Annuaire de correspondance** | Mécanisme, tenu au niveau groupe, qui établit que plusieurs fiches client d'établissements différents désignent la même personne physique. Ne contient pas les données client elles-mêmes (voir [D-009](00-vision/journal-decisions.md#d-009--guest-360--la-fiche-client-appartient-à-létablissement-le-groupe-tient-un-annuaire-de-correspondance)). |
| **Accès support** | Accès temporaire, motivé, tracé et visible du client, permettant à l'éditeur de consulter les données d'exploitation d'un établissement dans le cadre d'une demande de support. Seule exception au cloisonnement du portail Super Admin (voir [D-008](00-vision/journal-decisions.md#d-008--laccès-de-léditeur-aux-données-dexploitation-est-limité-au-support-tracé)). |

---

## 2 — Acteurs et rôles

| Terme | Définition |
|---|---|
| **Rôle** | Ensemble nommé et réutilisable de permissions, attribué à un utilisateur **sur un périmètre déterminé** (groupe ou établissement). Un rôle ne vaut jamais en dehors du périmètre où il a été accordé. |
| **Permission** | Droit unitaire d'effectuer une action précise. Les permissions se regroupent en rôles ; elles ne se cumulent jamais par héritage entre niveaux ([P4](00-vision/principes-directeurs.md#p4--un-droit-à-un-niveau-nen-accorde-jamais-un-autre)). |
| **Rattachement** | Lien explicite entre un utilisateur et un périmètre (un groupe ou un établissement), assorti d'un rôle. C'est le rattachement qui fonde l'accès, jamais la position dans la hiérarchie. |
| **RBAC** | *Role-Based Access Control* — gestion des accès fondée sur des rôles plutôt que sur des droits individuels. |
| **Responsable de groupe** | Utilisateur rattaché à un groupe. Pilote la consolidation, la souscription et la création d'établissements dans son quota. N'a **aucun** droit d'exploitation dans un établissement du seul fait de ce rôle. |
| **Directeur d'établissement** | Utilisateur rattaché à un établissement avec les droits de direction. Attribué via l'administration du niveau groupe. |
| **Utilisateur d'exploitation** | Réceptionniste, gouvernante, femme/valet de chambre, serveur, barman, agent de maintenance, caissier, comptable, revenue manager, commercial. Rattaché à un établissement, souvent à un département. |
| **Vendor staff** ⚠️ | Terme présent dans le code (rôle à périmètre multi-tenants contractuel), absent des specs et du modèle cible. **Statut non tranché** — à arbitrer au lot Super Admin. Ne pas employer avant décision. |

---

## 3 — Hébergement et commercialisation

| Terme | Définition |
|---|---|
| **PMS** | *Property Management System* — système central de gestion hôtelière : réservations, chambres, facturation. Le cœur de ce produit. |
| **Chambre** | Unité d'hébergement physique, identifiée par un numéro, rattachée à une catégorie et à une position dans la structure physique de l'établissement. |
| **Catégorie de chambre** | Regroupement commercial de chambres partageant description, équipements type, capacité et tarif de base (Standard, Deluxe, Suite...). Une chambre appartient à une seule catégorie à un instant donné. |
| **Structure physique** | Découpage d'un établissement en bâtiments, ailes et étages, déclaré avant la création des chambres. |
| **Room rack** | Vue synoptique de l'état d'occupation des chambres, utilisée par la réception pour affecter une chambre à une réservation. |
| **Room list** | Liste consolidée et imprimable de l'état de toutes les chambres à un instant T (numéro, statut, client, VIP, remarques), utilisée en briefing d'équipe. |
| **Réservation** | Engagement de mise à disposition d'un hébergement sur une période donnée, quel que soit le canal d'origine. |
| **Allotement** | Quota de chambres réservé à l'avance pour une agence, un groupe ou un tour-opérateur, assorti d'une date de libération. |
| **Release date** | Date au-delà de laquelle les chambres d'un allotement non confirmées redeviennent disponibles à la vente, sans intervention manuelle. |
| **Overbooking** | Vente volontaire de plus de chambres que la capacité réelle, pour compenser annulations et no-show. Encadré par une politique d'établissement. |
| **No-show** | Client ayant réservé mais ne s'étant pas présenté, sans annulation préalable. |
| **Walk-in** | Client se présentant sans réservation préalable. |
| **Politique** ⚠️ | Objet **nommé et réutilisable** portant un jeu de règles (annulation, garantie, no-show, modification, transfert et suspension, overbooking, enfants et lits supplémentaires, animaux, âge minimum, groupe, caution, early check-in / late check-out, remboursement). Une politique se rattache à un ou plusieurs tarifs. **Ce n'est jamais une règle ressaisie au cas par cas.** |
| **Plage tarifaire** | Période de l'année (saison) servant de base à la construction des grilles tarifaires. Synonyme : *plage de nuits*. |
| **Tarif** | Prix de vente construit pour une catégorie, une période et un canal. Ne peut être publié sans politique d'annulation et politique de garantie rattachées. |
| **ADR** ⚠️ | *Average Daily Rate* — prix moyen journalier d'une chambre vendue. **Ne pas confondre avec ADR = Architecture Decision Record** ; en contexte technique, écrire *ADR-00NN*. |
| **RevPAR** | *Revenue Per Available Room* — revenu par chambre disponible (taux d'occupation × ADR). |
| **GOPPAR** | *Gross Operating Profit Per Available Room* — profit d'exploitation brut par chambre disponible. |
| **Yield management** | Ajustement dynamique des prix selon la demande, la saisonnalité et le taux d'occupation prévisionnel. |
| **Rate shopping** | Veille automatisée des prix pratiqués par les établissements concurrents. |
| **OTA** | *Online Travel Agency* — agence de voyage en ligne (Booking.com, Expedia, Agoda...). |
| **Channel manager** | Outil synchronisant en temps réel tarifs et disponibilités entre le PMS et les canaux de vente. |
| **IDS** | *Internet Distribution System* — ensemble des canaux de vente numériques d'un établissement : site direct, OTA, réseaux sociaux, moteurs de recherche. |
| **Booking engine** | Moteur de réservation directe, permettant au client final de réserver sans intermédiaire. |
| **Parité tarifaire** | Cohérence du prix affiché entre tous les canaux de distribution. |
| **GDS** | *Global Distribution System* (Amadeus, Sabre, Galileo, Travelport). **Hors périmètre V1.** |
| **MICE** | *Meetings, Incentives, Conferences, Exhibitions* — tourisme d'affaires et événementiel. |

---

## 4 — Opérations

| Terme | Définition |
|---|---|
| **Check-in** | Arrivée du client : vérification d'identité, fiche de police, prise de garantie, remise des accès. |
| **Check-out** | Départ du client : contrôle des consommations, édition et règlement de la facture, libération de la garantie résiduelle. |
| **Fiche de police** | Document réglementaire généré à l'arrivée, dont la conservation obéit à la réglementation locale. |
| **Main courante** | Journal chronologique de tous les événements et changements d'état d'un séjour ou d'un shift. **En lecture seule une fois l'entrée consignée** : toute correction se fait par ajout, jamais par modification. |
| **Housekeeping** | Gouvernance : organisation du nettoyage et du contrôle qualité des chambres. Terme retenu de préférence à « ménage » ou « étages ». |
| **Recouche** | Chambre occupée par un client qui reste une nuit supplémentaire, nettoyée sans départ. |
| **Inspection** | Contrôle qualité d'une chambre nettoyée par la gouvernante, avant remise en stock vendable. |
| **Maintenance préventive** | Intervention planifiée périodique, indépendante de toute panne signalée. |
| **Maintenance curative** | Intervention déclenchée par une panne signalée. |
| **Minibar** | Inventaire de produits en chambre, dont la consommation constatée s'impute automatiquement sur le folio. |
| **Point de vente** | Comptoir ou service générant des ventes : restaurant, bar, room service, spa. Abrégé **POS** (*Point Of Sale*) dans les contextes techniques. |
| **Multivente** | Capacité à gérer simultanément plusieurs ventes ouvertes en parallèle sur un même point de vente (plusieurs tables, comptoirs ou tickets), chacune indépendante jusqu'à son encaissement. |

---

## 5 — Client et fidélisation

| Terme | Définition |
|---|---|
| **Client** ⚠️ | La personne physique hébergée ou consommatrice. **Ne désigne jamais le client commercial du SaaS** (qui est un *groupe*). En cas d'ambiguïté possible, écrire *client hébergé*. |
| **Fiche client** | Enregistrement rassemblant identité, historique, préférences et statuts d'un client, **possédé par un établissement**. |
| **Guest 360°** | Vue unifiée d'un client, **construite à la demande** par lecture transverse des fiches d'établissements appariées via l'annuaire de correspondance groupe. N'est jamais un enregistrement stocké au niveau groupe. |
| **CDP** | *Customer Data Platform* — couche qui unifie données comportementales et transactionnelles d'un client pour en tirer segments et recommandations. |
| **Segment** | Regroupement dynamique de clients selon des critères combinés (comportement, valeur, fidélité). |
| **Scoring de propension** | Estimation de la probabilité qu'un client revienne ou dépense davantage. **Aide à la décision** : n'engage jamais automatiquement une dépense. |
| **Liste noire** | Statut bloquant positionné sur une fiche client, avec motif obligatoire, date et auteur. Déclenche une alerte à la réservation et au check-in. |
| **Dédoublonnage** | Rapprochement et fusion de fiches client désignant la même personne physique. |
| **Préférence client** | Élément mémorisé (literie, température, étage, vue, allergie, langue, date importante) restitué automatiquement à la réception dès l'identification du client. |
| **NPS** | *Net Promoter Score* — indicateur de satisfaction et de recommandation. |
| **Geste commercial** | Compensation accordée à un client (remise, nuit offerte, surclassement), encadrée par des seuils de validation. |

---

## 6 — Finance

| Terme | Définition |
|---|---|
| **Folio** | Compte client ouvert à l'arrivée, sur lequel s'imputent toutes les consommations du séjour. Un folio par séjour ; un séjour peut porter plusieurs folios (ventilation). |
| **Facture** | Document comptable émis à la clôture, consolidé ou ventilé par service. La somme des factures ventilées est toujours strictement égale au total du folio. |
| **Avoir** | Document corrigeant une facture émise. Référence toujours la facture d'origine. **Une facture ne se supprime jamais.** |
| **City ledger** | Compte débiteur permettant de facturer une entreprise ou une agence à terme (paiement différé), assorti d'une limite de crédit. |
| **Créance** | Solde resté impayé après le départ du client, suivi jusqu'au recouvrement ou à la passation en perte. |
| **Taxe de séjour** | Taxe calculée par nuitée et par personne, avec gestion des exonérations. Ne peut être omise. |
| **Empreinte bancaire** | Pré-autorisation sur moyen de paiement, prise en garantie et libérée après contrôle des consommations. |
| **Caution** | Montant retenu ou bloqué en garantie de dommages éventuels. |
| **Fond de caisse** | Montant déclaré à l'ouverture d'une caisse, servant de base au contrôle de fin de service. |
| **Écart de caisse** | Différence entre le comptage physique et le solde théorique du système. Au-delà d'un seuil paramétré, justification et validation managériale obligatoires. |
| **Contrôle des trois voies** | Rapprochement obligatoire entre bon de commande, réception de marchandise et facture fournisseur avant tout règlement. |
| **Valorisation de stock** | Évaluation financière du stock détenu. |

---

## 7 — SaaS et souscription

| Terme | Définition |
|---|---|
| **Plan** | Offre commerciale de l'éditeur (Starter, Pro, Enterprise...), définissant les modules activés et les quotas inclus. Synonyme accepté : *forfait*. |
| **Souscription** | Engagement d'un **groupe** sur un plan : date de début, cycle de renouvellement, statut (essai, actif, suspendu, résilié). Porte le quota d'établissements. |
| **Quota** | Volume inclus dans un plan : nombre d'établissements, volume de notifications, volume de stockage. Réinitialisé au début de chaque période de facturation, sauf accord de report. |
| **Période de grâce** | Délai pendant lequel un groupe dont la souscription est suspendue conserve l'intégralité de ses données sans pouvoir poursuivre l'exploitation. |
| **Facturation SaaS** | Facturation récurrente de l'abonnement à la plateforme, par l'éditeur au groupe. **Distincte de la facturation hôtelière** au client hébergé. |
| **Validation de création** | Étape obligatoire par laquelle le Super Admin approuve un établissement créé par un responsable de groupe, avant qu'il ne devienne exploitable. |

---

## 8 — Technique et hors-ligne

| Terme | Définition |
|---|---|
| **Offline-first** | Principe selon lequel une fonctionnalité reste pleinement utilisable sans connexion, la synchronisation se faisant au retour du réseau. Pour les modules concernés, c'est le mode **nominal**, pas un mode dégradé. |
| **Synchronisation** | Mécanisme de propagation des données entre le serveur et la base locale d'un terminal, dans les deux sens. |
| **Sync rules** | Règles définissant quelles données sont synchronisées vers quel terminal, selon son établissement et son identité. |
| **Bucket** | Ensemble de lignes regroupées et distribuées ensemble aux terminaux concernés par une règle de synchronisation. |
| **Résolution de conflit** | Stratégie appliquée lorsque deux terminaux ont modifié la même donnée hors-ligne. **Arbitrée par domaine**, jamais uniforme (voir [`02-architecture/offline-powersync.md`](02-architecture/offline-powersync.md)). |
| **Idempotence** | Propriété garantissant qu'une opération répétée produit le même état final qu'une exécution unique. Obligatoire sur toute écriture hors-ligne et sur toute opération financière. |
| **Append-only** | Mode d'écriture où les données ne sont jamais modifiées ni supprimées, uniquement ajoutées. Employé pour le journal d'audit, la main courante et les événements de consommation de stock. |
| **Journal d'audit** | Registre append-only de toutes les actions sensibles, capturant auteur, terminal d'origine, action et horodatage — y compris pour les actions réalisées hors-ligne puis synchronisées. |
| **Suppression logique** | Marquage d'un enregistrement comme supprimé sans effacement physique. Règle par défaut sur les données client et financières. |
| **Anonymisation** | Neutralisation des champs identifiants d'une fiche client au titre du droit à l'oubli, en conservant les agrégats financiers non identifiants. Seule forme d'effacement autorisée. |
| **Événement métier** | Fait significatif émis par un module et consommable par d'autres (réservation créée, check-in effectué, seuil de stock atteint). Langage commun des automatisations et des notifications. |
| **API** | Interface de programmation exposant une capacité métier, construite avant son interface graphique ([P10](00-vision/principes-directeurs.md#p10--lapi-avant-lécran)). |
| **RGPD** | Règlement Général sur la Protection des Données — cadre légal de protection des données personnelles : consentement, droit d'accès, droit à l'oubli, durée de conservation. |
| **ADR (technique)** | *Architecture Decision Record* — document court traçant une décision d'architecture : contexte, options, décision, conséquences. Voir [`docs/decisions/`](decisions/). |

---

## 9 — Correspondance code ↔ documentation

Le code emploie un vocabulaire anglais qui ne correspond pas toujours au vocabulaire métier français. Cette table établit l'équivalence. **Elle ne demande pas de renommer le code** : elle évite qu'un terme du code soit pris pour un concept métier distinct.

| Terme du code | Concept documentaire | Remarque |
|---|---|---|
| `establishment` | Établissement | Le tenant |
| `group` | Groupe | Ne porte pas de donnée d'exploitation |
| `brand` | Marque | Attribut de regroupement, pas un niveau |
| `department` | Département | Objet interne à l'établissement |
| `terminal` | Terminal | — |
| `guest` | Client (hébergé) | Jamais le client commercial du SaaS |
| `folio` | Folio | — |
| `room` / `room_category` | Chambre / Catégorie de chambre | — |
| `rate_plan` / `rate_period` | Tarif / Plage tarifaire | — |
| `policy` | Politique | Objet nommé réutilisable, pas une règle ad hoc |
| `pos` | Point de vente | — |
| `subscription` / `plan` | Souscription / Plan | Souscription rattachée au **groupe** ([D-007](00-vision/journal-decisions.md#d-007--la-souscription-est-rattachée-au-groupe-et-porte-un-quota-détablissements)) |
| `audit_logs` | Journal d'audit | Append-only |
| `platform` / `is_platform_admin` | Super Admin | Niveau éditeur |

---

## 10 — Termes à ne plus employer

| Terme à bannir | Employer à la place | Pourquoi |
|---|---|---|
| **Chaîne** | Groupe | « Chaîne » suggère une taille et une homogénéité qui ne s'appliquent pas à tous les clients. Un client mono-établissement est aussi un groupe. |
| **Siège** | Groupe | Le siège est une organisation, le groupe est l'objet du modèle. |
| **Hôtel**, **propriété**, **site**, **property** | Établissement | Le produit sert aussi des résidences, auberges, resorts et motels. |
| **Tenant** (au sens groupe) | Établissement | Le tenant est **toujours** l'établissement. Employer « tenant » pour le groupe est la source principale de dérive du modèle. |
| **Client** (au sens client du SaaS) | Groupe | « Client » est réservé à la personne hébergée. |
| **Sous-domaine**, **espace client** | Portail | — |
| **Mode dégradé** (pour un module offline) | Mode hors-ligne | Pour les modules concernés, le hors-ligne est nominal. « Dégradé » ne s'emploie que pour les modules explicitement classés comme tels. |

---

## Documents liés

- [Principes directeurs](00-vision/principes-directeurs.md) — P13 fonde l'autorité de ce glossaire
- [Journal des décisions](00-vision/journal-decisions.md) — l'origine des arbitrages cités
- [Vision produit](00-vision/vision-produit.md)
