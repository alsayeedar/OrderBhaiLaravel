<x-app-layout :title="__('COD reconciliation')">
    <x-page-header :title="__('COD reconciliation')" :subtitle="__('Expected vs. received cash from couriers.')" />

    <div class="mt-6 space-y-8">
        <!-- Summary KPI cards -->
        <div data-tour="cod-summary" class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
            <div class="app-card">
                <x-stat :label="__('Total pending')">
                    <x-slot:value><x-money :amount="$totalPending" /></x-slot:value>
                </x-stat>
            </div>
            <div class="app-card-dark">
                <x-stat :dark="true" :label="__('Total short')">
                    <x-slot:value><x-money :amount="$totalShort" /></x-slot:value>
                </x-stat>
            </div>
            <div class="app-card">
                <x-stat :label="__('Settled this month')">
                    <x-slot:value><x-money :amount="$totalSettledThisMonth" /></x-slot:value>
                </x-stat>
            </div>
            <div class="app-card">
                <x-stat
                    :label="__('Oldest pending')"
                    :value="$oldestPendingDays !== null ? __(':days d', ['days' => $oldestPendingDays]) : __('None')"
                />
            </div>
        </div>

        <section class="app-card space-y-4">
            <div class="flex flex-wrap justify-between gap-2">
                <h2 class="text-lg font-medium text-wizard"><span class="wz-hl">{{ __('Outstanding') }}</span> {{ __('by courier') }}</h2>
                <strong class="text-wizard tabular-nums">{{ __('Total outstanding') }} · <x-money :amount="$outstanding" /></strong>
            </div>
            <p class="text-sm text-wizard/70">{{ __('All dates · Pending plus short payments, after courier fees. Excess payments do not offset other parcels.') }}</p>
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-right whitespace-nowrap">
                    <thead><tr class="border-b border-wizard/15 font-mono text-xs text-wizard/65 font-normal">
                        <th class="py-3 text-left font-normal">{{ __('Courier') }}</th>
                        @foreach ([__('Gross COD'), __('Fees'), __('Received'), __('Pending'), __('Short'), __('Outstanding')] as $heading)
                            <th class="py-3 pl-4 font-normal">{{ $heading }}</th>
                        @endforeach
                    </tr></thead>
                    <tbody class="divide-y divide-wizard/10">
                        @forelse ($byCourier as $row)
                            <tr class="hover:bg-mist/40">
                                <th class="text-left py-3 font-medium text-wizard">{{ $row->courier_name === 'redx' ? 'RedX' : ucfirst($row->courier_name) }}</th>
                                @foreach ([$row->gross,$row->fees,$row->received,$row->pending,$row->shortfall,$row->pending + $row->shortfall] as $amount)
                                    <td class="py-3 pl-4 tabular-nums"><x-money :amount="$amount" /></td>
                                @endforeach
                            </tr>
                        @empty
                            <tr><td colspan="7" class="py-3 text-left text-wizard/65">{{ __('No settlements yet.') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <h3 class="font-mono text-xs text-wizard/70 pt-2">{{ __('Outstanding by age since delivery') }}</h3>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm">
                @foreach ($aging as $range => $amount)
                    <div class="rounded-[14px] bg-mist px-4 py-3">
                        <span class="block font-mono text-xs text-wizard/65">{{ __($range) }}</span>
                        <span class="font-medium tabular-nums text-base text-wizard"><x-money :amount="$amount" /></span>
                    </div>
                @endforeach
            </div>
        </section>

        <!-- Filters -->
        <form data-tour="cod-filters" method="GET" action="{{ route('cod.index') }}" class="flex flex-col sm:flex-row sm:items-end gap-3">
            <div>
                <x-label for="cod-status" :value="__('Status')" />
                <x-select id="cod-status" name="status" class="w-40">
                    <option value="all" @selected($activeStatus === 'all')>{{ __('All statuses') }}</option>
                    @foreach ($statuses as $statusOption)
                        <option value="{{ $statusOption->value }}" @selected($activeStatus === $statusOption->value)>
                            {{ __($statusOption->label()) }}
                        </option>
                    @endforeach
                </x-select>
            </div>
            <div>
                <x-label for="cod-from" :value="__('From date')" />
                <x-input id="cod-from" name="from" type="date" :value="$from" />
            </div>
            <div>
                <x-label for="cod-to" :value="__('To date')" />
                <x-input id="cod-to" name="to" type="date" :value="$to" />
            </div>
            <div class="flex gap-2">
                <x-button type="submit" variant="secondary">{{ __('Filter') }}</x-button>
                @if ($activeStatus !== 'all' || $from || $to)
                    <x-button variant="tertiary" :href="route('cod.index')">{{ __('Clear') }}</x-button>
                @endif
            </div>
        </form>

        @if ($settlements->isEmpty())
            <x-empty-state :message="__('No COD settlements found for this filter.')" />
        @else
            <!-- Desktop table -->
            <div class="app-card space-y-5">
            <div class="hidden sm:block">
                <x-table :headers="[
                    __('Order'),
                    __('Customer'),
                    ['label' => __('Expected'), 'align' => 'right'],
                    ['label' => __('Fee'), 'align' => 'right'],
                    ['label' => __('Received'), 'align' => 'right'],
                    ['label' => __('Difference'), 'align' => 'right'],
                    __('Status'),
                    __('Action'),
                ]">
                    @foreach ($settlements as $settlement)
                        @php
                            $order = $settlement->shipment?->order;
                            $aged = $settlement->isAged();
                        @endphp
                        <tr class="h-[52px] hover:bg-surface {{ $aged ? 'border-l-2 border-l-ink' : '' }}">
                            <td class="py-3 px-2 font-medium text-ink">
                                @if ($order)
                                    <a href="{{ route('orders.show', $order) }}" class="underline underline-offset-[3px]">
                                        {{ $order->order_number }}
                                    </a>
                                @else
                                    —
                                @endif
                                @if ($aged)
                                    <span class="block text-xs font-semibold text-ink">
                                        {{ __('Aged :days days', ['days' => $settlement->pendingDays()]) }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-3 px-2">
                                <div class="text-ink">{{ $order?->customer?->name ?? '—' }}</div>
                                <div class="text-xs text-muted">{{ $settlement->shipment?->tracking_code }}</div>
                            </td>
                            <td class="py-3 px-2 text-right"><x-money :amount="$settlement->expected_amount" /></td>
                            <td class="py-3 px-2 text-right text-muted"><x-money :amount="$settlement->courier_fee" /></td>
                            <td class="py-3 px-2 text-right font-medium"><x-money :amount="$settlement->received_amount" /></td>
                            <td class="py-3 px-2 text-right"><x-money :amount="$settlement->difference()" /></td>
                            <td class="py-3 px-2"><x-badge :status="$settlement->status" /></td>
                            <td class="py-3 px-2">
                                <x-button
                                    type="button"
                                    variant="secondary"
                                    @click="$dispatch('open-modal', 'record-payment-{{ $settlement->id }}')"
                                >
                                    {{ $settlement->status === \App\Enums\SettlementStatus::Pending ? __('Record payment') : __('Edit payment') }}
                                </x-button>
                            </td>
                        </tr>
                    @endforeach
                </x-table>
            </div>

            <!-- Mobile stacked blocks -->
            <div class="sm:hidden divide-y divide-line border-t border-b border-line">
                @foreach ($settlements as $settlement)
                    @php
                        $order = $settlement->shipment?->order;
                        $aged = $settlement->isAged();
                    @endphp
                    <div class="py-4 space-y-2 {{ $aged ? 'border-l-2 border-ink pl-3' : '' }}">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-ink">{{ $order?->order_number ?? '—' }}</span>
                            <x-badge :status="$settlement->status" />
                        </div>
                        <p class="text-sm text-ink">{{ $order?->customer?->name ?? '—' }}</p>
                        @if ($aged)
                            <p class="text-xs font-semibold text-ink">{{ __('Aged :days days', ['days' => $settlement->pendingDays()]) }}</p>
                        @endif
                        <div class="flex justify-between text-sm">
                            <span class="text-muted">{{ __('Expected:') }} <x-money :amount="$settlement->expected_amount" /></span>
                            <span class="font-medium">{{ __('Received:') }} <x-money :amount="$settlement->received_amount" /></span>
                        </div>
                        <x-button
                            type="button"
                            variant="secondary"
                            class="w-full"
                            @click="$dispatch('open-modal', 'record-payment-{{ $settlement->id }}')"
                        >
                            {{ $settlement->status === \App\Enums\SettlementStatus::Pending ? __('Record payment') : __('Edit payment') }}
                        </x-button>
                    </div>
                @endforeach
            </div>

            <div>
                {{ $settlements->links() }}
            </div>
            </div>

            <!-- Modals for recording payments -->
            @foreach ($settlements as $settlement)
                @php
                    $order = $settlement->shipment?->order;
                @endphp
                <x-modal
                    name="record-payment-{{ $settlement->id }}"
                    :title="__('Record COD payment (:order)', ['order' => $order?->order_number ?? '#'.$settlement->id])"
                    :description="__('Expected from courier: :amount', ['amount' => '৳ ' . number_format((float) $settlement->expected_amount, 0)])"
                >
                    <form method="POST" action="{{ route('cod.receive', $settlement) }}" class="space-y-4">
                        @csrf

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <x-label for="received-{{ $settlement->id }}" :value="__('Received amount (BDT)')" />
                                <x-input
                                    id="received-{{ $settlement->id }}"
                                    name="received_amount"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    :value="$settlement->status === \App\Enums\SettlementStatus::Pending ? $settlement->expected_amount : $settlement->received_amount"
                                    required
                                />
                            </div>
                            <div>
                                <x-label for="fee-{{ $settlement->id }}" :value="__('Courier fee (BDT)')" />
                                <x-input
                                    id="fee-{{ $settlement->id }}"
                                    name="courier_fee"
                                    type="number"
                                    step="0.01"
                                    min="0"
                                    :value="$settlement->courier_fee"
                                    required
                                />
                            </div>
                        </div>

                        <div>
                            <x-label for="settled-on-{{ $settlement->id }}" :value="__('Settled date')" />
                            <x-input
                                id="settled-on-{{ $settlement->id }}"
                                name="settled_on"
                                type="date"
                                :value="$settlement->settled_on?->format('Y-m-d') ?? now('Asia/Dhaka')->format('Y-m-d')"
                                required
                            />
                        </div>

                        <div>
                            <x-label for="note-{{ $settlement->id }}" :value="__('Note (optional)')" />
                            <x-input
                                id="note-{{ $settlement->id }}"
                                name="note"
                                type="text"
                                :value="$settlement->note"
                                placeholder="{{ __('bKash trx or settlement reference') }}"
                            />
                        </div>

                        <div class="flex items-center justify-end gap-3 pt-2">
                            <x-button type="button" variant="secondary" @click="$dispatch('close')">{{ __('Cancel') }}</x-button>
                            <x-button type="submit">{{ __('Record payment') }}</x-button>
                        </div>
                    </form>
                </x-modal>
            @endforeach
        @endif
    </div>

    <x-product-tour
        :storage-key="'orderbhai_tour_cod_' . (auth()->id() ?? 0)"
        :steps="[
            ['target' => 'cod-summary', 'title' => __('tour.cod.summary_title'), 'body' => __('tour.cod.summary_body')],
            ['target' => 'cod-filters', 'title' => __('tour.cod.filters_title'), 'body' => __('tour.cod.filters_body')],
        ]"
    />
</x-app-layout>
