<?php

declare(strict_types=1);

namespace App\Domain\Rate\Models;

use App\Support\Ids\UuidV7;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Module 8 — Trace d'une réduction promotionnelle réellement appliquée
 * à une réservation confirmée (M8-14/15, Chantier 28 — M8-É11).
 *
 * Écrite une seule fois, à la confirmation de la réservation qui a
 * consommé le code — jamais au devis (`QuoteReservationAction`), pour
 * ne pas décompter le quota d'un devis jamais transformé en
 * réservation. Table posée depuis le 16 juillet 2026
 * (`create_promo_yield_guest_tables`), jamais écrite jusqu'ici.
 *
 * @property string $id
 * @property string $promo_code_id
 * @property string $reservation_id
 * @property string|null $folio_id
 * @property string $discount_amount
 * @property string $reservation_total_before
 * @property string $reservation_total_after
 * @property string|null $guest_id
 * @property \Illuminate\Support\Carbon $redeemed_at
 */
class PromoCodeRedemption extends Model
{
    use HasUuids;

    /** Seule `redeemed_at` existe en base — pas de created_at/updated_at. */
    public $timestamps = false;

    protected $table = 'promo_code_redemptions';

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'promo_code_id',
        'reservation_id',
        'folio_id',
        'discount_amount',
        'reservation_total_before',
        'reservation_total_after',
        'guest_id',
        'redeemed_at',
    ];

    protected $casts = [
        'discount_amount' => 'decimal:4',
        'reservation_total_before' => 'decimal:4',
        'reservation_total_after' => 'decimal:4',
        'redeemed_at' => 'datetime',
    ];

    public function newUniqueId(): string
    {
        return UuidV7::fresh();
    }

    public function promoCode(): BelongsTo
    {
        return $this->belongsTo(PromoCode::class);
    }
}
