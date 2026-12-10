@php
    $initialTab = session('active_tab', request()->query('tab', 'plans'));
    if ($errors->hasAny(['name', 'slug', 'price_bdt', 'order_limit', 'product_limit', 'user_limit'])) {
        $initialTab = 'create';
    }
    if (! in_array($initialTab, ['plans', 'create'], true)) {
        $initialTab = 'plans';
    }
@endphp

<x-app-layout :title="__('Plans')">
    <x-page-header :title="__('Subscription plans')" :subtitle="__('Manage pricing, monthly order limits, user seats, and feature gates.')" />

    <div class="mt-6 space-y-6" x-data="{ tab: @js($initialTab) }">
        <div data-tour="admin-plans-tabs" class="flex flex-wrap items-center gap-6 border-b border-line" role="tablist" aria-label="{{ __('Plans sections') }}">
            <button
                type="button"
                role="tab"
                :aria-selected="(tab === 'plans').toString()"
                @click="tab = 'plans'"
                class="pb-3 -mb-px text-sm transition-colors duration-120 min-h-[44px] sm:min-h-0"
                :class="tab === 'plans' ? 'border-b-2 border-ink font-semibold text-ink' : 'text-muted hover:text-ink'"
            >
                {{ __('All plans') }} ({{ $plans->count() }})
            </button>
            <button
                type="button"
                role="tab"
                :aria-selected="(tab === 'create').toString()"
                @click="tab = 'create'"
                class="pb-3 -mb-px text-sm transition-colors duration-120 min-h-[44px] sm:min-h-0"
                :class="tab === 'create' ? 'border-b-2 border-ink font-semibold text-ink' : 'text-muted hover:text-ink'"
            >
                {{ __('Create plan') }}
            </button>
        </div>

        <!-- Plans list -->
        <div data-tour="admin-plans-list" x-show="tab === 'plans'">
            <div class="hidden sm:block">
                <x-table :headers="[
                    __('Plan'),
                    ['label' => __('Price / mo'), 'align' => 'right'],
                    ['label' => __('Order limit'), 'align' => 'right'],
                    ['label' => __('Product limit'), 'align' => 'right'],
                    ['label' => __('User limit'), 'align' => 'right'],
                    __('Features'),
                    ['label' => __('Active shops'), 'align' => 'right'],
                    __('Status'),
                    __('Actions'),
                ]">
                    @foreach ($plans as $plan)
                        <tr class="h-[52px] hover:bg-surface">
                            <td class="py-3 px-2 font-medium text-ink">
                                {{ $plan->name }}
                                <span class="block text-xs text-muted">{{ $plan->slug }}</span>
                            </td>
                            <td class="py-3 px-2 text-right font-medium"><x-money :amount="$plan->price_bdt" /></td>
                            <td class="py-3 px-2 text-right tabular-nums">{{ $plan->order_limit ?? __('Unlimited') }}</td>
                            <td class="py-3 px-2 text-right tabular-nums">{{ $plan->product_limit ?? __('Unlimited') }}</td>
                            <td class="py-3 px-2 text-right tabular-nums">{{ $plan->user_limit }}</td>
                            <td class="py-3 px-2 text-xs text-muted">
                                {{ $plan->hasFeature('courier') ? __('Courier') : __('No courier') }}
                                &middot;
                                {{ $plan->hasFeature('reports') ? __('Reports') : __('No reports') }}
                                &middot;
                                {{ $plan->hasFeature('storefront') ? __('Storefront') : __('No storefront') }}
                            </td>
                            <td class="py-3 px-2 text-right tabular-nums">{{ $plan->active_shops_count }}</td>
                            <td class="py-3 px-2">
                                <x-badge :status="$plan->is_active ? 'confirmed' : 'cancelled'" :label="$plan->is_active ? __('Active') : __('Inactive')" />
                            </td>
                            <td class="py-3 px-2">
                                <div class="flex items-center gap-3">
                                    <a href="{{ route('admin.plans.edit', $plan) }}" class="btn-tertiary min-h-0">{{ __('Edit') }}</a>
                                    @if ($plan->slug !== 'free')
                                        <form method="POST" action="{{ route('admin.plans.toggle', $plan) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn-tertiary min-h-0">
                                                {{ $plan->is_active ? __('Deactivate') : __('Activate') }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-table>
            </div>

            <div class="sm:hidden divide-y divide-line border-t border-b border-line">
                @foreach ($plans as $plan)
                    <div class="py-4 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-semibold text-ink">{{ $plan->name }} ({{ $plan->slug }})</span>
                            <x-money :amount="$plan->price_bdt" class="font-medium" />
                        </div>
                        <p class="text-xs text-muted">
                            {{ __('Orders: :orders · Products: :products · Users: :users · Shops: :shops', [
                                'orders' => $plan->order_limit ?? __('Unlimited'),
                                'products' => $plan->product_limit ?? __('Unlimited'),
                                'users' => $plan->user_limit,
                                'shops' => $plan->active_shops_count,
                            ]) }}
                        </p>
                        <div class="flex items-center gap-4">
                            <a href="{{ route('admin.plans.edit', $plan) }}" class="btn-tertiary min-h-0">{{ __('Edit') }}</a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- Create plan tab -->
        <section x-show="tab === 'create'" x-cloak class="max-w-xl border border-line rounded-md p-6">
            <h2 class="text-lg font-semibold text-ink mb-4">{{ __('Create plan') }}</h2>

            <form method="POST" action="{{ route('admin.plans.store') }}" class="space-y-4">
                @csrf

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <x-label for="plan-name" :value="__('Plan name')" />
                        <x-input id="plan-name" name="name" type="text" :value="old('name')" :error="$errors->has('name')" required />
                        <x-field-error :messages="$errors->get('name')" />
                    </div>
                    <div>
                        <x-label for="plan-slug" :value="__('Slug')" />
                        <x-input id="plan-slug" name="slug" type="text" :value="old('slug')" :error="$errors->has('slug')" placeholder="enterprise" required />
                        <x-field-error :messages="$errors->get('slug')" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <x-label for="plan-price" :value="__('Monthly price (BDT)')" />
                        <x-input id="plan-price" name="price_bdt" type="number" step="0.01" min="0" :value="old('price_bdt', 0)" :error="$errors->has('price_bdt')" required />
                        <x-field-error :messages="$errors->get('price_bdt')" />
                    </div>
                    <div>
                        <x-label for="plan-users" :value="__('User limit')" />
                        <x-input id="plan-users" name="user_limit" type="number" min="1" :value="old('user_limit', 5)" :error="$errors->has('user_limit')" required />
                        <x-field-error :messages="$errors->get('user_limit')" />
                    </div>
                    <div>
                        <x-label for="plan-orders" :value="__('Order limit')" />
                        <x-input id="plan-orders" name="order_limit" type="number" min="1" :value="old('order_limit')" :error="$errors->has('order_limit')" placeholder="{{ __('Blank = unlimited') }}" />
                        <x-field-error :messages="$errors->get('order_limit')" />
                    </div>
                    <div>
                        <x-label for="plan-products" :value="__('Product limit')" />
                        <x-input id="plan-products" name="product_limit" type="number" min="1" :value="old('product_limit')" :error="$errors->has('product_limit')" placeholder="{{ __('Blank = unlimited') }}" />
                        <x-field-error :messages="$errors->get('product_limit')" />
                    </div>
                </div>

                <div class="space-y-2 pt-2">
                    <label for="plan-courier" class="flex items-center gap-2 cursor-pointer">
                        <input id="plan-courier" name="feature_courier" type="checkbox" value="1" class="ob-checkbox" @checked(old('feature_courier', true))>
                        <span class="text-sm text-ink">{{ __('Include courier dispatch') }}</span>
                    </label>
                    <label for="plan-reports" class="flex items-center gap-2 cursor-pointer">
                        <input id="plan-reports" name="feature_reports" type="checkbox" value="1" class="ob-checkbox" @checked(old('feature_reports', false))>
                        <span class="text-sm text-ink">{{ __('Include dashboard chart & top products') }}</span>
                    </label>
                    <label for="plan-storefront" class="flex items-center gap-2 cursor-pointer">
                        <input id="plan-storefront" name="feature_storefront" type="checkbox" value="1" class="ob-checkbox" @checked(old('feature_storefront', false))>
                        <span class="text-sm text-ink">{{ __('Include public storefront & COD checkout') }}</span>
                    </label>
                    <label for="plan-active" class="flex items-center gap-2 cursor-pointer">
                        <input id="plan-active" name="is_active" type="checkbox" value="1" class="ob-checkbox" @checked(old('is_active', true))>
                        <span class="text-sm text-ink">{{ __('Active on signup and billing pages') }}</span>
                    </label>
                </div>

                <div class="pt-2">
                    <x-button type="submit" :full-mobile="true">{{ __('Save plan') }}</x-button>
                </div>
            </form>
        </section>
    </div>

    <x-product-tour
        :storage-key="'orderbhai_tour_admin_plans_' . (auth()->id() ?? 0)"
        :steps="[
            ['target' => 'admin-plans-tabs', 'title' => __('tour.admin_plans.tabs_title'), 'body' => __('tour.admin_plans.tabs_body')],
            ['target' => 'admin-plans-list', 'title' => __('tour.admin_plans.list_title'), 'body' => __('tour.admin_plans.list_body')],
        ]"
    />
</x-app-layout>
