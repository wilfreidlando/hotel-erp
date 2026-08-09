/**
 * Module "Groupe" — portail siège client.
 *
 * Types échangés avec les routes `/api/v1/group/*` :
 *   - `/group/auth/login`, `/group/auth/me`, `/group/auth/logout`
 *   - `/group/me` (GET/PATCH) — identité juridique
 *   - `/group/dashboard` (GET) — consolidation inter-établissements
 *   - `/group/establishments`, `/group/brands`, `/group/members`, …
 *
 * **Source de vérité : backend.** Les noms et la nullabilité suivent la
 * forme du fil (cf. `hotel-erp-api/app/Http/Resources/Establishment/`,
 * `…/Auth/GroupAuthController.php`, `…/Group/GroupDashboardController.php`).
 *
 * Cf. ADR-0031 (trois portails structurellement séparés) et
 * `docs/01-metier/niveau-groupe/README.md` §4.B (ce que le groupe
 * consulte, jamais possédé).
 */

import type { ISODateString, UUID } from "./common";

// ---------------------------------------------------------------------------
// Identité portail groupe — portée par l'utilisateur authentifié
// ---------------------------------------------------------------------------

/**
 * Forme exacte de la réponse à `POST /api/v1/group/auth/login`.
 *
 * Différences avec l'enveloppe d'auth établissement (`LoginResponse`):
 *   - `data.token` est imbriqué, pas dans `meta.token` ;
 *   - `data.portal` est figé à `"group"` ;
 *   - `meta.redirect_to` est explicite et vaut `"/group"`.
 */
export interface GroupLoginResponse {
  data: {
    token: string;
    portal: "group";
    user: {
      id: UUID;
      email: string;
      is_platform_admin: false;
      group_id: UUID | null;
    };
  };
  meta: {
    redirect_to: "/group";
    request_id?: string;
    server_time?: ISODateString;
  };
}

/**
 * Réponse à `GET /api/v1/group/auth/me`.
 *
 * Différent de `User` (auth établissement) : aucun rôle
 * `establishment`, aucun `vendor_role`. Le rattachement est résolu
 * côté serveur par `EnsureGroupContext` à partir de l'utilisateur.
 */
export interface GroupMe {
  id: UUID;
  email: string;
  portal: "group";
  group_id: UUID | null;
}

// ---------------------------------------------------------------------------
// Identité juridique du groupe — lue / éditée via `/group/me`
// ---------------------------------------------------------------------------

/**
 * Forme exacte du `data` renvoyé par `GET /api/v1/group/me`.
 *
 * Le contrôleur retourne le modèle `Group` brut via
 * `GroupResource` (cf. `app/Http/Resources/Establishment/GroupResource.php`).
 * On ne ré-exporte pas `Group` depuis `./establishment` ici pour ne pas
 * transporter de champs qui n'existent pas dans ce contexte
 * (`brands_count`, `establishments_count`, `brands`).
 */
export interface GroupProfile {
  id: UUID;
  name: string;
  legal_name: string | null;
  tax_id: string | null;
  country_code: string | null;
  status: "active" | "paused" | "archived";
  settings: Record<string, unknown> | null;
  created_at: ISODateString;
  updated_at: ISODateString;
}

/**
 * Forme exacte du payload de `PATCH /api/v1/group/me`.
 *
 * Le contrôleur n'accepte que ces quatre champs — `status` n'est PAS
 * modifiable par le portail groupe (cf. `api.group.php` lignes 75-84).
 */
export interface UpdateGroupProfileInput {
  name?: string;
  legal_name?: string | null;
  tax_id?: string | null;
  country_code?: string | null;
}