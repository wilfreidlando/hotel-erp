<?php

declare(strict_types=1);

namespace App\Domain\Identity\Actions;

use App\Domain\Establishment\Models\Group;
use App\Domain\Establishment\Models\Establishment;
use App\Domain\Identity\Models\User;
use App\Domain\Identity\Models\UserSession;
use App\Domain\Subscription\Models\Subscription;

/**
 * Immutable result returned by {@see SignupAction}.
 *
 * Carries enough context for the controller to build the API
 * response without re-querying.
 */
final readonly class SignupResult
{
    public function __construct(
        public User $user,
        public Group $group,
        public Establishment $establishment,
        public Subscription $subscription,
        public string $token,
        public UserSession $session,
    ) {}
}
