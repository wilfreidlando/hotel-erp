<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1\Purchasing;

use App\Domain\Purchasing\Actions\ApprovePurchaseOrderAction;
use App\Domain\Purchasing\Actions\ApprovePurchaseRequestAction;
use App\Domain\Purchasing\Actions\ApproveSupplierInvoiceAction;
use App\Domain\Purchasing\Actions\ConvertPurchaseRequestToPoAction;
use App\Domain\Purchasing\Actions\CreateGoodsReceiptAction;
use App\Domain\Purchasing\Actions\CreatePurchaseOrderAction;
use App\Domain\Purchasing\Actions\CreatePurchaseRequestAction;
use App\Domain\Purchasing\Actions\CreateSupplierAction;
use App\Domain\Purchasing\Actions\CreateSupplierInvoiceAction;
use App\Domain\Purchasing\Actions\Inputs\CreateGoodsReceiptInput;
use App\Domain\Purchasing\Actions\Inputs\CreatePurchaseOrderInput;
use App\Domain\Purchasing\Actions\Inputs\CreatePurchaseRequestInput;
use App\Domain\Purchasing\Actions\Inputs\CreateSupplierInput;
use App\Domain\Purchasing\Actions\Inputs\CreateSupplierInvoiceInput;
use App\Domain\Purchasing\Actions\PaySupplierInvoiceAction;
use App\Domain\Purchasing\Actions\SendPurchaseOrderAction;
use App\Domain\Purchasing\Actions\ThreeWayMatchAction;
use App\Domain\Purchasing\Enums\PurchaseOrderStatus;
use App\Domain\Purchasing\Enums\PurchaseRequestStatus;
use App\Domain\Purchasing\Enums\SupplierInvoiceStatus;
use App\Domain\Purchasing\Models\GoodsReceipt;
use App\Domain\Purchasing\Models\PurchaseOrder;
use App\Domain\Purchasing\Models\PurchaseRequest;
use App\Domain\Purchasing\Models\Supplier;
use App\Domain\Purchasing\Models\SupplierInvoice;
use App\Domain\Purchasing\Policies\PurchaseOrderPolicy;
use App\Domain\Purchasing\Policies\SupplierInvoicePolicy;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Purchasing\CreateGoodsReceiptRequest;
use App\Http\Requests\Api\V1\Purchasing\CreatePurchaseOrderRequest;
use App\Http\Requests\Api\V1\Purchasing\CreatePurchaseRequestRequest;
use App\Http\Requests\Api\V1\Purchasing\CreateSupplierInvoiceRequest;
use App\Http\Requests\Api\V1\Purchasing\CreateSupplierRequest;
use App\Http\Requests\Api\V1\Purchasing\UpdateSupplierRequest;
use App\Http\Resources\Purchasing\GoodsReceiptResource;
use App\Http\Resources\Purchasing\PurchaseOrderResource;
use App\Http\Resources\Purchasing\PurchaseRequestResource;
use App\Http\Resources\Purchasing\SupplierInvoiceResource;
use App\Http\Resources\Purchasing\SupplierResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Module 33 — Purchasing (Achats) API.
 *
 * Cycle: Demande → BC → Réception → Facture → 3-way match → Approve →
 * Pay. ADR-0028.
 */
final class PurchasingController extends Controller
{
    // ---- Suppliers ------------------------------------------------------

    public function listSuppliers(Request $request): JsonResponse
    {
        $suppliers = Supplier::query()
            ->where('establishment_id', $request->query('establishment_id'))
            ->when($request->query('is_active'), fn ($q, $a) => $q->where('is_active', $a))
            ->orderBy('name')
            ->cursorPaginate(100);
        return SupplierResource::collection($suppliers)->response();
    }

    public function createSupplier(CreateSupplierRequest $request, CreateSupplierAction $action): JsonResponse
    {
        $input = CreateSupplierInput::fromArray($request->validated());
        $supplier = $action->execute($input);
        return (new SupplierResource($supplier))->response()->setStatusCode(201);
    }

    public function showSupplier(string $id): JsonResponse
    {
        return (new SupplierResource(Supplier::findOrFail($id)))->response();
    }

    public function updateSupplier(UpdateSupplierRequest $request, string $id): JsonResponse
    {
        $supplier = Supplier::findOrFail($id);
        $supplier->update($request->validated());
        return (new SupplierResource($supplier->fresh()))->response();
    }

    // ---- Purchase requests ---------------------------------------------

    public function listPurchaseRequests(Request $request): JsonResponse
    {
        $reqs = PurchaseRequest::query()
            ->where('establishment_id', $request->query('establishment_id'))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('created_at')
            ->cursorPaginate(50);
        return PurchaseRequestResource::collection($reqs)->response();
    }

    public function createPurchaseRequest(CreatePurchaseRequestRequest $request, CreatePurchaseRequestAction $action): JsonResponse
    {
        $input = CreatePurchaseRequestInput::fromArray($request->validated());
        $req = $action->execute($input, $request->user()->getAuthIdentifier());
        return (new PurchaseRequestResource($req))->response()->setStatusCode(201);
    }

