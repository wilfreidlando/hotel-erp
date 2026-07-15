<?php

declare(strict_types=1);

namespace App\Domain\Integration\Services;

use App\Domain\Integration\Models\IntegrationWebhook;
use App\Domain\Support\BaseAction;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Fires an outbound HTTP POST to all webhooks subscribed to a
 * given domain event. The dispatcher is a fire-and-forget loop
 * by design — Vol.1 Règle de gestion: "Une intégration désactivée
 * ne doit jamais bloquer les opérations essentielles (check-in,
 * facturation)."
 *
 * Each delivery is:
 *   - wrapped in a try/catch so a single failing webhook never
 *     cascades
 *   - timed out individually (per webhook's timeout_seconds)
 *   - HMAC-signed with the webhook's `secret`
 *   - recorded as a success / failure on the webhook row, with
 *     auto-disable on 10 consecutive failures.
 */
final class WebhookDispatcherService extends BaseAction
{
    public function dispatch(string $eventName, array $payload): void
    {
        $webhooks = IntegrationWebhook::query()
            ->where('is_active', true)
            ->whereNull('disabled_at')
            ->get();

        foreach ($webhooks as $webhook) {
            if (! $webhook->matches($eventName)) {
                continue;
            }
            $this->deliverOne($webhook, $eventName, $payload);
        }
    }

    private function deliverOne(IntegrationWebhook $webhook, string $eventName, array $payload): void
    {
        $body = json_encode([
            'event' => $eventName,
            'data' => $payload,
            'integration_id' => $webhook->integration_id,
            'webhook_id' => $webhook->id,
            'sent_at' => now()->toIso8601String(),
        ], JSON_UNESCAPED_SLASHES);

        $signature = hash_hmac('sha256', $body, $webhook->secret);

        try {
            $response = Http::timeout($webhook->timeout_seconds)
                ->withHeaders([
                    'X-Hotel-ERP-Event' => $eventName,
                    'X-Hotel-ERP-Signature' => 'sha256=' . $signature,
                    'Content-Type' => 'application/json',
                ])
                ->withBody($body, 'application/json')
                ->post($webhook->target_url);

            if ($response->successful()) {
                $webhook->recordSuccess();
                return;
            }

            $webhook->recordFailure('HTTP ' . $response->status());
        } catch (\Throwable $e) {
            $webhook->recordFailure($e->getMessage());
            Log::warning('webhook.delivery_failed', [
                'webhook_id' => $webhook->id,
                'event' => $eventName,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
