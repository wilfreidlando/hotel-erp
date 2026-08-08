# M38 — Marketing automation

> ## ⏸ Documenté — implémentation différée
> Il dépend de segments (M24) et de canaux (M41) qui n'existent pas, et sur un marché où la relation client est physique, l'automatisation marketing est prématurée ([D-037](../../00-vision/journal-decisions.md#d-037--périmètre-des-modules-transverses--trois-réductions-deux-reports-une-priorité)).

> **Statut** : lot 16 — soumis à validation
> **Prérequis** : [M24](M24-crm-cdp.md), [M41](M41-notifications.md), [M26](M26-fidelite.md)

---

## Objectif

> Déclencher automatiquement la bonne action commerciale au bon moment, **sans intervention manuelle répétée et sans jamais écrire à quelqu'un qui ne l'a pas accepté**.

## Pourquoi il est différé

| Raison | Détail |
|---|---|
| **Dépendances non satisfaites** | Les segments dynamiques (M24) ne sont pas calculés, et M41 ne dispose que de la notification interne — ni courriel, ni SMS, ni WhatsApp |
| **Volume insuffisant** | Une segmentation comportementale suppose un historique que les premiers établissements n'auront pas |
| **Relation client physique** | Sur le marché cible, la relation se noue au comptoir et par téléphone. Une campagne automatisée arrive après, pas avant |
| **Risque de conformité** | Écrire à un client sans consentement traçable est une infraction, pas une maladresse |

**Ce qui reste actif** : les communications **opérationnelles** — confirmation, rappel, facture, enquête — relèvent de [M41](M41-notifications.md) et ne sont pas concernées par ce report. La frontière est posée en [M41-Q3](M41-notifications.md#zones-ouvertes).

---

## Règles métier

### Consentement — la règle qui prime sur toutes les autres

| # | Règle | Source |
|---|---|---|
| **M38-1** | **Aucune communication marketing ne peut être envoyée à un client n'ayant pas donné son consentement explicite** | Specs V1 M38, confirmé |
| **M38-2** | Le consentement est **daté, tracé et révocable à tout moment** | Déduit de [M24-24](M24-crm-cdp.md#conformité), à valider |
| **M38-3** | Un retrait de consentement s'applique **immédiatement**, y compris aux campagnes déjà programmées | Déduit de M38-1, à valider |
| **M38-4** | Le consentement appartient à l'**établissement** qui l'a recueilli. Il ne s'étend pas aux autres établissements du groupe | Tranché — [D-009](../../00-vision/journal-decisions.md#d-009--guest-360--la-fiche-client-appartient-à-létablissement-le-groupe-tient-un-annuaire-de-correspondance) |

**M38-4 est un point à ne pas manquer** : un client ayant accepté de recevoir des offres de l'hôtel A n'a **pas** accepté d'en recevoir de l'hôtel B, même du même groupe. Un consentement transitif serait une violation.

### Segments et déclencheurs

| # | Règle | Source |
|---|---|---|
| **M38-5** | Un segment est défini par des critères combinés : comportement, valeur, fidélité, historique, préférences | Specs V1 M38, confirmé |
| **M38-6** | Un workflow est configurable **sans développement** : condition de déclenchement, délai, action | Specs V1 M38, confirmé |
| **M38-7** | Déclencheurs attendus : date anniversaire · récurrence saisonnière · inactivité prolongée · passage à un statut supérieur | Specs V1 M38, confirmé |
| **M38-8** | Le workflow s'exécute **automatiquement** dès qu'un client remplit la condition | Specs V1 M38, confirmé |

### Limites financières

| # | Règle | Source |
|---|---|---|
| **M38-9** | Un workflow déclenchant un **avantage financier** — surclassement, bouteille offerte, remise — respecte les limites définies en M6. Au-delà, **validation managériale requise** | Specs V1 M38, confirmé |
| **M38-10** | Un segment ou un score **n'engage jamais automatiquement une dépense** | Specs V1 M24, confirmé |
| **M38-11** | Tout avantage accordé automatiquement est **tracé et imputé** comme une opération financière | Tranché — [P7](../../00-vision/principes-directeurs.md#p7--largent-est-sacré) |

### Exécution et mesure

| # | Règle | Source |
|---|---|---|
| **M38-12** | Les envois consomment le **quota de notifications du groupe** | Tranché — [D-016](../../00-vision/journal-decisions.md#d-016--les-quotas-de-notifications-et-de-stockage-sont-globaux-au-groupe) |
| **M38-13** | Les résultats — ouverture, conversion — alimentent le reporting | Specs V1 M38, confirmé |
| **M38-14** | Un envoi marketing est **journalisé** avec son contenu rendu | Déduit de [M41-Q4](M41-notifications.md#zones-ouvertes), à valider |

---

## Données manipulées

| Entité | Rôle |
|---|---|
| **Segment** | Regroupement dynamique de clients selon des critères |
| **Workflow marketing** | Condition, délai, action, état |
| **Campagne** | Envoi ciblé, ponctuel ou récurrent |
| **Coupon** | Offre promotionnelle nominative ou générique |
| **Résultat** | Mesure d'ouverture, de clic, de conversion |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M38 ← M24 | CRM | Segments, scores, **consentement** |
| M38 → M41 | Notifications | Canaux d'envoi, quota |
| M38 ← M26 | Fidélité | Niveau et solde déclenchant une action |
| M38 ← M6 | Configuration | Limites d'avantage financier, modèles de communication |
| M38 → M8 | Tarification | Codes promotionnels |
| M38 → M30 | Facturation | Imputation d'un avantage accordé |
| M38 → M40 | Décisionnel | Performance des campagnes |

---

## Comportement hors-ligne

**Sans objet** — le module est différé, et son exécution est serveur par nature.

---

## Écarts avec le code actuel

> **Le module n'existe pas — c'est conforme à la décision de report.**

Ce qui doit être suivi n'est pas son absence, mais les **prérequis** qui conditionnent sa réactivation :

| # | Prérequis non satisfait | Module porteur |
|---|---|---|
| **M38-É1** | Segments dynamiques non calculés | [M24-É9](M24-crm-cdp.md#écarts-avec-le-code-actuel) |
| **M38-É2** | Aucun canal de communication externe | [M41-É1](M41-notifications.md#écarts-avec-le-code-actuel) |
| **M38-É3** | Consentement enregistré mais **non exploité** : rien ne vérifie qu'un envoi est autorisé | [M24](M24-crm-cdp.md) |
| **M38-É4** | Aucun lien entre envois et quota | [M41-É4](M41-notifications.md#écarts-avec-le-code-actuel) |
| **M38-É5** | Aucun seuil de validation sur les avantages financiers | [M4-É6](M04-administration-securite.md#écarts-avec-le-code-actuel) |

**Ce qui existe** : les **codes promotionnels** (M8) constituent la brique la plus proche. Ils peuvent servir une action marketing manuelle sans attendre M38.

---

## Zones ouvertes

**Q1 — Par quel canal, sur le marché cible ?** Le courriel suppose une adresse et une habitude de consultation ; **WhatsApp est probablement le canal le plus efficace**, mais il est encadré par des règles propres — modèles pré-approuvés, fenêtres de contact, coût par message. *Ma recommandation : concevoir M41 en tenant compte de ces contraintes dès maintenant, même sans construire M38.* Les ignorer obligerait à reprendre M41.

**Q2 — Quand reconsidérer le report ?** *Ma recommandation : quand deux conditions sont réunies — un historique d'au moins une saison complète sur plusieurs établissements, et M41 doté d'au moins un canal externe.* Avant, une campagne automatisée s'adresserait à trop peu de monde pour valoir son coût de construction.

**Q3 — L'action marketing la plus rentable est-elle vraiment automatisée ?** Sur un marché où la relation est physique, un appel du chef de réception à un client fidèle vaut probablement mieux qu'un message automatique. *Ma position : la première fonction utile n'est pas la campagne, c'est **l'alerte interne** — signaler à la réception qu'un client à forte valeur arrive, ou qu'un habitué n'est pas revenu depuis longtemps.* Cela relève de M41, existe déjà conceptuellement, et ne demande aucun consentement marketing.
