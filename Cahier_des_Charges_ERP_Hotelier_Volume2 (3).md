# **CAHIER DES CHARGES FONCTIONNEL** 

**VOLUME 2 Écrans attendus, Parcours utilisateurs & Modèle de données fonctionnel** 

_ERP SaaS de Gestion Hôtelière_ 

Version 1.0 — Document de travail 12 juillet 2026 _Document confidentiel — Diffusion restreinte_ 

ERP SaaS Hôtelier — Cahier des charges fonctionnel — Volume 2 

## **Sommaire** 

_2_ / _38_ 

ERP SaaS Hôtelier — Cahier des charges fonctionnel — Volume 2 

## **1. Introduction à ce volume** 

Ce document constitue le Volume 2 du cahier des charges fonctionnel de l'ERP SaaS de gestion hôtelière. Il complète le Volume 1 (vision, modules, processus métier et règles de gestion) en apportant, pour chacun des 42 modules, trois niveaux de détail supplémentaires : 

- Les écrans attendus : les interfaces nécessaires au bon fonctionnement du module, avec leur objectif. 

- Les parcours utilisateurs : des scénarios pas-à-pas décrivant comment un acteur utilise concrètement le système pour accomplir une tâche métier. 

- Le modèle de données fonctionnel : les entités métier manipulées par le module, leurs attributs clés et leurs relations, exprimés en langage courant. 

Ce volume reste volontairement non technique : le modèle de données décrit ici est conceptuel (entités et relations métier) et ne préjuge d'aucun choix de base de données, de framework ou d'architecture logicielle. Ces aspects feront l'objet d'un futur cahier des charges technique, une fois ce périmètre fonctionnel validé. 

La structure de ce volume reprend exactement l'organisation en 9 parties et 42 modules définie dans le Volume 1, afin de faciliter la navigation croisée entre les deux documents. 

_3_ / _38_ 

ERP SaaS Hôtelier — Cahier des charges fonctionnel — Volume 2 

## **2. FONDATIONS DE LA PLATEFORME** 

### **Module 1 — Gestion des établissements** 

#### **Écrans attendus** 

- **Liste des établissements —** Vue consolidée de tous les établissements du groupe avec statut (actif, en pause, archivé). 

- **Fiche établissement —** Création et édition des informations légales, coordonnées, classement, devise, taxes. 

- **Structure physique —** Arborescence bâtiments / ailes / étages, avec possibilité d'ajout et de réorganisation. 

- **Paramétrage des marques —** Gestion des marques du groupe et association des établissements à une marque. 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Création d'un nouvel établissement** 

1. L'administrateur groupe clique sur « Nouvel établissement » depuis la liste des établissements. 

2. Il renseigne la raison sociale, les informations légales, le logo et les coordonnées GPS. 

3. Il sélectionne la devise de référence, le fuseau horaire et la marque de rattachement. 

4. Il configure les taxes applicables (TVA, taxe de séjour) selon la juridiction locale. 

5. Il définit les horaires standards de check-in/check-out et le classement de l'établissement. 

6. Il déclare la structure physique : bâtiments, ailes, étages. 

7. Le système valide que les champs obligatoires (devise, taxes) sont renseignés avant d'autoriser l'activation. 

8. L'établissement passe en statut « Actif » et devient disponible pour la création de chambres. 

#### **Parcours 2 — Mise en pause saisonnière d'un établissement** 

1. Le directeur d'établissement accède à la fiche établissement. 

2. Il sélectionne « Mettre en pause » et indique une période de fermeture prévisionnelle. 

3. Le système bloque automatiquement toute nouvelle réservation sur la période concernée. 

4. Les réservations déjà existantes sur cette période génèrent une alerte de traitement (relogement ou annulation). 

5. À la date de réouverture, l'établissement repasse automatiquement en statut « Actif ». 

#### **Modèle de données fonctionnel** 

**Établissement** _—  Une propriété exploitée (hôtel, résidence...) rattachée à une marque et à un groupe._ 

   - **Attributs clés :** Raison sociale • Classement (étoiles) • Devise de référence • Fuseau horaire • Statut (actif/pause/archivé) • Horaires standards check-in/check-out 

   - **Relations :** Un établissement appartient à une marque ; Un établissement possède plusieurs bâtiments ; Un établissement applique un ou plusieurs régimes de taxes 

- **Marque** _—  Enseigne commerciale regroupant un ou plusieurs établissements partageant une charte et des standards communs._ 

**Attributs clés :** Nom de la marque • Charte graphique • Standards de service associés 

**Relations :** Une marque appartient à un groupe ; Une marque regroupe plusieurs établissements 

- **Bâtiment / Aile / Étage** _—  Subdivisions physiques d'un établissement, structurant l'emplacement des chambres._ **Attributs clés :** Nom / numéro • Niveau hiérarchique (bâtiment > aile > étage) 

   - **Relations :** Un bâtiment appartient à un établissement ; Un étage appartient à une aile ou à un bâtiment ; Un étage contient plusieurs chambres 

### **Module 2 — Gestion des chambres (Room Management)** 

#### **Écrans attendus** 

- **Plan des chambres (Room Rack) —** Vue temps réel du statut de chaque chambre, avec code couleur par état. 

_4_ / _38_ 

ERP SaaS Hôtelier — Cahier des charges fonctionnel — Volume 2 

- **Cartographie interactive —** Plan par bâtiment/étage avec statut visuel en temps réel, cliquable vers la fiche chambre. 

- **Room List —** Liste consolidée et imprimable de l'état de toutes les chambres à un instant T. 

- **Fiche chambre —** Détail complet d'une chambre : caractéristiques, équipements, historique. 

- **Changement de statut —** Action rapide pour faire passer une chambre d'un statut à un autre (ex : sale → en nettoyage). 

- **Blocage de chambre —** Formulaire de blocage manuel avec motif et durée prévisionnelle. 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Suivi du statut d'une chambre au fil de la journée** 

1. Le réceptionniste consulte le plan des chambres ou la cartographie en début de service et repère les chambres à préparer. 

2. Après le check-out d'un client, la chambre passe automatiquement du statut « Occupée » à « Sale ». 

3. La gouvernante affecte la chambre à un agent de ménage depuis le module Housekeeping. 

4. Une fois le ménage terminé, l'agent fait passer la chambre en statut « En nettoyage terminé, à inspecter ». 

5. La gouvernante inspecte et valide, la chambre repasse en statut « Libre / propre ». 

6. La chambre redevient disponible à l'attribution pour une nouvelle arrivée. 

#### **Parcours 2 — Blocage d'une chambre pour raison technique** 

1. Un agent de maintenance signale une panne sur une chambre occupée ou libre. 

2. Le responsable technique bloque la chambre avec un motif et une date de retour prévisionnelle. 

3. La chambre est automatiquement retirée du stock vendable et n'apparaît plus disponible en réservation. 

4. Une fois l'intervention terminée et validée, la chambre repasse en statut « Libre » ou « Sale » selon son état. 

#### **Parcours 3 — Édition de la Room List pour le briefing d'équipe** 

1. Le chef de réception ouvre l'écran Room List en début de shift. 

2. La liste consolide en temps réel le numéro, le statut, le client et les remarques de chaque chambre. 

3. La liste est imprimée ou partagée à l'écran lors du briefing avec la gouvernante et la direction. 

#### **Modèle de données fonctionnel** 

**Chambre** _—  Unité d'hébergement physique, associée à une catégorie commerciale et à un statut opérationnel._ **Attributs clés :** Numéro • Étage • Superficie • Capacité • Type et nombre de lits • Statut courant • Liste des équipements 

**Relations :** Une chambre appartient à un étage ; Une chambre appartient à une catégorie (Module 3) ; Une chambre est associée à un historique d'occupations et d'incidents 

**Historique de chambre** _—  Journal chronologique des événements survenus sur une chambre (occupations, incidents, interventions)._ 

**Attributs clés :** Date/heure de l'événement • Type d'événement • Auteur de l'action 

**Relations :** Un historique est rattaché à une chambre ; Un événement peut référencer une réservation, un incident ou une intervention 

### **Module 3 — Types de chambres & catégories** 

#### **Écrans attendus** 

- **Liste des catégories —** Vue de toutes les catégories définies avec tarif de base et nombre de chambres associées. 

- **Fiche catégorie —** Description commerciale, photos, équipements type, capacité et tarif de base. 

- **Association chambres ↔ catégorie —** Interface de rattachement des chambres physiques à une catégorie. 

#### **Parcours utilisateurs** 

_5_ / _38_ 

ERP SaaS Hôtelier — Cahier des charges fonctionnel — Volume 2 

#### **Parcours 1 — Création d'une nouvelle catégorie de chambre** 

1. Le directeur commercial crée une nouvelle catégorie (ex : Suite Junior). 

2. Il renseigne la description commerciale, les photos et les équipements types. 

3. Il définit la capacité standard et le tarif de base de la catégorie. 

4. Il associe les chambres physiques concernées à cette catégorie. 

5. La catégorie devient disponible pour la construction des grilles tarifaires (Module 8). 

#### **Modèle de données fonctionnel** 

**Catégorie de chambre** _—  Regroupement commercial de chambres partageant des caractéristiques et un tarif de base communs._ 

- **Attributs clés :** Nom de la catégorie • Description commerciale • Capacité standard • Tarif de base • Photos associées 

**Relations :** Une catégorie regroupe plusieurs chambres ; Une catégorie sert de référence à une ou plusieurs grilles tarifaires 

### **Module 4 — Administration & Sécurité des accès** 

#### **Écrans attendus** 

- **Gestion des utilisateurs —** Liste des comptes utilisateurs avec rôle, établissement(s) rattaché(s) et statut. 

- **Gestion des rôles —** Définition des permissions associées à chaque rôle métier. 

- **Journal d'audit —** Consultation chronologique des actions sensibles réalisées sur la plateforme. 

- **Demandes RGPD —** Suivi des demandes de droit d'accès ou d'oubli formulées par des clients. 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Création d'un nouvel utilisateur** 

1. L'administrateur système accède à la gestion des utilisateurs et clique sur « Nouvel utilisateur ». 

2. Il renseigne l'identité, l'adresse email et sélectionne un rôle (ex : réceptionniste). 

3. Il sélectionne le ou les établissements auxquels l'utilisateur aura accès. 

4. Le système envoie une invitation à l'utilisateur pour définir son mot de passe et activer la double authentification. 

5. L'utilisateur apparaît en statut « Actif » une fois sa première connexion effectuée. 

#### **Parcours 2 — Traitement d'une demande de droit à l'oubli** 

1. Un client formule une demande de suppression de ses données personnelles. 

2. Le responsable conformité enregistre la demande dans l'écran dédié. 

3. Le système vérifie l'absence d'obligation légale de conservation (litige en cours, facture récente). 

4. La demande est validée, les données personnelles du client sont anonymisées. 

5. L'action est tracée dans le journal d'audit avec la date et l'auteur du traitement. 

#### **Modèle de données fonctionnel** 

- **Utilisateur** _—  Compte permettant à un collaborateur d'accéder à la plateforme selon un rôle défini._ **Attributs clés :** Nom • Email • Rôle • Statut (actif/suspendu) • Établissements rattachés 

   - **Relations :** Un utilisateur est associé à un ou plusieurs établissements ; Un utilisateur possède un rôle définissant ses permissions 

- **Rôle** _—  Ensemble de permissions applicables à une fonction métier (réceptionniste, comptable, gouvernante...)._ **Attributs clés :** Nom du rôle • Liste des permissions associées **Relations :** Un rôle est attribué à plusieurs utilisateurs 

