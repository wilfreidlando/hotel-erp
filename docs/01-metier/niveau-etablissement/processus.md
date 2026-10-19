# Processus du niveau Établissement

> **Statut** : lot 6 — soumis à validation
> **Dernière mise à jour** : 8 août 2026
> **Complète** : [README.md](README.md) — périmètre, interdits et règles de gestion du niveau

Sept processus **transverses au niveau**. Les processus propres à chaque module — cycle d'une réservation, d'un folio, d'une tâche de ménage — appartiennent aux fiches modules (lots 8 à 16) et ne sont pas repris ici.

---

## P1 — Mise en exploitation d'un établissement

**Déclencheur** : l'établissement vient d'être créé et validé.

```
1. STRUCTURE PHYSIQUE                                    [ET-3]
   bâtiments → ailes → étages
   (obligatoirement AVANT les chambres)
        ▼
2. RÉFÉRENTIELS D'HÉBERGEMENT
   catégories de chambres → chambres → équipements
        ▼
3. CONFIGURATION RÉGLEMENTAIRE                           [ET-2, ET-4]
   devise · TVA et taxes locales · taxe de séjour
   classement (étoiles) · fuseau horaire
   horaires de nuitées (`check_in_time` / `check_out_time`)  [M1-18, M1-25]
   ⚠ sans devise ni taxes, aucune mise en exploitation
        ▼
4. POLITIQUES DE SÉJOUR
   annulation · garantie · no-show · modification
   overbooking · enfants · animaux · caution
   early check-in / late check-out
   └─ créées localement, ou adoptées depuis un modèle groupe  [ET-25]
        ▼
5. NUMÉROTATION ET DOCUMENTS
   séquences de facturier, avoirs, bons de commande
   modèles de factures, contrats, fiches de police
        ▼
6. TARIFICATION
   plages tarifaires (saisons) → grilles → tarifs
   ⚠ un tarif ne se publie pas sans politique d'annulation
     ET politique de garantie rattachées
        ▼
7. ORGANISATION INTERNE
   départements → utilisateurs → rôles → terminaux    [ET-8 à ET-19]
        ▼
8. EXPLOITATION
```

**Règles applicables** : ET-2 à ET-5, ET-8, ET-25.

**L'ordre n'est pas indicatif, il est contraignant.** Trois dépendances sont dures :
- la structure physique précède les chambres (ET-3) ;
- la devise et les taxes précèdent toute mise en exploitation (ET-2) ;
- les politiques précèdent la publication d'un tarif (specs V1 M6, confirmé).

