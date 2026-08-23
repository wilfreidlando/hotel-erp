/**
 * Module "Groupe" (siège client) — client HTTP du portail `/api/v1/group/*`.
 *
 * Source : `hotel-erp-api/routes/api.group.php`. Tous les endpoints
 * listés ici sont **structurellement séparés** du portail établissement
 * (cf. ADR-0031) — un token Sanctum émis ici ne donne aucun accès à
 * l'exploitation d'un hôtel (P4, G3).
 *
 * ⚠️ **Aucune méthode de ce client ne porte d'identifiant de groupe en
 * paramètre.** Le périmètre est résolu côté serveur par le middleware
 * `EnsureGroupContext` à partir de l'en-tête `X-Group-Id` (cf.
 * `HttpClient.setGroup()`) ou du rattachement utilisateur-groupe.
 *
 * Voir aussi :
 *   - `EstablishmentsClient` pour les routes plateforme `/platform/*`
 *     (cross-tenant, hors périmètre groupe)
 *   - `AuthClient` pour le portail établissement `/auth/*`
 */

import type { HttpClient } from "../http-client";
import type {
  ApiResponse,
  AddHotelToGroupResult,
  AttachGroupMemberInput,
  CreateGroupBrandInput,
  CreateGroupEstablishmentInput,
  CreateGroupRoleInput,
  DesignateDirectorInput,
  DirectorAssignment,
  DirectorListItem,
  GroupBrand,
  GroupDashboard,
  GroupEstablishment,
  GroupEstablishmentSummary,
  GroupLoginResponse,
  GroupMember,
  GroupMe,
  GroupProfile,
  GroupRole,
  GroupRolePermission,
  GroupSubscription,
  UpdateGroupBrandInput,
  UpdateGroupEstablishmentInput,
  UpdateGroupProfileInput,
  UpdateGroupRolePermissionsInput,
} from "@hotel-erp/domain-types";

export interface GroupLoginArgs {
  email: string;
  password: string;
  /** Locale override (defaults to "fr"). Forwarded to the backend. */
  locale?: string;
}

export class GroupClient {
  public constructor(private readonly http: HttpClient) {}

  // ---- Authentification portail groupe ---------------------------------

  /**
   * POST `/api/v1/group/auth/login` — endpoint public, throttlé par
   * `throttle:login`.
   *
   * Le backend rejette (422 VALIDATION_FAILED) tout compte qui n'a
   * pas de rattachement `user_groups` actif. Un échec ne confirme
   * ni l'existence du compte ni la présence d'un rattachement groupe.
   *
   * Retourne un `data.token` à injecter dans le `Authorization:
   * Bearer …` du `HttpClient`. Le client appelle ensuite `me()` pour
   * récupérer l'identité effective, ou bien construit la `Session`
   * directement depuis `data.user` + `data.token` (cf.
   * `apps/app/src/app/login/group/page.tsx`).
   */
  public async login(args: GroupLoginArgs): Promise<GroupLoginResponse> {
    return this.http.fetchJson<GroupLoginResponse>("/group/auth/login", {
      method: "POST",
      body: JSON.stringify({
        email: args.email,
        password: args.password,
        locale: args.locale,
      }),
    });
  }

  /**
   * GET `/api/v1/group/auth/me` — auth:sanctum.
   *
   * Si l'utilisateur authentifié n'a pas de rattachement groupe actif,
   * le backend renvoie 403 GROUP_ONLY (cf. `GroupAuthController::me`).
   */
  public async me(): Promise<ApiResponse<GroupMe>> {
    return this.http.fetchJson<ApiResponse<GroupMe>>("/group/auth/me");
  }

  /**
   * POST `/api/v1/group/auth/logout` — auth:sanctum.
   *
   * Invalide le cookie de session et révoque le token courant.
   */
  public async logout(): Promise<ApiResponse<{ logged_out: boolean }>> {
    return this.http.fetchJson<ApiResponse<{ logged_out: boolean }>>(
      "/group/auth/logout",
      { method: "POST" },
    );
  }

  // ---- Identité juridique du groupe ------------------------------------

  /**
   * GET `/api/v1/group/me` — auth:sanctum + group.context.
   *
   * Le groupe ciblé est résolu côté serveur (le user ne fournit
   * jamais d'id). La fiche retournée est `GroupResource` (cf.
   * `app/Http/Resources/Establishment/GroupResource.php`).
   */
  public async getProfile(): Promise<ApiResponse<GroupProfile>> {
    return this.http.fetchJson<ApiResponse<GroupProfile>>("/group/me");
  }

