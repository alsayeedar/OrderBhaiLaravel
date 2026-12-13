@php
    $initialTab = session('active_tab', request()->query('tab', 'gateways'));
    if ($errors->hasAny(['bkash_active', 'stripe_active', 'bkash_app_key', 'bkash_app_secret', 'bkash_username', 'bkash_password', 'bkash_callback_url', 'stripe_public_key', 'stripe_secret_key'])) {
        $initialTab = 'gateways';
    }
    if (! in_array($initialTab, ['gateways', 'transactions'], true)) {
        $initialTab = 'gateways';
    }
@endphp

<x-app-layout :title="__('Payments')">
    <x-page-header :title="__('Payment gateways')" :subtitle="__('Configure bKash and Stripe credentials for subscription upgrades and review platform payment attempts')" />

    <div class="mt-6 space-y-6" x-data="{ tab: @js($initialTab) }">
        <div data-tour="admin-payments-kpis" class="grid grid-cols-2 xl:grid-cols-4 border border-line rounded-md overflow-hidden divide-y xl:divide-y-0 xl:divide-x divide-line">
            <div class="p-5">
                <x-stat :label="__('Collected revenue')">
                    <x-slot:value><x-money :amount="$totalPaidRevenue" /></x-slot:value>
                </x-stat>
            </div>
            <div class="p-5 border-l border-line xl:border-l-0">
                <x-stat :label="__('Paid checkouts')" :value="$paidCount" />
            </div>
            <div class="p-5">
                <x-stat :label="__('Pending checkouts')" :value="$pendingCount" />
            </div>
            <div class="p-5 border-l border-line xl:border-l-0">
                <x-stat :label="__('Failed / cancelled')" :value="$failedCount" />
            </div>
        </div>

        <div data-tour="admin-payments-tabs" class="flex flex-wrap items-center gap-6 border-b border-line" role="tablist" aria-label="{{ __('Payments sections') }}">
            <button
                type="button"
                role="tab"
                :aria-selected="(tab === 'gateways').toString()"
                @click="tab = 'gateways'"
                class="pb-3 -mb-px text-sm transition-colors duration-120 min-h-[44px] sm:min-h-0"
                :class="tab === 'gateways' ? 'border-b-2 border-ink font-semibold text-ink' : 'text-muted hover:text-ink'"
            >
                {{ __('Gateway credentials') }}
            </button>
            <button
                type="button"
                role="tab"
                :aria-selected="(tab === 'transactions').toString()"
                @click="tab = 'transactions'"
                class="pb-3 -mb-px text-sm transition-colors duration-120 min-h-[44px] sm:min-h-0"
                :class="tab === 'transactions' ? 'border-b-2 border-ink font-semibold text-ink' : 'text-muted hover:text-ink'"
            >
                {{ __('Transactions') }} ({{ $transactions->total() }})
            </button>
        </div>

        <!-- Gateways form -->
        <form data-tour="admin-payments-forms" x-show="tab === 'gateways'" method="POST" action="{{ route('admin.payments.update') }}" class="space-y-6">
            @csrf
            @method('PUT')

            <div class="grid grid-cols-1 xl:grid-cols-2 gap-6 items-start">
                <!-- bKash card -->
                <section class="border border-line rounded-md p-6 space-y-4">
                    <div class="flex items-center justify-between gap-2 border-b border-line pb-3">
                        <div>
                            <h2 class="text-lg font-semibold text-ink">{{ __('bKash Tokenized Checkout') }}</h2>
                            <p class="text-xs text-muted">{{ __('Accept mobile wallet payments in BDT from Bangladeshi shop owners.') }}</p>
                        </div>
                        <x-badge
                            :status="$bkash?->is_active && $bkash->isConfigured() ? 'delivered' : 'cancelled'"
                            :label="$bkash?->is_active && $bkash->isConfigured() ? __('Enabled') : __('Off')"
                        />
                    </div>

                    <div class="flex flex-wrap items-center gap-6">
                        <label for="bkash_active" class="inline-flex items-center gap-2 cursor-pointer">
                            <input id="bkash_active" name="bkash_active" type="checkbox" value="1" class="ob-checkbox" @checked(old('bkash_active', $bkash?->is_active ?? false))>
                            <span class="text-sm font-medium text-ink">{{ __('Enable bKash') }}</span>
                        </label>

                        <label for="bkash_sandbox" class="inline-flex items-center gap-2 cursor-pointer">
                            <input id="bkash_sandbox" name="bkash_sandbox" type="checkbox" value="1" class="ob-checkbox" @checked(old('bkash_sandbox', $bkash?->is_sandbox ?? true))>
                            <span class="text-sm text-ink">{{ __('Use Sandbox API') }}</span>
                        </label>
                    </div>
                    <x-field-error :messages="$errors->get('bkash_active')" />

                    <p class="text-xs text-muted">{{ __('All keys are encrypted at rest. Leave any field blank to keep the existing saved value.') }}</p>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-label for="bkash_app_key" :value="__('App Key')" />
                            <x-input
                                id="bkash_app_key"
                                name="bkash_app_key"
                                type="password"
                                autocomplete="off"
                                :placeholder="$bkash?->maskedPublicKey() ? __('Saved: :mask', ['mask' => $bkash->maskedPublicKey()]) : __('Enter bKash App Key')"
                                :error="$errors->has('bkash_app_key')"
                            />
                            <x-field-error :messages="$errors->get('bkash_app_key')" />
                        </div>

                        <div>
                            <x-label for="bkash_app_secret" :value="__('App Secret')" />
                            <x-input
                                id="bkash_app_secret"
                                name="bkash_app_secret"
                                type="password"
                                autocomplete="off"
                                :placeholder="$bkash?->maskedSecretKey() ? __('Saved: :mask', ['mask' => $bkash->maskedSecretKey()]) : __('Enter bKash App Secret')"
                                :error="$errors->has('bkash_app_secret')"
                            />
                            <x-field-error :messages="$errors->get('bkash_app_secret')" />
                        </div>

                        <div>
                            <x-label for="bkash_username" :value="__('Merchant Username')" />
                            <x-input
                                id="bkash_username"
                                name="bkash_username"
                                type="text"
                                autocomplete="off"
                                :placeholder="$bkash?->maskedUsername() ? __('Saved: :mask', ['mask' => $bkash->maskedUsername()]) : __('Enter bKash Username')"
                                :error="$errors->has('bkash_username')"
                            />
                            <x-field-error :messages="$errors->get('bkash_username')" />
                        </div>

                        <div>
                            <x-label for="bkash_password" :value="__('Merchant Password')" />
                            <x-input
                                id="bkash_password"
                                name="bkash_password"
                                type="password"
                                autocomplete="off"
                                :placeholder="$bkash?->maskedPassword() ? __('Saved: :mask', ['mask' => $bkash->maskedPassword()]) : __('Enter bKash Password')"
                                :error="$errors->has('bkash_password')"
                            />
                            <x-field-error :messages="$errors->get('bkash_password')" />
                        </div>
                    </div>

                    <div>
                        <x-label for="bkash_callback_url" :value="__('Callback URL (optional)')" />
                        <x-input
                            id="bkash_callback_url"
                            name="bkash_callback_url"
                            type="url"
                            :value="old('bkash_callback_url', $bkash?->callback_url)"
                            :placeholder="$defaultBkashCallbackUrl"
                            :error="$errors->has('bkash_callback_url')"
                        />
                        <p class="mt-1 text-xs text-muted">
                            {{ __('Register this HTTPS callback URL in your bKash portal:') }}
                            <code class="text-ink">{{ $defaultBkashCallbackUrl }}</code>
                        </p>
                        <x-field-error :messages="$errors->get('bkash_callback_url')" />
                    </div>
                </section>

                <!-- Stripe card -->
                <section class="border border-line rounded-md p-6 space-y-4">
                    <div class="flex items-center justify-between gap-2 border-b border-line pb-3">
                        <div>
                            <h2 class="text-lg font-semibold text-ink">{{ __('Stripe Checkout') }}</h2>
                            <p class="text-xs text-muted">{{ __('Accept Visa, Mastercard, and digital wallets via Stripe Checkout Sessions.') }}</p>
                        </div>
                        <x-badge
                            :status="$stripe?->is_active && $stripe->isConfigured() ? 'delivered' : 'cancelled'"
                            :label="$stripe?->is_active && $stripe->isConfigured() ? __('Enabled') : __('Off')"
                        />
                    </div>

                    <div class="flex flex-wrap items-center gap-6">
                        <label for="stripe_active" class="inline-flex items-center gap-2 cursor-pointer">
                            <input id="stripe_active" name="stripe_active" type="checkbox" value="1" class="ob-checkbox" @checked(old('stripe_active', $stripe?->is_active ?? false))>
                            <span class="text-sm font-medium text-ink">{{ __('Enable Stripe') }}</span>
                        </label>

                        <label for="stripe_sandbox" class="inline-flex items-center gap-2 cursor-pointer">
                            <input id="stripe_sandbox" name="stripe_sandbox" type="checkbox" value="1" class="ob-checkbox" @checked(old('stripe_sandbox', $stripe?->is_sandbox ?? true))>
                            <span class="text-sm text-ink">{{ __('Test mode (pk_test / sk_test)') }}</span>
                        </label>
                    </div>
                    <x-field-error :messages="$errors->get('stripe_active')" />

                    <p class="text-xs text-muted">{{ __('Keys are encrypted at rest and never exposed in full. Leave blank to keep saved keys.') }}</p>

                    <div class="space-y-4">
                        <div>
                            <x-label for="stripe_public_key" :value="__('Publishable Key (optional)')" />
                            <x-input
                                id="stripe_public_key"
                                name="stripe_public_key"
                                type="password"
                                autocomplete="off"
                                :placeholder="$stripe?->maskedPublicKey() ? __('Saved: :mask', ['mask' => $stripe->maskedPublicKey()]) : 'pk_test_...'"
                                :error="$errors->has('stripe_public_key')"
                            />
                            <x-field-error :messages="$errors->get('stripe_public_key')" />
                        </div>

                        <div>
                            <x-label for="stripe_secret_key" :value="__('Secret Key')" />
                            <x-input
                                id="stripe_secret_key"
                                name="stripe_secret_key"
                                type="password"
                                autocomplete="off"
                                :placeholder="$stripe?->maskedSecretKey() ? __('Saved: :mask', ['mask' => $stripe->maskedSecretKey()]) : 'sk_test_...'"
                                :error="$errors->has('stripe_secret_key')"
                            />
                            <x-field-error :messages="$errors->get('stripe_secret_key')" />
                        </div>

                        <div>
                            <x-label for="stripe_webhook_secret" :value="__('Webhook Secret (optional)')" />
                            <x-input
                                id="stripe_webhook_secret"
                                name="stripe_webhook_secret"
                                type="password"
                                autocomplete="off"
                                :placeholder="$stripe?->maskedWebhookSecret() ? __('Saved: :mask', ['mask' => $stripe->maskedWebhookSecret()]) : 'whsec_...'"
                                :error="$errors->has('stripe_webhook_secret')"
                            />
                        </div>
                    </div>
                </section>
            </div>

            <!-- Mock Sandbox option -->
            <section class="border border-line rounded-md p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="text-base font-semibold text-ink">{{ __('Mock Sandbox Checkout') }}</h2>
                    <p class="text-xs text-muted">{{ __('Allow instant simulated plan upgrades during testing and demos. Disable when accepting real payments only.') }}</p>
                </div>

                <label for="mock_active" class="inline-flex items-center gap-2 cursor-pointer shrink-0">
                    <input id="mock_active" name="mock_active" type="checkbox" value="1" class="ob-checkbox" @checked(old('mock_active', $mockActive))>
                    <span class="text-sm font-medium text-ink">{{ __('Allow Sandbox option') }}</span>
                </label>
            </section>

            <div>
                <x-button type="submit" :full-mobile="true">{{ __('Save payment settings') }}</x-button>
            </div>
        </form>

        <!-- Transactions ledger -->
        <div x-show="tab === 'transactions'" x-cloak class="space-y-6">
            @if ($transactions->isEmpty())
                <x-empty-state :message="__('No plan payment transactions recorded yet.')" />
            @else
                <div class="hidden sm:block">
                    <x-table :headers="[
                        __('Invoice'),
                        __('Shop'),
                        __('Plan'),
                        __('Gateway'),
                        ['label' => __('Amount'), 'align' => 'right'],
                        __('Reference'),
                        __('Status'),
                        __('Date'),
                    ]">
                        @foreach ($transactions as $tx)
                            @php
                                $txBadge = match ($tx->status) {
                                    'paid' => 'delivered',
                                    'failed', 'cancelled' => 'danger',
                                    default => 'pending',
                                };
                            @endphp
                            <tr class="h-[52px] hover:bg-surface">
                                <td class="py-3 px-2 font-medium text-ink tabular-nums">{{ $tx->merchant_invoice }}</td>
                                <td class="py-3 px-2">{{ $tx->tenant?->shop_name ?? '—' }}</td>
                                <td class="py-3 px-2">{{ $tx->plan?->name ?? '—' }}</td>
                                <td class="py-3 px-2 capitalize">{{ $tx->gateway }}</td>
                                <td class="py-3 px-2 text-right font-medium"><x-money :amount="$tx->amount_bdt" /></td>
                                <td class="py-3 px-2 text-xs text-muted tabular-nums">{{ $tx->transaction_id ?? '—' }}</td>
                                <td class="py-3 px-2"><x-badge :status="$txBadge" :label="ucfirst($tx->status)" /></td>
                                <td class="py-3 px-2 text-xs text-muted whitespace-nowrap">{{ $tx->created_at->format('d M Y, g:i A') }}</td>
                            </tr>
                        @endforeach
                    </x-table>
                </div>

                <div class="sm:hidden divide-y divide-line border-t border-b border-line">
                    @foreach ($transactions as $tx)
                        @php
                            $txBadge = match ($tx->status) {
                                'paid' => 'delivered',
                                'failed', 'cancelled' => 'danger',
                                default => 'pending',
                            };
                        @endphp
                        <div class="py-4 space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-semibold text-ink tabular-nums">{{ $tx->merchant_invoice }}</span>
                                <x-badge :status="$txBadge" :label="ucfirst($tx->status)" />
                            </div>
                            <p class="text-sm text-muted">
                                {{ $tx->tenant?->shop_name ?? '—' }} &middot; {{ $tx->plan?->name ?? '—' }} &middot; {{ ucfirst($tx->gateway) }}
                            </p>
                            <p class="text-sm font-medium text-ink"><x-money :amount="$tx->amount_bdt" /></p>
                        </div>
                    @endforeach
                </div>

                <div>
                    {{ $transactions->links() }}
                </div>
            @endif
        </div>
    </div>

    <x-product-tour
        :storage-key="'orderbhai_tour_admin_payments_' . (auth()->id() ?? 0)"
        :steps="[
            ['target' => 'admin-payments-kpis', 'title' => __('tour.admin_payments.kpis_title'), 'body' => __('tour.admin_payments.kpis_body')],
            ['target' => 'admin-payments-tabs', 'title' => __('tour.admin_payments.tabs_title'), 'body' => __('tour.admin_payments.tabs_body')],
            ['target' => 'admin-payments-forms', 'title' => __('tour.admin_payments.forms_title'), 'body' => __('tour.admin_payments.forms_body')],
        ]"
    />
</x-app-layout>