    public function showPurchaseRequest(string $id): JsonResponse
    {
        return (new PurchaseRequestResource(PurchaseRequest::with('lines')->findOrFail($id)))->response();
    }

    public function submitPurchaseRequest(string $id, Request $request): JsonResponse
    {
        $req = PurchaseRequest::findOrFail($id);
        $req->transitionTo(PurchaseRequestStatus::PENDING_APPROVAL);
        return (new PurchaseRequestResource($req->fresh()))->response();
    }

    public function approvePurchaseRequest(string $id, ApprovePurchaseRequestAction $action, Request $request): JsonResponse
    {
        $req = PurchaseRequest::findOrFail($id);
        $this->authorize('approve', [PurchaseOrderPolicy::class, $req]);
        $result = $action->execute($id, $request->user()->getAuthIdentifier());
        return (new PurchaseRequestResource($result))->response();
    }

    public function rejectPurchaseRequest(string $id, Request $request): JsonResponse
    {
        $req = PurchaseRequest::findOrFail($id);
        $req->transitionTo(PurchaseRequestStatus::REJECTED);
        $req->update([
            'rejected_by' => $request->user()->getAuthIdentifier(),
            'rejected_at' => now(),
            'rejection_reason' => $request->input('reason'),
        ]);
        return (new PurchaseRequestResource($req->fresh()))->response();
    }

    public function convertToPo(string $id, Request $request, ConvertPurchaseRequestToPoAction $action): JsonResponse
    {
        $supplierId = $request->input('supplier_id');
        $order = $action->execute($id, $supplierId, $request->user()->getAuthIdentifier());
        return (new PurchaseOrderResource($order))->response()->setStatusCode(201);
    }

    // ---- Purchase orders -----------------------------------------------

    public function listPurchaseOrders(Request $request): JsonResponse
    {
        $orders = PurchaseOrder::query()
            ->where('establishment_id', $request->query('establishment_id'))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->when($request->query('supplier_id'), fn ($q, $s) => $q->where('supplier_id', $s))
            ->orderByDesc('order_date')
            ->cursorPaginate(50);
        return PurchaseOrderResource::collection($orders)->response();
    }

    public function createPurchaseOrder(CreatePurchaseOrderRequest $request, CreatePurchaseOrderAction $action): JsonResponse
    {
        $input = CreatePurchaseOrderInput::fromArray($request->validated());
        $order = $action->execute($input, $request->user()->getAuthIdentifier());
        return (new PurchaseOrderResource($order))->response()->setStatusCode(201);
    }

    public function showPurchaseOrder(string $id): JsonResponse
    {
        return (new PurchaseOrderResource(PurchaseOrder::with('lines')->findOrFail($id)))->response();
    }

    public function approvePurchaseOrder(string $id, ApprovePurchaseOrderAction $action, Request $request): JsonResponse
    {
        $order = PurchaseOrder::findOrFail($id);
        $this->authorize('approve', [PurchaseOrderPolicy::class, $order]);
        $result = $action->execute($id, $request->user()->getAuthIdentifier());
        return (new PurchaseOrderResource($result))->response();
    }

    public function sendPurchaseOrder(string $id, SendPurchaseOrderAction $action, Request $request): JsonResponse
    {
        $order = PurchaseOrder::findOrFail($id);
        $this->authorize('send', [PurchaseOrderPolicy::class, $order]);
        $result = $action->execute($id, $request->user()->getAuthIdentifier());
        return (new PurchaseOrderResource($result))->response();
    }

    public function cancelPurchaseOrder(string $id, Request $request): JsonResponse
    {
        $order = PurchaseOrder::findOrFail($id);
        $order->transitionTo(PurchaseOrderStatus::CANCELLED);
        return (new PurchaseOrderResource($order->fresh()))->response();
    }

    // ---- Goods receipts -------------------------------------------------

    public function listGoodsReceipts(Request $request): JsonResponse
    {
        $receipts = GoodsReceipt::query()
            ->where('establishment_id', $request->query('establishment_id'))
            ->when($request->query('po_id'), fn ($q, $p) => $q->where('po_id', $p))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('received_at')
            ->cursorPaginate(50);
        return GoodsReceiptResource::collection($receipts)->response();
    }

    public function createGoodsReceipt(CreateGoodsReceiptRequest $request, CreateGoodsReceiptAction $action): JsonResponse
    {
        $po = PurchaseOrder::findOrFail($request->validated('po_id'));
        $this->authorize('receive', [PurchaseOrderPolicy::class, $po]);
        $input = CreateGoodsReceiptInput::fromArray($request->validated());
        $receipt = $action->execute($input, $request->user()->getAuthIdentifier());
        return (new GoodsReceiptResource($receipt))->response()->setStatusCode(201);
    }

    public function showGoodsReceipt(string $id): JsonResponse
    {
        return (new GoodsReceiptResource(GoodsReceipt::with('lines')->findOrFail($id)))->response();
    }

