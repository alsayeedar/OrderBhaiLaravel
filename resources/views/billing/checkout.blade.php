<x-app-layout :title="__('Confirm plan change')">
    <x-page-header :title="__('Confirm plan change')">
        <x-slot:actions>
            <x-button variant="secondary" :href="route('billing.index')">{{ __('Back to billing') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mt-6 max-w-lg border border-line rounded-md p-6 space-y-6">
        <div class="space-y-2">
            <h2 class="text-xl font-semibold text-ink">{{ __(':plan plan', ['plan' => $plan->name]) }}</h2>
            <p class="text-3xl font-semibold text-ink tabular-nums">
                <x-money :amount="$plan->price_bdt" />
                <span class="text-sm font-normal text-muted">{{ __('/ month') }}</span>
            </p>
        </div>

        <dl class="divide-y divide-line border-t border-b border-line text-sm">
            <div class="py-3 flex justify-between">
                <dt class="text-muted">{{ __('Monthly order limit') }}</dt>
                <dd class="font-medium text-ink">{{ $plan->order_limit ?? __('Unlimited') }}</dd>
            </div>
            <div class="py-3 flex justify-between">
                <dt class="text-muted">{{ __('Product limit') }}</dt>
                <dd class="font-medium text-ink">{{ $plan->product_limit ?? __('Unlimited') }}</dd>
            </div>
            <div class="py-3 flex justify-between">
                <dt class="text-muted">{{ __('Team members') }}</dt>
                <dd class="font-medium text-ink">{{ $plan->user_limit }}</dd>
            </div>
            <div class="py-3 flex justify-between">
                <dt class="text-muted">{{ __('Courier dispatch') }}</dt>
                <dd class="font-medium text-ink">{{ $plan->hasFeature('courier') ? __('Included') : __('Not included') }}</dd>
            </div>
            <div class="py-3 flex justify-between">
                <dt class="text-muted">{{ __('Reports & chart') }}</dt>
                <dd class="font-medium text-ink">{{ $plan->hasFeature('reports') ? __('Included') : __('Not included') }}</dd>
            </div>
        </dl>

        <p class="text-xs text-muted">
            {{ __('Sandbox checkout: switches your subscription right away and records a mock payment reference.') }}
        </p>

        <form method="POST" action="{{ route('billing.checkout.process', $plan) }}">
            @csrf
            <x-button type="submit" class="w-full">
                @if ((float) $plan->price_bdt > 0)
                    {{ __('Pay :amount (sandbox)', ['amount' => '৳' . number_format((float) $plan->price_bdt, 0)]) }}
                @else
                    {{ __('Switch to Free plan') }}
                @endif
            </x-button>
        </form>
    </div>
</x-app-layout>
