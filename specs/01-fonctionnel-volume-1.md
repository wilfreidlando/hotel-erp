CAHIER DES CHARGES FONCTIONNEL
ERP SaaS de Gestion Hôtelière
Plateforme multi-établissements — Hôtels indépendants & Chaînes hôtelières
Version 1.0 — Document de travail
12 juillet 2026
Document confidentiel — Diffusion restreinte

## Sommaire

## 1. Introduction

### 1.1 Contexte
Ce document constitue le cahier des charges fonctionnel d'un ERP SaaS de gestion hôtelière. Il décrit, sans entrer dans les aspects techniques, l'ensemble des modules, processus métier et règles de gestion attendus de la plateforme.
Un établissement hôtelier moderne est une organisation complexe qui combine hébergement, restauration, événementiel, comptabilité, ressources humaines, relation client et pilotage de la performance. La plateforme décrite ici a vocation à couvrir l'ensemble de ces dimensions au sein d'un système unique, cohérent et modulaire.

### 1.2 Objectifs du document
- Définir le périmètre fonctionnel complet de la plateforme, module par module.
- Décrire les processus métier clés et les règles de gestion associées à chaque module.
- Servir de référence commune entre les équipes métier, la direction et les équipes projet pour les phases suivantes de conception.

### 1.3 Public cible
Ce document s'adresse aux directions d'exploitation hôtelière, aux équipes métier (réception, revenue management, comptabilité, RH...), à la direction de projet et à toute partie prenante souhaitant comprendre la couverture fonctionnelle de la plateforme avant d'engager la conception détaillée (écrans, données, spécifications techniques).

### 1.4 Périmètre
Le document couvre l'intégralité des 38 modules fonctionnels identifiés, regroupés en 9 grandes parties. Il ne couvre pas les aspects techniques (architecture, choix technologiques, modèle de données) qui feront l'objet d'un document distinct.

## 2. Vision du produit
L'objectif est de développer une plateforme SaaS moderne, modulaire et évolutive, capable de gérer tout type d'hébergement touristique :
- Hôtels indépendants
- Groupes et chaînes hôtelières multi-marques
- Résidences et appart-hôtels
- Auberges
- Resorts et villages vacances
- Motels

### 2.1 Pourquoi ce SaaS plutôt qu'Oracle Opera, Mews, Cloudbeds ou Hotelogix ?
Avant de décrire les modules, il est nécessaire de répondre à cette question, car elle oriente toutes les décisions d'architecture qui suivront. Notre différenciation ne repose pas sur le nombre de fonctionnalités — les éditeurs cités en proposent déjà beaucoup — mais sur un ensemble de piliers structurants, détaillés ci-dessous, et en particulier sur une fiabilité opérationnelle totale même en cas de coupure réseau ou électrique, un enjeu central sur les marchés où la connectivité reste irrégulière.

### 2.2 Les piliers du produit

| Pilier | Ce que cela signifie concrètement |
|---|---|
| Offline-First | Les modules critiques (réception, restaurant, housekeeping, maintenance, caisse) restent pleinement utilisables sans connexion internet. Un hôtel ne ferme jamais, même quand le réseau tombe — c'est le pilier différenciant de cette plateforme, particulièrement déterminant sur les marchés où l'accès internet et l'électricité restent irréguliers. |
| Cloud Native | La plateforme est conçue pour le cloud dès l'origine : accessible depuis n'importe quel établissement, sans infrastructure locale lourde, avec des mises à jour continues sans interruption de service. |
| API First | Chaque fonctionnalité métier est conçue pour être exposée par une interface de programmation avant même son interface graphique, ce qui garantit une ouverture native vers les intégrations tierces (paiement, serrures, comptabilité...). |
| Multi-tenant | Une même plateforme sert plusieurs organisations (groupes, marques, établissements) avec une isolation stricte des données, selon une hiérarchie complète du niveau éditeur jusqu'au terminal utilisé sur le terrain. |
| Multi-établissement | Un hôtel indépendant comme un groupe de 200 établissements utilisent la même plateforme, avec une vue consolidée pour le siège et une autonomie opérationnelle pour chaque établissement. |
| Temps réel | Les statuts (chambre, stock, disponibilité) sont mis à jour instantanément pour tous les utilisateurs connectés, réduisant les erreurs de double vente ou de double affectation. |
| IA intégrée | L'intelligence artificielle est pensée comme une couche d'assistance à la décision distribuée dans plusieurs modules (tarification, relation client), plutôt que comme un gadget isolé — voir Module 42. |
| Mobile First | Les usages terrain (housekeeping, maintenance, restauration, contrôle qualité) sont conçus pour un usage mobile natif, pas comme une adaptation a posteriori d'une interface de bureau. |
| Omnicanal | Le client vit une expérience cohérente qu'il réserve depuis le site direct, une OTA, les réseaux sociaux ou qu'il soit sur place — les mêmes informations et préférences le suivent partout. |
| Event-Driven | Les événements métier (réservation créée, check-in effectué, stock bas...) constituent le langage commun qui alimente les automatisations, les notifications et les futures intégrations. |
| Forte personnalisation | Le Module 6 (Configuration) permet d'adapter les workflows, la numérotation, les documents et les règles de validation à chaque établissement sans développement spécifique. |

### 2.3 Offline-first : le pilier différenciant
Un hôtel ne ferme jamais — même quand internet, le wifi ou l'électricité coupent. Certains modules doivent donc rester pleinement opérationnels hors connexion, avec une synchronisation automatique dès que la connexion est rétablie. Le tableau ci-dessous établit la matrice de référence par module.

| Module | Mode hors-ligne | Comportement au retour du réseau |
|---|---|---|
| Chambres (statuts) | Lecture + écriture locale | Synchronisation dès reconnexion |
| Réservations (création réception) | Écriture locale | Sync + revalidation disponibilité |
| Check-in / Check-out | Complet | Synchronisation différée |
| Restaurant / Bar / Room Service (POS) | Complet | Synchronisation différée |
| Housekeeping | Complet | Synchronisation différée |
| Maintenance | Complet | Synchronisation différée |
| Caisse | Complet | Rapprochement à la reconnexion |
| Facturation (folio, taxes) | Émission complète | Consolidation en ligne |
| Stocks (consommation) | Dégradé | Recalcul serveur à la synchronisation |
| CRM / Préférences client | Lecture seule | Écriture en ligne uniquement |
| Comptabilité générale | Non disponible | Connexion obligatoire |
| Distribution / Channel Manager | Non disponible | Connexion obligatoire |
| Business Intelligence | Non disponible | Connexion obligatoire |

Cette matrice a un impact structurant sur l'architecture technique de chaque module ; elle sera reprise et détaillée dans le futur cahier des charges technique.

### 2.4 Écosystème applicatif mobile
Conformément au principe Mobile First, plusieurs applications légères et dédiées accompagnent la plateforme, toutes connectées au même ERP central :
- Application Réception — check-in/check-out, y compris en mode dégradé hors-ligne
- Application Restaurant / Bar — prise de commande et encaissement en mode offline-first (voir Module 19)
- Application Housekeeping — suivi terrain des chambres à nettoyer (voir Module 15)
- Application Maintenance — gestion des tickets d'intervention (voir Module 16)
- Application Direction — tableaux de bord et indicateurs clés en mobilité (voir Module 40)
- Application Contrôle qualité & Sécurité — inspections, incidents, objets trouvés (voir Module 36)
- Application Client (Guest App) — self-service, check-in en ligne, clé mobile (voir Module 29)

### 2.5 Guest 360° : la connaissance client au centre
Une attention particulière est portée à la connaissance du client, jusqu'à en faire une véritable Customer Data Platform (voir Module 24). La centralisation de son historique de séjours, de ses préférences, de ses habitudes de consommation et de son niveau de fidélité constitue un facteur clé de différenciation. Cette mémoire opérationnelle permet d'offrir une expérience personnalisée à chaque visite, élément déterminant pour la satisfaction et la fidélisation dans l'hôtellerie moderne.

## 3. Cartographie fonctionnelle
La plateforme est organisée en 9 grandes parties regroupant 38 modules fonctionnels, présentés ci-dessous puis détaillés dans la suite du document.

| Partie | Modules |
|---|---|
| FONDATIONS DE LA PLATEFORME | 1. Gestion des établissements 2. Gestion des chambres (Room Management) 3. Types de chambres & catégories 4. Administration & Sécurité des accès 5. Intégrations & Écosystème (API) 6. Configuration & Paramétrage avancé 7. Gestion des abonnements & facturation SaaS (Super Admin) |
| COMMERCIALISATION & DISTRIBUTION | 8. Tarification & Revenue Management 9. Réservations (Booking Management) 10. Distribution multicanale 11. Booking Engine (réservation directe) 12. Gestion commerciale (Agences, TO, Entreprises) 13. Sales CRM (Vente B2B & Groupes) |
| OPÉRATIONS HÔTELIÈRES | 14. Check-in / Check-out 15. Housekeeping (Gouvernance) 16. Maintenance 17. Gestion du minibar 18. Blanchisserie |
| RESTAURATION & SERVICES ANNEXES | 19. Restaurant / Bar (Point de Vente) 20. Room Service 21. Spa, Piscine & Salle de sport 22. Salles de conférence 23. Gestion des événements |
| RELATION CLIENT & FIDÉLISATION | 24. CRM Hôtelier & Customer Data Platform (CDP) 25. Préférences client (Guest Preferences) 26. Programme de fidélité 27. Réputation & Satisfaction client 28. Réclamations & Service de récupération 29. Self-service client (Guest App / Portail) |
| FINANCE & COMPTABILITÉ | 30. Facturation 31. Caisse 32. Comptabilité générale 33. Achats 34. Stocks |
| RESSOURCES HUMAINES | 35. Ressources humaines |
| SÛRETÉ, CONFORMITÉ & RSE | 36. Sécurité physique 37. RSE & Développement durable |
| PILOTAGE, INTELLIGENCE & COMMUNICATION | 38. Marketing Automation 39. Gestion documentaire 40. Business Intelligence & Reporting 41. Notifications & Workflow 42. Intelligence Artificielle |

## 4. Glossaire
Principaux termes et acronymes utilisés dans ce document.

