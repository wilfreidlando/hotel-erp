# Processus du niveau Super Admin

> **Statut** : lot 4 — soumis à validation
> **Dernière mise à jour** : 8 août 2026
> **Complète** : [README.md](README.md) — périmètre, interdits et règles de gestion du niveau

Sept processus. Chacun indique son déclencheur, ses étapes, ses règles applicables et ce qui l'interrompt.

---

## P1 — Entrée d'un nouveau client : sur invitation

**Déclencheur** : un prospect prend contact avec l'éditeur.

**Il n'existe aucune page d'inscription publique** (SA-1ter). L'entrée passe par un accord commercial, puis une invitation.

```
PROSPECT                                    ÉDITEUR
   │
   │ prise de contact
   │ (demande de démonstration, formulaire, commercial)
   ├──────────────────────────────────────────►│
   │                                           │
   │              qualification et négociation │
   │◄─────────────────────────────────────────►│
   │                                           │
   │           ACCORD COMMERCIAL               │
   │           offre retenue, conditions,      │
   │           période d'essai éventuelle      │
   │                                           │
   │◄────────── INVITATION ────────────────────┤  [SA-1ter]
   │            nominative · durée limitée     │
   │            usage unique · révocable       │
   │            porte l'offre convenue         │
   ▼
┌──────────────────────────────────────────┐
│  LE PROPRIÉTAIRE CRÉE                    │   (l'éditeur ne crée rien)
│                                          │
│  · son GROUPE                            │
│  · son PREMIER ÉTABLISSEMENT — actif     │  [SA-10]
│  · son COMPTE                            │
│      → devient responsable de groupe     │
│  · la SOUSCRIPTION s'ouvre sur l'offre   │  [SA-4]
│    convenue → fixe le quota              │  [SA-3]
└──────────────────────────────────────────┘
     │
     ├──► le GROUPE configure ce qui le concerne
     │    directeurs d'établissement, marques, modèles,
     │    souscription
     │
     └──► l'ÉTABLISSEMENT configure son métier
          taxes et TVA, politiques de séjour, tarifs,
          structure physique, chambres, rôles internes
                              │
                              │ (optionnel, à la demande du client)
                              ▼
                    MANDAT DE MISE EN SERVICE  → P3
```

**Règles applicables** : SA-1, SA-1bis, SA-1ter, SA-3, SA-4, SA-10, [D-024](../../00-vision/journal-decisions.md#d-024--lentrée-se-fait-sur-invitation-après-accord-commercial).

**Pourquoi le premier établissement n'est pas soumis à validation** : l'accord commercial a précédé la création. Une validation supplémentaire n'aurait aucun objet. La validation de l'éditeur porte sur les établissements **2 à n**, ceux qui consomment le quota et engagent la souscription (SA-10, P2).

**Ce que l'éditeur ne fait pas** : créer le groupe ou l'établissement, attribuer un rôle d'exploitation, configurer les politiques, taxes ou intégrations du client (I-SA4, I-SA5). Il qualifie, il convient, il invite.

> **Écart avec les specs** — Le scénario d'onboarding des specs V2 fait créer le groupe, le premier établissement, les accès, les rôles et les intégrations **par l'éditeur**. Il est **superseded par [D-024](../../00-vision/journal-decisions.md#d-024--lentrée-se-fait-sur-invitation-après-accord-commercial)**. L'accompagnement reste possible, mais devient une assistance **demandée par le client** — le mandat de mise en service (P3) — et non le parcours nominal.

> **Écarts avec le code** — Deux, de même nature. Le parcours d'inscription actuel est **ouvert** et laisse choisir librement un plan parmi les offres publiques : il devra être conditionné à une invitation valide portant l'offre convenue. Et le mécanisme d'invitation existant exige un **établissement de rattachement**, ce qui le rend inutilisable pour un prospect qui n'a encore ni groupe ni établissement — nouvelle manifestation de l'écart bloquant P-É1.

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

> **Superseded par [D-045](../../00-vision/journal-decisions.md#d-045--léditeur-na-aucun-mécanisme-daccès-à-lexploitation-dun-établissement-encadré-ou-non--supersède-le-mécanisme-de-d-012) (11 août 2026).** Le schéma ci-dessous décrit l'habilitation d'accès support encadrée qui avait été posée par D-012 — **elle n'est plus la cible**. La partie « demande de support » (jusqu'à « diagnostic impossible sans accès ») reste valide : un client ouvre une demande, l'éditeur la prend en charge. Tout ce qui suit (demande d'accès, accord, ouverture, voie d'urgence) est retiré : **l'éditeur n'ouvre plus jamais d'accès aux données d'un établissement**. Si le diagnostic exige de voir les données, l'établissement crée lui-même un compte temporaire et en transmet les accès à l'intervenant — hors du système plateforme, via le mécanisme d'invitation déjà existant au niveau établissement. Schéma conservé ci-dessous à titre d'archive.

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
