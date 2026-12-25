@php
    $isEdit = isset($order);

    $productMap = $products->mapWithKeys(fn ($product) => [
        $product->id => [
            'id' => (string) $product->id,
            'name' => $product->name,
            'sku' => $product->sku ?? '',
            'photo_url' => $product->photoUrl(),
            'price' => (float) $product->price,
            'stock_qty' => (int) $product->stock_qty,
        ],
    ]);

    $productList = $products->map(fn ($product) => [
        'id' => (string) $product->id,
        'name' => $product->name,
        'sku' => $product->sku ?? '',
        'photo_url' => $product->photoUrl(),
        'price' => (float) $product->price,
        'stock_qty' => (int) $product->stock_qty,
    ])->values();

    $initialItems = old('items');
    if (! is_array($initialItems) || $initialItems === []) {
        if ($isEdit) {
            $initialItems = $order->items->map(fn ($item) => [
                'product_id' => (string) $item->product_id,
                'quantity' => (int) $item->quantity,
            ])->values()->all();
        } else {
            $initialItems = [['product_id' => '', 'quantity' => 1]];
        }
    }

    $initialCustomerPhone = old('customer_phone', $isEdit ? $order->recipient_phone : '');
    $initialCustomerName = old('customer_name', $isEdit ? $order->recipient_name : '');
    $initialCustomerAddress = old('customer_address', $isEdit ? $order->recipient_address : '');
    $initialDelivery = (float) old('delivery_charge', $isEdit ? $order->delivery_charge : 0);
    $initialDiscount = (float) old('discount', $isEdit ? $order->discount : 0);
    $initialAdvance = (float) old('advance_paid', $isEdit ? $order->advance_paid : 0);
    $initialReturnedCount = $isEdit && $order->customer->isHighRisk() ? (int) $order->customer->returned_count : 0;
@endphp

<div
    x-data="orderForm({
        products: @js($productMap),
        productList: @js($productList),
        items: @js($initialItems),
        phone: @js($initialCustomerPhone),
        customerName: @js($initialCustomerName),
        customerAddress: @js($initialCustomerAddress),
        deliveryCharge: @js($initialDelivery),
        discount: @js($initialDiscount),
        advancePaid: @js($initialAdvance),
        returnedCount: @js($initialReturnedCount),
        riskThreshold: @js((int) config('orderbhai.risk_threshold', 2)),
        lookupUrl: @js(route('customers.lookup')),
        currencySymbol: @js(config('orderbhai.currency_symbol', '৳')),
    })"
    class="grid grid-cols-1 lg:grid-cols-12 gap-8"
