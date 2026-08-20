<?php

declare(strict_types=1);

namespace App\Support\Notifications;

use App\Domain\Identity\Models\User;
use App\Domain\Notification\Enums\NotificationType;
use App\Domain\Notification\Models\Notification;
use App\Support\Tenancy\Contracts\TenancyContext;
use Illuminate\Contracts\Events\Dispatcher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * ADR-0006 — central notification dispatcher.
 *
 * Single entry point for every domain event → user notification. Both
 * the persistent log (`Notification` model) and the in-memory
 * listener pipeline (Laravel events) go through this method, so the
 * back-office notification center and the Reverb real-time badge
 * stay in lock-step.
 *
 * Per ADR-0006 the dispatcher is built around *template inversion*:
 * callers don't compose messages; they just hand over the
 * (template, payload, recipients) triple. The template is resolved
 * from the notification `type`, and the rendered message comes from
 * a registered `NotificationTemplate`. The list of recipients is
 * computed from the payload's `role_targets` (e.g. "manager", "housekeeping").
 *
 * For Sprint C1 the recipients are passed explicitly by the caller
 * (`dispatch()` with `$userIds`). Sprint D+ adds role-based routing.
 */
final class NotificationDispatcher
{
    public function __construct(
        private readonly TenancyContext $tenancy,
        private readonly Dispatcher $events,
    ) {}

    /**
     * Persist a notification + broadcast a Reverb event.
     *
     * The `$template` argument is the canonical template key. For
     * Sprint C1 we use the `NotificationType` enum value directly; a
     * future iteration will plug in localized strings via
     * `NotificationTemplate` records.
     *
     * @param  string|NotificationType  $template  Notification template key
     * @param  array<string, mixed>     $payload   Variables for the template
     * @param  string                  $severity  info | warning | critical
     * @param  string|null             $route     Front-end deep link
     * @return Notification
     */
    public function dispatch(
        string|NotificationType $template,
        string $establishmentId,
        array $payload,
        string $severity = 'info',
        ?string $route = null,
    ): Notification {
        $type = $template instanceof NotificationType
            ? $template
            : NotificationType::tryFrom($template);

        if ($type === null) {
            // Defensive: log + noop for unknown templates. We
            // intentionally don't throw — the listener pipeline
            // should never break the upstream business action.
            Log::warning('Unknown notification template', [
                'template' => $template,
                'payload' => $payload,
            ]);
        }

        $userIds = $this->resolveRecipients($payload);
        if (empty($userIds)) {
            return new Notification();
        }

        $created = collect();
        $typeValue = $type?->value ?? (string) $template;

        // CORRECTIF (étape 1 fondation rôles, 17 août 2026) : la
        // table `notifications` est RLS-scopée par `establishment_id`
        // (cf. migration `2026_07_31_000012_create_notifications_table.php:43-55`).
        // Hors d'une requête HTTP, en particulier sur un worker de
        // queue, `app.current_establishment_id` n'est pas positionné —
        // l'INSERT viole la policy RLS et le listener échoue
        // silencieusement. On pose `SET LOCAL app.bypass_rls = 'true'`
        // dans la transaction d'INSERT, exactement comme `GroupNotificationDispatcher`.
        // Le `LOCAL` garantit la levée à la fin de la transaction —
        // pas de fuite RLS.
        DB::transaction(function () use (
            $userIds,
            $establishmentId,
            $typeValue,
            $type,
            $payload,
            $severity,
            $route,
            &$created,
        ): void {
            DB::statement('SET LOCAL app.bypass_rls = \'true\'');

            foreach ($userIds as $userId) {
                $notification = Notification::create([
                    'establishment_id' => $establishmentId,
                    'user_id' => (string) $userId,
                    'type' => $typeValue,
                    'title' => $this->renderTitle($type, $payload),
                    'body' => $this->renderBody($type, $payload),
                    'payload' => $payload,
                    'severity' => $severity,
                    'route' => $route,
                ]);
                $created->push($notification);

                // Reverb broadcast (best-effort). The persistent log is
                // the source of truth; the broadcast only speeds up the
                // badge counter.
                $this->events->dispatch('notification.broadcast.' . $userId, $notification);
            }
        });

        return $created->first() ?? new Notification();
    }

    /**
     * Resolve the recipients of the notification. For Sprint C1
     * we honour an explicit `user_id` (single) or `user_ids` (list)
     * in the payload. Sprint D+ will add role-based resolution
     * (every manager in the establishment, every housekeeping tech
     * on the floor, etc.).
     */
    private function resolveRecipients(array $payload): array
    {
        if (isset($payload['user_id'])) {
            return [(string) $payload['user_id']];
        }
        if (isset($payload['user_ids']) && is_array($payload['user_ids'])) {
            return array_map('strval', $payload['user_ids']);
        }
        return [];
    }

    private function renderTitle(?NotificationType $type, array $payload): string
    {
        $label = $type?->label() ?? 'Notification';
        // If the payload carries a `title_override` we use it.
        return (string) ($payload['title_override'] ?? "[{$label}] " . ($payload['summary'] ?? ''));
    }

    private function renderBody(?NotificationType $type, array $payload): string
    {
        if (isset($payload['body_override'])) {
            return (string) $payload['body_override'];
        }
        // Minimal default body — a real template engine will land in
        // Sprint D+ (with localized strings). For now the body just
        // summarises the payload as JSON so the operator can see what
        // triggered the alert.
        $body = $payload['summary'] ?? '';
        if ($body === '' && $payload !== []) {
            $body = json_encode($payload, JSON_UNESCAPED_UNICODE);
        }
        return (string) $body;
    }
}