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
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Module 20 — Room service item (menu entry).
 *
 * Each item belongs to a section (breakfast, drinks, snacks…). The KDS
 * station routing drives which screen displays the ticket.
 */
class RoomServiceItem extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'room_service_items';

    protected $fillable = [
        'establishment_id', 'section', 'station', 'name', 'description', 'image_url',
        'price', 'tax_rate', 'tax_id', 'allergens', 'available_from', 'available_until',
        'prep_minutes', 'is_active',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'tax_rate' => 'decimal:4',
        'allergens' => 'array',
        'available_from' => 'datetime:H:i',
        'available_until' => 'datetime:H:i',
        'prep_minutes' => 'integer',
        'is_active' => 'boolean',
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

    public function tax(): BelongsTo
    {
        return $this->belongsTo(\App\Domain\Configuration\Models\Tax::class, 'tax_id');
    }
}
