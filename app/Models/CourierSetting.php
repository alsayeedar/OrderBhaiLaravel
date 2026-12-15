<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CourierSetting extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'courier',
        'profile',
        'api_key',
        'secret_key',
        'is_active',
    ];

    protected $hidden = [
        'profile',
        'api_key',
        'secret_key',
    ];

    protected function casts(): array
    {
        return [
            'profile' => 'encrypted:array',
            'api_key' => 'encrypted',
            'secret_key' => 'encrypted',
            'is_active' => 'boolean',
        ];
    }

    public function maskedApiKey(): ?string
    {
        return self::maskSecret($this->api_key);
    }

    public function maskedSecretKey(): ?string
    {
        return self::maskSecret($this->secret_key);
    }

    private static function maskSecret(?string $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $len = strlen($value);
        if ($len <= 4) {
            return str_repeat('•', $len);
        }

        return str_repeat('•', 8).substr($value, -4);
    }
}
