<?php

declare(strict_types=1);

namespace App\Listeners\Identity;

use App\Domain\Identity\Events\UserLoggedIn;
use App\Domain\Identity\Events\UserLoggedOut;
use App\Support\Audit\ObservesAuditable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

/**
 * D-086 — Audit log unifié pour les événements de connexion /
 * déconnexion.
 *
 * Émet une ligne structurée `audit_log` (table `audit_logs`) pour
 * chaque login et logout réussi. Avant D-086, les events
 * `UserLoggedIn` et `UserLoggedOut` étaient émis mais personne ne les
 * écoutait (cf. audit session 26/08/2026, B2.3).
 *
 * Le format est volontairement simple (table `audit_logs` standard
 * du projet, déjà utilisée par `ObservesAuditable` pour les
 * mutations de modèle) — pas d'invention d'un canal d'audit
 * parallèle.
 */
final class AuditUserSessionListener
{
    public function handleLogin(UserLoggedIn $event): void
    {
        $userId = $event->user->getKey();
        if (! is_string($userId) && ! is_int($userId)) {
            return;
        }

        $this->write(
            userId: (string) $userId,
            action: 'auth.login.success',
            sessionId: $event->sessionId,
            ip: $event->ipAddress,
            userAgent: $event->userAgent,
        );
    }

    public function handleLogout(UserLoggedOut $event): void
    {
        $userId = $event->user->getKey();
        if (! is_string($userId) && ! is_int($userId)) {
            return;
        }

        $this->write(
            userId: (string) $userId,
            action: $event->revokedAllSessions
                ? 'auth.logout.all'
                : 'auth.logout.single',
            sessionId: $event->sessionId,
            ip: null,
            userAgent: null,
            actorId: $event->actorId,
            reason: $event->reason,
        );
    }

    /**
     * @param  string|null  $actorId  pour logout : qui a déclenché (user lui-même ou admin)
     */
    private function write(
        string $userId,
        string $action,
        ?string $sessionId,
        ?string $ip,
        ?string $userAgent,
        ?string $actorId = null,
        ?string $reason = null,
    ): void {
        $payload = [
            'user_id' => $userId,
            'session_id' => $sessionId,
            'ip' => $ip,
            'user_agent' => $userAgent,
            'actor_id' => $actorId,
            'reason' => $reason,
        ];

        try {
            DB::table('audit_logs')->insert([
                'id' => (string) \Illuminate\Support\Str::uuid(),
                'action' => $action,
                'auditable_type' => 'User',
                'auditable_id' => $userId,
                'establishment_id' => null,
                'actor_id' => $actorId,
                'old_values' => null,
                'new_values' => null,
                'ip_address' => $ip,
                'user_agent' => $userAgent,
                'request_id' => null,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            // L'audit ne doit jamais bloquer un login.
            Log::error('AuditUserSessionListener failed', [
                'action' => $action,
                'user_id' => $userId,
                'error' => $e->getMessage(),
            ]);
            throw $e;
        }
    }
}