- **Entrée du journal d'audit** _—  Trace d'une action sensible réalisée sur la plateforme._ **Attributs clés :** Date/heure • Utilisateur auteur • Nature de l'action • Établissement concerné 

   - **Relations :** Une entrée d'audit référence un utilisateur et une action sur une entité de la plateforme 

_6_ / _38_ 

ERP SaaS Hôtelier — Cahier des charges fonctionnel — Volume 2 

### **Module 5 — Intégrations & Écosystème (API)** 

#### **Écrans attendus** 

- **Catalogue des intégrations —** Liste des connecteurs disponibles (paiement, serrures, IPTV...) avec statut d'activation. 

- **Configuration d'une intégration —** Paramétrage des identifiants et options d'un connecteur pour un établissement donné. 

- **Journal des incidents d'intégration —** Suivi des échecs de synchronisation ou de communication avec un service tiers. 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Activation d'une passerelle de paiement pour un établissement** 

1. L'administrateur système sélectionne l'établissement concerné et accède au catalogue des intégrations. 

2. Il choisit la passerelle de paiement souhaitée et saisit les identifiants fournis par le prestataire. 

3. Il effectue un test de connexion depuis l'écran de configuration. 

4. Une fois le test validé, l'intégration passe en statut « Active » et devient utilisable en facturation et en check-in. 

#### **Modèle de données fonctionnel** 

- **Intégration** _—  Connexion configurée entre la plateforme et un service tiers (paiement, serrure connectée, IPTV...)._ **Attributs clés :** Type de service • Statut (actif/inactif) • Établissement rattaché • Date de dernière synchronisation réussie 

**Relations :** Une intégration est rattachée à un établissement ; Une intégration peut générer des incidents journalisés 

### **Module 6 — Configuration & Paramétrage avancé** 

#### **Écrans attendus** 

- **Éditeur de workflow —** Définition visuelle d'un circuit de validation (conditions, étapes, approbateurs). 

- **Paramétrage des taxes & devises —** Configuration des taux (TVA, taxe de séjour) et règles applicables par établissement. 

- **Plages tarifaires (saisons) —** Définition des périodes de l'année (plages de nuits) utilisées comme base du Revenue Management. 

- **Charte graphique client —** Personnalisation du logo, des couleurs et du thème du portail client et du moteur de réservation. 

- **Éditeur de modèles de documents —** Personnalisation des factures, contrats et fiches de police par établissement et par langue. 

- **Éditeur de modèles email/SMS —** Rédaction et prévisualisation des communications automatiques. 

- **Gestion des rôles & seuils —** Définition fine des permissions et des seuils nécessitant une validation managériale. 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Création d'un workflow de validation d'achat** 

1. L'administrateur ouvre l'éditeur de workflow et sélectionne le processus « Demande d'achat ». 

2. Il définit un seuil : toute demande supérieure à un montant donné nécessite la validation du directeur. 

3. Il enregistre le workflow, qui s'applique immédiatement aux nouvelles demandes d'achat. 

4. Une demande d'achat dépassant le seuil est automatiquement routée vers le directeur pour validation avant transmission au fournisseur. 

#### **Parcours 2 — Personnalisation du modèle de facture pour un nouvel établissement** 

1. L'administrateur sélectionne l'établissement et ouvre l'éditeur de modèles de documents. 

_7_ / _38_ 

ERP SaaS Hôtelier — Cahier des charges fonctionnel — Volume 2 

2. Il personnalise l'en-tête, le logo et les mentions légales du modèle de facture. 

3. Il prévisualise le rendu avec des données d'exemple. 

4. Il publie le modèle, qui s'applique à toutes les factures émises pour cet établissement dès validation. 

#### **Parcours 3 — Définition des plages tarifaires et de la charte graphique du moteur de réservation** 

1. L'administrateur définit les plages de nuits de l'année (ex : haute saison, basse saison) avec leurs dates de début et de fin. 

2. Ces plages deviennent immédiatement disponibles dans le module Tarification pour la construction des grilles. 

3. Le service marketing personnalise ensuite le logo, les couleurs et le thème du portail client depuis l'écran Charte graphique. 

4. Il prévisualise le rendu du moteur de réservation avant de publier les changements. 

#### **Modèle de données fonctionnel** 

**Workflow** _—  Circuit de validation configurable applicable à un type de document ou de demande._ 

**Attributs clés :** Processus concerné • Conditions de déclenchement • Étapes d'approbation • Statut (actif/inactif) **Relations :** Un workflow est rattaché à un établissement ou à un groupe ; Un workflow peut être déclenché par une demande d'achat, un geste commercial, une action marketing 

- **Plage tarifaire (saison)** _—  Période de l'année définie pour servir de base à la construction des grilles tarifaires._ **Attributs clés :** Libellé • Date de début • Date de fin 

**Relations :** Une plage tarifaire est utilisée par le module Tarification (Module 8) 

**Charte graphique** _—  Ensemble des éléments visuels (logo, couleurs, thème) appliqués au portail client et au moteur de réservation directe._ 

**Attributs clés :** Logo • Couleurs • Thème 

**Relations :** Une charte graphique est rattachée à un établissement ou une marque 

**Modèle de document / communication** _—  Gabarit personnalisable utilisé pour générer une facture, un contrat ou un email/SMS automatique._ 

**Attributs clés :** Type (facture, contrat, email, SMS) • Langue • Contenu • Statut de publication **Relations :** Un modèle est rattaché à un établissement et à une langue 

### **Module 7 — Gestion des abonnements & facturation SaaS (Super Admin)** 

#### **Écrans attendus** 

- **Catalogue des offres —** Liste des forfaits commerciaux avec modules inclus, quotas et tarifs. 

- **Fiche abonnement client —** Forfait souscrit par un groupe/établissement, statut, date de renouvellement, historique. 

- **Tableau de consommation des quotas —** Suivi en temps réel des notifications envoyées et du stockage utilisé, comparés au forfait. 

- **Facturation SaaS —** Historique des factures d'abonnement émises à chaque client, statut de paiement. 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Souscription d'un nouvel établissement à un forfait** 

1. Le Super Admin SaaS crée le compte du nouvel établissement et lui propose une période d'essai gratuit. 

2. À l'issue de l'essai, l'établissement (ou le Super Admin pour son compte) sélectionne un forfait dans le catalogue des offres. 

3. Les modules et quotas correspondants sont activés automatiquement sur la plateforme du client. 

4. Une première facture d'abonnement est générée au prorata de la période restante jusqu'à la prochaine échéance standard. 

#### **Parcours 2 — Dépassement d'un quota de notifications** 

1. La consommation de notifications d'un établissement atteint 90 % du quota inclus dans son forfait. 

_8_ / _38_ 

ERP SaaS Hôtelier — Cahier des charges fonctionnel — Volume 2 

2. Une alerte est envoyée automatiquement au client et au Super Admin SaaS. 

3. Le client choisit de passer à un forfait supérieur, appliqué immédiatement avec proratisation, ou d'accepter une facturation à l'usage au-delà du quota. 

4. La consommation continue d'être suivie jusqu'à la fin de la période de facturation en cours. 

#### **Modèle de données fonctionnel** 

**Offre / Forfait** _—  Formule commerciale proposée par l'éditeur, définissant les modules et quotas inclus._ 

- **Attributs clés :** Nom de l'offre • Modules inclus • Quota de notifications • Quota de stockage • Tarif **Relations :** Une offre peut être souscrite par plusieurs établissements ou groupes 

**Abonnement** _—  Souscription active d'un établissement ou groupe à une offre donnée._ 

- **Attributs clés :** Établissement/groupe • Offre souscrite • Statut (essai/actif/suspendu/résilié) • Date de renouvellement 

**Relations :** Un abonnement est rattaché à un établissement ou un groupe ; Un abonnement génère des factures SaaS périodiques 

**Consommation de quota** _—  Mesure de l'usage réel (notifications, stockage) d'un établissement sur la période de facturation en cours._ 

**Attributs clés :** Type de quota • Consommation actuelle • Limite du forfait 

**Relations :** Une consommation de quota est rattachée à un abonnement 

_9_ / _38_ 

ERP SaaS Hôtelier — Cahier des charges fonctionnel — Volume 2 

## **3. COMMERCIALISATION & DISTRIBUTION** 

### **Module 8 — Tarification & Revenue Management** 

#### **Écrans attendus** 

- **Grille tarifaire —** Vue calendaire des tarifs par catégorie de chambre, modifiable jour par jour. 

- **Règles de yield —** Configuration des règles d'ajustement automatique selon le taux d'occupation. 

- **Comparateur concurrentiel (rate shopping) —** Tableau de comparaison des tarifs des établissements concurrents suivis. 

- **Promotions & codes promo —** Création et suivi des offres promotionnelles et de leur période de validité. 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Ajustement tarifaire suite à une alerte de forte demande** 

1. Le Revenue Manager reçoit une alerte indiquant un taux d'occupation prévisionnel élevé à J-15. 

2. Il consulte le comparateur concurrentiel pour vérifier le positionnement tarifaire des établissements suivis. 

3. Il ajuste manuellement le tarif de la période concernée, ou active une règle de yield automatique. 

4. Le nouveau tarif est validé puis diffusé simultanément vers le moteur de réservation directe et le Channel Manager. 

5. Le Revenue Manager suit l'évolution des réservations sur les jours suivants pour valider l'effet de l'ajustement. 

#### **Parcours 2 — Création d'une promotion saisonnière** 

1. Le service commercial crée une nouvelle promotion (ex : -15 % séjour de 3 nuits minimum). 

2. Il définit la période de validité, les catégories de chambres éligibles et les canaux de diffusion. 

3. Il génère éventuellement un code promotionnel dédié pour une campagne marketing. 

4. La promotion est publiée et devient applicable automatiquement aux réservations éligibles. 

#### **Modèle de données fonctionnel** 

**Tarif** _—  Prix de vente d'une catégorie de chambre pour une date et un canal donnés._ 

**Attributs clés :** Catégorie de chambre • Date • Canal (direct, OTA, agence...) • Montant • Devise 

- **Relations :** Un tarif est rattaché à une catégorie de chambre ; Un tarif peut être influencé par une règle de yield ou une promotion 

**Règle de yield** _—  Condition automatique déclenchant un ajustement de tarif selon le contexte (occupation, délai avant arrivée)._ 

**Attributs clés :** Condition de déclenchement • Ajustement appliqué (pourcentage ou montant) • Priorité 

**Relations :** Une règle de yield s'applique à une ou plusieurs catégories de chambres 

**Promotion** _—  Offre commerciale temporaire applicable à une réservation sous conditions._ 

- **Attributs clés :** Nom de l'offre • Période de validité • Conditions d'éligibilité • Réduction appliquée • Code promo associé 

**Relations :** Une promotion s'applique à une ou plusieurs catégories de chambres ; Une promotion peut être associée à une réservation 

### **Module 9 — Réservations (Booking Management)** 

#### **Écrans attendus** 

- **Recherche de disponibilité —** Sélection des dates, du nombre de chambres et de la catégorie souhaitée. 

- **Formulaire de réservation —** Saisie des informations client, options et modalités de garantie. 

- **Détail de la réservation —** Vue complète d'une réservation : statut, historique de modifications, folio associé. 

_10_ / _38_ 

ERP SaaS Hôtelier — Cahier des charges fonctionnel — Volume 2 

- **Gestion des groupes & allotements —** Création d'un bloc de chambres réservées pour un groupe avec date de libération. 

- **Planning des arrivées/départs —** Vue journalière des arrivées, départs et prolongations prévues. 

- **Transfert de réservation —** Changement de chambre, de dates ou d'établissement pour une réservation existante. 

- **Suspension de séjour —** Mise en pause temporaire d'un séjour en cours avec choix de libérer ou bloquer la chambre. 