>
    <!-- Left column: Customer, Items, Charges -->
    <div class="lg:col-span-7 space-y-8">
        @error('plan_limit')
            <x-notice variant="critical" :title="__('Monthly order limit reached.')">
                {{ $message }}
            </x-notice>
        @enderror

        @error('status')
            <x-notice variant="important" :title="__('Order cannot be updated.')">
                {{ $message }}
            </x-notice>
        @enderror

        <section data-tour="order-form-customer" class="app-card space-y-4">
            <h2 class="text-lg font-medium text-wizard"><span class="wz-hl">{{ __('Customer') }}</span></h2>

            <div>
                <x-label for="customer_phone" :value="__('Phone number')" />
                <x-input
                    id="customer_phone"
                    name="customer_phone"
                    type="tel"
                    x-model="phone"
                    @blur="lookupCustomer()"
                    @input.debounce.450ms="lookupCustomer()"
                    :error="$errors->has('customer_phone')"
                    placeholder="01712345678"
                    required
                />
                <p class="mt-1 text-xs text-muted">{{ __('Enter 11-digit BD mobile to autofill returning customers.') }}</p>
                <x-field-error :messages="$errors->get('customer_phone')" />
            </div>

            <div x-show="returnedCount >= riskThreshold" x-cloak>
                <x-notice variant="important">
                    <p class="font-semibold text-danger">
                        <span x-text="'This customer has returned ' + returnedCount + ' orders.'"></span>
                    </p>
                    <p class="mt-1">{{ __('Confirm payment before shipping.') }}</p>
                </x-notice>
            </div>

            <div>
                <x-label for="customer_name" :value="__('Customer name')" />
                <x-input
                    id="customer_name"
                    name="customer_name"
                    type="text"
                    x-model="customerName"
                    :error="$errors->has('customer_name')"
                    required
                />
                <x-field-error :messages="$errors->get('customer_name')" />
            </div>

            <div>
                <x-label for="customer_address" :value="__('Delivery address')" />
                <x-textarea
                    id="customer_address"
                    name="customer_address"
                    rows="3"
                    x-model="customerAddress"
                    :error="$errors->has('customer_address')"
                    required
                >{{ $initialCustomerAddress }}</x-textarea>
                <x-field-error :messages="$errors->get('customer_address')" />
            </div>
        </section>

        <section data-tour="order-form-items" class="app-card space-y-4">
            <div class="flex items-center justify-between">
                <h2 class="text-lg font-medium text-wizard"><span class="wz-hl">{{ __('Items') }}</span></h2>
            </div>

            <x-field-error :messages="$errors->get('items')" />
            @foreach ($errors->get('items.*.product_id') as $itemErrors)
                <x-field-error :messages="$itemErrors" />
            @endforeach

            <div class="space-y-3">
                <template x-for="(item, index) in items" :key="index">
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-start pb-3 border-b border-line">
                        <div
                            class="sm:col-span-6 relative"
                            x-data="{ open: false, search: '', highlighted: 0 }"
                            @click.outside="open = false"
                            @keydown.escape.window="if (open) open = false"
                        >
                            <label :for="'item-product-' + index" class="block text-xs font-medium text-muted mb-1">{{ __('Product') }}</label>
                            <input
                                type="hidden"
                                :name="'items[' + index + '][product_id]'"
                                :value="item.product_id"
                            >

                            <button
                                type="button"
                                :id="'item-product-' + index"
                                @click="
                                    open = !open;
                                    if (open) {
                                        search = '';
                                        highlighted = 0;
                                        $nextTick(() => $refs.searchInput?.focus());
                                    }
                                "
                                :aria-expanded="open.toString()"
                                aria-haspopup="listbox"
                                class="field-control flex items-center justify-between gap-2 text-left cursor-pointer"
                            >
                                <span
                                    class="truncate"
                                    :class="item.product_id ? 'text-ink' : 'text-muted'"
                                    x-text="productLabel(item.product_id) || '{{ __('Select a product') }}'"
                                ></span>
                                <span class="shrink-0 text-xs text-muted" x-text="open ? '▴' : '▾'"></span>
                            </button>

                            <p x-show="submitAttempted && !item.product_id" x-cloak class="mt-1 text-xs font-medium text-danger">
                                {{ __('Please select a product.') }}
                            </p>

                            <div
                                x-show="open"
                                x-cloak
                                class="absolute left-0 right-0 mt-1 z-20 bg-paper border border-ink rounded-md overflow-hidden"
                            >
                                <div class="p-2 border-b border-line bg-surface">
                                    <input
                                        type="text"
                                        x-ref="searchInput"
                                        x-model="search"
                                        @input="highlighted = 0"
                                        @keydown.arrow-down.prevent="highlighted = Math.min(highlighted + 1, Math.max(0, filteredProducts(search).length - 1))"
                                        @keydown.arrow-up.prevent="highlighted = Math.max(0, highlighted - 1)"
                                        @keydown.enter.prevent="
                                            const matches = filteredProducts(search);
                                            if (matches[highlighted]) {
                                                item.product_id = matches[highlighted].id;
                                                open = false;
                                                search = '';
                                            }
                                        "
                                        placeholder="{{ __('Search by product name or SKU...') }}"
                                        class="field-control h-9 text-sm bg-paper"
                                        :aria-label="'{{ __('Search products for item') }} ' + (index + 1)"
                                    >
                                </div>

                                <ul class="max-h-60 overflow-y-auto divide-y divide-line" role="listbox">
                                    <template x-for="(product, pIndex) in filteredProducts(search)" :key="product.id">
                                        <li>
                                            <button
                                                type="button"
                                                role="option"
                                                :aria-selected="String(item.product_id) === String(product.id)"
                                                @mouseenter="highlighted = pIndex"
                                                @click="
                                                    item.product_id = product.id;
                                                    open = false;
                                                    search = '';
                                                "
                                                class="w-full px-3 py-2 text-left flex items-center justify-between gap-3 text-sm transition-colors duration-120 cursor-pointer"
                                                :class="String(item.product_id) === String(product.id)
                                                    ? 'bg-ink text-paper font-medium'
                                                    : (highlighted === pIndex ? 'bg-surface text-ink' : 'bg-paper text-ink hover:bg-surface')"
                                            >
                                                <span class="flex items-center gap-2.5 min-w-0">
                                                    <span class="w-8 h-8 rounded border border-line bg-surface overflow-hidden flex items-center justify-center shrink-0">
                                                        <img x-show="product.photo_url" :src="product.photo_url" :alt="product.name" class="w-full h-full object-cover">
                                                        <span x-show="!product.photo_url" class="text-[10px] font-medium text-muted" x-text="(product.name || '').slice(0, 2).toUpperCase()"></span>
                                                    </span>
                                                    <span class="min-w-0 truncate">
                                                        <span class="block truncate" x-text="product.name"></span>
                                                        <span
                                                            x-show="product.sku"
                                                            class="block text-xs truncate"
                                                            :class="String(item.product_id) === String(product.id) ? 'text-paper' : 'text-muted'"
                                                            x-text="'SKU: ' + product.sku"
                                                        ></span>
                                                    </span>
                                                </span>
                                                <span
                                                    class="shrink-0 text-xs tabular-nums"
                                                    :class="String(item.product_id) === String(product.id) ? 'text-paper' : 'text-muted'"
                                                    x-text="formatMoney(product.price) + ' · {{ __('Stock') }}: ' + product.stock_qty"
                                                ></span>
                                            </button>
                                        </li>
                                    </template>

                                    <li x-show="filteredProducts(search).length === 0" class="px-3 py-3 text-sm text-muted">
                                        {{ __('No matching products found.') }}
                                    </li>
                                </ul>
                            </div>
                        </div>

                        <div class="sm:col-span-2">
                            <label :for="'item-qty-' + index" class="block text-xs font-medium text-muted mb-1">{{ __('Qty') }}</label>
                            <input
                                :id="'item-qty-' + index"
                                :name="'items[' + index + '][quantity]'"
                                type="number"
                                min="1"
                                x-model.number="item.quantity"
                                class="field-control tabular-nums"
                                required
                            >
                        </div>

                        <div class="sm:col-span-3 sm:text-right">
                            <span class="block text-xs font-medium text-muted mb-1">{{ __('Line total') }}</span>
                            <p class="h-10 flex items-center sm:justify-end text-sm font-medium text-ink tabular-nums" x-text="formatMoney(lineTotal(item))"></p>
                        </div>

                        <div class="sm:col-span-1 flex sm:justify-end sm:pt-6">
                            <button
                                type="button"
                                @click="removeItem(index)"
                                :disabled="items.length === 1"
                                class="btn-tertiary min-h-[40px] px-2"
                                :aria-label="'Remove item ' + (index + 1)"
                            >
                                &times;
                            </button>
                        </div>
                    </div>
                </template>
            </div>

            <div>
                <x-button type="button" variant="secondary" @click="addItem()">
                    + {{ __('Add item') }}
                </x-button>
            </div>
        </section>

        <section class="app-card space-y-4">
            <h2 class="text-lg font-medium text-wizard"><span class="wz-hl">{{ __('Charges and notes') }}</span></h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-label for="delivery_charge" :value="__('Delivery charge (BDT)')" />
                    <x-input
                        id="delivery_charge"
                        name="delivery_charge"
                        type="number"
                        step="0.01"
                        min="0"
                        x-model.number="deliveryCharge"
                        :error="$errors->has('delivery_charge')"
                    />
                    <x-field-error :messages="$errors->get('delivery_charge')" />
                </div>

                <div>
                    <x-label for="discount" :value="__('Discount (BDT)')" />
                    <x-input
                        id="discount"
                        name="discount"
                        type="number"
                        step="0.01"
                        min="0"
                        x-model.number="discount"
                        :error="$errors->has('discount')"
                    />
                    <x-field-error :messages="$errors->get('discount')" />
                </div>
            </div>

            <div>
                <x-label for="notes" :value="__('Order notes (optional)')" />
                <x-textarea id="notes" name="notes" rows="2" :error="$errors->has('notes')">{{ old('notes', $isEdit ? $order->notes : '') }}</x-textarea>
                <x-field-error :messages="$errors->get('notes')" />
            </div>
        </section>
    </div>

    <!-- Right column: Summary -->
    <div class="lg:col-span-5">
        <div data-tour="order-form-summary" class="app-card space-y-4 lg:sticky lg:top-24">
            <h2 class="text-lg font-medium text-wizard border-b border-wizard/15 pb-3"><span class="wz-hl">{{ __('Summary') }}</span></h2>

            <dl class="space-y-3 text-sm">
                <div class="flex items-center justify-between">
                    <dt class="text-wizard/65">{{ __('Subtotal') }}</dt>
                    <dd class="font-medium tabular-nums" x-text="formatMoney(subtotal)"></dd>
                </div>
                <div class="flex items-center justify-between">
                    <dt class="text-wizard/65">{{ __('Delivery charge') }}</dt>
                    <dd class="font-medium tabular-nums" x-text="formatMoney(safeNumber(deliveryCharge))"></dd>
                </div>
                <div class="flex items-center justify-between">
                    <dt class="text-wizard/65">{{ __('Discount') }}</dt>
                    <dd class="font-medium tabular-nums" x-text="formatMoney(safeNumber(discount))"></dd>
                </div>
                <div class="flex items-center justify-between pt-3 border-t border-wizard/15 text-base font-semibold">
                    <dt>{{ __('Total') }}</dt>
                    <dd class="tabular-nums" x-text="formatMoney(totalAmount)"></dd>
                </div>
            </dl>

            <div class="pt-2">
                <x-label for="advance_paid" :value="__('Advance paid (BDT)')" />
                <x-input
                    id="advance_paid"
                    name="advance_paid"
                    type="number"
                    step="0.01"
                    min="0"
                    x-model.number="advancePaid"
                    :error="$errors->has('advance_paid')"
                />
                <x-field-error :messages="$errors->get('advance_paid')" />
            </div>

            <div class="pt-3 border-t-[1.5px] border-wizard flex items-center justify-between">
                <span class="text-sm font-medium text-wizard"><span class="wz-hl">{{ __('To collect (COD)') }}</span></span>
                <span class="text-2xl font-medium text-wizard tabular-nums" x-text="formatMoney(codAmount)"></span>
            </div>

            <div class="pt-2">
                <x-button
                    type="submit"
                    class="w-full"
                    :disabled="isset($canCreateOrder) && ! $canCreateOrder"
                >
                    {{ $isEdit ? __('Save changes') : __('Save order') }}
                </x-button>
            </div>
        </div>
    </div>
