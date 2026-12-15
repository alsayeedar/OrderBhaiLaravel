<x-app-layout :title="$order->order_number">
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
                        <x-button type="submit" variant="secondary">{{ __('Mark packed') }}</x-button>
                    </form>
                @endif
            @endcan

            <x-button variant="secondary" :href="route('orders.invoice', $order)">{{ __('Invoice') }}</x-button>
            <x-button variant="secondary" :href="route('orders.packing-slip', $order)">{{ __('Packing slip') }}</x-button>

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

        @error('courier')
            <x-notice variant="critical" :title="__('Courier dispatch failed.')">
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
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-xl font-semibold text-ink">{{ __('Customer') }}</h2>
                        @if ($order->isStorefront())
                            <x-badge status="confirmed" :label="__('Storefront')" />
                        @endif
                    </div>
                    <p class="text-base font-medium text-ink">
                        {{ $order->customer->name }}
                        @if ($order->customer?->isHighRisk())
                            <x-badge status="risk" :label="__('High risk')" class="ml-2" />
                        @endif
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

                <!-- Courier dispatch / Shipment -->
                @can('dispatch', $order)
                    <section class="pb-6 border-b border-line space-y-4">
                        <h2 class="text-xl font-semibold text-ink">{{ __('Courier dispatch') }}</h2>

                        @if ($canUseCourier)
                            <form method="POST" action="{{ route('orders.dispatch', $order) }}" class="flex flex-col gap-3 max-w-md"
                                x-data="{ courier: @js(array_key_exists($defaultCourier, $availableDrivers) ? $defaultCourier : 'mock') }">
                                @csrf
                                <div class="flex-1">
                                    <x-label for="dispatch-courier" :value="__('Courier')" />
                                    <x-select id="dispatch-courier" name="courier" x-model="courier">
                                        @foreach ($availableDrivers as $key => $label)
                                            <option value="{{ $key }}" @selected($defaultCourier === $key)>{{ $label }}</option>
                                        @endforeach
                                    </x-select>
                                </div>
                                @if (isset($availableDrivers['pathao']) || isset($availableDrivers['redx']))
                                    <fieldset x-show="courier !== 'mock'" x-bind:disabled="courier === 'mock'" x-cloak class="space-y-3">
                                        <p class="text-sm text-muted">Use the destination IDs from your courier portal. Submitting books a real parcel.</p>
                                        @foreach (isset($availableDrivers['pathao'])
                                            ? ['weight_g' => 'Weight in grams (500–10,000)', 'city_id' => 'Pathao city ID', 'zone_id' => 'Pathao zone ID', 'area_id' => 'Pathao area ID (optional)']
                                            : ['weight_g' => 'Weight in grams', 'area_id' => 'RedX area ID', 'area_name' => 'RedX area name', 'declared_value' => 'Declared parcel value (BDT)'] as $field => $label)
                                            <div>
                                                <x-label for="dispatch-{{ $field }}" :value="$label" />
                                                <x-input id="dispatch-{{ $field }}" name="{{ $field }}" :value="old($field)"
                                                    :type="$field === 'area_name' ? 'text' : 'number'" :step="$field === 'declared_value' ? '0.01' : null" />
                                                <x-field-error :messages="$errors->get($field)" />
                                            </div>
                                        @endforeach
                                    </fieldset>
                                @endif
                                <x-button type="submit" :full-mobile="true">{{ __('Send to courier') }}</x-button>
                            </form>
                        @else
                            <x-notice variant="important" :title="__('Courier dispatch is locked on the Free plan.')">
                                {{ __('Upgrade to Basic or Pro to send parcels to a courier.') }}
                                <a href="{{ Route::has('billing.index') ? route('billing.index') : route('settings.edit') }}" class="underline underline-offset-[3px] font-medium ml-1">
                                    {{ __('Upgrade your plan') }}
                                </a>
                            </x-notice>
                        @endif
                    </section>
                @endcan

                @if ($order->shipment)
                    <section class="pb-6 border-b border-line space-y-4">
                        <div class="flex items-center justify-between gap-4">
                            <h2 class="text-xl font-semibold text-ink">{{ __('Shipment') }}</h2>
                            <x-badge :status="$order->shipment->delivery_status" :label="$order->shipment->delivery_status->label()" />
                        </div>

                        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                            <div>
                                <dt class="text-muted">{{ __('Courier') }}</dt>
                                <dd class="font-medium text-ink capitalize">{{ $order->shipment->courier_name }}</dd>
                            </div>
                            <div>
                                <dt class="text-muted">{{ __('Tracking code') }}</dt>
                                <dd class="font-medium text-ink tabular-nums">{{ $order->shipment->tracking_code }}</dd>
                            </div>
                            <div>
                                <dt class="text-muted">{{ __('Dispatched') }}</dt>
                                <dd class="text-ink">{{ $order->shipment->dispatched_at->format('d M Y, g:i A') }}</dd>
                            </div>
                            <div>
                                <dt class="text-muted">{{ __('Last synced') }}</dt>
                                <dd class="text-ink">{{ $order->shipment->last_synced_at?->format('d M Y, g:i A') ?? __('Not synced yet') }}</dd>
                            </div>
                        </dl>

                        @if ($order->status === \App\Enums\OrderStatus::Shipped && auth()->user()->can('markDelivered', $order))
                            <div class="pt-2 flex flex-wrap items-center gap-3">
                                @if ($order->shipment->courier_name === 'mock')
                                    <form method="POST" action="{{ route('orders.simulate', $order) }}">
                                        @csrf
                                        <input type="hidden" name="outcome" value="delivered">
                                        <x-button type="submit" variant="secondary">{{ __('Simulate delivered') }}</x-button>
                                    </form>
                                    <form method="POST" action="{{ route('orders.simulate', $order) }}">
                                        @csrf
                                        <input type="hidden" name="outcome" value="returned">
                                        <x-button type="submit" variant="secondary">{{ __('Simulate returned') }}</x-button>
                                    </form>
                                @endif

                                <form method="POST" action="{{ route('orders.mark-delivered', $order) }}">
                                    @csrf
                                    <x-button type="submit">{{ __('Mark delivered') }}</x-button>
                                </form>

                                <x-button type="button" variant="destructive" @click="$dispatch('open-modal', 'mark-returned')">
                                    {{ __('Mark returned') }}
                                </x-button>
                            </div>
                        @endif
                    </section>
                @endif

                @if ($order->shipment?->codSettlement)
                    @php
                        $settlement = $order->shipment->codSettlement;
                    @endphp
                    <section class="pb-6 border-b border-line space-y-3">
                        <div class="flex items-center justify-between gap-4">
                            <h2 class="text-xl font-semibold text-ink">{{ __('COD settlement') }}</h2>
                            <x-badge :status="$settlement->status" />
                        </div>

                        <dl class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
                            <div>
                                <dt class="text-muted">{{ __('Expected') }}</dt>
                                <dd class="font-medium text-ink"><x-money :amount="$settlement->expected_amount" /></dd>
                            </div>
                            <div>
                                <dt class="text-muted">{{ __('Courier fee') }}</dt>
                                <dd class="text-ink"><x-money :amount="$settlement->courier_fee" /></dd>
                            </div>
                            <div>
                                <dt class="text-muted">{{ __('Received') }}</dt>
                                <dd class="font-medium text-ink"><x-money :amount="$settlement->received_amount" /></dd>
                            </div>
                        </dl>

                        @if (auth()->user()->hasRole('owner', 'manager'))
                            <div>
                                <a href="{{ route('cod.index') }}" class="btn-tertiary">{{ __('Open COD reconciliation') }}</a>
                            </div>
                        @endif
                    </section>
                @endif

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
                <section class="border border-line rounded-md p-6">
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
                                    {{ $entry->changedBy?->name ?? ($order->isStorefront() ? __('Customer (Storefront)') : __('System')) }}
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

    @can('markReturned', $order)
        <x-modal
            name="mark-returned"
            :title="__('Mark order :number as returned?', ['number' => $order->order_number])"
            :description="__('This increases the customer return count.')"
        >
            <form method="POST" action="{{ route('orders.mark-returned', $order) }}" class="space-y-4">
                @csrf
                <label for="restock-on-return" class="inline-flex items-center gap-2 cursor-pointer">
                    <input id="restock-on-return" name="restock" type="checkbox" value="1" class="ob-checkbox" checked>
                    <span class="text-sm text-ink">{{ __('Add items back to stock') }}</span>
                </label>

                <div class="flex items-center justify-end gap-3">
                    <x-button type="button" variant="secondary" @click="$dispatch('close')">{{ __('Cancel') }}</x-button>
                    <x-button type="submit" variant="destructive">{{ __('Mark returned') }}</x-button>
                </div>
            </form>
        </x-modal>
    @endcan
</x-app-layout>
