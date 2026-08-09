<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions\Inputs;

use Illuminate\Http\Request;

/**
 * Transport DTO for designating a director at an establishment.
 *
 * `group_id` is server-resolved from `current_group_id` (the route
 * middleware `group.context` enforces it). The actor is the
 * authenticated user — never taken from the body.
 */
final readonly class DesignateDirectorInput
{
    public function __construct(
        public string $establishment_id,
        public string $email,
        public string $group_id,
        public string $actor_id,
    ) {}

    public static function fromRequest(Request $request, string $establishmentId): self
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:256'],
        ]);

        $groupId = (string) $request->attributes->get('current_group_id');

        return new self(
            establishment_id: $establishmentId,
            email: $data['email'],
            group_id: $groupId,
            actor_id: (string) $request->user()?->getAuthIdentifier(),
        );
    }
}
