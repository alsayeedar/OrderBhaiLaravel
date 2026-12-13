<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PaymentSetting extends Model
{
    protected $fillable = [
        'gateway',
        'is_active',
        'is_sandbox',
        'public_key',
        'secret_key',
        'username',
        'password',
        'webhook_secret',
        'callback_url',
    ];

    protected $hidden = [
        'public_key',
        'secret_key',
        'username',
        'password',
        'webhook_secret',
        'callback_url',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'is_sandbox' => 'boolean',
            'public_key' => 'encrypted',
            'secret_key' => 'encrypted',
            'username' => 'encrypted',
            'password' => 'encrypted',
            'webhook_secret' => 'encrypted',
        ];
    }

    public function isConfigured(): bool
    {
        return match ($this->gateway) {
            'stripe' => filled($this->secret_key),
            'bkash' => filled($this->public_key) && filled($this->secret_key) && filled($this->username) && filled($this->password),
            'mock' => true,
            default => false,
        };
    }

    public function maskedPublicKey(): ?string
    {
        return self::maskSecret($this->public_key);
    }

    public function maskedSecretKey(): ?string
    {
        return self::maskSecret($this->secret_key);
    }

    public function maskedUsername(): ?string
    {
        return self::maskSecret($this->username);
    }

    public function maskedPassword(): ?string
    {
        return self::maskSecret($this->password);
    }

    public function maskedWebhookSecret(): ?string
    {
        return self::maskSecret($this->webhook_secret);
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
