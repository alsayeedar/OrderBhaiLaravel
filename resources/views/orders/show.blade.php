<x-app-layout>
    <x-page-header :title="$order->order_number">
        <x-slot:actions>
            <x-badge :status="$order->status" />

            @can('update', $order)
                <x-button variant="secondary" :href="route('orders.edit', $order)">{{ __('Edit order') }}</x-button>
            @endcan

            @can('confirm', $order)
                <form method="POST" action="{{ route('orders.confirm', $order) }}">
                    @csrf
                    <x-button type="submit">{{ __('Confirm order') }}</x-button>
                </form>
            @endcan

            @can('markPacked', $order)
                @if ($order->packed_at === null)
                    <form method="POST" action="{{ route('orders.mark-packed', $order) }}">
                        @csrf
                        <x-button type="submit">{{ __('Mark packed') }}</x-button>
                    </form>
                @endif
            @endcan

            @can('cancel', $order)
                <x-button
                    type="button"
                    variant="destructive"
                    @click="$dispatch('open-modal', 'cancel-order')"
                >
                    {{ __('Cancel order') }}
                </x-button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    <div class="mt-6 space-y-8">
        @error('stock')
            <x-notice variant="critical" :title="__('Cannot confirm order.')">
                {{ $message }}
            </x-notice>
        @enderror

        @error('status')
            <x-notice variant="important" :title="__('Status change blocked.')">
                {{ $message }}
            </x-notice>
        @enderror

        @if ($order->customer?->isHighRisk())
            <x-notice variant="important" :title="__('This customer has returned :count orders.', ['count' => $order->customer->returned_count])">
                {{ __('Confirm payment before shipping.') }}
            </x-notice>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <div class="lg:col-span-8 space-y-8">
                <!-- Customer -->
                <section class="pb-6 border-b border-line space-y-2">
                    <h2 class="text-xl font-semibold text-ink">{{ __('Customer') }}</h2>
                    <p class="text-base font-medium text-ink">
                        {{ $order->customer->name }}
                        <span class="ml-2 text-sm font-normal text-muted tabular-nums">{{ $order->customer->phone }}</span>
                    </p>
                    <p class="text-sm text-muted">{{ $order->customer->address }}</p>
                    @if ($order->notes)
                        <p class="pt-2 text-sm text-ink"><span class="font-medium">{{ __('Notes:') }}</span> {{ $order->notes }}</p>
                    @endif
                </section>

                <!-- Items -->
                <section class="pb-6 border-b border-line space-y-4">
                    <h2 class="text-xl font-semibold text-ink">{{ __('Items') }}</h2>

                    <x-table :headers="[
                        __('Product'),
                        ['label' => __('Qty'), 'align' => 'right'],
                        ['label' => __('Unit price'), 'align' => 'right'],
                        ['label' => __('Total'), 'align' => 'right'],
                    ]">
                        @foreach ($order->items as $item)
                            <tr class="h-[52px]">
                                <td class="py-3 px-2 font-medium text-ink">{{ $item->product_name }}</td>
                                <td class="py-3 px-2 text-right tabular-nums">{{ $item->quantity }}</td>
                                <td class="py-3 px-2 text-right"><x-money :amount="$item->unit_price" /></td>
                                <td class="py-3 px-2 text-right font-medium"><x-money :amount="$item->lineTotal()" /></td>
                            </tr>
                        @endforeach
                    </x-table>

                    <dl class="max-w-xs ml-auto space-y-2 text-sm pt-2">
                        <div class="flex justify-between">
                            <dt class="text-muted">{{ __('Subtotal') }}</dt>
                            <dd class="tabular-nums"><x-money :amount="$order->subtotal" /></dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-muted">{{ __('Delivery charge') }}</dt>
                            <dd class="tabular-nums"><x-money :amount="$order->delivery_charge" /></dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-muted">{{ __('Discount') }}</dt>
                            <dd class="tabular-nums"><x-money :amount="$order->discount" /></dd>
                        </div>
                        <div class="flex justify-between pt-2 border-t border-line font-semibold">
                            <dt>{{ __('Total') }}</dt>
                            <dd class="tabular-nums"><x-money :amount="$order->total_amount" /></dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-muted">{{ __('Advance paid') }}</dt>
                            <dd class="tabular-nums"><x-money :amount="$order->advance_paid" /></dd>
                        </div>
                        <div class="flex justify-between pt-2 border-t border-ink text-base font-semibold">
                            <dt>{{ __('To collect (COD)') }}</dt>
                            <dd class="tabular-nums"><x-money :amount="$order->cod_amount" /></dd>
                        </div>
                    </dl>
                </section>

                <!-- Packing status -->
                @if ($order->packed_at)
                    <section class="pb-6 border-b border-line">
                        <h2 class="text-xl font-semibold text-ink mb-2">{{ __('Packing') }}</h2>
                        <p class="text-sm text-ink">{{ __('Packed on :date', ['date' => $order->packed_at->format('d M Y, g:i A')]) }}</p>
                    </section>
                @endif
            </div>

            <!-- Timeline -->
            <div class="lg:col-span-4">
                <section class="border border-line p-6">
                    <h2 class="text-xl font-semibold text-ink mb-4">{{ __('Timeline') }}</h2>

                    <ol class="relative border-l border-ink ml-1.5 space-y-5">
                        @foreach ($order->statusHistories as $entry)
                            <li class="pl-5 relative">
                                <span class="absolute -left-[4.5px] top-1.5 w-2 h-2 bg-ink"></span>
                                <p class="text-sm font-medium text-ink">
                                    {{ $entry->to_status->label() }}
                                </p>
                                @if ($entry->note)
                                    <p class="text-xs text-muted mt-0.5">{{ $entry->note }}</p>
                                @endif
                                <p class="text-xs text-muted mt-1">
                                    {{ $entry->created_at->format('d M Y, g:i A') }}
                                    &middot;
                                    {{ $entry->changedBy?->name ?? __('System') }}
                                </p>
                            </li>
                        @endforeach
                    </ol>
                </section>
            </div>
        </div>
    </div>

    @can('cancel', $order)
        <x-modal
            name="cancel-order"
            :title="__('Cancel order :number?', ['number' => $order->order_number])"
            :description="$order->status === \App\Enums\OrderStatus::Confirmed
                ? __('This order is confirmed, so cancelling will restore its item stock.')
                : __('Cancelling a pending order will mark it as cancelled.')"
        >
            <form method="POST" action="{{ route('orders.cancel', $order) }}">
                @csrf
                <div class="mt-4 flex items-center justify-end gap-3">
                    <x-button type="button" variant="secondary" @click="$dispatch('close')">{{ __('Keep order') }}</x-button>
                    <x-button type="submit" variant="destructive">{{ __('Cancel order') }}</x-button>
                </div>
            </form>
        </x-modal>
    @endcan
</x-app-layout>
