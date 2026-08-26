<?php

declare(strict_types=1);

namespace App\Domain\Cash\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Support\Audit\ObservesAuditable;
use App\Support\Ids\UuidV7;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cash session denomination count — closes M31-4.
 *
 * One row per (cash_session, denomination). The total counted cash
 * is `SUM(count × denomination_value)` over the rows of a session.
 *
 * `denomination_value` is stored in the establishment's currency
 * (e.g. 500 XAF, 1 000 XAF, 2 000 XAF, 5 000 XAF, 10 000 XAF).
 */
class CashSessionDenomination extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;

    protected $table = 'cash_session_denominations';

    protected $fillable = [
        'establishment_id', 'cash_session_id', 'currency',
        'denomination_value', 'count', 'notes',
        'declared_by_user_id', 'declared_at',
    ];

    protected $casts = [
        'denomination_value' => 'decimal:2',
        'count' => 'integer',
        'declared_at' => 'datetime',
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

    public function session(): BelongsTo
    {
        return $this->belongsTo(CashSession::class, 'cash_session_id');
    }
}
