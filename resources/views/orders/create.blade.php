<x-app-layout :title="__('New order')">
    <x-page-header :title="__('New order')">
        <x-slot:actions>
            <x-button variant="secondary" :href="route('orders.index')">{{ __('Back to orders') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mt-6 space-y-6">
        @if (! $canCreateOrder)
            <x-notice variant="critical" :title="__('Monthly order limit reached.')">
                {{ __('You have used :used of :limit orders on your :plan plan this month.', [
                    'used' => $ordersUsed,
                    'limit' => $orderLimit,
                    'plan' => $plan?->name ?? 'Free',
                ]) }}
                <a href="{{ Route::has('billing.index') ? route('billing.index') : route('settings.edit') }}" class="underline underline-offset-[3px] text-danger ml-1 font-medium">
                    {{ __('Upgrade your plan') }}
                </a>
            </x-notice>
        @endif

        <form method="POST" action="{{ route('orders.store') }}">
            @csrf
            @include('orders.partials.form', ['canCreateOrder' => $canCreateOrder])
        </form>
    </div>
</x-app-layout>
