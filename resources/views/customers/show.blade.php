<x-app-layout :title="__('Customer details')">
    <x-slot:actions>
        <x-button variant="secondary" :href="route('customers.index')">{{ __('Back to customers') }}</x-button>
        @can('update', $customer)
            <x-button :href="route('customers.edit', $customer)">{{ __('Edit') }}</x-button>
        @endcan
    </x-slot:actions>

    <div class="space-y-6">
        <section class="app-card space-y-4">
            <div class="flex flex-wrap items-center gap-3">
                <h2 class="text-2xl font-semibold break-words">{{ $customer->name }}</h2>
                @if ($customer->isHighRisk())
                    <x-badge status="risk" :label="__('High risk')" />
                @endif
            </div>
            <dl class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <dt class="text-sm text-wizard/65">{{ __('Phone') }}</dt>
                    <dd class="font-mono">{{ $customer->phone }}</dd>
                </div>
                <div class="min-w-0">
                    <dt class="text-sm text-wizard/65">{{ __('Address') }}</dt>
                    <dd class="break-words">{{ $customer->address }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-wizard/65">{{ __('Orders') }}</dt>
                    <dd class="text-2xl font-semibold tabular-nums">{{ $customer->orders_count }}</dd>
                </div>
                <div>
                    <dt class="text-sm text-wizard/65">{{ __('Returns') }}</dt>
                    <dd class="text-2xl font-semibold tabular-nums">{{ $customer->returned_count }}</dd>
                </div>
            </dl>
        </section>

        <section class="app-card space-y-4">
            <h2 class="text-xl font-semibold">{{ __('Order history') }}</h2>
            @if ($orders->isEmpty())
                <x-empty-state :message="__('No orders for this customer yet.')" />
            @else
                <div class="hidden sm:grid sm:grid-cols-4 gap-3 font-mono text-xs text-wizard/65">
                    <span>{{ __('Order') }}</span>
                    <span>{{ __('Date') }}</span>
                    <span>{{ __('Status') }}</span>
                    <span class="text-right">{{ __('Total') }}</span>
                </div>
                <ul class="divide-y divide-wizard/10">
                    @foreach ($orders as $order)
                        <li>
                            <a href="{{ route('orders.show', $order) }}" class="grid grid-cols-2 sm:grid-cols-4 items-center gap-3 py-4 text-sm hover:bg-mist/40">
                                <span class="font-medium underline underline-offset-4">{{ $order->order_number }}</span>
                                <time class="text-right sm:text-left" datetime="{{ $order->created_at->toAtomString() }}">{{ $order->created_at->timezone('Asia/Dhaka')->format('d M Y') }}</time>
                                <span><x-badge :status="$order->status" /></span>
                                <span class="text-right"><x-money :amount="$order->total_amount" /></span>
                            </a>
                        </li>
                    @endforeach
                </ul>
                {{ $orders->links() }}
            @endif
        </section>
    </div>
</x-app-layout>
