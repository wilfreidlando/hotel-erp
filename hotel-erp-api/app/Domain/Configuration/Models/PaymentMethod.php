<?php

declare(strict_types=1);

namespace App\Domain\Configuration\Models;

use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Payment method configured for a given establishment.
 *
 * Vol.1 §Module 6:
 *   "Paramétrage des moyens de paiement acceptés par établissement."
 *
 * Examples: cash, card (Visa/Mastercard/Amex), mobile money
 * (Orange Money, MTN Mobile Money, Wave), bank transfer, check,
 * vouchers, corporate billing.
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $code
 * @property string $name
 * @property string|null $description
 * @property bool   $is_active
 * @property bool   $is_default
 * @property int    $display_order
 * @property array<string,mixed>|null $settings        provider-specific config (API keys, merchant ids)
 */
class PaymentMethod extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use SoftDeletes;

    protected $table = 'payment_methods';

    public const CODE_CASH = 'cash';
    public const CODE_CARD = 'card';
    public const CODE_MOBILE_MONEY = 'mobile_money';
    public const CODE_BANK_TRANSFER = 'bank_transfer';
    public const CODE_CHECK = 'check';
    public const CODE_VOUCHER = 'voucher';
    public const CODE_CORPORATE = 'corporate';

    protected $fillable = [
        'establishment_id',
        'code',
        'name',
        'description',
        'is_active',
        'is_default',
        'display_order',
        'settings',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'is_default' => 'boolean',
        'display_order' => 'integer',
        // ENCRYPTED at rest — provider API keys, merchant ids, and
        // webhook secrets are sensitive credentials. Laravel's
        // `encrypted:array` cast stores the JSON-serialized payload
        // as ciphertext (app key as the encryption key).
        'settings' => 'encrypted:array',
    ];
}
