<?php

namespace App\Services\Tenancy;

class TenantContext
{
    private ?int $tenantId = null;

    public function set(?int $id): void
    {
        $this->tenantId = $id;
    }

    public function clear(): void
    {
        $this->tenantId = null;
    }

    public function id(): ?int
    {
        return $this->tenantId;
    }

    public function has(): bool
    {
        return $this->tenantId !== null;
    }
}
