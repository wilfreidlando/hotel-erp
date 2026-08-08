# M39 — Gestion documentaire

> **Statut** : lot 8 — soumis à validation
> **Module socle** — **entièrement absent du code actuel**, alors que M14, M30 et M13 ne peuvent pas être finalisés sans lui

---

## Objectif

> Conserver, classer et retrouver tout document produit ou reçu par un établissement, **avec la garantie qu'un document réglementaire existe, est intègre et est conservé le temps exigé**.

## Niveaux concernés

| Niveau | Ce que le module y fait |
|---|---|
| **Établissement** | Tout : dépôt, classement, consultation, archivage, purge à échéance |
| **Groupe** | Contrats-cadres et modèles publiés uniquement. **Aucun document d'exploitation** |
| **Super Admin** | Suivi de la consommation du quota de stockage. **Aucun accès au contenu** |

---

## Règles métier

### Classement et rattachement

| # | Règle | Source |
|---|---|---|
| **M39-1** | Tout document est rattaché à **une entité** de la plateforme : un client hébergé, un séjour, une facture, un employé, un fournisseur, un contrat, un établissement | Specs V1 M39 + V2, confirmé |
| **M39-2** | Tout document appartient à **un établissement** et à lui seul | Tranché — [P1](../../00-vision/principes-directeurs.md#p1--létablissement-est-le-tenant) |
| **M39-3** | Un document porte une **catégorie** déterminant sa durée de conservation et ses droits d'accès | Specs V1 M39, confirmé |
| **M39-4** | Le classement est proposé automatiquement selon la catégorie et l'entité concernée | Specs V2 M39, confirmé |

### Conservation et cycle de vie

| # | Règle | Source |
|---|---|---|
| **M39-5** | Chaque catégorie porte une **durée légale de conservation**, paramétrée en M6 par pays d'exploitation | Specs V1 M39 + V3 §12.3, confirmé |
| **M39-6** | À l'approche de l'échéance, une **alerte** est générée. Le document n'est jamais supprimé sans décision | Specs V1 M39 + V2, confirmé |
| **M39-7** | Un document n'est **jamais supprimé physiquement** avant sa date d'échéance de conservation | Tranché — [P8](../../00-vision/principes-directeurs.md#p8--rien-ne-disparaît) |
| **M39-8** | Les documents d'identité des clients suivent les **mêmes règles** de protection et de durée que les autres données personnelles | Specs V1 M39, confirmé |
| **M39-9** | Une demande de droit à l'oubli entraîne la suppression ou l'anonymisation des documents identifiants, **sauf obligation légale de conservation** — litige, facture, pièce comptable | Tranché — déduit de M4-25 et M4-26 |

### Intégrité et valeur probante

| # | Règle | Source |
|---|---|---|
| **M39-10** | Un document déposé n'est **jamais modifié**. Une correction produit une nouvelle version, l'ancienne étant conservée | Tranché — [P8](../../00-vision/principes-directeurs.md#p8--rien-ne-disparaît) |
| **M39-11** | Tout dépôt, consultation et suppression est **journalisé** — auteur, date, document | Déduit de M4-20, à valider |
| **M39-12** | Les documents contenant des données personnelles sensibles — pièces d'identité, coordonnées bancaires — sont **chiffrés** | Specs V3 §12.2, confirmé |
| **M39-13** | Un document réglementaire généré (fiche de police, facture) est **immuable une fois émis** | Tranché — déduit de [ET-5](../niveau-etablissement/README.md#5-interdits-explicites) et M6-10 |

### Génération et signature

| # | Règle | Source |
|---|---|---|
| **M39-14** | La génération d'un document réglementaire s'appuie sur un **modèle** détenu par M6, dans la langue applicable | Specs V1 M6, confirmé |
| **M39-15** | Un document généré porte les **mentions réglementaires** correspondant au classement et au pays de l'établissement | Specs V1 M1, confirmé |
| **M39-16** | La signature électronique est une capacité fournie par M5, jamais implémentée ici | Specs V1 M39 + M5, confirmé |

### Hors-ligne

| # | Règle | Source |
|---|---|---|
| **M39-17** | La **capture** d'un document au cours d'une opération hors-ligne — photographie d'une pièce d'identité au check-in — est possible. Le document est conservé localement et déposé à la reconnexion | Tranché — [O12](../../02-architecture/offline-powersync.md#72-les-documents-capturés-hors-ligne) |
| **M39-18** | Un document capturé hors-ligne relève de la **file d'attente** : jamais purgé, jamais perdu, chiffré localement | Tranché — [O1](../../02-architecture/offline-powersync.md#2-les-deux-flux-à-ne-jamais-confondre), O12 |
| **M39-19** | La révocation d'un terminal **détruit** les documents capturés non encore déposés, avec le reste de ses données locales | Tranché — [ET-18](../niveau-etablissement/README.md#terminaux) |

---

## Documents attendus par module

Ce tableau justifie le caractère socle du module : sans lui, cinq modules ne peuvent pas être finalisés.

| Document | Module producteur | Contrainte particulière |
|---|---|---|
| **Fiche de police** | M14 Check-in | **Obligatoire et réglementée.** Générée au check-in, y compris hors-ligne |
| **Pièce d'identité du client** | M14 Check-in | Capturée hors-ligne. Chiffrée. Durée de conservation encadrée |
| **Facture, avoir, proforma** | M30 Facturation | Immuable une fois émise. Numérotation sans trou |
| **Contrat commercial signé** | M13 Sales CRM | Signature électronique. Valeur probante |
| **Bon de commande, facture fournisseur** | M33 Achats | Pièce du contrôle des trois voies |
| **Pièce comptable** | M32 Comptabilité | Durée de conservation légale longue |
| **Contrat de travail, document RH** | M35 RH | Confidentialité renforcée |
| **Justificatif de certification** | M37 RSE | Doit être valide et à jour |
| **Photo d'incident ou de dégât** | M16, M28, M36 | Capturée sur le terrain, souvent hors-ligne |

---

## Données manipulées

| Entité | Rôle |
|---|---|
| **Document** | Fichier classé : catégorie, entité rattachée, date de dépôt, échéance de conservation, empreinte d'intégrité |
| **Catégorie documentaire** | Type déterminant la durée de conservation et les droits d'accès |
| **Version** | État antérieur conservé d'un document corrigé |
| **Trace d'accès** | Qui a déposé, consulté ou supprimé, et quand |
| **Alerte d'échéance** | Document arrivant au terme de sa durée de conservation |
| **Capture en attente** | Document produit hors-ligne, non encore déposé |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M39 ← M14 | Check-in/out | Fiche de police, pièce d'identité |
| M39 ← M30 | Facturation | Factures, avoirs, proformas |
| M39 ← M13 | Sales CRM | Devis, contrats signés |
| M39 ← M33 | Achats | Bons de commande, factures fournisseurs |
| M39 ← M32 | Comptabilité | Pièces comptables |
| M39 ← M35 | RH | Contrats, documents du personnel |
| M39 ← M16, M28, M36 | Terrain | Photographies d'incidents et de dégâts |
| M39 ← M6 | Configuration | Modèles de génération, durées de conservation |
| M39 → M5 | Intégrations | Signature électronique |
| M39 → M4 | Sécurité | Droits d'accès, traitement des demandes RGPD |
| M39 → M7 | Abonnements | Consommation du quota de stockage |
| M39 → M41 | Notifications | Alertes d'échéance de conservation |

---

## Comportement hors-ligne

**Capture hors-ligne, gestion en ligne.**

| Fonction | Mode | Pourquoi |
|---|---|---|
| Capturer un document au cours d'une opération terrain | **Hors-ligne** | Un check-in pendant une coupure exige la pièce d'identité et la fiche de police |
| Générer un document réglementaire depuis un modèle local | **Hors-ligne** | Une facture émise hors-ligne doit être remise au client |
| Déposer, classer, consulter le fonds documentaire | **En ligne** | Usage de back-office, sans urgence |
| Purger à échéance | **En ligne** | Opération irréversible |

**Le point critique** : un document capturé hors-ligne est une donnée personnelle sensible stockée sur une tablette. Il relève de la file d'attente — donc jamais purgé — **et** doit être chiffré localement et détruit à la révocation du terminal. Ces trois exigences se combinent, elles ne se remplacent pas.

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Déposer un document | Selon la catégorie : réception, comptabilité, RH, technique |
| Consulter un document | Selon la catégorie et le rattachement — un document RH n'est pas visible de la réception |
| Consulter une pièce d'identité client | Rôle habilité uniquement — **action sensible journalisée** |
| Supprimer avant échéance | **Personne** |
| Traiter une purge à échéance | Rôle de conformité désigné |
| Consulter le quota de stockage | Responsable de groupe, éditeur |

---

## Écarts avec le code actuel

> **Le module n'existe pas.** Aucun domaine, aucune table de documents. Seuls existent les *modèles* de documents et les *séquences de numérotation*, qui relèvent de M6.

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M39-É1** | **Aucun stockage documentaire.** Ni dépôt, ni classement, ni consultation, ni rattachement à une entité | **Élevée** | Tranché — M39-1 |
| **M39-É2** | **La fiche de police n'a nulle part où exister.** Or elle est réglementairement obligatoire à chaque check-in | **Élevée** | Tranché — M39-13 |
| **M39-É3** | Aucune génération de facture en document opposable. Le module de génération de documents n'est pas installé | **Élevée** | Tranché — M39-14 |
| **M39-É4** | Aucune notion de **durée de conservation** ni d'alerte d'échéance | **Élevée** | Tranché — M39-5, M39-6 |
| **M39-É5** | Aucune capture de document hors-ligne | **Moyenne** | Tranché — M39-17 |
| **M39-É6** | Aucune consommation du quota de stockage, alors que le plan en porte un | **Moyenne** | Tranché — M39 → M7 |
| **M39-É7** | Aucune trace des consultations de documents sensibles | **Moyenne** | Tranché — M39-11 |

**Conséquence à retenir** : trois modules parmi les plus critiques — M14 check-in, M30 facturation, M13 contractualisation — **ne peuvent pas être finalisés** tant que M39 n'existe pas. C'est ce qui en fait un module socle et non un module de confort.

---

## Zones ouvertes

**Q1 — Quelles catégories documentaires, et quelles durées ?** M39-5 renvoie au paramétrage M6 et aux durées légales du pays. La liste des catégories et leurs durées par défaut au Cameroun doivent être **vérifiées auprès d'un juriste local** ([D-027](../../00-vision/journal-decisions.md#d-027--premier-marché--le-cameroun)).

**Q2 — La fiche de police est-elle transmise à une autorité ?** Les specs prévoient sa génération et sa conservation. Si une transmission est exigée, elle relève de M5 et change la nature du module. **À vérifier localement.**

**Q3 — Quelle valeur probante attend-on d'un document ?** Simple conservation, empreinte d'intégrité, horodatage qualifié, archivage à valeur probante ? Le niveau d'exigence détermine la complexité. *Ma recommandation : empreinte d'intégrité et journal d'accès dès le départ ; l'archivage qualifié seulement si une obligation légale l'impose.*

**Q4 — Combien de temps un document capturé hors-ligne peut-il rester sur un terminal ?** M39-18 dit « jusqu'à dépôt ». Une pièce d'identité non déposée depuis une semaine sur une tablette est un risque. *Ma recommandation : alerte à l'établissement dès 48 h sans dépôt, sans jamais supprimer la capture.*
