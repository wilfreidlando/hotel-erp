<?php

declare(strict_types=1);

namespace App\Domain\Purchasing\Models;

use App\Domain\Establishment\Models\Establishment;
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
 * Purchasing — Supplier directory entry.
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $code
 * @property string $name
 * @property string|null $legal_name
 * @property string|null $tax_id
 * @property string|null $contact_name
 * @property string|null $email
 * @property string|null $phone
 * @property array|null $address
 * @property int $payment_terms_days
 * @property string $currency
 * @property string $preferred_language
 * @property bool $is_active
 * @property string|null $notes
 */
class Supplier extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;
    use SoftDeletes;

    protected $table = 'suppliers';

    protected $fillable = [
        'establishment_id', 'code', 'name', 'legal_name', 'tax_id',
        'contact_name', 'email', 'phone', 'address', 'payment_terms_days',
        'currency', 'preferred_language', 'is_active', 'notes',
    ];

    protected $casts = [
        'address' => 'array',
        'payment_terms_days' => 'integer',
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

    public function purchaseOrders(): HasMany
    {
        return $this->hasMany(PurchaseOrder::class, 'supplier_id');
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(SupplierInvoice::class, 'supplier_id');
    }
}