  /**
   * PATCH `/api/v1/group/me` — quatre champs autorisés seulement
   * (cf. `api.group.php` lignes 75-84) : `name`, `legal_name`,
   * `tax_id`, `country_code`. `status` n'est PAS éditable.
   */
  public async updateProfile(
    input: UpdateGroupProfileInput,
  ): Promise<ApiResponse<GroupProfile>> {
    return this.http.fetchJson<ApiResponse<GroupProfile>>("/group/me", {
      method: "PATCH",
      body: JSON.stringify(input),
    });
  }

  // ---- Consolidation inter-établissements ------------------------------

  /**
   * GET `/api/v1/group/dashboard` — auth:sanctum + group.context +
   * `require.permission:group.dashboard.view`.
   *
   * **Aucun identifiant de groupe n'est passé en paramètre.** Le
   * contrôleur lit `current_group_id` depuis les attributs de la
   * requête (positionnés par `EnsureGroupContext`). L'en-tête
   * `X-Group-Id` émis par `HttpClient.setGroup()` est consommé par
   * la stratégie 1 du middleware.
   *
   * Retourne `GroupDashboardResource` (cf. `…/Resources/Group/`).
   *
   * ⚠️ **Écart résiduel connu (hors-périmètre de ce lot) :** la
   * valeur `totals.rooms_total` peut être 0 quand
   * `GetGroupDashboardAction` n'a pas encore itéré sur tous les
   * établissements — l'écran portail affiche alors la valeur 0 avec
   * un libellé *« donnée en cours de calcul »*, sans mensonge.
   */
  public async dashboard(): Promise<ApiResponse<GroupDashboard>> {
    return this.http.fetchJson<ApiResponse<GroupDashboard>>("/group/dashboard");
  }

  // ---- Établissements du groupe -----------------------------------------

  /**
   * GET `/api/v1/group/establishments` — auth:sanctum + group.context.
   *
   * Renvoie les établissements rattachés au groupe courant. La forme
   * est `ApiResponse<GroupEstablishment[]>` (pas de pagination
   * cursor — cohérent avec le contrôleur établissement, qui retourne
   * un cursor `PaginatedResult`). Pour le portail groupe, le besoin
   * est un **inventaire** ; si la liste dépasse 50 établissements,
   * l'écran le signalera explicitement.
   */
  public async listEstablishments(): Promise<ApiResponse<GroupEstablishment[]>> {
    return this.http.fetchJson<ApiResponse<GroupEstablishment[]>>(
      "/group/establishments",
    );
  }

  /**
   * Variante résumée — utilisée par le tableau de bord et les listes
   * inter-écrans. Mêmes données, sans le détail complet.
   */
  public async listEstablishmentsSummary(): Promise<
    ApiResponse<GroupEstablishmentSummary[]>
  > {
    return this.http.fetchJson<ApiResponse<GroupEstablishmentSummary[]>>(
      "/group/establishments",
      {},
      { params: { summary: "1" } as Record<string, unknown> },
    );
  }

  public async getEstablishment(
    id: string,
  ): Promise<ApiResponse<GroupEstablishment>> {
    return this.http.fetchJson<ApiResponse<GroupEstablishment>>(
      `/group/establishments/${encodeURIComponent(id)}`,
    );
  }

