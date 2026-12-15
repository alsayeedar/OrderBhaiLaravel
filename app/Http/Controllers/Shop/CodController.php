<?php

namespace App\Http\Controllers\Shop;

use App\Enums\SettlementStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\RecordCodPaymentRequest;
use App\Models\CodSettlement;
use App\Services\CodReport;
use App\Services\CodSettlementService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CodController extends Controller
{
    use AuthorizesRequests;

    public function __construct(private readonly CodSettlementService $codService) {}

    public function index(Request $request, CodReport $report): View
    {
        $this->authorize('viewAny', CodSettlement::class);

        $status = (string) $request->query('status', 'all');
        $from = $request->query('from');
        $to = $request->query('to');

        $validStatuses = array_map(fn (SettlementStatus $s) => $s->value, SettlementStatus::cases());
        if ($status !== 'all' && ! in_array($status, $validStatuses, true)) {
            $status = 'all';
        }

        $monthStart = now('Asia/Dhaka')->startOfMonth()->toDateString();
        $monthEnd = now('Asia/Dhaka')->endOfMonth()->toDateString();

        $totalSettledThisMonth = (float) CodSettlement::query()
            ->where('status', '!=', SettlementStatus::Pending->value)
            ->whereBetween('settled_on', [$monthStart, $monthEnd])
            ->sum('received_amount');

        $settlements = CodSettlement::query()
            ->with(['shipment.order.customer'])
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($from, fn ($query) => $query->whereDate('created_at', '>=', $from))
            ->when($to, fn ($query) => $query->whereDate('created_at', '<=', $to))
            ->orderByRaw("CASE WHEN status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('cod.index', [
            'settlements' => $settlements,
            'activeStatus' => $status,
            'from' => $from,
            'to' => $to,
            'statuses' => SettlementStatus::cases(),
            ...$report->summary($request->user()->tenant),

            'totalSettledThisMonth' => $totalSettledThisMonth,

        ]);
    }

    public function receive(RecordCodPaymentRequest $request, CodSettlement $settlement): RedirectResponse
    {
        $this->authorize('recordPayment', $settlement);

        $updated = $this->codService->recordPayment($settlement, $request->validated());
        $orderNumber = $updated->shipment?->order?->order_number ?? "#{$updated->id}";

        return redirect()
            ->route('cod.index')
            ->with('toast', __("COD payment recorded for {$orderNumber}."));
    }
}
