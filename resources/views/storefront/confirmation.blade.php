@php
    $currency = config('orderbhai.currency_symbol', '৳');
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ __('Order confirmed') }} — {{ $tenant->shop_name }}</title>

        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600&family=Noto+Sans+Bengali:wght@400;500;600&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-paper text-ink antialiased min-h-screen py-10 px-4">
        <main class="max-w-2xl mx-auto space-y-6">
            <div class="border border-ink rounded-md p-6 sm:p-8 space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 border-b border-line pb-5">
                    <div>
                        <p class="text-xs uppercase tracking-wider text-muted">{{ $tenant->shop_name }}</p>
                        <h1 class="mt-1 text-2xl font-semibold text-ink">{{ __('Order received') }}</h1>
                        <p class="mt-1 text-sm text-muted">
                            {{ __('Thank you, :name. Your Cash on Delivery order has been sent to the seller for confirmation.', ['name' => $order->recipient_name]) }}
                        </p>
                    </div>
                    <div class="text-left sm:text-right shrink-0">
                        <span class="text-xs text-muted block">{{ __('Order number') }}</span>
                        <span class="text-lg font-semibold text-ink tabular-nums">{{ $order->order_number }}</span>
                    </div>
                </div>

                <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm border-b border-line pb-5">
                    <div>
                        <dt class="text-xs text-muted">{{ __('Phone') }}</dt>
                        <dd class="font-medium text-ink tabular-nums">{{ $order->recipient_phone }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs text-muted">{{ __('Status') }}</dt>
                        <dd class="mt-0.5"><x-badge :status="$order->status" /></dd>
                    </div>
                    <div class="sm:col-span-2">
                        <dt class="text-xs text-muted">{{ __('Delivery address') }}</dt>
                        <dd class="font-medium text-ink">{{ $order->recipient_address }}</dd>
                    </div>
                </dl>

                <div class="space-y-3">
                    <h2 class="text-base font-semibold text-ink">{{ __('Order summary') }}</h2>
                    <x-table :headers="[
                        __('Product'),
                        ['label' => __('Qty'), 'align' => 'right'],
                        ['label' => __('Total'), 'align' => 'right'],
                    ]">
                        @foreach ($order->items as $item)
                            <tr>
                                <td class="py-2.5 px-2 text-ink">{{ $item->product_name }}</td>
                                <td class="py-2.5 px-2 text-right tabular-nums">{{ $item->quantity }}</td>
                                <td class="py-2.5 px-2 text-right tabular-nums font-medium"><x-money :amount="$item->lineTotal()" /></td>
                            </tr>
                        @endforeach
                    </x-table>

                    <dl class="space-y-2 pt-3 border-t border-line text-sm">
                        <div class="flex justify-between">
                            <dt class="text-muted">{{ __('Subtotal') }}</dt>
                            <dd class="tabular-nums"><x-money :amount="$order->subtotal" /></dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-muted">{{ __('Delivery charge') }}</dt>
                            <dd class="tabular-nums"><x-money :amount="$order->delivery_charge" /></dd>
                        </div>
                        <div class="flex justify-between pt-2 border-t border-ink text-base font-semibold">
                            <dt>{{ __('Total payable on delivery (COD)') }}</dt>
                            <dd class="tabular-nums"><x-money :amount="$order->cod_amount" /></dd>
                        </div>
                    </dl>
                </div>

                @if ($tenant->owner_phone)
                    <p class="text-xs text-muted">
                        {{ __('Questions about your order? Contact :shop at :phone.', ['shop' => $tenant->shop_name, 'phone' => $tenant->owner_phone]) }}
                    </p>
                @endif

                <div class="no-print pt-2 flex flex-wrap items-center justify-between gap-3">
                    <x-button type="button" variant="secondary" onclick="window.print()">
                        {{ __('Print receipt') }}
                    </x-button>
                    <x-button :href="route('storefront.show', $tenant)">
                        {{ __('Back to shop') }}
                    </x-button>
                </div>
            </div>
        </main>
    </body>
</html>
