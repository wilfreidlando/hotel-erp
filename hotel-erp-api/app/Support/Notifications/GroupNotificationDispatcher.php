<?php

declare(strict_types=1);

namespace App\Support\Notifications;

use App\Domain\Identity\Enums\GroupRole;
use App\Domain\Identity\Models\UserEstablishmentGroup;
use App\Domain\Notification\Enums\NotificationType;
use App\Domain\Notification\Models\GroupNotification;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * ADR-0035 — pendant groupe de {@see NotificationDispatcher}. Écrit
 * sur `group_notifications`, jamais sur `notifications` (les deux
 * canaux ne se mélangent jamais — le groupe ne possède aucune donnée
 * d'exploitation, y compris ses notifications).
 *
 * Résolution des destinataires : `user_ids` explicite si fourni,
 * sinon tout `group_admin` actif du groupe (SA-11 — c'est le rôle qui
 * porte la création d'établissement et la souscription, cf.
 * GroupRole::GROUP_ADMIN::description()).
 *
 * Le déclencheur (validation/refus d'établissement, SA-11) s'exécute
 * en contexte plateforme : `app.current_group_id` n'est jamais posé.
 * Écrire au bon groupe exige donc le même contournement RLS ciblé que
 * les autres lectures/écritures plateforme cross-tenant légitimes
 * (cf. `ScopeToCurrentEstablishment` M-EX-10) — jamais un mécanisme
 * transversal permanent, seulement `SET LOCAL` pour la transaction.
 */
final class GroupNotificationDispatcher
{
    public function __construct(
        private readonly Dispatcher $events,
    ) {}

    public function dispatch(
        string|NotificationType $template,
        string $groupId,
        array $payload,
        string $severity = 'info',
        ?string $route = null,
    ): GroupNotification {
        $type = $template instanceof NotificationType
            ? $template
            : NotificationType::tryFrom($template);

        if ($type === null) {
            Log::warning('Unknown group notification template', [
                'template' => $template,
                'payload' => $payload,
            ]);
        }

        return DB::transaction(function () use ($template, $type, $groupId, $payload, $severity, $route) {
            if (DB::getDriverName() === 'pgsql') {
                DB::statement("SET LOCAL app.bypass_rls = 'true'");
            }

            $userIds = $this->resolveRecipients($groupId, $payload);
            if (empty($userIds)) {
                return new GroupNotification();
            }

            $created = collect();
            $typeValue = $type?->value ?? (string) $template;
            foreach ($userIds as $userId) {
                $notification = GroupNotification::create([
                    'group_id' => $groupId,
                    'user_id' => (string) $userId,
                    'type' => $typeValue,
                    'title' => $this->renderTitle($type, $payload),
                    'body' => $this->renderBody($type, $payload),
                    'payload' => $payload,
                    'severity' => $severity,
                    'route' => $route,
                ]);
                $created->push($notification);

                $this->events->dispatch('group-notification.broadcast.' . $userId, $notification);
            }

            return $created->first() ?? new GroupNotification();
        });
    }

    /**
     * @return array<int, string>
     */
    private function resolveRecipients(string $groupId, array $payload): array
    {
        if (isset($payload['user_id'])) {
            return [(string) $payload['user_id']];
        }
        if (isset($payload['user_ids']) && is_array($payload['user_ids'])) {
            return array_map('strval', $payload['user_ids']);
        }

        return UserEstablishmentGroup::query()
            ->where('group_id', $groupId)
            ->where('role_slug', GroupRole::GROUP_ADMIN->value)
            ->where('active', true)
            ->whereNull('left_at')
            ->whereNull('revoked_at')
            ->pluck('user_id')
            ->map(fn ($id) => (string) $id)
            ->all();
    }

    private function renderTitle(?NotificationType $type, array $payload): string
    {
        $label = $type?->label() ?? 'Notification';
        return (string) ($payload['title_override'] ?? "[{$label}] " . ($payload['summary'] ?? ''));
    }

    private function renderBody(?NotificationType $type, array $payload): string
    {
        if (isset($payload['body_override'])) {
            return (string) $payload['body_override'];
        }
        $body = $payload['summary'] ?? '';
        if ($body === '' && $payload !== []) {
            $body = json_encode($payload, JSON_UNESCAPED_UNICODE);
        }
        return (string) $body;
    }
}
