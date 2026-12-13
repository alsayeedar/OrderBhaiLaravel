@php
    $isPaid = (float) $plan->price_bdt > 0;
@endphp

<x-app-layout :title="__('Confirm plan change')">
    <x-page-header :title="__('Confirm plan change')">
        <x-slot:actions>
            <x-button variant="secondary" :href="route('billing.index')">{{ __('Back to billing') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <div
        x-data="{ method: @js($selectedGateway ?? '') }"
        class="mt-6 max-w-lg border border-line rounded-md p-6 space-y-6"
    >
        @error('payment')
            <x-notice variant="critical" :title="__('Payment could not be completed')">
                {{ $message }}
            </x-notice>
        @enderror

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
                <dt class="text-muted">{{ __('Public storefront') }}</dt>
                <dd class="font-medium text-ink">{{ $plan->hasFeature('storefront') ? __('Included') : __('Not included') }}</dd>
            </div>
            <div class="py-3 flex justify-between">
                <dt class="text-muted">{{ __('Reports & chart') }}</dt>
                <dd class="font-medium text-ink">{{ $plan->hasFeature('reports') ? __('Included') : __('Not included') }}</dd>
            </div>
        </dl>

        @if (! $isPaid)
            <form method="POST" action="{{ route('billing.checkout.process', $plan) }}">
                @csrf
                <x-button type="submit" class="w-full">{{ __('Switch to Free plan') }}</x-button>
            </form>
        @elseif ($gateways === [])
            <x-notice variant="important" :title="__('No payment gateway active')">
                {{ __('Online payments are temporarily unavailable. Ask the platform admin to enable bKash or Stripe in Admin → Payments.') }}
            </x-notice>
        @else
            <form method="POST" action="{{ route('billing.checkout.process', $plan) }}" class="space-y-4">
                @csrf

                <div class="space-y-2">
                    <span class="block text-sm font-medium text-ink">{{ __('Select payment method') }}</span>

                    <div class="space-y-2">
                        @foreach ($gateways as $key => $gateway)
                            <label
                                for="gateway-{{ $key }}"
                                class="flex items-start gap-3 p-3.5 border rounded-md cursor-pointer transition-colors duration-120"
                                :class="method === @js($key) ? 'border-ink bg-surface' : 'border-line bg-paper hover:border-line-strong'"
                            >
                                <input
                                    id="gateway-{{ $key }}"
                                    type="radio"
                                    name="payment_method"
                                    value="{{ $key }}"
                                    x-model="method"
                                    class="mt-0.5 w-4 h-4 border border-ink text-ink focus:ring-0 focus:ring-offset-0 checked:bg-ink checked:border-ink"
                                    required
                                >
                                <span class="min-w-0 flex-1">
                                    <span class="flex items-center gap-2 text-sm font-semibold text-ink">
                                        <span>{{ __($gateway['label']) }}</span>
                                        @if ($gateway['is_sandbox'])
                                            <span class="badge badge-pending">{{ __('Sandbox') }}</span>
                                        @endif
                                    </span>
                                    <span class="block text-xs text-muted mt-0.5">{{ __($gateway['description']) }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>

                    <x-field-error :messages="$errors->get('payment_method')" />
                </div>

                <x-button type="submit" class="w-full">
                    <span x-show="method === 'bkash'">{{ __('Pay :amount with bKash', ['amount' => '৳' . number_format((float) $plan->price_bdt, 0)]) }}</span>
                    <span x-show="method === 'stripe'">{{ __('Pay :amount with Stripe', ['amount' => '৳' . number_format((float) $plan->price_bdt, 0)]) }}</span>
                    <span x-show="method !== 'bkash' && method !== 'stripe'">{{ __('Pay :amount (sandbox)', ['amount' => '৳' . number_format((float) $plan->price_bdt, 0)]) }}</span>
                </x-button>
            </form>
        @endif
    </div>
</x-app-layout>
