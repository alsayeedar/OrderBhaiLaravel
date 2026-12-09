<?php

namespace Database\Factories;

use App\Models\CourierSetting;
use App\Models\Tenant;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CourierSetting>
 */
class CourierSettingFactory extends Factory
{
    protected $model = CourierSetting::class;

    public function definition(): array
    {
        return [
            'tenant_id' => Tenant::factory(),
            'courier' => 'mock',
            'api_key' => null,
            'secret_key' => null,
            'is_active' => true,
        ];
    }
}