</div>

<script>
    function orderForm(config) {
        return {
            products: config.products || {},
            productList: config.productList || [],
            items: config.items || [{ product_id: '', quantity: 1 }],
            submitAttempted: false,
            phone: config.phone || '',
            customerName: config.customerName || '',
            customerAddress: config.customerAddress || '',
            deliveryCharge: Number(config.deliveryCharge || 0),
            discount: Number(config.discount || 0),
            advancePaid: Number(config.advancePaid || 0),
            returnedCount: Number(config.returnedCount || 0),
            riskThreshold: Number(config.riskThreshold || 2),
            lookupUrl: config.lookupUrl,
            currencySymbol: config.currencySymbol || '৳',
            lastLookedUpPhone: config.phone || '',

            init() {
                const form = this.$el.closest('form');
                if (form) {
                    form.addEventListener('submit', (event) => {
                        this.submitAttempted = true;
                        const invalidIndex = this.items.findIndex((item) => !String(item.product_id || '').trim());
                        if (invalidIndex !== -1) {
                            event.preventDefault();
                            const trigger = document.getElementById('item-product-' + invalidIndex);
                            trigger?.focus();
                        }
                    });
                }
            },

            filteredProducts(query) {
                const needle = String(query || '').trim().toLowerCase();
                if (!needle) {
                    return this.productList;
                }
                return this.productList.filter((product) => {
                    const nameMatch = String(product.name || '').toLowerCase().includes(needle);
                    const skuMatch = String(product.sku || '').toLowerCase().includes(needle);
                    return nameMatch || skuMatch;
                });
            },

            productLabel(productId) {
                const p = this.products[String(productId)];
                if (!p) {
                    return '';
                }
                return `${p.name} (${this.formatMoney(p.price)} · {{ __('Stock') }}: ${p.stock_qty})`;
            },

            safeNumber(val) {
                const n = Number(val);
                return Number.isFinite(n) && n > 0 ? n : 0;
            },

            productPrice(productId) {
                const p = this.products[String(productId)];
                return p ? Number(p.price) : 0;
            },

            lineTotal(item) {
                const qty = Math.max(0, Number(item.quantity || 0));
                return this.productPrice(item.product_id) * qty;
            },

            get subtotal() {
                return this.items.reduce((sum, item) => sum + this.lineTotal(item), 0);
            },

            get totalAmount() {
                return Math.max(0, this.subtotal + this.safeNumber(this.deliveryCharge) - this.safeNumber(this.discount));
            },

            get codAmount() {
                return Math.max(0, this.totalAmount - this.safeNumber(this.advancePaid));
            },

            formatMoney(amount) {
                const abs = Math.abs(Number(amount || 0));
                const hasDecimals = Math.abs(abs - Math.round(abs)) >= 0.005;
                const formatted = abs.toLocaleString('en-US', {
                    minimumFractionDigits: hasDecimals ? 2 : 0,
                    maximumFractionDigits: hasDecimals ? 2 : 0,
                });
                return (amount < 0 ? '-' : '') + this.currencySymbol + ' ' + formatted;
            },

            addItem() {
                this.items.push({ product_id: '', quantity: 1 });
            },

            removeItem(index) {
                if (this.items.length > 1) {
                    this.items.splice(index, 1);
                }
            },

            async lookupCustomer() {
                const cleaned = (this.phone || '').replace(/[\s\-()]+/g, '').replace(/^(?:\+88|88)/, '');
                if (!/^01[3-9][0-9]{8}$/.test(cleaned)) {
                    this.returnedCount = 0;
                    return;
                }
                if (cleaned === this.lastLookedUpPhone) {
                    return;
                }
                this.lastLookedUpPhone = cleaned;

                try {
                    const response = await fetch(`${this.lookupUrl}?phone=${encodeURIComponent(cleaned)}`, {
                        headers: { 'Accept': 'application/json' },
                    });
                    if (!response.ok) return;
                    const data = await response.json();
                    if (data.found && data.customer) {
                        this.customerName = data.customer.name;
                        this.customerAddress = data.customer.address;
                        this.returnedCount = Number(data.customer.returned_count || 0);
                    } else {
                        this.returnedCount = 0;
                    }
                } catch (_) {
                    // Ignore transient network errors during live lookup
                }
            },
        };
    }
</script>

<x-product-tour
    :storage-key="'orderbhai_tour_order_form_' . (auth()->id() ?? 0)"
    :steps="[
        ['target' => 'order-form-customer', 'title' => __('tour.order_form.customer_title'), 'body' => __('tour.order_form.customer_body')],
        ['target' => 'order-form-items', 'title' => __('tour.order_form.items_title'), 'body' => __('tour.order_form.items_body')],
        ['target' => 'order-form-summary', 'title' => __('tour.order_form.summary_title'), 'body' => __('tour.order_form.summary_body')],
    ]"
/>
