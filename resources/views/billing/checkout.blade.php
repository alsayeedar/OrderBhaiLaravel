@php
    $isPaid = $quote['due'] > 0;
    $scheduled = $quote['action'] === 'schedule';
    $preview = hash('sha256', json_encode($quote));
@endphp

<x-app-layout :title="__('Confirm plan change')">
    <x-slot:actions>
        <x-button variant="secondary" :href="route('billing.index')">{{ __('Back to billing') }}</x-button>
    </x-slot:actions>

    <div
        x-data="{ method: @js($selectedGateway ?? '') }"
        class="max-w-lg app-card space-y-6"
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

        <div class="space-y-2 text-sm">
            @if ($tenant->currentSubscription?->scheduled_plan_id)
                <p>{{ __('Confirming this change replaces your previous selection.') }}</p>
            @endif
            @if ($scheduled)
                <p>{{ __('Keep :plan through :date. Nothing is charged today.', ['plan' => $currentPlan->name, 'date' => $tenant->currentSubscription->ends_on->format('d M Y')]) }}</p>
                @if ($quote['price'])
                    <p>{{ __('Return to Billing on :date to pay the then-current price. Free applies until you pay. There is no automatic charge.', ['date' => $quote['start']]) }}</p>
                @else
                    <p>{{ __('Free starts on :date. Your existing records will be kept.', ['date' => $quote['start']]) }}</p>
                @endif
            @elseif ($quote['end'])
                <p>{{ $quote['action'] === 'renew' ? __('Renewal period') : __('New billing period') }} &middot; {{ $quote['start'] }} – {{ $quote['end'] }}</p>
                @if ($quote['credit'])
                    <p>{{ __('Credit applied') }} <x-money :amount="$quote['credit'] / 100" /></p>
                @endif
                <strong>{{ __('Due today') }} <x-money :amount="$quote['due'] / 100" /></strong>
            @endif
        </div>
        @if (! $isPaid)
            <form method="POST" action="{{ route('billing.checkout.process', $plan) }}">
                @csrf
                <input type="hidden" name="preview" value="{{ $preview }}">
                <x-button type="submit" class="w-full">{{ $scheduled ? __('Schedule change') : __('Confirm plan') }}</x-button>
            </form>
        @elseif ($gateways === [])
            <x-notice variant="important" :title="__('No payment gateway active')">
                {{ __('Online payments are temporarily unavailable. Ask the platform admin to enable bKash or Stripe in Admin → Payments.') }}
            </x-notice>
        @else
            <form method="POST" action="{{ route('billing.checkout.process', $plan) }}" class="space-y-4">
                @csrf
                <input type="hidden" name="preview" value="{{ $preview }}">

                <div class="space-y-2">
                    <span class="block text-sm font-medium text-ink">{{ __('Select payment method') }}</span>

                    <div class="space-y-2">
                        @foreach ($gateways as $key => $gateway)
                            <label
                                for="gateway-{{ $key }}"
                                class="flex items-start gap-3 p-3.5 border-[1.5px] rounded-[14px] cursor-pointer transition"
                                :class="method === @js($key) ? 'border-wizard bg-lime/25' : 'border-wizard/25 bg-white hover:border-wizard'"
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
                    <span x-show="method === 'bkash'">{{ __('Pay :amount with bKash', ['amount' => '৳' . number_format($quote['due'] / 100, 2)]) }}</span>
                    <span x-show="method === 'stripe'">{{ __('Pay :amount with Stripe', ['amount' => '৳' . number_format($quote['due'] / 100, 2)]) }}</span>
                    <span x-show="method !== 'bkash' && method !== 'stripe'">{{ __('Pay :amount (sandbox)', ['amount' => '৳' . number_format($quote['due'] / 100, 2)]) }}</span>
                </x-button>
            </form>
        @endif
    </div>
</x-app-layout>
