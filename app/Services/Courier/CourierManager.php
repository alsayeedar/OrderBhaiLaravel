<?php

namespace App\Services\Courier;

use App\Models\CourierSetting;
use App\Models\Tenant;
use InvalidArgumentException;

class CourierManager
{
    public function driver(Tenant $tenant, ?string $courierName = null, array $parcel = []): CourierDriver
    {
        $name = $courierName ?: $this->defaultCourierFor($tenant);

        return match ($name) {
            'steadfast' => new SteadfastCourierDriver(
                $tenant->courierSettings()->withoutGlobalScopes()->where('courier', 'steadfast')->firstOrFail()
            ),
            'pathao' => new PathaoCourierDriver($tenant->courierSettings()->withoutGlobalScopes()->where('courier', 'pathao')->firstOrFail(), $parcel),
            'redx' => new RedxCourierDriver($tenant->courierSettings()->withoutGlobalScopes()->where('courier', 'redx')->firstOrFail(), $parcel),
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
    public function availableDrivers(Tenant $tenant): array
    {
        return [
            'mock' => 'Mock Courier (Demo)',
            ...match ($this->defaultCourierFor($tenant)) {
                'pathao' => config('orderbhai.pathao_enabled') ? ['pathao' => 'Pathao (Live)'] : [],
                'redx' => config('orderbhai.redx_enabled') ? ['redx' => 'RedX (Live)'] : [],
                'steadfast' => config('orderbhai.steadfast_enabled') ? ['steadfast' => 'Steadfast (Live)'] : [],
                default => [],
            },
        ];
    }
}
