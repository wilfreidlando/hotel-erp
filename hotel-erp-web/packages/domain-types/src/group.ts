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

// ---------------------------------------------------------------------------
// Établissements du groupe — vus par le portail groupe
// ---------------------------------------------------------------------------
//
// Source : `api.group.php` lignes 103-107 (routes CRUD) +
// `Api/V1/Establishment/EstablishmentController` (méthodes).
//
// ⚠️ **Ces écrans ne sont PAS une vue fusionnée inter-périmètres**
// (A18). Le portail groupe liste les établissements du groupe comme
// le groupe les connaît ; pour exploiter un établissement, l'écran
// renvoie vers le portail établissement.

export interface GroupEstablishment {
  id: UUID;
  name: string;
  legal_name: string | null;
  tax_id: string | null;
  country_code: string | null;
  currency: string;
  timezone: string | null;
  star_rating: number | null;
  category: string | null;
  brand_id: UUID | null;
  group_id: UUID;
  /**
   * GR-4 : un établissement créé au-delà du premier d'un groupe naît
   * `pending_validation` — en attente d'approbation de l'éditeur
   * avant toute exploitation (I-GR8). `rejected` est le pendant d'un
   * refus motivé (§10 « Éditeur → Groupe »). Noms alignés sur
   * `Establishment::STATUS_*` côté backend (GR-É12, 21 août 2026 —
   * vérifié dans `app/Domain/Establishment/Models/Establishment.php`,
   * ne pas deviner).
   */
  status: "draft" | "pending_validation" | "active" | "paused" | "rejected" | "archived";
  check_in_time: string | null;
  check_out_time: string | null;
  settings: Record<string, unknown> | null;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export interface GroupEstablishmentSummary {
  id: UUID;
  name: string;
  /**
   * GR-4 : un établissement créé au-delà du premier d'un groupe naît
   * `pending_validation` — en attente d'approbation de l'éditeur
   * avant toute exploitation (I-GR8). `rejected` est le pendant d'un
   * refus motivé (§10 « Éditeur → Groupe »). Noms alignés sur
   * `Establishment::STATUS_*` côté backend (GR-É12, 21 août 2026 —
   * vérifié dans `app/Domain/Establishment/Models/Establishment.php`,
   * ne pas deviner).
   */
  status: "draft" | "pending_validation" | "active" | "paused" | "rejected" | "archived";
  country_code: string | null;
  brand_id: UUID | null;
  brand_name: string | null;
  room_count: number | null;
  created_at: ISODateString;
}

export type CreateGroupEstablishmentInput = {
  name: string;
  legal_name?: string | null;
  tax_id?: string | null;
  country_code: string;
  currency: string;
  timezone?: string | null;
  star_rating?: number | null;
  category?: string | null;
  brand_id?: UUID | null;
  address?: Record<string, unknown> | null;
  coordinates?: Record<string, unknown> | null;
  check_in_time?: string | null;
  check_out_time?: string | null;
  settings?: Record<string, unknown> | null;
  plan_code?: "starter" | "professional" | "enterprise" | null;
};

export type UpdateGroupEstablishmentInput = Partial<CreateGroupEstablishmentInput>;

/**
 * Forme exacte de la réponse à `POST /api/v1/group/establishments/add-hotel`
 * (`EstablishmentController::addHotel`, GR-3/GR-4/M7-3/M7-13) — le
 * SEUL point d'entrée qui vérifie le quota d'établissements de la
 * souscription du groupe et provisionne l'essai. Ne pas confondre
 * avec `createEstablishment` (`POST /group/establishments`), qui ne
 * fait ni l'un ni l'autre et ne doit plus être utilisé pour créer un
 * établissement depuis le portail groupe (GR-É12, 21 août 2026).
 */
export interface AddHotelToGroupResult {
  establishment: GroupEstablishment;
  subscription: {
    id: UUID;
    status: string;
    trial_ends_at: ISODateString | null;
  };
  plan: {
    id: UUID;
    code: string;
    name: string;
    trial_days: number;
    included_establishments: number | null;
  };
}

// ---------------------------------------------------------------------------
// Désignation et révocation du directeur d'établissement (GR-4bis, D-020)
// Source : `GroupDirectorController` + `UserRole` (modèle brut, sans
// Resource — cf. le contrôleur, `response()->json(['data' => $pivot])`).
//
// Chantier 7 (23 août 2026, GR-É14bis) — `index()`/`revoke()` ajoutés,
// symétriques à `designate()`. `DirectorListItem` reflète `index()`, qui
// joint utilisateur + établissement en une seule requête (évite le N+1
// qui avait fait renoncer à afficher le directeur en poste le 21 août).
// ---------------------------------------------------------------------------

export interface DesignateDirectorInput {
  email: string;
}

export interface DirectorAssignment {
  id: UUID;
  user_id: UUID;
  role_id: UUID;
  establishment_id: UUID;
  granted_at: ISODateString | null;
  granted_by: UUID | null;
  revoked_at: ISODateString | null;
  revoked_by: UUID | null;
}

export interface DirectorListItem {
  id: UUID;
  user_id: UUID;
  establishment_id: UUID;
  granted_at: ISODateString | null;
  user: { id: UUID; name: string; email: string };
  establishment: { id: UUID; name: string };
}

// ---------------------------------------------------------------------------
// Marques du groupe — attribut de regroupement (D-006)
// ---------------------------------------------------------------------------

export interface GroupBrand {
  id: UUID;
  group_id: UUID;
  name: string;
  slug: string | null;
  description: string | null;
  charter: {
    primary_color: string | null;
    secondary_color: string | null;
    typography: string | null;
  } | null;
  status: "active" | "paused" | "archived";
  establishment_count: number | null;
  created_at: ISODateString;
  updated_at: ISODateString;
}

export type CreateGroupBrandInput = {
  name: string;
  slug?: string | null;
  description?: string | null;
  charter?: GroupBrand["charter"];
};

export type UpdateGroupBrandInput = Partial<CreateGroupBrandInput>;

// ---------------------------------------------------------------------------
// Rattachements utilisateur-groupe (RH groupe, collaborateurs mutualisés)
// Source : `GroupMemberController` + `UserEstablishmentGroup` pivot.
// ---------------------------------------------------------------------------

// Source d'autorité : `App\Domain\Identity\Enums\GroupRole` (backend).
// Corrigé le 21 août 2026 (audit sécurité portail groupe, GR-É17) :
// trois des cinq slugs envoyés par le front ne correspondaient à
// AUCUNE valeur de l'enum backend (`Rule::enum(GroupRole::class)`
// rejetait la requête en 422) — `responsable_groupe`, `rh_groupe` et
// `lecteur_groupe` n'existent pas côté serveur. Le catalogue backend
// fait foi ; on aligne le front dessus, jamais l'inverse.
export type GroupRoleSlug =
  | "group_admin"
  | "controleur_gestion_groupe"
  | "revenue_manager_groupe"
  | "responsable_rh_groupe"
  | "lecteur_consolide";

export interface GroupMember {
  id: UUID;
  user_id: UUID;
  group_id: UUID;
  role_slug: GroupRoleSlug | string;
  /** Email dénormalisé côté ressource pour éviter un second fetch. */
  email: string | null;
  joined_at: ISODateString | null;
  granted_by: UUID | null;
  active: boolean;
  left_at: ISODateString | null;
  revoked_at: ISODateString | null;
  revoked_by: UUID | null;
  revoked_reason: string | null;
}

export interface AttachGroupMemberInput {
  email: string;
  role_slug: GroupRoleSlug | string;
}

// ---------------------------------------------------------------------------
// Rôles au périmètre groupe (catalogue + customs)
// Source : `GroupRoleController` + ADR-0032 §2.4.
// ---------------------------------------------------------------------------

export interface GroupRole {
  id: UUID;
  slug: string;
  name: string;
  description: string | null;
  scope: "group";
  is_custom: boolean;
  is_system: boolean;
  /** ADR-0059/D-076 — uniquement le rôle admin de groupe (group_admin). */
  is_protected: boolean;
  priority: number;
  permissions_count: number | null;
  owner_group_id: UUID | null;
  /** Chantier 26 : IDs des permissions du rôle, éager-chargés par
   *  `GET group/roles` — évite un GET par rôle côté front. */
  permissions?: { id: UUID }[];
  created_at: ISODateString;
  updated_at: ISODateString;
}

export interface GroupRolePermission {
  id: UUID;
  slug: string;
  name: string;
  group: string | null;
}

export interface CreateGroupRoleInput {
  name: string;
  description?: string | null;
  priority?: number;
  /** Slug d'un rôle catalogue dont hériter les permissions. */
  base_on_slug?: string | null;
  /** Composition libre à la création (D-046). */
  add_permissions?: string[];
  remove_permissions?: string[];
}

export interface UpdateGroupRolePermissionsInput {
  /** Permissions à ajouter au rôle. */
  add?: string[];
  /** Permissions à retirer. */
  remove?: string[];
}

// ---------------------------------------------------------------------------
// Souscription (état actuel + actions)
// C-1 (9 août) corrigé le 11 août : SA-É1 a rattaché la souscription au
// groupe (D-007, SA-2) ; `SubscriptionController::show` résout
// `X-Group-Id` en priorité. `GET /group/subscription` renvoie
// désormais une souscription valide.
// ---------------------------------------------------------------------------

export interface GroupSubscription {
  id: UUID;
  group_id: UUID | null;
  status: "active" | "trialing" | "suspended" | "cancelled";
  plan: import("./subscription").SubscriptionPlan | null;
  trial_ends_at: ISODateString | null;
  current_period_ends_at: ISODateString | null;
  // Une baisse de forfait (SA-5) se programme pour la prochaine
  // échéance plutôt que de s'appliquer immédiatement — `pending_plan`
  // porte alors le plan cible. Il n'existe pas de "résiliation
  // programmée" côté backend : CancelSubscriptionAction résilie
  // immédiatement (pas de champ cancel_at_period_end réel).
  pending_plan: import("./subscription").SubscriptionPlan | null;
  pending_change_at: ISODateString | null;
  suspended_at: ISODateString | null;
  suspension_reason: string | null;
}

