<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CodReport
{
    public function summary(Tenant $tenant): array
    {
        $today = now('Asia/Dhaka')->startOfDay();
        $cutoff = fn (int $days) => $today->copy()->subDays($days)->setTimezone(config('app.timezone'));
        $balance = 'round(c.expected_amount - c.courier_fee - c.received_amount, 2)';
        $open = "c.status in ('pending','short') and {$balance} > 0";

        $rows = DB::table('cod_settlements as c')
            ->join('shipments as s', 's.id', '=', 'c.shipment_id')
            ->where('c.tenant_id', $tenant->id)->where('s.tenant_id', $tenant->id)
            ->select('s.courier_name')
            ->selectRaw("sum(c.expected_amount) as gross, sum(c.courier_fee) as fees, sum(c.received_amount) as received,
                sum(case when c.status = 'pending' and {$balance} > 0 then {$balance} else 0 end) as pending,
                sum(case when c.status = 'short' and {$balance} > 0 then {$balance} else 0 end) as shortfall,
                min(case when c.status = 'pending' then c.created_at end) as oldest,
                sum(case when {$open} and c.created_at < ? then 1 else 0 end) as aged", [$cutoff(7)])
            ->selectRaw("sum(case when {$open} and c.created_at >= ? then {$balance} else 0 end) as recent,
                sum(case when {$open} and c.created_at < ? and c.created_at >= ? then {$balance} else 0 end) as week,
                sum(case when {$open} and c.created_at < ? and c.created_at >= ? then {$balance} else 0 end) as fortnight,
                sum(case when {$open} and c.created_at < ? then {$balance} else 0 end) as overdue",
                [$cutoff(3), $cutoff(3), $cutoff(7), $cutoff(7), $cutoff(14), $cutoff(14)])
            ->groupBy('s.courier_name')->orderBy('s.courier_name')->get();

        $oldest = $rows->min('oldest');
        $total = fn (string $field) => round($rows->sum($field), 2);

        return [
            'byCourier' => $rows,
            'totalPending' => $total('pending'),
            'totalShort' => $total('shortfall'),
            'outstanding' => round($total('pending') + $total('shortfall'), 2),
            'oldestPendingDays' => $oldest ? (int) Carbon::parse($oldest)->timezone('Asia/Dhaka')->startOfDay()->diffInDays($today) : null,
            'agedCount' => (int) $rows->sum('aged'),
            'aging' => ['0–3 days' => $total('recent'), '4–7 days' => $total('week'), '8–14 days' => $total('fortnight'), '15+ days' => $total('overdue')],
        ];
    }
}
