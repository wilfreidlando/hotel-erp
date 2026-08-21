# ADR-0056 — Accès support éditeur — design projet (A7)

> **Statut** : Documenté · **Date** : 21 août 2026
> **Écart de référence** : permissions.md §8, P-É3, D-008, D-012, **D-045**
> **Périmètre** : `hotel-erp-api` + `hotel-erp-web`

---

## 1. Contexte

L'accès support de l'éditeur aux données d'exploitation d'un établissement est encadré par les règles S1–S4 et A11–A15 depuis la session documentaire du 8 août 2026. Ces règles définissent un mécanisme d'**habilitation temporaire** accordée par le client, limitée à 24 h, lecture seule, tracée et visible de l'établissement.

Deux décisions ultérieures ont fait évoluer le cadre :

| Décision | Effet sur l'accès support |
|---|---|
| D-012 (8 août 2026) | Fixe les paramètres : 24 h, accord préalable, lecture seule, pas d'usurpation |
| **D-045 (11 août 2026)** | **Supersede D-012.** Tranche que l'éditeur n'a **aucun mécanisme technique** d'accès aux données d'exploitation d'un établissement — ni bypass permanent, ni habilitation temporaire. Le client crée un compte temporaire et transmet les accès à l'intervenant support. |

**Conséquence pour ce document** : le design projeté ci-dessous décrit ce qui serait nécessaire pour implémenter les règles S1–S4 / A11–A15 / D-012. Toutefois, D-045 rend ce design **non applicable** en l'état — il est documenté pour archive et pour明确的e la dette si une future décision inversait D-045.

L'écart P-É3 (bypass global permanent, sans motif, sans durée, invisible client) a été résolu par le retrait pur et simple du mécanisme (D-045), **pas** par sa mise en conformité avec S1–S4.

---

## 2. Options considérées

### Option A — Habilitation temporaire encadrée (S1–S4 / A11–A15)

**Description** : Un compte éditeur demande un accès à un établissement ; le client approuve via son portail ; une habilitation temporaire `SupportGrant` est créée, expirant à 24 h par défaut ; l'intervenant éditeur exerce l'accès sous sa propre identité avec les permissions de lecture du rôle `support_platform`仅限于该机构.

**Avantages** :
- Mise en œuvre exacte des règles documentées (S1–S4, A11–A15, D-012)
- L'établissement garde le contrôle (accord préalable, visibilité, révocation)
- Traçabilité complète

