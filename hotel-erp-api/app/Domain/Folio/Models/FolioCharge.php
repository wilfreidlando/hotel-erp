<?php

declare(strict_types=1);

namespace App\Domain\Folio\Models;

use App\Domain\Folio\Enums\FolioChargeSource;
use App\Support\Audit\ObservesAuditable;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * One line of a folio. Charges are append-only in business logic
 * (a charge is never updated — a correction posts a reverse charge).
 *
 * `source` discriminates where the charge came from. When a source
 * ID is set (e.g. `pos_sale_line_id`), the folio can be reverse-posted
 * to the source document on dispute.
 *
 * @property string $id
 * @property string $folio_id
 * @property string|null $pos_sale_line_id
 * @property string|null $reservation_line_id
 * @property string|null $spa_booking_id
 * @property string|null $minibar_consumption_id
 * @property string|null $service_order_id
 * @property string $description
 * @property float $quantity
 * @property int $unit_price_cents
 * @property int $total_cents
 * @property string|null $tax_id
 * @property FolioChargeSource|null $source
 * @property string|null $source_reference
 */
class FolioCharge extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'folio_charges';

    protected $fillable = [
        'id', 'establishment_id', 'folio_id',
        'pos_sale_line_id', 'reservation_line_id',
        'spa_booking_id', 'minibar_consumption_id', 'service_order_id',
        'description', 'quantity', 'unit_price_cents', 'total_cents',
        'currency', 'tax_id', 'occurred_at', 'posted_by_user_id',
        'source', 'source_reference', 'lamport_seq', 'idempotency_key',
    ];

    protected $casts = [
        'quantity' => 'decimal:3',
        'unit_price_cents' => 'integer',
        'total_cents' => 'integer',
        'currency' => 'string',
        'occurred_at' => 'datetime',
        'source' => FolioChargeSource::class,
        'lamport_seq' => 'integer',
    ];

    public function uniqueIds(): array
    {
        return ['id'];
    }

    public function folio(): BelongsTo
    {
        return $this->belongsTo(Folio::class);
    }

    public function postedBy(): BelongsTo
    {
        return $this->belongsTo(\App\Domain\Identity\Models\User::class, 'posted_by_user_id');
    }

    public function tax(): BelongsTo
    {
        return $this->belongsTo(\App\Domain\Configuration\Models\Tax::class, 'tax_id');
    }
}