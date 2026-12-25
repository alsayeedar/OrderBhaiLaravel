<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'order_number',
        'customer_id',
        'recipient_name',
        'recipient_phone',
        'recipient_address',
        'booking_token',
        'booking_courier',
        'booking_started_at',
        'created_by',
        'status',
        'source',
        'subtotal',
        'delivery_charge',
        'discount',
        'total_amount',
        'advance_paid',
        'cod_amount',
        'notes',
        'confirmed_at',
        'packed_at',
        'shipped_at',
        'delivered_at',
        'returned_at',
        'cancelled_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'subtotal' => 'decimal:2',
            'delivery_charge' => 'decimal:2',
            'discount' => 'decimal:2',
            'total_amount' => 'decimal:2',
            'advance_paid' => 'decimal:2',
            'cod_amount' => 'decimal:2',
            'booking_started_at' => 'datetime',
            'confirmed_at' => 'datetime',
            'packed_at' => 'datetime',
            'shipped_at' => 'datetime',
            'delivered_at' => 'datetime',
            'returned_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function canResolveBooking(): bool
    {
        return $this->booking_started_at !== null && $this->booking_started_at->lte(now()->subMinutes(5));
    }

    public function isStorefront(): bool
    {
        return $this->source === 'storefront';
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)
            ->orderBy('created_at')
            ->orderBy('id');
    }

    public function shipment(): HasOne
    {
        return $this->hasOne(Shipment::class);
    }
}