  /**
   * @deprecated GR-É12 (21 août 2026) — `POST /group/establishments`
   * ne vérifie ni le quota d'établissements (GR-3, GR-27) ni le
   * provisionnement d'essai (M7-3, M7-13). Ne sert plus qu'à
   * `updateEstablishment`/`deleteEstablishment` en interne (routes
   * CRUD partagées). Pour créer un établissement depuis le portail
   * groupe, utiliser {@link addHotel}.
   */
  public async createEstablishment(
    input: CreateGroupEstablishmentInput,
  ): Promise<ApiResponse<GroupEstablishment>> {
    return this.http.fetchJson<ApiResponse<GroupEstablishment>>(
      "/group/establishments",
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  /**
   * POST `/api/v1/group/establishments/add-hotel` — auth:sanctum +
   * group.context + `require.permission:group.establishment.create`.
   *
   * **Le seul chemin de création valide depuis le portail groupe**
   * (GR-3, GR-4) : vérifie le quota d'établissements de la
   * souscription du groupe (`PlanLimitReachedException` → 422 si
   * dépassé) et provisionne l'essai. Le groupe ciblé est résolu côté
   * serveur (`current_group_id`, posé par `group.context`) — jamais
   * transmis dans `input` (corrigé le 21 août 2026 : la route lisait
   * auparavant un `group_id` de payload, permettant de viser le
   * groupe d'un tiers).
   */
  public async addHotel(
    input: CreateGroupEstablishmentInput,
  ): Promise<ApiResponse<AddHotelToGroupResult>> {
    return this.http.fetchJson<ApiResponse<AddHotelToGroupResult>>(
      "/group/establishments/add-hotel",
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  public async updateEstablishment(
    id: string,
    input: UpdateGroupEstablishmentInput,
  ): Promise<ApiResponse<GroupEstablishment>> {
    return this.http.fetchJson<ApiResponse<GroupEstablishment>>(
      `/group/establishments/${encodeURIComponent(id)}`,
      { method: "PATCH", body: JSON.stringify(input) },
    );
  }

  public async deleteEstablishment(id: string): Promise<void> {
    await this.http.fetchJson<null>(
      `/group/establishments/${encodeURIComponent(id)}`,
      { method: "DELETE" },
    );
  }

  /**
   * POST `/api/v1/group/establishments/{id}/designate-director` —
   * `require.permission:group.establishment.designate_director`
   * (GR-4bis, D-020). Idempotent côté serveur : redésigner la même
   * personne réactive le rattachement s'il avait été révoqué.
   */
  public async designateDirector(
    establishmentId: string,
    input: DesignateDirectorInput,
  ): Promise<ApiResponse<DirectorAssignment>> {
    return this.http.fetchJson<ApiResponse<DirectorAssignment>>(
      `/group/establishments/${encodeURIComponent(establishmentId)}/designate-director`,
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  /**
   * GET `/api/v1/group/directors` — Chantier 7 (23 août 2026,
   * GR-É14bis). Une ligne par établissement ayant un directeur actif
   * (`revoked_at IS NULL`), jointe utilisateur + établissement en une
   * seule requête serveur.
   */
  public async listDirectors(): Promise<ApiResponse<DirectorListItem[]>> {
    return this.http.fetchJson<ApiResponse<DirectorListItem[]>>('/group/directors');
  }

  /**
   * POST `/api/v1/group/directors/{userRoleId}/revoke` —
   * `require.permission:group.establishment.revoke_director`
   * (GR-4bis, symétrique à `designateDirector`). Révocation douce
   * (`revoked_at`/`revoked_by`/`revoked_reason`) — la ligne reste en
   * base pour l'historique (P8), jamais supprimée.
   */
  public async revokeDirector(
    userRoleId: string,
    input: { reason?: string } = {},
  ): Promise<ApiResponse<DirectorAssignment>> {
    return this.http.fetchJson<ApiResponse<DirectorAssignment>>(
      `/group/directors/${encodeURIComponent(userRoleId)}/revoke`,
      { method: "POST", body: JSON.stringify(input) },
    );
  }

  // ---- Marques du groupe ------------------------------------------------

  public async listBrands(): Promise<ApiResponse<GroupBrand[]>> {
    return this.http.fetchJson<ApiResponse<GroupBrand[]>>("/group/brands");
  }

  public async getBrand(id: string): Promise<ApiResponse<GroupBrand>> {
    return this.http.fetchJson<ApiResponse<GroupBrand>>(
      `/group/brands/${encodeURIComponent(id)}`,
    );
  }

  public async createBrand(
    input: CreateGroupBrandInput,
  ): Promise<ApiResponse<GroupBrand>> {
    return this.http.fetchJson<ApiResponse<GroupBrand>>("/group/brands", {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async updateBrand(
    id: string,
    input: UpdateGroupBrandInput,
  ): Promise<ApiResponse<GroupBrand>> {
    return this.http.fetchJson<ApiResponse<GroupBrand>>(
      `/group/brands/${encodeURIComponent(id)}`,
      { method: "PATCH", body: JSON.stringify(input) },
    );
  }

  public async deleteBrand(id: string): Promise<void> {
    await this.http.fetchJson<null>(
      `/group/brands/${encodeURIComponent(id)}`,
      { method: "DELETE" },
    );
  }

  // ---- Rattachements utilisateur-groupe ---------------------------------

  public async listMembers(): Promise<ApiResponse<GroupMember[]>> {
    return this.http.fetchJson<ApiResponse<GroupMember[]>>("/group/members");
  }

  public async attachMember(
    input: AttachGroupMemberInput,
  ): Promise<ApiResponse<GroupMember>> {
    return this.http.fetchJson<ApiResponse<GroupMember>>("/group/members", {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async detachMember(userId: string): Promise<ApiResponse<GroupMember>> {
    return this.http.fetchJson<ApiResponse<GroupMember>>(
      `/group/members/${encodeURIComponent(userId)}`,
      { method: "DELETE" },
    );
  }

  // ---- Rôles au périmètre groupe ----------------------------------------

  /** GET /group/permissions — catalogue des permissions groupe. */
  public async listPermissions(): Promise<ApiResponse<{
    permissions: GroupRolePermission[];
    grouped: Record<string, GroupRolePermission[]>;
    total: number;
    sensitive_count: number;
  }>> {
    return this.http.fetchJson("/group/permissions");
  }

  public async listRoles(): Promise<ApiResponse<GroupRole[]>> {
    return this.http.fetchJson<ApiResponse<GroupRole[]>>("/group/roles");
  }

  /** GET /group/roles/{id} — détail d'un rôle groupe. */
  public async getRole(id: string): Promise<ApiResponse<GroupRole>> {
    return this.http.fetchJson<ApiResponse<GroupRole>>(
      `/group/roles/${encodeURIComponent(id)}`,
    );
  }

  public async createRole(
    input: CreateGroupRoleInput,
  ): Promise<ApiResponse<GroupRole>> {
    return this.http.fetchJson<ApiResponse<GroupRole>>("/group/roles", {
      method: "POST",
      body: JSON.stringify(input),
    });
  }

  public async updateRolePermissions(
    id: string,
    input: UpdateGroupRolePermissionsInput,
  ): Promise<ApiResponse<GroupRole>> {
    return this.http.fetchJson<ApiResponse<GroupRole>>(
      `/group/roles/${encodeURIComponent(id)}/permissions`,
      { method: "PATCH", body: JSON.stringify(input) },
    );
  }

  /** GET /group/roles/{id}/permissions — permissions d'un rôle. */
  public async getRolePermissions(id: string): Promise<ApiResponse<{
    role: GroupRole;
    permissions: GroupRolePermission[];
  }>> {
    return this.http.fetchJson(
      `/group/roles/${encodeURIComponent(id)}/permissions`,
    );
  }

  public async deleteRole(id: string): Promise<void> {
    await this.http.fetchJson<null>(
      `/group/roles/${encodeURIComponent(id)}`,
      { method: "DELETE" },
    );
  }

  // ---- Souscription -----------------------------------------------------
  //
  // C-1 (9 août) corrigé le 11 août — SA-É1 a rattaché la souscription
  // au groupe ; `SubscriptionController::show` résout `X-Group-Id`.
  //
  // GR-É11 (21 août 2026) — les 4 méthodes de cycle de vie exigent
  // `subscription_id` côté `SubscriptionController` (`suspend`,
  // `reactivate`, `cancel` : validation stricte ; `changePlan` : via
  // `ChangePlanInput::fromRequest`, champ `new_plan_id` — la méthode
  // envoyait auparavant `plan_id`, une clé qui n'existe dans AUCUNE
  // des deux FormRequest). Corrigé : chaque méthode prend désormais
  // `subscriptionId` en premier paramètre — l'appelant le lit sur
  // `GroupSubscription.id` (déjà renvoyé par `getSubscription()`).

  public async getSubscription(): Promise<ApiResponse<GroupSubscription>> {
    return this.http.fetchJson<ApiResponse<GroupSubscription>>(
      "/group/subscription",
    );
  }

  public async changePlan(
    subscriptionId: string,
    newPlanId: string,
  ): Promise<ApiResponse<GroupSubscription>> {
    return this.http.fetchJson<ApiResponse<GroupSubscription>>(
      "/group/subscription/change-plan",
      {
        method: "POST",
        body: JSON.stringify({
          subscription_id: subscriptionId,
          new_plan_id: newPlanId,
        }),
      },
    );
  }

  public async suspendSubscription(
    subscriptionId: string,
    reason: string,
  ): Promise<ApiResponse<GroupSubscription>> {
    return this.http.fetchJson<ApiResponse<GroupSubscription>>(
      "/group/subscription/suspend",
      {
        method: "POST",
        body: JSON.stringify({ subscription_id: subscriptionId, reason }),
      },
    );
  }

  public async reactivateSubscription(
    subscriptionId: string,
  ): Promise<ApiResponse<GroupSubscription>> {
    return this.http.fetchJson<ApiResponse<GroupSubscription>>(
      "/group/subscription/reactivate",
      { method: "POST", body: JSON.stringify({ subscription_id: subscriptionId }) },
    );
  }

  public async cancelSubscription(
    subscriptionId: string,
    reason?: string,
  ): Promise<ApiResponse<GroupSubscription>> {
    return this.http.fetchJson<ApiResponse<GroupSubscription>>(
      "/group/subscription/cancel",
      {
        method: "POST",
        body: JSON.stringify({ subscription_id: subscriptionId, reason }),
      },
    );
  }
}