<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Subscribers to real-time events. The (online) back-office uses Laravel
| Reverb WebSockets. Offline terminals do NOT receive broadcasts — they
| sync via PowerSync (push on reconnect). Public channels stay empty by
| design.
|
*/

Broadcast::channel('group.{groupId}', function ($user, string $groupId): bool {
    // Phase 0.B wires the auth check.
    return $user->memberships()
        ->where('group_id', $groupId)
        ->exists();
});

Broadcast::channel('establishment.{establishmentId}', function ($user, string $establishmentId): bool {
    // Phase 0.B wires the auth check.
    return $user->establishments()
        ->where('establishment.id', $establishmentId)
        ->exists();
});
