<?php

declare(strict_types=1);

namespace App\Http\Resources\Platform;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Establishment\Models\Group;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserEstablishmentGroup;
use App\Domain\Subscription\Models\Subscription;
use App\Domain\Subscription\Models\SubscriptionInvoice;
use App\Http\Resources\ApiResource;
use App\Http\Resources\Subscription\PlanResource;
use Illuminate\Support\Carbon;

/**
 * Wire format pour `/api/v1/platform/groups` (liste + détail).
 *
 * Deux modes :
 *   - liste (`PlatformController::groups()`) : reçoit un tableau
 *     aplati déjà calculé par le contrôleur (mutualisation avec le
 *     dashboard SaaS).
 *   - détail (`PlatformGroupController::show()`) : reçoit un modèle
 *     `Group` Eloquent. Le `toArray` calcule les agrégats à la
 *     volée (subscription courante, établissements, membres, factures).
 *
 * Les deux modes produisent le **même** schéma JSON.
 */
final class PlatformGroupResource extends ApiResource
{
    public function toArray($request): array
    {
        if ($this->resource instanceof Group) {
            return $this->fromModel($this->resource);
        }

        /** @var array<string, mixed> $g */
        $g = $this->resource;

        return [
            'id' => (string) $g['id'],
            'name' => (string) $g['name'],
            'legal_name' => $g['legal_name'] ?? null,
            'tax_id' => $g['tax_id'] ?? null,
            'country_code' => $g['country_code'] ?? null,
            'status' => (string) $g['status'],
            'establishments_count' => (int) $g['establishments_count'],
            'mrr' => (string) $g['mrr'],
            'mrr_currency' => (string) ($g['mrr_currency'] ?? 'XAF'),
            'primary_plan_code' => $g['primary_plan_code'] ?? null,
            'primary_plan_name' => $g['primary_plan_name'] ?? null,
            'primary_subscription_status' => $g['primary_subscription_status'] ?? null,
            'primary_subscription_ends_at' => $g['primary_subscription_ends_at'] ?? null,
            'created_at' => (string) $g['created_at'],
            'updated_at' => (string) $g['updated_at'],
        ];
    }

    /**
     * Sérialisation d'un modèle Eloquent `Group` — mode détail.
     *
     * Calcule :
     *   - la subscription courante (latest active/trialing/past_due)
     *   - les établissements du groupe (cards)
     *   - les membres périmètre groupe (group_admin, contrôleur, etc.)
     *   - les 10 dernières factures SaaS émises
     *   - les métriques agrégées (CA 30j, utilisateurs, chambres)
     */
    private function fromModel(Group $g): array
    {
        $currentSub = $this->currentSubscription($g);
        $mrr = $this->computeMrr($currentSub);

        // Chambres par établissement (count via raw SQL — pas de
        // relation `rooms()` sur `Establishment`).
        $estCounts = \DB::table('rooms')
            ->selectRaw('establishment_id, COUNT(*) as c')
            ->whereIn('establishment_id', $g->establishments()->pluck('id'))
            ->groupBy('establishment_id')
            ->pluck('c', 'establishment_id');

        return [
            'id' => $g->id,
            'name' => $g->name,
            'legal_name' => $g->legal_name,
            'tax_id' => $g->tax_id,
            'country_code' => $g->country_code,
            'status' => $g->status ?? 'active',
            'created_at' => $g->created_at?->toIso8601String(),
            'updated_at' => $g->updated_at?->toIso8601String(),
            // ─── Abonnement en cours ─────────────────────────────
            'current_subscription' => $this->serializeSubscription($currentSub, $mrr),
            // ─── Métriques agrégées ──────────────────────────────
            'metrics' => $this->metricsFor($g, $currentSub, $mrr),
            // ─── Établissements ─────────────────────────────────
            'establishments' => $g->establishments()
                ->orderBy('name')
                ->get()
                ->map(fn (Establishment $e) => [
                    'id' => $e->id,
                    'name' => $e->name,
                    'country_code' => $e->country_code,
                    'status' => $e->status,
                    'rooms_count' => (int) ($estCounts[$e->id] ?? 0),
                    'star_rating' => $e->star_rating,
                    'category' => $e->category,
                    'validated_at' => $e->validated_at?->toIso8601String(),
                ])
                ->all(),
            // ─── Membres périmètre groupe ──────────────────────
            'members' => $this->serializeMembers($g),
            // ─── Factures SaaS (10 dernières) ──────────────────
            'recent_invoices' => $this->serializeRecentInvoices($g),
        ];
    }

    /**
     * Subscription la plus récente pour ce groupe (peu importe le statut
     * actuel, sauf `cancelled`).
     */
    private function currentSubscription(Group $g): ?Subscription
    {
        // Subscription utilise le trait BelongsToGroup (global scope
        // sur `group_id = current_group_id`). En contexte plateforme
        // (cross-groupe), ce scope est absent → on le bypasse.
        return Subscription::withoutGroupScope()
            ->with('plan')
            ->where('group_id', $g->id)
            ->where('status', '!=', Subscription::STATUS_CANCELLED)
            ->orderByDesc('current_period_starts_at')
            ->first();
    }

