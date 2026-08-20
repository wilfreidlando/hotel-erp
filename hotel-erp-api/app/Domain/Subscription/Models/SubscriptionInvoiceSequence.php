<?php

declare(strict_types=1);

namespace App\Domain\Subscription\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

/**
 * Compteur global, séquentiel, sans trou ni doublon pour la
 * numérotation des factures SaaS. Une seule ligne en pratique
 * (créée à la volée par `NextSubscriptionInvoiceNumberAction`).
 *
 * @property string $id
 * @property string $document_type  invoice | credit_note
 * @property string $prefix
 * @property int $padding
 * @property string $reset_strategy  yearly | continuous
 * @property int $last_value
 * @property int $last_year
 */
class SubscriptionInvoiceSequence extends Model
{
    use HasUuids;

    protected $table = 'subscription_invoice_sequences';

    public const TYPE_INVOICE = 'invoice';
    public const TYPE_CREDIT_NOTE = 'credit_note';

    public const RESET_YEARLY = 'yearly';
    public const RESET_CONTINUOUS = 'continuous';

    protected $fillable = [
        'document_type',
        'prefix',
        'padding',
        'reset_strategy',
        'last_value',
        'last_year',
    ];

    protected $casts = [
        'padding' => 'integer',
        'last_value' => 'integer',
        'last_year' => 'integer',
    ];
}
