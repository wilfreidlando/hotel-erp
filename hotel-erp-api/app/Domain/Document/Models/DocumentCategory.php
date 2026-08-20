<?php

declare(strict_types=1);

namespace App\Domain\Document\Models;

use App\Domain\Document\Enums\DocumentCategoryCode;
use App\Domain\Document\Enums\OwnerEntityType;
use App\Domain\Establishment\Models\Establishment;
use App\Support\Audit\ObservesAuditable;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Catégorie documentaire — déclarée par établissement (M39-3, ADR-0051 §3).
 *
 * Une catégorie détermine : sa durée de conservation indicative (jamais lue
 * par du code, ADR-0052 §3.3), ses droits d'accès par défaut, son mode de
 * chiffrement (`contains_pii`), sa capacité d'anonymisation (`is_anonymisable`,
 * M39-9, M4-26).
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $code
 * @property string $label_fr
 * @property string $label_en
 * @property int|null $retention_days
 * @property bool $is_anonymisable
 * @property bool $requires_signature
 * @property bool $contains_pii
 * @property array<string, mixed>|null $default_rights
 */
class DocumentCategory extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;

    protected $table = 'document_categories';

    protected $fillable = [
        'establishment_id',
        'code',
        'label_fr',
        'label_en',
        'retention_days',
        'is_anonymisable',
        'requires_signature',
        'contains_pii',
        'default_rights',
    ];

    protected $casts = [
        'retention_days' => 'integer',
        'is_anonymisable' => 'boolean',
        'requires_signature' => 'boolean',
        'contains_pii' => 'boolean',
        'default_rights' => 'array',
    ];

    public function establishment(): BelongsTo
    {
        return $this->belongsTo(Establishment::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class, 'category_id');
    }

    public function codeEnum(): DocumentCategoryCode
    {
        return DocumentCategoryCode::from($this->code);
    }

    public function allowsOwnerType(OwnerEntityType $type): bool
    {
        return in_array(
            $type->value,
            $this->default_rights['allowed_owner_types'] ?? OwnerEntityType::databaseValues(),
            true,
        );
    }
}
