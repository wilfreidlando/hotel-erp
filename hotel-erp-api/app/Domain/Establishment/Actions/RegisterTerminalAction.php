<?php

declare(strict_types=1);

namespace App\Domain\Establishment\Actions;

use App\Domain\Establishment\Actions\Inputs\RegisterTerminalInput;
use App\Domain\Establishment\Events\TerminalRegistered;
use App\Domain\Establishment\Models\Terminal;
use App\Domain\Support\BaseAction;

/**
 * Registers a new terminal in an establishment.
 *
 * Flow:
 *   - Persist the terminal with status = active.
 *   - Emit `TerminalRegistered` (queued listeners drop caches and
 *     notify the group admin).
 *   - Return the persisted model.
 */
final class RegisterTerminalAction extends BaseAction
{
    public function execute(RegisterTerminalInput $input): Terminal
    {
        return $this->transaction(function () use ($input): Terminal {
            $terminal = Terminal::create([
                'establishment_id' => $input->establishment_id,
                'department_id' => $input->department_id,
                'name' => $input->name,
                'type' => $input->type,
                'device_id' => $input->device_id,
                'platform' => $input->platform,
                'app_version' => $input->app_version,
                'status' => Terminal::STATUS_ACTIVE,
                'capabilities' => $input->capabilities,
                'last_seen_at' => null,
            ]);

            $this->emit(new TerminalRegistered(
                establishment: $terminal->establishment,
                terminalId: $terminal->id,
                actorId: $input->actor_id,
            ));

            return $terminal;
        });
    }
}
