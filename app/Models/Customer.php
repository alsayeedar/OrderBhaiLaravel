<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Customer extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'name',
        'phone',
        'address',
    ];

    public function returnedOrders(): HasMany
    {
        return $this->orders()->where('status', OrderStatus::Returned);
    }

    // Ignore the legacy counter, including values assigned by older demo seeders.
    protected function returnedCount(): Attribute
    {
        return Attribute::get(fn (): int => $this->returned_orders_count
            ?? $this->returnedOrders()->where('tenant_id', $this->tenant_id)->count());
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function isHighRisk(): bool
    {
        return $this->returned_count >= (int) config('orderbhai.risk_threshold', 2);
    }
}
