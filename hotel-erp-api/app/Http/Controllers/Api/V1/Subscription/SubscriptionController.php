<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Subscription;

use App\Domain\Subscription\Actions\CancelSubscriptionAction;
use App\Domain\Subscription\Actions\ChangePlanAction;
use App\Domain\Subscription\Actions\Inputs\ChangePlanInput;
use App\Domain\Subscription\Actions\Inputs\SubscribeInput;
use App\Domain\Subscription\Actions\ReactivateSubscriptionAction;
use App\Domain\Subscription\Actions\SubscribeAction;
use App\Domain\Subscription\Actions\SuspendSubscriptionAction;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Subscription\Models\Subscription;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Subscription\ChangePlanRequest;
use App\Http\Requests\Api\V1\Subscription\SubscribeRequest;
use App\Http\Resources\Subscription\SubscriptionResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Per-group subscription lifecycle (SA-É1 — D-007, SA-2).
 *
 * Vol.1 §Module 7: subscribe, change plan, suspend, reactivate,
 * cancel. The customer is the group; the actor may be a group
 * responsible or the SaaS super admin. Reached either from the
 * group portal (X-Group-Id) or from establishment back-office
 * screens that show their group's plan read-only (X-Establishment-Id,
 * resolved to its group).
 */
final class SubscriptionController extends Controller
{
    /**
     * GET /api/v1/subscription
     * Returns the current subscription for the request's group,
     * resolved from X-Group-Id, or from X-Establishment-Id via the
     * establishment's owning group.
     */
    public function show(Request $request): JsonResponse
    {
        $groupId = $this->resolveGroupId($request);
        if ($groupId === null) {
            throw new NotFoundHttpException('No group context to resolve a subscription from.');
        }

        $subscription = Subscription::withoutGroupScope()
            ->where('group_id', $groupId)
            ->with('plan')
            ->firstOrFail();

        return (new SubscriptionResource($subscription))->response();
    }

    private function resolveGroupId(Request $request): ?string
    {
        $groupHeader = $request->header('X-Group-Id');
        if (is_string($groupHeader) && $groupHeader !== '') {
            return $groupHeader;
        }

        $establishmentId = $request->header('X-Establishment-Id');
        if (! is_string($establishmentId) || $establishmentId === '') {
            return null;
        }

        return Establishment::withoutGlobalScopes()
            ->where('id', $establishmentId)
            ->value('group_id');
    }

    /**
     * POST /api/v1/subscription
     */
    public function subscribe(SubscribeRequest $request, SubscribeAction $action): JsonResponse
    {
        $input = SubscribeInput::fromRequest($request);
        $subscription = $action->execute($input);

        return (new SubscriptionResource($subscription->load('plan')))
            ->response()
            ->setStatusCode(201);
    }

    /**
     * POST /api/v1/subscription/change-plan
     */
    public function changePlan(ChangePlanRequest $request, ChangePlanAction $action): JsonResponse
    {
        $input = ChangePlanInput::fromRequest($request);
        $subscription = $action->execute($input);

        return (new SubscriptionResource($subscription->load('plan', 'pendingPlan')))
            ->response();
    }

    /**
     * POST /api/v1/subscription/suspend
     * (super admin only — typically invoked by a webhook from the
     * payment gateway after an invoice goes overdue)
     */
    public function suspend(Request $request, SuspendSubscriptionAction $action): JsonResponse
    {
        $data = $request->validate([
            'subscription_id' => ['required', 'string', 'uuid'],
            'reason' => ['required', 'string', 'min:4', 'max:256'],
        ]);

        $subscription = $action->execute(
            $data['subscription_id'],
            $data['reason'],
            (string) $request->user()->getAuthIdentifier(),
        );

        return (new SubscriptionResource($subscription->load('plan')))->response();
    }

    /**
     * POST /api/v1/subscription/reactivate
     */
    public function reactivate(Request $request, ReactivateSubscriptionAction $action): JsonResponse
    {
        $data = $request->validate([
            'subscription_id' => ['required', 'string', 'uuid'],
        ]);

        $subscription = $action->execute(
            $data['subscription_id'],
            (string) $request->user()->getAuthIdentifier(),
        );

        return (new SubscriptionResource($subscription->load('plan')))->response();
    }

    /**
     * POST /api/v1/subscription/cancel
     */
    public function cancel(Request $request, CancelSubscriptionAction $action): JsonResponse
    {
        $data = $request->validate([
            'subscription_id' => ['required', 'string', 'uuid'],
            'reason' => ['nullable', 'string', 'max:256'],
        ]);

        $subscription = $action->execute(
            $data['subscription_id'],
            $data['reason'] ?? null,
            (string) $request->user()->getAuthIdentifier(),
        );

        return (new SubscriptionResource($subscription->load('plan')))->response();
    }
}
