<?php

declare(strict_types=1);

namespace App\Domain\Inventory\Actions\Inputs;

use App\Domain\Inventory\Enums\StockMovementType;

final readonly class RecordStockMovementInput
{
    public function __construct(
        public string $establishment_id,
        public string $stock_item_id,
        public string $warehouse_id,
        public StockMovementType $type,
        public string $quantity,            // signed (positive = IN, negative = OUT)
        public string $unit_cost = '0',
        public ?string $source_type = null, // morph key (pos_sale, minibar_consumption, etc.)
        public ?string $source_id = null,
        public ?string $reason = null,
        public ?string $stock_operation_id = null, // idempotency key (auto-generated UUID v7 if null)
        public ?string $actor_user_id = null,
        public ?string $terminal_id = null,
        public ?\DateTimeInterface $occurred_at = null,
        public bool $created_offline = false,
        public int $lamport_seq = 0,
        public ?string $lot_reference = null,
        public ?\DateTimeInterface $expiry_date = null,
        /**
         * Id généré côté client (UUIDv7) pour un mouvement enregistré
         * hors-ligne — la ligne locale optimiste et la ligne serveur
         * doivent partager le même id (chantier 5, Lot 6, ADR-0050
         * §2.7). `stock_operation_id` reste la clé de dédoublonnage ;
         * `id` ne sert qu'à l'affichage local immédiat.
         */
        public ?string $id = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            establishment_id: $data['establishment_id'],
            stock_item_id: $data['stock_item_id'],
            warehouse_id: $data['warehouse_id'],
            type: StockMovementType::from($data['type']),
            quantity: (string) $data['quantity'],
            unit_cost: (string) ($data['unit_cost'] ?? '0'),
            source_type: $data['source_type'] ?? null,
            source_id: $data['source_id'] ?? null,
            reason: $data['reason'] ?? null,
            stock_operation_id: $data['stock_operation_id'] ?? null,
            actor_user_id: $data['actor_user_id'] ?? null,
            terminal_id: $data['terminal_id'] ?? null,
            occurred_at: isset($data['occurred_at']) ? new \DateTimeImmutable($data['occurred_at']) : null,
            created_offline: (bool) ($data['created_offline'] ?? false),
            lamport_seq: (int) ($data['lamport_seq'] ?? 0),
            lot_reference: $data['lot_reference'] ?? null,
            expiry_date: isset($data['expiry_date']) ? new \DateTimeImmutable($data['expiry_date']) : null,
            id: $data['id'] ?? null,
        );
    }
}
