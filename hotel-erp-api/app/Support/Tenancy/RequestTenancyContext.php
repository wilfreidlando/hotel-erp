<?php

declare(strict_types=1);

namespace App\Support\Tenancy;

use App\Support\Tenancy\Contracts\TenancyContext;

final class RequestTenancyContext implements TenancyContext
{
    private ?string $establishmentId = null;
    private ?string $terminalId = null;
    private ?string $userId = null;

    public function currentEstablishmentId(): ?string
    {
        return $this->establishmentId;
    }

    public function currentTerminalId(): ?string
    {
        return $this->terminalId;
    }

    public function currentUserId(): ?string
    {
        return $this->userId;
    }

    public function set(?string $establishmentId, ?string $terminalId, ?string $userId): void
    {
        $this->establishmentId = $establishmentId;
        $this->terminalId = $terminalId;
        $this->userId = $userId;
    }

    public function reset(): void
    {
        $this->establishmentId = null;
        $this->terminalId = null;
        $this->userId = null;
    }
}
