<?php

declare(strict_types=1);

namespace App\Domain\Services\Models;

use App\Domain\Establishment\Models\Establishment;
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
 * Service Order aggregate — Modules 20 (Room Service) + 18 (Laundry).
 *
 * Single table reused by both services. The `source` column
 * discriminates the type. Lines inherit ServiceOrderLine shape;
 * laundry-specific fields (kind, color) live on the line itself
 * to avoid a JOIN for the common case (room service).
 */
class ServiceOrder extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_ACCEPTED = 'accepted';
    public const STATUS_IN_PROGRESS = 'in_progress';
    public const STATUS_READY = 'ready';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_CANCELLED = 'cancelled';

    public const SOURCE_ROOM_SERVICE = 'ROOM_SERVICE';
    public const SOURCE_LAUNDRY = 'LAUNDRY';
    public const SOURCE_MINIBAR = 'MINIBAR';
    public const SOURCE_SPA = 'SPA';
    public const SOURCE_CONFERENCE = 'CONFERENCE';
    public const SOURCE_EVENT = 'EVENT';
    public const SOURCE_OTHER = 'OTHER';

    public const PRIORITY_NORMAL = 'NORMAL';
    public const PRIORITY_EXPRESS = 'EXPRESS';
    public const PRIORITY_URGENT = 'URGENT';

    public const CHANNEL_STAFF = 'STAFF';
    public const CHANNEL_CLIENT_SELF_SERVICE = 'CLIENT_SELF_SERVICE';

    protected $table = 'service_orders';

    protected $fillable = [
        'establishment_id', 'reference', 'source', 'folio_id',
        'reservation_id', 'guest_id', 'guest_name', 'room_id',
        'room_number', 'status', 'priority', 'channel',
        'subtotal', 'tax_amount', 'total', 'currency', 'notes',
        'requested_for', 'delivered_at', 'created_by_user_id',
        'assigned_to_user_id',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'total' => 'decimal:2',
        'requested_for' => 'datetime',
        'delivered_at' => 'datetime',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function newUniqueId(): string
    {
        return UuidV7::generate();
    }

    public function establishment(): BelongsTo
    {
        return $this->belongsTo(Establishment::class);
    }

    public function lines(): HasMany
    {
        return $this->hasMany(ServiceOrderLine::class, 'order_id')->orderBy('sort_order');
    }

    public function recomputeTotal(): void
    {
        $subtotal = (float) $this->lines()->sum('amount');
        $this->update([
            'subtotal' => $subtotal,
            'total' => $subtotal + (float) $this->tax_amount,
        ]);
    }
}
