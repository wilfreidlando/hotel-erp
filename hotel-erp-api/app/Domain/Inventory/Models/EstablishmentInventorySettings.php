<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Models;

use App\Support\Audit\ObservesAuditable;
use App\Support\Ids\UuidV7;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Per-establishment inventory settings — Lot G of the M34 audit.
 *
 * Holds the small set of policy flags that govern how stock movements
 * are accepted or rejected. See ADR-0029 §5 for `allow_negative_*`
 * (defaults: SALE_CONSUMPTION and PURCHASE_RECEIPT allow negative
 * deltas to keep the cash register ringing; the rest opt-in per
 * establishment).
 */
class EstablishmentInventorySettings extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;

    protected $table = 'establishment_inventory_settings';

    protected $fillable = [
        'establishment_id',
        'allow_negative_purchase_receipt',
        'allow_negative_sale_consumption',
        'allow_negative_minibar_consumption',
        'allow_negative_maintenance_consumption',
        'allow_negative_room_service_consumption',
        'allow_negative_housekeeping_consumption',
        'allow_negative_wastage',
        'allow_negative_return_to_supplier',
        'inventory_variance_justification_threshold',
    ];

    protected $casts = [
        'allow_negative_purchase_receipt' => 'boolean',
        'allow_negative_sale_consumption' => 'boolean',
        'allow_negative_minibar_consumption' => 'boolean',
        'allow_negative_maintenance_consumption' => 'boolean',
        'allow_negative_room_service_consumption' => 'boolean',
        'allow_negative_housekeeping_consumption' => 'boolean',
        'allow_negative_wastage' => 'boolean',
        'allow_negative_return_to_supplier' => 'boolean',
        'inventory_variance_justification_threshold' => 'decimal:3',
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
        return $this->belongsTo(\App\Domain\Establishment\Models\Establishment::class);
    }

    /**
     * Resolve the `allow_negative_*` flag for a given movement type.
     * Returns `true` if the establishment has chosen to allow negative
     * stock after this movement; `false` otherwise.
     */
    public function allowsNegative(string $movementType): bool
    {
        return match ($movementType) {
            'PURCHASE_RECEIPT' => (bool) $this->allow_negative_purchase_receipt,
            'SALE_CONSUMPTION' => (bool) $this->allow_negative_sale_consumption,
            'MINIBAR_CONSUMPTION' => (bool) $this->allow_negative_minibar_consumption,
            'MAINTENANCE_CONSUMPTION' => (bool) $this->allow_negative_maintenance_consumption,
            'ROOM_SERVICE_CONSUMPTION' => (bool) $this->allow_negative_room_service_consumption,
            'HOUSEKEEPING_CONSUMPTION' => (bool) $this->allow_negative_housekeeping_consumption,
            'WASTAGE' => (bool) $this->allow_negative_wastage,
            'RETURN_TO_SUPPLIER' => (bool) $this->allow_negative_return_to_supplier,
            default => false,
        };
    }

    /**
     * Find or create the settings row for an establishment. Always
     * returns a row — callers can then read fields with safe defaults.
     */
    public static function forEstablishment(string $establishmentId): self
    {
        $defaults = [
            'allow_negative_purchase_receipt' => true,
            'allow_negative_sale_consumption' => true,
            'allow_negative_minibar_consumption' => false,
            'allow_negative_maintenance_consumption' => false,
            'allow_negative_room_service_consumption' => false,
            'allow_negative_housekeeping_consumption' => false,
            'allow_negative_wastage' => false,
            'allow_negative_return_to_supplier' => false,
            'inventory_variance_justification_threshold' => 0,
        ];
        // Use updateOrCreate to avoid race conditions where two
        // concurrent requests find no row and both try to insert,
        // tripping the UNIQUE constraint on establishment_id.
        return static::updateOrCreate(
            ['establishment_id' => $establishmentId],
            $defaults,
        );
    }
}