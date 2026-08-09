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
  GroupDashboard,
  GroupLoginResponse,
  GroupMe,
  GroupProfile,
  UpdateGroupProfileInput,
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
}