    /**
     * Calcule le MRR mensuel en XAF à partir de la subscription.
     */
    private function computeMrr(?Subscription $sub): string
    {
        if ($sub === null || $sub->plan === null) {
            return '0.0000';
        }
        $price = (float) $sub->plan->price;
        $mrr = $sub->plan->billing_period === 'yearly' ? $price / 12.0 : $price;
        return number_format($mrr, 4, '.', '');
    }

    private function serializeSubscription(?Subscription $sub, string $mrr): ?array
    {
        if ($sub === null) {
            return null;
        }
        $plan = $sub->plan;
        $endsAt = $sub->current_period_ends_at;
        $daysUntilRenewal = $endsAt !== null
            ? (int) Carbon::now()->diffInDays($endsAt, false)
            : null;

        return [
            'id' => $sub->id,
            'plan' => $plan !== null ? new PlanResource($plan) : null,
            'status' => $sub->status,
            'status_label' => $sub->status,
            'mrr' => $mrr,
            'currency' => $plan?->currency ?? 'XAF',
            'current_period_starts_at' => $sub->current_period_starts_at?->toIso8601String(),
            'current_period_ends_at' => $sub->current_period_ends_at?->toIso8601String(),
            'days_until_renewal' => $daysUntilRenewal,
            'trial_ends_at' => $sub->trial_ends_at?->toIso8601String(),
            'suspended_at' => $sub->suspended_at?->toIso8601String(),
            'cancelled_at' => $sub->cancelled_at?->toIso8601String(),
        ];
    }

    /**
     * Métriques agrégées : nombre d'établissements, d'utilisateurs, de
     * chambres, et CA 30j (cumul des factures payées sur les 30
     * derniers jours).
     */
    private function metricsFor(Group $g, ?Subscription $currentSub, string $mrr): array
    {
        $establishmentIds = $g->establishments()->pluck('id');
        $usersCount = $establishmentIds->isEmpty()
            ? 0
            : (int) \DB::table('user_establishment')
                ->whereIn('establishment_id', $establishmentIds)
                ->where('active', true)
                ->whereNull('left_at')
                ->distinct('user_id')
                ->count('user_id');

        $roomsCount = $establishmentIds->isEmpty()
            ? 0
            : (int) \DB::table('rooms')->whereIn('establishment_id', $establishmentIds)->count();

        $revenue30d = $currentSub === null
            ? '0.0000'
            : (string) \DB::table('subscription_invoices')
                ->where('subscription_id', $currentSub->id)
                ->where('status', SubscriptionInvoice::STATUS_PAID)
                ->where('paid_at', '>=', Carbon::now()->subDays(30))
                ->sum('total');

        return [
            'establishments_count' => (int) $g->establishments()->count(),
            'users_count' => $usersCount,
            'rooms_count' => $roomsCount,
            'open_support_tickets' => (int) \DB::table('support_tickets')
                ->where('group_id', $g->id)
                ->whereIn('status', ['open', 'in_progress', 'waiting_customer'])
                ->count(),
            'revenue_last_30d' => $revenue30d,
            'mrr' => $mrr,
        ];
    }

    /**
     * Membres du périmètre groupe (rattachement user_groups).
     */
    private function serializeMembers(Group $g): array
    {
        $pivots = UserEstablishmentGroup::query()
            ->with('user')
            ->where('group_id', $g->id)
            ->where('active', true)
            ->orderBy('joined_at')
            ->get();

        $out = [];
        foreach ($pivots as $pivot) {
            $user = $pivot->user;
            if ($user === null) {
                continue;
            }
            $out[] = [
                'user_id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role_slug' => $pivot->role_slug,
                'joined_at' => $pivot->joined_at?->toIso8601String(),
            ];
        }
        return $out;
    }

    /**
     * 10 dernières factures SaaS du groupe, par date d'émission
     * décroissante.
     */
    private function serializeRecentInvoices(Group $g): array
    {
        if (! \Schema::hasTable('subscription_invoices')) {
            return [];
        }
        $invoices = SubscriptionInvoice::query()
            ->whereHas('subscription', fn ($q) => $q->where('group_id', $g->id))
            ->orderByDesc('issued_at')
            ->limit(10)
            ->get();

        return $invoices->map(fn (SubscriptionInvoice $i) => [
            'id' => $i->id,
            'number' => $i->number,
            'period_start' => $i->period_start?->toDateString(),
            'period_end' => $i->period_end?->toDateString(),
            'subtotal' => (string) $i->subtotal,
            'tax' => (string) $i->tax,
            'total' => (string) $i->total,
            'currency' => $i->currency,
            'status' => $i->status,
            'issued_at' => $i->issued_at?->toIso8601String(),
            'due_at' => $i->due_at?->toIso8601String(),
            'paid_at' => $i->paid_at?->toIso8601String(),
            'payment_method' => $i->payment_method,
        ])->all();
    }
}
