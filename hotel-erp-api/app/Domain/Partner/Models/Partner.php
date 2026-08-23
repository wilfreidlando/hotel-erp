<?php

declare(strict_types=1);

namespace App\Domain\Partner\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Partner\Enums\PartnerType;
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
 * M12 — Partenaire B2B (agence de voyage, tour-opérateur, entreprise
 * cliente). Fiche par établissement (D-073, même modèle que le
 * client hébergé, D-009) — jamais de rattachement groupe direct ici.
 *
 * @property string $id
 * @property string $establishment_id
 * @property PartnerType $type
 * @property string $name
 */
class Partner extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'partners';

    protected $fillable = [
        'establishment_id', 'type', 'name', 'legal_name', 'tax_id',
        'contact_name', 'email', 'phone', 'address', 'is_active',
    ];

    protected $casts = [
        'type' => PartnerType::class,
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

    public function contracts(): HasMany
    {
        return $this->hasMany(PartnerContract::class);
    }

    /**
     * M12-3 — un tarif négocié n'est applicable que pendant la
     * validité de son contrat. Le contrat actif à une date donnée
     * (par défaut aujourd'hui), s'il en existe un.
     */
    public function activeContractFor(?\DateTimeInterface $date = null): ?PartnerContract
    {
        $date ??= now();

        return $this->contracts()
            ->where('is_active', true)
            ->whereDate('valid_from', '<=', $date)
            ->whereDate('valid_until', '>=', $date)
            ->orderByDesc('valid_from')
            ->first();
    }
}
