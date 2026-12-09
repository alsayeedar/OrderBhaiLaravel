<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Tenant extends Model
{
    use HasFactory;

    protected $fillable = [
        'shop_name',
        'slug',
        'owner_phone',
        'address',
        'status',
        'storefront_enabled',
        'storefront_tagline',
        'storefront_delivery_inside_dhaka',
        'storefront_delivery_outside_dhaka',
        'next_order_number',
    ];

    protected function casts(): array
    {
        return [
            'storefront_enabled' => 'boolean',
            'storefront_delivery_inside_dhaka' => 'decimal:2',
            'storefront_delivery_outside_dhaka' => 'decimal:2',
            'next_order_number' => 'integer',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function courierSettings(): HasMany
    {
        return $this->hasMany(CourierSetting::class);
    }

    public function codSettlements(): HasMany
    {
        return $this->hasMany(CodSettlement::class);
    }

    public function currentSubscription(): HasOne
    {
        return $this->hasOne(Subscription::class)
            ->where('status', 'active')
            ->latestOfMany('id');
    }

    public function currentPlan(): ?Plan
    {
        return $this->currentSubscription?->plan;
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    public function canServeStorefront(\App\Services\PlanLimiter $planLimiter): bool
    {
        return ! $this->isSuspended()
            && $this->storefront_enabled
            && $planLimiter->hasFeature($this, 'storefront');
    }

    public static function uniqueSlug(string $shopName): string
    {
        $base = Str::slug($shopName) ?: 'shop';
        $slug = $base;
        $counter = 2;

        while (static::query()->where('slug', $slug)->exists()) {
            $slug = "{$base}-{$counter}";
            $counter++;
        }

        return $slug;
    }
}
