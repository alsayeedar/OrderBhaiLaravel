<x-app-layout>
    <x-page-header
        :title="$tenant?->shop_name ?? __('Dashboard')"
        :subtitle="$plan ? __(':plan plan', ['plan' => $plan->name]) : null"
    />

    <div class="mt-6 space-y-6">
        @if (auth()->user()->hasRole('owner', 'manager'))
            <x-notice>
                {{ __('Welcome to :shop. Metrics, orders, and products will appear here in the next phases.', ['shop' => $tenant?->shop_name ?? config('app.name')]) }}
            </x-notice>
        @else
            <x-notice>
                {{ __('Signed in as :role at :shop. Order and packing screens will appear here in the next phase.', [
                    'role' => auth()->user()->role?->label() ?? 'Member',
                    'shop' => $tenant?->shop_name ?? config('app.name'),
                ]) }}
            </x-notice>
        @endif
    </div>
</x-app-layout>