- **Alerte liste noire —** Bandeau d'alerte bloquant affiché si le client identifié est signalé en liste noire (Module 24). 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Création d'une réservation individuelle à la réception** 

1. Le réceptionniste recherche la disponibilité pour les dates demandées par le client. 

2. Il sélectionne une catégorie de chambre disponible et vérifie le tarif applicable. 

3. Il saisit les informations du client (ou retrouve sa fiche existante) et ses préférences éventuelles. 

4. Le système vérifie automatiquement si le client est signalé en liste noire ; le cas échéant une alerte bloquante s'affiche et requiert une validation managériale pour continuer. 

5. Il sélectionne les modalités de garantie (dépôt, empreinte bancaire) selon la politique tarifaire choisie. 

6. La réservation est confirmée et un email de confirmation est envoyé automatiquement au client. 

7. La réservation apparaît dans le planning des arrivées à la date prévue. 

#### **Parcours 2 — Gestion d'un allotement pour un groupe** 

1. Le service commercial crée un allotement pour une agence, avec un nombre de chambres et une date de libération. 

2. Les chambres de l'allotement sont retirées du stock disponible à la vente individuelle jusqu'à la date de libération. 

3. Au fil du temps, l'agence confirme nominativement les chambres réellement utilisées. 

4. À la date de libération, les chambres non confirmées repassent automatiquement disponibles à la vente générale. 

#### **Parcours 3 — Traitement d'un no-show** 

1. La date d'arrivée prévue est dépassée sans que le client se soit présenté ni ait annulé. 

2. Le système requalifie automatiquement la réservation en statut « No-show » selon le délai paramétré. 

3. La pénalité prévue par la politique tarifaire est appliquée sur le folio ou la garantie bancaire. 

4. La chambre est libérée et redevient disponible à la vente. 

#### **Parcours 4 — Suspension puis reprise d'un séjour en cours** 

1. Un client en séjour informe la réception de son absence pour les 3 prochains jours, avec intention de revenir. 

2. Le réceptionniste suspend la réservation depuis l'écran dédié et choisit de bloquer la chambre plutôt que de la libérer. 

3. La chambre reste en statut « Bloquée » et n'est pas proposée à la vente pendant la suspension. 

4. À la date de retour annoncée, le séjour reprend automatiquement et la chambre repasse « Occupée ». 

#### **Modèle de données fonctionnel** 

**Réservation** _—  Engagement d'un client à occuper une ou plusieurs chambres sur une période donnée._ 

**Attributs clés :** Dates de séjour • Statut • Canal d'origine • Tarif appliqué • Modalité de garantie **Relations :** Une réservation est rattachée à un client ; Une réservation concerne une ou plusieurs chambres/catégories ; Une réservation génère un folio (Module 30) 

**Allotement** _—  Quota de chambres réservé à l'avance pour un partenaire (agence, groupe, TO), avec une date de libération._ 

**Attributs clés :** Nombre de chambres • Période concernée • Date de libération • Partenaire associé 

_11_ / _38_ 

ERP SaaS Hôtelier — Cahier des charges fonctionnel — Volume 2 

**Relations :** Un allotement est rattaché à un partenaire commercial (Module 12) ; Un allotement peut donner lieu à plusieurs réservations nominatives 

### **Module 10 — Distribution multicanale** 

#### **Écrans attendus** 

- **Tableau de synchronisation —** Vue de l'état de synchronisation par canal (OTA, widget, réseaux sociaux) et par établissement. 

- **Journal des réservations importées —** Historique des réservations reçues depuis tous les canaux externes. 

- **Alertes de désynchronisation —** Liste des écarts détectés entre le PMS et les canaux connectés. 

- **Configurateur de widget —** Personnalisation du widget de réservation en marque blanche à intégrer sur un site partenaire. 

- **Générateur de QR Booking —** Création d'un QR code de réservation pour supports physiques ou réseaux sociaux. 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Réception d'une réservation via une OTA** 

1. Un client réserve une chambre sur une plateforme OTA connectée. 

2. Le module reçoit la notification et crée automatiquement la réservation correspondante dans le PMS. 

3. La disponibilité restante est décrémentée et répercutée vers l'ensemble des canaux connectés. 

4. Le réceptionniste retrouve la réservation dans le planning des arrivées, avec la mention du canal d'origine. 

#### **Parcours 2 — Génération d'un widget de réservation en marque blanche** 

1. Le service marketing accède au configurateur de widget et sélectionne l'établissement concerné. 

2. Il personnalise l'apparence du widget (couleurs, logo) pour correspondre au site partenaire. 

3. Il génère le code d'intégration à transmettre au partenaire. 

4. Une réservation effectuée depuis le widget suit le même circuit qu'une réservation directe (Module 11). 

#### **Parcours 3 — Résolution d'une alerte de désynchronisation** 

1. Le système détecte un écart entre la disponibilité du PMS et celle affichée sur une OTA. 

2. Une alerte est envoyée au Revenue Manager avec le détail de l'écart constaté. 

3. Le Revenue Manager déclenche une resynchronisation manuelle depuis le tableau de synchronisation. 

4. L'écart est résolu et confirmé par un nouveau contrôle automatique. 

#### **Modèle de données fonctionnel** 

**Canal de distribution** _—  Plateforme ou point d'entrée externe (OTA, widget en marque blanche, QR code, réseau social, Google Hotel Ads) connecté à l'établissement pour la vente de chambres._ 

**Attributs clés :** Nom / type du canal • Statut de connexion • Dernière synchronisation réussie 

**Relations :** Un canal de distribution est rattaché à un établissement ; Un canal génère des réservations importées 

### **Module 11 — Booking Engine (réservation directe)** 

#### **Écrans attendus** 

- **Page de recherche (site web) —** Sélection des dates et du nombre de voyageurs par le client final. 

- **Sélection de la chambre et des options —** Choix de la catégorie, des options additionnelles et des suppléments. 

- **Paiement en ligne —** Saisie sécurisée des informations de paiement et validation de la réservation. 

- **Confirmation —** Récapitulatif de la réservation avec lien vers le check-in en ligne. 

#### **Parcours utilisateurs** 

_12_ / _38_ 

ERP SaaS Hôtelier — Cahier des charges fonctionnel — Volume 2 

#### **Parcours 1 — Réservation directe par un client depuis le site web** 

1. Le client saisit ses dates de séjour et le nombre de voyageurs sur le moteur de réservation. 

2. Il consulte les catégories disponibles avec leur tarif et sélectionne celle qui lui convient. 

3. Il ajoute éventuellement des options (petit-déjeuner, surclassement) et saisit un code promotionnel. 

4. Il procède au paiement en ligne sécurisé. 

5. La réservation est confirmée instantanément et un email de confirmation est envoyé avec un lien de check-in en ligne. 

#### **Modèle de données fonctionnel** 

**Réservation directe** _—  Réservation effectuée par le client final sans intermédiaire, via le site de l'établissement._ **Attributs clés :** Options sélectionnées • Code promo appliqué • Mode de paiement 

**Relations :** Une réservation directe est une Réservation (Module 9) avec canal = direct 

### **Module 12 — Gestion commerciale (Agences, TO, Entreprises)** 

#### **Écrans attendus** 

- **Fiche partenaire —** Informations générales, contrat en cours et historique de production d'un partenaire. 

- **Gestion des contrats —** Conditions négociées, commissions et période de validité du contrat. 

- **Suivi de la production —** Tableau de bord du chiffre d'affaires et des nuitées apportées par partenaire. 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Création d'un contrat avec une nouvelle agence** 

1. Le directeur commercial crée la fiche du nouveau partenaire (agence de voyage). 

2. Il définit les tarifs négociés, la grille de commission et la période de validité du contrat. 

3. Le contrat est activé, les réservations rattachées à ce partenaire appliquent automatiquement ses conditions. 

4. En fin de période, le module calcule automatiquement la commission due au partenaire. 

#### **Modèle de données fonctionnel** 

**Partenaire commercial** _—  Agence, tour opérateur ou entreprise avec lequel l'établissement entretient une relation commerciale contractuelle._ 

**Attributs clés :** Raison sociale • Type de partenaire • Contact commercial 

- **Relations :** Un partenaire est rattaché à un ou plusieurs contrats ; Un partenaire peut être à l'origine d'un allotement (Module 9) 

**Contrat commercial** _—  Accord définissant les conditions tarifaires et de commission applicables à un partenaire._ **Attributs clés :** Période de validité • Tarifs négociés • Taux de commission • Conditions de paiement **Relations :** Un contrat est rattaché à un partenaire commercial 

### **Module 13 — Sales CRM (Vente B2B & Groupes)** 

#### **Écrans attendus** 

- **Pipeline commercial —** Vue en colonnes des prospects par étape (qualification, négociation, devis, signature). 

- **Fiche prospect —** Informations de contact, besoin exprimé, historique des échanges. 

- **Éditeur de devis —** Construction d'une proposition commerciale chiffrée à partir du besoin exprimé. 

- **Signature électronique —** Envoi du contrat pour signature et suivi du statut de signature. 

- **Tableau de bord commercial —** Suivi des objectifs, du forecast et des commissions par commercial. 

#### **Parcours utilisateurs** 

#### **Parcours 1 — De la prospection à la réservation confirmée pour un groupe de 300 chambres** 

1. Le commercial qualifie un prospect entreprise ayant exprimé un besoin de 300 chambres pour un événement. 

_13_ / _38_ 

ERP SaaS Hôtelier — Cahier des charges fonctionnel — Volume 2 

2. Il fait progresser le prospect dans le pipeline et engage la négociation des conditions tarifaires. 

