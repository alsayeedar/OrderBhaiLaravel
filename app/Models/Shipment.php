<?php

namespace App\Models;

use App\Enums\CourierStatus;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Shipment extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'order_id',
        'courier_name',
        'tracking_code',
        'delivery_status',
        'courier_response',
        'dispatched_at',
        'delivered_at',
        'returned_at',
        'last_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'delivery_status' => CourierStatus::class,
            'courier_response' => 'array',
            'dispatched_at' => 'datetime',
            'delivered_at' => 'datetime',
            'returned_at' => 'datetime',
            'last_synced_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function codSettlement(): HasOne
    {
        return $this->hasOne(CodSettlement::class);
    }
}
