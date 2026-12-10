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
        'slug_changed_at',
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
            'slug_changed_at' => 'datetime',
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

    public function nextSlugChangeAt(): ?\Illuminate\Support\Carbon
    {
        return $this->slug_changed_at?->copy()->addMonth();
    }

    public function canChangeSlug(): bool
    {
        $nextAllowed = $this->nextSlugChangeAt();

        return $nextAllowed === null || now()->greaterThanOrEqualTo($nextAllowed);
    }

    /**
     * @return list<string>
     */
    public static function reservedSlugs(): array
    {
        return [
            'admin',
            'api',
            'app',
            'billing',
            'customers',
            'dashboard',
            'demo',
            'help',
            'login',
            'logout',
            'orderbhai',
            'orders',
            'products',
            'profile',
            'register',
            'settings',
            'shop',
            'staff',
            'storage',
            'support',
            'system',
            'team',
            'www',
        ];
    }

    /**
     * Evaluate whether a candidate store slug is valid, unreserved, and available.
     *
     * @return array{normalized: string, available: bool, message: string}
     */
    public static function evaluateSlug(self $tenant, string $raw): array
    {
        $normalized = Str::lower(trim($raw));

        if (strlen($normalized) < 3 || strlen($normalized) > 60) {
            return [
                'normalized' => $normalized,
                'available' => false,
                'message' => __('Slug must be between 3 and 60 characters.'),
            ];
        }

        if (! preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $normalized)) {
            return [
                'normalized' => $normalized,
                'available' => false,
                'message' => __('Use lowercase letters, numbers, and single hyphens only.'),
            ];
        }

        if (in_array($normalized, self::reservedSlugs(), true)) {
            return [
                'normalized' => $normalized,
                'available' => false,
                'message' => __('This store link is reserved.'),
            ];
        }

        if ($normalized === $tenant->slug) {
            return [
                'normalized' => $normalized,
                'available' => false,
                'message' => __('This is already your current store link.'),
            ];
        }

        if (static::query()->where('slug', $normalized)->whereKeyNot($tenant->id)->exists()) {
            return [
                'normalized' => $normalized,
                'available' => false,
                'message' => __('This store link is already taken.'),
            ];
        }

        return [
            'normalized' => $normalized,
            'available' => true,
            'message' => __('Available'),
        ];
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