3. Il construit un devis détaillé (tarifs négociés, conditions d'annulation, échéancier de paiement). 

4. Le devis est envoyé au client, qui le valide. 

5. Le contrat correspondant est généré et envoyé pour signature électronique. 

6. À la signature, le système crée automatiquement l'allotement correspondant dans le module Réservations (Module 9). 

7. Le commercial suit la consommation réelle de l'allotement jusqu'à l'événement. 

#### **Parcours 2 — Suivi mensuel des objectifs commerciaux** 

1. Le directeur commercial consulte le tableau de bord commercial en fin de mois. 

2. Il compare le chiffre d'affaires généré par chaque commercial à son objectif. 

3. Le système calcule automatiquement les commissions dues sur la base du chiffre d'affaires facturé. 

4. Le forecast du mois suivant est ajusté selon les opportunités en cours dans le pipeline. 

#### **Modèle de données fonctionnel** 

**Prospect** _—  Contact ou entreprise identifié comme opportunité commerciale potentielle, suivi dans le pipeline._ **Attributs clés :** Raison sociale / contact • Besoin exprimé • Étape du pipeline • Valeur estimée **Relations :** Un prospect peut évoluer vers un partenaire commercial (Module 12) après signature 

#### **Devis** _—  Proposition commerciale chiffrée soumise à un prospect ou un client._ 

**Attributs clés :** Montant • Conditions • Durée de validité • Statut 

**Relations :** Un devis est rattaché à un prospect ; Un devis validé donne lieu à un contrat 

**Contrat B2B** _—  Accord signé électroniquement formalisant une vente groupe ou entreprise._ 

**Attributs clés :** Date de signature • Conditions négociées • Statut de signature **Relations :** Un contrat B2B déclenche la création d'un allotement (Module 9) 

_14_ / _38_ 

ERP SaaS Hôtelier — Cahier des charges fonctionnel — Volume 2 

## **4. OPÉRATIONS HÔTELIÈRES** 

### **Module 14 — Check-in / Check-out** 

#### **Écrans attendus** 

- **Écran de check-in —** Vérification d'identité, signature électronique et prise de garantie. 

- **Attribution de chambre —** Sélection de la chambre à attribuer parmi celles disponibles de la catégorie réservée. 

- **Folio du client —** Vue consolidée de toutes les consommations imputées au séjour en cours. 

- **Ajout de supplément —** Formulaire d'ajout rapide d'un article additionnel sur le folio (lit supplémentaire, TV, accessoire...). 

- **Main courante —** Journal chronologique des événements du shift ou du client (arrivée, changement de statut, incident, transaction). 

- **Écran de check-out —** Contrôle des consommations, édition et règlement de la facture finale. 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Check-in d'un client à son arrivée** 

1. Le réceptionniste retrouve la réservation du client à partir de son nom ou de sa référence. 

2. Il scanne la pièce d'identité et vérifie la conformité avec la réservation. 

3. La fiche de police est générée automatiquement en un clic à partir des informations saisies. 

4. Le client signe électroniquement les conditions de séjour. 

5. Une garantie (dépôt ou pré-autorisation bancaire) est prise selon la politique tarifaire. 

6. Une chambre disponible de la catégorie réservée est attribuée, en tenant compte des préférences du client. 

7. La clé ou carte d'accès est remise, la chambre passe en statut « Occupée », l'arrivée est consignée dans la main courante. 

#### **Parcours 2 — Check-out avec consommations multiples** 

1. Le client se présente à la réception pour son départ. 

2. Le réceptionniste consulte le folio et vérifie les consommations en attente (minibar, restaurant, blanchisserie, suppléments). 

3. Le contrôle du minibar est confirmé par la gouvernante si nécessaire avant clôture. 

4. La facture finale est éditée avec le détail de toutes les consommations et taxes applicables. 

5. Le client règle le solde, la pré-autorisation bancaire résiduelle est libérée. 

6. La chambre passe en statut « Sale » et devient éligible au nettoyage, le départ est consigné dans la main courante. 

#### **Parcours 3 — Ajout d'un supplément en cours de séjour** 

1. Un client demande un lit supplémentaire pour un enfant durant son séjour. 

2. Le réceptionniste ouvre le folio du client et ajoute l'article depuis l'écran d'ajout de supplément. 

3. Le montant correspondant est immédiatement imputé sur le folio. 

4. L'ajout est consigné dans la main courante avec l'heure et l'auteur de l'action. 

#### **Modèle de données fonctionnel** 

**Folio** _—  Compte ouvert à l'arrivée du client, recevant l'ensemble des consommations du séjour._ 

- **Attributs clés :** Solde courant • Devise • Statut (ouvert/clôturé) 

**Relations :** Un folio est rattaché à une réservation et à un client ; Un folio reçoit des lignes de consommation issues de plusieurs modules (restaurant, minibar, spa...) 

**Garantie de réservation** _—  Dépôt ou pré-autorisation bancaire sécurisant la réservation contre le risque de nonpaiement._ 

_15_ / _38_ 

ERP SaaS Hôtelier — Cahier des charges fonctionnel — Volume 2 

**Attributs clés :** Type (dépôt/pré-autorisation) • Montant • Statut (active/libérée) **Relations :** Une garantie est rattachée à une réservation 

**Fiche de police** _—  Document réglementaire généré à l'arrivée, requis par les autorités locales._ **Attributs clés :** Identité du client • Numéro de pièce d'identité • Dates de séjour **Relations :** Une fiche de police est rattachée à une réservation et à un client 

### **Module 15 — Housekeeping (Gouvernance)** 

#### **Écrans attendus** 

- **Planning de nettoyage —** Répartition des chambres à nettoyer par agent, pour la journée en cours. 

- **Suivi terrain (mobile) —** Interface simplifiée pour l'agent de ménage : mise à jour du statut d'une chambre. 

- **Inspection qualité —** Validation par la gouvernante des chambres terminées avant remise en stock. 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Cycle complet de nettoyage d'une chambre** 

1. Le planning quotidien est généré automatiquement selon les départs et arrivées prévus. 

2. L'agent de ménage consulte sa liste de chambres à traiter depuis son interface mobile. 

3. Il démarre le nettoyage, la chambre passe en statut « En nettoyage ». 

4. Une fois terminé, il marque la chambre comme « À inspecter » et renseigne le temps passé. 

5. La gouvernante inspecte la chambre et valide, ou signale une anomalie à reprendre. 

6. La chambre validée repasse en statut « Libre / propre » et redevient disponible à la vente. 

#### **Modèle de données fonctionnel** 

**Tâche de ménage** _—  Intervention de nettoyage planifiée ou réalisée sur une chambre donnée._ 

**Attributs clés :** Chambre concernée • Agent affecté • Statut • Temps passé • Produits utilisés 

**Relations :** Une tâche de ménage est rattachée à une chambre et à un agent ; Une tâche peut générer un signalement d'anomalie vers la Maintenance 

### **Module 16 — Maintenance** 

#### **Écrans attendus** 

- **Liste des tickets —** Vue de tous les incidents techniques déclarés, filtrable par priorité et statut. 

- **Détail d'un ticket —** Description de la panne, historique des actions et pièces utilisées. 

- **Planning de maintenance préventive —** Calendrier des contrôles périodiques programmés par équipement. 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Traitement d'une panne signalée** 

1. La gouvernante signale une panne (climatisation défaillante) depuis l'interface terrain. 

2. Un ticket est créé automatiquement avec une priorité selon la nature de la panne. 

3. Le responsable technique affecte le ticket à un agent de maintenance disponible. 

4. Si la panne est critique, la chambre est automatiquement bloquée à la vente. 

5. L'agent intervient, renseigne la nature de l'intervention et les pièces utilisées, puis clôture le ticket. 

6. La chambre repasse automatiquement en statut disponible après validation de l'intervention. 

#### **Modèle de données fonctionnel** 

**Ticket de maintenance** _—  Signalement d'une panne ou d'une intervention technique à réaliser._ 

- **Attributs clés :** Nature de la panne • Priorité • Statut • Chambre ou équipement concerné • Coût de l'intervention **Relations :** Un ticket est rattaché à une chambre ou un équipement ; Un ticket est affecté à un agent de maintenance 

_16_ / _38_ 

ERP SaaS Hôtelier — Cahier des charges fonctionnel — Volume 2 

### **Module 17 — Gestion du minibar** 

#### **Écrans attendus** 

- **Inventaire de référence —** Liste des produits attendus dans le minibar par catégorie de chambre. 

- **Constat de consommation —** Saisie rapide des produits consommés lors du contrôle de chambre. 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Constat et facturation d'une consommation minibar** 

1. L'agent de ménage ou de contrôle constate les produits manquants par rapport à l'inventaire de référence. 

2. Il saisit la consommation depuis l'interface terrain. 

3. Le montant correspondant est automatiquement imputé sur le folio du client. 

4. Le stock d'établissement est décrémenté et une alerte de réapprovisionnement est déclenchée si besoin. 

#### **Modèle de données fonctionnel** 

**Consommation minibar** _—  Ligne enregistrant un produit consommé par un client dans sa chambre._ **Attributs clés :** Produit • Quantité • Prix unitaire • Date de constat 

**Relations :** Une consommation minibar est rattachée à un folio et décrémente un stock (Module 34) 

### **Module 18 — Blanchisserie** 

#### **Écrans attendus** 

- **Demande de pressing —** Enregistrement d'une demande client avec liste des articles et délai souhaité. 

- **Suivi des cycles —** État d'avancement du traitement du linge, interne ou via prestataire externe. 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Demande de pressing par un client** 

1. Le client remplit un bon de pressing avec le détail des articles à traiter. 

2. La réception enregistre la demande et transmet au service concerné (interne ou prestataire). 

3. Le linge est traité puis retourné en chambre dans le délai annoncé. 

4. La prestation est automatiquement facturée sur le folio du client. 

#### **Modèle de données fonctionnel** 

**Commande de pressing** _—  Demande de traitement de linge client, suivie jusqu'à sa livraison._ **Attributs clés :** Articles concernés • Délai demandé • Statut • Prestataire (interne/externe) **Relations :** Une commande de pressing est rattachée à un folio client 

_17_ / _38_ 

ERP SaaS Hôtelier — Cahier des charges fonctionnel — Volume 2 

## **5. RESTAURATION & SERVICES ANNEXES** 

### **Module 19 — Restaurant / Bar (Point de Vente)** 

#### **Écrans attendus** 

- **Plan de salle —** Vue des tables avec statut (libre, occupée, réservée). 

- **Ventes ouvertes (multivente) —** Liste de toutes les ventes actuellement ouvertes en parallèle, avec bascule rapide de l'une à l'autre. 

- **Prise de commande —** Sélection des plats/boissons par table, envoi en cuisine/bar. 

- **Écran cuisine/bar —** Liste des commandes à préparer, triées par ordre d'arrivée. 

- **Encaissement —** Choix entre paiement direct ou report sur le folio de la chambre. 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Service d'un client résident au restaurant** 

1. Le serveur installe le client et enregistre sa commande sur le plan de salle. 

2. La commande est transmise automatiquement en cuisine et au bar selon les articles. 

3. Les plats sont préparés et servis, l'état de la commande est mis à jour en temps réel. 

4. En fin de repas, le serveur propose le règlement direct ou le report sur le folio si le client est résident. 

5. Si report, le montant est imputé automatiquement sur le folio de la chambre du client. 

#### **Parcours 2 — Gestion de plusieurs ventes ouvertes en parallèle au bar** 

1. Un premier client commande au comptoir ; le barman ouvre une vente dédiée. 

2. Avant l'encaissement du premier, un second client commande ; le barman ouvre une nouvelle vente indépendante depuis l'écran des ventes ouvertes. 

3. Le barman bascule librement entre les deux ventes pour ajouter des articles à l'une ou l'autre sans les mélanger. 

4. Chaque vente est encaissée séparément, à son propre rythme, sans attendre la clôture de l'autre. 

#### **Modèle de données fonctionnel** 

**Commande restaurant** _—  Ensemble des articles commandés par une table lors d'un service._ 

**Attributs clés :** Table • Articles commandés • Statut de préparation • Montant total **Relations :** Une commande peut être réglée directement ou reportée sur un folio (Module 30) 

### **Module 20 — Room Service** 

#### **Écrans attendus** 

- **Catalogue room service —** Menu accessible depuis la TV, l'application ou un QR code en chambre. 

- **Suivi de commande —** État d'avancement (reçue, en préparation, en livraison, livrée). 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Commande depuis la chambre via QR code** 

1. Le client scanne le QR code en chambre et consulte le catalogue room service. 

2. Il sélectionne ses articles et valide la commande. 

3. La commande est transmise à la cuisine, le client suit son statut en temps réel. 

4. La livraison est effectuée en chambre puis la commande est facturée automatiquement sur le folio. 

#### **Modèle de données fonctionnel** 

**Commande room service** _—  Commande passée par un client depuis sa chambre, livrée sur place._ **Attributs clés :** Articles commandés • Statut • Heure de livraison estimée 

_18_ / _38_ 

ERP SaaS Hôtelier — Cahier des charges fonctionnel — Volume 2 

**Relations :** Une commande room service est rattachée à un folio client 

### **Module 21 — Spa, Piscine & Salle de sport** 

#### **Écrans attendus** 

- **Calendrier des créneaux —** Disponibilité des praticiens et équipements par créneau horaire. 

- **Fiche prestation —** Détail d'un soin ou d'une activité : durée, tarif, praticien requis. 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Réservation d'un soin spa par un client résident** 

1. Le client consulte le catalogue des soins disponibles et sélectionne un créneau libre. 

2. La réservation est confirmée et bloque le créneau du praticien concerné. 

3. Le soin est réalisé, puis facturé automatiquement sur le folio du client. 

#### **Modèle de données fonctionnel** 

**Réservation spa/sport** _—  Créneau réservé par un client pour un soin, un accès piscine ou une séance de coaching._ **Attributs clés :** Prestation • Date/heure • Praticien • Statut 

**Relations :** Une réservation spa peut être rattachée à un folio client ou à un client externe 

### **Module 22 — Salles de conférence** 

#### **Écrans attendus** 

- **Calendrier des salles —** Disponibilité des salles avec filtre par capacité et disposition. 

- **Configuration de la disposition —** Choix du plan de salle (théâtre, U, banquet) et du matériel requis. 

- **Devis événementiel —** Récapitulatif chiffré de la prestation salle + matériel + restauration. 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Réservation d'une salle pour un séminaire d'entreprise** 

1. Le commercial MICE qualifie la demande (dates, effectif, disposition souhaitée, matériel). 

2. Il vérifie la disponibilité de la salle sur le calendrier et bloque le créneau à titre provisoire. 

3. Un devis est émis incluant la location de salle, le matériel et les pauses café. 

4. Après validation du client, la réservation de salle est confirmée définitivement. 

5. Le jour J, la disposition et le matériel sont préparés selon les spécifications validées. 

#### **Modèle de données fonctionnel** 

**Réservation de salle** _—  Blocage d'une salle de conférence pour un événement donné, avec configuration associée._ **Attributs clés :** Salle • Date/heure • Disposition • Effectif • Statut (provisoire/confirmée) **Relations :** Une réservation de salle peut être rattachée à un événement (Module 23) 

### **Module 23 — Gestion des événements** 

#### **Écrans attendus** 

- **Fiche événement —** Vue centralisée d'un événement : planning, ressources, personnel mobilisé. 

- **Plan de charge par service —** Répartition des tâches et du personnel affecté par service pour le jour J. 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Organisation d'un mariage** 

1. Le chef de projet événementiel crée la fiche événement et renseigne les besoins (salle, menu, personnel). 

2. Les ressources nécessaires (salle, cuisine, personnel de service) sont réservées et planifiées. 

_19_ / _38_ 

ERP SaaS Hôtelier — Cahier des charges fonctionnel — Volume 2 

3. Chaque service concerné reçoit son plan de charge pour le jour J. 

4. L'événement se déroule, les prestations effectivement fournies sont consignées. 

5. La facturation finale consolide l'ensemble des prestations de l'événement. 

#### **Modèle de données fonctionnel** 

**Événement** _—  Manifestation ponctuelle (mariage, séminaire, réception) mobilisant plusieurs ressources de l'établissement._ 

**Attributs clés :** Type d'événement • Date • Ressources mobilisées • Statut 

**Relations :** Un événement peut inclure une ou plusieurs réservations de salle ; Un événement génère une facturation consolidée (Module 30) 

_20_ / _38_ 

ERP SaaS Hôtelier — Cahier des charges fonctionnel — Volume 2 

## **6. RELATION CLIENT & FIDÉLISATION** 

### **Module 24 — CRM Hôtelier & Customer Data Platform (CDP)** 

#### **Écrans attendus** 

- **Recherche client —** Retrouver une fiche client existante par nom, email ou téléphone. 

- **Fiche client (Guest 360°) —** Vue unifiée de l'identité, de l'historique de séjours, du profil comportemental et des interactions du client. 

- **Fusion de doublons —** Détection et fusion de fiches client identifiées comme représentant la même personne. 

- **Constructeur de segments —** Combinaison de critères (comportement, valeur, fidélité) pour créer un segment de clients. 

- **Tableau de scoring —** Vue des scores de propension calculés par client (propension à revenir, à dépenser davantage). 

- **Statut liste noire —** Formulaire de signalement ou de levée du statut liste noire, avec motif obligatoire. 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Identification d'un client récurrent lors d'une nouvelle réservation** 

1. Le réceptionniste recherche le client par nom ou email lors de la prise de réservation. 

2. Le système retrouve la fiche existante et affiche l'historique de ses séjours précédents ainsi que son profil comportemental. 

3. Le réceptionniste consulte les préférences et le niveau de fidélité associés à la fiche. 

4. La nouvelle réservation vient enrichir automatiquement l'historique et le profil comportemental de la fiche client. 

#### **Parcours 2 — Détection et fusion de doublons** 

1. Le système détecte deux fiches client partageant le même email ou numéro de téléphone. 

2. Une alerte de doublon potentiel est présentée au réceptionniste ou au service CRM. 

3. L'utilisateur confirme la fusion, l'historique des deux fiches est consolidé sur une fiche unique. 

#### **Parcours 3 — Création d'un segment à forte propension d'upsell** 

1. Le service marketing ouvre le constructeur de segments. 

2. Il combine des critères : dépense moyenne au restaurant élevée, catégorie Deluxe habituelle, score de propension à l'upsell élevé. 

3. Le segment est enregistré et devient disponible comme cible pour un workflow de Marketing Automation (Module 38). 

4. Le segment se met à jour automatiquement à mesure que de nouveaux clients remplissent les critères. 

#### **Parcours 4 — Signalement d'un client en liste noire** 

1. Un responsable habilité constate un incident grave (dégradation, impayé récurrent) sur la fiche d'un client. 

2. Il ouvre l'écran Statut liste noire et signale le client avec un motif obligatoire. 

3. Le statut est immédiatement actif : toute nouvelle réservation ou tentative de check-in de ce client déclenche une alerte bloquante (Modules 9 et 14). 

4. L'action est tracée dans le journal d'audit avec l'auteur et la date. 

#### **Modèle de données fonctionnel** 

- **Client** _—  Fiche unique représentant une personne physique ayant séjourné ou en relation avec l'établissement._ **Attributs clés :** Identité • Coordonnées • Nationalité • Langue préférée • Société de rattachement **Relations :** Un client est rattaché à plusieurs réservations ; Un client possède des préférences (Module 25) et un niveau de fidélité (Module 26) ; Un client peut porter un statut liste noire 

_21_ / _38_ 

ERP SaaS Hôtelier — Cahier des charges fonctionnel — Volume 2 

**Statut liste noire** _—  Signalement empêchant ou alertant sur toute nouvelle réservation ou check-in d'un client donné._ 

**Attributs clés :** Motif • Date de signalement • Auteur • Statut (actif/levé) 

**Relations :** Un statut liste noire est rattaché à une fiche client 

**Profil comportemental** _—  Ensemble d'indicateurs calculés à partir de l'historique d'un client (fréquence, saisonnalité, dépense moyenne par service)._ 

**Attributs clés :** Fréquence de visite • Dépense moyenne par service • Catégorie de chambre habituelle • Date de dernier séjour 

**Relations :** Un profil comportemental est rattaché à un client ; Un profil alimente un score de propension 

**Segment** _—  Groupe de clients défini par une combinaison de critères, utilisé pour cibler des actions marketing ou commerciales._ 

**Attributs clés :** Nom du segment • Critères de définition • Nombre de clients concernés 

**Relations :** Un segment peut être ciblé par une campagne ou un workflow (Module 38) 

### **Module 25 — Préférences client (Guest Preferences)** 

#### **Écrans attendus** 

- **Panneau des préférences —** Vue synthétique des préférences du client affichée dès son identification. 

- **Formulaire de saisie des préférences —** Enregistrement d'une préférence observée ou déclarée par le client. 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Restitution automatique des préférences à l'arrivée** 

1. Le client réserve à nouveau après un précédent séjour. 

2. Le réceptionniste ouvre la fiche client et consulte le panneau des préférences. 

3. Les préférences (literie, température, boisson, étage) sont transmises à la gouvernante avant l'arrivée. 

4. La chambre est préparée en conséquence avant le check-in du client. 

#### **Modèle de données fonctionnel** 

**Préférence client** _—  Information mémorisée sur les goûts et besoins spécifiques d'un client._ 

**Attributs clés :** Catégorie de préférence (literie, alimentation, chambre...) • Valeur • Origine (déclarée/observée) **Relations :** Une préférence est rattachée à une fiche client 

### **Module 26 — Programme de fidélité** 

#### **Écrans attendus** 

- **Tableau de fidélité du client —** Niveau actuel, points cumulés et récompenses disponibles. 

- **Catalogue de récompenses —** Liste des avantages disponibles selon le niveau de fidélité. 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Progression de niveau après un séjour** 

1. Le séjour du client est facturé et clôturé. 

2. Le système calcule automatiquement les points de fidélité générés par ce séjour. 

3. Si le total de points franchit un seuil, le client progresse automatiquement au niveau supérieur. 

4. Le client est notifié de sa progression et des nouveaux avantages associés. 

#### **Modèle de données fonctionnel** 

**Compte fidélité** _—  Solde de points et niveau de fidélité associés à un client._ 

**Attributs clés :** Niveau actuel • Solde de points • Date d'expiration des points **Relations :** Un compte fidélité est rattaché à un client 

_22_ / _38_ 

ERP SaaS Hôtelier — Cahier des charges fonctionnel — Volume 2 

### **Module 27 — Réputation & Satisfaction client** 

#### **Écrans attendus** 

- **Tableau de bord réputation —** Note moyenne consolidée par établissement et par source (Google, Booking, TripAdvisor). 

- **Détail des avis —** Liste des avis reçus avec possibilité de réponse depuis la plateforme. 

- **Résultats des enquêtes de satisfaction —** Synthèse des réponses au questionnaire post-séjour (NPS). 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Envoi et traitement d'une enquête post-séjour** 

1. Le check-out du client est finalisé. 

2. Une enquête de satisfaction est envoyée automatiquement par email quelques heures après le départ. 

3. Le client répond au questionnaire, incluant une note de recommandation (NPS). 

4. Si la note est basse, une alerte est envoyée au responsable qualité pour un suivi personnalisé. 

5. Les résultats alimentent le tableau de bord de réputation de l'établissement. 

#### **Modèle de données fonctionnel** 

- **Avis client** _—  Retour d'expérience publié par un client, interne (enquête) ou externe (plateforme d'avis)._ **Attributs clés :** Source • Note • Commentaire • Date 

