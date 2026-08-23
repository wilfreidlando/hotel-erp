<?php

declare(strict_types=1);

namespace App\Domain\Folio\Actions\Inputs;

use App\Support\Ids\UuidV7;

final readonly class OpenFolioInput
{
    public function __construct(
        public string $establishment_id,
        public string $reservation_id,
        public string $guest_id,
        public string $currency = 'EUR',
        public string $opened_by_user_id,
        public ?string $idempotency_key = null,
        public bool $created_offline = false,
        public ?string $terminal_id = null,
        // Chantier 2 (23 août 2026), trouvé en construisant
        // `FolioController::store()` : `OpenFolioAction::execute()`
        // lit `$input->folio_type`/`$input->city_ledger_account_id`
        // depuis toujours (M3 — multi-folios), mais cette classe ne
        // les a jamais déclarés — l'accès via `??` ne fatalait pas
        // (comportement propre à l'opérateur de coalescence sur une
        // propriété non déclarée) mais retombait systématiquement sur
        // `GUEST`/`null`. Le sélecteur de type de folio du front
        // (`FolioTypeSelector`) n'a donc jamais pu ouvrir autre chose
        // qu'un folio GUEST, silencieusement.
        public ?string $folio_type = null,
        public ?string $city_ledger_account_id = null,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            establishment_id: $data['establishment_id'],
            reservation_id: $data['reservation_id'],
            guest_id: $data['guest_id'],
            currency: $data['currency'] ?? 'EUR',
            opened_by_user_id: $data['opened_by_user_id'] ?? (string) UuidV7::fresh(),
            idempotency_key: $data['idempotency_key'] ?? null,
            created_offline: (bool) ($data['created_offline'] ?? false),
            terminal_id: $data['terminal_id'] ?? null,
            folio_type: $data['folio_type'] ?? null,
            city_ledger_account_id: $data['city_ledger_account_id'] ?? null,
        );
    }
}