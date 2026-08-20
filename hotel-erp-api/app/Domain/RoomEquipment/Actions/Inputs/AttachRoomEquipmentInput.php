<?php

declare(strict_types=1);

namespace App\Domain\RoomEquipment\Actions\Inputs;

final readonly class AttachRoomEquipmentInput
{
    public function __construct(
        public string $room_id,
        public string $equipment_id,
        public int $quantity = 1,
        public ?string $serial_number = null,
        public ?string $notes = null,
    ) {}
}