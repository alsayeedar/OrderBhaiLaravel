<x-print-layout :title="__('Packing slip :number', ['number' => $order->order_number])">
    <div class="space-y-6">
        <div class="no-print flex items-center justify-between gap-3 pb-4 border-b border-line">
            <a href="{{ route('orders.show', $order) }}" class="btn-tertiary">{{ __('Back to order') }}</a>
            <x-button type="button" onclick="window.print()">{{ __('Print packing slip') }}</x-button>
        </div>

        <header class="flex items-start justify-between gap-4 pb-4 border-b border-ink">
            <div>
                <p class="text-xs text-muted">{{ __('Packing slip') }}</p>
                <h1 class="text-2xl font-semibold text-ink tabular-nums">{{ $order->order_number }}</h1>
                <p class="text-sm text-ink mt-1">{{ $tenant->shop_name }}</p>
            </div>
            <div class="text-right">
                <p class="text-xs text-muted">{{ __('COD') }}</p>
                <p class="text-2xl font-semibold text-ink tabular-nums">
                    <x-money :amount="$order->cod_amount" />
                </p>
            </div>
        </header>

        <section class="pb-4 border-b border-line text-sm space-y-1">
            <p class="font-semibold text-ink">{{ __('Deliver to') }}</p>
            <p class="text-base font-medium text-ink">
                {{ $order->customer?->name }} &middot; <span class="tabular-nums">{{ $order->customer?->phone }}</span>
            </p>
            <p class="text-ink">{{ $order->customer?->address }}</p>
            @if ($order->shipment?->tracking_code)
                <p class="pt-1 font-medium text-ink tabular-nums">
                    {{ __('Tracking code:') }} {{ $order->shipment->tracking_code }} ({{ ucfirst($order->shipment->courier_name) }})
                </p>
            @endif
        </section>

        <table class="w-full border-collapse text-sm">
            <thead>
                <tr class="border-b border-ink text-left">
                    <th class="py-2 font-semibold">{{ __('Item') }}</th>
                    <th class="py-2 text-right font-semibold">{{ __('Quantity') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($order->items as $item)
                    <tr>
                        <td class="py-2 font-medium">{{ $item->product_name }}</td>
                        <td class="py-2 text-right tabular-nums">{{ $item->quantity }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        @if ($order->notes)
            <div class="pt-4 border-t border-line text-sm">
                <span class="font-semibold">{{ __('Notes:') }}</span> {{ $order->notes }}
            </div>
        @endif
    </div>
</x-print-layout>
