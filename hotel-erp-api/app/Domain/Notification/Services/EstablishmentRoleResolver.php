<?php

declare(strict_types=1);

namespace App\Domain\Notification\Services;

use App\Domain\Identity\Enums\EstablishmentRole;
use Illuminate\Support\Facades\DB;

/**
 * Résolution par rôle des destinataires d'une notification.
 *
 * Chantier 16 — Vague 1 (M2-17) : ferme l'écart M41-É5 (« les
 * notifications sont actuellement envoyées à *tous les utilisateurs
 * de l'établissement*, ce qui est un défaut de design »). Le
 * helper résout un ensemble de rôles établissements vers les
 * `user_id` actifs, ciblés par `establishment_id`.
 *
 * Pourquoi un helper plutôt qu'une enum par type : les listeners
 * veulent des groupes de rôles, pas un seul — `RoomBlocked` cible
 * la réception, `HousekeepingCompleted` cible la réception (pour
 * attribution immédiate), `RoomAssigned` cible la gouvernante (pour
 * préparer la sortie du client). La composition est explicite.
 *
 * Référence : audit M2×M41 du 17 août 2026, Prio 2.
 *
 * CORRECTIF (étape 1 fondation rôles, 17 août 2026) : la table
 * `roles` n'a PAS de colonne `code` — la colonne canonique s'appelle
 * `slug` (cf. migration `2026_07_13_000001_create_roles_table.php`).
 * L'ancienne requête `whereIn('roles.code', $codes)` levait une
 * QueryException en worker de queue, ce qui rendait silencieusement
 * les 5 listeners M2-17 inopérants. La résolution utilise désormais
 * `slug` (qui est l'identifiant stable des rôles établissements).
 */
final class EstablishmentRoleResolver
{
    /**
     * @param list<EstablishmentRole> $roles
     * @return list<string>
     */
    public function userIdsForRoles(string $establishmentId, array $roles): array
    {
        if ($roles === []) {
            return [];
        }

        $slugs = array_map(
            static fn (EstablishmentRole $r): string => $r->value,
            $roles,
        );

        return DB::table('user_roles')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('user_roles.establishment_id', $establishmentId)
            // L'utilisateur est actif si :
            // 1. revoked_at IS NULL (pas révoqué)
            // 2. ET expires_at IS NULL OR expires_at > now() (pas expiré)
            // — l'opérateur logique est `AND`, mais l'ORM Eloquent de
            // Laravel l'écrit souvent par défaut en `OR` (Laravel
            // applique la priorité des parenthèses). On l'écrit
            // explicitement par closure pour éviter toute dérive.
            ->where(function ($q): void {
                $q->whereNull('user_roles.revoked_at')
                    ->where(function ($q2): void {
                        $q2->whereNull('user_roles.expires_at')
                            ->orWhere('user_roles.expires_at', '>', now());
                    });
            })
            ->whereIn('roles.slug', $slugs)
            ->pluck('user_roles.user_id')
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Cible par défaut pour les notifications M2 (chambres) :
     * la chaîne de réception, élargie au directeur d'établissement
     * pour la visibilité. La gouvernante est ajoutée au cas par
     * cas — l'agent qui a terminé le ménage n'a pas besoin d'être
     * notifié (il est sur place).
     *
     * @return list<EstablishmentRole>
     */
    public static function receptionChain(): array
    {
        return [
            EstablishmentRole::HEAD_RECEPTIONIST,
            EstablishmentRole::RECEPTIONIST,
            EstablishmentRole::NIGHT_AUDITOR,
            EstablishmentRole::DIRECTOR,
        ];
    }

    /**
     * La gouvernante (lead + agent) — pour les notifications qui
     * concernent la préparation de la sortie client ou le planning.
     *
     * @return list<EstablishmentRole>
     */
    public static function housekeepingChain(): array
    {
        return [
            EstablishmentRole::HOUSEKEEPER_LEAD,
            EstablishmentRole::HOUSEKEEPER,
        ];
    }
}
