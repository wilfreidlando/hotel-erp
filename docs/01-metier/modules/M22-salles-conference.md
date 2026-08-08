# M22 — Salles de conférence

> **Statut** : lot 12 — soumis à validation
> **Prérequis** : [M23](M23-evenements.md), [M13](M13-sales-crm.md), [M30](M30-facturation.md) *(lot 14)*

---

## Objectif

> Vendre un espace, sa configuration et son équipement sur un créneau — **et libérer ce qui n'est pas confirmé**.

## Niveaux concernés

**Établissement uniquement.** Un contrat-cadre d'entreprise portant sur des salles dans plusieurs établissements reste un objet M12 de niveau groupe.

---

## Règles métier

### Réservation

| # | Règle | Source |
|---|---|---|
| **M22-1** | La disponibilité des salles est visible sur un calendrier | Specs V1 M22, confirmé |
| **M22-2** | Une réservation porte une **configuration de salle** — théâtre, en U, banquet — et le **matériel requis** | Specs V1 M22, confirmé |
| **M22-3** | Une demande est qualifiée sur cinq dimensions : dates, disposition, effectif, matériel, restauration | Specs V1 M22, confirmé |
| **M22-4** | Une salle bloquée sur un **devis non confirmé** est **libérée automatiquement** après un délai paramétrable | Specs V1 M22, confirmé |
| **M22-5** | Le temps de **montage et de démontage** fait partie de l'occupation de la salle, même s'il n'est pas facturé | Déduit du métier, à valider — voir Q1 |
| **M22-6** | Une salle ne peut accueillir deux réservations qui se chevauchent, temps de montage inclus | Déduit de M22-5, à valider |

### Prestations et facturation

| # | Règle | Source |
|---|---|---|
| **M22-7** | Les **pauses café et prestations annexes** sont vendues avec la salle | Specs V1 M22, confirmé |
| **M22-8** | Un **devis** est émis, puis la salle est bloquée après validation | Specs V1 M22, confirmé |
| **M22-9** | La prestation réalisée est facturée **avec le détail des services associés** | Specs V1 M22, confirmé |
| **M22-10** | La facturation se fait au client organisateur, résident ou non, ou sur un **compte débiteur** d'entreprise | Déduit de [M12-11](M12-gestion-commerciale.md#compte-débiteur), à valider |

---

## Données manipulées

| Entité | Rôle |
|---|---|
| **Salle** | Espace : capacité par configuration, équipement fixe, tarifs |
| **Configuration** | Disposition possible et sa capacité associée |
| **Réservation de salle** | Créneau, configuration, effectif, matériel, état |
| **Matériel** | Équipement mobile affecté à une réservation |
| **Prestation annexe** | Pause café, restauration, technique |

---

## Liaisons

| Sens | Module | Ce qui circule |
|---|---|---|
| M22 → M23 | Événements | Salle rattachée à un événement |
| M22 ← M13 | Sales CRM | Devis et contrat pour les demandes importantes |
| M22 → M19 | Point de vente | Pauses café et restauration |
| M22 → M30 | Facturation | Facturation détaillée de la prestation |
| M22 → M12 | Gestion commerciale | Facturation sur compte débiteur d'entreprise |
| M22 → M15 | Housekeeping | Remise en état de la salle |
| M22 → M16 | Maintenance | Panne d'équipement |
| M22 → M41 | Notifications | Devis à relancer · salle à préparer |
| M22 → M40 | BI | Taux d'occupation des salles, chiffre d'affaires MICE |

---

## Comportement hors-ligne

**En ligne strictement.**

**Justification** : une salle est une **ressource partagée** dont la réservation se fait depuis un poste commercial, à l'avance, sans urgence de terrain. Le risque de double réservation en mode hors-ligne dépasserait de loin le bénéfice.

**Ce qui doit descendre en lecture** : le planning du jour, pour que l'équipe technique sache quelle salle préparer et dans quelle configuration — y compris pendant une coupure.

---

## Rôles et permissions

| Action | Qui |
|---|---|
| Consulter le calendrier | Commercial, réception, technique |
| Réserver une salle | Commercial, chef de réception |
| Émettre un devis | Commercial |
| Confirmer et bloquer | Commercial, après validation client |
| Préparer la salle | Technique, housekeeping |
| Facturer | Comptabilité, réception |
| Définir salles, configurations et tarifs | Administrateur d'établissement |

---

## Écarts avec le code actuel

> **Le module existe à l'état de structure sans comportement** : les entités salle et réservation sont déclarées, mais **aucune action, aucun endpoint, aucun événement** ne les manipule.

| # | Écart | Gravité | Statut |
|---|---|---|---|
| **M22-É1** | **Aucune action ni endpoint** : les salles ne sont ni réservables, ni consultables. Le module est inerte | **Élevée** | Tranché — §Règles |
| **M22-É2** | Aucune **libération automatique** d'une salle bloquée sur devis non confirmé | **Élevée** | Tranché — M22-4 |
| **M22-É3** | Aucun contrôle de **chevauchement** de réservations | **Élevée** | Tranché — M22-6 |
| **M22-É4** | Aucune **configuration de salle** ni capacité associée | **Moyenne** | Tranché — M22-2 |
| **M22-É5** | Aucune prestation annexe, aucun devis, aucune facturation | **Élevée** | Tranché — M22-7 à M22-9 |
| **M22-É6** | Aucun temps de montage et de démontage | **Moyenne** | Tranché — M22-5 |

**Ce qui existe** : les entités **salle de conférence** et **réservation de salle** sont déclarées. C'est un point de départ de modélisation, rien de plus.

---

## Zones ouvertes

**Q1 — Le temps de montage est-il vendu ou seulement bloqué ?** Une salle réservée de 9 h à 17 h mobilise en réalité l'espace de 7 h à 19 h. *Ma recommandation : deux durées distinctes sur la réservation — la durée **facturée** et la durée **d'occupation** —, seule la seconde servant au contrôle de chevauchement.* Sans cette distinction, on vend une salle qu'on ne peut pas livrer.

**Q2 — Quelle priorité pour M22 et M23 ?** Ces deux modules servent la clientèle événementielle. Sur un marché où la clientèle institutionnelle et d'entreprise est déterminante, l'organisation de séminaires et de réceptions peut représenter une part significative du chiffre d'affaires — parfois davantage que l'hébergement seul. *Ma position : à évaluer sérieusement, ne pas les reléguer par défaut.* **À trancher avec ta connaissance du terrain.**

**Q3 — Une salle peut-elle être vendue à l'heure et à la journée ?** Les deux pratiques coexistent. *Ma recommandation : un tarif par unité de temps et un tarif forfaitaire journalier, l'établissement choisissant ce qu'il expose.*