**Relations :** Un avis est rattaché à un client et à un séjour lorsque l'origine est identifiable 

### **Module 28 — Réclamations & Service de récupération** 

#### **Écrans attendus** 

- **Enregistrement d'une réclamation —** Formulaire de saisie : nature, gravité, service concerné. 

- **Suivi des réclamations —** Liste des réclamations en cours avec statut de traitement. 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Traitement d'une réclamation client pendant le séjour** 

1. Le client signale un problème (bruit, propreté, service) à la réception. 

2. Le réceptionniste enregistre la réclamation avec son niveau de gravité. 

3. La réclamation est affectée au service responsable pour résolution. 

4. Un geste commercial est éventuellement proposé, dans la limite de la politique de l'établissement. 

5. La réclamation est clôturée et son historique reste rattaché à la fiche du client. 

#### **Modèle de données fonctionnel** 

**Réclamation** _—  Signalement d'une insatisfaction client nécessitant un traitement et un suivi._ **Attributs clés :** Nature • Gravité • Statut • Geste commercial associé 

**Relations :** Une réclamation est rattachée à un client et éventuellement à un séjour 

### **Module 29 — Self-service client (Guest App / Portail)** 

#### **Écrans attendus** 

- **Check-in en ligne —** Formulaire pré-arrivée : identité, signature, informations de séjour. 

- **Portail client —** Consultation du folio en cours, des préférences et demande de services. 

- **Clé mobile —** Activation de l'accès chambre dématérialisé sur le téléphone du client. 

#### **Parcours utilisateurs** 

