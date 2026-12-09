<x-print-layout :title="__('Invoice :number', ['number' => $order->order_number])">
    <div class="space-y-6">
        <div class="no-print flex items-center justify-between gap-3 pb-4 border-b border-line">
            <a href="{{ route('orders.show', $order) }}" class="btn-tertiary">{{ __('Back to order') }}</a>
            <x-button type="button" onclick="window.print()">{{ __('Print invoice') }}</x-button>
        </div>

        <header class="flex items-start justify-between gap-4 pb-4 border-b border-ink">
            <div>
                <h1 class="text-2xl font-semibold text-ink">{{ $tenant->shop_name }}</h1>
                @if ($tenant->address)
                    <p class="text-sm text-ink mt-1">{{ $tenant->address }}</p>
                @endif
                @if ($tenant->owner_phone)
                    <p class="text-sm text-ink tabular-nums">{{ $tenant->owner_phone }}</p>
                @endif
            </div>
            <div class="text-right">
                <p class="text-lg font-semibold text-ink">{{ __('Invoice') }}</p>
                <p class="text-sm font-medium text-ink tabular-nums">{{ $order->order_number }}</p>
                <p class="text-xs text-muted">{{ $order->created_at->timezone('Asia/Dhaka')->format('d M Y') }}</p>
            </div>
        </header>

        <section class="pb-4 border-b border-line text-sm space-y-1">
            <p class="font-semibold text-ink">{{ __('Bill to') }}</p>
            <p class="text-ink">{{ $order->customer?->name }} &middot; <span class="tabular-nums">{{ $order->customer?->phone }}</span></p>
            <p class="text-ink">{{ $order->customer?->address }}</p>
            @if ($order->shipment?->tracking_code)
                <p class="text-xs text-muted pt-1">{{ __('Tracking:') }} {{ $order->shipment->tracking_code }}</p>
            @endif
        </section>

        <table class="w-full border-collapse text-sm">
            <thead>
                <tr class="border-b border-ink text-left">
                    <th class="py-2 font-semibold">{{ __('Item') }}</th>
                    <th class="py-2 text-right font-semibold">{{ __('Qty') }}</th>
                    <th class="py-2 text-right font-semibold">{{ __('Unit price') }}</th>
                    <th class="py-2 text-right font-semibold">{{ __('Total') }}</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                @foreach ($order->items as $item)
                    <tr>
                        <td class="py-2">{{ $item->product_name }}</td>
                        <td class="py-2 text-right tabular-nums">{{ $item->quantity }}</td>
                        <td class="py-2 text-right"><x-money :amount="$item->unit_price" /></td>
                        <td class="py-2 text-right font-medium"><x-money :amount="$item->lineTotal()" /></td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <dl class="max-w-xs ml-auto space-y-1.5 text-sm pt-2 border-t border-ink">
            <div class="flex justify-between">
                <dt class="text-muted">{{ __('Subtotal') }}</dt>
                <dd class="tabular-nums"><x-money :amount="$order->subtotal" /></dd>
            </div>
            <div class="flex justify-between">
                <dt class="text-muted">{{ __('Delivery charge') }}</dt>
                <dd class="tabular-nums"><x-money :amount="$order->delivery_charge" /></dd>
            </div>
            @if ((float) $order->discount > 0)
                <div class="flex justify-between">
                    <dt class="text-muted">{{ __('Discount') }}</dt>
                    <dd class="tabular-nums">-<x-money :amount="$order->discount" /></dd>
                </div>
            @endif
            <div class="flex justify-between pt-1.5 border-t border-line font-semibold">
                <dt>{{ __('Total') }}</dt>
                <dd class="tabular-nums"><x-money :amount="$order->total_amount" /></dd>
            </div>
            @if ((float) $order->advance_paid > 0)
                <div class="flex justify-between">
                    <dt class="text-muted">{{ __('Advance paid') }}</dt>
                    <dd class="tabular-nums"><x-money :amount="$order->advance_paid" /></dd>
                </div>
            @endif
            <div class="flex justify-between pt-2 border-t-2 border-ink text-base font-semibold">
                <dt>{{ __('Amount to collect (COD)') }}</dt>
                <dd class="tabular-nums"><x-money :amount="$order->cod_amount" /></dd>
            </div>
        </dl>
    </div>
</x-print-layout>