| Terme | Définition |
|---|---|
| PMS | Property Management System — système central de gestion hôtelière (réservations, chambres, facturation). |
| OTA | Online Travel Agency — agence de voyage en ligne (Booking.com, Expedia, Agoda...). |
| Channel Manager | Outil qui synchronise en temps réel les tarifs et disponibilités entre le PMS et les OTA. |
| ADR | Average Daily Rate — prix moyen journalier d'une chambre vendue. |
| RevPAR | Revenue Per Available Room — revenu par chambre disponible (occupation x ADR). |
| GOPPAR | Gross Operating Profit Per Available Room — profit d'exploitation brut par chambre disponible. |
| Yield Management | Ajustement dynamique des prix selon la demande, la saisonnalité et le taux d'occupation. |
| Allotement | Quota de chambres réservé à l'avance pour une agence, un groupe ou un TO. |
| Overbooking | Vente volontaire de plus de chambres que la capacité réelle, pour compenser les annulations et no-show. |
| No-show | Client ayant réservé mais ne s'étant pas présenté, sans annulation préalable. |
| City Ledger | Compte débiteur permettant de facturer une entreprise ou une agence à terme (paiement différé). |
| Rate Shopping | Veille automatisée des prix pratiqués par les hôtels concurrents. |
| NPS | Net Promoter Score — indicateur de satisfaction et de recommandation client. |
| Guest 360° | Vue unifiée et centralisée de toutes les informations, préférences et historiques d'un client. |
| RGPD | Règlement Général sur la Protection des Données — cadre légal européen de protection des données personnelles. |
| RBAC | Gestion des accès basée sur des rôles (réceptionniste, gouvernante, comptable, directeur...). |
| Folio | Compte client ouvert à l'arrivée, sur lequel sont imputées toutes les consommations du séjour. |
| MICE | Meetings, Incentives, Conferences, Exhibitions — tourisme d'affaires et événementiel. |
| CDP | Customer Data Platform — plateforme qui unifie les données comportementales et transactionnelles d'un client pour en tirer des recommandations et des segments. |
| IDS | Internet Distribution System — ensemble des canaux de vente numériques d'un établissement (site direct, OTA, réseaux sociaux, moteurs de recherche). |
| Multi-tenant | Architecture permettant à plusieurs organisations (groupes, marques, établissements) de partager la même plateforme tout en gardant leurs données isolées. |
| Omnicanal | Capacité à offrir une expérience cohérente au client quel que soit le canal utilisé (site web, application, téléphone, réseaux sociaux, sur place). |
| Offline-first | Principe de conception selon lequel une fonctionnalité doit rester utilisable sans connexion internet, la synchronisation se faisant dès que la connexion est rétablie. |
| Google Hotel Ads | Service publicitaire de Google affichant les prix d'un établissement directement dans les résultats de recherche et sur Google Maps. |

## 5. FONDATIONS DE LA PLATEFORME
Cette partie regroupe les modules structurants sur lesquels reposent tous les autres : la hiérarchie multi-tenant complète, la description des établissements, la structure physique des chambres, la sécurité des accès, l'ouverture vers l'écosystème numérique de l'hôtel et la configuration avancée qui rend la plateforme adaptable sans développement spécifique.