**Parcours 1 — Check-in en ligne avant l'arrivée** 

_23_ / _38_ 

ERP SaaS Hôtelier — Cahier des charges fonctionnel — Volume 2 

1. Le client reçoit un lien de check-in en ligne quelques jours avant son arrivée. 

2. Il complète ses informations, télécharge sa pièce d'identité et signe électroniquement. 

3. À son arrivée, la réception vérifie l'identité physiquement puis active directement la remise de clé. 

4. Le client reçoit sa clé mobile sur son application sans passage prolongé à la réception. 

#### **Modèle de données fonctionnel** 

**Session self-service** _—  Ensemble des actions effectuées par un client via le portail ou l'application avant ou pendant son séjour._ 

**Attributs clés :** Étape en cours (check-in, portail, check-out) • Statut de complétion **Relations :** Une session self-service est rattachée à une réservation 

_24_ / _38_ 

ERP SaaS Hôtelier — Cahier des charges fonctionnel — Volume 2 

## **7. FINANCE & COMPTABILITÉ** 

### **Module 30 — Facturation** 

#### **Écrans attendus** 

- **Édition de facture —** Génération de la facture consolidée d'un séjour, ou ventilée par service, avec détail des taxes. 

- **Gestion des avoirs —** Émission d'un avoir référençant la facture d'origine corrigée. 

- **Comptes city ledger —** Suivi des factures adressées à des entreprises partenaires avec paiement différé. 

- **Suivi des créances —** Liste des soldes impayés après départ, statut de recouvrement et relances. 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Facturation d'un séjour avec taxe de séjour** 

1. Le check-out du client est initié depuis la réception. 

2. Le système consolide l'ensemble des lignes du folio (hébergement, restauration, minibar...). 

3. La taxe de séjour est calculée automatiquement selon le nombre de nuitées et le statut du client. 

4. La facture finale est éditée avec le détail des taxes et présentée au client pour règlement. 

#### **Parcours 2 — Facturation d'une entreprise en compte city ledger** 

1. Un séjour est rattaché à une entreprise disposant d'un compte city ledger actif. 

2. À la clôture du séjour, la facture est adressée à l'entreprise plutôt qu'encaissée immédiatement. 

3. Le système vérifie que l'encours de l'entreprise reste sous la limite de crédit accordée. 

4. La facture est intégrée au relevé périodique adressé à l'entreprise pour règlement selon les conditions contractuelles. 

#### **Parcours 3 — Facturation ventilée par service** 

1. Un client entreprise demande deux factures distinctes : une pour l'hébergement, une pour la restauration. 

2. Le réceptionniste sélectionne « Facturation par service » au moment de la clôture du folio. 

3. Le système répartit automatiquement les lignes du folio selon leur module d'origine et édite une facture par service. 

4. Le système vérifie que la somme des factures ventilées correspond exactement au montant total du folio. 

#### **Parcours 4 — Suivi et relance d'une créance** 

1. Un client quitte l'établissement avec un solde impayé sur son folio, faute de garantie suffisante. 

2. Le solde est automatiquement basculé en créance dans le suivi dédié. 

3. Le service comptabilité programme une relance selon le processus défini. 

4. La créance est soldée au règlement, ou passée en perte après validation d'un profil habilité si elle reste irrécouvrable. 

#### **Modèle de données fonctionnel** 

- **Facture** _—  Document consolidant tout ou partie des consommations d'un séjour, avec le détail des taxes applicables._ **Attributs clés :** Numéro de facture • Périmètre (globale ou par service) • Montant HT/TTC • Taxes appliquées • Statut de règlement 

   - **Relations :** Une facture est rattachée à un folio et à un client ou une entreprise 

- **Compte city ledger** _—  Compte débiteur permettant à une entreprise partenaire de régler ses séjours à terme._ **Attributs clés :** Limite de crédit • Encours actuel • Conditions de paiement **Relations :** Un compte city ledger est rattaché à un partenaire commercial (Module 12) 

- **Créance** _—  Solde resté impayé après le départ d'un client, suivi jusqu'à son recouvrement._ 

_25_ / _38_ 

ERP SaaS Hôtelier — Cahier des charges fonctionnel — Volume 2 

**Attributs clés :** Montant • Date d'origine • Statut (en cours/recouvrée/passée en perte) • Historique de relance **Relations :** Une créance est rattachée à une facture et à un client 

### **Module 31 — Caisse** 

#### **Écrans attendus** 

- **Ouverture de caisse —** Déclaration du fond de caisse en début de service. 

- **Clôture de caisse —** Comptage et comparaison avec le solde théorique du système. 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Clôture de caisse en fin de service** 

1. Le caissier compte physiquement les espèces et moyens de paiement en caisse. 

2. Il saisit le montant constaté dans l'écran de clôture. 

3. Le système compare ce montant au solde théorique calculé à partir des transactions enregistrées. 

4. Tout écart est déclaré avec un motif, et validé par un responsable si le seuil paramétré est dépassé. 

#### **Modèle de données fonctionnel** 

**Session de caisse** _—  Période comprise entre l'ouverture et la clôture d'une caisse par un utilisateur donné._ **Attributs clés :** Fond de caisse initial • Solde théorique final • Solde constaté • Écart **Relations :** Une session de caisse est rattachée à un utilisateur et à un établissement 

### **Module 32 — Comptabilité générale** 

#### **Écrans attendus** 

- **Journal comptable —** Liste chronologique des écritures comptables générées par l'activité. 

- **Grand livre / Balance —** Consultation des soldes par compte comptable. 

- **Rapprochement bancaire —** Comparaison entre les mouvements comptables et les relevés bancaires. 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Génération automatique des écritures comptables** 

1. Une facture est émise et réglée dans le module Facturation. 

2. L'écriture comptable correspondante est générée automatiquement selon le plan comptable paramétré. 

3. Le comptable consulte le journal pour vérifier la cohérence des écritures du jour. 

4. En fin de mois, un rapprochement bancaire est effectué pour valider la concordance des mouvements. 

#### **Modèle de données fonctionnel** 

- **Écriture comptable** _—  Enregistrement d'une opération financière selon le plan comptable de l'établissement._ **Attributs clés :** Compte comptable • Montant débit/crédit • Date • Origine (facture, caisse, achat...) **Relations :** Une écriture comptable peut référencer une facture, un règlement ou un achat 

### **Module 33 — Achats** 

#### **Écrans attendus** 

- **Demande d'achat —** Formulaire de demande interne avec justification et service demandeur. 

- **Bon de commande —** Document transmis au fournisseur retenu suite à validation. 

- **Contrôle de réception —** Vérification de la conformité de la livraison par rapport à la commande. 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Cycle complet d'un achat** 

_26_ / _38_ 

ERP SaaS Hôtelier — Cahier des charges fonctionnel — Volume 2 

1. Un chef de service émet une demande d'achat pour des consommables. 

2. La demande est validée selon le circuit d'approbation défini. 

3. Un bon de commande est généré et transmis au fournisseur retenu. 

4. À la livraison, la marchandise est contrôlée par rapport au bon de commande. 

5. La facture fournisseur est rapprochée de la commande et de la réception avant mise en règlement. 

#### **Modèle de données fonctionnel** 

**Bon de commande** _—  Document formalisant une commande passée à un fournisseur._ 

**Attributs clés :** Fournisseur • Articles commandés • Montant total • Statut 

**Relations :** Un bon de commande est rattaché à une demande d'achat et donne lieu à une réception 

### **Module 34 — Stocks** 

#### **Écrans attendus** 

- **Vue des stocks par magasin —** Niveau de stock actuel par article et par magasin (cuisine, bar, technique...). 

- **Inventaire —** Saisie d'un inventaire physique et calcul des écarts avec le stock théorique. 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Réalisation d'un inventaire périodique** 

1. Le responsable stock lance un inventaire pour un magasin donné. 

2. Les quantités physiques constatées sont saisies article par article. 

3. Le système calcule automatiquement l'écart avec le stock théorique. 

4. Les écarts significatifs sont justifiés avant validation de l'inventaire. 

5. Le stock théorique est recalé sur les quantités constatées. 

#### **Modèle de données fonctionnel** 

**Article de stock** _—  Produit ou consommable suivi en quantité dans un ou plusieurs magasins._ 

**Attributs clés :** Désignation • Unité de mesure • Quantité en stock • Seuil d'alerte 

**Relations :** Un article de stock appartient à un magasin ; Un article peut être consommé par plusieurs modules (minibar, restaurant, housekeeping) 

_27_ / _38_ 

ERP SaaS Hôtelier — Cahier des charges fonctionnel — Volume 2 

## **8. RESSOURCES HUMAINES** 

### **Module 35 — Ressources humaines** 

#### **Écrans attendus** 

- **Dossier employé —** Informations contractuelles, coordonnées et historique d'un collaborateur. 

- **Planning par service —** Répartition des employés par créneau et par service (réception, housekeeping...). 

- **Demande de congé —** Formulaire de demande d'absence avec circuit de validation. 

- **Éléments variables de paie —** Consolidation des heures supplémentaires et primes en fin de période. 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Élaboration du planning hebdomadaire d'un service** 

1. Le chef de service consulte l'activité prévisionnelle (taux d'occupation, événements programmés). 

2. Il établit le planning de la semaine en respectant l'effectif minimum requis par service. 

3. Les employés consultent leur planning depuis leur espace personnel. 

4. Toute modification de planning déclenche une notification aux employés concernés. 

#### **Parcours 2 — Demande et validation d'un congé** 

1. Un employé soumet une demande de congé pour une période donnée. 

2. Le système vérifie que l'employé n'est pas déjà planifié sur cette période. 

3. Le chef de service valide ou refuse la demande selon les contraintes d'effectif. 

4. Le congé validé est automatiquement répercuté sur le planning du service. 

#### **Modèle de données fonctionnel** 

**Employé** _—  Collaborateur rattaché à un ou plusieurs services de l'établissement._ 

**Attributs clés :** Identité • Poste • Service de rattachement • Type de contrat 

**Relations :** Un employé est affecté à des créneaux de planning ; Un employé peut soumettre des demandes de congé 

**Créneau de planning** _—  Plage horaire durant laquelle un employé est affecté à un service donné._ **Attributs clés :** Date • Horaire de début/fin • Service 

**Relations :** Un créneau de planning est rattaché à un employé 

_28_ / _38_ 

ERP SaaS Hôtelier — Cahier des charges fonctionnel — Volume 2 

## **9. SÛRETÉ, CONFORMITÉ & RSE** 

### **Module 36 — Sécurité physique** 

#### **Écrans attendus** 

- **Gestion des badges —** Attribution et révocation des droits d'accès physiques par zone. 

- **Registre des incidents —** Déclaration et suivi des incidents de sécurité. 

- **Objets trouvés —** Enregistrement d'un objet trouvé avec localisation et description. 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Déclaration et suivi d'un incident de sécurité** 

1. Un agent de sécurité ou un employé constate un incident et le déclare dans le registre. 

2. L'incident est qualifié par gravité et affecté au responsable sécurité pour suivi. 

3. Si l'incident est grave, une alerte immédiate est envoyée à la direction. 

4. Le dossier est clôturé une fois les actions correctives réalisées et documentées. 

#### **Parcours 2 — Enregistrement d'un objet trouvé** 

1. Un employé remet un objet trouvé à la réception ou au service sécurité. 

2. L'objet est enregistré avec sa description, le lieu et la date de découverte. 

3. En cas de réclamation d'un client, l'objet est retrouvé dans le registre et restitué après vérification. 

#### **Modèle de données fonctionnel** 

- **Incident de sécurité** _—  Événement affectant la sûreté des personnes ou des biens, déclaré et suivi jusqu'à résolution._ **Attributs clés :** Nature • Gravité • Lieu • Statut 