**Inconvénients** :
- Complexité significative : nouveau modèle, nouveau flux, nouvelle UI
- Risque de contournement si mal implémenté (l'histoire du code montre ce risque)
- L'intervenant éditeur n'a pas accès à toutes les données nécessaires pour un diagnostic complet (lecture seule)

**Décision** : Retenue par D-008/D-012, **rejetée** par D-045.

### Option B — Aucun mécanisme d'accès éditeur (D-045)

**Description** : L'éditeur ne dispose d'aucun accès technique aux données d'exploitation. Pour obtenir de l'aide, le client crée un compte utilisateur temporaire dans son établissement et transmet les identifiants à l'intervenant.

**Avantages** :
- Cloisonnement absolu — aucun risque de contournement technique
- Simplicité radicale côté plateforme
- Le client maîtrise complètement qui accède à quoi et quand

**Inconvénients** :
- Le client doit être disponible et compétent pour créer le compte temporaire
- Pas de vue centralisée côté éditeur sur les accès en cours
- Délai potentiel en cas d'incident bloquant (cf. "reste ouvert" de D-045)

**Décision** : **Retenue** par D-045. C'est l'état acté du système.

---

## 3. Design proposé pour Option A (archivisé — non implémenté)

*Cette section documente le design qui aurait été nécessaire pour Option A, tel que prescrit par S1–S4 / A11–A15 / D-012. Conservé pour référence si une future révision de D-045 réactivait le besoin.*

### 3.1 Schéma de base

```sql
CREATE TABLE support_access_grants (
    id              UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    establishment_id UUID NOT NULL REFERENCES establishments(id),
    platform_user_id  UUID NOT NULL REFERENCES users(id),  -- l'intervenant éditeur
    support_ticket_id UUID,                                -- motif lié
    granted_by        UUID NOT NULL REFERENCES users(id),  -- qui a approuvé côté établissement
    granted_at        TIMESTAMPTZ NOT NULL DEFAULT now(),
    expires_at        TIMESTAMPTZ NOT NULL DEFAULT (now() + INTERVAL '24 hours'),
    revoked_at        TIMESTAMPTZ,
    revoked_by        UUID REFERENCES users(id),
    revoke_reason     TEXT,
    emergency_opened  BOOLEAN NOT NULL DEFAULT false,    -- S1/urgent sans accord préalable
    client_notified_at TIMESTAMPTZ,                       -- S4
    created_at        TIMESTAMPTZ NOT NULL DEFAULT now(),
    updated_at        TIMESTAMPTZ NOT NULL DEFAULT now()
);

-- Chaque consultation porte sa trace
CREATE TABLE support_access_logs (
    id              UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    grant_id        UUID NOT NULL REFERENCES support_access_grants(id),
    user_id         UUID NOT NULL REFERENCES users(id),     -- l'intervenant (toujours sa propre identité, A14)
    action          TEXT NOT NULL,                         -- 'read', 'list', 'export'
    resource_type   TEXT,                                  -- 'Reservation', 'Folio', 'Client', ...
    resource_id     UUID,
    performed_at     TIMESTAMPTZ NOT NULL DEFAULT now(),
    ip_address      INET,
    user_agent      TEXT
);
```

### 3.2 Flux d'octroi

```
1. Intervenant éditeur ouvre un ticket support (support_ticket_id)
2. Système envoie une demande d'accès à l'établissement (notification)
3. Responsable établissement approuve ou refuse
   → Refus : demande fermée, logué
   → Approbation : SupportGrant créé, expires_at = now + 24h
4. Notification envoyée au client (S4) avec lien de révocation
5. Si urgence (incident bloquant avéré) :
   → Super Admin seul peut ouvrir sans accord préalable
   → Notification immédiate + motif obligatoire
   → Client notifié dès l'ouverture
```

### 3.3 Flux d'exercice

```
1. Intervenant éditeur se connecte à son portail standard
2. L'habilitation temporaire sur l'établissement apparaît comme contexte switchable
3. L'API vérifie : grant existe AND NOT revoked AND NOT expired AND platform_user_id = current_user
4. Chaque consultation，写入 support_access_logs avec identité éditeur (A14)
5. Accès aux données仅限于 les permissions du rôle support_platform
6. Aucune action d'écriture (A13) — les routes d'écriture refusent même si le grant est valide
```

### 3.4 Points d'intégration

| Composant | Modification nécessaire |
|---|---|
| `ScopeToCurrentEstablishment` | Ajouter SupportGrant comme exception listée (audit-grant-id) |
| `PermissionChecker` | Croiser avec les permissions du grant (lecture seule forcée) |
| `RequirePermission` middleware | Pas de changement — le grant donne accès à l'établissement, le RBAC gère les permissions |
| Écran portail éditeur | Liste des grants en cours par établissement, bouton "demander accès" |
| Écran portail établissement | Approval UI, historique des accès, bouton "révoquer" |
| Notification | Canal établi (M41) pour la demande et la notification de clôture |

### 3.5 UI

**Côté éditeur** :
- Bouton "Demander un accès support" sur la fiche établissement (uniquement pour `support_platform` et `super_admin`)
- Liste des accès en cours avec timer d'expiration
- Historique des accès passés

**Côté établissement** :
- Notification de demande avec contexte (ticket lié, motif, intervenant)
- Écran "Accès support" dans les paramètres : qui a accédé, quand, à quoi
- Bouton révocation immédiate

---

## 4. Pourquoi ce design n'est pas implémenté (D-045)

D-045 (11 août 2026) a tranché que le contournement, même encadré, n'est pas souhaité. Les raisons explicites :

1. **Le cloisonnement est structurel, pas conventionnel** — un mécanisme qui permet quand même à l'éditeur d'y accéder est un risque par construction.
2. **Le client crée le compte temporaire** — l'intervenant travaille sous une identité établissement ordinaire, avec les droits que le client a définis.
3. **Aucune exception techniquement Justified** — D-045 note que si l'établissement a un problème, c'est à l'établissement de créer le compte temporaire.

---

## 5. Conséquences de D-045 sur l'écart P-É3

| Avant D-045 | Après D-045 |
|---|---|
| Bypass global permanent (`is_platform_admin`) | Bypass retiré du code |
| Aucune traçabilité côté client | Pas de traçabilité éditeur — le mécanisme n'existe plus |
| Risque d'usurpation (A14 non respecté) | Usurpation impossible — l'éditeur n'a pas accès |

**Écart résiduel** : P-É4 (usurpation d'identité) est résolu par D-045 — le mécanisme qui permettait d'agir sous l'identité du client a été retiré. P-É3 l'est aussi par le retrait du bypass.

---

## 6. Documents liés

- [D-045](../00-vision/journal-decisions.md#d-045) — L'éditeur n'a aucun mécanisme d'accès à l'exploitation
- [D-012](../00-vision/journal-decisions.md#d-012) — Paramètres de l'accès support (superseded)
- [D-008](../00-vision/journal-decisions.md#d-008) — Cadre initial de l'accès support (superseded)
- [permissions.md §8](../02-architecture/permissions.md#8-laccès-support-de-léditeur) — Règles S1–S4, A11–A15 (informatives après D-045)
- [ADR-0033](../decisions/0033-tenant-global-scopes.md) — Exception `SupportGrant` dans les global scopes (à supprimer si le mécanisme n'est jamais réactivé)
