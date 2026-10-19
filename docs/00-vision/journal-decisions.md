# Journal des décisions

> **Rôle de ce document** : tracer, dans l'ordre chronologique, chaque arbitrage pris pendant la reconstruction documentaire, avec son contexte et ses conséquences.
> **À qui il sert** : à un futur développeur ou assistant IA qui a besoin de comprendre **pourquoi** une règle est ce qu'elle est, avant de proposer de la changer.

## Convention

- Une décision = une entrée, numérotée `D-NNN`, jamais renumérotée.
- Une décision peut être **superseded** par une décision ultérieure : on ne réécrit jamais l'entrée d'origine, on ajoute la nouvelle et on marque l'ancienne.
- Distinction avec les [ADR](../decisions/) : un ADR documente une décision **d'architecture technique** (comment on implémente). Ce journal trace les décisions **de cadrage métier et de gouvernance documentaire** (ce qu'il faut faire, et pourquoi). Les deux se renvoient l'un à l'autre.
- Statuts : `Acté` · `Ouvert` (en attente d'arbitrage) · `Superseded par D-NNN`.

---

## Session du 8 août 2026 — reconstruction documentaire

Contexte général : le produit n'est pas en production. Du code existe, produit par plusieurs ingénieurs sans gouvernance claire, et ne respecte pas strictement le métier voulu. La documentation existante est partiellement fausse. Une reconstruction documentaire complète est engagée pour servir de cadre de référence obligatoire aux développements futurs.

---

### D-001 — La documentation `docs/` devient la référence obligatoire, au-dessus du code et des specs

**Statut** : Acté

**Contexte** — Trois sources coexistent et se contredisent : les cahiers des charges d'origine (`specs/`), la documentation accumulée en cours de route, et le code réel. Aucune ne fait autorité de façon établie, ce qui a permis à chaque intervenant d'interpréter le métier à sa façon.

**Décision** — Hiérarchie des sources, sans ambiguïté :
1. **`docs/`** fait foi pour le métier et l'architecture cible.
2. **`specs/`** explique l'intention d'origine et sert de justification historique.
3. **Le code existant** n'est qu'une source d'information sur le comportement actuel. Il ne fait **jamais** autorité sur le métier.

**Conséquences** — Un écart entre le code et `docs/` est un défaut du code, pas une mise à jour de la documentation. Une règle métier ne peut pas être introduite par déduction depuis le code sans validation explicite (voir [P12](principes-directeurs.md#p12--une-règle-métier-a-une-source-déclarée)).

---

### D-002 — Référentiel figé à 42 modules, numérotation définitive

**Statut** : Acté

**Contexte** — Les specs se contredisent sur le décompte : 38 modules annoncés au Volume 1 §1.4, 42 cartographiés au §3, 41 cités au Volume 3 §9.2. La numérotation M1 → M42 est en revanche stable et déjà employée dans le code et les échanges.

**Décision** — Le référentiel est de **42 modules, numérotés M1 à M42**. La numérotation est définitive : un module conserve son numéro même s'il est renommé, fusionné, reporté ou abandonné.

**Conséquences** — Le vocabulaire « M9 » désigne les Réservations pour toujours. Aucune renumérotation n'est autorisée, y compris si des modules disparaissent du périmètre.

---

### D-003 — Les specs sont transcrites en markdown ; les `.docx` sont figés

**Statut** : Acté

**Contexte** — Les trois cahiers des charges n'existaient qu'en `.docx` dans `docs/specs/`, tout en étant déclarés « spec of record » dans `AGENTS.md`. Un format binaire n'est ni lisible directement par un assistant IA, ni comparable ligne à ligne, ni citable précisément.

**Décision** — Transcription fidèle des trois volumes en markdown dans `specs/` à la racine. Les `.docx` d'origine sont conservés figés dans `specs/_origine/`. La transcription n'ajoute, ne retire et ne reformule aucun contenu.

**Conséquences** — Toute règle documentée peut désormais citer sa source précisément. Les specs ne sont pas corrigées pour coïncider avec la cible actuelle : ce serait effacer la trace de l'évolution du produit. Les divergences se documentent dans `docs/`.

---

### D-004 — Archivage de la documentation de pilotage obsolète

**Statut** : **Superseded par [D-010](#d-010--la-documentation-obsolète-est-supprimée-git-est-larchive)**

**Contexte** — `PLAN.md`, `HOTFIX-CHECKLIST.md`, `AGENT-HANDOVER.md`, `docs/sprints/` (28 fichiers) et `docs/modules/` (8 fiches techniques + matrice d'intégration) décrivaient un état daté du 30 juillet 2026. Six affirmations ont été vérifiées comme fausses sur disque (ESLint, tests E2E, i18n, ADR manquants, référence à un fichier de spec inexistant, travaux déclarés « à venir » déjà livrés).

**Décision** — Déplacement en bloc vers `docs/99-archive/`, avec un en-tête déclarant le dossier hors service. Suppression de `docs/operations/next-session-prompt.md` (prompt jetable, sans valeur documentaire). Les ADR 0013, 0015, 0023, 0024, 0025 et 0030 sont archivés : ce sont des rapports d'audit ou des plans, pas des décisions d'architecture.

**Conséquences** — Un futur assistant IA ne peut plus se cadrer sur un document faux. L'historique reste consultable pour comprendre la forme du code existant.

---

### D-005 — La numérotation des ADR existants est conservée ; les nouveaux démarrent à 0031

**Statut** : Acté

**Contexte** — La structure documentaire cible prévoyait un dossier `03-decisions/`. Or `docs/decisions/` contient déjà 30 ADR, référencés dans le code, dans `AGENTS.md` et entre eux.

**Décision** — `docs/decisions/` est conservé tel quel et tient le rôle de `03-decisions`. Aucune renumérotation. Les nouvelles décisions d'architecture issues de cette reconstruction sont numérotées à partir de **ADR-0031**.

**Conséquences** — Aucun lien cassé. Le coût est une numérotation qui ne démarre pas à 1 dans la nouvelle arborescence — coût jugé très inférieur à celui d'une renumérotation.

---

### D-006 — Trois niveaux d'autorité ; la Marque est un attribut du Groupe

**Statut** : Acté

**Contexte** — Les specs définissent une hiérarchie à sept niveaux : `Super Admin > Groupe > Marque > Établissement > Département > Utilisateur > Terminal` (Volume 1 §Module 1, Volume 3 §5). Le code implémente la Marque comme entité de premier plan : table `brands`, `establishments.brand_id`, endpoints CRUD, écran d'administration, thèmes graphiques par marque. La cible métier retenue ne comporte que trois niveaux.

**Décision** — Le modèle retient **trois niveaux d'autorité** : Super Admin, Groupe, Établissement. La **Marque est conservée** comme **attribut de regroupement porté par le Groupe** : elle qualifie et regroupe des établissements (identité commerciale, charte graphique, standards de service). Elle n'a **ni portail, ni rôles propres, ni données d'exploitation**.

Département, Utilisateur et Terminal ne sont pas des niveaux d'autorité mais des **objets internes à l'établissement**.

**Conséquences** — Le code existant relatif aux marques (`brands`, `brand_id`, `brand_themes`) reste valide et n'est pas à démonter. Ce qui change est son statut conceptuel : une marque ne peut jamais devenir un critère d'isolation des données ni un périmètre de droits. Un filtre par marque est une lecture transverse au niveau groupe, soumise à [P3](principes-directeurs.md#p3--toute-donnée-consolidée-est-traçable-jusquà-son-établissement).

---

### D-007 — La souscription est rattachée au Groupe et porte un quota d'établissements

**Statut** : Acté

**Contexte** — Le Volume 1 §Module 7 laisse l'ambiguïté ouverte : « gestion de l'abonnement par groupe **/** établissement ». Le code a tranché implicitement pour l'établissement (tables de souscription portant `establishment_id`). La question conditionne tout le module M7 et le parcours de création d'un établissement.

**Décision** — La souscription est rattachée au **Groupe**. Elle porte un **quota d'établissements** parmi ses attributs. Le responsable de groupe **crée** un établissement dans la limite de son quota, mais la création n'est effective qu'après **validation du Super Admin**.

Le parcours est donc à deux étapes : *création par le groupe* → *validation par l'éditeur* → *établissement actif*. Un établissement en attente de validation existe mais n'est pas exploitable.

**Conséquences** — Écart significatif avec le code actuel, où `POST /establishments` crée directement et sans validation, et où la souscription est portée par l'établissement. À traiter en détail dans la fiche M7 et dans le niveau Groupe. Le dépassement de quota, le comportement en cas de souscription suspendue et le sort des établissements au-delà du quota après une baisse de forfait restent à préciser au lot correspondant.

---

### D-008 — L'accès de l'éditeur aux données d'exploitation est limité au support tracé

**Statut** : Acté

**Contexte** — Le code (ADR-0020) accorde à tout compte `is_platform_admin` un **bypass complet** de l'isolation multi-tenant sur l'ensemble des routes, avec pour seul garde-fou l'écriture d'une entrée d'audit. Les specs sont plus restrictives : « il n'a pas accès aux données d'exploitation courantes d'un établissement sans autorisation explicite » (Volume 1 §Module 1), accès « dans le cadre du support technique » (§Module 7). Trois postures étaient possibles : interdiction totale, support encadré, ou accès libre tracé.

**Décision** — **Support encadré.** L'éditeur n'accède aux données d'exploitation d'un établissement que dans un cadre réunissant quatre conditions cumulatives :
1. **motivé** par une demande de support identifiée ;
2. **limité dans le temps** ;
3. **tracé** dans le journal d'audit ;
4. **visible du client**, qui sait qu'un intervenant plateforme a accédé à ses données.

Hors de ce cadre, l'éditeur ne voit que des compteurs agrégés et des données de souscription.

**Conséquences** — Le bypass actuel est trop large sur trois points : il est permanent, il n'exige aucun motif, et il est invisible du client. L'écart est à documenter dans la fiche M4 et dans le niveau Super Admin, et l'ADR-0020 sera réécrit en conséquence. La durée de validité d'un accès support et la nature exacte de la notification au client restent à préciser.

---

### D-009 — Guest 360° : la fiche client appartient à l'établissement, le groupe tient un annuaire de correspondance

**Statut** : Acté

**Contexte** — C'est la contradiction la plus difficile du modèle. Le Volume 1 §Module 24 pose que « l'historique client est visible par tout établissement du groupe si la consolidation Guest 360° est activée », ce qui contredit frontalement l'isolation stricte par établissement. Le Volume 3 §6.4 ne tranche pas : `guests(id, establishment_id **ou groupe**, ...)`. Or le client physique est naturellement transverse : dédoublonnage, fidélité, liste noire, RGPD.

**Décision** — **Chaque établissement possède sa propre fiche client.** Le groupe tient un **annuaire de correspondance** qui établit que plusieurs fiches d'établissements différents désignent la même personne physique. Le groupe ne possède aucune fiche client.

La vue Guest 360° est donc une **lecture transverse construite à la demande** à partir des fiches d'établissements, jamais un enregistrement consolidé stocké au niveau groupe.

**Conséquences** — Conforme à [P2](principes-directeurs.md#p2--le-groupe-fédère-il-ne-possède-pas) et [P3](principes-directeurs.md#p3--toute-donnée-consolidée-est-traçable-jusquà-son-établissement) : chaque élément de la vue 360° reste attribuable à l'établissement qui l'a produit. Coût assumé : la construction de la vue est plus complexe qu'une lecture directe, et l'appariement des identités devient un mécanisme à part entière (fiabilité, doublons, fusion, dé-fusion).

Questions ouvertes à traiter dans les fiches M24, M25 et M26 : sur quels critères deux fiches sont-elles appariées ; l'appariement est-il automatique ou validé ; la liste noire s'applique-t-elle au périmètre établissement ou groupe ; les points de fidélité sont-ils gagnés et consommables au niveau établissement ou groupe ; comment une demande de droit à l'oubli se propage-t-elle à toutes les fiches appariées.

---

### D-010 — La documentation obsolète est supprimée ; git est l'archive

**Statut** : Acté — **supersède [D-004](#d-004--archivage-de-la-documentation-de-pilotage-obsolète)**

**Contexte** — D-004 avait retenu un archivage dans `docs/99-archive/` plutôt qu'une suppression, pour conserver la trace. À l'usage, cette solution se retourne contre son objectif : le dépôt a pour finalité d'être un cadre de référence **sans ambiguïté**, et il contiendrait un dossier entier de documents faux qu'un futur assistant IA pourrait lire et prendre pour argent comptant. Un en-tête « ne pas lire » ne protège de rien.

**Décision** — Suppression pure et simple. **L'historique git est l'archive** : tout le contenu reste consultable et restaurable, sans polluer l'arborescence de travail.

Supprimés : `PLAN.md`, `HOTFIX-CHECKLIST.md`, `AGENT-HANDOVER.md`, `ONBOARDING.md`, `docs/sprints/` (28 fichiers), `docs/modules/` (8 fiches techniques + matrice d'intégration), les ADR 0013, 0015, 0023, 0024, 0025 et 0030 (rapports d'audit et plans, pas des décisions d'architecture), `docs/architecture/0008-frontend-refactor.md` et `docs/architecture/powersync-mongodb-dev.md`, `docs/operations/next-session-prompt.md`.

`ONBOARDING.md` est supprimé plutôt que conservé : il renvoyait vers `PLAN.md` et les sprints, tous supprimés. Il sera réécrit au dernier lot, une fois la documentation complète.

**Conséquences** — Le dépôt ne contient plus que de la documentation vraie et utile. Retrouver un document supprimé se fait par l'historique git, ce qui est le rôle d'un système de version.

**Constat d'audit conservé ici** — Les documents supprimés contenaient au moins six affirmations vérifiées fausses sur disque le 8 août 2026. Ce constat est ce qui justifie la suppression, et mérite d'être conservé :

| Affirmation | Où | Réalité constatée |
|---|---|---|
| « ESLint / Prettier non configurés » | `PLAN.md` §3.2 | `hotel-erp-web/apps/app/eslint.config.mjs` existe |
| « 0 test E2E » | `PLAN.md` §3.2 et §4 (C10) | `apps/app/e2e/smoke.spec.ts` et `e2e/offline-isolation.spec.ts` existent |
| « i18n absent, toutes les chaînes hardcodées en français » | `PLAN.md` §3.2 | `apps/app/src/i18n/` contient `fr.json`, `en.json` et un sélecteur de langue |
| « ADR 0016 à 0022 référencés mais pas authored » | `PLAN.md` §3.5 et §4 (C8) | Les sept fichiers existaient déjà |
| Source spec = `Cahier_des_Charges_..._Volume2 (3).md` | `modules/integration-matrix.md`, en-tête | Ce fichier n'a jamais existé à cet emplacement |
| Buildings / wings / floors en « future work » | `modules/01-establishments.md` | La migration `create_buildings_wings_floors` était livrée |

Deux erreurs de même nature subsistent dans `AGENTS.md` (racine), à corriger lors de sa réécriture : Storybook y est documenté en détail alors que `.storybook/` n'existe pas sur disque, et le projet y est décrit comme « two-repo setup » alors qu'il s'agit d'un dépôt git unique.

---

### D-011 — Le « vendor staff » n'est pas un quatrième acteur : c'est le catalogue de rôles du périmètre plateforme

**Statut** : Acté

**Contexte** — L'ADR-0020 §4 décrit un acteur « vendor staff » comme des utilisateurs à accès contractuel sur un sous-ensemble de tenants, matérialisé par un indicateur sur le rattachement utilisateur-établissement. Cet acteur n'apparaît dans aucune des trois specs et ne figurait pas dans la cible à trois niveaux. La question posée était : le supprimer, le rattacher au groupe, ou le documenter comme quatrième acteur.

**Analyse du code** — La description de l'ADR est **fausse**. L'indicateur qu'elle décrit n'existe pas. Ce que le code appelle « vendor staff », ce sont les **membres de l'équipe de l'éditeur** eux-mêmes, porteurs d'un rôle interne parmi cinq (administration, commercial, support, finance, ingénierie), qui détermine à quelles pages du portail éditeur ils accèdent. Un écran de gestion d'équipe existe déjà côté interface.

**Décision** — Il n'y a pas de quatrième acteur. Ce mécanisme **est** le catalogue de rôles du périmètre plateforme défini au lot 3. Le catalogue documentaire, qui ne comptait que trois rôles, est enrichi pour intégrer les cinq : **Super administrateur, Support plateforme, Finance éditeur, Commercial éditeur, Ingénierie plateforme**. Le rôle au périmètre plateforme est exclusif — un membre en détient exactement un.

**Conséquences** — Aucune suppression de code n'est requise : le mécanisme est légitime, c'est sa documentation qui était fausse. L'ADR-0020 §4 doit être corrigé lors de sa réécriture. Deux constats issus de l'analyse sont conservés comme écarts : la capacité d'usurpation d'identité attribuée au rôle de support (voir D-012), et le fait que seuls trois des cinq rôles ont un besoin légitime d'accès support.

---

### D-012 — Paramètres de l'accès support de l'éditeur

**Statut** : Acté — complète [D-008](#d-008--laccès-de-léditeur-aux-données-dexploitation-est-limité-au-support-tracé)

**Contexte** — D-008 a fixé le cadre (motivé, limité dans le temps, tracé, visible du client) mais laissé trois points d'exécution ouverts : la durée, le mode de consentement, et l'étendue exacte des droits. L'analyse du code a par ailleurs révélé que le rôle de support est décrit comme pouvant « impersonner un utilisateur » du client.

**Décision** —

| Paramètre | Valeur retenue | Raison |
|---|---|---|
| Durée par défaut | **24 heures**, expiration automatique | Couvre un cycle de support complet sans devenir un accès permanent de fait |
| Prolongation | Par **nouvel accord explicite**, jamais tacite | Une prolongation automatique reconstituerait l'accès permanent qu'on veut éviter |
| Déclenchement | **Accord préalable du client** | Le client reste maître de ses données ; la notification *a posteriori* place le client devant le fait accompli |
| Urgence | Ouverture sans accord possible en cas d'**incident bloquant avéré**, avec notification immédiate et motif obligatoire, réservée au Super administrateur | Sans cette porte, un incident de production bloquerait le support au moment où le client en a le plus besoin |
| Portée | **Lecture seule**, limitée à l'établissement concerné | Une écriture par l'éditeur dans les données du client engage une responsabilité qu'aucune des deux parties ne veut porter |
| Usurpation d'identité | **Interdite** | Une action tracée au nom du client alors qu'elle a été faite par l'éditeur détruit la valeur probante du journal d'audit et rend toute contestation client inarbitrable |

**Conséquences** — Écart significatif avec le mécanisme actuel, permanent, sans motif, sans durée, invisible du client, et doté d'une capacité d'usurpation. La réécriture de l'ADR-0020 devra couvrir l'ensemble.

---

### D-013 — Les trois niveaux sont structurellement séparés dans le code

**Statut** : Acté

**Contexte** — Le cloisonnement des trois niveaux est aujourd'hui une règle métier ([P5](principes-directeurs.md#p5--trois-portails-trois-périmètres-cloisonnés)) sans traduction structurelle : le code actuel mélange les niveaux. Le seul écran de consolidation groupe est une page greffée dans le portail établissement, qui contourne l'isolation ; l'accès de l'éditeur est un contournement transversal appliqué à toutes les routes d'exploitation. Une règle métier qui ne s'appuie sur aucune frontière structurelle finit toujours par être contournée « juste cette fois ».

**Décision** — Les trois niveaux constituent **trois parties distinctes du code**, côté interface comme côté service. Le partage entre elles est possible mais **délibéré et explicite** : on partage ce qui est réellement le même concept, jamais par commodité.

Le détail est documenté dans [`docs/02-architecture/separation-des-portails.md`](../02-architecture/separation-des-portails.md) : ce qui est séparé, ce qui est partageable, ce qui est interdit, et comment on vérifie.

**Conséquences** — La règle devient vérifiable mécaniquement plutôt que par vigilance humaine. Coût assumé : une part de duplication apparente entre les trois parties, acceptée parce que la fusion de deux niveaux dans un même composant est précisément le mécanisme par lequel le cloisonnement se perd.

---

### D-014 — Mandat de mise en service : l'accompagnement à l'installation est une habilitation, pas une exception

**Statut** : Acté

**Contexte** — Les specs décrivent un onboarding où l'éditeur crée le premier établissement et configure les accès, rôles et intégrations du client. C'est incompatible avec les interdits du niveau Super Admin. Le besoin commercial reste réel : un client qui signe veut une plateforme prête à l'emploi, pas un formulaire vide, et n'a pas les compétences pour l'installer seul le premier jour.

**Décision** — Un **mandat de mise en service** : habilitation temporaire, explicite, **accordée par le responsable de groupe** à un intervenant de l'éditeur. Elle est limitée à la **configuration** — structure physique, référentiels, rôles initiaux, intégrations, modèles de documents — et **exclut toute donnée d'exploitation et toute opération financière**. Elle expire à une date convenue et est entièrement tracée.

**Conséquences** — Le modèle tient sans exception : c'est une habilitation de plus, accordée par le client, révocable par lui. Les deux alternatives ont été écartées : l'interdiction stricte reporte sur le client une charge d'installation qu'il ne peut pas assumer ; un accès de configuration permanent recréerait le contournement supprimé par D-008.

Le mandat de mise en service se distingue de l'[accès support](#d-012--paramètres-de-laccès-support-de-léditeur) sur trois points : il autorise l'écriture, il porte sur la configuration et non sur l'exploitation, et sa durée se compte en semaines et non en heures.

---

### D-015 — La résiliation coupe l'accès sans supprimer les données

**Statut** : Acté

**Contexte** — La fin de vie d'un groupe client n'était pas définie : durée de conservation, restitution, suppression.

**Décision** — À la résiliation, le groupe **perd l'accès à la plateforme**. Ses données sont **conservées**, non supprimées. Aucune procédure de destruction automatique n'est engagée.

**Conséquences** — Simple, réversible, et protecteur : un client qui revient retrouve son état. Cela protège aussi le client sur ses obligations légales de conservation, qui pèsent sur lui et non sur l'éditeur — factures et fiches de police se conservent plusieurs années selon les juridictions.

**Point à régler avant la mise en production commerciale** : une conservation sans limite entre en tension avec le principe de limitation de la durée de conservation du RGPD. Il faudra fixer contractuellement une durée maximale et les modalités de restitution au client. Ce point est **signalé, non tranché** : il relève du contrat commercial autant que de la technique.

---

### D-016 — Les quotas de notifications et de stockage sont globaux au groupe

**Statut** : Acté — complète [D-007](#d-007--la-souscription-est-rattachée-au-groupe-et-porte-un-quota-détablissements)

**Contexte** — Le quota d'établissements est nécessairement au groupe puisque la souscription y est rattachée. Restait à décider si les quotas de notifications et de stockage sont globaux au groupe ou alloués par établissement.

**Décision** — **Globaux au groupe.** Le groupe consomme un volume unique, qu'il répartit librement entre ses établissements.

**Conséquences** — Cohérent avec D-007 et plus simple commercialement : une seule ligne de quota à négocier et à facturer. Le groupe garde la liberté d'allouer selon la saisonnalité et la taille de chaque établissement. La consommation reste **ventilable par établissement** ([P3](principes-directeurs.md#p3--toute-donnée-consolidée-est-traçable-jusquà-son-établissement)), ce qui permet au groupe d'identifier un établissement qui consomme anormalement.

Contrepartie assumée : un établissement peut épuiser le quota commun au détriment des autres. Le garde-fou est la règle SA-17 — un dépassement ne bloque jamais une opération d'exploitation critique. La possibilité pour un groupe de fixer des plafonds internes par établissement reste ouverte, et relève du paramétrage groupe, pas du plan commercial.

---

### D-017 — Un établissement ne change pas de groupe

**Statut** : Acté

**Contexte** — Un hôtel vendu, un établissement transféré d'une filiale à une autre : trois options se présentaient — interdire, transférer avec l'historique, ou transférer en coupure.

**Décision** — Un établissement **ne change pas de groupe**. Une cession se traite par **archivage côté cédant** et **création d'un nouvel établissement côté acquéreur**.

**Conséquences** — Les consolidations historiques du groupe cédant restent exactes et stables : le passé ne se réécrit pas quand un actif change de mains. L'acquéreur repart avec un établissement propre, sous sa propre souscription et son propre quota.

Coût assumé : l'historique d'exploitation ne suit pas l'établissement. C'est cohérent avec la réalité juridique — les données d'exploitation d'un hôtel appartiennent à l'exploitant qui les a produites, et leur transmission relève d'un accord de cession explicite, pas d'un bouton dans un logiciel. Si une reprise d'historique est contractuellement convenue, elle se traite comme une **reprise de données**, au même titre qu'une migration depuis un autre système.

---

### D-018 — Publication / adoption, avec propagation assistée

**Statut** : Acté

**Contexte** — Un groupe publie des politiques types, des modèles de documents, des chartes de marque. Fallait-il que l'établissement **référence** directement l'objet du groupe, ou qu'il en **adopte** une instance qui lui appartienne ?

**Décision** — **Publication / adoption.** Le groupe publie un modèle ; l'établissement l'adopte ; l'objet appliqué appartient à l'établissement. Pour éviter le coût d'une propagation manuelle sur un grand nombre d'établissements, la modification d'un modèle groupe déclenche une **proposition de mise à jour** aux établissements qui l'ont adopté — chacun validant.

**Conséquences** — L'autonomie d'exploitation est préservée : une modification au siège ne change jamais silencieusement les conditions d'une réservation en cours. La traçabilité l'est aussi : une réservation peut toujours dire sous quelles conditions exactes elle a été prise. C'est cohérent avec la règle métier existante qui impose, pour toute modification de politique, un choix explicite sur son application aux réservations déjà confirmées (`specs/01-fonctionnel-volume-1.md` §Module 6).

Le groupe peut rendre un modèle **obligatoire** : l'établissement l'adopte alors sans pouvoir le modifier, mais l'objet appliqué reste sien. La limite de ce pouvoir d'imposition reste à préciser — voir [niveau Groupe §12, Q1](../01-metier/niveau-groupe/README.md#12-zones-ouvertes).

---

### D-019 — Le lecteur consolidé descend à l'établissement, jamais au nominatif

**Statut** : Acté

**Contexte** — Le rôle de lecteur consolidé s'adresse à l'actionnariat, à un audit externe, à une direction générale non opérationnelle. Fallait-il lui permettre de descendre au détail par établissement, ou l'arrêter au chiffre consolidé ?

**Décision** — Il **descend jusqu'à l'établissement**, jamais en deçà. Aucun accès au détail nominatif : ni fiche client, ni réservation, ni folio, ni dossier d'employé.

**Conséquences** — [P3](principes-directeurs.md#p3--toute-donnée-consolidée-est-traçable-jusquà-son-établissement) est respecté — un chiffre sans détail accessible n'est pas auditable, et un auditeur qui ne peut pas ouvrir une colonne ne peut pas faire son travail. La confidentialité des personnes est préservée, ce qui est précisément ce qu'attend un observateur externe : comprendre la performance, pas connaître les clients.

---

### D-020 — Le responsable de groupe désigne le directeur d'établissement, et lui seul

**Statut** : Acté

**Contexte** — Fallait-il élargir son pouvoir de désignation à l'administrateur d'établissement, ce qui faciliterait le déploiement d'un nouvel hôtel mais donnerait au siège une prise directe sur la configuration locale ?

**Décision** — **Non.** Le responsable de groupe désigne **uniquement** le directeur d'établissement. Tous les autres rôles d'exploitation sont attribués depuis l'établissement.

**Conséquences** — L'autonomie d'exploitation reste réelle et pas seulement déclarée. Le besoin de déploiement initial est couvert par le [mandat de mise en service](#d-014--mandat-de-mise-en-service--laccompagnement-à-linstallation-est-une-habilitation-pas-une-exception) et par l'exception d'amorçage de [D-022](#d-022--exception-damorçage-à-la-création-dun-établissement).

---

### D-021 — Catalogue de rôles fermé, affinable par retrait seulement

**Statut** : Acté

**Contexte** — Un catalogue fermé garantit qu'un « réceptionniste » signifie la même chose partout, ce qui est précieux pour le support, la formation et la comparaison inter-établissements. Mais un besoin de rôles sur mesure apparaîtra chez les grands groupes.

**Décision** — Le catalogue de rôles est **fermé**. Un établissement peut **affiner un rôle par retrait** — enlever une permission à un rôle chez lui — mais **jamais par ajout**.

**Conséquences** — On ne peut pas créer un réceptionniste qui en fait plus que le rôle standard ; on peut en créer un qui en fait moins. Cela couvre l'essentiel des besoins réels — un hôtel où la réception n'encaisse pas, un autre où elle ne modifie pas les tarifs — sans faire exploser la variabilité ni ouvrir une voie d'élévation de privilège.

Un besoin réel qui n'entre dans aucun rôle fait évoluer le catalogue **pour tous**, jamais pour un client.

---

### D-022 — Exception d'amorçage à la création d'un établissement

**Statut** : Acté — précise [permissions G3](../02-architecture/permissions.md#10-gouvernance--qui-peut-accorder-quoi)

**Contexte** — La règle G3 interdit l'auto-attribution d'habilitation. Elle crée un blocage chez un groupe n'ayant qu'un seul responsable — cas majoritaire chez les clients mono-établissement : personne ne peut lui accorder le rôle de directeur, et il ne peut pas se l'accorder.

**Décision** — Une exception unique et bornée : **à la création d'un établissement**, le responsable de groupe peut **se désigner lui-même directeur** de cet établissement. Cette auto-désignation est tracée et notifiée à l'éditeur. Elle n'est possible **qu'à ce moment**, et pour **ce seul rôle**.

Passé cet instant, G3 s'applique pleinement : toute autre habilitation lui est accordée par quelqu'un d'autre.

**Conséquences** — Le cas majoritaire fonctionne sans dérogation permanente ni exigence irréaliste de deux responsables de groupe. La fenêtre d'exception est étroite, datée, tracée, et ne peut pas servir à s'octroyer d'autres droits.

---

### D-023 — L'entrée dans la plateforme est en libre-service : le propriétaire crée son groupe et son premier établissement

**Statut** : Acté — **précise et corrige** [D-007](#d-007--la-souscription-est-rattachée-au-groupe-et-porte-un-quota-détablissements) et [D-014](#d-014--mandat-de-mise-en-service--laccompagnement-à-linstallation-est-une-habilitation-pas-une-exception)

**Contexte** — Les lots 4 et 5 supposaient que l'éditeur crée le groupe client et désigne son premier responsable. Le porteur produit a corrigé ce point : **c'est le propriétaire lui-même qui crée son groupe et son premier établissement**. L'analyse du code confirme que ce parcours existe déjà : une inscription en libre-service provisionne en une seule opération le groupe, le premier établissement, le compte propriétaire et une souscription en période d'essai.

**Décision** — Trois portes d'entrée distinctes, et une répartition claire de la configuration.

**1. Création initiale — libre-service, sans intervention de l'éditeur**

Le propriétaire s'inscrit et obtient, en une opération : son **groupe**, son **premier établissement**, son **compte** porteur des rôles groupe et établissement, et une **souscription en période d'essai**. L'établissement est immédiatement exploitable.

**2. Établissements suivants — création par le groupe, validation par l'éditeur**

Les établissements au-delà du premier sont créés par le responsable de groupe dans la limite de son quota, et **restent soumis à la validation du Super Admin** conformément à D-007, parce qu'ils engagent la souscription.

**3. Répartition de la configuration — chacun configure ce qui le concerne**

| Niveau | Ce qu'il configure |
|---|---|
| **Groupe** | Ce qui relève du groupe : désignation des directeurs d'établissement, marques, modèles publiés, contrats-cadres, souscription et quotas |
| **Établissement** | Ce qui relève du métier hôtelier : taxes et TVA, politiques de séjour, tarifs, structure physique, chambres, catégories, rôles internes, terminaux |

**Conséquences** —

- La règle SA-1 est **corrigée** : l'éditeur ne crée plus les groupes clients et ne désigne plus le premier responsable. Son rôle à l'entrée se limite à définir le catalogue des offres et à traiter les évolutions de souscription.
- La règle [permissions G5](../02-architecture/permissions.md#10-gouvernance--qui-peut-accorder-quoi) est **corrigée** : le premier responsable de groupe n'est pas désigné par l'éditeur, il est le compte créé à l'inscription.
- Le [mandat de mise en service](#d-014--mandat-de-mise-en-service--laccompagnement-à-linstallation-est-une-habilitation-pas-une-exception) reste valide, mais devient une **assistance optionnelle** demandée par le client, et non le parcours nominal.
- La validation par l'éditeur porte sur les établissements **2 à n**, pas sur le premier. C'est la lecture qui réconcilie l'exigence de validation avec la nécessité qu'un essai gratuit démarre sans délai : un tunnel d'inscription qui attend une validation manuelle ne convertit pas.
- Le libre-service impose un garde-fou : un groupe créé en libre-service reste un groupe client ordinaire, soumis aux mêmes règles d'isolation et de quota qu'un groupe issu d'un contrat négocié.

**Écart relevé au passage** — À l'inscription, le code attribue au propriétaire un rôle de niveau groupe **rattaché à un établissement**, parce que la structure des habilitations l'exige. C'est l'illustration directe de l'écart bloquant P-É1 : le périmètre groupe n'existant pas, même le parcours d'inscription est contraint de le simuler.

---

### D-024 — L'entrée se fait sur invitation, après accord commercial

**Statut** : Acté — **corrige** [D-023](#d-023--lentrée-dans-la-plateforme-est-en-libre-service--le-propriétaire-crée-son-groupe-et-son-premier-établissement) sur le seul point du mode d'accès

**Contexte** — D-023 avait retenu une inscription en libre-service ouverte, sur la foi du parcours présent dans le code. Le porteur produit a corrigé : **il n'y a pas, ou plus, d'inscription en libre-service**. L'entrée passe par une prise de contact, puis un accord commercial. C'est ensuite le propriétaire qui crée.

**Décision** — Quatre étapes :

| # | Étape | Qui |
|---|---|---|
| 1 | **Prise de contact** — demande de démonstration, formulaire, contact commercial | Le prospect |
| 2 | **Qualification et accord commercial** — offre retenue, conditions, période d'essai éventuelle | L'éditeur et le prospect |
| 3 | **Invitation** — nominative, à durée limitée, portant l'offre convenue | L'éditeur |
| 4 | **Création** — le propriétaire accepte l'invitation et crée **lui-même** son groupe et son premier établissement. Le compte créé devient le premier responsable de groupe | Le propriétaire |

**Ce qui est conservé de D-023** — l'essentiel : c'est bien **le propriétaire qui crée** son groupe et son premier établissement, ce n'est pas l'éditeur. La répartition de la configuration reste inchangée : le groupe configure ce qui relève du groupe, l'établissement configure son métier. Le premier établissement reste immédiatement exploitable — l'accord commercial ayant précédé, une validation supplémentaire n'aurait aucun objet.

**Ce qui change** — l'accès au parcours de création n'est pas public : il s'ouvre par une invitation. L'éditeur retrouve un rôle à l'entrée, mais un rôle de **qualification et d'ouverture d'accès**, jamais de création.

**Conséquences** —

- Il n'existe **aucune page d'inscription publique**. Toute création de groupe procède d'une invitation valide.
- L'invitation porte l'offre convenue : le propriétaire ne choisit pas son plan librement, il confirme celui qui a été négocié.
- Une invitation est **nominative, à durée limitée, révocable, et à usage unique**.
- La question de l'abus du libre-service disparaît : la qualification commerciale précède la création.
- La période d'essai devient une **condition négociée**, non un mécanisme automatique.

**Écarts avec le code** — deux, de même nature :
1. Le parcours d'inscription actuel est **ouvert** et sélectionne librement un plan parmi les offres publiques. Il devra être conditionné à une invitation valide.
2. Le mécanisme d'invitation existant exige un **établissement de rattachement**, ce qui le rend inutilisable pour un prospect qui n'a encore ni groupe ni établissement. C'est une nouvelle manifestation de l'écart bloquant P-É1 : faute de périmètre groupe, ni le rôle du propriétaire ni son invitation ne peuvent être représentés correctement.

---

### D-025 — Autonomie hors-ligne : fenêtre de travail de 48 h, file d'attente sans limite

**Statut** : Acté

**Contexte** — Il fallait fixer la durée pendant laquelle un terminal peut fonctionner sans réseau. Le porteur produit a fixé **deux jours**, en ajoutant une intuition juste : plutôt que de raisonner uniquement en fenêtre de temps, garder localement **ce qui n'est pas encore synchronisé**.

**Analyse** — Cette intuition met le doigt sur deux flux de nature différente, qu'il faut traiter par des règles opposées :

| | Ce que le terminal **reçoit** | Ce que le terminal **produit** |
|---|---|---|
| Contenu | Chambres, réservations à venir, cartes, tarifs, fiches des clients attendus | Commandes prises, check-in effectués, encaissements, statuts changés |
| Bornée | **Oui** — on ne synchronise pas l'historique complet sur une tablette | **Non** |
| Périssable | **Oui** — périmée au-delà de la fenêtre | **Non** |
| Perdable | Oui, sans conséquence : reconstructible depuis le serveur | **Jamais** — sa perte est une perte de travail réel |

**Décision** —

1. **La fenêtre de travail est dimensionnée pour 48 heures d'exploitation autonome.** C'est l'engagement de service.
2. **La file d'attente des écritures non confirmées n'est jamais bornée ni purgée.** Elle est conservée jusqu'à confirmation explicite du serveur, quel que soit le temps écoulé.
3. **Au-delà de 48 h, le terminal ne s'arrête pas** : il entre en confiance dégradée. Il signale visiblement que ses données de référence sont périmées ; les opérations sans risque partagé restent pleinement disponibles ; celles à risque partagé exigent une confirmation explicite de l'utilisateur.

**Conséquences** — Les 48 h ne sont pas une limite technique mais une limite de **confiance métier** : au-delà, la disponibilité, les tarifs et les statuts divergent trop pour qu'une décision commerciale prise localement soit fiable. En revanche, l'autonomie de **production** n'est jamais bornée — un hôtel coupé du réseau depuis trois jours a encore des clients à accueillir, des chambres à nettoyer et des repas à servir. Refuser de fonctionner serait le pire des comportements.

Cette décision fonde également le classement des opérations en trois classes de risque — fait local, ressource partagée, argent — détaillé dans [`docs/02-architecture/offline-powersync.md`](../02-architecture/offline-powersync.md). C'est la **classe** qui détermine la stratégie de conflit, jamais le module ni l'écran.

---

### D-026 — Marché cible africain : le paiement se limite à poser l'abstraction, sans connecteur

**Statut** : Acté

**Contexte** — Le marché cible du produit est l'**Afrique**. Les specs le laissaient deviner sans le nommer : le pilier hors-ligne y est justifié par « les marchés où l'accès internet et l'électricité restent irréguliers », et le Mobile Money figure en tête des moyens de paiement attendus (`specs/01-fonctionnel-volume-1.md` §Module 5). Le porteur produit l'a explicité à propos des intégrations de paiement.

**Analyse** — Sur ces marchés, l'encaissement présente trois caractéristiques qui n'existent pas sur les marchés européens :
1. le **Mobile Money** est le moyen dominant, souvent devant la carte bancaire ;
2. le paysage est **fragmenté par pays et par opérateur** — chaque opérateur a sa propre interface, ses propres délais, ses propres règles de réconciliation ;
3. il n'existe **pas d'agrégateur unique** couvrant le périmètre visé, contrairement aux marchés où un seul prestataire donne accès à tous les moyens.

**Décision** — Le module Intégrations **pose l'abstraction du paiement sans implémenter de connecteur** : un contrat unique décrivant ce qu'est un encaissement, un remboursement, une empreinte, une réconciliation — sans dépendre d'un prestataire particulier. Aucun connecteur concret n'est engagé tant qu'un prestataire n'est pas choisi.

**Conséquences** —

- Le reste du produit — facturation, caisse, check-in, point de vente — se construit **contre l'abstraction**, jamais contre un prestataire. Aucun module métier ne connaîtra jamais le nom d'un opérateur.
- L'abstraction doit être conçue en tenant compte des réalités du Mobile Money, et pas seulement de la carte bancaire : encaissement **asynchrone** avec confirmation différée, absence d'empreinte préalable au sens bancaire, réconciliation par référence d'opérateur.
- Ce dernier point a une conséquence métier directe : la **prise de garantie** par empreinte bancaire, que les specs supposent partout disponible, ne l'est pas sur ces marchés. Les politiques de garantie devront prévoir des alternatives — dépôt en espèces, pré-paiement, caution — et ce n'est pas une option secondaire.
- Le choix d'un ou plusieurs prestataires, pays par pays, reste un sujet ouvert, à traiter au moment de la mise en production commerciale.

**Point à confirmer** — Cette décision porte explicitement sur le paiement. Si le marché africain est le positionnement **du produit entier**, plusieurs autres éléments méritent d'être réexaminés : la place des agences en ligne internationales dans la distribution, les obligations réglementaires locales de la fiche de police, les langues prioritaires, et le poids relatif du hors-ligne — qui passerait d'un différenciant à une condition d'existence.

---

### D-027 — Premier marché : le Cameroun

**Statut** : Acté — précise [D-026](#d-026--marché-cible-africain--le-paiement-se-limite-à-poser-labstraction-sans-connecteur)

**Contexte** — Le marché cible est l'Afrique, et **le Cameroun en particulier** comme premier pays d'exploitation. Cette précision a des conséquences concrètes qui ne sont pas des détails de paramétrage.

**Conséquences structurantes**

**1. La devise n'a pas de sous-unité.** Le franc CFA d'Afrique centrale (XAF) s'exprime en **unités entières** : il n'y a pas de centimes. C'est une contrainte dure sur toute la chaîne financière — tarifs, folios, taxes, remises, commissions, arrondis, consolidation. Les cahiers des charges supposent partout des montants décimaux.

> **Règle** : le nombre de décimales est une **propriété de la devise**, jamais une constante du système. Un calcul de taxe, de commission ou de remise doit produire un montant valide dans la devise de l'établissement. Un arrondi doit être défini, appliqué de façon cohérente, et ne jamais faire diverger la somme des lignes du total du folio.

Corollaire pour la consolidation groupe : un groupe opérant en XAF et dans une autre devise consolide avec des règles d'arrondi différentes selon l'établissement d'origine — la traçabilité jusqu'à l'établissement ([P3](principes-directeurs.md#p3--toute-donnée-consolidée-est-traçable-jusquà-son-établissement)) devient indispensable pour expliquer un écart.

**2. Le pays est officiellement bilingue.** Le français et l'anglais y ont tous deux valeur officielle. Le bilinguisme n'est donc pas un confort d'internationalisation mais une **exigence de conformité** : documents réglementaires, factures et communications client doivent exister dans les deux langues. Cela conforte la règle M6-11 — modèles de documents par établissement **et par langue**.

**3. Le Mobile Money est le moyen d'encaissement principal.** Les opérateurs de téléphonie dominent le paiement. Cela confirme et renforce [D-026](#d-026--marché-cible-africain--le-paiement-se-limite-à-poser-labstraction-sans-connecteur) : encaissement asynchrone, pas d'empreinte bancaire préalable, réconciliation par référence d'opérateur.

**4. Les coupures d'électricité et de réseau sont fréquentes.** Le hors-ligne cesse d'être un différenciant concurrentiel pour devenir une **condition d'exploitation**. Un établissement qui ne peut pas encaisser pendant une coupure ne peut pas exercer.

**5. Fiscalité et obligations déclaratives** — TVA, centimes additionnels communaux, taxe de séjour communale, format de facture normalisée, obligations de déclaration des voyageurs.

> **À vérifier auprès d'un fiscaliste et d'un juriste camerounais avant toute mise en production.** Je ne consigne ici aucun taux ni aucune obligation chiffrée : une documentation de référence qui porterait un taux erroné serait pire qu'une documentation qui renvoie explicitement à une vérification. Les valeurs relèvent du paramétrage M6 ([P9](principes-directeurs.md#p9--la-personnalisation-est-de-la-donnée-jamais-du-code)) ; ce qui doit être vérifié, c'est la **liste des obligations** et la **forme** des documents réglementaires.

**Ce qui reste vrai** — Le produit n'est pas un produit camerounais. Il reste multi-pays par construction : devises, taxes, langues, mentions légales et obligations déclaratives sont du paramétrage. Le Cameroun est le **premier marché**, celui qui sert de référence de conception et de validation, pas une limite fonctionnelle.

**Point à trancher** — La place des agences de voyage en ligne internationales dans la stratégie de distribution (M10). Leur poids et leur mode de fonctionnement diffèrent sensiblement de ce que supposent les cahiers des charges, écrits dans une perspective européenne.

---

### D-028 — Le Booking Engine (M11) est documenté mais son implémentation est différée

**Statut** : Acté

**Contexte** — Le moteur de réservation directe est un module à part entière des cahiers des charges. Il n'est pas engagé dans le périmètre de développement immédiat.

**Décision** — **M11 est documenté comme tous les autres modules** — objectif, règles métier, données, liaisons, comportement hors-ligne, rôles — mais **son implémentation est différée**.

**Pourquoi le documenter quand même** — Trois raisons, et c'est le principe général à retenir pour tout module différé :

1. **M11 contraint des modules qui, eux, sont construits maintenant.** La parité tarifaire, la disponibilité en temps réel, la vente additionnelle à la réservation et la confirmation automatique imposent des exigences à M8, M9 et M10. Ignorer M11 aujourd'hui, c'est construire M8 et M9 d'une façon qu'il faudra défaire.
2. **La documentation est le cadre de référence, pas le plan de charge.** Un module documenté et non construit est un module dont on connaît la place ; un module non documenté est un module qui sera improvisé le jour où on le construira.
3. **Le différer est une décision, pas un oubli.** Tracée ici, elle se révise explicitement.

**Conséquences** — La fiche M11 portera la mention **« documenté, implémentation différée »** en tête. Les modules qui en dépendent documentent leur liaison avec lui comme avec n'importe quel autre. Aucun développement n'est engagé sur M11 sans révision de cette décision.

**Portée générale** — La même règle s'applique à tout module dont l'implémentation est différée : il est documenté au même niveau d'exigence que les autres, et sa fiche porte la mention en tête.

---

### D-029 — Le client hébergé ne se connecte pas au système

**Statut** : Acté — **pour le moment**, révisable

**Contexte** — Les cahiers des charges supposent en plusieurs endroits que le client hébergé dispose d'un accès authentifié : portail self-service, check-in en ligne, clé mobile, consultation de sa facture, correction de ses préférences, commande depuis sa chambre. Le porteur produit a tranché : **pour le moment, le client ne se connecte pas au système**.

**Décision** — Aucun accès authentifié n'est ouvert au client hébergé. Toutes les interactions passent par le **personnel de l'établissement** ou par des **communications sortantes** ne demandant pas de compte.

**Distinction essentielle** — Ne pas confondre deux choses :

| Ce qui **disparaît** | Ce qui **reste** |
|---|---|
| Le client se connecte, s'authentifie, consulte, modifie | On **communique** avec le client : confirmation, rappel, facture envoyée, enquête de satisfaction par lien |
| Le client agit lui-même dans le système | Le personnel agit **pour** lui, sur sa demande |

Une confirmation de réservation par SMS ou courriel reste parfaitement valide : c'est du sortant, sans compte.

**Modules directement concernés**

| Module | Effet |
|---|---|
| **M29 — Self-service client** | **Hors périmètre.** Documenté comme M11, implémentation différée ([D-028](#d-028--le-booking-engine-m11-est-documenté-mais-son-implémentation-est-différée)) |
| **M11 — Booking Engine** | Déjà différé. Cohérent : la réservation directe suppose au minimum un parcours client en ligne |
| **M20 — Room service** | La commande depuis une application client disparaît. Restent le téléphone, la réception et le passage en personne |
| **M25 — Préférences client** | La règle des specs « le client doit pouvoir consulter et corriger ses propres préférences via le self-service » est **suspendue**. Les préférences sont saisies par le personnel, sur déclaration ou observation |
| **M27 — Réputation** | L'enquête post-séjour reste possible **par lien sans authentification**, pas par portail |
| **M14 — Check-in / check-out** | Le check-in en ligne préalable et le check-out express disparaissent. Le check-in reste intégralement au comptoir |
| **M5 — Intégrations** | La clé mobile perd son objet immédiat. Les serrures connectées restent utiles pour le personnel et les cartes physiques |
| **M42 — IA** | L'assistant conversationnel client perd son canal. Les cas d'usage internes — recommandation tarifaire, scoring — restent |

**Conséquences** —

- Le produit est, à ce stade, un **outil de personnel**, pas une plateforme client. Cela simplifie considérablement la surface de sécurité : aucun accès externe non maîtrisé, aucune gestion de comptes clients, aucune exposition publique.
- La charge opérationnelle de la réception reste entière : rien n'est déporté vers le client. C'est un choix assumé, cohérent avec un marché où l'équipement et la connectivité des clients ne peuvent pas être supposés.
- **Les données du client hébergé restent intégralement des données de l'établissement.** Aucune notion de « compte client » ne vient s'ajouter au modèle — ce qui simplifie aussi le traitement RGPD : le client exerce ses droits **auprès de l'établissement**, jamais via une interface.
- Les fiches des modules concernés porteront la mention correspondante, et documenteront la règle suspendue plutôt que de l'effacer — pour qu'une reprise ultérieure sache exactement quoi réactiver.

**Révisable** — C'est une décision de périmètre, pas d'architecture. Elle sera réexaminée quand le produit aura fait ses preuves en exploitation interne.

---

### D-030 — La distribution est un modèle de canaux flexible ; aucun canal n'est structurant

**Statut** : Acté

**Contexte** — Les cahiers des charges, écrits dans une perspective européenne, supposent les agences de voyage en ligne incontournables. Sur le marché cible, elles sont **contournables** : la vente au comptoir, le téléphone et le B2B entreprise portent l'essentiel du volume.

**Décision** — La distribution est modélisée comme un **ensemble ouvert de canaux interchangeables**. Aucun canal particulier n'est structurant, et **aucun connecteur d'agence en ligne n'est engagé**.

Trois exigences en découlent :

1. **Ajouter un canal ne modifie aucun module métier.** Un canal se déclare, se configure et s'active ; le cœur du produit ne le connaît que comme une source parmi d'autres.
2. **Retirer un canal n'en casse aucun autre.** Une agence en ligne indisponible ou jamais connectée ne dégrade ni la vente au comptoir, ni le B2B, ni la disponibilité.
3. **La vente au comptoir est un canal de plein exercice**, pas le cas par défaut d'un modèle pensé pour l'en ligne. C'est le canal principal du marché cible et il doit être traité comme tel.

**Conséquences** — M10 descend en priorité : ce qui doit être construit, c'est le **modèle de canaux** et la dimension d'analyse par canal, pas les connecteurs. Le module reste documenté intégralement pour que l'ajout d'un connecteur, le jour venu, ne demande aucune reprise de conception.

M11 suit le même sort : sa priorité dépendait du poids des agences en ligne, qui est faible. Le report décidé en [D-028](#d-028--le-booking-engine-m11-est-documenté-mais-son-implémentation-est-différée) est confirmé.

---

### D-031 — Le B2B contractuel passe avant les allotements

**Statut** : Acté

**Contexte** — M12 (partenaires, contrats, compte débiteur) et M9 (allotements) sont tous deux absents du code. Ils servent des clientèles différentes : le compte débiteur sert l'entreprise et l'institutionnel, l'allotement sert le tour-opérateur et le groupe de loisir.

**Décision** — **M12 avant les allotements de M9.** L'ordre de construction commercial est :

1. **Partenaires et contrats** — la table absente qui laisse aujourd'hui le compte débiteur orphelin
2. **Conditions négociées et tarifs partenaires** — appliqués automatiquement aux réservations
3. **Compte débiteur et facturation à terme** — la structure existe déjà, il lui manque son partenaire
4. **Créances et relances**
5. *Puis seulement* : allotements, quotas, dates de libération

**Conséquences** — C'est cohérent avec le marché cible : une entreprise qui loge ses collaborateurs et paie à trente jours est le cas dominant ; le tour-opérateur qui bloque un quota de chambres est plus rare. Cela lève aussi une anomalie structurelle immédiate — le compte débiteur pointe vers une table de partenaires inexistante ([M12-É1](../01-metier/modules/M12-gestion-commerciale.md#écarts-avec-le-code-actuel)).

M13 (Sales CRM) reste après M12 : le contrat et le compte débiteur apportent une valeur immédiate, le pipeline commercial est un confort.

---

### D-032 — Arrondi monétaire au multiple de 25 en franc CFA

**Statut** : Acté — précise [D-027](#d-027--premier-marché--le-cameroun)

**Contexte** — Le franc CFA n'a pas de sous-unité, et les petites coupures ne circulent pas en pratique. Le porteur produit a fixé l'arrondi au **multiple de 25**.

**Décision** — Trois niveaux, à ne pas confondre :

| Niveau | Règle |
|---|---|
| **Prix saisis par un humain** — tarifs, suppléments, cartes | Multiples de 25 **par construction**, contrôlés à la saisie |
| **Calculs dérivés** — taxes, remises, commissions, conversions, proratas | Calculés **exactement**, sans arrondi intermédiaire |
| **Total à payer** — facture, ticket, encaissement | Arrondi au multiple de 25 le plus proche, avec une **ligne d'arrondi explicite** |

**Pourquoi la ligne d'arrondi explicite** — C'est le point qui évite un défaut classique. Arrondir chaque ligne séparément fait que la somme des lignes cesse d'égaler le total, et la règle des specs « la somme des factures ventilées est strictement égale au total du folio » devient impossible à tenir. En calculant exactement et en n'arrondissant qu'au total, avec l'écart matérialisé par une ligne visible, la facture reste réconciliable, auditable et compréhensible par le client.

**Conséquences** —

- La règle d'arrondi est un **paramètre de la devise**, pas une constante : un établissement opérant dans une autre devise applique la sienne.
- L'arrondi n'intervient **jamais** au milieu d'un calcul. Un enchaînement d'arrondis intermédiaires produit des écarts qui se voient sur les consolidations groupe.
- La ligne d'arrondi porte un libellé propre et un compte comptable dédié : elle n'est ni une remise, ni un supplément.

**Point à préciser** — L'arrondi s'applique-t-il à **tous** les moyens de paiement, ou seulement aux espèces ? Un règlement électronique peut être exact au franc près. *Ma recommandation : arrondir le total à payer quel que soit le moyen, pour qu'un même séjour ne coûte pas deux prix différents selon le mode de règlement.* À confirmer.

---

### D-033 — La liste noire est établissement ; le groupe reçoit une alerte informative

**Statut** : Acté — précise [D-009](#d-009--guest-360--la-fiche-client-appartient-à-létablissement-le-groupe-tient-un-annuaire-de-correspondance)

**Contexte** — Un client indésirable dans un hôtel l'est souvent dans les autres du même groupe. Mais rendre la liste noire transitive reviendrait à faire porter par le groupe une décision d'exploitation, et à laisser un établissement bloquer les clients d'un autre.

**Décision** — Trois niveaux :

| Périmètre | Effet |
|---|---|
| **Établissement d'origine** | Signalement **bloquant** : alerte à la réservation et au check-in, levée par validation managériale tracée |
| **Autres établissements du même groupe** | Alerte **informative, non bloquante**, remontée par l'annuaire de correspondance. Chaque établissement décide s'il signale à son tour |
| **Autres groupes clients** | **Rien.** Aucune information ne franchit jamais la frontière d'un groupe |

**Conséquences** — Chaque établissement reste maître de qui il accueille : c'est sa responsabilité juridique et commerciale, pas celle du siège. L'information circule sans que la décision soit imposée. Un signalement abusif dans un établissement ne peut pas exclure un client de tout le groupe.

Le motif, la date et l'auteur du signalement accompagnent l'alerte informative — sans quoi elle n'est pas exploitable par l'établissement qui la reçoit.

---

### D-034 — La fidélité est acquise et consommée par établissement ; le cumul groupe est un choix explicite

**Statut** : Acté — précise [D-009](#d-009--guest-360--la-fiche-client-appartient-à-létablissement-le-groupe-tient-un-annuaire-de-correspondance)

**Contexte** — Un programme de fidélité de groupe est une attente commerciale légitime. Mais un solde de points détenu au niveau groupe serait une **donnée d'exploitation possédée par le groupe**, ce que [P2](principes-directeurs.md#p2--le-groupe-fédère-il-ne-possède-pas) interdit. Un point de fidélité est une dette envers le client : il a une valeur, il se comptabilise.

**Décision** —

1. **Par défaut** : les points sont acquis et consommés **dans l'établissement** qui les a émis. Le solde appartient à l'établissement.
2. **Le groupe peut publier un programme de fidélité type**, adopté par ses établissements ([D-018](#d-018--publication--adoption-avec-propagation-assistée)) — mêmes niveaux, mêmes règles d'acquisition, mêmes récompenses. C'est une harmonisation commerciale, pas une mise en commun des soldes.
3. **Le solde groupe est une vue consolidée** des soldes d'établissements, obtenue par l'annuaire de correspondance. Le groupe n'en détient aucun.
4. **La consommation croisée** — utiliser dans l'hôtel B des points acquis dans l'hôtel A — est possible mais **explicite** : c'est une opération inter-établissements à deux consentements, avec **règlement financier entre les deux établissements**, sur le modèle du transfert de réservation ([A17](../02-architecture/permissions.md#9-consultation-inter-établissements)).

**Conséquences** — Le client perçoit un programme unifié si le groupe le veut, sans que le modèle de propriété des données soit rompu. Le coût est réel et assumé : la consommation croisée n'est pas gratuite à implémenter, parce qu'elle ne l'est pas non plus commercialement — un hôtel qui offre une nuit payée par les points d'un autre doit être dédommagé. Rendre ce règlement explicite est plus honnête que de le masquer.

Le **niveau de fidélité** (bronze, argent, or...) se comporte différemment du solde : c'est une **information de reconnaissance**, pas une dette. Il peut être consolidé et affiché dans tous les établissements du groupe sans transfert de valeur.

---

### D-035 — L'appariement de fiches client est proposé automatiquement, validé humainement

**Statut** : Acté — précise [D-009](#d-009--guest-360--la-fiche-client-appartient-à-létablissement-le-groupe-tient-un-annuaire-de-correspondance)

**Contexte** — L'annuaire de correspondance établit que plusieurs fiches désignent la même personne. Restait à définir sur quels critères, et avec quel degré d'automatisme. Les deux erreurs possibles ne se valent pas : un appariement **manqué** prive le client de sa reconnaissance ; un appariement **erroné** fusionne deux personnes distinctes, expose les données de l'une à l'autre, et constitue une violation de données personnelles.

**Décision** —

1. **Le système propose, l'humain valide.** Aucun appariement n'est créé silencieusement.
2. **Critères de proposition**, par ordre de force : numéro de pièce d'identité · adresse électronique · numéro de téléphone · combinaison nom, prénom et date de naissance. Un seul critère fort suffit à proposer ; les critères faibles se combinent.
3. **La validation est tracée** — qui a apparié, quand, sur quel critère.
4. **La dé-fusion est toujours possible**, tracée, et rétablit deux fiches distinctes.
5. **Aucun appariement ne franchit la frontière d'un groupe.**

**Propagation d'une demande de droit à l'oubli** — L'établissement saisi exécute l'anonymisation **chez lui**. L'annuaire transmet aux autres établissements appariés une **demande à traiter**, pas une exécution automatique : chacun vérifie ses propres obligations légales de conservation avant d'anonymiser ([M4-26](../01-metier/modules/M04-administration-securite.md#protection-des-données-personnelles)). Le suivi de la propagation est consultable, et une demande non traitée reste visible.

**Conséquences** — Le client exerce son droit une seule fois, auprès d'un établissement, et la demande atteint tous les autres. Mais chaque établissement reste responsable de sa propre conformité : une facture récente peut légitimement bloquer l'anonymisation chez l'un et pas chez l'autre. C'est la conséquence directe du choix de faire de l'établissement le propriétaire des données.

---

### D-036 — La comptabilité alimente un logiciel externe, elle ne tient pas les livres

**Statut** : Acté

**Contexte** — Le module M32 est aujourd'hui à l'état d'amorce : un plan de comptes, un journal, un lettrage. Manquent le grand livre, la balance, le rapprochement bancaire, les périodes comptables, les immobilisations et les budgets. Deux ambitions très différentes se présentaient : **tenir** une comptabilité complète, ou **l'alimenter**.

**Décision** — Le produit **alimente** la comptabilité, il ne la tient pas.

Ce qui est construit :

| Livrable | Contenu |
|---|---|
| **Déversement exhaustif** | Toute opération financière — facturation, caisse, achats, stocks, paie — produit son écriture. **Aucune ne reste hors comptabilité** |
| **Traçabilité de bout en bout** | Chaque écriture référence son opération d'origine : on remonte de l'écriture au séjour, à la facture, au mouvement de caisse |
| **Export irréprochable** | Format standard, complet, rejouable, vers le logiciel comptable du client ou de son cabinet |
| **Comptes auxiliaires** | Suivi des comptes clients et fournisseurs, avec lettrage |
| **Immutabilité** | Aucune écriture validée n'est supprimée ni modifiée |

Ce qui n'est **pas** construit : états légaux, liasse fiscale, déclarations, immobilisations, budgets, rapprochement bancaire complet.

**Conséquences** —

- **Le raccordement prime sur la profondeur.** L'écart le plus grave de M32 n'est pas l'absence d'états — c'est que **caisse, achats et stocks ne déversent pas**. Une comptabilité incomplète est plus dangereuse qu'une comptabilité absente : elle donne une fausse assurance.
- Le périmètre se livre en une fraction du temps qu'exigerait une comptabilité complète, et couvre le besoin réel de la majorité des établissements — dont la comptabilité est tenue par un cabinet externe.
- Un **rôle de consultation et d'export sans droit d'écriture** est nécessaire pour l'intervenant comptable externe, dans le catalogue fermé ([D-021](#d-021--catalogue-de-rôles-fermé-affinable-par-retrait-seulement)).
- La qualité de l'export devient un **critère de mise en production** : un export incomplet ou non rejouable rend le produit inutilisable pour son comptable, donc pour lui.
- La décision est **révisable sans reprise** : un déversement exhaustif et tracé est le prérequis d'une comptabilité complète. Construire l'alimentation d'abord ne ferme aucune porte.

**Point à établir en préalable** — Le référentiel comptable applicable au Cameroun détermine le plan de comptes, la nature des journaux et le format d'export attendu. **À faire établir par un comptable local avant tout développement**, pour la même raison qu'en [D-027](#d-027--premier-marché--le-cameroun) : je ne consigne aucune donnée chiffrée ni aucun plan de comptes dans cette documentation.

---

### D-037 — Périmètre des modules transverses : trois réductions, deux reports, une priorité

**Statut** : Acté

**Contexte** — Les six derniers modules — RH, sécurité physique, RSE, marketing, décisionnel, intelligence artificielle — sont tous absents du code, sauf le décisionnel réduit à une amorce. Avant de les documenter, il fallait évaluer lesquels servent réellement le produit **au stade actuel**, compte tenu du marché cible, du fait que le client ne se connecte pas, et de l'état des modules d'exploitation.

**Critère appliqué** — Un module transverse ne se justifie que si l'une de ces conditions est vraie : un module d'exploitation en dépend pour fonctionner · il porte une obligation réglementaire · il crée une valeur quotidienne mesurable pour l'exploitant. Aucune des trois n'est satisfaite par « c'est dans les specs ».

**Décision, module par module**

| Module | Verdict | Raison |
|---|---|---|
| **M40 — Décisionnel** | **Priorité haute** | C'est le seul module du groupe dont dépend un niveau entier : **sans lui, le portail Groupe n'a rien à afficher**. Et le tableau de bord d'établissement — occupation, prix moyen, revenu par chambre — est un besoin quotidien du directeur, pas un confort |
| **M35 — Ressources humaines** | **Réduit** au **planning de service** et à la **présence** | M15 en dépend explicitement : le plan de nettoyage doit tenir compte de l'effectif réellement disponible. Le reste — contrats, congés, évaluations, paie — est un métier en soi, déjà couvert par un outil ou par le papier chez la plupart des exploitants |
| **M36 — Sécurité physique** | **Réduit** au **registre d'incidents** et aux **objets trouvés** | Ces deux registres sont utiles, peu coûteux, et sont en réalité une main courante spécialisée. Le contrôle d'accès par badge dépend d'intégrations matérielles qui ne sont pas engagées |
| **M37 — RSE** | **Hors périmètre** | Les certifications environnementales ne sont pas déterminantes commercialement sur le marché cible. Ses deux éléments utiles sont réaffectés : l'option de refus du changement de linge est une règle de M15, et le suivi des consommations d'eau et d'énergie relève du **contrôle de gestion** — donc de M40 —, pas de la RSE |
| **M38 — Marketing automation** | **Différé** | Il dépend de segments (M24) et de canaux (M41) qui n'existent pas, et suppose un consentement encadré. Surtout : sur un marché où la relation client est physique et où le client ne se connecte pas, l'automatisation marketing est prématurée |
| **M42 — Intelligence artificielle** | **Hors périmètre V1** | Les trois cas d'usage prioritaires des specs sont inopérants ici : une recommandation tarifaire sans historique produit du bruit, un assistant conversationnel client est sans objet ([D-029](#d-029--le-client-hébergé-ne-se-connecte-pas-au-système)), et un score de propension sur trois séjours n'a aucune valeur prédictive |

**Conséquences** —

- **Les six modules restent documentés**, au même niveau d'exigence que les autres, avec leur statut de périmètre en tête de fiche — même règle qu'en [D-028](#d-028--le-booking-engine-m11-est-documenté-mais-son-implémentation-est-différée). Un module réduit ou différé est un module dont on connaît la place, pas un module oublié.
- **Les réductions ne sont pas des amputations mais des recentrages** : M35 conserve exactement ce dont l'exploitation a besoin, M36 conserve les deux registres qui servent tous les jours. C'est la même logique qu'en [D-036](#d-036--la-comptabilité-alimente-un-logiciel-externe-elle-ne-tient-pas-les-livres) — livrer le raccordement utile plutôt que la profondeur inutilisée.
- **M40 change de statut** : de module de pilotage secondaire, il devient un prérequis du niveau Groupe. Il doit être construit tôt, pas en fin de parcours.
- Les règles des specs ainsi écartées sont **listées explicitement dans chaque fiche**, pour qu'une reprise ultérieure sache quoi réactiver.

---

### D-038 — Aucune écriture locale sans circuit de remontée prouvé

**Statut** : Acté — **règle de non-régression**

**Contexte** — Une vérification du code a établi que **le circuit de remontée des écritures hors-ligne est rompu**. La fonction chargée d'envoyer au serveur les opérations produites localement est **vide**, et son commentaire affirme le contraire : *« les écritures sont mises en file par le SDK et rejouées à la prochaine connexion »*. C'est faux. Le moteur de synchronisation met bien les opérations dans une file locale, mais **c'est à l'application de les transmettre** ; une fonction vide signifie que rien ne remonte, jamais.

Or les écritures locales, elles, **fonctionnent** : six domaines écrivent dans la base du terminal — statuts de chambre, ventes de point de vente, réservations, tickets de maintenance, mouvements d'inventaire, et **lignes de folio**.

**La conséquence concrète** : une consommation imputée pendant une coupure — un plat, une boisson, un supplément — **reste sur la tablette et n'est jamais facturée**. Perte de revenu silencieuse, sans aucune trace côté serveur.

**Pourquoi c'est la pire combinaison possible** : un circuit hors-ligne totalement absent ne perd rien, parce qu'il ne produit rien. Un circuit qui **écrit sans remonter** produit de la donnée qu'il détruit. La moitié implémentée est plus dangereuse que l'absence complète.

**Ce qui a permis cette situation, côté documentation** — Le document de stratégie hors-ligne décrivait correctement les **deux flux** — fenêtre de travail descendante, file d'attente montante — mais **ne spécifiait pas le contrat de remontée** : qui remonte, avec quelle garantie, à quel moment une opération sort de la file, et ce qui se passe en cas d'échec. Une exigence non écrite ne se vérifie pas.

**Décision — la règle de non-régression** :

> **Aucun domaine n'ouvre l'écriture locale tant que son circuit de remontée n'existe pas et n'est pas prouvé par un test de bout en bout.**

Autrement dit : le **point de remontée serveur** et la **preuve de remontée** précèdent toujours la première écriture locale. Jamais l'inverse.

**Contrat de remontée** — quatre exigences, détaillées dans [`offline-powersync.md §8`](../02-architecture/offline-powersync.md#8-le-contrat-de-remontée) :

1. Chaque domaine autorisé à écrire hors-ligne dispose d'un **point de remontée serveur** correspondant
2. Une opération n'est **retirée de la file qu'après confirmation explicite** du serveur
3. Un échec de remontée n'est **jamais silencieux** : il est visible de l'utilisateur et de l'exploitant
4. Le terminal **affiche en permanence** le nombre d'opérations en attente et l'heure de la dernière synchronisation réussie

**Conséquences** —

- L'exigence 4 est celle qui aurait rendu le défaut visible en une journée d'usage réel. Un compteur d'opérations en attente qui monte sans jamais redescendre se remarque immédiatement ; une fonction vide, non.
- L'état actuel doit être requalifié dans toutes les fiches concernées : le hors-ligne n'est pas « en retard », il est **rompu au maillon de la remontée**.
- Deux points de remontée seulement existent côté serveur — chambres et réservations — sur les six domaines qui écrivent en local. Quatre domaines écrivent sans destination, dont le folio.
- **Aucun dégât à ce jour** : le mode terminal n'est pas exploité réellement. Le défaut est structurel, pas encore actif. Il le deviendrait au premier jour d'exploitation en hôtel.

---

### D-039 — L'interface ne parle que le métier hôtelier

**Statut** : Acté

**Contexte** — Un logiciel écrit par des développeurs laisse toujours filtrer leur vocabulaire dans l'interface : un code d'erreur, un identifiant technique, un « échec de synchronisation », un « timeout ». L'utilisateur — réceptionniste, gouvernante, serveur — ne comprend pas ces mots, ne peut rien en faire, et perd confiance dans l'outil.

**Décision** — **Aucun élément technique n'est visible dans l'interface.** Tout ce que l'utilisateur lit est exprimé dans le **vocabulaire de son métier**.

Cela couvre quatre familles :

| Famille | Règle |
|---|---|
| **Vocabulaire** | Les mots employés sont ceux du glossaire métier. Jamais ceux du glossaire technique |
| **Identifiants** | On affiche la **référence métier** — numéro de réservation, de chambre, de facture. Jamais un identifiant technique |
| **Erreurs** | On affiche le **cas métier** et ce qu'on peut faire. Jamais un code, jamais une cause technique |
| **États du système** | On affiche la **conséquence pour l'utilisateur**, pas le mécanisme |

**La quatrième est la plus exigeante.** L'indicateur de synchronisation ne doit pas dire « échec de synchronisation » mais ce que cela signifie pour la personne : *ce que vous avez saisi n'est pas encore parti*. L'utilisateur ne se soucie pas du mécanisme, il se soucie de savoir si son travail est en sécurité.

**Conséquences** —

- Le tableau « ne dites pas / dites » de [ui-ux §8](../03-developpement/ui-ux.md#8-le-vocabulaire-visible--linterface-ne-parle-que-le-métier) devient la référence, et se complète à mesure que des termes techniques sont repérés.
- **Le jargon hôtelier est encouragé, pas évité.** Folio, main courante, recouche, no-show, allotement sont les mots des utilisateurs. Le jargon à bannir est celui du **métier du développeur**, pas celui du métier de l'hôtelier.
- Une conséquence non triviale : les libellés doivent être **validés avec du personnel hôtelier réel au Cameroun**. Certains termes des cahiers des charges sont européens et peuvent ne pas correspondre à l'usage local — c'est une vérification de terrain, pas une décision de conception.

---

### D-040 — Les specs peuvent être ajustées, mais jamais par inadvertance

**Statut** : Acté — **précise [D-003](#d-003--les-specs-sont-transcrites-en-markdown--les-docx-sont-figés)**

**Contexte** — Le garde-fou posé au chantier 0 refusait purement et simplement toute écriture dans `specs/`. C'était trop rigide : le porteur produit peut légitimement décider d'ajuster les cahiers des charges.

**Décision** — La modification de `specs/` **n'est pas interdite, elle est escaladée**. Le garde-fou arrête l'action et demande une **confirmation explicite** au lieu de la refuser.

**Ce qui ne change pas** : la règle par défaut reste de documenter toute divergence dans `docs/`, et non de corriger les specs. Un ajustement des specs demeure l'exception, décidée par le porteur produit, jamais l'initiative d'un assistant.

**Conséquence** — Le garde-fou protège désormais contre l'**inadvertance**, ce qui est son vrai rôle, sans se substituer à la décision humaine.

---

### D-041 — Direction visuelle arrêtée

**Statut** : Supersédée par [D-043](#d-043--direction-visuelle-maison--laiton-cuir-caramel-rail-espresso-constant) le 9 août 2026, sur arbitrage direct du porteur produit après revue d'une proposition concrète (pas un défaut de conception assistée abstrait). Les décisions 1, 3 et 4 restent valides — seule la décision 2 (couleur saturée réservée à l'état) et la palette qui en découle sont remplacées.

**Contexte** — La palette existante — fond ivoire `#faf8f5`, accents or — correspond exactement à l'une des trois apparences que la conception assistée produit par défaut, identifiées par le skill officiel `frontend-design`. Une direction a été proposée, ancrée dans le monde réel du produit : le tableau des chambres, la main courante, le folio, les porte-clés numérotés — des instruments de lecture rapide où la couleur et le chiffre portent l'information, et où rien n'est décoré.

**Thèse retenue** — *L'interface est un instrument, pas une vitrine. Sa beauté vient de la précision, pas de l'ornement.*

**Décisions**

| # | Décision | Raison retenue |
|---|---|---|
| **1** | **IBM Plex Sans + IBM Plex Mono** | Dessinée pour un univers d'ingénierie, personnalité réelle dans les détails, excellente en petit corps. Une seule fonderie pour le sans et le mono, qui cohabitent sur chaque écran |
| **2** | **La couleur saturée est réservée à l'information d'état** | Le produit affiche simultanément 8 statuts de chambre, 3 gravités d'alerte et 4 états de synchronisation. **Si le décor est coloré, les statuts cessent de se lire.** Contrainte fonctionnelle avant d'être stylistique |
| **3** | **Chasse fixe systématique pour tous les chiffres porteurs de sens** | Alignement vertical des colonnes de montants, aucune confusion entre `0` et `O` sur une référence, cohérence avec le ticket imprimé. C'est le risque esthétique assumé de la direction, et le seul entièrement justifiable par l'usage |
| **4** | **Mode sombre en bascule manuelle sur terminal** | Un écran clair en pleine nuit est agressif, un écran sombre en plein soleil est illisible. Le réceptionniste connaît ses conditions mieux qu'un capteur, et elles changent dans la journée |

**Conséquences** —

- Le bouton primaire est de l'**encre pleine**. Il n'existe **aucune couleur de marque** dans l'interface.
- La base neutre froide remplace l'ivoire chaud. Les huit couleurs de statut et les trois signaux sont fixés sémantiquement et **ne servent jamais ailleurs**.
- **La reprise n'est pas une reconstruction** : jetons d'espacement, échelle typographique et les vingt primitives existantes restent valides. Changent la palette, l'ajout de la famille à chasse fixe, et le dédoublement des échelles bureau / terminal.
- Le **tableau des chambres** devient l'élément signature. Toute la sobriété du reste existe pour qu'il porte.
- Le [chantier 12](../05-execution/plan.md#chantier-12--direction-visuelle-et-échelles) est **débloqué**.

**Reste ouvert** — La variante de contraste renforcé pour l'usage en extérieur. Non décidable sur dossier : à évaluer une fois un terminal réellement utilisé en plein soleil.

---

### D-042 — L'isolation multi-tenant vit à deux barrières indépendantes : middleware HTTP **et** Global Scope Eloquent

**Statut** : Acté

**Contexte** — L'isolation par établissement repose aujourd'hui sur le seul middleware HTTP `ScopeToCurrentEstablishment` ([audit-api-middleware-2026-08-09.md](../05-execution/audit-api-middleware-2026-08-09.md) §2.4). Le middleware publie `current_establishment_id` dans la requête, mais **ne pose aucune clause SQL** — chaque contrôleur, chaque action, chaque test doit appliquer manuellement `->where('establishment_id', current('establishment_id'))`. Un oubli = traversée de frontière silencieuse. La règle C11 d'`AGENTS.md` exige pourtant « une isolation à deux niveaux indépendants ». Le niveau middleware existe ; le deuxième niveau, au modèle, manque.

Le passage à trois niveaux (plateforme / groupe / établissement, ADR-0031) aggrave le risque : il y a maintenant trois contextes à propager, trois barrières à empiler, et la consolidation groupe impose des lectures cross-établissements qu'il faut **expliciter** plutôt que de les autoriser par défaut.

**Décision** — Adopter l'architecture décrite par [ADR-0033](../decisions/0033-tenant-global-scopes.md) :

1. **Un contexte applicatif thread-local** `TenantContext` (singleton Laravel, pas statique PHP) peuplé par `SetRequestContext` à partir des middlewares `EnsurePlatformAdmin`, `EnsureGroupContext`, `ScopeToCurrentEstablishment`.
2. **Trois Global Scopes Eloquent** — `EstablishmentScope`, `GroupScope`, et un `PlatformScope` inexistant (la plateforme agit par rôle + permission, pas par filtre).
3. **Trois traits** — `BelongsToEstablishment`, `BelongsToGroup`, `HasLamportClock` — qui enregistrent leur scope au boot du modèle et posent les colonnes `establishment_id` / `group_id` / `lamport_seq` automatiquement au `creating` / `updating`.
4. **Trois exceptions** autorisées au `withoutGlobalScope(EstablishmentScope::class)` — audit plateforme, consolidation groupe via **read model** dédié, support sous habilitation temporaire `SupportGrant`. Chacune tracée, chacune commentée `@audit-grant-id`.
5. **Échec de contexte = exception**, pas résultat vide. Un `WHERE establishment_id = NULL` retourne toujours zéro row — c'est un faux positif d'isolation. Une `MissingTenantContextException` (500) remonte en CI et en monitoring.

**Raisons retenues** :

| Alternative | Pourquoi rejetée |
|---|---|
| Middleware Eloquent (`addEloquentListener('select')`) | Fragile, magic, incompatible avec `withoutGlobalScopes()` légitimes |
| Repository pattern obligatoire | Double le nombre de classes, ne protège pas des `Model::query()` directs accidentels |
| Row-Level Security Postgres | Multiplie les contextes de connexion, ne couvre pas le terminal (SQLite local) |
| Trait seul sans scope global | Un trait qui wrap chaque méthode n'empêche pas `Room::query()->get()` direct |

**Conséquences** —

- Tout modèle portant `establishment_id` **doit** utiliser `BelongsToEstablishment`. La couverture est vérifiée par `tests/Architecture/TenantScopeCoverageTest.php` (à ajouter au lot suivant).
- Les jobs queue, commandes artisan, seeders, et tests doivent amorcer le `TenantContext` — soit via `TenantContextBootServiceProvider`, soit dans le setUp du test.
- Le chantier 7 (niveau groupe) **gagne un nouveau sous-lot** : migration des 10 modèles les plus touchés (`Room`, `Reservation`, `Folio`, `Payment`, `PosOrder`, `HousekeepingTask`, `MaintenanceTicket`, `InventoryMovement`, `Establishment`, `Group`) sur le pattern trait + scope.
- `task-routing.md §3.1` documente le pattern pour que chaque nouvelle tâche sache où poser le trait.
- `powersync-sync-rules.yml` (côté serveur, déjà corrigé le 9 août 2026) **et** le scope Eloquent **s'alignent** : les deux filtrent par `establishment_id`, mais à deux endroits distincts. Aucun des deux ne sait qu'il y a un autre filtre. C'est la définition de l'indépendance exigée par C11.

**Reste ouvert** — Le read model de consolidation groupe (`GroupRoomConsolidation` et ses sœurs) n'est pas encore conçu. Si la consolidation dépasse 10 fichiers de code au lot suivant, on remet en cause la stratégie (signal probable qu'un module dédié `M-Group-Consolidation` est nécessaire, plutôt qu'une rustine sur les Global Scopes).

---

### D-043 — Direction visuelle « Maison » — laiton, cuir caramel, rail espresso constant

**Statut** : Acté — supersède [D-041](#d-041--direction-visuelle-arrêtée)

**Contexte** — D-041 avait explicitement écarté « fond ivoire, accents or » comme l'un des trois défauts de la conception assistée. Le porteur produit a demandé, en connaissance de cause, une direction précisément dans cette famille — en la nommant par des références concrètes (Chariow, Alibaba) et un mandat explicite (« un architecture visuelle digne des app modernes… design extraordinaire… s'applique à tout le front »), pas comme un défaut non examiné. Une proposition complète (jetons couleur, typographie, deux écrans, bascule clair/sombre) a été produite et **revue avant codage** — validée telle quelle.

**Ce qui a aussi motivé la bascule, découvert en le codant** : la plupart des classes de couleur déjà utilisées dans les écrans (`gold-*`, `ink-950`, `ruby-*`, `emerald-*`, `ivory-*`, `canvas`) ne correspondaient à **aucun jeton défini** dans `tailwind.config.ts`/`globals.css` depuis l'arrêt de D-041 — elles ne produisaient aucun style. Le rendu réel de l'application dépendait donc d'un système de jetons plus riche, jamais nettoyé après coup. Cette bascule referme cet écart au lieu de le perpétuer.

**Thèse retenue** — Le laiton d'une réception d'hôtel, posé sur un outil de travail dense — pas une page de marque. Un rail de navigation en espresso **constant dans les deux thèmes** ancre l'identité ; le contenu bascule autour (ivoire ↔ umber).

**Décisions**

| # | Décision | Raison retenue |
|---|---|---|
| **1** | **Laiton (`gold`) comme accent de marque, cuir caramel (`brown`) comme accent secondaire** | Remplace la décision 2 de D-041 (couleur réservée à l'état). Les statuts de chambre et les signaux gardent leur palette **sémantique propre, distincte de l'accent** — un statut ne se confond jamais avec une décoration |
| **2** | **Rail de navigation en espresso constant, dans les deux thèmes** | Ancrage identitaire indépendant du thème choisi — le contenu (ivoire en clair, umber en sombre) bascule ; le rail non |
| **3** | **Un seul filet de laiton par écran** (bord supérieur de la carte KPI principale, lien actif de la nav) | Discipline contre la décoration répétée — la règle D-041 « si le décor est coloré, les statuts cessent de se lire » reste vraie ; le laiton est donc réservé à l'orientation, jamais semé sur chaque carte |
| **4** | **Fraunces en display, utilisé avec retenue** (titres de page, hero) — IBM Plex Sans/Mono conservés pour le corps et les données | Les décisions 1, 3, 4 de D-041 sur Plex restent valides pour le texte courant et les chiffres ; Fraunces ajoute la personnalité sur les moments de titre sans toucher à la lisibilité opérationnelle |

**Conséquences** —

- `globals.css` et `tailwind.config.ts` réécrits : jetons `canvas`/`ink`/`gold`/`brown`/`rail`/`ruby`/`emerald` en `:root` (clair) et `[data-theme="dark"]` (sombre), avec un `data-theme` réellement posé (l'ancien bouton de bascule de `Topbar`/`PlatformShell` togglait une classe `.dark` que rien ne consommait — corrigé dans le même lot)
- Les jetons `room-*`/`signal-*` de D-041 sont conservés tels quels — le principe « la couleur sémantique ne sert jamais ailleurs » s'applique maintenant à l'accent de marque aussi, pas seulement au statut
- Le [chantier 12](../05-execution/plan.md#chantier-12--direction-visuelle-et-échelles) reste la référence de suivi de portée (échelles bureau/terminal, six états d'écran) — cette entrée ne le rouvre pas, elle en remplace la palette

**Reste ouvert** — La variante de contraste renforcé pour l'usage en extérieur (déjà ouverte par D-041, non tranchée ici). L'application de la nouvelle palette aux écrans terminal (échelle dédiée) n'a pas été vérifiée sur le terrain.

---

### D-044 — Direction visuelle « Ember » — supersède D-043

**Statut** : Acté — supersède [D-043](#d-043--direction-visuelle-maison--laiton-cuir-caramel-rail-espresso-constant), sur arbitrage direct du porteur produit, le 10 août 2026.

**Contexte** — Le porteur produit a demandé la reproduction fidèle d'un gabarit de référence externe (« Ember Dashboard », dashboardpack.com), en fournissant les jetons OKLCh réels extraits par devtools pour le mode clair (`:root`), la palette utilitaire commune aux deux thèmes (ambre, émeraude, cyan, bleu, violet, rose), et des captures d'écran des modes clair et sombre. Interrogé explicitement sur l'articulation avec D-043 (accepté la veille), il a tranché : reproduire Ember, **ignorer D-043**.

**Thèse retenue** — Fidélité au gabarit fourni plutôt qu'une direction propre au produit : fond quasi blanc chaud, accent corail-brique unique (`oklch(62% .18 30)`), Geist Sans/Mono, rail de navigation qui **suit le thème** au lieu d'être une identité constante.

**Décisions**

| # | Décision | Remplace |
|---|---|---|
| **1** | Palette Ember adoptée pour le mode clair — `background`/`foreground`/`card`/`primary`/`secondary`/`muted`/`accent`/`destructive`/`success`/`warning`/`border`/`chart-1..5`/`sidebar-*`, valeurs OKLCh fournies telles quelles | La palette laiton/cuir caramel de D-043 décision 1 |
| **2** | Le rail de navigation **suit le thème** (clair en mode clair, sombre en mode sombre) | D-043 décision 2 (rail constant) — annulée |
| **3** | **Geist Sans** (texte courant et titres) + **Geist Mono** (chiffres porteurs de sens) | IBM Plex Sans/Mono (D-041 décision 1) et Fraunces en display (D-043 décision 4) |
| **4** | Les jetons `room-*`/`signal-*` (statuts de chambre, D-041) sont **conservés inchangés** | Hors périmètre — ce sont des faits métier, pas une esthétique |

**Conséquences** —

- `globals.css` et `tailwind.config.ts` recalculés : les jetons existants (`canvas`, `ink`, `gold`, `brown`, `rail`, `ruby`, `emerald`, `amber`) sont **repeints** en OKLCh sur la teinte Ember (30, corail) sous les mêmes noms de classes — aucun composant n'a besoin d'être réécrit pour hériter du nouveau rendu dans ce lot.
- Perte du rail constant qui ancrait l'identité de marque indépendamment du thème (D-043 décision 2) — écarté sciemment.
- **Le mode sombre n'a pas été fourni exhaustivement** : le porteur produit a donné la palette utilitaire et des captures d'écran, pas les valeurs sémantiques `:root[data-theme=dark]` du gabarit. Les valeurs sombres de ce lot sont **extrapolées par cohérence** (même teinte/chroma que le clair, luminosité inversée, calée sur les captures) — à confirmer par un export devtools du mode sombre si une fidélité stricte est requise.
- Le [chantier 12](../05-execution/plan.md#chantier-12--direction-visuelle-et-échelles) reste la référence de portée (échelles bureau/terminal, six états d'écran) — cette entrée en remplace la palette, pas le chantier.
- **Hors périmètre de ce lot** : vendorisation de shadcn/ui, migration des composants vers les noms de jetons natifs Ember (`bg-primary`, `bg-sidebar`…), TanStack Table, Command Palette, et l'application aux quarante écrans existants. Cette entrée ne couvre que le socle de jetons.

**Reste ouvert** — Validation des valeurs sombres extrapolées contre le gabarit réel. Séquencement du reste de la demande (composants, écrans) en lots suivants, un seul chantier actif à la fois.

---

### D-045 — L'éditeur n'a aucun mécanisme d'accès à l'exploitation d'un établissement, encadré ou non — supersède le mécanisme de D-012

**Statut** : Acté — supersède le mécanisme d'accès support de [D-012](#d-012--paramètres-de-laccès-support-de-léditeur) (les principes P5/I-SA1 à I-SA3 restent valides, c'est le **moyen** qui change), sur arbitrage direct du porteur produit, le 11 août 2026.

**Contexte** — L'audit backend/frontend du niveau Plateforme (chantier 7, 11 août 2026) a trouvé que le mécanisme actuel de « support » n'est pas une habilitation encadrée mais un **contournement inconditionnel** : dans `ScopeToCurrentEstablishment::resolveFromHeader`, tout compte `is_platform_admin = true` obtient l'accès à n'importe quel établissement, sans motif, sans limite de durée, sans accord préalable du client, sans visibilité côté établissement. La permission qui porte cette capacité s'appelle littéralement `platform.group.impersonate`. Interrogé sur la marche à suivre — corriger vers la cible déjà documentée par D-012/SA-18 à SA-22 (motif, accord, 24 h, visibilité) — le porteur produit a tranché différemment : *« je ne veux plus que le super-admin accède à l'établissement ; si un problème, l'établissement va créer un compte et donner les accès qui permettront de regarder le problème »*.

**Décision** — Le portail éditeur ne dispose d'**aucun** mécanisme technique d'accès aux données d'exploitation d'un établissement — ni contournement permanent (l'existant), ni habilitation temporaire encadrée (la cible que D-012 avait posée). Quand un établissement a besoin d'aide, c'est **lui** qui crée un compte utilisateur temporaire via son propre mécanisme d'invitation (déjà existant au niveau établissement) et en transmet les accès à l'intervenant support. L'intervenant travaille alors sous une identité établissement ordinaire, soumise à toutes les règles qui s'appliquent à un tel compte — rien de spécial, rien à contourner. [P4](principes-directeurs.md#p4--un-droit-à-un-niveau-nen-accorde-jamais-un-autre) s'applique désormais **sans aucune exception** : un rôle plateforme n'accorde jamais, dans aucun cas, un droit d'exploitation.

**Conséquences**

- **Positives** — I-SA1, I-SA2, I-SA3 (README niveau-super-admin §4) cessent d'être des interdits à faire respecter par convention : le mécanisme qui aurait permis de les violer n'existe plus dans le code. Rien à construire côté plateforme pour l'« habilitation d'accès support » — le catalogue d'écrans §7 de `niveau-super-admin/README.md` perd l'écran **« Accès support »** (habilitation), garde l'écran **« Demandes de support »** (file de tickets, sans accès aux données).
- **Négatives / dette assumée** — Pas de vue centralisée côté éditeur sur les comptes temporaires en cours (SA-21 supposait cette vue) : la responsabilité de créer *et* de révoquer le compte repose entièrement sur l'établissement, sans garde-fou plateforme s'il oublie de le faire. La traçabilité de l'usage du compte relève uniquement du journal d'audit **établissement** (déjà existant), pas d'un journal plateforme dédié aux accès support — ce dernier perd son objet.
- **Techniquement** — à retirer : le bypass `is_platform_admin` dans `ScopeToCurrentEstablishment::resolveFromHeader` (`hotel-erp-api/app/Http/Middleware/ScopeToCurrentEstablishment.php:165-167`) et la permission `Permission::PLATFORM_GROUP_IMPERSONATE`.
- **Rend obsolètes** — SA-18 à SA-22 et le processus P6 (`niveau-super-admin/processus.md`) tels qu'écrits : ils décrivaient le mécanisme d'habilitation encadrée, pas la nouvelle réalité (aucun mécanisme plateforme). Les fiches doivent être mises à jour dans le même lot que le code qui applique cette décision.

**Reste ouvert** — Le délai que s'impose un établissement pour créer le compte temporaire n'est pas garanti : un incident bloquant peut attendre que quelqu'un côté établissement soit disponible pour le faire. Faut-il un rôle établissement pré-configuré « support temporaire », à droits restreints, pour accélérer cette création ? Non tranché ici.

---

### D-046 — Composition libre de rôles personnalisés (ajout et retrait) aux trois périmètres — supersède D-021

**Statut** : Acté — supersède [D-021](#d-021--catalogue-de-rôles-fermé-affinable-par-retrait-seulement) pour la règle de composition d'un rôle personnalisé, sur arbitrage direct du porteur produit, le 17 août 2026.

**Contexte** — D-021 fixait un catalogue de rôles fermé, affinable uniquement par retrait, pour préserver un vocabulaire de rôle stable et limiter le risque d'élévation de privilège. En pratique, ce mécanisme n'existait même pas au périmètre plateforme (catalogue de 5 rôles éditeur figés, SA-23, sans aucun écran d'administration ni possibilité de personnalisation), et se limitait côté groupe/établissement au retrait de permissions. Une refonte du portail Super Admin a été l'occasion de redemander l'arbitrage : le porteur produit veut un mécanisme de gestion des rôles **global**, utilisable de façon identique aux trois niveaux (plateforme, groupe, établissement), avec une composition **libre** — ajout et retrait de permissions — et pas seulement un affinement par retrait.

**Décision** — Un rôle personnalisé peut désormais être composé librement (ajout et retrait de permissions) aux **trois périmètres** — plateforme, groupe, établissement. Le principe d'isolation par périmètre ne change pas : un rôle plateforme ne peut recevoir que des permissions `platform.*`, un rôle groupe que des permissions `group.*`, un rôle établissement que des permissions `establishment.*` (invariant porté par `RoleScope`, non remis en cause). Ce qui change est la largeur de composition **à l'intérieur** d'un périmètre donné : on peut désormais créer un rôle qui « en fait plus » que les rôles catalogue existants du même périmètre, dans la limite des permissions que ce périmètre définit.

Les rôles catalogue existants (5 rôles plateforme, rôles établissement standard) restent en place, marqués système (`is_system = true`), non modifiables ni supprimables — la composition libre s'applique aux rôles personnalisés créés en plus, jamais aux rôles catalogue eux-mêmes. SA-23 (un membre plateforme détient exactement un rôle) n'est pas remise en cause : ce rôle unique peut désormais être un rôle personnalisé plutôt que l'un des 5 rôles catalogue.

**Conséquences**

- **Positives** — Un même mécanisme (backend et écran) sert les trois portails, cohérent avec un produit pensé comme un éditeur SaaS où chaque client compose ses rôles à sa main. Couvre des besoins réels au-delà de ce que D-021 anticipait (ex. un rôle plateforme « support senior » panachant permissions support et lecture facturation, un rôle établissement combinant des permissions de deux rôles catalogue différents).
- **Négatives / dette assumée** — Perte de la garantie « un nom de rôle signifie la même chose partout » que D-021 protégeait : deux établissements peuvent désormais avoir un rôle de même nom avec des permissions différentes. Risque de mauvaise configuration accru par rapport au retrait seul — compensé par la traçabilité obligatoire de toute création/modification de rôle (déjà en place, `ObservesAuditable`) et par l'impossibilité de toucher aux rôles système. Le catalogue cesse d'être la seule source de vocabulaire de formation/support inter-établissements — à surveiller si la variabilité devient un problème de support en pratique.
- **Techniquement** — voir [ADR-0037](../decisions/0037-rbac-dynamique-composable.md) pour le design d'implémentation.

---

### D-047 — L'écran « Enseignes » est retiré du portail plateforme — supersède l'arbitrage SA-É6 du 11 août 2026

**Statut** : Acté — supersède l'arbitrage SA-É6 ([niveau-super-admin/README.md §11](../01-metier/niveau-super-admin/README.md)), sur arbitrage direct du porteur produit, le 17 août 2026.

**Contexte** — [D-006](#d-006--trois-niveaux-dautorité--la-marque-est-un-attribut-du-groupe) avait tranché que la Marque est un attribut de regroupement commercial porté par le Groupe, sans portail ni droits propres. Un premier arbitrage, le 11 août 2026 (SA-É6), avait néanmoins choisi de conserver côté plateforme un écran « Enseignes » en lecture seule consolidée — une vue cross-groupe pour l'éditeur. En reprenant le portail Super Admin, le porteur produit n'identifie aucun usage réel à cet écran pour l'exploitation de son rôle d'éditeur et en demande le retrait complet.

**Décision** — L'écran « Enseignes » (et l'unique route `GET /api/v1/platform/brands` qui l'alimentait) est retiré du portail plateforme. La gestion de la Marque reste exclusivement au niveau groupe (`/group/brands`), inchangée. D-006 n'est pas remis en cause sur le fond : la Marque demeure un attribut de regroupement du groupe, jamais un périmètre de droits — seule sa vitrine de consultation côté éditeur disparaît.

**Conséquences**

- **Positives** — Un écran de moins dont l'utilité n'était pas comprise à l'usage ; simplifie le portail plateforme autour de ce qui sert réellement l'éditeur (groupes, établissements, abonnements, facturation, support, équipe).
- **Négatives / dette assumée** — L'éditeur perd toute vue consolidée cross-groupe des enseignes existantes chez ses clients (utile en théorie pour le rôle Commercial éditeur). Si ce besoin réapparaît, il faudra une nouvelle demande explicite plutôt qu'une réintroduction de l'écran retiré ici.
- **Techniquement** — `PlatformController::brands`, `PlatformBrandResource` et la route associée sont supprimés ; aucune autre consommation de cette route n'a été trouvée dans le code.

---

### D-048 — Un plan ne segmente plus par module : tous les modules sont disponibles à tout établissement — précise M7-1

**Statut** : Acté — précise [M7-1](../01-metier/modules/M07-abonnements-saas.md) (Specs V1 M7, confirmé), sur arbitrage direct du porteur produit, le 17 août 2026.

**Contexte** — Les specs d'origine (M7-1) prévoyaient qu'un plan définisse « les modules activés, les quotas inclus, le tarif et le cycle de facturation ». Dans le code actuel, cette segmentation par module n'est implémentée que par une colonne libre `plans.features` (JSON `array<string,bool>`, clés saisies à la main, sans lien avec la nomenclature M1-M42) — et **aucun mécanisme du domaine ne conditionne réellement une fonctionnalité au contenu de ce champ** : un établissement dont le plan « oublie » de cocher un module y a quand même accès. La sélection de modules à l'écran de création d'un plan donne donc une fausse impression de contrôle. Interrogé sur la refonte du portail Super Admin, le porteur produit tranche : ne plus exiger de sélection de modules, tous les modules restant disponibles à tout établissement quel que soit le plan souscrit.

**Décision** — Un plan ne segmente plus l'accès aux modules métier (M1-M42) : tout établissement, quel que soit son plan, a accès à l'ensemble des modules du produit. Le plan continue de définir ce qui le différencie réellement : tarif, cycle de facturation, quotas (établissements, notifications, stockage) et, le cas échéant, des niveaux de service non liés à un module (SLA, support dédié). M7-1 est précisée en ce sens — elle ne dit plus « un plan définit les modules activés » mais « un plan définit le tarif, le cycle de facturation et les quotas inclus ; tous les modules sont disponibles à tout établissement ».

**Conséquences**

- **Positives** — L'écran de création de plan cesse d'afficher un contrôle qui n'en est pas un. Cohérent avec le périmètre actuel du produit (35 modules engagés sur 42, cf. AGENTS.md) : la segmentation commerciale se fait sur la valeur ajoutée (support, SLA, quotas), pas sur l'accès aux fonctionnalités métier de base.
- **Négatives / dette assumée** — Perd un levier commercial théorique (vendre un « plan Starter » sans tel module). Si un besoin réel de segmentation par module apparaît plus tard, il faudra une nouvelle décision explicite et une vraie table de liaison plan↔modules appliquée par le domaine (pas un champ JSON libre) — non construite ici.

---

### D-056 — Le quota d'établissements se décompte à la création, libéré en cas de refus — tranche Q1 de M1

**Statut** : Acté — tranche la zone ouverte Q1 de [`M01-etablissements.md`](../01-metier/modules/M01-etablissements.md#zones-ouvertes), sur arbitrage direct du porteur produit, le 17 août 2026.

**Contexte** — Le décompte du quota d'établissements d'un groupe peut se faire à la **création** (la ligne est créée immédiatement, qu'elle soit validée ou non par l'éditeur) ou à la **validation** (la ligne n'est comptée qu'une fois l'accord de l'éditeur obtenu). Le code actuel (`AddHotelToGroupAction.php:86-99`) pratique le décompte à la création ; le porteur produit confirme ce choix.

**Décision** — Le quota se décompte **à la création** : un établissement `pending_validation` consomme déjà le quota du groupe. **Libéré** en cas de refus motivé par l'éditeur (`RejectEstablishmentAction` libère le slot). Justification : un décompte à la validation ouvre la porte à des créations en rafale qui ne seraient jamais validées, et la libération en cas de refus reste cohérente avec le quota effectivement utilisé.

**Conséquences** — `AddHotelToGroupAction` est conforme (décompte immédiat, vérification avant création). `RejectEstablishmentAction` doit explicitement libérer le slot — vérifié et conforme au code actuel. Aucune modification de code dans ce lot ; uniquement la formalisation de la règle métier.

---

### D-057 — La mise en pause d'un établissement marque ses réservations futures comme « à traiter » — tranche Q2 de M1 partiellement

**Statut** : Acté — tranche partiellement la zone ouverte Q2 de [`M01-etablissements.md`](../01-metier/modules/M01-etablissements.md#zones-ouvertes), sur arbitrage direct du porteur produit, le 17 août 2026.

**Contexte** — Lorsqu'un établissement est mis en pause (M1-14), que deviennent les réservations futures déjà confirmées ? Trois options : relogement automatique proposé, annulation avec application de la politique d'annulation, traitement manuel obligatoire. Le porteur produit tranche : **marquage en `pending_reallocation`**, sans décision automatique — l'opérateur (réceptionniste, revenue manager) arbitre. La politique d'annulation reste applicable **manuellement** par l'opérateur si la réservation est annulée.

**Décision** — Lors de la mise en pause d'un établissement, toutes les réservations confirmées dont l'arrivée est dans le futur passent automatiquement à `pending_reallocation`. Chaque réservation affectée déclenche une notification à l'opérateur (`ReservationAffectedByEstablishmentPause` event). Le sort final — relogement dans un autre établissement, annulation avec politique appliquée, confirmation en exception — **reste à la main de l'opérateur**, traçable par audit.

**Conséquences** — Voir [ADR-0043 §3.1](../decisions/0043-m1-p1-order-tooling.md) (listener `NotifyExistingReservationsOnPause`). Aucune annulation automatique ; aucun relogement automatique. La règle M1-14 devient : *« la mise en pause signale les réservations existantes à traiter ; leur sort est une décision opérateur tracée, jamais automatique »*.

**Reste ouvert** — Le délai à partir duquel une réservation non traitée devient un incident opérationnel (et déclenche une escalade vers le directeur d'établissement ou le groupe). Non tranché.

---

### D-058 — Un utilisateur peut appartenir à plusieurs départements — tranche Q3 de M1

**Statut** : Acté — tranche la zone ouverte Q3 de [`M01-etablissements.md`](../01-metier/modules/M01-etablissements.md#zones-ouvertes), sur arbitrage direct du porteur produit, le 17 août 2026.

**Contexte** — Les specs évoquent le rattachement d'un utilisateur à un ou plusieurs départements. Comme le département organise sans accorder de permission (ET-10, M1-8), le multi-rattachement est sans conséquence sur la sécurité. La complication est uniquement sur les plannings et les statistiques de service.

**Décision** — Un utilisateur peut appartenir à **plusieurs départements** au sein d'un même établissement. La table pivot `user_establishment` (ou son équivalent post-refactor RBAC) autorise plusieurs lignes par couple `(user_id, establishment_id)` avec `department_id` distinct. **Aucune conséquence sécurité** (ET-10). Les statistiques de service agrègent par union des départements.

**Conséquences** — Aucune modification de code dans ce lot ; uniquement la formalisation de la règle. Le `DepartmentController` actuel et `user_establishment.department_id` doivent supporter plusieurs lignes par utilisateur — vérifié (pas de contrainte d'unicité multi-ligne). Documenter dans `M04-administration-securite.md` que cette capacité est acquise sans coût sécurité.

---

### D-059 — L'enrôlement d'un terminal n'exige pas d'authentification renforcée — hors périmètre M1

**Statut** : Acté — reporte la résolution de l'écart M1-22 de [`M01-etablissements.md`](../01-metier/modules/M01-etablissements.md), sur arbitrage direct du porteur produit, le 17 août 2026.

**Contexte** — La règle M1-22 prévoit qu'un enrôlement de terminal peut exiger une authentification renforcée (MFA step-up). L'audit M1 du 17 août 2026 a établi que cette règle n'est pas codée : `RegisterTerminalAction` est un POST authentifié standard, sans exigence additionnelle. Le porteur produit arbitre : la MFA step-up à l'enrôlement est un chantier **sécurité dédié**, hors périmètre de l'outillage P1. Elle sera traitée avec l'ensemble du chantier sécurité (intersection user ∩ terminal M1-24/ET-16, wipe local M1-23, MFA généralisée).

**Décision** — M1-22 reste non codée à ce stade. À traiter dans le **chantier sécurité dédié** avec l'ensemble des écarts terminaux (M1-22, M1-23, M1-24, ET-É3, ET-É6).

**Conséquences** — Aucune modification de code dans ce lot. Documenter dans `M01-etablissements.md` section « Écarts » que M1-22 est volontairement reportée au chantier sécurité.

---

### D-060 — L'intersection droits utilisateur ∩ droits terminal (ET-16 / M1-24) — hors périmètre M1, chantier sécurité dédié

**Statut** : Acté — reporte la résolution de l'écart M1-24 de [`M01-etablissements.md`](../01-metier/modules/M01-etablissements.md), sur arbitrage direct du porteur produit, le 17 août 2026.

**Contexte** — La règle ET-16 (et son reflet M1-24) prévoit que les droits effectifs d'une action sont l'**intersection** des droits de l'utilisateur et de ceux du terminal. L'audit M1 du 17 août 2026 a établi que cette règle n'est pas codée : `terminals.capabilities` existe en base (JSON), `TenancyContext::currentTerminalId()` existe, mais aucun `Gate::define` ou middleware ne croise les deux. `EstablishmentPolicy`, `TerminalPolicy`, `DepartmentPolicy` n'utilisent jamais le contexte terminal. Le porteur produit arbitre : chantier sécurité dédié.

**Décision** — L'intersection `droits utilisateur ∩ capabilities terminal` (ET-16, symétrique : la permission doit être présente des deux côtés) est un **chantier sécurité dédié**. Périmètre à confirmer : (a) toutes les actions back-office, (b) uniquement les écritures hors-ligne, (c) intersection classique ET-16 sans nuance. À trancher dans le lot sécurité.

**Conséquences** — Aucune modification de code dans ce lot. Documenter dans `M01-etablissements.md` section « Écarts » que M1-24 est volontairement reportée au chantier sécurité.

---

### D-061 — Les mentions réglementaires sont des données paramétrables, pas du code

**Statut** : Acté — tranche l'écart M1-19 de [`M01-etablissements.md`](../01-metier/modules/M01-etablissements.md#identité-et-réglementation), sur arbitrage direct du porteur produit, le 17 août 2026.

**Contexte** — M1-19 prévoit que le classement hôtelier détermine les mentions réglementaires sur les factures et la fiche de police. M39-15 confirme l'exigence côté documents. Le code actuel porte `establishments.star_rating` mais aucun consommateur downstream. La tentation est de coder les mentions en dur par pays — mais [P9](../00-vision/principes-directeurs.md#p9--la-personnalisation-est-de-la-donnée-jamais-du-code) l'interdit : la personnalisation est de la donnée.

**Décision** — Les mentions réglementaires sont portées par une table `regulatory_mentions` indexée par `(country_code, star_rating)`, avec gestion de l'historique (`effective_from` / `effective_until`). Un seeder pose les libellés courants pour le Cameroun (3★, 4★, 5★) **à valider par un juriste camerounais avant activation en production**. Un service `RegulatoryMentionResolver` est consommé par les générateurs de documents dans un lot ultérieur.

**Conséquences** — Voir [ADR-0045](../decisions/0045-regulatory-mentions-by-rating.md). Aucune mention n'est codée en dur. La conformité réglementaire Cameroun est une **dette explicite** à fermer avant mise en production : validation juridique des libellés par un juriste local.

**Reste ouvert** — Couverture des pays au-delà du Cameroun. À étendre par seeding au fil du déploiement international.

---

### D-062 — Sous-domaine par établissement : besoin confirmé, mécanisme dynamique différé

**Statut** : Acté — arbitrage direct du porteur produit, 18 août 2026, dans le cadre de la refonte infrastructure (chantier 18).

**Contexte** — Le produit est multi-tenant ; un sous-domaine propre par établissement (ex. `rimbaud.hotel-erp.cm`) a été posé comme question ouverte lors de la refonte Docker/CI. Deux buts possibles : confort de connexion du personnel (pas d'accès public tiers), ou image de marque blanche face à un tiers externe. Le porteur produit tranche pour le second — un usage public futur (page de statut, lien de paiement, etc.) est envisagé, sans être construit maintenant.

**Décision** — Le besoin de sous-domaine par établissement est confirmé et documenté (voir [ADR-0047 §3.6](../decisions/0047-infra-multi-environnements.md)), mais son mécanisme dynamique (colonne `establishments.subdomain`, middleware de résolution par `Host`, certificat SSL wildcard `*.<domaine>`) est **différé**. Raison : `nginx-proxy` et son compagnon Let's Encrypt standard ne savent émettre que des certificats par nom exact (défi ACME HTTP-01) — un sous-domaine dynamique par établissement exige un défi DNS-01, donc un accès API à un fournisseur DNS, **non choisi à ce jour**. Chaque environnement (dev/staging/prod) garde un domaine unique porté par `VIRTUAL_HOST` en attendant.

**Conséquences** — Aucun code de résolution de tenant par sous-domaine n'est écrit dans le chantier 18. La prochaine étape, quand elle sera engagée, devra d'abord trancher le fournisseur DNS (Cloudflare, OVH, etc.) avant tout travail de wildcard SSL ou de schéma applicatif.

---

### D-063 — Staging partage le VPS de dev, isolé par réseau Docker et nom de projet Compose

**Statut** : Acté — arbitrage direct du porteur produit, 18 août 2026, dans le cadre de la refonte infrastructure (chantier 18).

**Contexte** — Quatre environnements sont demandés (local, dev, staging, prod). Deux topologies étaient possibles pour staging : un VPS dédié (isolation totale) ou la même machine que dev (coût réduit, ressources partagées). Le porteur produit choisit la seconde.

**Décision** — `staging` tourne sur le même VPS que `dev`. L'isolation se fait exclusivement par un nom de projet Compose distinct (`-p hotel-erp-staging` vs `-p hotel-erp-dev`) et une valeur `DOCKER_NETWORK` distincte (`hotel-erp-staging-net` vs `hotel-erp-dev-net`) — jamais par convention informelle. Le GitLab Runner shell executor déjà installé sur ce VPS exécute les deux jobs de déploiement (`deploy-dev`, `deploy-staging`), sous le même tag `dev-vps`.

**Conséquences** — `dev` et `staging` se disputent les mêmes ressources CPU/RAM de la machine — à surveiller si un test de charge staging impacte la disponibilité de dev. Un déplacement ultérieur de staging vers un VPS dédié ne demande aucun changement de code, seulement une nouvelle machine avec son propre `nginx-proxy` et Runner.

---

### D-064 — PowerSync et MongoDB rejoignent l'infrastructure Docker, en profil opt-in

**Statut** : Acté — arbitrage direct du porteur produit, 18 août 2026, dans le cadre de la refonte infrastructure (chantier 18).

**Contexte** — ADR-0017 (30 juillet 2026) posait l'architecture PowerSync (Postgres → réplication logique → bucket MongoDB → client SQLite) mais aucune trace de PowerSync n'existait dans l'infrastructure Docker : ni service, ni image, ni MongoDB, ni réplication logique activée sur Postgres (`wal_level` restait `replica` malgré un fichier de configuration jamais réellement chargé par l'image officielle — même défaut que celui déjà corrigé pour d'autres réglages Postgres dans ce chantier). Le rôle Postgres `powersync` existait mais sans `BYPASSRLS`, sans droit `SELECT`, et sans publication logique créée — trois prérequis absents. Le porteur produit demande de fermer cet écart et de le prouver, le hors-ligne étant une condition d'exploitation non négociable (AGENTS.md, ADR-0017).

**Décision** — PowerSync (image `journeyapps/powersync-service`) et MongoDB (stockage des buckets, replica-set à un nœud requis pour les change streams) rejoignent `hotel-erp-api/docker-compose.yml` (dev/staging/prod) et son pendant local, en **profil Compose `sync`** — jamais démarré par `make up`/`make deploy` seuls, uniquement par `make sync-up ENV=<env>`. Authentification terminal→PowerSync par JWT HS256 à clé statique (JWKS), même secret que `IssuePowerSyncTokenController` côté Laravel (`POWERSYNC_JWT_SECRET`, dérivé en `POWERSYNC_JWT_SECRET_B64URL` pour le format JWK `k`). MongoDB tourne sans authentification, comme la démo de référence officielle — jamais exposé hors du réseau Docker interne, seul le conteneur PowerSync s'y connecte.

**Ce qui n'est PAS fait par cette décision** — `docs/architecture/powersync-sync-rules.yml` (les 7 buckets avec filtrage par rôle/permission) est écrit dans un format que le service PowerSync ne sait pas interpréter — la vraie syntaxe est un sous-ensemble SQL restreint (`bucket_definitions` → `parameters` + `data`), sans JOIN ni sous-requête. Une preuve minimale réelle (`docker/powersync/sync-rules.yaml`, une seule table `rooms`, isolation stricte par `establishment_id`) démontre que le mécanisme fonctionne. La traduction complète des 7 buckets est un chantier séparé — une erreur de traduction sur ce fichier est une fuite de données entre établissements, donc à vérifier explicitement contre `tests/Feature/MultiTenant/PowerSyncIsolationTest.php` avant toute activation en production. Voir [ADR-0048](../decisions/0048-powersync-infrastructure.md).

**Conséquences** — Le hors-ligne reste par ailleurs bloqué par un écart documenté et bien plus large : le circuit de remontée est vide (O-É0, [D-038](#d-038--aucune-écriture-locale-sans-circuit-de-remontée-prouvé), chantier 5, non engagé). Rendre PowerSync déployable ne rouvre pas ce chantier ni n'autorise une écriture locale supplémentaire (règle O14) — c'est une condition nécessaire, pas suffisante.

---

### D-065 — Horloge de Lamport unifiée sur Redis, avec repli Postgres

**Statut** : Acté — arbitrage direct du porteur produit, 18 août 2026, dans le cadre du chantier 5 (circuit de remontée hors-ligne).

**Contexte** — Deux implémentations de l'horloge de Lamport (ADR-0004) coexistaient sans jamais avoir été unifiées : `app/Support/Lamport/LamportClock.php` (Redis `INCR` par établissement, avec repli Postgres pour le démarrage à froid — utilisée par les réservations) et `app/Domain/Inventory/Services/LamportCounter.php` (verrouillage Postgres pur, `lockForUpdate`, utilisée par l'inventaire). Les deux se documentent comme délibérément non-collisionnantes, mais l'invariant de Lamport est censé être unique à l'échelle du système (ADR-0004) — le chantier 5 doit câbler trois nouveaux domaines classe C (Folio, POS, Caisse) sur une horloge, et créer une troisième implémentation aurait été la pire option.

**Décision** — Toute nouvelle intégration Lamport (Folio, POS, Caisse) s'appuie sur `LamportClock` (Redis + repli Postgres), le patron le plus complet, déjà éprouvé sur les réservations. L'inventaire migre depuis `LamportCounter` vers ce même service — `app/Domain/Inventory/Services/LamportCounter.php` est retiré une fois la migration faite et ses appelants basculés.

**Conséquences** — Un seul service Lamport dans tout le dépôt à l'issue du chantier 5. Le coût est la migration de l'inventaire (Lot 6) ; le bénéfice est la disparition définitive du risque de troisième implémentation.

---

### D-066 — Room Service (M20) hors périmètre du chantier 5

**Statut** : Acté — arbitrage direct du porteur produit, 18 août 2026, dans le cadre du chantier 5.

**Contexte** — Le chantier 5 a pour objectif de « rétablir la transmission des écritures locales vers le serveur ». Room Service (M20) est le seul des sept domaines identifiés sans aucune capacité hors-ligne existante : pas de `PowerSync*Repository`, seule une lecture HTTP (`HttpServicesRepository`, en lecture seule). L'y inclure reviendrait à construire une capacité qui n'a jamais existé, pas à réparer une remontée cassée — un chantier de nature différente.

**Décision** — M20 est retiré du périmètre du chantier 5. Il reste documenté comme écart ouvert (M20-É6) et fera l'objet d'un chantier dédié, à ouvrir séparément, une fois le circuit de remontée générique (Lot 2) éprouvé sur des domaines existants.

**Conséquences** — Le chantier 5 reste concentré sur la réparation des six domaines qui écrivent déjà. Room Service continue de fonctionner en ligne uniquement jusqu'à l'ouverture de son propre chantier.

---

### D-067 — Chambres et Réservations restent en écriture locale ouverte pendant le Lot 2

**Statut** : Acté — arbitrage direct du porteur produit, 18 août 2026, dans le cadre du chantier 5.

**Contexte** — La règle bloquante du chantier 5 (`docs/05-execution/plan.md`) exige que les six domaines qui écrivent déjà localement soient « raccordés ou fermés » tant que le circuit de remontée n'est pas rétabli. POS et Inventaire perdent leurs écritures instantanément et silencieusement (aucune mise en file) — leur fermeture immédiate (Lot 1) ne coûte rien qui ne soit déjà perdu. Chambres et Réservations, à l'inverse, alimentent déjà une file (`pending_mutations`), même si elle n'est pas encore drainée : rien n'y est perdu instantanément, seulement retardé.

**Décision** — Chambres et Réservations ne sont **pas** fermées au Lot 1. Elles restent ouvertes en écriture locale jusqu'à ce que le Lot 2 (infrastructure de remontée générique) les corrige et les raccorde. Les fermer aurait bloqué le check-in en pleine coupure réseau — contraire à P6 (« un hôtel ne ferme jamais ») — pour un gain marginal, puisque rien n'y est perdu dans l'intervalle.

**Conséquences** — Le Lot 1 se limite à POS et Inventaire (fermeture dure) et à la suppression des mécanismes concurrents morts (`hooks.ts`). Chambres et Réservations restent sous surveillance : si le Lot 2 prenait un retard significatif, ce choix serait à reconsidérer — la file s'accumule sans drainage jusque-là.

---

### D-068 — Les documents stockés par M39 sont gardés indéfiniment, sans purge automatique

**Statut** : Acté — arbitrage direct du porteur produit, 19 août 2026, dans le cadre du chantier 6 (Gestion documentaire / M39).

**Contexte** — M39, en tant que voûte documentaire, devait initialement appliquer des durées de conservation par catégorie (M39-5 dans la fiche), avec alerte à l'approche de l'échéance et purge automatique après validation. La règle AGENTS.md « aucun taux ni obligation fiscale n'est consigné dans cette documentation : ils doivent être établis par un fiscaliste et un juriste camerounais avant mise en production » interdit d'inventer une durée chiffrée. Le porteur produit tranche en décidant que, par défaut, **les documents sont gardés indéfiniment** — règle simple, sans calendrier à inventer.

**Décision** — Aucune durée chiffrée par défaut dans les catégories documentaires livrées par le Chantier 6. La colonne `retention_days` existe dans `document_categories` mais n'est jamais utilisée par un moteur automatique : elle est purement informative, à valeur de documentation interne pour le DPO. Aucune suppression automatique n'est jamais déclenchée par M39. Le seul mode de retrait d'identification est l'**anonymisation** sur demande RGPD ([M4-25](../01-metier/modules/M04-administration-securite.md#protection-des-données-personnelles), [D-009](../../00-vision/journal-decisions.md#d-009--guest-360--la-fiche-client-appartient-à-létablissement-le-groupe-tient-un-annuaire-de-correspondance)). Le contenu est remplacé par `[REDACTÉ]`, la traçabilité préservée ([P8](../00-vision/principes-directeurs.md#p8--rien-ne-dispara)).

**Conséquences** —
- Pas de moteur de rétention dans M39 — ni cron, ni table `document_retention_alerts`, ni alerte d'échéance. Le Lot 5 du Chantier 6, initialement prévu pour cela, est supprimé.
- Le compteur de quota (M7, [D-048](../../00-vision/journal-decisions.md#d-048--un-plan-ne-segmente-plus-par-module--tous-les-modules-sont-disponibles-à-tout-établissement)) devient un **garde-fou critique**, pas un confort : aucune purge ne libère de l'espace. À ouvrir en parallèle du Chantier 6, ou au minimum acter l'événement `DocumentStored` consommé par M7.
- Le quota est **informatif**, jamais bloquant — la création d'un document ne peut jamais être refusée pour cause de dépassement (cf. [ADR-0052](../decisions/0052-retention-indefinie-anonymisation-rgpd.md)).
- Si une obligation légale impose un jour une durée finie (litige en cours sur la conservation des pièces d'identité, par exemple), une catégorie peut la porter à titre indicatif — mais c'est une décision D-NNN séparée, jamais le moteur automatique qui en décide.

---

### D-069 — Transmission du registre de police par dépôt physique, formats PDF + Excel, sur la base des arrivées effectives

**Statut** : Acté — arbitrage direct du porteur produit, 19 août 2026, dans le cadre du chantier 6 (Gestion documentaire / M39).

**Contexte** — M14 (check-in) produit les données individuelles d'identité (M14-1, M14-2). La fiche de police et le registre qui en agrège plusieurs ont longtemps été traités comme un document M39 à part entière. Le porteur produit corrige : **la fiche de police n'est pas un document**, c'est une **vue exportable** des données M14 + M24 + ID scannée ; le **registre** est un **agrégat sur une période** qu'on peut sélectionner et exporter, jamais un artefact stocké. La transmission aux autorités camerounaises (gendarmerie, commissariat) est un acte **physique** — un dépôt au commissariat, pas un flux électronique.

**Décision** — Le registre de police est :
- une **opération d'export** de M14 (assemblée des séjours où le check-in a été effectué sur une période donnée), pas un dépôt M39 ;
- exportable au choix en **PDF** ou **Excel** par l'utilisateur autorisé ;
- basé sur les **arrivées effectives** (check-in complété), **pas sur les réservations** : un client qui a réservé et ne s'est pas présenté (no-show) ne figure pas dans le registre — une réservation n'est pas une présence ;
- transmis aux autorités par **dépôt physique** au commissariat ou à la gendarmerie, à la cadence que l'établissement choisit (mensuelle, hebdomadaire, à la demande).

M39 n'a aucun rôle dans cette chaîne : ni exporter, ni transmettre. M39 stocke la **pièce d'identité scannée** (le seul vrai document importé au check-in), pas la fiche ni le registre.

**Conséquences** —
- M14 porte un écran « Registre de police » qui permet de sélectionner un intervalle de dates, d'exporter en PDF ou Excel, et d'imprimer pour dépôt physique. Cet écran relève d'un lot ultérieur du chantier M14, pas du Chantier 6.
- Le format PDF passe par la primitive `RenderDocumentTemplateAction` que M39 expose comme moteur partagé (cf. [ADR-0051](../decisions/0051-stockage-chiffrement-repos.md)) — ré-utilisée par M14 pour la fiche individuelle et par M30 pour la facture.
- Le format Excel nécessite une bibliothèque adaptée (`openspout/openspout` ou équivalent) — décision d'installation dans `composer.json` au moment de l'engagement M14, pas du Chantier 6.
- Aucune transmission électronique (M5) n'est ouverte par cette décision. Si une dématérialisation est un jour exigée, ce sera un chantier distinct (M5 + M14), pas une extension de M39.

---

### D-070 — Les règles de transition de statut des chambres (M2) sont une constante du domaine, pas une configuration par tenant

**Statut** : Acté — arbitrage direct du porteur produit, 19 août 2026, dans le cadre de l'avancement M2 (M2-É4).

**Contexte** — La fiche M2 liste Q2 (« Faut-il des règles de transition entre statuts ? ») et propose « autoriser toutes les transitions, mais tracer et signaler les transitions inhabituelles ». La classification habituel/inhabituel est une **constante du domaine hôtelier** — la même pour tout établissement. Elle n'est ni une politique par tenant (qui justifierait une table), ni une donnée à configurer. Elle est **un fait métier** : passer d'occupée à vacant-clean sans passer par vacant-dirty est inhabituel quel que soit l'établissement.

Le porteur produit tranche explicitement contre la première proposition de table paramétrable : **« pas de statuts en dur dans le code »** concerne les **valeurs** des statuts (qui restent des enums PHP) ; la **classification** des transitions est une constante du domaine, pas une donnée configurable.

**Décision** — Les transitions de statut des chambres sont classées en `Habitual` / `Unusual` par une matrice typée dans `App\Domain\Room\Models\RoomStatusTransition` :
- `Habitual` : suit le cycle de vie normal (ménage ordonné, check-in/check-out par les états attendus, blocage commercial).
- `Unusual` : saut d'étape, contournement ou cas exceptionnel. **Autorisée** — un client qui part sans prévenir, une chambre débloquée hors-ligne par le technicien, un surclassement express. Tracée pour l'analyse BI post-mortem via une colonne `transition_kind` dans `room_status_history` et un log `warning`.

Pas de tier « forbidden » : on n'empêche jamais une transition. Le terrain gagne à ne pas être bloqué.

**Conséquences** —
- Migration `2026_08_20_000001_add_transition_kind_to_room_status_history.php` ajoute la colonne `transition_kind` (16 chars, nullable). Index `(establishment_id, transition_kind)` pour les requêtes BI.
- `ChangeRoomStatusAction` et `BlockRoomAction` classifient la transition via `RoomStatusTransition::classify()` et, si `Unusual`, loggent en `warning` AVANT l'INSERT dans `room_status_history`. La classification est synchrone — pas de file, pas d'attente.
- M2-É4 fermé. M2-É5 (distinction hors service / hors d'usage) reçoit une sémantique explicite via `Room::isTemporarilyUnavailable()` / `isPermanentlyUnavailable()`. M2-É6 (motif + date obligatoires) est vérifiable via `BlockReason::requiresReturnDate()` — déjà implémenté.
- M3-É1 (chambre sans catégorie) reçoit une sémantique explicite via `Room::isSellable()` / `isWithoutCategory()` / `assertSellable()`. L'exception `RoomNotSellableException` distingue le motif (statut vs catégorie) dans son message.

---

### D-071 — La libération tardive n'est facturée que sur la quantité saisie par l'opérateur

**Statut** : Acté — arbitrage direct du porteur produit, 20 août 2026, dans le cadre de l'avancement M9 (chantier de la nuitée).

**Contexte** — Le code postait automatiquement un supplément « late check-out » calculé depuis l'heure courante du serveur au clic (`now()->format('G')`), sans jamais lire le champ `actual_check_out_time` pourtant accepté par la requête. Conséquence : le montant facturé dépendait de l'heure de l'opération, pas du départ réel, et une charge non nulle postée juste avant la clôture du folio rendait celui-ci déséquilibré — la clôture échouait et l'ensemble était annulé par rollback.

Le porteur produit tranche explicitement : **le supplément n'existe QUE si l'opérateur saisit une quantité.** Aucune dérivation automatique — ni `now()`, ni `actual_check_out_time`. Sans quantité saisie, aucune charge n'est calculée ni créée, même si l'heure de départ enregistrée dépasse l'heure de libération.

**Décision** — Le check-out (`CheckInOutController::checkOut`) :
- lit `late_checkout_hours` (nouveau champ de `CheckOutRequest`, entier 0-48) ;
- si `late_checkout_hours` est absent ou nul, **aucun calcul, aucune charge** ;
- s'il est positif, résout la politique early/late active de l'établissement et poste une charge de folio `source_reference: 'late-checkout'` au tarif `late_checkout_fee_per_hour`, quantité = heures saisies, dans **sa propre transaction committée avant la clôture** ;
- la clé d'idempotence `late-checkout:{reservation_id}` garantit qu'un rappel de check-out ne reposte pas la charge ;
- si la charge déséquilibre le folio, la clôture refuse (409 `FOLIO_NOT_BALANCED`) et l'opérateur enregistre le paiement puis rappelle le check-out — le supplément suit le circuit d'encaissement normal.

La règle du **multiple de 25** pour le franc CFA ([D-032](journal-decisions.md#d-032--arrondi-monétaire-au-multiple-de-25-en-franc-cfa)) s'applique au total à payer ; la quantité d'heures reste un entier saisi par l'opérateur.

**Conséquences** —
- `CheckOutRequest` accepte `late_checkout_hours` (nullable, 0-48).
- Le front (`CheckOutSheet`) remplace l'aperçu auto-calculé depuis l'heure courante par un **champ de saisie opérateur** de la quantité d'heures supplémentaires.
- Le calcul auto depuis `now()` est supprimé ; `actual_check_out_time` reste un enregistrement d'information, jamais un déclencheur de facturation.
- `computeLateCheckoutFeeCents` reste disponible pour d'éventuels affichages d'information mais n'est plus le moteur du check-out.

---

## Décisions en attente d'arbitrage

Aucune à ce stade. Les questions ouvertes identifiées dans D-007, D-008 et D-009 seront posées lors des lots correspondants.

---

### D-072 — La RLS PostgreSQL est désactivée — l'isolation multi-tenant est portée par la couche applicative uniquement

**Statut** : Acté — chantier d'audit, 21 août 2026.

**Contexte** — L'ADR-0002 posait la RLS comme **deuxième barrière d'isolation** indépendante de la couche applicative. Le mécanisme utilisait le paramètre PostgreSQL `app.current_group_id` / `app.current_establishment_id` / `app.bypass_rls`, déclaré via `custom_variable_classes = 'app'`. Ce paramètre a été **retiré en PostgreSQL 15+** ; en PG 16 (cible du projet), `current_setting('app.*', true)` retourne systématiquement `''`. Résultat : toutes les policies RLS finissent par refuser les INSERT/UPDATE pour les seeders et les flux multi-périmètre (plateforme, support, consolidation), parce que la branche `current_setting('app.bypass_rls', true) = 'true'` ne matche jamais.

Trois postures étaient possibles :

1. Restaurer un mécanisme équivalent côté SQL — `SET ROLE` par requête, table de contexte applicative interrogée dans les policies, `ALTER ROLE … BYPASSRLS` conditionnel. Chacune a un coût (complexité opérationnelle, surface d'erreur, performance) qui ne se justifie pas tant que la couche applicative couvre le besoin.
2. Documenter la couche applicative comme **seule** ligne de défense, désactiver la RLS, et tracer la dette pour reprise ultérieure.
3. Bloquer la production tant que la RLS n'est pas restaurée.

**Décision** — Option 2 retenue. La migration `2026_08_23_000001_disable_rls_all_tables` désactive la RLS sur toutes les tables `public.*`. La garde applicative devient l'**unique** ligne de défense pour l'isolation multi-tenant :

- Périmètre plateforme → aucun accès aux données d'exploitation d'un établissement, sauf via un accès support encadré (cf. D-008 et ADR-0031 §6) et validé par les permissions `platform.support.*`.
- Périmètre groupe → accès consolidé à tous les établissements du groupe, validé par `EnsureGroupContext` à chaque requête.
- Périmètre établissement → accès strictement scopé, validé par `ScopeToCurrentEstablishment` + `PermissionChecker` à chaque action.

Le middleware et le service suivants sont la source de vérité :

- `hotel-erp-api/app/Http/Middleware/EnsurePlatformAdmin.php`
- `hotel-erp-api/app/Http/Middleware/EnsureGroupContext.php`
- `hotel-erp-api/app/Http/Middleware/ScopeToCurrentEstablishment.php`
- `hotel-erp-api/app/Domain/Identity/Services/PermissionChecker.php`

**Conséquences** —
- Migration `2026_08_23_000001_disable_rls_all_tables` désactive la RLS sur toutes les tables `public.*`. Sa méthode `down()` réactive la RLS sur les mêmes tables (à utiliser uniquement quand un mécanisme de substitution sera en place).
- Le code applicatif continue de poser `app.bypass_rls` / `app.current_group_id` / `app.current_establishment_id` via `set_config()` ou `SET LOCAL`. Ces appels sont aujourd'hui des no-ops sur PG 16, mais **ne doivent pas être supprimés** — ils seront réinvestis quand le mécanisme de substitution sera défini. Pour cette raison, aucun middleware ou action n'est purgé de ces appels.
- Le test d'isolation par périmètre est désormais la **seule** couverture de l'invariant I1/I2/I3 (`docs/02-architecture/multi-tenant.md`). À chaque ajout d'un endpoint ou d'une permission, un test Pest ou Vitest doit couvrir explicitement les cas d'isolation (cross-établissement, cross-groupe, cross-plateforme) — c'est le sujet du chantier T1/T3 du [plan portail Plateforme](docs/05-execution/audit-portal-access-frontend-2026-08-21.md).
- Le chantier de réintroduction d'un mécanisme RLS fonctionnel reste ouvert. ADR à écrire avant toute réactivation. Cible naturelle : `ALTER ROLE … SET … FROM CURRENT` ou table de contexte applicative consultée par les policies.

**Note** — Cette décision n'abolit pas l'invariant I1/I2/I3 ; elle en déplace la garde d'un mécanisme (RLS) vers un autre (code applicatif + tests). La règle métier « une donnée d'exploitation appartient à un et un seul établissement » reste vraie, et la couche applicative est désormais le seul filet.

---

### D-073 — Modèle du partenaire B2B (M12) : entité unique typée, fiche par établissement, commission portée par le contrat

**Statut** : Acté — arbitrage direct du porteur produit, 23 août 2026, à l'engagement du Chantier 14 (M12 n'existe pas encore dans le code).

**Contexte** — La fiche M12 posait trois questions ouvertes (§ Zones ouvertes, Q1 à Q3), chacune assortie d'une recommandation, aucune tranchée. Les trois conditionnent le schéma de base du module — une réponse a posteriori aurait signifié une migration destructive sur des données déjà réelles.

**Décision** —

1. **Q1 — Un seul objet `Partner`, typé, pas deux entités.** Agence de voyage, tour-opérateur et entreprise cliente sont trois valeurs d'un même champ `type` sur une seule table. Ce qui les distingue réellement — l'entreprise consomme des nuitées et paie à terme, l'agence revend et prélève une commission — est porté par le **contrat** (conditions, commission, compte débiteur), jamais par la structure des tables.
2. **Q2 — La commission est un attribut du contrat, pas une règle globale.** Les deux pratiques du marché (l'agence encaisse et reverse net de commission ; l'hôtel encaisse et facture la commission séparément) coexistent réellement. Le contrat porte un champ de mode de commission ; aucune des deux pratiques n'est privilégiée par défaut dans le code.
3. **Q3 — Un partenaire a une fiche par établissement, jamais une fiche partagée au niveau groupe.** Même modèle que la fiche client hébergé ([D-009](#d-009--guest-360--la-fiche-client-appartient-à-létablissement-le-groupe-tient-un-annuaire-de-correspondance)) : cohérence du modèle plutôt qu'une exception pour le B2B. Un contrat-cadre négocié au groupe (M12-6) reste un objet **distinct**, propre au groupe, qui désigne explicitement ses établissements d'application — il ne fait pas du partenaire lui-même un objet groupe. Un partenaire commun à plusieurs établissements du groupe aura, comme un client hébergé, une fiche par établissement et une correspondance au niveau groupe si le besoin apparaît (hors périmètre du Chantier 14 tant qu'aucun signal métier ne le demande).

**Conséquences** —
- `partners` porte `establishment_id` (obligatoire, `BelongsToTenant`), `type` (enum : `travel_agency` \| `tour_operator` \| `corporate`), jamais de `group_id`.
- `partner_contracts` porte les conditions négociées, la grille tarifaire, le mode de commission (`deducted` \| `invoiced`), la durée de validité et, pour un contrat-cadre groupe, la liste de ses établissements d'application (M12-6) — sans faire du partenaire un objet groupe.
- Le compte débiteur existant (M30/M12-11), aujourd'hui orphelin (M12-É1, X11), se rattache à `partners.id` par clé étrangère réelle.
- Si un besoin réel de partenaire multi-établissements apparaît, la même mécanique que l'annuaire de correspondance client (D-009, fermé au Chantier 7) sera reprise plutôt qu'inventée à nouveau — pas dans ce lot.

---

### D-074 — Référentiel comptable cible : système comptable OHADA, zone CEMAC — jamais le FEC français

**Statut** : Acté — précision directe du porteur produit, 23 août 2026, en réponse à la tension signalée dans le plan d'exécution (Chantier 10, note ⓑ) sur le format d'export produit par `AccountingController::exportFec()`.

**Contexte** — Le Chantier 10 a rendu l'export comptable de nouveau exécutable, mais son contenu reproduit tel quel le format FEC français (BOI-CF-I-30, SIREN factice codé en dur) — jamais arbitré comme la bonne cible, seulement hérité du code existant. La fiche [M32](../01-metier/modules/M32-comptabilite.md) posait la question (Q1 — quel référentiel comptable ?) sans réponse.

**Décision** — Le référentiel cible est le **système comptable OHADA** (Organisation pour l'Harmonisation en Afrique du Droit des Affaires), **zone CEMAC**. Jamais le FEC français. Le module comptable reste volontairement **minimal** : un export exploitable **plus tard** par un comptable réel, pas une tenue de livres complète dans le produit — cohérent avec [D-036](#d-036--la-comptabilité-alimente-un-logiciel-externe-elle-ne-tient-pas-les-livres) (« la comptabilité alimente un logiciel externe, elle ne tient pas les livres »).

**Conséquences** —
- Le format d'export réel (structure exacte du fichier, plan de comptes de référence) reste à établir avec un expert-comptable OHADA avant mise en production — cette décision fixe le **référentiel**, pas le format fichier lui-même (Q2 de la fiche M32 reste ouverte).
- Toute construction future de fonctionnalité comptable (clôture de période, provisions, immutabilité structurelle) se limite au strict nécessaire pour un export propre — pas un objectif de module comptable complet.
- Aucune convention française (SIREN, FEC BOI-CF-I-30, plan comptable général français) ne doit être reprise par défaut ailleurs dans le module.

---

### D-075 — M4-É11 refermé : convergence des deux moteurs de permission, sur demande explicite du porteur produit

**Statut** : Acté — le porteur produit a redemandé l'arbitrage le 23 août 2026 en formulant, sans le savoir, exactement la règle que M4-É11 violait.

**Contexte** — Le 20 août 2026, à la clôture du Chantier 19, le porteur produit avait explicitement choisi de **laisser ouvert** M4-É11 (deux mécanismes de résolution de permission divergents : `PermissionChecker` soustrait les retraits par override, `User::hasPermissionOnEstablishment()` — utilisée par `RoomPolicy`, `RoomCategoryPolicy`, `ConfigurationPolicy` et d'autres — non). Motif à l'époque : « un chantier de fond qui touche l'autorisation applicative, pas une garde de routage », à ne pas absorber dans un chantier d'urgence sécurité. Le 23 août, dans une demande distincte et non liée à ce sujet, le porteur produit a défini le modèle de rôles/permissions voulu : « aucune fonctionnalité ne doit être bloquée par le rôle, ils doivent avoir des restrictions par la permission. » C'est exactement, mot pour mot, ce que M4-É11 empêchait sur les modules concernés.

**Décision** — M4-É11 est fermé dans le Chantier 26 (RBAC cohérent aux trois portails), qui était le moment naturel pour le faire : un chantier dédié au sujet exact, pas une urgence sécurité annexe. `User::hasPermissionOnEstablishment()`/`permissionSlugsOnEstablishment()` délèguent désormais à `PermissionChecker`, seule source de vérité restante. Le bypass `is_platform_admin` qui contredisait [D-045](#d-045--léditeur-na-aucun-mécanisme-daccès-à-lexploitation-dun-établissement-encadré-ou-non--supersède-le-mécanisme-de-d-012) a été retiré au passage — il relevait de la même incohérence (l'éditeur obtenait un accès d'exploitation établissement par un chemin différent de celui explicitement fermé par D-045).

**Conséquences** —
- Retirer une permission par override (`ESTABLISHMENT_PERMISSION_OVERRIDE`) est désormais opposable sur **toute** surface d'autorisation, pas seulement les routes gardées par `RequirePermission`.
- Aucun test de policy n'existe encore dans le dépôt (`find tests -iname "*Policy*"` → 0 avant comme après ce lot) — dette non résorbée, cohérente avec la consigne de session en cours (fonctionnalités d'abord, tests dans un lot ultérieur). Vérification faite par exécution réelle.
- Ce précédent ne vaut pas permission générale de rouvrir toute décision « laissée ouverte » sans nouvel arbitrage explicite — ici, la reformulation du porteur produit constituait cet arbitrage.

---

### D-076 — Un rôle catalogue devient éditable par copie transparente, sauf le rôle admin de chaque portail — supersède partiellement D-046

**Statut** : Acté — arbitrage direct du porteur produit, 24 août 2026, en réaction directe à la fermeture de M4-É23 (Chantier 26).

**Contexte** — D-046 (17 août 2026) avait tranché que les rôles catalogue restent non modifiables, seule une copie personnalisée créée explicitement l'étant. Le Chantier 26 a fermé un défaut d'interface qui laissait croire qu'un rôle catalogue était éditable (case à cocher active) en désactivant la case — comportement conforme à D-046, mais le porteur produit a immédiatement redemandé l'arbitrage : il veut éditer un rôle catalogue directement (ajouter/retirer des permissions), sans geste de création à part, à l'exception du rôle qui détient déjà tout le catalogue (l'admin de chaque portail).

**Décision** — Un rôle catalogue peut désormais être édité directement à l'écran, **sauf** le rôle admin de chaque périmètre (`director`/`administrator` en établissement, `group_admin` en groupe, `super_admin` en plateforme, qui restent strictement protégés, comme avant). Techniquement, l'édition ne modifie **jamais** la ligne catalogue partagée : elle crée (à la première modification) une copie personnalisée propre au propriétaire courant (« fork »), y rebascule les rattachements actifs de ce propriétaire, puis applique la modification sur cette copie — voir [ADR-0059](../decisions/0059-fork-role-catalogue-a-la-premiere-edition.md) pour le design complet.

**Conséquences** —
- Le geste utilisateur reste celui qu'il attend : cliquer sur « Réceptionniste », cocher une permission, enregistrer — sans étape de création de rôle personnalisé au préalable.
- Le cloisonnement multi-tenant reste garanti : la ligne catalogue partagée n'est jamais modifiée, chaque copie est scopée à un seul établissement/groupe.
- Dette assumée : un rôle catalogue édité une fois par un tenant devient deux objets distincts en base (le catalogue inchangé + la copie) — le catalogue seul ne reflète plus fidèlement ce que fait ce rôle pour les tenants qui l'ont personnalisé, sans marqueur visuel encore construit pour le signaler à l'écran.

---

### D-077 — Tarification : prix plancher par catégorie et plage, yield en direct au devis

**Statut** : Acté — arbitrage direct du porteur produit, 24 août 2026, en réponse à l'audit end-to-end du module M8 (Chantier 28).

**Contexte** — L'audit du 24 août 2026 a établi que le module Tarification est bâti (grilles, taxes, promos, yield) mais que trois de ses mécaniques restent inertes en pratique : aucun prix plancher n'existe (M8-É3), les règles de rendement sont stockées mais jamais lues par le moteur de calcul (M8-É6), et l'écran `/pricing` est construit contre un contrat API imaginaire, sans rapport avec les champs réellement renvoyés par `RatePlanResource` (nouvel écart, voir fiche M8). Deux points restaient à trancher avant de coder : la granularité du prix plancher, et le mécanisme par lequel une règle de rendement doit produire un effet réel.

**Décision** —
1. **Prix plancher** : défini par **catégorie de chambre et par plage tarifaire** (recommandation déjà écrite en M8-Q1, confirmée telle quelle). Une plage non couverte par un plancher spécifique n'a pas de plancher — comportement identique à aujourd'hui (aucune contrainte), jusqu'à ce que l'établissement en pose un.
2. **Règles de rendement** : appliquées **en direct à chaque devis** (`CalculateRateAction`), jamais par un job nocturne qui matérialiserait un tarif journalier. Voir [ADR-0060](../decisions/0060-yield-rules-calcul-en-direct-au-devis.md) pour le design complet et l'analyse des deux options.

**Conséquences** —
- Le prix plancher devient une nouvelle table (`rate_floor_prices`), pas une colonne unique sur l'établissement — cohérent avec le refus documenté de coder en dur une règle qui varie par hôtel *et* par catégorie (AGENTS.md, interdit n°2).
- Une règle de rendement créée à l'écran produit un effet dès le devis suivant, sans latence d'un cycle de job — au prix d'un recalcul d'occupation à chaque appel, jugé négligeable aux volumes visés.
- Le plancher s'applique après toute réduction (yield et promotion), jamais avant — aucune combinaison de règles ne peut le contourner.

---

### D-078 — Tarification : statut, canal et pension adoptés ; fenêtre de réservation et canal de distribution abandonnés

**Statut** : Acté — arbitrage direct du porteur produit, 24 août 2026, en cours d'exécution de [D-077](#d-077--tarification--prix-plancher-par-catégorie-et-plage-yield-en-direct-au-devis)/Chantier 28.

**Contexte** — En creusant l'écart M8-É10 (l'écran `/pricing` construit contre un contrat de champs qui ne correspond à rien côté serveur), l'audit a trouvé qu'une migration du 16 juillet 2026 avait déjà tenté un rapprochement : elle ajoute à `rate_plans` sept colonnes (`description`, `is_public`, `is_sellable_on_ota`, `includes_breakfast`, `booking_window_days`, `channel_ids`, `status`) dans le but explicite, écrit dans son propre commentaire, d'aligner la table sur ce que le frontend attendait déjà. Aucune de ces colonnes n'a jamais été numérotée dans la fiche M8, ni raccordée côté modèle Eloquent, ressource API ou requêtes de validation — l'alignement a été abandonné à mi-chemin. Pire, le mécanisme de publication réellement écrit (`PublishRatePlanAction`) référence `is_published`/`published_at`, deux colonnes qui **n'ont, elles, jamais existé** — cette action échoue à tout coup.

Trois options ont été soumises : tout adopter (finir le raccordement des sept colonnes), tout retirer (repartir strictement des règles M8 déjà numérotées), ou un tri. Le porteur produit a demandé la solution la plus robuste et la plus flexible pour un produit couvrant de nombreux modules — interprété comme : n'adopter que ce qui a une vraie assise (une règle déjà écrite, ou un besoin métier clair) et retirer ce qui ajouterait de la surface non fondée.

**Décision** —
- **Adopté**, formalisé en [M8-20 à M8-22](../01-metier/modules/M08-tarification.md#cycle-de-vie-canal-et-pension-nouveau-24-août-2026) : le statut de cycle de vie (`status` : brouillon/actif/archivé) **remplace** le mécanisme `is_published`/`published_at` cassé — il existe déjà en base, est alimenté par le seeder, et un cycle à trois états est plus riche qu'un booléen. `is_public`/`is_sellable_on_ota` rejoignent M8-3 (différenciation par canal). `includes_breakfast` devient un vrai champ de pension.
- **Abandonné** : `booking_window_days` (redondant avec `min_advance_days`/`max_advance_days`, déjà posés par M8-4) et `channel_ids` (aucune entité Canal n'existe dans le dépôt tant que M10 — Distribution — n'est pas engagé ; le poser maintenant serait une fausse flexibilité, une colonne sans rien pour lui donner un sens).
- `rate_plan_policies` (table pivot concurrente des colonnes `cancellation_policy_id`/`guarantee_policy_id`, trouvée dans le même balayage) est retirée plutôt qu'adoptée : elle contredit M8-2, qui attend une politique d'annulation et une politique de garantie **au singulier** par tarif, pas plusieurs.

**Conséquences** —
- Le Chantier 28 (Lot 3) écrit une migration qui **retire** `booking_window_days`, `channel_ids` et la table `rate_plan_policies`, et **ajoute** `is_published`/`published_at` nulle part — le statut suffit, remplace intégralement l'usage prévu pour ces deux colonnes fantômes dans `PublishRatePlanAction`.
- `RatePlan::$fillable`/`$casts`, `RatePlanResource`, `CreateRatePlanRequest`/`UpdateRatePlanRequest`, `GetRatePlansAction` sont mis à jour pour exposer et filtrer réellement `status`/`is_public`/`is_sellable_on_ota`/`includes_breakfast`/`description`/`cancellation_policy_id`/`guarantee_policy_id`.
- Le principe qui a produit cet écart — poser des colonnes en base pour « coller » à un écran plutôt que documenter une règle puis la coder — reste un anti-patron explicitement proscrit (CLAUDE.md, « ne jamais mettre une règle métier dans un écran ») : cette décision corrige son résultat, pas la méthode qui l'a produit.

---

### D-079 — Paiement Mobile Money enregistré synchrone, sans état asynchrone — supersède M30-20 partiellement

**Statut** : Acté — arbitrage direct du porteur produit, 25 août 2026, dans le cadre de l'audit POS + Room Service + Minibar + Caisse.

**Contexte** — M30-20 prévoyait que « un encaissement en attente de confirmation — Mobile Money — n'est jamais compté comme encaissé. Le folio distingue explicitement les deux états ». Cette règle impliquait une machine d'état asynchrone sur `Payment` (statut `PENDING` puis `CAPTURED`), un endpoint webhook de confirmation, et au moins une colonne `provider_message` pour stocker la réponse du prestataire. La fiche M5-É1 confirmait l'absence de connecteur Mobile Money par alignement avec D-026 (« pose l'abstraction, n'engage aucun connecteur »), mais le port de l'asynchronisme avait été laissé ouvert.

À l'audit du 25 août, le porteur produit arbitre explicitement : pour le marché Cameroun, le paiement Mobile Money est **enregistré comme encaissé immédiatement** au choix du moyen par le caissier (Orange Money, MTN MoMo, Wave). La machine d'état asynchrone n'est pas construite. La méthode est indicative et sert au rapprochement interne (Z-report). Aucune colonne `provider_message`, aucun endpoint de confirmation, aucun statut `PENDING` — `Payment::status` reste à `captured` à l'insertion.

**Décision** —
- `Payment` ne reçoit pas de statut `PENDING`. La règle M30-20 est supersédée pour la portion asynchronisme.
- La table `payment_methods` (M6) reste l'unique source pour la liste des moyens disponibles — le caissier choisit dans la liste configurée par l'établissement, le paiement est inséré en `captured` à `now()`.
- Le `Z-report` distingue **encaissements cash confirmés** vs **encaissements électroniques** (par `method`), pas « en attente » vs « confirmé ». Le rapprochement comptable M32 distingue de même par méthode.
- Si un opérateur Orange/MTN/Wave est un jour engagé (D-026 lève l'interdiction), une seconde machine d'état pourra être ajoutée — ce n'est pas le cas aujourd'hui et ne sera pas construit en anticipation.

**Conséquences** —
- Le `SettlementService` (ADR-0062) n'embarque pas de notion `confirmPending()`. La signature est synchrone uniquement.
- Aucune migration n'ajoute `provider_message` ou `pending_since` à `payments`.
- Dette assumée : si demain un client veut un paiement Mobile Money **réellement** asynchrone (réception d'une notification push, acceptation différée), il faudra construire la machine d'état à ce moment-là — pas avant, et pas en anticipation.
- M30-20 reste valide pour sa portion « Mobile Money est le moyen dominant du marché cible » — la règle d'asynchronisme seule est supersédée.

---

### D-080 — Le câblage des éléments M6 (devise, taxes, paiements, seuils, arrondi) est obligatoire dans tout module exploitation F&B

**Statut** : Acté — arbitrage direct du porteur produit, 25 août 2026, dans le cadre de l'audit POS + Room Service + Minibar + Caisse + M6 + M8.

**Contexte** — L'audit du 25 août a relevé que les modules exploitation (M17 Minibar, M19 POS, M20 Room Service, M31 Caisse) **ignoraient largement** le catalogue M6 pourtant riche :
- Fallback `EUR` codé en dur dans `OpenPosSaleAction.php:88` et `CreateRoomServiceOrderAction.php:61` alors que le Cameroun est XAF (D-027 violé).
- Aucune consultation de `RoleThreshold` côté F&B (M19-12 remise/gratuité sans seuil, M31-3 écart de caisse sans seuil).
- Enum API MAJ (`CASH, CARD, BANK_TRANSFER, CHECK, CITY_LEDGER, VOUCHER, ONLINE_GATEWAY`) ≠ enum M6 snake_case (`cash, card, mobile_money, bank_transfer, check, voucher, corporate`) — `CITY_LEDGER`/`ONLINE_GATEWAY`/`mobile_money`/`corporate` désalignés.
- Aucune validation `payment_methods.is_active=true`.
- Snapshot de devise absent sur `pos_sale_lines`, `service_order_lines`, `minibar_consumption_lines`, `cash_sessions`, `folio_charges` — seul l'agrégat porte la devise.
- Snapshot de taxe non persisté sur `service_order_lines` ni `minibar_consumption_lines` — calcul fait puis perdu.
- Arrondi D-032 (multiple de 25 XAF) jamais appliqué sur les 5 modules exploitation — seul `Invoice::recomputeTotals()` (M30) le fait.

Le principe qui produit ces écarts est identifiable : « un module exploitation est autonome, il gère son propre argent ». C'est partiellement vrai sur **la logique métier** (POS n'est pas M8 Tarification), mais **totalement faux** sur **la donnée de référence** : la devise d'un établissement, ses taxes, ses moyens de paiement, ses seuils de validation, ses arrondis, **sont des paramètres M6 et y restent**. Un module exploitation qui les code en dur duplique de la donnée qui appartient à M6 — c'est exactement l'interdit n° 2 d'AGENTS.md (« Coder en dur une règle qui varie d'un hôtel à l'autre »).

**Décision** — Tout module exploitation F&B (M17, M19, M20, M31, et tout autre à venir) **doit consommer** les éléments M6 suivants, sans dupliquer la donnée :
- **Devise** : passage par `Currency::resolveFor($establishmentId, $code)`. Aucun fallback ISO codé en dur (`'XAF'`, `'EUR'`, etc.). Si l'établissement n'a pas de devise en base, on **remonte une erreur** plutôt que de retomber silencieusement sur une valeur par défaut.
- **Taxes** : passage par `TaxResolver::resolveFor()` au moment de la création de ligne, avec snapshot `tax_id` + `tax_rate` + `tax_amount` persistés sur la ligne (pas uniquement sur l'agrégat).
- **Méthodes de paiement** : passage par `PaymentMethodRule` qui lit `payment_methods.is_active=true` pour l'établissement. Aucune enum hardcodée dans les FormRequests.
- **Seuils** (`RoleThreshold`) : passage par `RequiresEstablishmentRole::authorizeWithRolesOrThreshold()` partout où une validation managériale est requise (remise POS, écart caisse, etc.). Seuil inexistant = pas de validation, jamais « pas de seuil = autorisé par défaut ».
- **Arrondi** (`Currency::roundTotal()`) : application systématique à la création de toute ligne, à la modification de total, au rendu de monnaie. La ligne d'arrondi explicite (D-032) est émise dans l'agrégat du Sale/Order/Consumption/CashSession.
- **Snapshot ligne** : la devise, le taux de taxe, le compte comptable (M32 — voir prochaine décision) sont **persistés sur la ligne au moment de la création**, pas déduits à chaque calcul.

**Conséquences** —
- ADR-0062 (Settlement Service unique) consomme déjà tous ces éléments via `SettlementService`.
- Migrations à venir :
  - Colonne `currency` sur `pos_sale_lines`, `service_order_lines`, `minibar_consumption_lines`, `cash_sessions`, `folio_charges` (backfill idempotent).
  - Colonnes `tax_id`, `tax_rate`, `tax_amount` sur `service_order_lines` et `minibar_consumption_lines`.
- Les `DefaultConfigurationSeeder` crée les seuils par défaut (3 lignes : remise > 10 % → `pos_lead`, COMP > 25 000 XAF → `pos_lead`, écart caisse > 5 000 XAF → `director`) — sans cette amorce, le module reste cohérent mais inopérant tant que l'opérateur ne pose pas ses propres seuils.
- Cette décision ne s'applique **pas** à M8 Tarification (les modules exploitation ne sont pas la tarification chambre — l'audit confirme l'indépendance correcte entre M19 et M8).

---

### D-081 — Les seuils de validation M6 (`RoleThreshold`) sont appliqués dès l'activation de l'établissement, par défaut

**Statut** : Acté — arbitrage direct du porteur produit, 25 août 2026, dans le cadre de D-080.

**Contexte** — D-080 a fixé que les seuils `RoleThreshold` (M19-12, M31-3) sont obligatoires dans les modules exploitation. L'audit a relevé que `DefaultConfigurationSeeder` ne crée **aucune ligne** `role_thresholds` à l'activation — la table est vide. Conséquence : tout passage par `RequiresEstablishmentRole::authorizeWithRolesOrThreshold()` retourne silencieusement « autorisé par défaut » (le code de fallback ligne 93 renvoie `$defaultRoleCodes` quand le seuil n'existe pas). Les seuils sont donc **inopérants** tant que l'opérateur ne les a pas saisis manuellement — ce qui, en pratique, n'arrive jamais (l'écran de configuration est riche mais aucun lien direct n'existe depuis les écrans POS/Caisse).

Deux options ont été soumises : seed par défaut activé (3 seuils standards) ou aucun seed (l'opérateur configure). Le porteur produit arbitre la première : un établissement frais doit avoir un comportement attendu dès l'activation, pas une passoire où toute remise et tout écart de caisse passent sans validation.

**Décision** — `DefaultConfigurationSeeder` crée systématiquement, à l'activation de chaque établissement :

| `role_code` | `permission` | `threshold_type` | `threshold_value` | `approval_required_above` |
|---|---|---|---|---|
| `SERVER` | `establishment.pos.apply_adjustment` | `percentage` | `10.00` | `pos_lead` |
| `SERVER` | `establishment.pos.apply_adjustment` (kind=COMP) | `amount` | `25000.00` XAF | `pos_lead` |
| `CASHIER` | `establishment.cashier.close_session` | `amount` | `5000.00` XAF | `director` |

Ces valeurs sont **paramétrables** par l'opérateur via l'écran `/configuration → Seuils`, mais présentes par défaut. Les seuils sont **modifiables** (la table est éditable), jamais **désactivables** — le code ne contient pas de branche « pas de seuil = autorisé ».

**Conséquences** —
- Toute remise/gratuité POS supérieure à 10 % du montant de la vente (ou supérieure à 25 000 XAF pour un COMP) **exige** un validateur portant le rôle `pos_lead`.
- Tout écart de clôture de caisse supérieur à 5 000 XAF **exige** un validateur portant le rôle `director`.
- Si l'établissement veut un seuil plus permissif ou plus strict, il édite la valeur via l'écran — sans désactiver la règle.

---

### D-082 — « Transfert » et « suspension » de séjour ne sont pas des politiques distinctes : ce sont des actions déjà gouvernées par `ModificationPolicy`

**Statut** : Acté — clarification directe du porteur produit, 25 août 2026, en continuation de M6-É1 (Chantier 30).

**Contexte** — La fiche M06 attendait depuis l'origine une politique « Transfert et suspension » (« conditions de transfert vers un autre établissement du groupe, durée maximale de suspension d'un séjour »). Construite le jour même (`TransferSuspensionPolicy`) sur le même patron que les trois autres politiques manquantes, elle restait ensuite délibérément non raccordée : aucune action de transfert *inter-établissement* n'existe dans le dépôt, et « suspension » n'avait aucun point d'accroche identifiable.

Le porteur produit a corrigé la lecture métier : le **transfert** ne traverse jamais deux établissements — c'est un changement de **chambre au sein du même établissement**, exactement ce que fait déjà `TransferRoomAction`, gouverné par `ModificationPolicy` depuis M9-É25 (Chantier 30, plus tôt le même jour). La **suspension** n'est pas un état de pause distinct — c'est un **départ anticipé décidé avant le check-out**, symétrique de la prolongation de séjour (`ExtendStayAction`) ou de la libération tardive (Early/Late policy), pas un concept séparé.

**Décision** — Aucune politique dédiée. Les deux notions restent des **actions**, gouvernées par la `ModificationPolicy` déjà en place :
- Le transfert de chambre : `TransferRoomAction` (inchangé, déjà fermé M9-É25).
- Le départ anticipé : nouvelle `ShortenStayAction` — même patron exact que `ExtendStayAction` (re-devis, `allow_date_change`/`min_hours_before_checkin`/`fee_on_modification`), en sens inverse, avec un plancher refusant de tomber à zéro nuitée ou dans le passé.

`TransferSuspensionPolicy` est retirée (modèle supprimé, migration de suppression de table `2026_08_25_140000_drop_transfer_suspension_policies`, entrée retirée de `PolicyController::POLICY_TYPES` et des registres front) — jamais seedée par défaut, aucune donnée réelle perdue. Conserver un type de politique sans consommateur possible aurait reproduit exactement le défaut déjà corrigé sur le moteur de workflow (M6-É13) : un réglage visible à l'écran sans effet réel.

**Conséquences** — Le catalogue de 13 politiques attendues par la fiche M06 (Specs V1 M6) compte désormais 12 politiques réellement construites une fois « Transfert et suspension » retirée du registre technique ; la fiche documente ce point comme une clarification de lecture, pas une régression du périmètre métier d'origine (le besoin — encadrer un changement de chambre et un départ anticipé — reste couvert, par `ModificationPolicy`).
- Migration éventuelle : aucune (les seuils sont insérés par le seeder, idempotent — `withoutTenancy()` + `updateOrCreate` sur la clé `(establishment_id, role_code, permission)`).
- Dette assumée : les seuils sont en `XAF` codés en dur dans le seeder. Un établissement en `EUR` verra ses seuils en XAF — à corriger dans une série ultérieure où la devise du seuil sera déduite de `establishments.currency` à l'insertion.

### D-083 — Le calcul de la nuitée utilise les horaires configurés sur l'établissement

**Statut** : Acté — arbitrage direct du porteur produit, 25 août 2026, dans le cadre de l'audit configuration / tarification / mise en service.

**Contexte** — L'audit du 25 août 2026 a relevé qu'aucune fiche module (M1, M6, M9, M14) ne documentait la règle de calcul de la nuitée, alors qu'elle conditionne le prix d'un séjour, la facturation, la qualification d'un no-show, et six actions de réservation. La formule vivait seulement dans le docblock de `App\Domain\Establishment\Support\NightCalculator::count`, sans entrée au journal ni renvoi depuis une règle numérotée. Une politique `EarlyLatePolicy` porte en doublon les mêmes heures (`standard_checkin_time` / `standard_checkout_time`) avec une finalité différente, sans aucune articulation documentée.

**Décision** — La formule de la nuitée est figée :
- **Source de vérité** : `establishments.check_in_time` / `check_out_time` (colonnes migration `2026_07_12_000004_create_establishments_table.php`, défauts non-nuls `15:00` / `11:00`).
- **Règle** : `nights = max(1, ceil(durée_en_heures(arrivée → départ) / 24))`. Une nuitée court de l'heure d'arrivée du jour N à l'heure de départ du jour N+1. Un séjour de 23h59 compte pour 1 nuit ; un séjour de 24h01 compte pour 2 nuits.
- **Isolement** : la règle est **pure** dans `NightCalculator::count()` (aucune dépendance base / interface / réseau) ; la résolution de la configuration est isolée dans `NightHoursResolver::resolve(establishmentId)`. Règle testable sans interface (règle de travail n° 6).
- **Consommateurs** : `CreateReservationAction`, `QuoteReservationAction`, `UpsertReservationAction`, `ExtendStayAction`, `ShortenStayAction`, `CalculateRateAction`, et la commande planifiée `RequalifyOverdueNoShowsCommand`.
- **Articulation avec `EarlyLatePolicy`** (zone tranchée M6-Qx, fiche [M06 § Zones ouvertes](M06-configuration.md#zones-ouvertes)) : `Establishment.check_in_time` = **horaire réel pratiqué** ; `EarlyLatePolicy.standard_checkin_time` = **horaire de référence contractuelle** pour la facturation des suppléments. Les deux sont **distincts** (un hôtel peut ouvrir à 14h mais facturer un early check-in à partir de 12h). Pas de synchronisation automatique — l'opérateur maintient les deux s'il souhaite qu'ils restent alignés.
- **Contraintes** : aucune contrainte d'inégalité sur les deux colonnes. Un opérateur peut configurer `check_in_time == check_out_time` (hôtel de jour, auberge de nuit) — `NightCalculator` retourne au minimum 1 nuit quoi qu'il arrive (P9 — la personnalisation est de la donnée).

**Conséquences**
- Règle **M1-25** ajoutée à [M01-etablissements.md](../01-metier/modules/M01-etablissements.md#identité-et-réglementation), complétant M1-18. Règle **M1-26** ajoute l'articulation avec la politique Early/Late.
- Zone tranchée **M6-Qx** ajoutée à [M06-configuration.md](../01-metier/modules/M06-configuration.md#zones-ouvertes) explicitant les deux notions distinctes.
- Processus **P1 niveau Établissement** (étape 3) complété : les horaires de nuitées sont une donnée de l'identité de l'établissement (au même titre que devise / timezone), pas un pré-requis distinct de la checklist.
- Dette assumée : `EarlyLatePolicy::computeEarlyCheckinFeeCents` / `computeLateCheckoutFeeCents` existent sur le modèle mais **ne sont appelées par aucune action** au moment de l'audit — à câbler dans un futur chantier M14/M9.

**Dette d'interface** (signalée, hors D-083) : l'écran `/establishments/[id]/setup` (dashboard P1) n'expose pas de raccourci direct vers la modification des horaires. L'opérateur passe par `/establishments` (portail groupe) — l'ergonomie est correcte mais non visible depuis le setup. À améliorer si le porteur produit le juge utile.

### D-084 — Le rôle le plus haut d'un scope a TOUTES les permissions du scope, sans exception

**Statut** : Acté — arbitrage direct du porteur produit, 26 août 2026, dans le cadre du réarrangement des seeders (cf. [setup-and-seeds.md](../01-metier/setup-and-seeds.md)).

**Contexte** — Vérification du 26 août 2026 des 3 rôles les plus hauts (le rôle à `priority=100` dans chaque scope) :

| Rôle | Scope | Permissions attendues | Permissions effectives (avant) | Manquantes |
|---|---|---|---|---|
| `super_admin` | platform | 30 | 87 (30 + 33 group + 24 est read) | 0 ✅ |
| `group_admin` | group | 33 | 33 | 0 ✅ |
| **`director`** | establishment | 112 | **110** | **2 ❌** |

Le rôle `director` (le plus haut niveau établissement) **n'avait pas** `ESTABLISHMENT_ROLE_DELETE` ni `ESTABLISHMENT_PERMISSION_OVERRIDE` — deux permissions qui restaient à `ADMINISTRATOR` (priority 90). C'était **incohérent avec le code lui-même** : la note du seeder ligne 810 disait *« `ESTABLISHMENT_ROLE_DELETE` (réservé au directeur) »* — l'exception contredisait l'intention documentée.

**Décision** — Le rôle **le plus haut** d'un scope a **toutes** les permissions de son scope, **sans exception** :
- `super_admin` (platform) : toutes les permissions plateforme ✅
- `group_admin` (group) : toutes les permissions groupe ✅
- `director` (establishment) : **toutes** les 112 permissions établissement, sans exclusion

**Conséquences**
- `defaultEstablishmentPermissionsFor(EstablishmentRole::DIRECTOR)` ne contient plus d'exclusion : il appelle la nouvelle méthode `allEstablishmentPermissions()` qui retourne le filtre `scope === ESTABLISHMENT` sans exclusion.
- `ADMINISTRATOR` (priority 90) **conserve** son lot de permissions spécifiques (28 permissions, dont `role.delete` et `permission.override`) — c'est un rôle de configuration locale, **pas** un rôle de direction générale. La règle ne supprime rien à `ADMINISTRATOR`, elle élargit `DIRECTOR`.
- Conséquence pour les 3 users canoniques : `owner@hotel-erp.local` (rôle `director` sur Sunrise Étoile) passe de **143 permissions effectives** à **145 permissions effectives** (les 2 permissions qui manquaient).
- Migration éventuelle : aucune — `role_permissions` est synchronisée par `RoleAndPermissionCatalogSeeder::syncRolePermissions()` à chaque exécution.

**Vérification** — après `migrate:fresh --seed`, les 3 rôles les plus hauts ont **0 permission manquante** dans leur scope.

### D-085 — Page de choix multi-portails `/post-login` quand l'utilisateur a accès à plusieurs portails

**Statut** : Acté — arbitrage direct du porteur produit, 26 août 2026.

**Contexte** — Comportement initial de `resolvePostLoginPath()` ([`apps/app/src/features/auth/login-page.tsx`](../../hotel-erp-web/apps/app/src/features/auth/login-page.tsx)) : un user qui a **un** `group_id` ET **au moins un** établissement était silencieusement redirigé vers `/dashboard` (établissement). Comportement par défaut « l'établissement gagne » documenté depuis le 9 août 2026 (session parcours-portails) — un owner (`group_admin + director`) atterrissait toujours sur le portail exploitation, pas sur le portail groupe.

**Décision** — Quand un user a accès à **plusieurs portails** (plateforme + groupe + établissement), on lui présente une **page de choix** `/post-login` ([`post-login-page.tsx`](../../hotel-erp-web/apps/app/src/features/auth/post-login-page.tsx)) qui liste les portails disponibles sous forme de cartes cliquables. Le user choisit explicitement où aller.

**Règle de routage post-login** (telle que mise à jour dans `login-page.tsx`) :
- **>1 portail** (plateforme + groupe + établissement, ou groupe + établissement, etc.) → `/post-login` (page de choix)
- **`is_platform_admin`** (un seul portail) → `/platform/dashboard`
- **`group_id`** (un seul portail) → `/group/dashboard`
- **établissement** (un seul portail) → `/dashboard`

**Conséquences**
- Pour `owner@hotel-erp.local` (2 portails : `group_admin + director`), le user voit maintenant une page de choix claire entre « Espace Groupe » et « Hôtel Sunrise Étoile ».
- Pour `admin@hotel-erp.local` (1 portail : `super_admin`), redirection directe vers `/platform/dashboard` — pas de friction.
- Pour `reception@hotel-erp.local` (1 portail : `head_receptionist`), redirection directe vers `/dashboard` — pas de friction.
- La page `/post-login` est un filet de sécurité : si un user n'a **qu'un seul** portail, la page se rend brièvement et redirige immédiatement (effet `useEffect`).
- Filet supplémentaire : si la session est absente, redirection vers `/login`.

**Vérification API** (curl réel sur le conteneur) :
```
POST /api/v1/auth/login (owner@hotel-erp.local) → 200
GET /api/v1/auth/me
  group_id: 01a03d37-406b-705f-955e-1bf23998329b   (portail groupe dispo)
  is_platform_admin: false                            (pas de portail plateforme)
  establishments count: 1                              (portail établissement dispo)
  roles: ['group_admin', 'director']
→ resolvePostLoginPath() retourne /post-login    ✅
```

**Dette d'interface** (signalée, hors D-085) : la page de choix ne mémorise pas le dernier portail utilisé. Si le user choisit toujours le même portail à chaque connexion, il doit re-sélectionner. Une préférence utilisateur pourrait être ajoutée dans une itération ultérieure.

### D-086 — Chantier de consolidation session, robustesse et UX

**Statut** : Acté — engagement direct du porteur produit, 26 août 2026, sur la base de l'audit [`docs/01-metier/audit-session-2026-08-26.md`](../01-metier/audit-session-2026-08-26.md).

**Contexte** — L'audit du 26 août 2026 a relevé 3 écarts CRITIQUES et 6 écarts HAUTS dans la gestion de session, les middlewares d'autorisation, et l'UX post-login. Ces écarts ne sont pas des bugs isolés mais des **constructions inachevées** : middlewares déclarés et jamais câblés (`EnsureTerminalActive`, `EnsureSubscriptionActive`, `SetRequestContext`, `CheckRole`), événements émis sans listeners (`UserLoggedIn`, `UserLoggedOut`), tokens sans TTL, prune command annoncée et absente, route opérationnelle sans `require.permission`, front sans auto-refresh / sans handler 401 / sans sync multi-onglet.

**Décision** — Engager un **chantier de consolidation** structuré en 3 lots dépendants, dans l'ordre de criticité décroissante.

**Lot 1 — Fondations sécurité (1 jour)** :
- G.1.1 — Sanctum TTL : middleware qui vérifie `expires_at` à chaque requête authentifiée, prune command + schedule.
- G.2.1 — Câbler `SetRequestContext` dans le pipeline global (1 ligne dans `bootstrap/app.php`).
- G.2.2 — Listeners `UserLoggedIn` et `UserLoggedOut` (audit log + new-device notification).

**Lot 2 — Middlewares branchés (1-2 jours)** :
- G.1.2 — Câbler `EnsureTerminalActive` sur les routes PowerSync (`/establishment/sync/*`).
- G.1.3 — Câbler `EnsureSubscriptionActive` ou réécrire `EnsureEstablishmentActive` pour distinguer `suspended` (423 read-only) vs `cancelled` (402 no-access).

**Lot 3 — Front défensif + RBAC complet (4-6 jours)** :
- G.1.4 — Front : auto-refresh + 401 interceptor + idle timeout + multi-tab sync (BroadcastChannel).
- G.1.5 — Câbler `require.permission` sur ~50 routes opérationnelles établissement.
- G.3 — UX post-login durcie (click feedback, `portals.length === 0` handler, harmonisation visuelle login ↔ post-login).

**Indépendance** — Les 3 lots sont indépendants entre eux (chacun peut être engagé sans attendre les autres). Au sein d'un lot, les sous-tâches sont dépendantes. La règle de conduite 1 du plan est respectée : on engage le lot 1, on le prouve, puis on passe au lot 2. Pas d'engagement simultané.

**Conséquences**
- Création du Chantier 31 dans [`docs/05-execution/plan.md`](../05-execution/plan.md).
- Chaque sous-tâche (G.1.1, G.2.1, etc.) doit faire l'objet d'une preuve (test Pest + exécution réelle) avant de marquer ✅.
- Les middlewares déclarés et non câblés doivent être soit câblés (G.1.2, G.1.3) soit supprimés (G.2.1, `CheckRole`).
- Migration des tokens Sanctum en base : `expires_at` ajouté à `personal_access_tokens` (ou stocké sur `user_sessions`).

**Hors scope de ce chantier** (chantiers futurs) :
- Refonte de la mémorisation du dernier portail (D-085 dette interface)
- Harmonisation visuelle login ↔ post-login (G.3.3) — choix design à arbitrer

### D-088 — Modal de confirmation de déconnexion sur `/post-login`

**Statut** : Acté — porteur produit, 26 août 2026 (en parallèle de D-086/D-087).

**Contexte** — Sur `/post-login` (introduit par D-085), le bouton **Déconnexion** déclenchait immédiatement `signOut()`. Un clic accidentel (souris qui dérape, touche tactile mal placée sur mobile) déconnectait l'utilisateur sans confirmation. Pour un écran qui n'a pas de valeur ajoutée de re-navigation — l'utilisateur n'a encore rien fait dans l'app — c'est une friction réparable.

**Décision** — Insertion d'un **modal de confirmation** entre le clic et le sign-out, via la primitive `ConfirmDialog` déjà présente dans la codebase.

**Comportement** :
- Click sur « Déconnexion » → ouverture de `ConfirmDialog`
- Titre : *« Se déconnecter ? »*
- Description : *« Vous serez redirigé vers la page de connexion. Vos éventuelles actions en cours (saisie, édition) ne seront pas enregistrées. »*
- Bouton confirmer (rouge/destructive) : *« Oui, me déconnecter »* → `signOut() + router.replace('/login')`
- Bouton annuler (neutre) : *« Rester connecté »* → ferme le modal
- Pendant le sign-out : `loading={signingOut}` sur le bouton confirmer (évite double-click)
- `Escape` key / clic backdrop → ferme le modal (comportement natif `ConfirmDialog`)

**Implémentation**
- `apps/app/src/features/auth/post-login-page.tsx` : nouveau state `confirmSignOutOpen`, refactor du `handleSignOut` (ouvre la modal) + nouvelle fonction `confirmSignOut` (exécute la déconnexion)
- Primitive `ConfirmDialog` déjà disponible (`apps/app/src/presentation/primitives/confirm-dialog.tsx`)
- TypeScript : 0 erreur

**Note pour les shells établissement et groupe** : la déconnexion depuis `/dashboard` ou `/group/dashboard` n'a pas ce modal — le user a déjà fait des actions, l'éviction est plus coûteuse. À étendre si le porteur produit le demande.

### D-089 — Bouton « Vue groupe » dédié dans le topbar du backoffice

**Statut** : Acté — porteur produit, 26 août 2026 (en parallèle de D-086/D-087/D-088).

**Contexte** — Le retour établissement → groupe n'était possible que par un lien en **pied de dropdown** du sélecteur d'établissement (clic sur le nom de l'hôtel en haut à gauche, puis scroll en bas de la liste). **Peu découvrable**, surtout sur mobile. Audit du 26/08 (§E.2) avait flaggé le point.

**Décision** — Création d'un **bouton dédié** `GroupShortcut` dans le topbar du backoffice, à côté de l'`EstablishmentSwitcher`, visible en permanence.

**Comportement**
- Affiché **uniquement** si `session.user.group_id` est non-null (sinon le user n'a pas de groupe vers lequel revenir)
- Mène directement à `/group/dashboard`
- Style : bouton « outlined » (border ink-200, bg-canvas), hover gold-500/bg-gold-50
- Texte « Vue groupe » visible `sm:inline` — sur mobile, seule l'icône `Layers` reste (gain de place)
- `aria-label` et `title` : « Vue groupe (tous les hôtels) » pour l'accessibilité
- `prefetch={false}` : pas de préchargement agressif (le user clique rarement)

**Implémentation**
- `apps/app/src/presentation/layouts/group-shortcut.tsx` : **Nouveau composant** (45 lignes, 1 fichier, dépendance unique à `useSessionContext`)
- `apps/app/src/presentation/layouts/backoffice-layout.tsx` : `beforeActions={<><EstablishmentSwitcher /><GroupShortcut /></>}` (le `beforeActions` accepte déjà un `ReactNode`, fragment OK)
- Bundle : 3 chunks Next.js référencent "Vue groupe" (vérifié en dev)
- TypeScript : 0 erreur

**Reste asymétrie — le `group-shell` n'a pas de bouton retour établissement**. C'est intentionnel (un rôle groupe n'agit pas sur l'exploitation d'un hôtel, cf. note D-088). Le chemin reste : depuis `/group/dashboard`, **menu latéral** → `Établissements` (déjà existant) → liste avec bouton « Voir exploitation » par hôtel (à ajouter au Lot 4, `establishment-detail-page.tsx`).

### D-090 — Suppression du doublon « Vue groupe » dans le dropdown `EstablishmentSwitcher`

**Statut** : Acté — 26 août 2026, suite de D-089.

**Contexte** — Après l'ajout du bouton dédié `GroupShortcut` dans le topbar (D-089), le lien « Vue groupe (tous les hôtels) » en **pied de dropdown** du sélecteur d'établissement est devenu **doublon**. Le garder créait deux chemins pour la même action — incohérent et source de confusion.

**Décision** — Suppression du lien dans `establishment-switcher.tsx`. Le bouton topbar (D-089) reste l'unique point d'entrée vers `/group/dashboard`. Le pied de dropdown ne conserve que « Gérer les établissements » (`/establishments`), utile uniquement aux administrateurs d'établissement.

**Implémentation** : `apps/app/src/presentation/layouts/establishment-switcher.tsx` lignes 174-183 supprimées, import `Layers` retiré du bundle (vérifié).

### D-091 — Suppression des middlewares `EnsureSubscriptionActive` et `CheckRole` (code mort)

**Statut** : Acté — 26 août 2026, dans le cadre de la consolidation session (D-086).

**Contexte** — L'audit du 26/08 (§C.2) avait identifié 2 middlewares **déclarés mais jamais câblés** sur aucune route. Le code mort qui ment :
- `EnsureSubscriptionActive` (alias `subscription.active`) : la grâce lecture pour `suspended` est désormais gérée par `EnsureEstablishmentActive` réécrit le 26/08 — l'alias ne sert plus.
- `CheckRole` (alias `role`) : en plus d'être mort, il était buggé (lisait `userRoles` sans filtre périmètre, cf. audit §C.2 finding #5). Une réactivation future devra le réécrire proprement.

**Décision** — Suppression des 2 classes + 2 alias du `bootstrap/app.php`. Si un besoin émerge, recréer **proprement** (tester + câbler + documenter).

**Implémentation**
- `app/Http/Middleware/EnsureSubscriptionActive.php` : **supprimé**
- `app/Http/Middleware/CheckRole.php` : **supprimé**
- `bootstrap/app.php` : 2 lignes d'alias retirées, import `CheckRole` retiré
- Bundle final : 8 middlewares restants (contre 10) — chacun câblé sur au moins une route

### D-092 — Robustesse de l'amorce : `migrate:fresh --seed` produit un état complet

**Statut** : Acté — 26 août 2026, dans le cadre de la consolidation session (D-086).

**Contexte** — Avant D-086, `migrate:fresh --seed` ne seeder pas la configuration M6 (`ConfigurationSeeder`) ni les workflows Achats (`DefaultWorkflowSeeder`) ni les seuils de validation (`RoleThresholdsSeeder`). Conséquence : un établissement créé par le seeder `DemoDataSeeder` n'avait ni devise, ni taxes, ni politiques, ni workflows — il fallait lancer manuellement les 3 commandes de backfill après chaque `migrate:fresh`. Défaut d'amorçage documenté dans l'audit (M6-É20).

**Décision** — `DatabaseSeeder::seedDemo()` appelle explicitement les 3 seeders en plus de `DemoDataSeeder`, dans le bon ordre. Après `migrate:fresh --seed`, l'état est directement utilisable pour piloter les 3 portails sur 8 établissements, sans backfill manuel.

**Implémentation** : `database/seeders/DatabaseSeeder.php` — `ConfigurationSeeder`, `WorkflowsSeeder`, `RoleThresholdsSeeder` appelés entre `DemoDataSeeder` et `DefaultWarehouseSeeder`. Validation par fresh+seed : 8 établissements × {1 devise, 2 taxes, 1 saison, 6 politiques, 3 workflows, 3 seuils} = **48 lignes** en base après une seule commande.

### D-093 — Bouton « Voir exploitation » sur `/group/establishments/[id]`

**Statut** : Acté — 26 août 2026, dans le cadre de la consolidation session (D-086).

**Contexte** — L'asymétrie groupe → établissement (audit 26/08 §E.2) : depuis `/group/dashboard`, l'utilisateur ne peut revenir à un établissement que par un chemin manuel (URL `/dashboard`). D-089 a ajouté un bouton topbar `GroupShortcut` (établissement → groupe) ; il manquait le symétrique (groupe → établissement).

**Décision** — Bouton **« Voir exploitation »** sur la page de détail d'un établissement du groupe, **affiché conditionnellement** : uniquement si l'user connecté a un rôle exploitation (`director`, `head_receptionist`, …) sur cet établissement. Le bouton :
- Bascule le `X-Establishment-Id` actif (via `setActiveEstablishment`) — l'API lit le header et filtre les données.
- Navigue vers `/dashboard` — l'utilisateur arrive dans le portail exploitation de l'établissement sélectionné.
- Est rendu en **primary** (gold) pour le distinguer des actions secondaires (`Edit`/`Delete`).

**Implémentation**
- `apps/app/app/group/establishments/[id]/establishment-detail-page.tsx` : nouveau state dérivé `canViewOperations` (vérifie `session.user.establishments`), nouveau prop `onViewOperations` passé au `Hero` qui rend le bouton.
- TypeScript : 0 erreur
- Bundle dev : 2 chunks Next.js référencent "Voir exploitation"

**Asymétrie réduite** : les 2 portails ont maintenant chacun un bouton dédié, visible en permanence, dans le topbar (groupe) ou la fiche détail (établissement). Le seul chemin qui reste manuel est le retour depuis un établissement multi-tenants via le sélecteur d'établissement — qui est par design une action rare.

### D-094 — Front défensif (auto-refresh + 401 + idle + multi-tab)

**Statut** : Acté — 26 août 2026, en parallèle de D-086/D-087/D-088/D-089.

**Contexte** — L'audit du 26/08 (cf. `audit-session-2026-08-26.md` §F.2 — point critique D2.1/D2.2) avait identifié 4 trous défensifs sur le front, qui laissaient un token 24h mourir silencieusement et un utilisateur piégé sur un écran cassé. Avant cette décision, `shouldRefresh()` existait mais n'était jamais câblé ; `setOnUnauthorized` existait mais n'était jamais appelé ; aucun idle timeout ; aucun multi-tab sync.

**Décision** — 4 sous-tâches livrées simultanément :

1. **G.1.4.1 — Auto-refresh programmé** : un `useEffect` dans `SessionProvider` programme un `setTimeout` à `session.expiresAt - SESSION_REFRESH_MARGIN_MS` qui appelle `refresh()`. Si le token est déjà expiré ou sur le point de l'être, refresh immédiat. Le timer est annulé si la session change (cleanup).
2. **G.1.4.2 — 401 interceptor câblé** : `createApiClient()` accepte désormais un `onUnauthorized` optionnel (cf. `packages/auth/src/api-client-factory.ts`). Le `SessionProvider` expose un `apiClient` mémoïsé dans le context, câblé avec un handler qui tente un refresh et propage le nouveau token (ou `null` si KO) au `HttpClient` qui rejoue la requête originale. Les anciens sites `createApiClient({ session })` continuent de fonctionner pour leurs usages locaux ; le hook 401 est partagé via le context pour les consumers qui en ont besoin.
3. **G.1.4.3 — Idle timeout 15 min** : un hook `useIdleTimeout` (`apps/app/src/hooks/use-idle-timeout.ts`) écoute `mousemove`/`mousedown`/`keydown`/`scroll`/`touchstart` (passif). Si 15 min passent sans activité, `signOut()` est appelé. Le timer est réinitialisé sur chaque activité. Couvre le marché cible (postes partagés, coupures réseau/électricité).
4. **G.1.4.4 — Multi-tab sync via BroadcastChannel** : un hook `useSessionSync` (`apps/app/src/hooks/use-session-sync.ts`) écoute un `BroadcastChannel` (avec fallback `storage` event pour Safari < 15.4). Quand l'onglet 1 fait `signOut`, `emitLogout()` envoie un message ; l'onglet 2 invalide immédiatement son state local sans attendre la prochaine requête API. Sans ça, l'onglet 2 affichait une UI authentifiée fantôme jusqu'à expiration du token ou erreur 401.

**Implémentation**
- `apps/app/src/application/session/session-provider.tsx` : `useEffect` auto-refresh + `refreshRef` + `signOutRef` (pour éviter les closures stale) + `useMemo` du `contextValue` qui expose `apiClient`
- `apps/app/src/hooks/use-idle-timeout.ts` : **nouveau** (75 lignes)
- `apps/app/src/hooks/use-session-sync.ts` : **nouveau** (110 lignes) avec fallback `storage`
- `packages/auth/src/api-client-factory.ts` : nouvelle option `onUnauthorized` propagée au client
- TypeScript : 0 erreur sur les 4 fichiers
- Bundle : `BroadcastChannel`, `SESSION_REFRESH_MARGIN_MS`, `IDLE_TIMEOUT`, `hotel-erp:session-sync:v1` tous présents dans les chunks compilés

**Loisirs / dette** : (a) les anciens sites `createApiClient({ session })` (4 dans `session-provider.tsx` lui-même + `brand-provider.tsx` + `offline-provider.tsx`) ne bénéficient pas du hook 401. Migration progressive possible. (b) Le 401 interceptor ne s'active **que** sur le client `apiClient` exposé par le context — les requêtes issues d'un `createApiClient({ session })` local conservent le comportement par défaut (échec bruyant). (c) L'idle timeout est en dur (15 min) — à paramétrer dans les settings par établissement (M6) dans un lot ultérieur.

### D-095 — Harmonisation visuelle `/login` ↔ `/post-login` (G.3.3)

**Statut** : Acté — 26 août 2026.

**Contexte** — L'audit du 26/08 (cf. `audit-session-2026-08-26.md` §E.2 G.3.3) avait identifié une **incohérence visuelle** entre les deux premières pages post-login : `/login` est en **split-layout premium** (gauche = dark brand hero avec gold accent, droite = form light), tandis que `/post-login` est en **centered single-column** (topbar gris très clair, contenu centré). Deux pages consécutives, deux grammaires visuelles différentes, perte d'ancrage de marque.

**Décision** — Harmonisation **minimale** : garder la structure `centered` de `/post-login` (logique : page de choix, pas de form), mais basculer la **topbar en dark** (`bg-ink-950` + texte `ivory-50` + accent `gold-500`/`gold-300`) pour aligner avec le brand hero de `/login`. Le footer garde le ton `text-ink-500` (lecture sur fond clair) et le lien de retour passe en `text-gold-700` (cohérence palette).

**Implémentation** : `apps/app/src/features/auth/post-login-page.tsx` :
- `header` : `border-ink-100 bg-ink-50/50` → `border-ink-800 bg-ink-950`
- Brand block : `bg-ink-950 text-gold-500` → `bg-gold-500 text-ink-950` (inversion — la pastille prend le gold en fond pour mieux ressortir sur dark)
- MYHOTEL237 label : `text-ink-900` → `text-ivory-50`
- Sous-label : `text-ink-500` → `text-gold-300`
- User name/email : `text-ink-900`/`text-ink-500` → `text-ivory-50`/`text-ivory-300`
- Bouton Déconnexion : classes `text-ivory-200 hover:bg-ink-900 hover:text-ivory-50`
- Footer : `text-ink-400` → `text-ink-500` ; lien retour → `text-gold-700 hover:text-gold-800`

**Hors scope** : split-layout complet (refactor de l'agencement de la page). Choix design à arbitrer dans un lot ultérieur. L'harmonisation **minimale** livrée ici couvre ~80% du gap visuel (le "ton" est cohérent) sans risque UX (la page reste centrée et lisible).

### D-097 — Chantier simplification Configuration & Tarification

**Statut** : Acté — porteur produit, 26 août 2026.

**Contexte** — L'utilisateur final (admin d'établissement) ouvrant `/configuration` → onglet Politiques voyait un formulaire générique avec **un textarea JSON** où il devait taper manuellement des paires clé/valeur (`"free_cancellation_hours": 48, "penalty_type": "percent"`...). 13 types de politiques étaient listés mais **4 d'entre eux** (`pets`, `age`, `damage-deposit`, `language`) :
- soit n'avaient aucun Action backend qui les consommait (no-op côté code),
- soit faisaient doublon conceptuel avec une autre politique (ex. `damage-deposit` vs `guarantee`).

Par ailleurs, la devise par défaut côté front était bien XAF (cf. `DEFAULT_CURRENCY_CODE` dans `countries.ts:51`) — confirmé, pas de changement nécessaire.

**Décision** — Refonte complète du `PolicySheet` :

1. **4 politiques supprimées** du catalogue UI (le `PolicyType` partagé côté backend reste inchangé, pour ne pas casser le dispatch `POST /policies/{type}` existant — les routes restent 404 sur les types supprimés, mais aucune UI ne les propose) :
   - `pets` (jamais consommé par une Action)
   - `age` (jamais consommé par une Action)
   - `damage-deposit` (doublon avec `guarantee.deposit_fixed`)
   - `language` (géré par `supported_languages`, pas par les policies)

2. **9 politiques restantes** ont maintenant un composant dédié avec des **champs typés** au lieu d'un textarea JSON :
   - `cancellation` : `free_cancellation_hours` (number) + `penalty_type` (select) + `penalty_value` (number) + `is_refundable` (select)
   - `guarantee` : `guarantee_type` (select) + `amount_value` (number) + `take_guarantee_after_hours` (number)
   - `no-show` : `qualification_delay_hours` + `penalty_type` + `penalty_value` + `release_room_for_resale` (checkbox)
   - `modification` : 3 toggles (`allow_date_change`/`allow_room_change`/`allow_category_change`) + `fee_on_modification` + `modification_fee` + `min_hours_before_checkin`
   - `children` : 5 champs (seuils d'âge + tarif + lits d'appoint)
   - `early-late` : 6 champs (horaires standards + grâces + tarifs)
   - `overbooking` : 3 champs (pourcentage max + période)
   - `group-booking` : 4 champs (seuil + remise + acompte + délai)
   - `refund` : 2 champs (délai + méthodes acceptées via checkboxes)
   - `public-holiday` : 4 champs (date + pays + récurrent + surcharge)

3. **Tooltips** : `Field` primitive enrichie d'une prop `tooltip` qui affiche un `?` à côté du label. Survol/focus → bulle d'aide en français. Le pattern est établi (`establishment-list-page.tsx:502-528`, `approval-workflows-tab.tsx:108-122`).

4. **Code (slug) auto-généré** depuis le nom affiché (slugify), modifiable en création, verrouillé en modification (FK).

**Implémentation**
- `apps/app/src/features/configuration/policy-forms.tsx` : **nouveau** (10 composants, ~430 lignes) — un par politique + dispatcher `PolicyExtrasFields` + helper `buildExtrasForBackend`
- `apps/app/src/features/configuration/hooks.ts` : `POLICY_TYPES` (10 au lieu de 13) + `POLICY_LABEL` (`Partial<Record<PolicyType, string>>` + helper `getPolicyLabel`) + `POLICY_EXTRAS_HINT` (`Partial`)
- `apps/app/src/presentation/primitives/input.tsx` : `Field` enrichi d'une prop `tooltip` qui rend un `?` cliquable/hoverable
- `apps/app/app/(backoffice)/configuration/components/configuration-tabs.tsx` : `PolicySheet` refondu, suppression du textarea JSON, branchement sur `PolicyExtrasFields`
- TypeScript : 0 erreur
- Bundle : `CancellationFields`, `GuaranteeFields`, `ChildrenFields` tous présents

**Validation** (26/08/2026)
- 8 établissements × 9 types de politiques = 72 lignes attendues, 72 effectivement créées par `configuration:backfill-defaults` (vérifié en base, brut DB)
- `migrate:fresh --seed` produit l'état complet en une commande
- 4 politiques supprimées du catalogue UI : aucun chemin de l'UI ne les propose ; les routes backend correspondantes 404 (cohérent avec M6-É8 fix précédent)

---

### D-087 — UX post-login durcie (G.3 — Lot 3 de la consolidation)

**Statut** : Acté — chantier de consolidation session, suite de D-086, 26 août 2026.

**Contexte** — L'audit du 26 août 2026 (cf. `audit-session-2026-08-26.md` §E.2) avait identifié 4 écarts UX résiduels sur la page `/post-login` introduite par D-085 :
- click carte sans feedback (pas d'`isLoading`, double-click possible)
- branche `catch` du sign-out morte (code unreachable car `signOut()` swallow)
- cas `portals.length === 0` (utilisateur sans portail) → grille vide silencieuse
- absence de focus initial sur la première carte (clavier doit tabber depuis `<body>`)

**Décision** — Refactor de `apps/app/src/features/auth/post-login-page.tsx` :
- `pendingHref` par carte + `aria-busy` + `aria-disabled` sur les autres cartes pendant la navigation (pas de double-click, opacité réduite sur les non-sélectionnées)
- `Loader2` icon animée dans la carte pending et en bas de page (feedback visuel)
- try/catch autour de `router.replace()` avec `friendlyApiMessage()` et reset de `pendingHref` en cas d'exception
- `portals.length === 0` : écran explicite "Accès en attente ou révoqué" avec message d'aide et bouton sign-out (au lieu d'une grille vide)
- `firstCardRef` + `setTimeout(100ms)` + `.focus()` pour le focus initial clavier
- `isLoading` + texte conditionnel ("Déconnexion…") sur le bouton sign-out
- try/catch autour de `signOut()` qui ne propage plus une exception silencieuse

**Loisirs (G.3.3)** — Harmonisation visuelle login ↔ post-login reportée à un lot ultérieur. Le login est en split-layout premium (dark hero + light form, `lg:grid-cols-2`) ; le post-login est en centered cards. La marque est présente dans les deux (logo `MYHOTEL237` + couleur gold-500) mais les grammaires visuelles diffèrent. Choix design à arbitrer.

**Conséquences**
- `apps/app/src/features/auth/post-login-page.tsx` : 5 useState, 1 useRef, 4 useEffect, ~265 lignes
- TypeScript : 0 erreur (`npx tsc --noEmit`)
- `GET /post-login` répond 307 (redirection standard) — pas testé bout en bout navigateur dans cette session (le worker FPM ne tient pas le localStorage)
- Comportement attendu en navigateur : click carte → spinner + opacity-50 sur les autres + message "Chargement…" → navigation

### D-099 — Distinction fixe/dynamique pour les boutons « Ajouter »

**Statut** : Acté — porteur produit, 26 août 2026.

**Contexte** — D-098 avait supprimé tous les boutons « Ajouter » de tous les onglets, en partant du principe que les données étaient seedées. Le porteur produit corrige : **la suppression des boutons ne vaut que pour les sections seedées par défaut**. Pour les sections sans seed, l'opérateur a besoin du bouton « Ajouter » pour créer ses propres données.

**Décision** — Voici l'inventaire par section :

| Section | Données seedées ? | Bouton « Ajouter » ? |
|---|---|---|
| Policies (M6-É1) | Oui (9 politiques par établissement via `DefaultConfigurationSeeder`) | **Non** (D-098) |
| Workflows d'approbation (M6/M33) | Oui (3 workflows par établissement via `DefaultWorkflowSeeder`) | **Non** (D-098) |
| Currencies | Oui (1 devise de base par établissement) | **Non** (D-098) |
| Taxes | Oui (2 taxes par défaut — TVA + taxe de séjour) | **Non** (D-098) |
| Langues supportées | Oui (fr + en) | **Non** (D-098) |
| Moyens de paiement | Oui (cash + card) | **Non** (D-098) |
| Rythmes d'évaluation (saisons) | Oui (1 saison « Haute » par défaut) | **Oui** (D-099, restauré) |
| Seuils de rôle | Oui (3 seuils par défaut) | **Oui** (D-099, restauré) |
| Modèles de documents | **Non** (pas de seed — l'opérateur crée ses propres) | **Oui** (D-099, restauré) |
| Plans tarifaires (M8) | **Non** (pas de seed) | **Oui** (D-099, restauré) |
| Prix planchers (M8) | **Non** (pas de seed) | **Oui** (D-099, restauré) |
| Codes promo (M8) | **Non** (pas de seed) | **Oui** (D-099, restauré) |
| Règles de yield (M8) | **Non** (pas de seed) | **Oui** (D-099, restauré) |
| Jours fériés publics | Partiel (national Cameroun seulement) | **Oui** (l'opérateur ajoute ses jours locaux) |

**Règle de conception** : une section a un bouton « Ajouter » **si et seulement si** l'opérateur est susceptible de vouloir créer ses propres données. Les sections avec seed par défaut n'en ont pas — l'opérateur édite l'existant.

**Implémentation** : boutons « Ajouter » restaurés sur 4 onglets — `rate-periods-tab.tsx`, `role-thresholds-tab.tsx`, `document-templates-tab.tsx`, et 4 boutons dans `pricing-page.tsx` (rate-plan, floor, promo, yield). Sur chacun, un `TabHeader` (titre + `?` + description dans le tooltip `?`) explique à l'opérateur ce que la section contient et comment le seed se positionne.

**Loisirs** : ajouter le tooltip sur les forms de tarification (rate-plan, floor, yield, promo) — rate-plan fait dans D-097, les 3 autres à faire dans un lot dédié. Cohérence avec D-098 qui a traité les forms de configuration et de policy.

### D-101 — Suppression de la politique « jour férié »

**Statut** : Acté — porteur produit, 27 août 2026.

**Contexte** — Le produit ne gère pas les jours fériés. La table `public_holidays`, créée le 14 juillet 2026 par la migration d'origine du module 6, n'a jamais eu de consommateur réel. Vérifié par `grep` exhaustif sur M9 (Réservation), M30 (Revenue Management), Rate, Reservation, Billing : 0 résultat hors `PolicyController` lui-même. `SELECT COUNT(*) FROM public_holidays` → 0 ligne. Aucun seeder, aucun test Pest, aucun consumer front. Le commentaire de code dans `hooks.ts` le reconnaissait déjà : « pas de consumer encore, mais le concept est attendu par M30 — conservé en attendant le câblage ». Le câblage n'est jamais venu.

**Décision** — Retirer `public-holiday` du catalogue des politiques. Le tableau « Les treize politiques attendues » de la fiche M06 passe à douze. Le nombre de types dispatchés par `PolicyController` passe de 12 à 11, le `PolicyType` partagé de 13 à 12, le `POLICY_TYPES` front de 10 à 9.

**Changements appliqués** :

| Fichier | Action |
|---|---|
| `database/migrations/2026_08_27_000001_drop_public_holidays.php` (nouveau) | `Schema::dropIfExists('public_holidays')` ; `down()` vide — discipline D-082 (un rollback ne doit pas ressusciter un concept abandonné) |
| `app/Domain/Configuration/Models/PublicHoliday.php` | Supprimé |
| `database/factories/PublicHolidayFactory.php` | Supprimé |
| `app/Http/Controllers/Api/V1/Configuration/PolicyController.php` | Retrait de l'import `PublicHoliday`, du bloc `'public-holiday' => [...]` du dispatch, et de la branche `$orderColumn = $type === 'public-holiday' ? 'date' : 'code'` (redevenue `orderBy('code')` uniforme) |
| `database/migrations/2026_07_14_000005_create_module6_policies_and_config_tables.php` | Retrait du bloc `Schema::create('public_holidays', ...)` et de la ligne `Schema::dropIfExists('public_holidays')` du `down()` |
| `database/migrations/2026_07_15_100001_add_rls_to_module6_policies_and_config_tables.php` | Retrait de `'public_holidays'` du tableau `TABLES` |
| `phpstan-baseline.neon` | Purge des 7 entrées pointant `app/Domain/Configuration/Models/PublicHoliday.php` |
| `packages/domain-types/src/configuration.ts` | Retrait de `\| "public-holiday"` de l'union `PolicyType` |
| `apps/app/src/features/configuration/policy-forms.tsx` | Suppression de la fonction `PublicHolidayFields` (66 lignes) et de l'entrée du dispatcher `POLICY_FIELD_BY_TYPE` |
| `apps/app/src/features/configuration/hooks.ts` | Retrait de `"public-holiday"` des tableaux `POLICY_TYPES`, `POLICY_LABEL`, `POLICY_EXTRAS_HINT` |
| `docs/01-metier/modules/M06-configuration.md` | Titre du tableau → « Les douze politiques du catalogue », référence D-101 ajoutée ; ligne « jours fériés » retirée de « Ce qui est conforme » ; M6-É22 réécrit pour pointer sur D-101 |

**Pas de perte de donnée** : table vide, pas de seeder, pas de test, pas de consumer hors contrôleur. `migrate:fresh` rejoue l'historique sans créer la table ; sur les bases où la table existe encore, la nouvelle migration `2026_08_27_000001_drop_public_holidays.php` la supprime. La RLS posée par la migration `2026_07_15_100001` reste inoffensive (la table n'existe plus).

**Suite** — `D-100` (révision UX des formulaires de politique) reste d'actualité sur les 9 policies restantes (cancellation, guarantee, no-show, modification, children, early-late, overbooking, group-booking, refund). Les `payment-method` et `language` restent en `Partial<PolicyType>` dans `POLICY_LABEL` (D-096 : pas de form fields dédiés, mais dispatchés par `PolicyController`).

---

## Documents liés

- [Vision produit](vision-produit.md)
- [Principes directeurs](principes-directeurs.md)
- [ADR — décisions d'architecture technique](../decisions/)
