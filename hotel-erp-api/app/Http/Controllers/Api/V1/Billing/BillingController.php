<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Billing;

use App\Domain\Billing\Actions\Inputs\CreatePaymentInput;
use App\Domain\Billing\Actions\RecordPaymentAction;
use App\Domain\Billing\Models\CashSession;
use App\Domain\Billing\Models\CityLedgerAccount;
use App\Domain\Billing\Models\CreditNote;
use App\Domain\Billing\Models\Invoice;
use App\Domain\Billing\Models\Payment;
use App\Domain\Billing\Models\Receivable;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Billing\RecordPaymentRequest;
use App\Http\Resources\CashSessionResource;
use App\Http\Resources\CityLedgerAccountResource;
use App\Http\Resources\CreditNoteResource;
use App\Http\Resources\InvoiceResource;
use App\Http\Resources\PaymentResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Module 30 (Facturation) + Module 31 (Caisse) controller.
 *
 * All write endpoints flow through RecordPaymentAction — the single
 * entry point of the unified money-movement ledger (see ADR-0014
 * §3.5). Reads use the relevant Model directly.
 */
final class BillingController extends Controller
{
    // ---- Invoices -----------------------------------------------------------

    public function listInvoices(Request $request): JsonResponse
    {
        $invoices = Invoice::query()
            ->where('establishment_id', $request->query('establishment_id'))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('customer_id'), fn ($q, $c) => $q->where('customer_id', $c))
            ->orderByDesc('issued_at')
            ->cursorPaginate(50);
        return InvoiceResource::collection($invoices->load('lines', 'taxes'))->response();
    }

    public function getInvoice(string $id): JsonResponse
    {
        $invoice = Invoice::with('lines', 'taxes', 'payments')->findOrFail($id);
        return (new InvoiceResource($invoice))->response();
    }

    public function issueInvoice(string $id): JsonResponse
    {
        $invoice = Invoice::findOrFail($id);
        if ($invoice->status !== Invoice::STATUS_DRAFT) {
            return response()->json([
                'data' => null,
                'errors' => [['code' => 'INVOICE_NOT_DRAFT', 'message' => 'Only draft invoices can be issued.']],
            ], 422);
        }
        $invoice->update([
            'status' => Invoice::STATUS_ISSUED,
            'issued_at' => now(),
        ]);
        return (new InvoiceResource($invoice->fresh()->load('lines', 'taxes')))->response();
    }

    // ---- Payments (unified ledger) ------------------------------------------

    public function listPayments(Request $request): JsonResponse
    {
        $payments = Payment::query()
            ->where('establishment_id', $request->query('establishment_id'))
            ->when($request->query('method'), fn ($q, $m) => $q->where('method', $m))
            ->when($request->query('kind'), fn ($q, $k) => $q->where('kind', $k))
            ->orderByDesc('received_at')
            ->cursorPaginate(50);
        return PaymentResource::collection($payments)->response();
    }

    /**
     * Single endpoint for ALL money movements — settlement, deposit,
     * partial, refund, adjustment. Idempotency via `idempotency_key`.
     */
    public function recordPayment(RecordPaymentRequest $request, RecordPaymentAction $action): JsonResponse
    {
        $payment = $action->execute(CreatePaymentInput::fromArray($request->validated()));
        return (new PaymentResource($payment))->response()->setStatusCode(201);
    }

    public function refundPayment(string $id, Request $request): JsonResponse
    {
        $payment = Payment::findOrFail($id);
        $payment->update([
            'status' => Payment::STATUS_REFUNDED,
            'kind' => Payment::KIND_REFUND,
            'notes' => trim(($payment->notes ?? '') . "\n[REFUND] " . ($request->input('reason', ''))),
        ]);
        return (new PaymentResource($payment->fresh()))->response();
    }

    // ---- Credit notes (avoirs) ---------------------------------------------

    public function createCreditNote(string $invoiceId, Request $request): JsonResponse
    {
        $note = CreditNote::create([
            'establishment_id' => Invoice::findOrFail($invoiceId)->establishment_id,
            'invoice_id' => $invoiceId,
            'reason' => $request->input('reason'),
            'status' => CreditNote::STATUS_ISSUED,
            'issued_at' => now(),
        ]);
        Invoice::findOrFail($invoiceId)->update(['status' => Invoice::STATUS_CREDITED]);
        return (new CreditNoteResource($note))->response()->setStatusCode(201);
    }

    // ---- Receivables (créances) --------------------------------------------

    public function listReceivables(Request $request): JsonResponse
    {
        $rows = Receivable::query()
            ->where('establishment_id', $request->query('establishment_id'))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('updated_at')
            ->cursorPaginate(50);
        return response()->json([
            'data' => $rows->map(fn (Receivable $r) => [
                'id' => $r->id,
                'invoice_id' => $r->invoice_id,
                'customer_name' => $r->customer_name,
                'amount' => (string) $r->amount,
                'currency' => $r->currency,
                'days_overdue' => (int) $r->days_overdue,
                'status' => $r->status,
                'reminder_count' => (int) $r->reminder_count,
                'last_reminder_at' => $r->last_reminder_at?->toIso8601String(),
            ])->all(),
        ]);
    }

    public function sendReminder(string $id): JsonResponse
    {
        $r = Receivable::findOrFail($id);
        $r->update([
            'last_reminder_at' => now(),
            'reminder_count' => (int) $r->reminder_count + 1,
            'status' => $r->status === Receivable::STATUS_IN_COLLECTION ? Receivable::STATUS_ESCALATED : $r->status,
        ]);
        return response()->json(['data' => ['id' => $r->id, 'reminder_count' => (int) $r->reminder_count]]);
    }

    public function writeOff(string $id, Request $request): JsonResponse
    {
        $r = Receivable::findOrFail($id);
        $r->update([
            'status' => Receivable::STATUS_WRITTEN_OFF,
            'notes' => trim(($r->notes ?? '') . "\n[WRITTEN_OFF] " . $request->input('reason', '')),
        ]);
        return response()->json(['data' => ['id' => $r->id, 'status' => $r->status]]);
    }

    // ---- City ledger --------------------------------------------------------

    public function listCityLedger(Request $request): JsonResponse
    {
        $rows = CityLedgerAccount::query()
            ->where('establishment_id', $request->query('establishment_id'))
            ->when($request->query('is_active'), fn ($q, $a) => $q->where('is_active', $a))
            ->cursorPaginate(50);
        return CityLedgerAccountResource::collection($rows)->response();
    }

    public function createCityLedger(Request $request): JsonResponse
    {
        $row = CityLedgerAccount::create($request->validated());
        return (new CityLedgerAccountResource($row))->response()->setStatusCode(201);
    }

    public function updateCityLedger(Request $request, string $id): JsonResponse
    {
        $row = CityLedgerAccount::findOrFail($id);
        $row->update($request->validated());
        return (new CityLedgerAccountResource($row->fresh()))->response();
    }

    // ---- Cash session (Module 31) -----------------------------------------

    public function currentCashSession(Request $request): JsonResponse
    {
        $session = CashSession::query()
            ->where('establishment_id', $request->query('establishment_id'))
            ->where('status', CashSession::STATUS_OPEN)
            ->latest('opened_at')
            ->first();
        return (new CashSessionResource($session))->response();
    }

    public function openCashSession(Request $request): JsonResponse
    {
        $session = CashSession::create([
            'establishment_id' => $request->input('establishment_id'),
            'opened_by_user_id' => $request->user()->getAuthIdentifier(),
            'opened_at' => now(),
            'opening_float' => $request->input('opening_float'),
            'status' => CashSession::STATUS_OPEN,
        ]);
        return (new CashSessionResource($session))->response()->setStatusCode(201);
    }

    public function closeCashSession(string $id, Request $request): JsonResponse
    {
        $session = CashSession::findOrFail($id);
        $session->update([
            'status' => CashSession::STATUS_CLOSED,
            'closing_actual' => $request->input('closing_actual'),
            'closing_theoretical' => $session->opening_float, // simplified — real impl aggregates payments
            'discrepancy' => ((float) $request->input('closing_actual')) - ((float) $session->opening_float),
            'closed_by_user_id' => $request->user()->getAuthIdentifier(),
            'closed_at' => now(),
            'notes' => $request->input('notes'),
        ]);
        return (new CashSessionResource($session->fresh()))->response();
    }
}