**Relations :** Un incident de sécurité peut être rattaché à un client ou un employé 

**Objet trouvé** _—  Bien retrouvé dans l'établissement et conservé dans l'attente d'une réclamation._ **Attributs clés :** Description • Lieu de découverte • Date • Statut (en attente/restitué) **Relations :** Un objet trouvé peut être rattaché à un client réclamant 

### **Module 37 — RSE & Développement durable** 

#### **Écrans attendus** 

- **Tableau de suivi des consommations —** Évolution des consommations d'eau et d'énergie par établissement. 

- **Certifications environnementales —** Suivi des labels obtenus et de leur date de renouvellement. 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Suivi mensuel des consommations d'un établissement** 

1. Le responsable RSE saisit ou importe les relevés de consommation d'eau et d'énergie du mois. 

2. Le système calcule les indicateurs de consommation par chambre occupée. 

3. Les résultats sont consolidés au niveau groupe pour le reporting RSE global. 

#### **Modèle de données fonctionnel** 

**Relevé de consommation** _—  Mesure périodique de la consommation d'eau ou d'énergie d'un établissement._ **Attributs clés :** Type de ressource • Période • Quantité consommée 

**Relations :** Un relevé de consommation est rattaché à un établissement 

_29_ / _38_ 

ERP SaaS Hôtelier — Cahier des charges fonctionnel — Volume 2 

## **10. PILOTAGE, INTELLIGENCE & COMMUNICATION** 

### **Module 38 — Marketing Automation** 

#### **Écrans attendus** 

- **Segmentation client —** Constitution d'un segment selon des critères combinés (fidélité, historique, préférences, score comportemental). 

- **Créateur de campagne —** Configuration du message, du canal et du segment cible d'une campagne. 

- **Éditeur de workflow marketing —** Définition visuelle d'un déclencheur automatique de type « si... alors... ». 

- **Résultats de campagne —** Suivi des taux d'ouverture, de clic et de conversion. 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Lancement d'une campagne de réactivation** 

1. Le service marketing définit un segment : clients Gold n'ayant pas séjourné depuis 12 mois. 

2. Il crée une campagne email avec une offre de réactivation dédiée. 

3. La campagne est envoyée au segment ciblé ayant consenti à recevoir des communications. 

4. Les résultats (ouverture, clic, réservations générées) sont suivis dans le tableau de bord. 

#### **Parcours 2 — Configuration d'un workflow automatique pour client récurrent** 

1. Le service marketing ouvre l'éditeur de workflow et définit la condition : « client ayant séjourné à cette période lors des 3 dernières années ». 

2. Il configure l'action déclenchée : envoi automatique d'une offre de réservation anticipée 60 jours avant la date anniversaire du séjour. 

3. Le workflow est activé et s'exécute automatiquement, sans intervention manuelle répétée, pour chaque client remplissant la condition. 

4. Chaque exécution du workflow est tracée et ses résultats consolidés dans le tableau de bord marketing. 

#### **Modèle de données fonctionnel** 

**Campagne marketing** _—  Action de communication ciblée envoyée à un segment de clients._ 

**Attributs clés :** Canal • Message • Segment cible • Statut • Résultats (ouverture, conversion) **Relations :** Une campagne cible un segment de clients ayant donné leur consentement 

**Workflow marketing** _—  Règle automatique « si... alors... » déclenchant une action marketing en réaction à un événement ou une condition client._ 

**Attributs clés :** Condition de déclenchement • Délai • Action exécutée • Statut (actif/inactif) **Relations :** Un workflow marketing cible un segment ou un client individuel (Module 24) 

### **Module 39 — Gestion documentaire** 

#### **Écrans attendus** 

- **Coffre-fort documentaire —** Classement des documents par entité (client, employé, fournisseur). 

- **Alertes d'archivage —** Liste des documents arrivant à échéance de conservation légale. 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Dépôt et classement d'un document** 

