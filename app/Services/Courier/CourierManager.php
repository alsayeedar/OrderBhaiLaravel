<?php

namespace App\Services\Courier;

use App\Models\CourierSetting;
use App\Models\Tenant;
use InvalidArgumentException;

class CourierManager
{
    public function driver(Tenant $tenant, ?string $courierName = null): CourierDriver
    {
        $name = $courierName ?: $this->defaultCourierFor($tenant);

        return match ($name) {
            'mock' => app(MockCourierDriver::class),
            default => throw new InvalidArgumentException("Courier driver [{$name}] is not available."),
        };
    }

    public function defaultCourierFor(Tenant $tenant): string
    {
        $active = CourierSetting::withoutGlobalScopes()
            ->where('tenant_id', $tenant->id)
            ->where('is_active', true)
            ->value('courier');

        return $active ?: (string) config('orderbhai.default_courier', 'mock');
    }

    /**
     * @return array<string, string>
     */
    public function availableDrivers(): array
    {
        return [
            'mock' => 'Mock Courier (Demo)',
        ];
    }
}
