<?php

declare(strict_types=1);

namespace App\Domain\RoomEquipment\Models;

use App\Domain\Establishment\Models\Establishment;
use App\Domain\Identity\Models\User;
use App\Domain\Room\Models\Room;
use App\Domain\RoomCategory\Models\Equipment;
use App\Support\Audit\ObservesAuditable;
use App\Support\Tenancy\BelongsToTenant;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * M2 — Équipement physique d'une chambre.
 *
 * Distinct de `RoomCategoryEquipment` (équipement type d'une catégorie).
 * Un équipement "réel" porte un numéro de série, des notes, une
 * quantité, alors qu'un équipement type est juste une définition.
 *
 * Modèle append-only — pas d'UPDATE recommandé (un équipement qui
 * change de série est un nouvel équipement, on désactive l'ancien).
 *
 * @property string $room_id
 * @property int $equipment_id
 * @property string $establishment_id
 * @property int $quantity
 * @property string|null $serial_number
 * @property string|null $notes
 * @property \Illuminate\Support\Carbon $created_at
 * @property \Illuminate\Support\Carbon $updated_at
 */
class RoomEquipment extends Model
{
    use BelongsToTenant;
    use HasFactory;
    use HasUuids;
    use ObservesAuditable;

    protected $table = 'room_equipment';
    public $incrementing = false;
    protected $primaryKey = null;
    protected $keyType = 'string';

    protected $fillable = [
        'room_id',
        'equipment_id',
        'establishment_id',
        'quantity',
        'serial_number',
        'notes',
    ];

    protected $casts = [
        'quantity' => 'integer',
    ];

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class, 'room_id');
    }

    public function equipment(): BelongsTo
    {
        return $this->belongsTo(Equipment::class, 'equipment_id');
    }
}