# Processus du niveau Super Admin

> **Statut** : lot 4 — soumis à validation
> **Dernière mise à jour** : 8 août 2026
> **Complète** : [README.md](README.md) — périmètre, interdits et règles de gestion du niveau

Sept processus. Chacun indique son déclencheur, ses étapes, ses règles applicables et ce qui l'interrompt.

---

## P1 — Onboarding d'un nouveau groupe client

**Déclencheur** : un contrat est signé, ou un prospect demande un essai.

```
1. Super administrateur crée le GROUPE CLIENT
   └─ identité juridique, pays, devise de consolidation
2. Super administrateur désigne le PREMIER RESPONSABLE DE GROUPE
   └─ unique acte d'attribution hors périmètre plateforme  [SA-1]
3. Super administrateur ouvre la SOUSCRIPTION
   └─ plan, ou période d'essai gratuit à durée limitée      [SA-4]
   └─ le plan fixe le QUOTA D'ÉTABLISSEMENTS                [SA-3]
4. Le responsable de groupe prend la main
   └─ crée son premier établissement                        → P2
   └─ configure son groupe, désigne ses directeurs
```

**Règles applicables** : SA-1 à SA-4, [permissions G5](../../02-architecture/permissions.md#10-gouvernance--qui-peut-accorder-quoi).

**Ce que l'éditeur ne fait pas** : créer l'établissement lui-même, attribuer des rôles d'exploitation, configurer les politiques, les taxes ou les intégrations du client (I-SA4, I-SA5).

> **Écart avec les specs** — Le scénario d'onboarding des specs V2 fait créer le premier établissement et configurer les accès, rôles et intégrations par l'éditeur. Il est **superseded par [D-007](../../00-vision/journal-decisions.md#d-007--la-souscription-est-rattachée-au-groupe-et-porte-un-quota-détablissements)** : l'établissement est créé par le groupe et validé par l'éditeur. Le besoin réel d'accompagnement à l'installation est traité par le **mandat de mise en service** — voir [README §12, Q1](README.md#q1--léditeur-peut-il-configurer-un-client-pendant-sa-mise-en-service), en attente d'arbitrage.

---

## P2 — Validation d'une création d'établissement

**Déclencheur** : un responsable de groupe crée un établissement.

```
GROUPE                          ÉDITEUR                       ÉTABLISSEMENT
  │
  │ crée (quota vérifié) [SA-3]
  ▼
┌───────────┐
│ EN ATTENTE│ ────────────►  file de validation
└───────────┘                       │
                                    ├─── validation ────►  ┌────────┐
                                    │                      │ VALIDÉ │
                                    │                      └────────┘
                                    │                           │
                                    │                  devise + taxes définies [SA-13]
                                    │                           ▼
                                    │                      ┌────────┐
                                    │                      │ ACTIF  │
                                    │                      └────────┘
                                    │
                                    └─── refus motivé ──►  notification au groupe
                                                            [SA-11]
```

**Règles applicables** : SA-3, SA-10 à SA-13.

**Points de vigilance :**
- Un établissement en attente **existe** mais n'est pas exploitable : aucun utilisateur ne peut y travailler, aucune donnée d'exploitation ne peut y être créée.
- Le refus est **motivé** et notifié. Un refus silencieux est un défaut.
- La validation ne vaut pas mise en exploitation : celle-ci reste conditionnée à la devise et aux taxes (SA-13).

**Question ouverte** : le décompte du quota au moment de la création plutôt qu'à la validation (SA-12) — voir README §12.

---

## P3 — Souscription, essai et changement de forfait

**Déclencheur** : fin d'essai, demande du client, ou dépassement récurrent de quota.

| Situation | Traitement | Règle |
|---|---|---|
| **Fin de période d'essai** | Le groupe choisit un plan, ou l'éditeur le fait pour son compte. Les modules et quotas correspondants sont activés. Une première facture est émise **au prorata** jusqu'à la prochaine échéance standard | SA-4, specs V2 parcours 1 |
| **Montée en gamme** | **Immédiate**, avec proratisation | SA-5 |
| **Descente en gamme** | À la **prochaine échéance** de facturation seulement | SA-5 |
| **Descente sous le nombre d'établissements existants** | Cas non tranché — voir README §12, Q2 et [multi-tenant §9](../../02-architecture/multi-tenant.md#9-cycle-de-vie-dun-établissement) | — |

**Pourquoi l'asymétrie hausse/baisse** : elle protège les deux parties. La hausse immédiate débloque le client au moment où il en a besoin ; la baisse différée évite qu'un client réduise son forfait après avoir consommé le quota du mois.

---

## P4 — Suivi et dépassement de quota

**Déclencheur** : la consommation atteint un seuil d'alerte.

```
Mesure continue de la consommation  [SA-14]
              │
              ▼
    seuil d'alerte atteint
              │
              ├──────────► alerte au CLIENT      [SA-15]
              └──────────► alerte à l'ÉDITEUR    [SA-15]
                                │
                                ▼
                   le client choisit :
                   ├─ monter de forfait  → application immédiate, prorata  [SA-5]
                   └─ facturation à l'usage au-delà du quota               [SA-16]
                                │
                                ▼
                   suivi jusqu'à la fin de période
```

**Règles applicables** : SA-14 à SA-17.

**Garde-fou non négociable (SA-17)** : un dépassement de quota ne bloque **jamais** une opération d'exploitation critique — check-in, encaissement, facturation. Un hôtel ne s'arrête pas parce qu'un quota de SMS est épuisé. Seules les fonctions non critiques dégradent.

**Corollaire technique à retenir** : la vérification des droits d'usage ne peut pas être un appel synchrone à la plateforme au moment d'une opération d'exploitation ([README §9](README.md#9-comportement-hors-ligne)).

---

## P5 — Impayé, suspension, résiliation

**Déclencheur** : facture SaaS impayée au-delà du délai contractuel.

```
Facture émise
     │
     │ non réglée
     ▼
  RELANCES (nombre et rythme définis au contrat)
     │
     │ délai dépassé
     ▼
┌──────────────┐
│  SUSPENDU    │  le groupe perd l'accès fonctionnel
│              │  les données sont intégralement conservées   [SA-7]
│ période de   │  l'accès en lecture peut être maintenu selon le contrat
│ grâce        │
└──────────────┘
     │                    │
     │ règlement          │ fin de la période de grâce
     ▼                    ▼
┌──────────────┐   ┌──────────────┐
│    ACTIF     │   │   RÉSILIÉ    │
│ (réversible  │   │              │
│  sans perte) │   │ conservation │
│      [SA-8]  │   │ → restitution│
└──────────────┘   │ → suppression│  [SA-9] — procédure à définir
                   └──────────────┘
```

**Règles applicables** : SA-7 à SA-9.

**Point non négociable (SA-8)** : la suspension est **réversible par le seul règlement**. Elle ne détruit, ne tronque et ne dégrade aucune donnée. Un client qui régularise retrouve exactement son état antérieur.

**Zone ouverte majeure** : la fin de vie d'un groupe résilié — durée de conservation, format et délai de restitution, moment de la suppression, articulation avec les obligations légales de conservation qui pèsent sur le client (factures, fiches de police). **À trancher avant toute mise en production commerciale.**

---

## P6 — Demande de support et accès support

**Déclencheur** : un client signale un problème qui ne peut pas être diagnostiqué sans voir ses données.

```
CLIENT                          ÉDITEUR
  │
  │ ouvre une demande de support
  ▼
┌─────────────┐
│  DEMANDE    │ ──────────►  prise en charge (Support / Ingénierie / Super admin)
└─────────────┘                        │
                                       │ diagnostic impossible sans accès
                                       ▼
                          demande d'ACCÈS SUPPORT
                          ├─ motif obligatoire            [SA-18]
                          └─ établissement concerné
                                       │
  ◄────── demande d'accord ────────────┤
  │                                    │
  │ accord du client  [SA-19]          │
  ▼                                    ▼
        ┌──────────────────────────────────────┐
        │  ACCÈS OUVERT — 24 h                 │
        │  lecture seule                       │  [SA-18]
        │  limité à l'établissement concerné   │
        │  sous l'identité de l'intervenant    │  [SA-20]
        │  chaque consultation journalisée     │  [SA-22]
        │  visible du client en temps réel     │  [SA-21]
        └──────────────────────────────────────┘
                          │
        ┌─────────────────┴─────────────────┐
        ▼                                   ▼
   expiration automatique            prolongation
   (aucune action requise)           = nouvel accord explicite
                                       jamais tacite  [SA-19]
```

**Voie d'urgence** : en cas d'**incident bloquant avéré**, l'accès peut être ouvert sans accord préalable. Elle est réservée au **Super administrateur**, exige un **motif obligatoire**, déclenche une **notification immédiate** au client, et est journalisée comme accès d'urgence — distinctement d'un accès ordinaire.

**Ce que l'accès support ne permet jamais** : encaisser, facturer, modifier une réservation, anonymiser une fiche, lever une liste noire, agir sous l'identité d'un utilisateur client (I-SA2, I-SA3, SA-20).

**Propriété structurelle** : l'accès support est une **habilitation temporaire**, pas une exception. Il ne nécessite aucun traitement particulier dans la partie établissement — voir [separation-des-portails §6](../../02-architecture/separation-des-portails.md#6-le-cas-de-laccès-support).

---

## P7 — Gestion de l'équipe éditeur

**Déclencheur** : arrivée, changement de fonction ou départ d'un membre de l'équipe.

| Étape | Règle |
|---|---|
| Invitation d'un membre, avec **un** rôle plateforme | SA-23, SA-24 |
| Authentification renforcée obligatoire si le rôle permet l'accès support | SA-25 |
| Changement de rôle : le rôle reste exclusif, l'ancien est remplacé et non cumulé | SA-23 |
| Révocation : **immédiate**, met fin à tous les accès support en cours du membre | SA-26 |
| Chaque opération est journalisée | SA-22 |

**Garde-fou** : un Super administrateur ne peut pas se révoquer lui-même s'il est le dernier — le niveau plateforme ne doit jamais se retrouver sans administrateur.

---

## Documents liés

- [Niveau Super Admin — périmètre et règles](README.md)
- [Permissions — accès support](../../02-architecture/permissions.md#8-laccès-support-de-léditeur)
- [Multi-tenant — cycle de vie d'un établissement](../../02-architecture/multi-tenant.md#9-cycle-de-vie-dun-établissement)
- [Journal des décisions](../../00-vision/journal-decisions.md)