    public function validateGoodsReceipt(string $id): JsonResponse
    {
        // Validation happens inside CreateGoodsReceiptAction already.
        // This endpoint is kept for explicitness / re-validation flows.
        $receipt = GoodsReceipt::with('lines')->findOrFail($id);
        return (new GoodsReceiptResource($receipt))->response();
    }

    // ---- Supplier invoices ---------------------------------------------

    public function listSupplierInvoices(Request $request): JsonResponse
    {
        $invoices = SupplierInvoice::query()
            ->where('establishment_id', $request->query('establishment_id'))
            ->when($request->query('supplier_id'), fn ($q, $s) => $q->where('supplier_id', $s))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->orderByDesc('invoice_date')
            ->cursorPaginate(50);
        return SupplierInvoiceResource::collection($invoices)->response();
    }

    public function createSupplierInvoice(CreateSupplierInvoiceRequest $request, CreateSupplierInvoiceAction $action): JsonResponse
    {
        $input = CreateSupplierInvoiceInput::fromArray($request->validated());
        $invoice = $action->execute($input, $request->user()->getAuthIdentifier());
        return (new SupplierInvoiceResource($invoice))->response()->setStatusCode(201);
    }

    public function showSupplierInvoice(string $id): JsonResponse
    {
        return (new SupplierInvoiceResource(SupplierInvoice::findOrFail($id)))->response();
    }

    public function threeWayMatch(string $id, ThreeWayMatchAction $action, Request $request): JsonResponse
    {
        $invoice = SupplierInvoice::findOrFail($id);
        $this->authorize('threeWayMatch', [SupplierInvoicePolicy::class, $invoice]);
        $idempotencyKey = $request->header('Idempotency-Key');
        $result = $action->execute($id, $request->user()->getAuthIdentifier(), $idempotencyKey);
        return (new SupplierInvoiceResource($result))->response();
    }

    public function approveSupplierInvoice(string $id, ApproveSupplierInvoiceAction $action, Request $request): JsonResponse
    {
        $invoice = SupplierInvoice::findOrFail($id);
        $this->authorize('approve', [SupplierInvoicePolicy::class, $invoice]);
        $result = $action->execute($id, $request->user()->getAuthIdentifier());
        return (new SupplierInvoiceResource($result))->response();
    }

    public function disputeSupplierInvoice(string $id, Request $request): JsonResponse
    {
        $invoice = SupplierInvoice::findOrFail($id);
        $this->authorize('dispute', [SupplierInvoicePolicy::class, $invoice]);
        $invoice->transitionTo(SupplierInvoiceStatus::DISPUTED);
        $invoice->update([
            'dispute_reason' => $request->input('reason'),
            'status' => SupplierInvoiceStatus::DISPUTED->value,
        ]);
        return (new SupplierInvoiceResource($invoice->fresh()))->response();
    }

    public function paySupplierInvoice(string $id, PaySupplierInvoiceAction $action, Request $request): JsonResponse
    {
        $invoice = SupplierInvoice::findOrFail($id);
        $this->authorize('pay', [SupplierInvoicePolicy::class, $invoice]);
        $result = $action->execute($id, $request->user()->getAuthIdentifier());
        return (new SupplierInvoiceResource($result))->response();
    }

    // ---- Dashboard ------------------------------------------------------

    public function dashboard(Request $request): JsonResponse
    {
        $establishmentId = $request->query('establishment_id');
        return response()->json([
            'data' => [
                'pending_purchase_requests' => PurchaseRequest::query()
                    ->where('establishment_id', $establishmentId)
                    ->where('status', PurchaseRequestStatus::PENDING_APPROVAL->value)
                    ->count(),
                'open_purchase_orders' => PurchaseOrder::query()
                    ->where('establishment_id', $establishmentId)
                    ->whereIn('status', [
                        PurchaseOrderStatus::APPROVED->value,
                        PurchaseOrderStatus::SENT->value,
                        PurchaseOrderStatus::PARTIALLY_RECEIVED->value,
                    ])->count(),
                'pending_invoices' => SupplierInvoice::query()
                    ->where('establishment_id', $establishmentId)
                    ->whereIn('status', [
                        SupplierInvoiceStatus::PENDING_MATCH->value,
                        SupplierInvoiceStatus::THREE_WAY_MATCHED->value,
                        SupplierInvoiceStatus::TWO_WAY_MATCHED->value,
                        SupplierInvoiceStatus::DISPUTED->value,
                    ])->count(),
                'invoices_to_pay' => SupplierInvoice::query()
                    ->where('establishment_id', $establishmentId)
                    ->where('status', SupplierInvoiceStatus::APPROVED->value)
                    ->count(),
                'total_to_pay_amount' => (float) SupplierInvoice::query()
                    ->where('establishment_id', $establishmentId)
                    ->where('status', SupplierInvoiceStatus::APPROVED->value)
                    ->sum('total'),
            ],
            'meta' => [
                'request_id' => request()->headers->get('X-Request-Id', (string) \Illuminate\Support\Str::ulid()),
                'server_time' => now()->toIso8601String(),
            ],
        ]);
    }
}
