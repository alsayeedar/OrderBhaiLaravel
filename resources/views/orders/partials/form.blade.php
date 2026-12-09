@php
    $isEdit = isset($order);

    $productMap = $products->mapWithKeys(fn ($product) => [
        $product->id => [
            'id' => $product->id,
            'name' => $product->name,
            'price' => (float) $product->price,
            'stock_qty' => (int) $product->stock_qty,
        ],
    ]);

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

    $initialCustomerPhone = old('customer_phone', $isEdit ? $order->customer->phone : '');
    $initialCustomerName = old('customer_name', $isEdit ? $order->customer->name : '');
    $initialCustomerAddress = old('customer_address', $isEdit ? $order->customer->address : '');
    $initialDelivery = (float) old('delivery_charge', $isEdit ? $order->delivery_charge : 0);
    $initialDiscount = (float) old('discount', $isEdit ? $order->discount : 0);
    $initialAdvance = (float) old('advance_paid', $isEdit ? $order->advance_paid : 0);
    $initialReturnedCount = $isEdit && $order->customer->isHighRisk() ? (int) $order->customer->returned_count : 0;
@endphp

<div
    x-data="orderForm({
        products: @js($productMap),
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

        <section class="space-y-4">
            <h2 class="text-xl font-semibold text-ink border-b border-line pb-2">{{ __('Customer') }}</h2>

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
                    <p class="font-semibold">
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

        <section class="space-y-4">
            <div class="flex items-center justify-between border-b border-line pb-2">
                <h2 class="text-xl font-semibold text-ink">{{ __('Items') }}</h2>
            </div>

            <x-field-error :messages="$errors->get('items')" />

            <div class="space-y-3">
                <template x-for="(item, index) in items" :key="index">
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-start pb-3 border-b border-line">
                        <div class="sm:col-span-6">
                            <label :for="'item-product-' + index" class="block text-xs font-medium text-muted mb-1">{{ __('Product') }}</label>
                            <select
                                :id="'item-product-' + index"
                                :name="'items[' + index + '][product_id]'"
                                x-model="item.product_id"
                                class="field-control"
                                required
                            >
                                <option value="">{{ __('Select a product') }}</option>
                                @foreach ($products as $product)
                                    <option value="{{ $product->id }}">
                                        {{ $product->name }} ({{ config('orderbhai.currency_symbol', '৳') }} {{ number_format((float) $product->price, 0) }} · {{ __('Stock') }}: {{ $product->stock_qty }})
                                    </option>
                                @endforeach
                            </select>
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

        <section class="space-y-4">
            <h2 class="text-xl font-semibold text-ink border-b border-line pb-2">{{ __('Charges and notes') }}</h2>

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
        <div class="border border-line p-6 space-y-4 lg:sticky lg:top-8">
            <h2 class="text-xl font-semibold text-ink border-b border-line pb-2">{{ __('Summary') }}</h2>

            <dl class="space-y-3 text-sm">
                <div class="flex items-center justify-between">
                    <dt class="text-muted">{{ __('Subtotal') }}</dt>
                    <dd class="font-medium tabular-nums" x-text="formatMoney(subtotal)"></dd>
                </div>
                <div class="flex items-center justify-between">
                    <dt class="text-muted">{{ __('Delivery charge') }}</dt>
                    <dd class="font-medium tabular-nums" x-text="formatMoney(safeNumber(deliveryCharge))"></dd>
                </div>
                <div class="flex items-center justify-between">
                    <dt class="text-muted">{{ __('Discount') }}</dt>
                    <dd class="font-medium tabular-nums" x-text="formatMoney(safeNumber(discount))"></dd>
                </div>
                <div class="flex items-center justify-between pt-3 border-t border-line text-base font-semibold">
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

            <div class="pt-3 border-t border-ink flex items-center justify-between">
                <span class="text-sm font-medium text-ink">{{ __('To collect (COD)') }}</span>
                <span class="text-2xl font-semibold text-ink tabular-nums" x-text="formatMoney(codAmount)"></span>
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
            items: config.items || [{ product_id: '', quantity: 1 }],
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
            lastLookedUpPhone: '',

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
