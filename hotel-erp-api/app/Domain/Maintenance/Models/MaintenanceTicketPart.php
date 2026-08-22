<?php

declare(strict_types=1);

namespace App\Domain\Maintenance\Models;

use App\Domain\Inventory\Models\StockItem;
use App\Support\Ids\UuidV7;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Chantier 9 — M16-7/M16-13 : une pièce détachée consommée lors d'une
 * intervention. Un fait ajouté à la résolution du ticket, jamais
 * réécrit ensuite — voir la migration de création pour le
 * raisonnement complet.
 *
 * @property string $id
 * @property string $establishment_id
 * @property string $maintenance_ticket_id
 * @property string $stock_item_id
 * @property string $quantity
 * @property string|null $unit_cost_snapshot
 */
class MaintenanceTicketPart extends Model
{
    use BelongsToTenant;
    use HasUuids;

    protected $table = 'maintenance_ticket_parts';

    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'establishment_id',
        'maintenance_ticket_id',
        'stock_item_id',
        'quantity',
        'unit_cost_snapshot',
    ];

    public function newUniqueId(): string
    {
        return UuidV7::generate();
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(MaintenanceTicket::class, 'maintenance_ticket_id');
    }

    public function stockItem(): BelongsTo
    {
        return $this->belongsTo(StockItem::class, 'stock_item_id');
    }
}
