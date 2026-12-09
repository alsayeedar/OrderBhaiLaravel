<?php

namespace App\Models;

use App\Enums\SettlementStatus;
use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CodSettlement extends Model
{
    use BelongsToTenant, HasFactory;

    protected $fillable = [
        'tenant_id',
        'shipment_id',
        'expected_amount',
        'courier_fee',
        'received_amount',
        'status',
        'settled_on',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'expected_amount' => 'decimal:2',
            'courier_fee' => 'decimal:2',
            'received_amount' => 'decimal:2',
            'status' => SettlementStatus::class,
            'settled_on' => 'date',
        ];
    }

    public function shipment(): BelongsTo
    {
        return $this->belongsTo(Shipment::class);
    }

    public function netExpected(): string
    {
        $expectedCents = (int) round(((float) $this->expected_amount) * 100);
        $feeCents = (int) round(((float) $this->courier_fee) * 100);

        return number_format(($expectedCents - $feeCents) / 100, 2, '.', '');
    }

    public function difference(): string
    {
        $netExpectedCents = (int) round(((float) $this->netExpected()) * 100);
        $receivedCents = (int) round(((float) $this->received_amount) * 100);

        return number_format(($receivedCents - $netExpectedCents) / 100, 2, '.', '');
    }

    public function pendingDays(): int
    {
        if ($this->status !== SettlementStatus::Pending || ! $this->created_at) {
            return 0;
        }

        return (int) $this->created_at->copy()->timezone('Asia/Dhaka')->startOfDay()
            ->diffInDays(now('Asia/Dhaka')->startOfDay());
    }

    public function isAged(int $days = 7): bool
    {
        return $this->status === SettlementStatus::Pending && $this->pendingDays() > $days;
    }
}
