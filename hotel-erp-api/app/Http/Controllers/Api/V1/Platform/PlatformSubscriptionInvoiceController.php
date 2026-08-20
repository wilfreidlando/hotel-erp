<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Platform;

use App\Domain\Identity\Enums\Permission as PermissionEnum;
use App\Domain\Identity\Services\PermissionChecker;
use App\Domain\Subscription\Actions\GenerateInvoiceAction;
use App\Domain\Subscription\Actions\GenerateSubscriptionInvoicePdfAction;
use App\Domain\Subscription\Actions\IssueSubscriptionInvoiceCreditNoteAction;
use App\Domain\Subscription\Models\Subscription;
use App\Domain\Subscription\Models\SubscriptionInvoice;
use App\Http\Controllers\Controller;
use App\Http\Exceptions\PermissionDeniedException;
use App\Http\Requests\Api\V1\Subscription\ChangeSubscriptionInvoiceStatusRequest;
use App\Http\Requests\Api\V1\Subscription\IssueSubscriptionInvoiceCreditNoteRequest;
use App\Http\Resources\Subscription\SubscriptionInvoiceResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Chantier 15 (lot 6) — facturation SaaS, cycle complet, vue
 * plateforme cross-groupe.
 *
 * GET    /platform/billing/invoices                          : liste
 * GET    /platform/billing/invoices/{id}                      : détail
 * GET    /platform/billing/invoices/{id}/pdf                  : téléchargement
 * PATCH  /platform/billing/invoices/{id}/status                : changement de statut (jamais → void, réservé à l'avoir)
 * POST   /platform/billing/invoices/{id}/credit-note           : avoir (correction — la facture devient immuable)
 * POST   /platform/billing/subscriptions/{id}/generate-invoice : génération manuelle (rattrapage)
 */
final class PlatformSubscriptionInvoiceController extends Controller
{
    public function __construct(
        private readonly PermissionChecker $checker,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $this->assertCan($request, PermissionEnum::PLATFORM_SUBSCRIPTION_INVOICE_READ);

        $invoices = SubscriptionInvoice::query()
            ->with(['subscription.group', 'subscription.plan'])
            ->when(
                $request->query('status'),
                fn ($q, $status) => $q->where('status', $status),
            )
            ->when(
                $request->query('group_id'),
                fn ($q, $groupId) => $q->whereHas('subscription', fn ($sq) => $sq->withoutGroupScope()->where('group_id', $groupId)),
            )
            ->orderByDesc('issued_at')
            ->cursorPaginate(50);

        return SubscriptionInvoiceResource::collection($invoices)->response();
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $this->assertCan($request, PermissionEnum::PLATFORM_SUBSCRIPTION_INVOICE_READ);

        $invoice = SubscriptionInvoice::query()
            ->with(['subscription.group', 'subscription.plan', 'creditNotes'])
            ->findOrFail($id);

        return (new SubscriptionInvoiceResource($invoice))->response();
    }

    public function downloadPdf(
        Request $request,
        string $id,
        GenerateSubscriptionInvoicePdfAction $action,
    ): BinaryFileResponse {
        $this->assertCan($request, PermissionEnum::PLATFORM_SUBSCRIPTION_INVOICE_READ);

        $invoice = SubscriptionInvoice::query()->findOrFail($id);
        $path = $action->execute($invoice);

        return response()->file($path, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="facture-' . $invoice->number . '.pdf"',
        ]);
    }

    public function changeStatus(
        ChangeSubscriptionInvoiceStatusRequest $request,
        string $id,
    ): JsonResponse {
        $this->assertCan($request, PermissionEnum::PLATFORM_SUBSCRIPTION_INVOICE_MANAGE);

        $invoice = SubscriptionInvoice::query()->findOrFail($id);
        if ($invoice->status === SubscriptionInvoice::STATUS_VOID) {
            return $this->error('invoice_void', 422, 'Une facture annulée par avoir ne change plus de statut.');
        }

        $invoice->status = (string) $request->validated('status');
        if ($invoice->status === SubscriptionInvoice::STATUS_PAID && $invoice->paid_at === null) {
            $invoice->paid_at = now();
        }
        $invoice->save();

        return (new SubscriptionInvoiceResource($invoice->fresh()))->response();
    }

    public function issueCreditNote(
        IssueSubscriptionInvoiceCreditNoteRequest $request,
        string $id,
        IssueSubscriptionInvoiceCreditNoteAction $action,
    ): JsonResponse {
        $this->assertCan($request, PermissionEnum::PLATFORM_SUBSCRIPTION_INVOICE_MANAGE);

        $invoice = SubscriptionInvoice::query()->findOrFail($id);
        $creditNote = $action->execute(
            invoice: $invoice,
            reason: (string) $request->validated('reason'),
            actorId: (string) $request->user()?->getAuthIdentifier(),
        );

        return response()->json(['data' => $creditNote], 201);
    }

    public function generateForSubscription(
        Request $request,
        string $subscriptionId,
        GenerateInvoiceAction $action,
    ): JsonResponse {
        $this->assertCan($request, PermissionEnum::PLATFORM_SUBSCRIPTION_INVOICE_MANAGE);

        $subscription = Subscription::withoutGroupScope()->findOrFail($subscriptionId);
        $invoice = $action->execute($subscription);

        return (new SubscriptionInvoiceResource($invoice->load(['subscription.group', 'subscription.plan'])))
            ->response()
            ->setStatusCode(201);
    }

    private function assertCan(Request $request, PermissionEnum $permission): void
    {
        $user = $request->user();
        if ($user === null) {
            abort(401);
        }
        if (! $this->checker->can($user, $permission, null)) {
            throw new PermissionDeniedException($permission->value);
        }
    }

    private function error(string $code, int $status, string $message): JsonResponse
    {
        return response()->json([
            'data' => null,
            'errors' => [['code' => $code, 'message' => $message]],
        ], $status);
    }
}
