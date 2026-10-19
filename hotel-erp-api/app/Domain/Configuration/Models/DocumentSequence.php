<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Per-establishment, per-document-type numbering sequence.
 *
 * Vol.1 §Module 6:
 *   "Numérotation personnalisable des documents (facturier, bons
 *    de commande, avoirs) : préfixe, format, remise à zéro annuelle
 *    ou continue."
 *
 * Concrete example: an invoice on 14 July 2026 with prefix "INV"
 * and yearly reset would be `INV-2026-000123` (after 122 prior
 * invoices in 2026).
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $document_type
 * @property string $prefix
 * @property int    $padding
 * @property string $reset_strategy                     yearly | continuous
 * @property int    $last_value
 * @property int    $last_year
 */
class DocumentSequence extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;

    protected $table = 'document_sequences';

    public const TYPE_INVOICE = 'invoice';
    public const TYPE_CREDIT_NOTE = 'credit_note';
    public const TYPE_QUOTE = 'quote';
    public const TYPE_CONTRACT = 'contract';
    public const TYPE_REGISTRATION_CARD = 'registration_card';

    public const RESET_YEARLY = 'yearly';
    public const RESET_CONTINUOUS = 'continuous';

    protected $fillable = [
        'establishment_id',
        'document_type',
        'prefix',
        'padding',
        'reset_strategy',
        'last_value',
        'last_year',
        // D-102b — colonnes ajoutées par la migration d'extension
        // daily-reset (`2026_08_01_000010_*`) mais pas exposées
        // en fillable. Le seeder doit pouvoir les initialiser à 0
        // et null sans `MassAssignmentException`.
        'date_key',
        'current_value',
    ];

    protected $casts = [
        'padding' => 'integer',
        'last_value' => 'integer',
        'last_year' => 'integer',
    ];
}
