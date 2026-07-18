<?php

declare(strict_types=1);

namespace App\Domain\Support\Actions\Inputs;

use App\Http\Requests\Api\V1\Support\ReplySupportTicketRequest;

final readonly class ReplySupportTicketInput
{
    public function __construct(
        public string $ticket_id,
        public ?string $author_user_id,
        public string $body,
        public bool $is_internal_note,
    ) {}

    public static function fromRequest(ReplySupportTicketRequest $request, string $ticketId): self
    {
        $data = $request->validated();
        $user = $request->user();

        return new self(
            ticket_id: $ticketId,
            author_user_id: (string) $user->getAuthIdentifier(),
            body: trim((string) $data['body']),
            is_internal_note: (bool) ($data['is_internal_note'] ?? false),
        );
    }
}
