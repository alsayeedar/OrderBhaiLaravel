<?php

namespace App\Services;

use App\Enums\SettlementStatus;
use App\Models\CodSettlement;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

class CodSettlementService
{
    public function createForDeliveredOrder(Order $order): ?CodSettlement
    {
        $codCents = (int) round(((float) $order->cod_amount) * 100);
        if ($codCents <= 0) {
            return null;
        }

        $shipment = $order->shipment()->first();
        if (! $shipment) {
            return null;
        }

        $existing = CodSettlement::withoutGlobalScopes()
            ->where('shipment_id', $shipment->id)
            ->first();

        if ($existing) {
            return $existing;
        }

        return CodSettlement::query()->create([
            'tenant_id' => $order->tenant_id,
            'shipment_id' => $shipment->id,
            'expected_amount' => number_format($codCents / 100, 2, '.', ''),
            'courier_fee' => '0.00',
            'received_amount' => '0.00',
            'status' => SettlementStatus::Pending,
        ]);
    }

    public function recordPayment(CodSettlement $settlement, array $data): CodSettlement
    {
        return DB::transaction(function () use ($settlement, $data) {
            $locked = CodSettlement::withoutGlobalScopes()
                ->where('tenant_id', $settlement->tenant_id)
                ->whereKey($settlement->id)
                ->lockForUpdate()
                ->firstOrFail();

            $expectedCents = (int) round(((float) $locked->expected_amount) * 100);
            $feeCents = (int) round(((float) $data['courier_fee']) * 100);
            $receivedCents = (int) round(((float) $data['received_amount']) * 100);

            $netExpectedCents = $expectedCents - $feeCents;

            $status = match (true) {
                $receivedCents === $netExpectedCents => SettlementStatus::Settled,
                $receivedCents < $netExpectedCents => SettlementStatus::Short,
                default => SettlementStatus::Excess,
            };

            $locked->update([
                'courier_fee' => number_format($feeCents / 100, 2, '.', ''),
                'received_amount' => number_format($receivedCents / 100, 2, '.', ''),
                'status' => $status,
                'settled_on' => $data['settled_on'],
                'note' => $data['note'] ?? null,
            ]);

            return $locked->fresh(['shipment.order.customer']);
        });
    }
}
