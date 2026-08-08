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

## Décisions en attente d'arbitrage

Aucune à ce stade. Les questions ouvertes identifiées dans D-007, D-008 et D-009 seront posées lors des lots correspondants.

---

## Documents liés

- [Vision produit](vision-produit.md)
- [Principes directeurs](principes-directeurs.md)
- [ADR — décisions d'architecture technique](../decisions/)