### Module 1 — Gestion des établissements
Permettre la création et le paramétrage d'un ou plusieurs établissements (hôtel, résidence, groupe multi-marques) depuis une seule plateforme, selon une hiérarchie multi-tenant complète.
Modules liés : Module 4 (Administration & Sécurité des accès) — hiérarchie et droits d'accès  •  Module 6 (Configuration & Paramétrage avancé) — paramétrage par établissement  •  Module 7 (Gestion des abonnements & facturation SaaS (Super Admin)) — abonnement SaaS rattaché  •  Module 40 (Business Intelligence & Reporting) — consolidation groupe
Acteurs concernés
- Super administrateur SaaS (éditeur)
- Administrateur groupe / siège
- Directeur d'établissement
- Support SaaS
Fonctionnalités clés
- Création d'une fiche établissement : raison sociale, informations légales, logo, coordonnées GPS
- Paramétrage du fuseau horaire, de la devise de référence, des taxes locales (TVA, taxes diverses)
- Définition des horaires (check-in/check-out standards), classement (1 à 5 étoiles), catégorie
- Hiérarchie multi-tenant complète : Super Admin SaaS > Groupe > Marque > Établissement > Département > Utilisateur > Terminal
- Organisation physique : établissement > bâtiment > aile > étage > chambre
- Gestion multi-marques pour les chaînes (chartes graphiques et standards de service distincts par marque)
- Isolation des données entre établissements tout en permettant une vision consolidée au niveau groupe
- Rattachement des utilisateurs à un ou plusieurs départements internes (réception, housekeeping, F&B, comptabilité...)
Processus métier
- Le siège (ou l'exploitant indépendant) crée l'établissement et renseigne ses informations légales et opérationnelles.
- L'établissement est rattaché à une marque et à un groupe le cas échéant.
- La structure physique est déclarée (bâtiments, ailes, étages) avant la création des chambres.
- Les paramètres réglementaires locaux (devise, taxes, langue par défaut) sont validés avant mise en exploitation.
- L'établissement peut être activé, mis en pause (hors saison) ou archivé.
Règles de gestion
- Un établissement ne peut être mis en exploitation tant que sa devise et ses taxes ne sont pas définies.
- Les données d'un établissement ne sont visibles par un autre établissement du même groupe que si un droit de consolidation est explicitement accordé.
- Le classement (nombre d'étoiles) impacte les libellés réglementaires affichés sur les factures et la fiche de police.
- Le Super Admin SaaS (niveau éditeur de la plateforme) est le seul niveau habilité à créer un nouveau groupe ou à intervenir transversalement sur plusieurs groupes clients ; il n'a pas accès aux données d'exploitation courantes d'un établissement sans autorisation explicite.
- Un « Terminal » (tablette, poste de caisse, borne) est identifié individuellement dans la hiérarchie afin de tracer précisément l'origine des actions et de gérer les droits de synchronisation en mode hors-ligne (voir pilier Offline-First, section Vision du produit).

### Module 2 — Gestion des chambres (Room Management)
Constituer le référentiel physique des chambres et suivre en temps réel leur statut opérationnel — c'est le cœur du système.
Modules liés : Module 3 (Types de chambres & catégories) — catégorie de la chambre  •  Module 9 (Réservations (Booking Management)) — attribution à une réservation  •  Module 14 (Check-in / Check-out) — statut au check-in/out  •  Module 15 (Housekeeping (Gouvernance)) — cycle de nettoyage  •  Module 16 (Maintenance) — blocage pour panne
Acteurs concernés
- Réceptionniste
- Gouvernante
- Service technique
- Directeur d'exploitation
Fonctionnalités clés
- Fiche chambre : numéro, catégorie, étage, bâtiment, superficie, capacité, type et nombre de lits
- Équipements associés (Wifi, TV, climatisation, coffre-fort, vue mer/piscine, balcon, kitchenette...)
- Statuts en temps réel : Libre, Occupée, Sale, En nettoyage, En maintenance, Hors service, Réservée, Bloquée
- Filtres d'accessibilité PMR (chambres adaptées, signalées spécifiquement dans la recherche)
- Historique complet par chambre (occupations, incidents, interventions techniques, revenus générés)
- Blocage manuel d'une chambre (VIP, rénovation, raison commerciale)
- Room List : liste consolidée et imprimable de l'état de toutes les chambres à un instant T (numéro, statut, client, VIP, remarques), utilisée en briefing d'équipe et en main courante
- Cartographie interactive des chambres en temps réel : plan par bâtiment/étage avec code couleur par statut, cliquable pour accéder directement à la fiche chambre ou à la réservation en cours
Processus métier
- Le statut d'une chambre change automatiquement selon les événements du séjour (check-in, check-out, signalement ménage).
- La réception consulte le plan des chambres en temps réel (Room Rack ou cartographie) pour affecter une chambre à une réservation.
- Un changement d'état déclenche une notification vers le service concerné (ex : chambre sale → housekeeping).
- Toute mise hors service déclenche automatiquement le retrait de la chambre du stock vendable.
- La Room List du jour est générée et distribuée aux équipes (réception, gouvernante, direction) à heure fixe ou à la demande.
Règles de gestion
- Une chambre en statut « Sale » ou « En maintenance » ne peut pas être attribuée à une nouvelle réservation.
- Le passage au statut « Hors service » nécessite un motif obligatoire et une date de retour prévisionnelle.
- L'historique d'une chambre est conservé pour toute la durée de vie de l'établissement dans le système.
- La cartographie et la Room List doivent toujours refléter le statut réel en base sans délai perceptible par l'utilisateur.

### Module 3 — Types de chambres & catégories
Configurer les catégories commerciales de chambres qui serviront de base à la tarification et à la vente.
Modules liés : Module 2 (Gestion des chambres (Room Management)) — chambres rattachées  •  Module 8 (Tarification & Revenue Management) — tarif de base par catégorie
Acteurs concernés
- Revenue Manager
- Directeur commercial
- Administrateur établissement
Fonctionnalités clés
- Création de catégories (Standard, Deluxe, Suite, Suite Junior, Suite Présidentielle, Appartement...)
- Description commerciale, photos, équipements type et capacité par catégorie
- Tarif de base par catégorie, utilisé comme référence pour le Revenue Management
- Association d'une ou plusieurs chambres physiques à chaque catégorie
- Règles de sur-classification (upgrade) et de rétrogradation entre catégories
Processus métier
- La catégorie est créée avec ses attributs commerciaux avant d'y rattacher des chambres physiques.
- Le tarif de base de la catégorie alimente le module de Tarification pour la construction des grilles.
- Lorsqu'une catégorie est complète, le moteur de réservation propose automatiquement un upgrade si disponible.
Règles de gestion
- Une chambre physique appartient à une seule catégorie à un instant donné.
- Un changement de catégorie d'une chambre doit conserver l'historique des tarifs appliqués avant le changement.

### Module 4 — Administration & Sécurité des accès
Encadrer les droits d'utilisation de la plateforme et garantir la conformité réglementaire sur les données personnelles.
Modules liés : Module 1 (Gestion des établissements) — hiérarchie multi-tenant  •  Module 7 (Gestion des abonnements & facturation SaaS (Super Admin)) — accès selon l'abonnement  •  RBAC transverse à tous les modules
Acteurs concernés
- Super administrateur SaaS
- Administrateur système établissement/groupe
- Responsable conformité / DPO
- Direction générale
Fonctionnalités clés
- Gestion des rôles et permissions (réceptionniste, gouvernante, comptable, revenue manager, directeur...)
- Multi-établissements avec isolation stricte des données par établissement
- Gestion des terminaux : enregistrement, révocation et suivi des appareils autorisés (tablettes, postes de caisse, bornes) par établissement
- Authentification renforcée (double facteur) pour les comptes sensibles (comptabilité, direction) et pour l'enrôlement d'un nouveau terminal
- Journal d'audit : traçabilité de toutes les actions sensibles (annulation, remise, suppression), y compris celles réalisées hors-ligne puis synchronisées
- Politique de mots de passe et gestion des sessions
- Conformité RGPD : consentement client, droit d'accès, droit à l'oubli, durée de conservation des données
- Sauvegarde et restauration des données
Processus métier
- L'administrateur crée les rôles et associe à chaque utilisateur un rôle et un ou plusieurs établissements.
- Un nouveau terminal (tablette de bar, poste de caisse) est enrôlé et associé à un établissement et, le cas échéant, à un utilisateur ou un service.
- Chaque action sensible (annulation de facture, suppression de fiche client) est journalisée avec l'auteur, le terminal d'origine et l'horodatage.
- Une demande de droit à l'oubli d'un client déclenche un processus d'anonymisation encadré.
Règles de gestion
- Un utilisateur ne peut accéder qu'aux établissements pour lesquels il dispose d'un droit explicite.
- Un terminal révoqué perd immédiatement tout droit de synchronisation, y compris pour les données déjà en cache localement.
- Les données personnelles des clients ne sont conservées que pour la durée légale ou contractuelle définie.
- Toute suppression de donnée client doit être tracée, y compris lorsqu'elle résulte d'une demande RGPD.

### Module 5 — Intégrations & Écosystème (API)
Ouvrir la plateforme vers les services et équipements tiers indispensables à l'exploitation hôtelière moderne.
Modules liés : Module 11 (Booking Engine (réservation directe)) — paiement en ligne  •  Module 30 (Facturation) — passerelles de paiement  •  Module 10 (Distribution multicanale) — connecteurs de distribution
Acteurs concernés
- Administrateur système
- Prestataires techniques tiers
- Direction des systèmes d'information
Fonctionnalités clés
- Passerelles de paiement (cartes bancaires, Mobile Money, portefeuilles électroniques)
- Serrures connectées et cartes/badges RFID
- Bornes de check-in/check-out en libre-service
- Systèmes téléphoniques (standard hôtelier)
- Télévisions connectées (IPTV) et affichage des services en chambre
- Contrôle d'accès physique (portes, parkings, espaces communs)
- Solutions comptables externes, CRM tiers, outils de Business Intelligence
- Reprise de données depuis un PMS existant en cas de migration
- Plateformes de signature électronique
Processus métier
- Chaque intégration est activée établissement par établissement selon les équipements réellement installés.
- Un incident sur une intégration tierce (ex : passerelle de paiement indisponible) déclenche une alerte et un mode dégradé.
Règles de gestion
- Aucune donnée client ne doit être transmise à un service tiers sans base légale ou consentement approprié.
- Une intégration désactivée ne doit jamais bloquer les opérations essentielles (check-in, facturation).

### Module 6 — Configuration & Paramétrage avancé
Permettre à chaque établissement ou groupe d'adapter finement le comportement de la plateforme sans développement spécifique, afin de conserver une solution unique malgré la diversité des besoins. Ce module porte en particulier les Politiques de l'hôtel : des objets nommés et réutilisables (et non des règles ressaisies à chaque tarif ou réservation) que les autres modules viennent consommer.
Modules liés : Module 8 (Tarification & Revenue Management) — politiques et plages tarifaires  •  Module 9 (Réservations (Booking Management)) — politiques de réservation  •  Module 30 (Facturation) — taxes et numérotation  •  Module 11 (Booking Engine (réservation directe)) — charte graphique  •  Module 38 (Marketing Automation) — règles de workflow marketing
Acteurs concernés
- Administrateur système
- Direction
- Revenue Manager
- Support SaaS
Fonctionnalités clés
- Politiques de réservation, nommées et réutilisables, rattachées ensuite à un ou plusieurs tarifs (Module 8) ou catégories :
- — Politique d'annulation : délai d'annulation gratuite, pénalité (pourcentage, montant fixe ou nombre de nuits), caractère remboursable ou non
- — Politique de garantie : dépôt requis (montant ou pourcentage) ou empreinte bancaire, délai de prise de garantie après réservation
- — Politique de no-show : délai avant requalification automatique, pénalité appliquée
- — Politique de modification : conditions de changement de dates, de chambre ou de catégorie, avec ou sans frais, délai minimal
- — Politique de transfert et de suspension : conditions de transfert vers un autre établissement du groupe, durée maximale de suspension d'un séjour
- — Politique d'overbooking : taux maximal autorisé par établissement et par période
- — Politique enfants & lits supplémentaires : âge de gratuité, tarif enfant, nombre maximal de lits d'appoint par chambre
- — Politique animaux (pets policy) : acceptation, supplément, catégories de chambres éligibles
- — Politique d'âge minimum pour réserver ou pour occuper seul une chambre
- — Politique de groupe : effectif minimal déclenchant un allotement, conditions spécifiques de paiement
- — Politique de caution et dommages : montant de caution standard, procédure de retenue en cas de dégât constaté
- — Politique d'early check-in / late check-out : horaires standards, conditions et suppléments de dépassement
- — Politique de remboursement : délai de traitement, moyen de remboursement autorisé
- Paramétrage des taxes et devises par établissement : TVA par catégorie de prestation, taxe de séjour, taxes locales additionnelles, taux et exonérations
- Paramétrage des plages tarifaires (plages de nuits / saisons) servant de base au Revenue Management (Module 8) : dates de début/fin, libellé de saison
- Numérotation personnalisable des documents (facturier, bons de commande, avoirs) : préfixe, format, remise à zéro annuelle ou continue
- Modèles d'emails et de SMS personnalisables par établissement et par langue
- Modèles de documents (contrats, factures, fiches de police)
- Charte graphique du portail client et du moteur de réservation direct : logo, couleurs, thème visuel, par établissement ou par marque
- Paramétrage des canaux de notification disponibles (email, SMS, WhatsApp, push)
- Paramétrage des moyens de paiement acceptés par établissement
- Gestion des langues disponibles sur les interfaces client et back-office
- Paramétrage des workflows métier internes (ex : circuit de validation d'une demande d'achat, d'un geste commercial)
- Paramétrage fin des rôles, permissions et seuils de validation managériale
Processus métier
- L'administrateur crée une politique nommée (ex : « Non-remboursable », « Flexible 48h », « Semi-flexible 7 jours ») en renseignant ses règles (délai, pénalité, garantie).
- Cette politique est ensuite sélectionnée depuis le Module 8 (Tarification) au moment de la création d'un tarif : le tarif hérite de toutes les règles de la politique choisie, sans les ressaisir.
- Si la politique est modifiée, l'établissement choisit explicitement si le changement s'applique aussi aux réservations déjà confirmées sous cette politique, ou uniquement aux nouvelles.
- L'administrateur définit les plages de nuits (saisons) de l'année, réutilisées ensuite par le Revenue Management pour construire les grilles tarifaires.
- Le service marketing personnalise la charte graphique du moteur de réservation (logo, couleurs) et la prévisualise avant publication.
- L'administrateur définit un workflow interne (ex : tout geste commercial supérieur à un montant donné doit être validé par la direction), activé pour les nouveaux enregistrements concernés.
- Toute modification de paramétrage sensible (taxes, numérotation, politique) est journalisée avec l'auteur et la date.
Règles de gestion
- Une politique est un objet autonome : elle peut être rattachée à plusieurs tarifs simultanément, et sa modification se répercute sur tous les tarifs qui la référencent (sauf choix explicite de non-rétroactivité au moment du changement).
- Un tarif ne peut être publié sans qu'une politique d'annulation et une politique de garantie lui soient explicitement rattachées.
- Une modification de configuration ne s'applique jamais rétroactivement aux réservations déjà confirmées, sauf décision explicite et tracée de l'administrateur.
- La numérotation des documents comptables ne peut jamais comporter de trou ni de doublon, y compris après une modification de paramétrage.
- Un seuil de validation managériale ne peut être supprimé que par un profil disposant des droits d'administration les plus élevés.

### Module 7 — Gestion des abonnements & facturation SaaS (Super Admin)
Permettre à l'éditeur de la plateforme (Super Admin SaaS) de gérer commercialement ses clients (groupes/établissements) : forfaits souscrits, quotas d'usage et facturation récurrente de la plateforme elle-même — distincte de la facturation hôtelière aux clients finaux (Module 30).
Modules liés : Module 1 (Gestion des établissements) — établissements du souscripteur  •  Module 4 (Administration & Sécurité des accès) — accès suspendu si impayé  •  Module 41 (Notifications & Workflow) — quotas de notifications
Acteurs concernés
- Super administrateur SaaS (éditeur)
- Direction commerciale de l'éditeur
- Client (groupe ou établissement) en tant que souscripteur
Fonctionnalités clés
- Catalogue des offres commerciales (ex : Starter, Pro, Enterprise) avec modules et fonctionnalités activés par offre
- Gestion de l'abonnement par groupe/établissement : forfait souscrit, date de début, cycle de renouvellement, statut (essai, actif, suspendu, résilié)
- Paramétrage des quotas inclus par forfait : volume de notifications (email/SMS/WhatsApp) par mois, volume de stockage documentaire et média
- Suivi en temps réel de la consommation réelle des quotas, avec alertes de dépassement au client et à l'éditeur
- Facturation récurrente de l'abonnement SaaS (mensuelle ou annuelle), avec historique des factures et moyens de paiement de l'éditeur
- Gestion des dépassements de quota : facturation à l'usage au-delà du forfait, ou blocage temporaire selon la politique commerciale
- Période d'essai gratuit, changement de forfait (upgrade immédiat, downgrade à échéance)
Processus métier
- Le Super Admin SaaS crée une offre commerciale avec ses modules inclus et ses quotas associés.
- Un groupe ou établissement souscrit à une offre, ou démarre une période d'essai gratuit à durée limitée.
- La consommation de notifications et de stockage est mesurée en continu et comparée au quota du forfait.
- À l'approche ou au dépassement d'un quota, une alerte est envoyée au client et une option de mise à niveau de forfait lui est proposée.
- En fin de période, une facture d'abonnement SaaS est générée automatiquement et transmise au client.
- En cas d'impayé au-delà d'un délai défini, l'abonnement passe en statut suspendu : le client conserve l'accès en lecture à ses données pendant une période de grâce, sans pouvoir poursuivre l'exploitation.
Règles de gestion
- Un établissement dont l'abonnement est suspendu conserve l'intégralité de ses données pendant la période de grâce contractuelle, mais perd l'accès fonctionnel à la plateforme.
- Un changement de forfait à la hausse s'applique immédiatement avec proratisation ; un changement à la baisse ne s'applique qu'à la prochaine échéance de facturation.
- Les quotas de notifications et de stockage sont réinitialisés au début de chaque période de facturation, sauf accord contractuel explicite de report.
- Le Super Admin SaaS n'accède aux données d'exploitation d'un établissement que dans le cadre du support technique, avec traçabilité de tout accès dans le journal d'audit (Module 4).

## 6. COMMERCIALISATION & DISTRIBUTION
Cette partie couvre tout ce qui permet de vendre les chambres et prestations : construction tarifaire, prise de réservation, présence sur l'ensemble des canaux de distribution numériques (IDS) et pilotage du cycle de vente commerciale B2B, de la prospection à la signature du contrat.

### Module 8 — Tarification & Revenue Management
Construire et ajuster dynamiquement les prix de vente afin de maximiser le revenu par chambre disponible.
Modules liés : Module 3 (Types de chambres & catégories) — tarif de base  •  Module 6 (Configuration & Paramétrage avancé) — politiques et plages tarifaires  •  Module 9 (Réservations (Booking Management)) — tarif appliqué à la réservation  •  Module 10 (Distribution multicanale) — diffusion multicanale  •  Module 42 (Intelligence Artificielle) — recommandations IA
Acteurs concernés
- Revenue Manager
- Direction commerciale
- Réceptionniste (consultation)
Fonctionnalités clés
- Grilles tarifaires par saison, jour de semaine, événement local
- Tarifs différenciés par canal : agence, entreprise, groupe, particulier, programme de fidélité
- Yield management : ajustement automatique selon le taux d'occupation prévisionnel
- Dynamic pricing : règles de variation automatique des prix (seuils, plafonds, paliers)
- Rate shopping : veille des prix pratiqués par les établissements concurrents pour ajuster le positionnement
- Gestion des promotions et codes promotionnels
Processus métier
- Le Revenue Manager définit les tarifs de base par catégorie de chambre et par saison.
- Des règles de yield ajustent automatiquement les tarifs selon l'occupation prévisionnelle à J, J-7, J-30.
- Le rate shopping alimente un tableau de comparaison concurrentielle consulté avant validation des tarifs.
- Les tarifs validés sont diffusés simultanément vers le moteur de réservation directe et le Channel Manager.
Règles de gestion
- Un tarif ne peut être inférieur à un seuil plancher défini par la direction (prix plancher de rentabilité).
- Toute modification tarifaire est historisée et n'affecte pas les réservations déjà confirmées.
- Les tarifs négociés (entreprises, agences) priment sur les tarifs publics affichés.

### Module 9 — Réservations (Booking Management)
Centraliser la prise, la modification et le suivi de toutes les réservations, quel que soit le canal d'origine.
Modules liés : Module 2 (Gestion des chambres (Room Management)) — attribution de chambre  •  Module 6 (Configuration & Paramétrage avancé) — politiques d'annulation/garantie/no-show  •  Module 8 (Tarification & Revenue Management) — tarif et disponibilité  •  Module 10 (Distribution multicanale) — réservations importées  •  Module 13 (Sales CRM (Vente B2B & Groupes)) — allotement issu d'un contrat B2B  •  Module 14 (Check-in / Check-out) — passage en check-in  •  Module 24 (CRM Hôtelier & Customer Data Platform (CDP)) — vérification liste noire  •  Module 30 (Facturation) — folio et facturation
Acteurs concernés
- Réceptionniste
- Centrale de réservation (chaînes)
- Client
- Agence / TO
Fonctionnalités clés
- Création de réservation depuis tous les canaux : réception, téléphone, email, site web, OTA, API, agence
- Statuts de réservation : Brouillon, Confirmée, Garantie, Check-in, Check-out, Annulée, Suspendue, No-show
- Modification, prolongation et réduction de séjour, changement de chambre
- Annulation appliquant automatiquement la Politique d'annulation rattachée au tarif de la réservation (Module 6)
- Transfert d'une réservation : changement de chambre, de dates, ou réattribution à un autre établissement du même groupe, selon la Politique de transfert applicable, avec conservation de l'historique
- Suspension temporaire d'un séjour en cours (client absent plusieurs jours), dans la limite de durée définie par la Politique de transfert et de suspension (Module 6) : la chambre peut être libérée provisoirement à la vente ou bloquée au choix, avec reprise automatique du séjour à la date de retour
- Réservations de groupe avec allotement (quota de chambres réservées à l'avance), déclenché selon le seuil défini par la Politique de groupe, et date de libération automatique
- Prise de garantie (dépôt ou empreinte bancaire) selon la Politique de garantie rattachée au tarif
- Gestion automatisée des no-show selon la Politique de no-show applicable (délai de requalification, pénalité)
- Gestion de l'overbooking selon le taux défini par la Politique d'overbooking de l'établissement
- Vérification automatique du statut « liste noire » (Module 24) du client à la création de toute réservation
Processus métier
- Une demande de réservation est réceptionnée, la disponibilité et le tarif sont vérifiés en temps réel.
- Le système vérifie si le client est signalé en liste noire ; le cas échéant, une alerte bloquante est présentée au réceptionniste avant toute confirmation.
- La réservation est confirmée puis garantie selon les règles de la Politique de garantie rattachée au tarif choisi (Module 6).
- Pour les groupes, un allotement est posé avec une date de libération (release date) au-delà de laquelle les chambres non confirmées redeviennent disponibles à la vente.
- À la date d'arrivée, la réservation bascule en check-in ; en son absence, elle est requalifiée en no-show selon la Politique de no-show applicable.
- En cours de séjour, le réceptionniste peut transférer la réservation vers une autre chambre ou d'autres dates, ou la suspendre temporairement en cas d'absence prolongée du client, dans les limites fixées par la politique correspondante.
Règles de gestion
- Une réservation non garantie peut être libérée automatiquement passé un délai paramétrable avant l'arrivée.
- L'allotement non confirmé au-delà de la date de libération redevient disponible sans intervention manuelle.
- Le taux d'overbooking maximal autorisé est défini par la Politique d'overbooking de l'établissement et ne peut être dépassé sans validation managériale.
- Un transfert ou une suspension de réservation conserve l'intégralité du folio et de l'historique du séjour d'origine.
- La réservation ou le check-in d'un client en liste noire nécessite une validation managériale explicite, tracée dans le journal d'audit.

### Module 10 — Distribution multicanale
Élargir et synchroniser en temps réel la présence commerciale de l'établissement sur l'ensemble des canaux de vente numériques, au-delà des seules agences en ligne (approche IDS complète).
Modules liés : Module 8 (Tarification & Revenue Management) — synchronisation tarifaire  •  Module 9 (Réservations (Booking Management)) — réservations importées  •  Module 11 (Booking Engine (réservation directe)) — parité tarifaire
Acteurs concernés
- Revenue Manager
- Service marketing / e-commerce
- Réceptionniste (consultation)
Fonctionnalités clés
- Connexion aux principales OTA (Booking.com, Expedia, Airbnb, Agoda, Hotels.com, Trip.com...)
- Synchronisation bidirectionnelle des prix et des disponibilités avec chaque canal connecté
- Portail entreprise : accès dédié permettant à un compte corporate de réserver directement aux conditions négociées
- Widget de réservation en marque blanche, intégrable sur le site d'un partenaire ou d'une agence
- Réservation par QR Code (affiches, supports physiques, réseaux sociaux)
- Réservation directe depuis les réseaux sociaux (Facebook, Instagram)
- Présence sur Google Hotel Ads et Google Free Booking Link
- Détection et alerte en cas de désynchronisation ou d'écart tarifaire entre canaux
Processus métier
- Toute modification de prix ou de disponibilité dans le PMS est répercutée automatiquement vers chaque canal connecté (OTA, widget, Google...).
- Toute réservation effectuée sur un canal externe est importée automatiquement et vient réduire la disponibilité restante sur tous les autres canaux.
- En cas d'échec de synchronisation, une alerte est envoyée à la réception et au Revenue Manager.
Règles de gestion
- La disponibilité affichée sur chaque canal ne doit jamais dépasser la disponibilité réelle en établissement.
- En cas de conflit entre deux réservations simultanées sur des canaux différents, la règle de priorité doit être définie et appliquée automatiquement.
- L'intégration aux GDS (Amadeus, Sabre, Galileo, Travelport) n'est volontairement pas retenue à ce stade du projet ; elle pourra être étudiée ultérieurement pour les établissements visant une clientèle affaires internationale, compte tenu de son coût de certification et d'exploitation.

### Module 11 — Booking Engine (réservation directe)
Permettre au client final de réserver directement, sans intermédiaire, via le site de l'établissement ou une application.
Modules liés : Module 6 (Configuration & Paramétrage avancé) — charte graphique  •  Module 8 (Tarification & Revenue Management) — tarifs affichés  •  Module 9 (Réservations (Booking Management)) — création de réservation directe
Acteurs concernés
- Client final
- Service marketing / e-commerce
Fonctionnalités clés
- Calendrier de disponibilité et de tarifs en temps réel
- Paiement en ligne sécurisé
- Application de codes promotionnels et d'offres spéciales
- Confirmation automatique par email/SMS
- Vente additionnelle (options, petit-déjeuner, surclassement) au moment de la réservation
Processus métier
- Le client sélectionne ses dates, une catégorie de chambre et des options, puis procède au paiement.
- La réservation est confirmée instantanément et vient réduire la disponibilité dans tous les canaux.
- Une confirmation est envoyée avec un lien vers le self-service (voir Module 29) pour le check-in en ligne.
Règles de gestion
- Le prix affiché sur le moteur de réservation directe est toujours cohérent avec la stratégie tarifaire multicanal (parité tarifaire).
- Une réservation directe non payée intégralement doit être garantie par une empreinte bancaire.

### Module 12 — Gestion commerciale (Agences, TO, Entreprises)
Gérer les relations et contrats avec les partenaires B2B qui apportent une part significative de l'activité.
Modules liés : Module 9 (Réservations (Booking Management)) — allotement du partenaire  •  Module 13 (Sales CRM (Vente B2B & Groupes)) — conversion prospect → partenaire  •  Module 30 (Facturation) — compte city ledger
Acteurs concernés
- Direction commerciale
- Comptabilité
- Agences de voyage
- Tours opérateurs
- Entreprises
Fonctionnalités clés
- Fiches partenaires (agences, tours opérateurs, entreprises)
- Contrats commerciaux avec conditions négociées et durée de validité
- Grilles de commissions par partenaire
- Tarifs négociés spécifiques par partenaire
- Suivi de la production (nombre de nuitées, chiffre d'affaires apporté) par partenaire
Processus métier
- Un contrat est créé avec le partenaire, incluant tarifs négociés, commission et conditions de paiement.
- Les réservations rattachées au partenaire appliquent automatiquement les conditions du contrat.
- En fin de période, les commissions dues sont calculées automatiquement pour règlement.
Règles de gestion
- Un tarif négocié n'est applicable que pendant la période de validité du contrat correspondant.
- La commission est calculée sur la base hors taxes, sauf mention contraire du contrat.

### Module 13 — Sales CRM (Vente B2B & Groupes)
Piloter le cycle de vente commerciale B2B — prospection, négociation, contractualisation — en amont de la réservation, pour les groupes, entreprises et gros volumes.
Modules liés : Module 9 (Réservations (Booking Management)) — création d'allotement à la signature  •  Module 12 (Gestion commerciale (Agences, TO, Entreprises)) — partenaire créé après contrat
Acteurs concernés
- Commercial
- Directeur commercial
- Prospect / Client entreprise
Fonctionnalités clés
- Gestion des prospects et pipeline commercial (étapes de qualification à la signature)
- Suivi des leads entrants (site web, salons, recommandations)
- Génération de devis et propositions commerciales personnalisées
- Contractualisation avec signature électronique intégrée
- Suivi de l'activité des commerciaux terrain (visites, relances, rendez-vous)
- Objectifs commerciaux individuels et calcul des commissions
- Prévision commerciale (forecast) consolidée par commercial et par période
Processus métier
- Un prospect (ex : entreprise recherchant 300 chambres pour un événement) est qualifié et entré dans le pipeline.
- Le commercial mène la négociation, ajuste un devis avec tarifs et conditions spécifiques.
- Le devis validé par le client donne lieu à un contrat, signé électroniquement.
- La signature du contrat déclenche la création automatique de l'allotement ou des réservations correspondantes (Module 9).
- La performance du commercial (chiffre d'affaires généré, taux de transformation) alimente le suivi des objectifs et le calcul de commission.
Règles de gestion
- Une réservation ou un allotement issu d'une vente B2B ne peut être créé qu'après signature effective du contrat.
- Un devis a une durée de validité au-delà de laquelle il doit être révisé avant transformation en contrat.
- La commission d'un commercial est calculée sur la base du chiffre d'affaires effectivement facturé, pas sur le devis initial.

## 7. OPÉRATIONS HÔTELIÈRES
Cette partie couvre le quotidien opérationnel de l'hôtel : accueil du client, propreté des chambres, maintenance technique et services associés au séjour.

### Module 14 — Check-in / Check-out
Encadrer l'arrivée et le départ du client, moments clés de l'expérience et de la sécurisation financière du séjour.
Modules liés : Module 2 (Gestion des chambres (Room Management)) — statut de la chambre  •  Module 6 (Configuration & Paramétrage avancé) — politiques de garantie/no-show  •  Module 9 (Réservations (Booking Management)) — réservation d'origine  •  Module 24 (CRM Hôtelier & Customer Data Platform (CDP)) — alerte liste noire, préférences  •  Module 30 (Facturation) — folio et facturation  •  Module 31 (Caisse) — encaissement
Acteurs concernés
- Réceptionniste
- Client
- Service sécurité (fiche de police)
Fonctionnalités clés
- Check-in : scan de pièce d'identité, signature électronique, génération en un clic de la fiche de police réglementaire
- Prise de dépôt de garantie ou pré-autorisation bancaire, remise de la clé/carte
- Ajout à tout moment du séjour de suppléments et articles additionnels sur le folio (lit supplémentaire, télévision, coffre-fort, accessoires, location d'équipement...)
- Check-out : contrôle du minibar, des consommations restauration et blanchisserie, édition et règlement de la facture
- Check-in / check-out anticipé ou tardif avec application de suppléments éventuels
- Libération automatique de la pré-autorisation bancaire après contrôle des consommations
- Main courante : journal chronologique de tous les événements et changements d'état (arrivée, changement de statut, incident, VIP, transaction) par client et par shift/journée
Processus métier
- À l'arrivée, l'identité du client est vérifiée et la fiche de police est générée automatiquement.
- Une garantie (dépôt ou empreinte bancaire) est prise avant remise des accès à la chambre.
- Chaque événement significatif (arrivée, changement de chambre, incident, ajout de supplément) est consigné automatiquement dans la main courante, consultable par shift ou par client.
- En cours de séjour, le réceptionniste ajoute un supplément (ex : lit bébé) qui vient s'imputer immédiatement sur le folio du client.
- Au départ, l'ensemble des consommations du séjour (restauration, minibar, blanchisserie, spa, suppléments) est consolidé sur le folio avant émission de la facture finale.
- Le règlement est encaissé et la pré-autorisation bancaire résiduelle est libérée.
Règles de gestion
- Aucune chambre ne peut être remise sans garantie valide, sauf dérogation managériale tracée.
- La fiche de police est obligatoire et conservée conformément à la réglementation locale.
- Le check-out ne peut être finalisé tant qu'une consommation ou un supplément n'a pas été imputé sur le folio.
- La main courante est en lecture seule une fois l'événement consigné : toute correction se fait par ajout d'une nouvelle entrée, jamais par modification a posteriori.

### Module 15 — Housekeeping (Gouvernance)
Organiser le nettoyage et le contrôle qualité des chambres afin de garantir leur remise en vente rapide et conforme.
Modules liés : Module 2 (Gestion des chambres (Room Management)) — statut de la chambre  •  Module 16 (Maintenance) — signalement d'anomalie  •  Module 35 (Ressources humaines) — planning du personnel
Acteurs concernés
- Gouvernante
- Femme/valet de chambre
- Réceptionniste (consultation des statuts)
Fonctionnalités clés
- Planning de nettoyage quotidien par chambre et par agent
- Suivi du statut de nettoyage en temps réel (à faire, en cours, terminé, à inspecter)
- Inspection qualité par la gouvernante avant remise en stock vendable
- Suivi des produits utilisés et du temps passé par chambre
- Signalement d'anomalies (dégât, objet manquant) directement depuis l'interface terrain
Processus métier
- Le planning quotidien est généré automatiquement selon les départs, arrivées et recouches prévues.
- L'agent de ménage met à jour le statut de la chambre au fil de son intervention.
- La gouvernante inspecte les chambres marquées « terminé » avant de les repasser en statut « Libre / propre ».
- Toute anomalie détectée génère un ticket vers le module Maintenance.
Règles de gestion
- Une chambre ne peut repasser en statut « Libre » qu'après validation de l'inspection lorsque celle-ci est requise.
- Le temps moyen de nettoyage par catégorie de chambre est suivi comme indicateur de performance.

### Module 16 — Maintenance
Assurer le bon état technique des chambres et des équipements par une gestion proactive et réactive des interventions.
Modules liés : Module 2 (Gestion des chambres (Room Management)) — blocage/déblocage de chambre  •  Module 15 (Housekeeping (Gouvernance)) — anomalie signalée par le ménage
Acteurs concernés
- Responsable technique
- Agent de maintenance
- Gouvernante / Réception (déclarants)
Fonctionnalités clés
- Déclaration de pannes depuis n'importe quel module (chambre, restaurant, spa...)
- Planification des interventions et suivi de leur statut
- Maintenance préventive planifiée (contrôles périodiques) et maintenance curative (panne signalée)
- Gestion des pièces détachées et des coûts d'intervention
- Historique des interventions par équipement et par chambre
Processus métier
- Un incident est déclaré (par la gouvernante, la réception ou un client) et génère un ticket priorisé.
- Le responsable technique affecte l'intervention à un agent disponible.
- L'agent clôture le ticket en renseignant la nature de l'intervention, le temps passé et les pièces utilisées.
- La chambre repasse automatiquement en statut disponible une fois l'intervention validée.
Règles de gestion
- Une chambre en panne critique (sécurité, hygiène) est automatiquement bloquée à la vente jusqu'à résolution.
- La maintenance préventive planifiée ne peut être reportée indéfiniment sans validation managériale.

### Module 17 — Gestion du minibar
Suivre l'inventaire, la consommation et la facturation automatique des produits du minibar.
Modules liés : Module 2 (Gestion des chambres (Room Management)) — chambre concernée  •  Module 30 (Facturation) — imputation sur le folio  •  Module 34 (Stocks) — décrément du stock
Acteurs concernés
- Femme/valet de chambre
- Réceptionniste
- Client
Fonctionnalités clés
- Inventaire des produits par chambre
- Constatation de la consommation lors du contrôle de chambre
- Réapprovisionnement et suivi des stocks
- Facturation automatique sur le folio du client dès la consommation constatée
Processus métier
- À chaque contrôle de chambre, la consommation est relevée par rapport à l'inventaire de référence.
- Les articles consommés sont automatiquement imputés sur le folio du client concerné.
- Le stock d'établissement est décrémenté et une alerte de réapprovisionnement est déclenchée si nécessaire.
Règles de gestion
- Une consommation minibar constatée après le départ du client doit pouvoir être facturée a posteriori si une garantie est encore active.

### Module 18 — Blanchisserie
Gérer le traitement du linge de l'hôtel et du linge client, en interne ou via un prestataire externe.
Modules liés : Module 30 (Facturation) — imputation sur le folio
Acteurs concernés
- Gouvernante
- Prestataire blanchisserie externe
- Client
Fonctionnalités clés
- Distinction linge hôtel (draps, serviettes) / linge client (pressing)
- Suivi des cycles de traitement et des délais
- Facturation du service de pressing client sur le folio
- Gestion du prestataire externe (bons de commande, suivi qualité)
Processus métier
- Une demande de pressing client est enregistrée avec le détail des articles et le délai souhaité.
- Le linge est envoyé en traitement (interne ou prestataire) puis retourné à la chambre.
- La prestation est facturée automatiquement sur le folio du client.
Règles de gestion
- Un article de pressing perdu ou endommagé suit une procédure de dédommagement définie contractuellement.

## 8. RESTAURATION & SERVICES ANNEXES
Cette partie couvre l'ensemble des points de vente et services additionnels qui contribuent au chiffre d'affaires non-hébergement de l'établissement.

### Module 19 — Restaurant / Bar (Point de Vente)
Gérer les commandes, l'encaissement et la facturation des points de restauration de l'établissement.
Modules liés : Module 14 (Check-in / Check-out) — report sur folio résident  •  Module 30 (Facturation) — facturation  •  Module 34 (Stocks) — consommation de stock
Acteurs concernés
- Serveur
- Cuisine / Bar
- Client
- Comptabilité
Fonctionnalités clés
- Gestion des menus, des tables et des commandes
- Multivente : gestion simultanée de plusieurs ventes ouvertes en parallèle (plusieurs tables, comptoirs ou tickets à emporter), chacune indépendante jusqu'à son encaissement
- Transmission des commandes en cuisine et au bar
- Encaissement direct ou report sur le folio de la chambre du client
- Gestion des offres et menus spéciaux (petit-déjeuner inclus, forfaits demi-pension)
Processus métier
- Le serveur ouvre une vente (table, comptoir ou ticket) et enregistre la commande, transmise automatiquement en cuisine/bar.
- Plusieurs ventes peuvent rester ouvertes simultanément sur le même point de vente sans interférer entre elles ; le serveur bascule librement de l'une à l'autre.
- En fin de service, chaque vente est réglée indépendamment, directement ou imputée sur le folio si le client est résident.
- Les ventes du point de restauration alimentent le reporting financier consolidé de l'établissement.
Règles de gestion
- Un report sur folio n'est possible que pour un client résident avec une garantie active.
- Les repas inclus dans un forfait ne génèrent pas de facturation supplémentaire, sauf dépassement du forfait.
- Deux ventes ouvertes en parallèle ne peuvent jamais partager les mêmes lignes de commande ; chaque vente conserve un identifiant et un total indépendants jusqu'à son encaissement.

### Module 20 — Room Service
Permettre au client de commander depuis sa chambre et suivre la préparation et la livraison de sa commande.
Modules liés : Module 19 (Restaurant / Bar (Point de Vente)) — préparation en cuisine  •  Module 30 (Facturation) — facturation
Acteurs concernés
- Client
- Service étage
- Cuisine
Fonctionnalités clés
- Commande via TV interactive, application mobile, téléphone ou QR code
- Suivi de la préparation et de la livraison
- Facturation automatique sur le folio
Processus métier
- Le client passe commande depuis un canal de son choix, la commande est transmise à la cuisine.
- La livraison en chambre est confirmée puis la commande est facturée sur le folio.
Règles de gestion
- Une commande room service au-delà des horaires de service doit être signalée comme indisponible au client.

### Module 21 — Spa, Piscine & Salle de sport
Gérer la réservation et la facturation des espaces bien-être et sportifs de l'établissement.
Modules liés : Module 30 (Facturation) — facturation
Acteurs concernés
- Client
- Praticien / Coach
- Réceptionniste
Fonctionnalités clés
- Réservation de créneaux (soins, coaching, accès piscine)
- Gestion des abonnements pour la clientèle locale (hors résidents)
- Catalogue de soins et de prestations avec durée et tarif
- Facturation sur folio pour les résidents, encaissement direct pour les externes
Processus métier
- Le client réserve un créneau selon les disponibilités du praticien ou de l'équipement.
- La prestation est réalisée puis facturée automatiquement selon le profil du client (résident ou externe).
Règles de gestion
- Un abonnement externe est distinct d'un folio d'hébergement et suit son propre cycle de facturation.

### Module 22 — Salles de conférence
Gérer la disponibilité, la réservation et la facturation des espaces de réunion et de séminaire.
Modules liés : Module 23 (Gestion des événements) — rattachement à un événement  •  Module 30 (Facturation) — facturation
Acteurs concernés
- Commercial MICE
- Client entreprise
- Service technique / restauration
Fonctionnalités clés
- Calendrier de disponibilité des salles
- Configuration de la disposition (théâtre, U, banquet...) et du matériel requis
- Gestion des pauses café et prestations annexes
- Devis et facturation globale de la prestation
Processus métier
- Une demande de réservation de salle est qualifiée (dates, disposition, effectif, matériel, restauration).
- Un devis est émis puis, après validation, la salle est bloquée sur le calendrier.
- La prestation réalisée est facturée avec le détail des services associés.
Règles de gestion
- Une salle bloquée sur devis non confirmé doit être libérée automatiquement après un délai paramétrable.

### Module 23 — Gestion des événements
Piloter l'organisation d'événements (mariages, séminaires, réceptions) impliquant plusieurs services de l'hôtel.
Modules liés : Module 22 (Salles de conférence) — réservation de salle  •  Module 19 (Restaurant / Bar (Point de Vente)) — prestation traiteur  •  Module 30 (Facturation) — facturation consolidée
Acteurs concernés
- Chef de projet événementiel
- Client organisateur
- Cuisine, Restauration, Housekeeping
Fonctionnalités clés
- Fiche événement centralisant planning, menus, personnel mobilisé et espaces réservés
- Coordination multi-services (restauration, ménage, technique)
- Devis et facturation globale de l'événement
Processus métier
- Le chef de projet crée l'événement et associe les ressources nécessaires (salles, menus, personnel).
- Chaque service concerné reçoit son plan de charge pour le jour J.
- La facturation finale consolide l'ensemble des prestations effectivement fournies.
Règles de gestion
- Un événement ne peut être confirmé que si l'ensemble des ressources critiques (salle, personnel clé) sont disponibles simultanément.

## 9. RELATION CLIENT & FIDÉLISATION
Cette partie constitue le cœur différenciant de la plateforme : la connaissance fine du client (Guest 360°), sa fidélisation et la gestion de sa satisfaction.

### Module 24 — CRM Hôtelier & Customer Data Platform (CDP)
Centraliser l'ensemble des informations et de l'historique de chaque client au sein d'une fiche unique, puis dépasser le simple stockage pour comprendre et anticiper ses comportements (approche CDP).
Modules liés : Module 9 (Réservations (Booking Management)) — vérification liste noire  •  Module 14 (Check-in / Check-out) — alerte au check-in, préférences  •  Module 25 (Préférences client (Guest Preferences)) — préférences détaillées  •  Module 26 (Programme de fidélité) — niveau de fidélité  •  Module 38 (Marketing Automation) — segments et workflows marketing
Acteurs concernés
- Réceptionniste
- Service commercial
- Service marketing
- Client
Fonctionnalités clés
- Identité, nationalité, langues parlées, profession, société et contacts
- Historique complet des séjours, dépenses, chambres occupées
- Historique des incidents, avis laissés et paiements effectués
- Fusion de doublons et dédoublonnage des fiches client
- Ingestion comportementale : fréquence de visite, saisonnalité (ex : vient chaque Noël), dépense moyenne par service, catégorie de chambre habituelle
- Segmentation dynamique de la base client selon des critères combinés (comportement, valeur, fidélité)
- Scoring de propension (probabilité de revenir, probabilité de dépenser davantage) utilisé pour déclencher des actions ciblées
- Statut « liste noire » (blacklist) sur la fiche client, avec motif obligatoire, date et auteur du signalement
Processus métier
- Une fiche client est créée ou retrouvée automatiquement lors de la réservation.
- Chaque séjour, dépense et interaction vient enrichir automatiquement l'historique et le profil comportemental de la fiche.
- Le profil comportemental est recalculé périodiquement pour ajuster le segment et le score de propension du client.
- Un segment ou un score peut déclencher une action automatique (voir Module 38, Marketing Automation), par exemple une proposition de surclassement pour un client à forte valeur.
- Un utilisateur habilité peut signaler un client en liste noire avec un motif ; ce statut déclenche une alerte bloquante dans les Modules 9 (Réservations) et 13 (Check-in) jusqu'à validation managériale.
Règles de gestion
- Une même personne physique ne doit avoir qu'une seule fiche client active par établissement (dédoublonnage).
- L'historique client est visible par tout établissement du groupe si la consolidation Guest 360° est activée.
- Un score ou un segment comportemental reste une aide à la décision : il n'engage jamais automatiquement de dépense (remise, surclassement) sans validation d'un utilisateur habilité.
- Le statut liste noire ne peut être positionné ou levé que par un profil disposant du droit correspondant, et reste tracé dans le journal d'audit (Module 4).

### Module 25 — Préférences client (Guest Preferences)
Mémoriser automatiquement les préférences du client afin d'offrir une expérience personnalisée à chaque séjour.
Modules liés : Module 24 (CRM Hôtelier & Customer Data Platform (CDP)) — rattachée à la fiche client  •  Module 14 (Check-in / Check-out) — préparation de la chambre
Acteurs concernés
- Réceptionniste
- Gouvernante
- Client
Fonctionnalités clés
- Préférences de literie (fermeté d'oreiller, type de lit), de température, de boisson, d'alimentation (allergies, régimes)
- Préférences de chambre (étage, vue, proximité de l'ascenseur, calme)
- Préférences de communication (langue, canal préféré) et dates importantes (anniversaire)
- Restitution automatique des préférences à la réception dès l'identification du client à une nouvelle réservation
Processus métier
- Les préférences sont enregistrées lors d'un séjour (déclaratif ou observé) et associées à la fiche client.
- Lors d'une nouvelle réservation, la réception visualise instantanément les préférences pour préparer la chambre en conséquence.
Règles de gestion
- Une allergie ou restriction alimentaire déclarée doit être visible par le service restauration avant toute commande.
- Le client doit pouvoir consulter et corriger ses propres préférences via le self-service.

### Module 26 — Programme de fidélité
Récompenser la fidélité des clients récurrents et encourager la réservation directe.
Modules liés : Module 24 (CRM Hôtelier & Customer Data Platform (CDP)) — fiche client  •  Module 38 (Marketing Automation) — récompenses déclenchées
Acteurs concernés
- Client
- Service marketing
- Réceptionniste
Fonctionnalités clés
- Niveaux de fidélité (Bronze, Silver, Gold, Platinum, Diamond)
- Accumulation de points selon les séjours et dépenses
- Récompenses : surclassement, nuits gratuites, coupons, avantages exclusifs par niveau
Processus métier
- Chaque séjour facturé génère des points selon les règles du programme.
- Le franchissement d'un seuil de points fait automatiquement progresser le client au niveau supérieur.
- Le client peut convertir ses points en récompense au moment de la réservation ou sur place.
Règles de gestion
- Les points ont une date d'expiration paramétrable par établissement/groupe.
- Le niveau de fidélité doit être visible par la réception pour adapter l'accueil et les attentions.

### Module 27 — Réputation & Satisfaction client
Mesurer, centraliser et exploiter la satisfaction client afin de piloter la qualité de service en continu.
Modules liés : Module 14 (Check-in / Check-out) — déclenchement de l'enquête au check-out  •  Module 24 (CRM Hôtelier & Customer Data Platform (CDP)) — historisation sur la fiche client
Acteurs concernés
- Direction qualité
- Service marketing
- Client
Fonctionnalités clés
- Enquête de satisfaction automatisée post-séjour (NPS, questionnaire qualité)
- Centralisation des avis externes (Google, TripAdvisor, Booking) au sein d'un tableau de bord unique
- Alerte en cas d'avis négatif nécessitant une réponse rapide
- Suivi de l'évolution de la note moyenne par établissement et par période
Processus métier
- Une enquête de satisfaction est envoyée automatiquement après le check-out.
- Les avis publiés sur les plateformes externes sont remontés et centralisés pour analyse.
- Un avis négatif ou une note basse déclenche une alerte vers le responsable qualité pour suivi.
Règles de gestion
- Un client ayant exprimé une insatisfaction pendant son séjour doit être identifié avant l'envoi de l'enquête de satisfaction, afin d'adapter la sollicitation.

### Module 28 — Réclamations & Service de récupération
Encadrer le traitement des réclamations clients pour transformer une expérience négative en opportunité de fidélisation.
Modules liés : Module 24 (CRM Hôtelier & Customer Data Platform (CDP)) — historisation sur la fiche client  •  Module 4 (Administration & Sécurité des accès) — traçabilité dans l'audit
Acteurs concernés
- Réceptionniste
- Responsable qualité
- Client
Fonctionnalités clés
- Enregistrement structuré d'une réclamation (nature, gravité, service concerné)
- Suivi du traitement jusqu'à résolution (ticketing dédié)
- Historisation de la réclamation sur la fiche client (Guest 360°)
- Association d'un geste commercial (remise, nuit offerte) au dossier de réclamation
Processus métier
- La réclamation est enregistrée dès sa réception, quel que soit le canal (sur place, téléphone, avis en ligne).
- Elle est qualifiée par gravité et affectée au service responsable pour traitement.
- La résolution et le geste commercial éventuel sont tracés et rattachés à la fiche client.
Règles de gestion
- Toute réclamation grave (sécurité, hygiène) doit être remontée immédiatement à la direction d'établissement.
- Un geste commercial accordé doit rester dans les limites définies par la politique de l'établissement, sauf validation managériale supérieure.

### Module 29 — Self-service client (Guest App / Portail)
Offrir au client une autonomie croissante sur son séjour tout en réduisant la charge opérationnelle de la réception.
Modules liés : Module 9 (Réservations (Booking Management)) — check-in en ligne pré-arrivée  •  Module 25 (Préférences client (Guest Preferences)) — consultation des préférences
Acteurs concernés
- Client
- Réceptionniste (supervision)
Fonctionnalités clés
- Check-in en ligne avant l'arrivée (formulaire, pièce d'identité, signature)
- Clé mobile / accès chambre dématérialisé
- Portail client : consultation de la facture en cours, des préférences, demande de services
- Chat ou assistant conversationnel pour les demandes courantes
Processus métier
- Le client complète son check-in en ligne avant son arrivée, réduisant le temps de formalités à la réception.
- Le client suit ses consommations en temps réel et peut solliciter des services depuis le portail.
- À l'approche du départ, le client peut initier un check-out express depuis l'application.
Règles de gestion
- Le check-in en ligne ne dispense pas du contrôle d'identité requis par la réglementation locale à l'arrivée physique.

## 10. FINANCE & COMPTABILITÉ
Cette partie couvre l'ensemble du cycle financier de l'établissement, de l'encaissement quotidien à la comptabilité générale, en passant par les achats et la gestion des stocks.

### Module 30 — Facturation
Émettre des factures conformes et complètes, intégrant l'ensemble des consommations et obligations fiscales du séjour.
Modules liés : Module 14 (Check-in / Check-out) — folio du séjour  •  Module 6 (Configuration & Paramétrage avancé) — taxes et numérotation  •  Module 12 (Gestion commerciale (Agences, TO, Entreprises)) — compte city ledger  •  Module 31 (Caisse) — encaissement  •  Module 32 (Comptabilité générale) — écritures comptables
Acteurs concernés
- Réceptionniste
- Comptabilité
- Client
- Entreprise partenaire (city ledger)
Fonctionnalités clés
- Édition de factures, avoirs et factures proforma
- Facturation globale du séjour ou facturation ventilée par service consommé (hébergement, restauration, spa, blanchisserie...), au choix du client ou de l'établissement
- Calcul automatique de la taxe de séjour (par nuitée et par personne, avec gestion des exonérations)
- Gestion de la TVA et des taxes locales selon la juridiction
- Paiements multiples et paiement différé (city ledger pour comptes entreprises)
- Gestion des créances clients : suivi des soldes impayés après départ, statut de recouvrement, relances programmées
- Gestion multi-devises pour la clientèle internationale
Processus métier
- Chaque consommation du séjour est imputée sur le folio du client en temps réel.
- À la clôture du séjour, le client choisit une facture consolidée unique ou plusieurs factures ventilées par service, chacune avec le détail des taxes applicables.
- Pour les comptes entreprises en city ledger, la facture est adressée avec un délai de paiement contractuel plutôt qu'un encaissement immédiat.
- Un solde resté impayé après le départ du client est automatiquement basculé en créance et suit un processus de relance jusqu'à son recouvrement ou sa passation en perte.
Règles de gestion
- La taxe de séjour est calculée automatiquement selon les règles locales (âge, statut de résidence) et ne peut être omise.
- Un compte city ledger ne peut dépasser la limite de crédit accordée sans validation de la direction financière.
- Un avoir doit systématiquement référencer la facture d'origine qu'il corrige.
- La somme des factures ventilées par service doit toujours être strictement égale au montant total du folio consolidé.
- Une créance ne peut être passée en perte (annulée) que par un profil disposant du droit financier correspondant, avec motif obligatoire.

### Module 31 — Caisse
Encadrer les opérations d'encaissement quotidien et leur contrôle rigoureux.
Modules liés : Module 30 (Facturation) — règlement des factures  •  Module 32 (Comptabilité générale) — rapprochement comptable
Acteurs concernés
- Réceptionniste / Caissier
- Comptabilité
- Direction
Fonctionnalités clés
- Ouverture et fermeture de caisse avec fond de caisse déclaré
- Contrôle de caisse en fin de service et déclaration des écarts
- Historique complet des mouvements de caisse
Processus métier
- Le caissier ouvre la caisse en début de service avec un montant de fond déclaré.
- En fin de service, la caisse est comptée et comparée au solde théorique du système.
- Tout écart est déclaré et justifié, avec validation managériale si le seuil est dépassé.
Règles de gestion
- Un écart de caisse supérieur au seuil paramétré doit être obligatoirement justifié et validé par un responsable.

### Module 32 — Comptabilité générale
Assurer la tenue comptable conforme et la production des états financiers nécessaires au pilotage et aux obligations légales.
Modules liés : Module 30 (Facturation) — factures  •  Module 31 (Caisse) — caisse  •  Module 33 (Achats) — factures fournisseurs
Acteurs concernés
- Comptable
- Directeur financier
- Commissaire aux comptes / expert-comptable
Fonctionnalités clés
- Journal, grand livre, balance comptable
- Suivi des comptes clients et fournisseurs
- Rapprochement bancaire
- Gestion des immobilisations et des budgets prévisionnels
- Export vers les logiciels comptables externes
Processus métier
- Les opérations de facturation, caisse et achats sont automatiquement déversées en comptabilité selon un plan comptable paramétré.
- Un rapprochement bancaire périodique valide la cohérence entre les mouvements comptables et bancaires.
- Les états financiers (journal, grand livre, balance) sont générés à la demande ou en fin de période.
Règles de gestion
- Aucune écriture comptable validée ne peut être supprimée ; seule une écriture de correction peut être passée.
- Le plan comptable appliqué doit rester cohérent avec la réglementation du pays d'exploitation.

### Module 33 — Achats
Encadrer le cycle d'approvisionnement de l'établissement, de la demande d'achat au règlement fournisseur.
Modules liés : Module 34 (Stocks) — réception en stock  •  Module 6 (Configuration & Paramétrage avancé) — workflow de validation  •  Module 32 (Comptabilité générale) — règlement fournisseur
Acteurs concernés
- Responsable achats
- Chefs de service (demandeurs)
- Fournisseurs
- Comptabilité
Fonctionnalités clés
- Demandes d'achat internes par service
- Émission de bons de commande fournisseurs
- Contrôle de réception des marchandises
- Rapprochement facture / bon de commande / réception avant règlement
Processus métier
- Un service émet une demande d'achat qui est validée selon un circuit d'approbation.
- Un bon de commande est transmis au fournisseur retenu.
- La réception de la marchandise est contrôlée par rapport au bon de commande.
- La facture fournisseur est rapprochée de la commande et de la réception avant mise en règlement.
Règles de gestion
- Aucun règlement fournisseur ne peut être déclenché sans rapprochement conforme entre commande, réception et facture (contrôle des trois voies).

### Module 34 — Stocks
Suivre les niveaux de stock des différents magasins de l'établissement (F&B, consommables, minibar) et prévenir les ruptures.
Modules liés : Module 33 (Achats) — réapprovisionnement  •  Module 17 (Gestion du minibar) — consommation minibar  •  Module 19 (Restaurant / Bar (Point de Vente)) — consommation restaurant
Acteurs concernés
- Économe / Responsable stock
- Chefs de service
- Comptabilité
Fonctionnalités clés
- Gestion multi-magasins (cuisine, bar, housekeeping, technique...)
- Inventaires périodiques et mouvements d'entrée/sortie
- Valorisation du stock
- Alertes de seuil bas et de rupture
Processus métier
- Chaque sortie de stock (consommation, transfert) est enregistrée et vient décrémenter l'inventaire du magasin concerné.
- Un inventaire périodique permet de recaler le stock théorique sur le stock réel constaté.
- Le franchissement d'un seuil bas déclenche une alerte de réapprovisionnement vers les achats.
Règles de gestion
- Un écart d'inventaire au-delà d'un seuil paramétré doit être justifié avant validation.

## 11. RESSOURCES HUMAINES
Cette partie couvre la gestion du personnel, indispensable au bon fonctionnement d'un établissement fortement dépendant de sa main-d'œuvre.

### Module 35 — Ressources humaines
Gérer les collaborateurs de l'établissement : contrats, plannings, présence et évaluation.
Modules liés : Module 15 (Housekeeping (Gouvernance)) — planning housekeeping  •  Module 4 (Administration & Sécurité des accès) — comptes utilisateurs
Acteurs concernés
- Responsable RH
- Chefs de service
- Employés
Fonctionnalités clés
- Dossiers employés et contrats de travail
- Gestion des congés et absences
- Suivi de présence / pointage
- Plannings par service (réception, housekeeping, restauration...)
- Évaluations périodiques de performance
- Interface avec la paie (préparation des éléments variables)
Processus métier
- Le planning de chaque service est établi selon l'activité prévisionnelle (taux d'occupation, événements).
- Les absences et congés sont demandés, validés puis répercutés automatiquement sur le planning.
- Les éléments variables de paie (heures supplémentaires, primes) sont consolidés en fin de période.
Règles de gestion
- Un planning ne peut être validé s'il ne couvre pas l'effectif minimum requis par service selon l'activité prévue.
- Un congé ne peut être posé sur une période où l'employé est déjà planifié sans régularisation préalable.

## 12. SÛRETÉ, CONFORMITÉ & RSE
Cette partie regroupe les enjeux de sécurité physique, de conformité réglementaire et de responsabilité sociétale, de plus en plus déterminants dans le choix d'un établissement.

### Module 36 — Sécurité physique
Assurer la sûreté des personnes et des biens au sein de l'établissement.
Modules liés : Module 4 (Administration & Sécurité des accès) — journal d'audit
Acteurs concernés
- Responsable sécurité
- Réceptionniste
- Client
Fonctionnalités clés
- Gestion des badges et droits d'accès physiques
- Historique des accès aux zones sensibles
- Suivi des incidents de sécurité
- Registre des objets trouvés
Processus métier
- Un incident de sécurité est déclaré, qualifié et suivi jusqu'à sa clôture.
- Un objet trouvé est enregistré avec ses caractéristiques et sa localisation, dans l'attente d'une réclamation par le propriétaire.
Règles de gestion
- Un incident de sécurité grave doit être remonté immédiatement à la direction, indépendamment du circuit standard de ticketing.

### Module 37 — RSE & Développement durable
Suivre et valoriser l'engagement environnemental et social de l'établissement, critère de plus en plus déterminant pour la clientèle et les certifications.
Modules liés : Module 1 (Gestion des établissements) — reporting par établissement  •  Module 40 (Business Intelligence & Reporting) — consolidation RSE groupe
Acteurs concernés
- Direction générale
- Responsable RSE / QHSE
- Client
Fonctionnalités clés
- Suivi des consommations d'eau et d'énergie par établissement
- Suivi des certifications environnementales (Green Key, Ecolabel...)
- Option client « je refuse le changement de linge quotidien » avec valorisation de l'impact
- Reporting RSE consolidé pour le groupe
Processus métier
- Les consommations d'eau et d'énergie sont relevées périodiquement et consolidées par établissement puis par groupe.
- Le choix du client de limiter le changement de linge est enregistré et respecté par le housekeeping.
Règles de gestion
- Une certification environnementale affichée doit être adossée à un justificatif valide et à jour dans le système documentaire.

## 13. PILOTAGE, INTELLIGENCE & COMMUNICATION
Cette dernière partie regroupe les modules transverses qui permettent de piloter la performance globale, d'automatiser la relation client, d'exploiter l'intelligence artificielle et de fluidifier la coordination entre services.

### Module 38 — Marketing Automation
Communiquer avec la clientèle de façon ciblée et déclencher automatiquement des actions marketing en réaction au comportement du client, sans intervention manuelle répétée.
Modules liés : Module 24 (CRM Hôtelier & Customer Data Platform (CDP)) — segments comportementaux  •  Module 26 (Programme de fidélité) — récompenses de fidélité
Acteurs concernés
- Service marketing
- Client
Fonctionnalités clés
- Campagnes email, SMS et WhatsApp
- Gestion de coupons et offres promotionnelles
- Segmentation de la base client selon critères (fidélité, historique, préférences, score comportemental issu du Module 24)
- Workflows déclencheurs configurables de type « si... alors... » sans développement spécifique
- Déclencheurs types : date anniversaire, récurrence saisonnière (ex : client qui séjourne chaque Noël), inactivité prolongée (ex : pas revenu depuis 8 mois), passage à un statut VIP
Processus métier
- Un segment de clients est défini selon des critères précis (ex : clients Gold n'ayant pas séjourné depuis 12 mois).
- Un workflow est configuré : condition de déclenchement, délai, action à exécuter (envoi d'un coupon, alerte à la réception pour un geste d'attention).
- Le workflow s'exécute automatiquement dès qu'un client remplit la condition définie, sans action manuelle du service marketing.
- Les résultats de la campagne ou du workflow (ouverture, conversion) sont suivis et alimentent le reporting marketing.
Règles de gestion
- Aucune communication marketing ne peut être envoyée à un client n'ayant pas donné son consentement explicite (conformité RGPD).
- Un workflow automatique déclenchant un avantage financier (surclassement, bouteille offerte) doit respecter les limites définies dans le Module 6 (Configuration), au-delà desquelles une validation managériale reste requise.

### Module 39 — Gestion documentaire
Centraliser et sécuriser l'ensemble des documents de l'établissement et des clients.
Modules liés : Module 4 (Administration & Sécurité des accès) — conformité et conservation  •  Module 30 (Facturation) — archivage des factures
Acteurs concernés
- Réceptionniste
- Responsable RH
- Comptabilité
Fonctionnalités clés
- Classement des contrats, passeports, factures et documents RH
- Archivage conforme aux durées légales de conservation
- Signature électronique intégrée
Processus métier
- Un document est déposé et classé automatiquement selon sa catégorie et l'entité concernée (client, employé, fournisseur).
- Un document arrivant à échéance de conservation légale est proposé à l'archivage ou à la suppression.
Règles de gestion
- Les documents d'identité clients sont soumis aux mêmes règles de protection et de durée de conservation que les autres données personnelles (voir Module 4).

### Module 40 — Business Intelligence & Reporting
Fournir aux dirigeants une vision claire et consolidée de la performance de l'établissement et du groupe.
Modules liés : Module 1 (Gestion des établissements) — consolidation multi-établissements  •  agrège les indicateurs de tous les modules opérationnels
Acteurs concernés
- Direction générale
- Revenue Manager
- Direction financière
- Siège (groupe)
Fonctionnalités clés
- Tableaux de bord : taux d'occupation, ADR, RevPAR, GOPPAR
- Chiffre d'affaires par service (hébergement, restauration, spa...)
- Répartition des ventes par canal (direct, OTA, agences)
- Rentabilité par catégorie de chambre, performance des employés
- Consolidation multi-établissements pour les groupes (par ville, pays, marque)
Processus métier
- Les données opérationnelles et financières de chaque établissement alimentent automatiquement les tableaux de bord.
- Le siège d'un groupe accède à une vue consolidée agrégeant plusieurs établissements selon les droits accordés.
Règles de gestion
- Un indicateur consolidé au niveau groupe doit toujours pouvoir être détaillé jusqu'à l'établissement d'origine (traçabilité de la donnée).

### Module 41 — Notifications & Workflow
Automatiser les alertes entre services afin de fluidifier la coordination opérationnelle.
Modules liés : Module 7 (Gestion des abonnements & facturation SaaS (Super Admin)) — quotas de notifications  •  déclenché par un événement de tout module
Acteurs concernés
- Tous les services opérationnels
Fonctionnalités clés
- Alertes automatiques : chambre prête, check-in imminent, check-out en retard, facture impayée, maintenance programmée, VIP attendu, anniversaire client, seuil de stock atteint
- Diffusion multicanal : email, SMS, WhatsApp, notification push, notification interne
Processus métier
- Un événement métier (ex : changement de statut de chambre) déclenche automatiquement la notification vers le ou les services concernés.
- Chaque utilisateur configure ses préférences de canal de réception selon le type d'alerte.
Règles de gestion
- Une alerte critique (sécurité, VIP, facture impayée) ne peut pas être désactivée par l'utilisateur, seulement son canal de réception.

### Module 42 — Intelligence Artificielle
Exploiter les données de la plateforme pour assister la prise de décision et automatiser certaines tâches, en priorisant les cas d'usage à retour sur investissement démontré plutôt qu'en couvrant tous les cas d'usage possibles dès la première version.
Modules liés : Module 8 (Tarification & Revenue Management) — recommandation tarifaire  •  Module 24 (CRM Hôtelier & Customer Data Platform (CDP)) — scoring comportemental  •  Module 29 (Self-service client (Guest App / Portail)) — assistant conversationnel
Acteurs concernés
- Revenue Manager
- Direction
- Service marketing
- Client (assistant conversationnel)
Fonctionnalités clés
- Prioritaires pour la première version :
- — Tarification dynamique assistée : prévision d'occupation et recommandation de prix, avec explication de la recommandation
- — Assistant conversationnel client : réponses aux questions fréquentes, demandes de services courantes, disponible en self-service (Module 29)
- — Scoring et segmentation comportementale du client, au service du Module 24 (CDP) et du Module 38 (Marketing Automation)
- Roadmap pour des versions ultérieures, une fois les cas d'usage prioritaires validés :
- — Optimisation des tournées de ménage (Module 15)
- — Prévision des besoins d'achats et de stocks (Modules 33-34)
- — Détection de fraude sur les paiements
- — Assistance à la réponse aux avis en ligne (Module 27)
Processus métier
- Le système calcule une recommandation (ex : ajuster le tarif de la catégorie Deluxe à J+10 compte tenu de la demande prévisionnelle).
- La recommandation est présentée au Revenue Manager avec les facteurs qui la justifient.
- Le Revenue Manager valide, ajuste ou rejette la recommandation ; son choix vient réentraîner le système au fil du temps.
- Une recommandation validée est appliquée automatiquement dans le Module 8 (Tarification).
Règles de gestion
- Aucune décision tarifaire ou opérationnelle générée par l'intelligence artificielle n'est appliquée automatiquement sans validation humaine dans cette première version : l'IA reste une aide à la décision, pas une automatisation totale.
- Toute recommandation de l'IA doit être accompagnée d'une explication compréhensible par un utilisateur non technique.
- Les fonctionnalités listées en roadmap ne sont pas engagées dans le périmètre de la première version ; elles seront réévaluées selon les résultats obtenus sur les cas d'usage prioritaires.

## 14. Conclusion & prochaines étapes
Cet ERP doit être conçu comme une plateforme modulaire, où chaque module peut être activé ou désactivé selon la taille et les besoins de l'établissement (hôtel indépendant, résidence, ou grande chaîne multi-marques). Il devra offrir un haut niveau de personnalisation, une architecture multi-tenant sécurisée, et une ouverture facile vers l'écosystème numérique de chaque hôtel (paiement, serrures connectées, IPTV, etc.).
Une attention particulière devra être maintenue tout au long de la conception sur la connaissance client (Guest 360°) : centralisation de l'historique des séjours, des préférences, des habitudes de consommation, des interactions et du niveau de fidélité. Cette mémoire opérationnelle constitue un facteur déterminant de satisfaction, de fidélisation et de différenciation concurrentielle.

### Prochaines étapes suggérées
- Validation de ce cahier des charges fonctionnel par l'ensemble des parties prenantes métier.
- Priorisation des modules pour un éventuel découpage en phases (MVP puis extensions).
- Rédaction détaillée par module : écrans attendus, parcours utilisateurs, modèle de données fonctionnel.
- Rédaction du cahier des charges technique (architecture, choix technologiques, sécurité applicative).
Document rédigé à titre de vue d'ensemble fonctionnelle. Chaque module pourra faire l'objet d'un approfondissement dédié selon les priorités du projet.