**Outillé par le chantier 16 (17 août 2026)** : l'ordre P1 est désormais
visible et appliqué côté UI (dashboard « Mise en exploitation »,
`/establishments/[id]/setup`) **et** côté backend. Les six pré-requis
sont calculés en temps réel et l'activation est bloquée tant qu'ils
ne sont pas tous remplis. Voir [`ADR-0043`](../decisions/0043-m1-p1-order-tooling.md)
et [`chantier 16 — plan d'exécution`](../05-execution/plan.md#chantier-16--outillage-m1--ordre-p1-gardes-backend-et-dashboard-de-mise-en-exploitation-).

**Assistance possible** : le groupe peut accorder un [mandat de mise en service](../niveau-groupe/processus.md#p3--mandat-de-mise-en-service) à un intervenant de l'éditeur pour les étapes 1 à 6. Jamais pour l'étape 8.

**Détail des gardes backend** :

| Étape | Règle | Action concrète | Test |
|---|---|---|---|
| 1 | M1-7 (structure avant chambres) | `CreateRoomAction` lève `RoomWithoutStructureException` si `floor` ou `building` null | `RoomRequiresStructureTest` |
| 3 | M1-12 (devise + taxes) | `CreateEstablishmentAction` émet `EstablishmentIncomplete` si devise OU taxes manquent ; force `STATUS_DRAFT` pour le premier établissement | `EstablishmentRequiresCurrencyAndTaxesTest` |
| 6 | P1-6 (annulation + garantie) | `PublishRatePlanAction` lève `RatePlanMissingPoliciesException` si l'une des deux FK manque | `RatePlanRequiresPoliciesTest` |

**Détail de l'outillage UI** : la page `/establishments/[id]/setup`
affiche une **timeline verticale numérotée** (élément signature, D-041 §3.2) des six pré-requis. Chaque étape porte son état (`complete` / `incomplete` / `blocked`), des compteurs saillants en chasse fixe et un lien direct vers l'écran de configuration. Le bouton « Activer l'établissement » est désactivé tant que les six ne sont pas cochés. La mise en pause ouvre un dialogue exigeant un motif (M1-14) et une date de réouverture optionnelle (M1-15).

---

## P2 — Attribution et révocation d'une habilitation

**Déclencheur** : arrivée, changement de poste ou départ d'un collaborateur.

```
DIRECTEUR / ADMINISTRATEUR D'ÉTABLISSEMENT
        │
        │ attribue une habilitation
        │ ├─ utilisateur
        │ ├─ rôle (catalogue fermé)              [ET-11]
        │ ├─ département (facultatif)            [ET-10]
        │ └─ date d'expiration (facultative)
        ▼
   ┌─────────────────────────────────────┐
   │  Contrôles obligatoires             │
   │  · ne peut accorder que ce qu'il    │  [permissions G1]
   │    détient lui-même                 │
   │  · ne peut accorder hors de son     │  [permissions G2]
   │    établissement                    │
   │  · ne peut se l'accorder à soi-même │  [ET-12]
   └─────────────────────────────────────┘
        ▼
   habilitation active · journalisée      [ET-29]
        │
   ┌────┴─────────────────┐
   ▼                      ▼
expiration            révocation
automatique           immédiate, motivée, journalisée
(sans intervention)   l'habilitation n'est pas effacée  [P8]
```

**Cas particuliers à traiter explicitement :**

| Cas | Traitement |
|---|---|
| **Saisonnier** | Habilitation à date d'expiration. Elle cesse sans intervention |
| **Intérim de direction** | Habilitation temporaire, cumulée avec la sienne. Les deux restent distinctes |
| **Collaborateur multi-sites** | Une habilitation **par établissement**. Jamais un élargissement de périmètre ([permissions A16](../../02-architecture/permissions.md#9-consultation-inter-établissements)) |
| **Rôle affiné** | Retrait de permissions seulement, jamais d'ajout ([D-021](../../00-vision/journal-decisions.md#d-021--catalogue-de-rôles-fermé-affinable-par-retrait-seulement)) |
| **Départ** | Révocation immédiate. Les données qu'il a produites restent, avec son nom ([P8](../../00-vision/principes-directeurs.md#p8--rien-ne-disparaît)) |

**Point de vigilance** : révoquer un responsable ne révoque pas les habilitations qu'il a accordées. Une révocation en cascade arrêterait l'exploitation du jour au lendemain.

---

## P3 — Enrôlement et révocation d'un terminal

**Déclencheur** : mise en service d'une tablette, d'un poste de caisse, d'une borne ; ou perte, vol, remplacement.

```
ENRÔLEMENT                              RÉVOCATION
     │                                       │
     │ action sensible                       │ perte · vol · remplacement
     │ authentification renforcée  [ET-17]   │ fin de contrat prestataire
     ▼                                       ▼
┌──────────────────────────┐        ┌──────────────────────────────┐
│ Terminal rattaché à UN   │        │ Effet IMMÉDIAT et TOTAL      │
│ établissement    [ET-15] │        │                              │
│                          │        │ · plus aucune synchronisation│
│ Porte ses propres droits │        │ · y compris sur les données  │
│ de synchronisation       │        │   DÉJÀ PRÉSENTES localement  │
│                          │        │                     [ET-18]  │
│ Droits effectifs =       │        └──────────────────────────────┘
│ utilisateur ∩ terminal   │
│                 [ET-16]  │
└──────────────────────────┘
```

**Pourquoi l'intersection (ET-16)** : un réceptionniste qui prend une tablette de bar ne doit pas pouvoir y encaisser une facture d'hébergement. Le rôle dit ce que la personne sait faire ; le terminal dit ce que l'appareil est autorisé à faire à cet endroit. Les deux conditions doivent être réunies.

**Pourquoi la révocation porte sur les données locales (ET-18)** : un terminal volé contient une copie des données de l'établissement. Une révocation qui se contenterait de couper la synchronisation future laisserait ces données lisibles. C'est une exigence de sécurité, pas de confort.

**Traçabilité** : toute action hors-ligne porte l'identité du terminal **et** celle de l'utilisateur, et les conserve après synchronisation (ET-19). C'est ce qui permet de répondre à « qui a fait ça, où, et avec quel appareil » plusieurs mois après.

---

## P4 — Adoption d'un modèle publié par le groupe

**Déclencheur** : le groupe publie ou modifie un modèle.

```
GROUPE                                    ÉTABLISSEMENT
  │
  │ publie un modèle
  ├────── proposition d'adoption ──────►  décision de l'établissement
  │                                              │
  │                                    ┌─────────┴──────────┐
  │                                    ▼                    ▼
  │                                 adopte              n'adopte pas
  │                                    │                (sauf modèle
  │                                    ▼                 obligatoire
  │                        ┌───────────────────────┐      [ET-28])
  │                        │ OBJET APPLIQUÉ        │
  │                        │ appartient à          │
  │                        │ l'ÉTABLISSEMENT       │
  │                        │              [ET-25]  │
  │                        └───────────────────────┘
  │
  │ modifie le modèle
  ├────── proposition de mise à jour ──►  l'établissement valide  [ET-26]
  │                                              │
  │                                              ▼
  │                              ⚠ JAMAIS rétroactif sur les
  │                                réservations déjà confirmées,
  │                                sauf décision explicite et tracée
  │                                                      [ET-27]
```

**La question à laquelle ce mécanisme répond** : *« sous quelles conditions exactes cette réservation a-t-elle été prise ? »* — posée six mois plus tard, alors que le siège a changé sa politique entre-temps. Si l'établissement ne détenait pas l'objet appliqué, la réponse serait perdue.

**Modèle obligatoire** (ET-28) : l'établissement l'adopte sans pouvoir le modifier, mais l'objet appliqué reste le sien. La limite du pouvoir d'imposition du groupe reste à préciser ([niveau Groupe §12, Q1](../niveau-groupe/README.md#12-zones-ouvertes)).

---

## P5 — Franchissement d'un seuil de validation

**Déclencheur** : un utilisateur tente une action au-delà de sa limite — remise, geste commercial, écart de caisse, demande d'achat, dérogation à une politique.

```
Action demandée
      │
      ▼
 seuil dépassé ?
      │
 ┌────┴─────┐
 non        oui
  │          │
  ▼          ▼
exécutée   ┌──────────────────────────────────┐
           │  EN ATTENTE DE VALIDATION        │
           │                                  │
           │  · l'action n'est ni perdue      │  [permissions A9]
           │    ni exécutée                   │
           │  · le validateur ≠ le demandeur  │  [ET-14]
           │  · aucune auto-validation        │
           └──────────────────────────────────┘
                        │
              ┌─────────┴─────────┐
              ▼                   ▼
           validée              refusée
              │                   │
              ▼                   ▼
          exécutée            notifiée
       journalisée avec    journalisée avec
       auteur, validateur,  le motif
       motif      [ET-29]
```

**Règles applicables** : ET-13, ET-14, [permissions A8 à A10](../../02-architecture/permissions.md#6-seuils-de-validation-managériale).

**Le seuil est du paramétrage** (ET-5, [P9](../../00-vision/principes-directeurs.md#p9--la-personnalisation-est-de-la-donnée-jamais-du-code)), défini par établissement, jamais codé en dur. Un hôtel de luxe et une auberge n'ont pas la même tolérance sur un geste commercial.

**Ce qui ne doit jamais arriver** : que le dépassement d'un seuil **bloque** l'utilisateur sans recours. L'action part en validation, elle ne disparaît pas.

---

## P6 — Travail hors-ligne et retour du réseau

**Déclencheur** : perte de connexion sur un terminal.

```
     EN LIGNE                    HORS-LIGNE                  RECONNEXION
        │                            │                            │
        │      perte réseau          │                            │
        ├───────────────────────────►│                            │
        │                            │                            │
        │                   L'exploitation CONTINUE               │
        │                   sans dégradation perçue    [ET-22]    │
        │                            │                            │
        │                   Chaque écriture :                     │
        │                   · immédiate en local                  │
        │                   · identifiant généré côté terminal    │
        │                   · idempotente          [ET-23]        │
        │                   · porte utilisateur + terminal [ET-19]│
        │                            │                            │
        │                            ├───────────────────────────►│
        │                            │                            │
        │                            │                  Remontée ordonnée
        │                            │                  des écritures
        │                            │                            │
        │                            │                  Revalidation métier
        │                            │                  selon le domaine
        │                            │                            │
        │                            │                  Résolution de conflit
        │                            │                  selon la stratégie
        │                            │                  arbitrée par domaine
        │                            │                            │
        │◄───────────────────────────┴────────────────────────────┤
        │                                                         │
        │  Rejeu = même état final. Jamais de doublon.  [ET-23]   │
```

**Les deux invariants non négociables :**

| # | Invariant |
|---|---|
| **ET-23** | Rejouer une écriture hors-ligne produit **exactement** le même état final qu'une exécution unique. Une nouvelle tentative après coupure ne duplique jamais |
| **ET-24** | Toute opération financière porte une clé d'idempotence. **Jamais d'écrasement, jamais de doublon.** L'argent ne se résout pas par « le dernier qui écrit gagne » |

**Ce qui n'est pas encore tranché** : quels modules fonctionnent hors-ligne, avec quelle stratégie de conflit, et pendant combien de temps un terminal peut rester déconnecté. Ces trois questions relèvent du [lot 7](../../02-architecture/offline-powersync.md). **Aucun module n'est hors-ligne par défaut.**

**Le cas métier qui fait la difficulté** : une réservation prise hors-ligne depuis trois jours peut porter sur une chambre entre-temps vendue par un autre canal. La revalidation à la remontée doit pouvoir **rejeter** l'écriture et proposer un relogement — ce qui suppose que l'interface sache présenter ce rejet à un réceptionniste, plusieurs heures après le fait.

---

## P7 — Mise en pause et archivage

**Déclencheur** : fermeture saisonnière, travaux, cessation d'activité.

| État | Effet | Données |
|---|---|---|
| **En pause** | L'exploitation s'arrête. L'établissement reste visible du groupe et consolidé | Conservées intégralement (ET-6) |
| **Archivé** | L'établissement sort de l'exploitation courante | Conservées. Reste comptabilisé dans les consolidations historiques (GR-6) |

**Ce qui ne change jamais** : les chiffres passés du groupe. Un établissement mis en pause ou archivé ne fait pas disparaître rétroactivement le chiffre d'affaires qu'il a produit ([P3](../../00-vision/principes-directeurs.md#p3--toute-donnée-consolidée-est-traçable-jusquà-son-établissement), GR-6).

**Ce qui reste à préciser** (voir [README §12, Q2](README.md#12-zones-ouvertes)) : le sort des réservations futures déjà confirmées, des folios ouverts, des créances en cours et des habilitations du personnel saisonnier. À traiter dans la fiche M1 (lot 8).

---

## Documents liés

- [Niveau Établissement — périmètre et règles](README.md)
- [Niveau Groupe — processus](../niveau-groupe/processus.md) · [Niveau Super Admin — processus](../niveau-super-admin/processus.md)
- [Permissions](../../02-architecture/permissions.md) · [Stratégie hors-ligne](../../02-architecture/offline-powersync.md) *(lot 7)*
