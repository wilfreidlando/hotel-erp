<?php

declare(strict_types=1);

namespace App\Domain\Maintenance\Actions\Inputs;

use App\Http\Requests\Api\V1\Maintenance\CloseMaintenanceTicketRequest;

/**
 * Input DTO for closing a maintenance ticket.
 */
final readonly class CloseMaintenanceTicketInput
{
    public function __construct(
        public string $closed_by_user_id,
        public ?string $resolution_note,
    ) {}

    public static function fromRequest(CloseMaintenanceTicketRequest $request): self
    {
        return new self(
            closed_by_user_id: (string) $request->user()->getAuthIdentifier(),
            resolution_note: $request->validated('resolution_note'),
        );
    }
}
