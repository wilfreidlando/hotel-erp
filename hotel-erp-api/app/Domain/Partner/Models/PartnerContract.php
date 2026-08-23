<?php

declare(strict_types=1);

namespace App\Domain\Partner\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Partner\Enums\CommissionMode;
use App\Domain\Rate\Models\RatePlan;
use App\Support\Audit\ObservesAuditable;
use App\Support\Ids\UuidV7;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * M12-2 — un contrat porte des conditions négociées (via
 * `rate_plan_id`, un `RatePlan` de type `NEGOTIATED`/`CORPORATE`),
 * une grille de commission et une durée de validité.
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $partner_id
 * @property string|null $rate_plan_id
 * @property CommissionMode|null $commission_mode
 * @property string|null $commission_rate
 * @property \Illuminate\Support\Carbon $valid_from
 * @property \Illuminate\Support\Carbon $valid_until
 */
class PartnerContract extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'partner_contracts';

    protected $fillable = [
        'establishment_id', 'partner_id', 'rate_plan_id', 'reference',
        'commission_mode', 'commission_rate', 'valid_from', 'valid_until',
        'is_active', 'notes',
    ];

    protected $casts = [
        'commission_mode' => CommissionMode::class,
        'commission_rate' => 'decimal:2',
        'valid_from' => 'date',
        'valid_until' => 'date',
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

    public function partner(): BelongsTo
    {
        return $this->belongsTo(Partner::class);
    }

    public function ratePlan(): BelongsTo
    {
        return $this->belongsTo(RatePlan::class);
    }

    /** M12-3 — le contrat est-il en vigueur à la date donnée ? */
    public function isValidOn(\DateTimeInterface $date): bool
    {
        return $this->is_active
            && $this->valid_from->lessThanOrEqualTo($date)
            && $this->valid_until->greaterThanOrEqualTo($date);
    }
}
