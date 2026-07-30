<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Models;

use App\Domain\Purchasing\Enums\PurchaseRequestStatus;
use App\Support\Audit\ObservesAuditable;
use App\Support\Ids\UuidV7;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Purchasing — Internal purchase request.
 *
 * Lifecycle: DRAFT → PENDING_APPROVAL → APPROVED → CONVERTED (to PO).
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $number
 * @property string|null $department_id
 * @property PurchaseRequestStatus $status
 * @property string|null $requested_by
 * @property string|null $approved_by
 * @property \Illuminate\Support\Carbon|null $approved_at
 * @property string|null $rejected_by
 * @property \Illuminate\Support\Carbon|null $rejected_at
 * @property string|null $rejection_reason
 * @property string|null $converted_to_po_id
 * @property string $total_estimated
 * @property string $currency
 * @property string|null $justification
 * @property \Illuminate\Support\Carbon|null $due_date
 */
class PurchaseRequest extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'purchase_requests';

    protected $fillable = [
        'establishment_id', 'number', 'department_id', 'status',
        'requested_by', 'approved_by', 'approved_at', 'rejected_by',
        'rejected_at', 'rejection_reason', 'converted_to_po_id',
        'total_estimated', 'currency', 'justification', 'due_date',
    ];

    protected $casts = [
        'status' => PurchaseRequestStatus::class,
        'approved_at' => 'datetime',
        'rejected_at' => 'datetime',
        'total_estimated' => 'decimal:2',
        'due_date' => 'date',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function newUniqueId(): string
    {
        return UuidV7::generate();
    }

    public function lines(): HasMany
    {
        return $this->hasMany(PurchaseRequestLine::class, 'request_id');
    }

    public function purchaseOrder(): BelongsTo
    {
        return $this->belongsTo(PurchaseOrder::class, 'converted_to_po_id');
    }

    public function isTerminal(): bool
    {
        return $this->status->isTerminal();
    }

    public function transitionTo(PurchaseRequestStatus $next): void
    {
        if (! $this->status->canTransitionTo($next)) {
            throw new \RuntimeException(sprintf(
                'Cannot transition purchase request from %s to %s.',
                $this->status->value,
                $next->value,
            ));
        }
        $this->status = $next;
        $this->save();
    }
}
