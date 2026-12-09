@php
    $currency = config('orderbhai.currency_symbol', '৳');

    $catalog = $products->map(fn ($product) => [
        'id' => (string) $product->id,
        'name' => $product->name,
        'sku' => $product->sku ?? '',
        'photo_url' => $product->photoUrl(),
        'price' => (float) $product->price,
        'stock_qty' => (int) $product->stock_qty,
    ])->values();

    $oldCart = [];
    if (is_array(old('items'))) {
        foreach (old('items') as $row) {
            if (! empty($row['product_id']) && ! empty($row['quantity'])) {
                $oldCart[(string) $row['product_id']] = max(1, (int) $row['quantity']);
            }
        }
    }
    $initialCart = $oldCart !== [] ? $oldCart : ($preselectedCart ?? []);
    $shouldAutoScrollMobile = $oldCart === [] && ($autoScrollToOrderForm ?? false);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $tenant->shop_name }} — {{ config('app.name', 'OrderBhai') }}</title>

        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Geist:wght@400;500;600&family=Noto+Sans+Bengali:wght@400;500;600&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-paper text-ink antialiased min-h-screen flex flex-col">
        <header class="border-b border-line bg-paper">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="min-w-0">
                    <h1 class="text-2xl font-semibold tracking-[-0.01em] text-ink truncate">{{ $tenant->shop_name }}</h1>
                    @if ($tenant->storefront_tagline)
                        <p class="mt-1 text-sm text-muted">{{ $tenant->storefront_tagline }}</p>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-4 text-sm text-muted shrink-0">
                    @if ($tenant->owner_phone)
                        <span class="tabular-nums">{{ __('Contact:') }} <strong class="font-medium text-ink">{{ $tenant->owner_phone }}</strong></span>
                    @endif
                    <span class="badge badge-confirmed">{{ __('Cash on Delivery') }}</span>
                </div>
            </div>
        </header>

        <main
            x-data="storefrontCheckout({
                products: @js($catalog),
                initialCart: @js($initialCart),
                autoScrollMobile: @js($shouldAutoScrollMobile),
                deliveryZone: @js(old('delivery_zone', 'inside_dhaka')),
                insideFee: @js((float) $tenant->storefront_delivery_inside_dhaka),
                outsideFee: @js((float) $tenant->storefront_delivery_outside_dhaka),
                currencySymbol: @js($currency),
                captchaQuestion: @js($captchaQuestion),
                captchaRefreshUrl: @js(route('storefront.captcha', $tenant)),
                csrfToken: @js(csrf_token()),
            })"
            class="flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6 lg:py-8"
        >
            @if (! $canAcceptOrders)
                <div class="mb-6">
                    <x-notice variant="critical" :title="__('Temporarily unavailable for new orders')">
                        {{ __('This shop has reached its monthly order limit. Please contact the shop directly by phone.') }}
                    </x-notice>
                </div>
            @endif

            @error('plan_limit')
                <div class="mb-6">
                    <x-notice variant="critical" :title="__('Order could not be placed')">
                        {{ $message }}
                    </x-notice>
                </div>
            @enderror

            @if (! empty($skippedOutOfStock) && $oldCart === [])
                <div class="mb-6">
                    <x-notice variant="important" :title="__('Some pre-selected items are out of stock')">
                        {{ __('Skipped out-of-stock item(s): :names', ['names' => implode(', ', $skippedOutOfStock)]) }}
                    </x-notice>
                </div>
            @endif

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                <!-- Catalog column -->
                <section class="lg:col-span-8 space-y-6">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex-1 max-w-md">
                            <label for="catalog-search" class="sr-only">{{ __('Search products') }}</label>
                            <input
                                id="catalog-search"
                                type="search"
                                x-model="search"
                                placeholder="{{ __('Search products or SKU...') }}"
                                class="field-control"
                            >
                        </div>

                        <label for="in-stock-only" class="inline-flex items-center gap-2 cursor-pointer text-sm text-ink">
                            <input id="in-stock-only" type="checkbox" x-model="inStockOnly" class="ob-checkbox">
                            <span>{{ __('In stock only') }}</span>
                        </label>
                    </div>

                    @if ($products->isEmpty())
                        <x-empty-state :message="__('No products are currently listed in this shop.')" />
                    @else
                        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-5">
                            <template x-for="product in filteredProducts()" :key="product.id">
                                <article class="border border-line rounded-md bg-paper overflow-hidden flex flex-col justify-between">
                                    <div>
                                        <div class="aspect-[4/3] bg-surface border-b border-line relative overflow-hidden flex items-center justify-center">
                                            <button
                                                type="button"
                                                x-show="product.photo_url"
                                                @click="openZoom(product)"
                                                class="w-full h-full block cursor-zoom-in group focus:outline-none"
                                                :aria-label="'{{ __('Zoom photo for') }} ' + product.name"
                                            >
                                                <img
                                                    :src="product.photo_url"
                                                    :alt="product.name"
                                                    class="w-full h-full object-cover transition-transform duration-150 group-hover:scale-[1.03]"
                                                >
                                            </button>
                                            <span
                                                x-show="!product.photo_url"
                                                class="text-2xl font-semibold text-muted tracking-wider"
                                                x-text="(product.name || '').slice(0, 2).toUpperCase()"
                                            ></span>

                                            <span
                                                x-show="product.stock_qty <= 0"
                                                x-cloak
                                                class="badge badge-danger absolute top-3 right-3"
                                            >
                                                {{ __('Out of stock') }}
                                            </span>
                                        </div>

                                        <div class="p-4 space-y-1.5">
                                            <h2 class="text-base font-medium text-ink leading-snug" x-text="product.name"></h2>
                                            <p x-show="product.sku" class="text-xs text-muted" x-text="'SKU: ' + product.sku"></p>
                                            <p class="pt-1 text-lg font-semibold text-ink tabular-nums" x-text="formatMoney(product.price)"></p>
                                            <p class="text-xs tabular-nums" :class="product.stock_qty > 0 ? 'text-muted' : 'text-danger font-medium'">
                                                <span x-show="product.stock_qty > 0" x-text="product.stock_qty + ' {{ __('available') }}'"></span>
                                                <span x-show="product.stock_qty <= 0">{{ __('Currently unavailable') }}</span>
                                            </p>
                                        </div>
                                    </div>

                                    <div class="px-4 pb-4">
                                        <template x-if="qtyInCart(product.id) === 0">
                                            <button
                                                type="button"
                                                @click="increment(product)"
                                                :disabled="product.stock_qty <= 0 || !canAcceptOrders"
                                                class="btn-secondary w-full"
                                            >
                                                {{ __('Add to order') }}
                                            </button>
                                        </template>

                                        <template x-if="qtyInCart(product.id) > 0">
                                            <div class="flex items-center justify-between border border-ink rounded-md h-10 px-2">
                                                <button
                                                    type="button"
                                                    @click="decrement(product.id)"
                                                    class="w-8 h-8 flex items-center justify-center text-base font-semibold text-ink hover:bg-surface rounded cursor-pointer"
                                                    aria-label="{{ __('Decrease quantity') }}"
                                                >
                                                    &minus;
                                                </button>
                                                <span class="text-sm font-semibold tabular-nums" x-text="qtyInCart(product.id)"></span>
                                                <button
                                                    type="button"
                                                    @click="increment(product)"
                                                    :disabled="qtyInCart(product.id) >= product.stock_qty"
                                                    class="w-8 h-8 flex items-center justify-center text-base font-semibold text-ink hover:bg-surface rounded cursor-pointer disabled:text-disabled disabled:cursor-not-allowed"
                                                    aria-label="{{ __('Increase quantity') }}"
                                                >
                                                    +
                                                </button>
                                            </div>
                                        </template>
                                    </div>
                                </article>
                            </template>
                        </div>

                        <div x-show="filteredProducts().length === 0" x-cloak class="border border-line rounded-md p-8 text-center text-sm text-muted">
                            {{ __('No products match your filter.') }}
                        </div>
                    @endif
                </section>

                <!-- Cart & COD Checkout column -->
                <aside id="storefront-order-form" class="lg:col-span-4 lg:sticky lg:top-6 scroll-mt-4">
                    <div class="border border-line rounded-md bg-paper p-6 space-y-5">
                        <div class="flex items-center justify-between border-b border-line pb-3">
                            <h2 class="text-lg font-semibold text-ink">{{ __('Your order') }}</h2>
                            <span class="text-xs text-muted tabular-nums" x-text="totalUnits + ' {{ __('item(s)') }}'"></span>
                        </div>

                        <x-field-error :messages="$errors->get('items')" />
                        @foreach ($errors->get('items.*') as $itemErrors)
                            <x-field-error :messages="$itemErrors" />
                        @endforeach

                        <div x-show="cartItems().length === 0" class="py-4 text-sm text-muted border-b border-line">
                            {{ __('Select one or more products to start your order.') }}
                        </div>

                        <div x-show="cartItems().length > 0" x-cloak class="divide-y divide-line border-b border-line">
                            <template x-for="entry in cartItems()" :key="entry.product.id">
                                <div class="py-3 flex items-start justify-between gap-3">
                                    <div class="min-w-0">
                                        <p class="text-sm font-medium text-ink truncate" x-text="entry.product.name"></p>
                                        <p class="text-xs text-muted tabular-nums" x-text="formatMoney(entry.product.price) + ' × ' + entry.qty"></p>
                                    </div>
                                    <div class="text-right shrink-0 space-y-1">
                                        <p class="text-sm font-medium text-ink tabular-nums" x-text="formatMoney(entry.product.price * entry.qty)"></p>
                                        <button type="button" @click="remove(entry.product.id)" class="text-xs text-danger underline underline-offset-[3px] cursor-pointer">
                                            {{ __('Remove') }}
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>

                        <form method="POST" action="{{ route('storefront.orders.store', $tenant) }}" class="space-y-4">
                            @csrf

                            <template x-for="(entry, index) in cartItems()" :key="entry.product.id">
                                <div>
                                    <input type="hidden" :name="'items[' + index + '][product_id]'" :value="entry.product.id">
                                    <input type="hidden" :name="'items[' + index + '][quantity]'" :value="entry.qty">
                                </div>
                            </template>

                            <!-- Delivery zone -->
                            <div class="space-y-2">
                                <span class="block text-sm font-medium text-ink">{{ __('Delivery area') }}</span>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <label
                                        for="zone_inside"
                                        class="flex items-center justify-between gap-2 border rounded-md px-3 py-2.5 text-sm cursor-pointer"
                                        :class="deliveryZone === 'inside_dhaka' ? 'border-ink bg-surface font-medium' : 'border-line bg-paper'"
                                    >
                                        <span class="flex items-center gap-2">
                                            <input id="zone_inside" type="radio" name="delivery_zone" value="inside_dhaka" x-model="deliveryZone" class="w-4 h-4 border border-ink text-ink focus:ring-0 focus:ring-offset-0 checked:bg-ink checked:border-ink">
                                            <span>{{ __('Inside Dhaka') }}</span>
                                        </span>
                                        <span class="tabular-nums text-xs text-muted">{{ $currency }} {{ number_format((float) $tenant->storefront_delivery_inside_dhaka, 0) }}</span>
                                    </label>

                                    <label
                                        for="zone_outside"
                                        class="flex items-center justify-between gap-2 border rounded-md px-3 py-2.5 text-sm cursor-pointer"
                                        :class="deliveryZone === 'outside_dhaka' ? 'border-ink bg-surface font-medium' : 'border-line bg-paper'"
                                    >
                                        <span class="flex items-center gap-2">
                                            <input id="zone_outside" type="radio" name="delivery_zone" value="outside_dhaka" x-model="deliveryZone" class="w-4 h-4 border border-ink text-ink focus:ring-0 focus:ring-offset-0 checked:bg-ink checked:border-ink">
                                            <span>{{ __('Outside Dhaka') }}</span>
                                        </span>
                                        <span class="tabular-nums text-xs text-muted">{{ $currency }} {{ number_format((float) $tenant->storefront_delivery_outside_dhaka, 0) }}</span>
                                    </label>
                                </div>
                                <x-field-error :messages="$errors->get('delivery_zone')" />
                            </div>

                            <!-- Totals -->
                            <dl class="space-y-2 pt-2 border-t border-line text-sm">
                                <div class="flex justify-between">
                                    <dt class="text-muted">{{ __('Subtotal') }}</dt>
                                    <dd class="tabular-nums font-medium" x-text="formatMoney(subtotal)"></dd>
                                </div>
                                <div class="flex justify-between">
                                    <dt class="text-muted">{{ __('Delivery charge') }}</dt>
                                    <dd class="tabular-nums font-medium" x-text="formatMoney(deliveryCharge)"></dd>
                                </div>
                                <div class="flex justify-between pt-2 border-t border-ink text-base font-semibold">
                                    <dt>{{ __('Total (COD)') }}</dt>
                                    <dd class="tabular-nums" x-text="formatMoney(totalAmount)"></dd>
                                </div>
                            </dl>

                            <!-- Customer details -->
                            <div class="space-y-3 pt-2 border-t border-line">
                                <div>
                                    <x-label for="customer_phone" :value="__('Mobile number')" />
                                    <x-input
                                        id="customer_phone"
                                        name="customer_phone"
                                        type="tel"
                                        :value="old('customer_phone')"
                                        :error="$errors->has('customer_phone')"
                                        placeholder="01712345678"
                                        required
                                    />
                                    <x-field-error :messages="$errors->get('customer_phone')" />
                                </div>

                                <div>
                                    <x-label for="customer_name" :value="__('Full name')" />
                                    <x-input
                                        id="customer_name"
                                        name="customer_name"
                                        type="text"
                                        :value="old('customer_name')"
                                        :error="$errors->has('customer_name')"
                                        required
                                    />
                                    <x-field-error :messages="$errors->get('customer_name')" />
                                </div>

                                <div>
                                    <x-label for="customer_address" :value="__('Full delivery address')" />
                                    <x-textarea
                                        id="customer_address"
                                        name="customer_address"
                                        rows="2"
                                        :error="$errors->has('customer_address')"
                                        placeholder="{{ __('House, Road, Area, District') }}"
                                        required
                                    >{{ old('customer_address') }}</x-textarea>
                                    <x-field-error :messages="$errors->get('customer_address')" />
                                </div>

                                <div>
                                    <x-label for="notes" :value="__('Note for seller (optional)')" />
                                    <x-input
                                        id="notes"
                                        name="notes"
                                        type="text"
                                        :value="old('notes')"
                                        :error="$errors->has('notes')"
                                        placeholder="{{ __('Size, color preference, delivery timing...') }}"
                                    />
                                    <x-field-error :messages="$errors->get('notes')" />
                                </div>
                            </div>

                            <!-- Mathematical CAPTCHA -->
                            <div class="border rounded-md p-3 bg-surface space-y-2 {{ $errors->has('captcha_answer') ? 'border-danger bg-danger-soft' : 'border-line' }}">
                                <div class="flex items-center justify-between gap-2">
                                    <label for="captcha_answer" class="text-sm font-medium text-ink">
                                        {{ __('Verify you are human:') }}
                                        <span class="font-semibold tabular-nums ml-1" x-text="captchaQuestion + ' = ?'"></span>
                                    </label>
                                    <button
                                        type="button"
                                        @click="refreshCaptcha()"
                                        :disabled="refreshingCaptcha"
                                        class="text-xs underline underline-offset-[3px] text-muted hover:text-ink cursor-pointer"
                                    >
                                        {{ __('New question') }}
                                    </button>
                                </div>

                                <input
                                    id="captcha_answer"
                                    name="captcha_answer"
                                    type="number"
                                    inputmode="numeric"
                                    placeholder="{{ __('Enter the answer') }}"
                                    class="field-control bg-paper tabular-nums {{ $errors->has('captcha_answer') ? 'field-control-error' : '' }}"
                                    required
                                >
                                <x-field-error :messages="$errors->get('captcha_answer')" />
                            </div>

                            <x-button
                                type="submit"
                                class="w-full"
                                :disabled="! $canAcceptOrders || $products->isEmpty()"
                                x-bind:disabled="cartItems().length === 0 || !canAcceptOrders"
                            >
                                {{ __('Place COD order') }}
                            </x-button>
                        </form>
                    </div>
                </aside>
            </div>

            <!-- Product photo zoom modal -->
            <div
                x-show="zoomProduct !== null"
                x-cloak
                @keydown.escape.window="closeZoom()"
                @click.self="closeZoom()"
                @wheel.prevent
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-ink/75 overscroll-contain touch-none"
                role="dialog"
                aria-modal="true"
                :aria-label="zoomProduct ? zoomProduct.name : '{{ __('Product image') }}'"
            >
                <div class="bg-paper border border-ink rounded-md max-w-2xl w-full overflow-hidden flex flex-col max-h-[90vh]">
                    <div class="px-4 py-3 border-b border-line flex items-center justify-between gap-3">
                        <div class="min-w-0">
                            <h3 class="text-base font-semibold text-ink truncate" x-text="zoomProduct?.name"></h3>
                            <p x-show="zoomProduct?.sku" class="text-xs text-muted" x-text="'SKU: ' + zoomProduct?.sku"></p>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <button
                                type="button"
                                @click="toggleZoom()"
                                class="btn-secondary min-h-[34px] px-3 text-xs"
                                x-text="zoomExpanded ? '1×' : '1.5×'"
                            ></button>
                            <button
                                type="button"
                                @click="closeZoom()"
                                class="btn-secondary min-h-[34px] px-3 text-xs"
                                aria-label="{{ __('Close zoom view') }}"
                            >
                                {{ __('Close') }}
                            </button>
                        </div>
                    </div>

                    <div
                        class="bg-surface h-[52vh] sm:h-[60vh] overflow-hidden select-none relative flex items-center justify-center p-4"
                        :class="zoomExpanded ? 'touch-none' : ''"
                        @mousemove="panZoom($event)"
                        @touchmove="panTouchZoom($event)"
                    >
                        <img
                            x-show="zoomProduct?.photo_url"
                            :src="zoomProduct?.photo_url"
                            :alt="zoomProduct?.name"
                            draggable="false"
                            @click="toggleZoom($event)"
                            class="max-w-full max-h-full object-contain will-change-transform"
                            :class="zoomExpanded ? 'cursor-zoom-out' : 'cursor-zoom-in'"
                            :style="`transform-origin: ${panX}% ${panY}%; transform: scale(${zoomExpanded ? 1.5 : 1}); transition: transform 150ms ease-out;`"
                        >
                    </div>

                    <div class="px-4 py-3 border-t border-line flex flex-wrap items-center justify-between gap-3 bg-paper">
                        <div>
                            <span class="text-lg font-semibold text-ink tabular-nums" x-text="zoomProduct ? formatMoney(zoomProduct.price) : ''"></span>
                            <span
                                x-show="zoomProduct && zoomProduct.stock_qty <= 0"
                                class="badge badge-danger ml-2"
                            >
                                {{ __('Out of stock') }}
                            </span>
                        </div>

                        <template x-if="zoomProduct">
                            <div>
                                <template x-if="qtyInCart(zoomProduct.id) === 0">
                                    <button
                                        type="button"
                                        @click="increment(zoomProduct)"
                                        :disabled="zoomProduct.stock_qty <= 0 || !canAcceptOrders"
                                        class="btn-primary min-h-[38px] px-4 text-sm"
                                    >
                                        {{ __('Add to order') }}
                                    </button>
                                </template>
                                <template x-if="qtyInCart(zoomProduct.id) > 0">
                                    <div class="flex items-center justify-between border border-ink rounded-md h-9 px-2 gap-3">
                                        <button type="button" @click="decrement(zoomProduct.id)" class="w-7 h-7 flex items-center justify-center text-base font-semibold hover:bg-surface rounded cursor-pointer">&minus;</button>
                                        <span class="text-sm font-semibold tabular-nums" x-text="qtyInCart(zoomProduct.id)"></span>
                                        <button type="button" @click="increment(zoomProduct)" :disabled="qtyInCart(zoomProduct.id) >= zoomProduct.stock_qty" class="w-7 h-7 flex items-center justify-center text-base font-semibold hover:bg-surface rounded cursor-pointer disabled:text-disabled disabled:cursor-not-allowed">+</button>
                                    </div>
                                </template>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
            <!-- Mobile floating cart jump button -->
            <div
                x-show="totalUnits > 0 && zoomProduct === null && !isOrderFormVisible"
                x-cloak
                class="lg:hidden fixed inset-x-4 bottom-4 z-30"
            >
                <button
                    type="button"
                    @click="scrollToOrderForm()"
                    class="w-full min-h-[48px] px-4 py-3 bg-ink text-paper border border-ink rounded-md flex items-center justify-between gap-3 text-sm cursor-pointer"
                >
                    <span class="tabular-nums truncate">
                        <span class="font-semibold" x-text="totalUnits + ' {{ __('item(s)') }}'"></span>
                        <span class="mx-1.5 opacity-70">&middot;</span>
                        <span class="font-medium" x-text="formatMoney(subtotal)"></span>
                    </span>
                    <span class="shrink-0 font-semibold">{{ __('View order') }} &darr;</span>
                </button>
            </div>
        </main>

        <footer class="border-t border-line py-5 pb-24 lg:pb-5 mt-10">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-2 text-xs text-muted">
                <span>{{ $tenant->shop_name }}</span>
                <span>
                    {{ __('Powered by') }}
                    <a href="{{ route('landing') }}" class="text-ink font-medium underline underline-offset-[3px] hover:font-semibold">{{ config('app.name', 'OrderBhai') }}</a>
                </span>
            </div>
        </footer>

        <script>
            function storefrontCheckout(config) {
                return {
                    products: config.products || [],
                    cart: config.initialCart || {},
                    search: '',
                    inStockOnly: false,
                    deliveryZone: config.deliveryZone || 'inside_dhaka',
                    insideFee: Number(config.insideFee || 0),
                    outsideFee: Number(config.outsideFee || 0),
                    currencySymbol: config.currencySymbol || '৳',
                    captchaQuestion: config.captchaQuestion || '1 + 1',
                    captchaRefreshUrl: config.captchaRefreshUrl,
                    csrfToken: config.csrfToken,
                    refreshingCaptcha: false,
                    canAcceptOrders: @js($canAcceptOrders),
                    zoomProduct: null,
                    zoomExpanded: false,
                    panX: 50,
                    panY: 50,
                    isOrderFormVisible: false,
                    autoScrollMobile: Boolean(config.autoScrollMobile),

                    init() {
                        this.$watch('zoomProduct', (value) => {
                            const locked = value !== null;
                            const scrollbarWidth = locked ? (window.innerWidth - document.documentElement.clientWidth) : 0;
                            document.documentElement.style.overflow = locked ? 'hidden' : '';
                            document.body.style.overflow = locked ? 'hidden' : '';
                            document.body.style.paddingRight = locked && scrollbarWidth > 0 ? `${scrollbarWidth}px` : '';
                        });

                        const target = document.getElementById('storefront-order-form');
                        if (target && 'IntersectionObserver' in window) {
                            const observer = new IntersectionObserver(
                                (entries) => {
                                    this.isOrderFormVisible = entries.some((entry) => entry.isIntersecting);
                                },
                                { threshold: 0.08 }
                            );
                            observer.observe(target);
                        }

                        if (this.autoScrollMobile && window.innerWidth < 1024 && this.totalUnits > 0) {
                            this.$nextTick(() => {
                                setTimeout(() => this.scrollToOrderForm(), 120);
                            });
                        }
                    },

                    scrollToOrderForm() {
                        const target = document.getElementById('storefront-order-form');
                        if (!target) {
                            return;
                        }
                        target.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    },

                    openZoom(product) {
                        if (!product || !product.photo_url) {
                            return;
                        }
                        this.zoomProduct = product;
                        this.zoomExpanded = false;
                        this.panX = 50;
                        this.panY = 50;
                    },

                    closeZoom() {
                        this.zoomProduct = null;
                        this.zoomExpanded = false;
                        this.panX = 50;
                        this.panY = 50;
                    },

                    toggleZoom(event = null) {
                        this.zoomExpanded = !this.zoomExpanded;
                        if (this.zoomExpanded && event && event.currentTarget) {
                            this.setPanFromPoint(event.clientX, event.clientY, event.currentTarget.getBoundingClientRect());
                        } else {
                            this.panX = 50;
                            this.panY = 50;
                        }
                    },

                    panZoom(event) {
                        if (!this.zoomExpanded) {
                            return;
                        }
                        this.setPanFromPoint(event.clientX, event.clientY, event.currentTarget.getBoundingClientRect());
                    },

                    panTouchZoom(event) {
                        if (!this.zoomExpanded || !event.touches || !event.touches[0]) {
                            return;
                        }
                        event.preventDefault();
                        const touch = event.touches[0];
                        this.setPanFromPoint(touch.clientX, touch.clientY, event.currentTarget.getBoundingClientRect());
                    },

                    setPanFromPoint(clientX, clientY, rect) {
                        if (!rect || rect.width <= 0 || rect.height <= 0) {
                            return;
                        }
                        const x = ((clientX - rect.left) / rect.width) * 100;
                        const y = ((clientY - rect.top) / rect.height) * 100;
                        this.panX = Math.max(0, Math.min(100, Math.round(x * 10) / 10));
                        this.panY = Math.max(0, Math.min(100, Math.round(y * 10) / 10));
                    },

                    filteredProducts() {
                        const needle = String(this.search || '').trim().toLowerCase();
                        return this.products.filter((p) => {
                            if (this.inStockOnly && p.stock_qty <= 0) {
                                return false;
                            }
                            if (!needle) {
                                return true;
                            }
                            return String(p.name || '').toLowerCase().includes(needle)
                                || String(p.sku || '').toLowerCase().includes(needle);
                        });
                    },

                    qtyInCart(productId) {
                        return Number(this.cart[String(productId)] || 0);
                    },

                    increment(product) {
                        const id = String(product.id);
                        const current = this.qtyInCart(id);
                        if (current < Number(product.stock_qty)) {
                            this.cart[id] = current + 1;
                        }
                    },

                    decrement(productId) {
                        const id = String(productId);
                        const current = this.qtyInCart(id);
                        if (current <= 1) {
                            delete this.cart[id];
                        } else {
                            this.cart[id] = current - 1;
                        }
                    },

                    remove(productId) {
                        delete this.cart[String(productId)];
                    },

                    cartItems() {
                        return this.products
                            .filter((p) => this.qtyInCart(p.id) > 0)
                            .map((p) => ({ product: p, qty: this.qtyInCart(p.id) }));
                    },

                    get totalUnits() {
                        return this.cartItems().reduce((sum, entry) => sum + entry.qty, 0);
                    },

                    get subtotal() {
                        return this.cartItems().reduce((sum, entry) => sum + (Number(entry.product.price) * entry.qty), 0);
                    },

                    get deliveryCharge() {
                        return this.deliveryZone === 'inside_dhaka' ? this.insideFee : this.outsideFee;
                    },

                    get totalAmount() {
                        return this.subtotal + this.deliveryCharge;
                    },

                    formatMoney(amount) {
                        const abs = Math.abs(Number(amount || 0));
                        const hasDecimals = Math.abs(abs - Math.round(abs)) >= 0.005;
                        const formatted = abs.toLocaleString('en-US', {
                            minimumFractionDigits: hasDecimals ? 2 : 0,
                            maximumFractionDigits: hasDecimals ? 2 : 0,
                        });
                        return this.currencySymbol + ' ' + formatted;
                    },

                    async refreshCaptcha() {
                        if (this.refreshingCaptcha) return;
                        this.refreshingCaptcha = true;
                        try {
                            const res = await fetch(this.captchaRefreshUrl, {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-TOKEN': this.csrfToken,
                                    'Accept': 'application/json',
                                },
                            });
                            if (res.ok) {
                                const data = await res.json();
                                if (data.question) {
                                    this.captchaQuestion = data.question;
                                }
                            }
                        } finally {
                            this.refreshingCaptcha = false;
                        }
                    },
                };
            }
        </script>
    </body>
</html>