1. Un utilisateur dépose un document (contrat, facture, pièce d'identité). 

2. Le système propose un classement automatique selon la catégorie et l'entité concernée. 

3. Le document est archivé et devient consultable selon les droits d'accès définis. 

4. À l'approche de la fin de la durée légale de conservation, une alerte est générée. 

_30_ / _38_ 

ERP SaaS Hôtelier — Cahier des charges fonctionnel — Volume 2 

#### **Modèle de données fonctionnel** 

**Document** _—  Fichier classé et archivé, rattaché à une entité de la plateforme._ 

**Attributs clés :** Catégorie • Entité rattachée • Date de dépôt • Durée de conservation **Relations :** Un document peut être rattaché à un client, un employé ou un fournisseur 

### **Module 40 — Business Intelligence & Reporting** 

#### **Écrans attendus** 

- **Tableau de bord établissement —** Indicateurs clés (occupation, ADR, RevPAR) pour un établissement donné. 

- **Tableau de bord groupe —** Vue consolidée multi-établissements avec filtres par ville, pays ou marque. 

- **Générateur de rapports —** Création de rapports personnalisés à exporter. 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Consultation de la performance consolidée par le siège** 

1. Le directeur groupe accède au tableau de bord consolidé. 

2. Il filtre la vue par marque ou par pays selon l'analyse souhaitée. 

3. Il identifie un établissement en sous-performance sur le RevPAR. 

4. Il accède au détail de cet établissement pour comprendre l'origine de l'écart. 

#### **Modèle de données fonctionnel** 

**Indicateur de performance** _—  Mesure calculée périodiquement pour suivre la performance d'un établissement ou d'un groupe._ 

- **Attributs clés :** Nom de l'indicateur (ADR, RevPAR, GOPPAR...) • Valeur • Période • Niveau d'agrégation (établissement/groupe) 

**Relations :** Un indicateur consolidé au niveau groupe peut être détaillé jusqu'à l'établissement d'origine 

### **Module 41 — Notifications & Workflow** 

#### **Écrans attendus** 

- **Centre de notifications —** Liste des alertes reçues par l'utilisateur, filtrable par type. 

- **Préférences de notification —** Choix du canal de réception par type d'alerte. 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Déclenchement automatique d'une alerte VIP** 

1. Un client à fort niveau de fidélité effectue une réservation. 

2. Le système détecte son statut VIP et génère une alerte à l'approche de son arrivée. 

3. La réception et la gouvernante reçoivent la notification pour préparer un accueil adapté. 

4. L'alerte est consultable dans le centre de notifications jusqu'à l'arrivée du client. 

#### **Modèle de données fonctionnel** 

**Notification** _—  Alerte générée automatiquement suite à un événement métier et diffusée vers un ou plusieurs utilisateurs._ 

**Attributs clés :** Type d'alerte • Canal de diffusion • Statut (lue/non lue) • Urgence **Relations :** Une notification est rattachée à un événement métier et à un ou plusieurs destinataires 

### **Module 42 — Intelligence Artificielle** 

#### **Écrans attendus** 

- **Recommandation tarifaire —** Suggestion de prix par catégorie et par date, avec les facteurs explicatifs de la recommandation. 

_31_ / _38_ 

ERP SaaS Hôtelier — Cahier des charges fonctionnel — Volume 2 

- **Assistant conversationnel (chatbot) —** Interface de dialogue pour les questions fréquentes des clients, intégrée au portail self-service. 

- **Tableau de scoring client —** Vue des scores de propension calculés par client (voir Module 24). 

#### **Parcours utilisateurs** 

#### **Parcours 1 — Validation d'une recommandation tarifaire par le Revenue Manager** 

1. Le système calcule une recommandation de prix pour une catégorie de chambre à J+10, sur la base de la demande prévisionnelle. 

2. La recommandation est présentée au Revenue Manager avec les facteurs qui la justifient (occupation actuelle, historique, concurrence). 

3. Le Revenue Manager valide, ajuste manuellement ou rejette la recommandation. 

4. Si validée, la recommandation est appliquée automatiquement dans le module Tarification (Module 8). 

5. Le choix du Revenue Manager (validé, ajusté, rejeté) est conservé pour affiner les recommandations futures. 

#### **Parcours 2 — Résolution d'une demande client via l'assistant conversationnel** 

1. Un client pose une question courante depuis le portail self-service (horaires du petit-déjeuner, code wifi). 

2. L'assistant conversationnel répond directement si la question fait partie des cas couverts. 

3. Si la demande dépasse les cas couverts, elle est transmise à la réception avec le contexte de la conversation. 

#### **Modèle de données fonctionnel** 

**Recommandation IA** _—  Suggestion générée par le système (tarif, action marketing) accompagnée de ses facteurs explicatifs, soumise à validation humaine._ 

**Attributs clés :** Type de recommandation • Valeur suggérée • Facteurs explicatifs • Statut (proposée/validée/rejetée) **Relations :** Une recommandation tarifaire est rattachée à une catégorie de chambre et une période (Module 8) ; Une recommandation est validée par un utilisateur habilité 

_32_ / _38_ 

ERP SaaS Hôtelier — Cahier des charges fonctionnel — Volume 2 

## **11. Parcours transverses par acteur** 

Les sections précédentes détaillent chaque module isolément. Cette section adopte le point de vue inverse : pour chaque acteur clé de l'écosystème, elle illustre un enchaînement réaliste de scénarios traversant plusieurs modules, afin de vérifier la cohérence bout-en-bout du système. Prises ensemble, ces situations couvrent la quasi-totalité des 42 modules du Volume 1. 

### **Le Réceptionniste** 

_Point de passage de la quasi-totalité des flux clients, la réception mobilise à elle seule une dizaine de modules au cours d'une même journée._ 

#### **Scénario 1 — Prise d'une réservation individuelle** 

1. Un client appelle pour réserver une chambre Deluxe pour trois nuits (Module 3, Types de chambres). 

2. Le réceptionniste vérifie la disponibilité et le tarif de saison en cours (Module 8, Tarification), rattaché à une Politique « Semi-flexible 7 jours » (Module 6, Configuration). 

3. Le système vérifie automatiquement que le client n'est pas signalé en liste noire (Module 24, CRM/CDP). 

4. La réservation est créée et confirmée (Module 9, Réservations), une garantie par empreinte bancaire est prise selon la politique rattachée. 

5. Un email de confirmation est envoyé automatiquement (Module 41, Notifications). 

#### **Scénario 2 — Arrivée d'un client fidèle avec préférences connues** 

1. Le client se présente ; sa réservation est retrouvée et son profil affiche son historique et ses préférences (Modules 24 et 25) : chambre calme, oreiller ferme, étage élevé. 

2. Le check-in est réalisé : pièce d'identité scannée, fiche de police générée en un clic, signature électronique (Module 14). 

3. La chambre est attribuée en tenant compte des préférences et du statut de fidélité Gold du client (Module 26). 

4. Le contrôle minibar de la chambre a été fait la veille par la gouvernante (Module 17) ; le stock est à jour. 

5. L'arrivée est consignée dans la main courante (Module 14). 

#### **Scénario 3 — En cours de séjour : supplément, transfert, réclamation** 

1. Le client demande un lit d'appoint pour son enfant ; l'article est ajouté sur le folio (Module 14). 

2. Le lendemain, une panne de climatisation contraint à transférer le client vers une autre chambre de même catégorie (Module 9, transfert), l'historique du séjour est conservé. 

3. Le client se plaint du bruit de la chambre voisine ; la réclamation est enregistrée et un geste commercial modéré est accordé (Module 28). 

4. L'incident est visible dans la fiche client pour les prochains séjours (Module 24). 

#### **Scénario 4 — Départ avec facturation ventilée** 

1. Le client, en voyage d'affaires, demande une facture pour l'hébergement et une facture séparée pour la restauration (Module 30, facturation par service). 

2. Le solde est réglé par carte ; l'encaissement est enregistré en caisse (Module 31). 

3. La chambre repasse en statut « Sale », visible sur la Room List consultée par la gouvernante (Module 2). 

4. Une enquête de satisfaction est programmée automatiquement pour envoi quelques heures après le départ (Module 27). 

_33_ / _38_ 

ERP SaaS Hôtelier — Cahier des charges fonctionnel — Volume 2 

### **La Gouvernante & l'équipe Housekeeping** 

_Actrice centrale de la disponibilité réelle des chambres, la gouvernante coordonne le nettoyage, remonte les anomalies techniques et s'appuie sur le planning du personnel._ 

#### **Scénario 1 — Organisation de la journée** 

1. En début de service, la gouvernante consulte le planning de nettoyage généré automatiquement selon les départs et arrivées prévus (Module 15). 

2. Elle vérifie l'effectif du jour sur le planning du personnel (Module 35, RH). 

3. Elle répartit les chambres à traiter entre les agents, en priorisant celles des arrivées de l'après-midi. 

#### **Scénario 2 — Cycle de nettoyage et anomalie technique** 

1. Un agent nettoie une chambre et constate un robinet qui fuit ; il signale l'anomalie depuis son interface terrain (Module 16, Maintenance). 

2. Un ticket de maintenance est créé automatiquement et affecté au responsable technique. 

3. La chambre, dont la panne n'est pas critique, reste disponible mais le ticket est suivi jusqu'à résolution. 

4. Une fois le ménage terminé, la gouvernante inspecte et valide la chambre, qui repasse « Libre / propre » (Module 2). 

### **Le Serveur / Barman (Point de Vente)** 

_Au bar comme au restaurant, cet acteur travaille en multivente permanente et alimente en continu les folios des clients résidents._ 

#### **Scénario 1 — Service simultané de plusieurs tables au bar** 

1. Le barman ouvre une première vente pour un couple au comptoir (Module 19). 

2. Avant l'encaissement, un groupe de trois clients arrive ; une seconde vente indépendante est ouverte en parallèle (multivente, Module 19). 

3. Il bascule entre les deux ventes pour ajouter des articles sans jamais les mélanger. 

4. Chaque article commandé décrémente le stock du bar (Module 34, Stocks). 

#### **Scénario 2 — Room service et report sur folio** 

1. Un client résident commande un plateau-repas depuis sa chambre via QR code (Module 20, Room Service). 

2. La commande est transmise en cuisine, préparée puis livrée en chambre. 

3. Le montant est automatiquement imputé sur le folio du client (Module 14, folio), sans passage en caisse. 

### **Le Revenue Manager** 

_Garant de la performance commerciale, il ajuste les tarifs, surveille la concurrence et arbitre entre les recommandations du système et son jugement métier._ 

#### **Scénario 1 — Ajustement tarifaire sur une période de forte demande** 

1. Une alerte de yield signale un taux d'occupation prévisionnel élevé à J-15 pour les catégories Deluxe (Module 8, Tarification). 

2. Il consulte le comparateur de rate shopping pour vérifier le positionnement face à la concurrence (Module 8). 

3. Il reçoit une recommandation de l'assistant IA proposant une hausse tarifaire de 12 %, avec les facteurs explicatifs affichés (Module 42, Intelligence Artificielle). 

4. Il valide la recommandation ; le nouveau tarif est diffusé simultanément vers le moteur de réservation directe et les canaux OTA (Module 10, Distribution). 

_34_ / _38_ 

ERP SaaS Hôtelier — Cahier des charges fonctionnel — Volume 2 

#### **Scénario 2 — Création d'une nouvelle politique tarifaire** 

1. Il crée une nouvelle Politique « Non-remboursable -20 % » dans le module Configuration (Module 6). 

2. Il rattache cette politique à un nouveau tarif promotionnel pour la basse saison (Module 8), profitant des plages de nuits déjà paramétrées. 

3. Le tarif est publié et devient visible sur le site direct et les OTA connectées. 

### **Le Commercial (Sales CRM / Ventes B2B)** 

_Il pilote la vente de volumes importants — groupes, séminaires, entreprises — bien en amont de la réservation ellemême._ 

#### **Scénario 1 — De la prospection à l'événement d'entreprise** 

1. Une entreprise contacte l'hôtel pour organiser un séminaire de 80 personnes avec hébergement de 40 chambres (Module 13, Sales CRM). 

2. Le commercial qualifie le prospect, négocie un tarif de groupe et construit un devis incluant hébergement, salle et restauration. 

3. Le devis validé donne lieu à un contrat signé électroniquement ; un partenaire commercial est créé (Module 12, Gestion commerciale). 

4. La signature déclenche automatiquement la création de l'allotement de 40 chambres (Module 9, Réservations). 

5. En parallèle, la salle de conférence est réservée et configurée (Module 22), et l'événement complet est planifié avec restauration traiteur (Module 23, Gestion des événements). 

6. Le commercial suit sa performance et sa commission sur le tableau de bord commercial (Module 13). 

### **Le Comptable / la Direction financière** 

_Il boucle le cycle financier de l'établissement : encaissements, créances, comptes fournisseurs et écritures comptables._ 

#### **Scénario 1 — Clôture de caisse et suivi des créances** 

1. En fin de journée, le caissier clôture sa caisse ; le montant compté est comparé au solde théorique (Module 31, Caisse). 

2. Un client parti la veille avec un solde impayé apparaît en créance à recouvrer (Module 30, Facturation). 

3. Une relance est programmée selon le processus de suivi des créances. 

#### **Scénario 2 — Cycle achats-fournisseurs et comptabilité** 

1. L'économe déclenche une demande d'achat de linge de maison, validée selon le workflow défini (Module 6, Configuration) car le montant dépasse le seuil managérial. 

2. Un bon de commande est émis (Module 33, Achats) puis la réception de la marchandise vient réapprovisionner le stock (Module 34, Stocks). 

3. La facture fournisseur est rapprochée de la commande et de la réception avant règlement. 

4. L'ensemble des opérations (factures clients, caisse, achats) alimente automatiquement le journal comptable (Module 32, Comptabilité générale). 

### **Le Responsable Maintenance** 

_Il assure la continuité technique de l'établissement, en réaction aux signalements comme en prévention planifiée._ 

#### **Scénario 1 — De la panne signalée à la remise en service** 

1. Un ticket est créé automatiquement suite au signalement d'une fuite par la gouvernante (Module 16, Maintenance ← Module 15, Housekeeping). 

2. La chambre concernée est automatiquement bloquée à la vente le temps de l'intervention (Module 2, Chambres). 

_35_ / _38_ 

ERP SaaS Hôtelier — Cahier des charges fonctionnel — Volume 2 

3. L'agent de maintenance intervient, utilise une pièce détachée prélevée sur le stock technique (Module 34, Stocks). 

4. Le ticket est clôturé, la chambre redevient disponible et repasse en statut « Sale » pour un dernier contrôle avant remise en vente. 

### **Le Client** 

_Du premier clic sur le site de réservation jusqu'à l'avis laissé après le séjour, le parcours client traverse la plupart des modules orientés expérience._ 

#### **Scénario 1 — Réservation directe et préparation du séjour** 

1. Le client découvre le site de réservation, personnalisé aux couleurs de l'établissement (Module 6, charte graphique), et réserve une chambre avec petit-déjeuner (Module 11, Booking Engine). 

2. Quelques jours avant l'arrivée, il reçoit un lien de check-in en ligne qu'il complète depuis son téléphone (Module 29, Self-service). 

3. Il demande, via le portail, un service de pressing pour son arrivée (Module 18, Blanchisserie). 

#### **Scénario 2 — Pendant le séjour** 

1. Le client réserve un soin au spa depuis l'application (Module 21). 

2. Il commande un dîner en chambre en fin de soirée (Module 20, Room Service). 

3. Comme il séjourne pour la troisième fois cette année, il reçoit une notification de surclassement offert, déclenchée par son score de propension (Module 38, Marketing Automation, à partir du Module 24, CDP). 

#### **Scénario 3 — Après le départ** 

1. Une enquête de satisfaction lui est envoyée quelques heures après son check-out (Module 27, Réputation & Satisfaction). 

2. Ses points de fidélité sont crédités automatiquement et son niveau progresse vers le statut Platinum (Module 26, Programme de fidélité). 

3. Trois mois plus tard, un workflow marketing automatique lui envoie une offre pour l'anniversaire de son séjour (Module 38). 

### **Le Super Admin SaaS (Éditeur de la plateforme)** 

_Contrairement aux autres acteurs, il opère au niveau de la plateforme elle-même, au service de l'ensemble des clients (groupes et établissements)._ 

#### **Scénario 1 — Onboarding d'un nouveau client** 

1. Un nouveau groupe hôtelier signe un contrat ; le Super Admin crée le groupe et son premier établissement (Module 1). 

2. Il active une période d'essai gratuit sur l'offre « Pro » (Module 7, Abonnements SaaS). 

3. Il configure les accès et rôles initiaux de l'équipe du client (Module 4, Administration). 

4. Il active la passerelle de paiement et la connexion aux OTA pour cet établissement (Module 5, Intégrations). 

#### **Scénario 2 — Suivi d'un incident et d'un dépassement de quota** 

1. Un incident de sécurité est signalé sur un établissement client ; le Super Admin y accède exceptionnellement dans le cadre du support, action tracée dans l'audit (Module 36, Sécurité physique et Module 4). 

2. Un établissement dépasse son quota mensuel de SMS ; une alerte automatique est envoyée au client et au Super Admin (Module 41, Notifications, et Module 7). 

3. Le client accepte une facturation à l'usage au-delà du quota plutôt qu'une mise à niveau immédiate de forfait. 

_36_ / _38_ 

ERP SaaS Hôtelier — Cahier des charges fonctionnel — Volume 2 

### **La Direction Générale / le Siège du groupe** 

_Elle pilote la performance consolidée de plusieurs établissements et porte les engagements RSE du groupe._ 

#### **Scénario 1 — Pilotage consolidé** 

1. Le directeur groupe consulte le tableau de bord consolidé multi-établissements, filtré par marque (Module 40, Business Intelligence). 

2. Il identifie un établissement en sous-performance sur le RevPAR et transmet l'alerte au Revenue Manager concerné. 

3. Il consulte le reporting RSE consolidé (consommations d'eau et d'énergie) avant une réunion avec un partenaire de certification environnementale (Module 37, RSE). 

4. Il retrouve un contrat archivé dans le coffre-fort documentaire pour une négociation en cours (Module 39, Gestion documentaire). 

_37_ / _38_ 

ERP SaaS Hôtelier — Cahier des charges fonctionnel — Volume 2 

## **12. Conclusion & prochaines étapes** 

Ce Volume 2 complète la vue macro du Volume 1 en donnant, pour chaque module, une base concrète pour la conception des interfaces (écrans), la compréhension des usages réels (parcours utilisateurs) et la structuration de l'information (modèle de données fonctionnel). 

Ces éléments constituent une passerelle directe vers les prochaines étapes du projet : 

1. Validation croisée des parcours utilisateurs par les équipes métier de chaque service. 

2. Élaboration de maquettes graphiques (wireframes) à partir de la liste des écrans attendus. 

3. Consolidation du modèle de données fonctionnel en un modèle conceptuel unique inter-modules. 

4. Rédaction du cahier des charges technique : architecture, choix technologiques, modèle de données physique et spécifications d'API. 

_Document rédigé à titre d'approfondissement fonctionnel. Chaque parcours pourra être enrichi de variantes et de cas d'erreur lors de la phase de conception détaillée._ 

_38_ / _38_ 

