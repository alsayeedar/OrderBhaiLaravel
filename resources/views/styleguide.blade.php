<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ __('Styleguide') }} — {{ config('app.name', 'OrderBhai') }}</title>

        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600&family=Noto+Sans+Bengali:wght@400;500;600&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-paper text-ink antialiased" x-data>
        <div class="max-w-[1200px] mx-auto p-4 lg:p-8 space-y-12">
            <x-page-header :title="__('OrderBhai Styleguide')" :subtitle="__('Black and white flat ledger components (local review only)')">
                <x-slot:actions>
                    <x-button variant="secondary" :href="url('/')">{{ __('Back to home') }}</x-button>
                </x-slot:actions>
            </x-page-header>

            <!-- Typography & Money -->
            <section class="space-y-4">
                <h2 class="text-xl font-semibold text-ink border-b border-line pb-2">{{ __('Typography and currency') }}</h2>
                <div class="space-y-2">
                    <p class="text-[28px] leading-[36px] font-semibold">Page title (28px / 600)</p>
                    <p class="text-xl font-semibold">Section title (20px / 600)</p>
                    <p class="text-base">Body text (16px / 400) — বাংলা ফন্ট পরীক্ষা: অর্ডার ও ক্যাশ অন ডেলিভারি।</p>
                    <p class="text-sm text-muted">Muted helper text (14px / 500)</p>
                    <p class="text-xs text-muted">Small meta text (12px / 400)</p>
                    <p class="text-sm">Money examples: <x-money :amount="1250" />, <x-money :amount="84500.5" />, <x-money :amount="0" /></p>
                </div>
            </section>

            <!-- Stats -->
            <section class="space-y-4">
                <h2 class="text-xl font-semibold text-ink border-b border-line pb-2">{{ __('Headline stats') }}</h2>
                <div class="grid grid-cols-2 lg:grid-cols-4 border-b border-line divide-y lg:divide-y-0 lg:divide-x divide-line">
                    <div class="pr-4 py-2"><x-stat label="Orders today" value="12" /></div>
                    <div class="lg:px-4 py-2"><x-stat label="Sales this month" value="৳ 84,500" /></div>
                    <div class="lg:px-4 py-2"><x-stat label="Pending COD" value="৳ 23,100" /></div>
                    <div class="lg:pl-4 py-2"><x-stat label="Low stock" value="3" /></div>
                </div>
            </section>

            <!-- Buttons -->
            <section class="space-y-4">
                <h2 class="text-xl font-semibold text-ink border-b border-line pb-2">{{ __('Buttons') }}</h2>
                <div class="flex flex-wrap items-center gap-3">
                    <x-button>Save order</x-button>
                    <x-button variant="secondary">Print invoice</x-button>
                    <x-button variant="tertiary">View details</x-button>
                    <x-button variant="destructive">Cancel order</x-button>
                    <x-button :disabled="true">Disabled</x-button>
                </div>
            </section>

            <!-- Status badges -->
            <section class="space-y-4">
                <h2 class="text-xl font-semibold text-ink border-b border-line pb-2">{{ __('Status badges') }}</h2>
                <div class="flex flex-wrap items-center gap-2">
                    <x-badge status="pending" />
                    <x-badge status="confirmed" />
                    <x-badge status="shipped" />
                    <x-badge status="delivered" />
                    <x-badge status="returned" />
                    <x-badge status="cancelled" />
                    <x-badge status="settled" />
                    <x-badge status="short" />
                    <x-badge status="excess" />
                </div>
            </section>

            <!-- Form controls -->
            <section class="space-y-4 max-w-md">
                <h2 class="text-xl font-semibold text-ink border-b border-line pb-2">{{ __('Form controls') }}</h2>
                <div>
                    <x-label for="sg-phone" value="Customer phone" />
                    <x-input id="sg-phone" type="text" placeholder="01712345678" />
                    <p class="mt-1 text-sm text-muted">Format: 01XXXXXXXXX</p>
                </div>

                <div>
                    <x-label for="sg-phone-err" value="Phone with error" />
                    <x-input id="sg-phone-err" type="text" value="12345" :error="true" />
                    <x-field-error messages="Enter a phone number like 01712345678." />
                </div>

                <div>
                    <x-label for="sg-courier" value="Courier" />
                    <x-select id="sg-courier">
                        <option value="mock">Mock courier</option>
                        <option value="steadfast">Steadfast</option>
                    </x-select>
                </div>

                <div>
                    <x-label for="sg-address" value="Delivery address" />
                    <x-textarea id="sg-address" placeholder="House 12, Road 4, Mirpur 10, Dhaka" />
                </div>
            </section>

            <!-- Notices -->
            <section class="space-y-4">
                <h2 class="text-xl font-semibold text-ink border-b border-line pb-2">{{ __('Notices') }}</h2>
                <div class="space-y-3">
                    <x-notice>Standard notice with a 1px border.</x-notice>
                    <x-notice variant="important" title="This customer has returned 2 orders.">
                        Confirm payment before shipping.
                    </x-notice>
                    <x-notice variant="critical" title="Order limit reached.">
                        Upgrade your plan to create more orders this month.
                    </x-notice>
                </div>
            </section>

            <!-- Table -->
            <section class="space-y-4">
                <h2 class="text-xl font-semibold text-ink border-b border-line pb-2">{{ __('Table') }}</h2>
                <x-table :headers="[
                    'Order',
                    'Customer',
                    ['label' => 'COD', 'align' => 'right'],
                    'Status',
                    'Date',
                ]">
                    <tr class="h-[52px] hover:bg-surface">
                        <td class="py-3 px-2 font-medium">OB-000123</td>
                        <td class="py-3 px-2">Rahima Akter</td>
                        <td class="py-3 px-2 text-right"><x-money :amount="2500" /></td>
                        <td class="py-3 px-2"><x-badge status="confirmed" /></td>
                        <td class="py-3 px-2 text-muted">10 Dec 2026</td>
                    </tr>
                    <tr class="h-[52px] hover:bg-surface">
                        <td class="py-3 px-2 font-medium">OB-000122</td>
                        <td class="py-3 px-2">Karim Uddin</td>
                        <td class="py-3 px-2 text-right"><x-money :amount="1450" /></td>
                        <td class="py-3 px-2"><x-badge status="delivered" /></td>
                        <td class="py-3 px-2 text-muted">09 Dec 2026</td>
                    </tr>
                </x-table>
            </section>

            <!-- Empty state -->
            <section class="space-y-4">
                <h2 class="text-xl font-semibold text-ink border-b border-line pb-2">{{ __('Empty state') }}</h2>
                <x-empty-state message="No orders yet. Create your first order.">
                    <x-slot:actions>
                        <x-button>New order</x-button>
                    </x-slot:actions>
                </x-empty-state>
            </section>

            <!-- Modal & Toast triggers -->
            <section class="space-y-4">
                <h2 class="text-xl font-semibold text-ink border-b border-line pb-2">{{ __('Modal and toast') }}</h2>
                <div class="flex flex-wrap gap-3">
                    <x-button variant="secondary" @click="$dispatch('open-modal', 'styleguide-modal')">
                        Open modal
                    </x-button>
                    <x-button variant="secondary" @click="$dispatch('toast', 'Order OB-000123 confirmed.')">
                        Show toast
                    </x-button>
                </div>

                <x-modal name="styleguide-modal" title="Confirm order?" description="Stock will be deducted for all items in this order.">
                    <x-slot:actions>
                        <x-button variant="secondary" @click="$dispatch('close')">Cancel</x-button>
                        <x-button @click="$dispatch('close')">Confirm order</x-button>
                    </x-slot:actions>
                </x-modal>
            </section>
        </div>

        <div
            x-data="{
                show: false,
                message: '',
                timer: null,
                open(msg) {
                    this.message = msg;
                    this.show = true;
                    clearTimeout(this.timer);
                    this.timer = setTimeout(() => { this.show = false; }, 4000);
                }
            }"
            x-on:toast.window="open($event.detail)"
            x-show="show"
            x-cloak
            role="status"
            aria-live="polite"
            class="fixed bottom-4 left-4 right-4 sm:right-auto sm:max-w-sm z-50 bg-ink text-paper px-4 py-3 rounded text-sm font-medium"
        >
            <span x-text="message"></span>
        </div>
    </body>
</html>
