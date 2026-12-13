<x-app-layout :title="__('Products')">
    <x-page-header
        :title="__('Products')"
        :subtitle="$productLimit !== null
            ? __(':used of :limit products used on :plan plan.', ['used' => $productCount, 'limit' => $productLimit, 'plan' => $plan?->name ?? 'Free'])
            : __(':used products · Unlimited on :plan plan.', ['used' => $productCount, 'plan' => $plan?->name ?? 'Pro'])"
    >
        @if (($canGenerateStorefrontLink && $shareableProducts->isNotEmpty()) || auth()->user()->can('create', \App\Models\Product::class))
            <x-slot:actions>
                @if ($canGenerateStorefrontLink && $shareableProducts->isNotEmpty())
                    <x-button
                        type="button"
                        variant="secondary"
                        x-data
                        data-tour="products-order-link"
                        @click="$dispatch('open-modal', 'order-link-builder')"
                        :full-mobile="true"
                    >
                        {{ __('Create order link') }}
                    </x-button>
                @endif
                @can('create', \App\Models\Product::class)
                    @if ($canAddProduct)
                        <x-button :href="route('products.create')" :full-mobile="true">{{ __('New product') }}</x-button>
                    @else
                        <x-button type="button" :disabled="true" :full-mobile="true">{{ __('Product limit reached') }}</x-button>
                    @endif
                @endcan
            </x-slot:actions>
        @endif
    </x-page-header>

    <div class="mt-6 space-y-6">
        @if (! $canAddProduct && auth()->user()->can('create', \App\Models\Product::class))
            <x-notice variant="critical" :title="__('Product limit reached.')">
                {{ __('You have reached :limit products on your :plan plan. Delete an unused product or upgrade to add more.', [
                    'limit' => $productLimit,
                    'plan' => $plan?->name ?? 'Free',
                ]) }}
                @if (auth()->user()?->isOwner())
                    <a href="{{ Route::has('billing.index') ? route('billing.index') : route('settings.edit') }}" class="underline underline-offset-[3px] text-danger ml-1 font-medium">
                        {{ __('Upgrade your plan') }}
                    </a>
                @endif
            </x-notice>
        @endif

        <form data-tour="products-search" method="GET" action="{{ route('products.index') }}" class="flex flex-col sm:flex-row gap-3 max-w-md">
            <label for="product-search" class="sr-only">{{ __('Search products') }}</label>
            <x-input id="product-search" name="search" type="search" :value="$search" placeholder="{{ __('Search by name or SKU') }}" />
            <div class="flex gap-2">
                <x-button type="submit" variant="secondary">{{ __('Search') }}</x-button>
                @if ($search !== '')
                    <x-button variant="tertiary" :href="route('products.index')">{{ __('Clear') }}</x-button>
                @endif
            </div>
        </form>

        @if ($products->isEmpty())
            <x-empty-state :message="$search !== '' ? __('No products match your search.') : __('No products yet. Add your first product.')">
                @if ($search === '' && auth()->user()->can('create', \App\Models\Product::class))
                    <x-slot:actions>
                        <x-button :href="route('products.create')">{{ __('New product') }}</x-button>
                    </x-slot:actions>
                @endif
            </x-empty-state>
        @else
            <div data-tour="products-list" class="space-y-6">
            <!-- Desktop table -->
            <div class="hidden sm:block">
                <x-table :headers="[
                    __('Product'),
                    __('SKU'),
                    ['label' => __('Price'), 'align' => 'right'],
                    ['label' => __('Stock'), 'align' => 'right'],
                    __('Status'),
                    __('Actions'),
                ]">
                    @foreach ($products as $product)
                        <tr class="h-[52px] hover:bg-surface">
                            <td class="py-3 px-2 font-medium text-ink">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-md border border-line bg-surface overflow-hidden flex items-center justify-center shrink-0">
                                        @if ($product->photoUrl())
                                            <img src="{{ $product->photoUrl() }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                                        @else
                                            <span class="text-xs font-medium text-muted">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($product->name, 0, 2)) }}</span>
                                        @endif
                                    </div>
                                    <div class="min-w-0">
                                        <span class="font-medium text-ink">{{ $product->name }}</span>
                                        @if ($product->stock_qty <= 0)
                                            <x-badge status="danger" :label="__('Out of stock')" class="ml-2" />
                                        @elseif ($product->isLowStock())
                                            <x-badge status="risk" :label="__('Low stock')" class="ml-2" />
                                        @endif
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 px-2 text-muted">{{ $product->sku }}</td>
                            <td class="py-3 px-2 text-right"><x-money :amount="$product->price" /></td>
                            <td class="py-3 px-2 text-right tabular-nums">{{ $product->stock_qty }}</td>
                            <td class="py-3 px-2">
                                <span class="text-sm {{ $product->is_active ? 'text-ink font-medium' : 'text-muted' }}">
                                    {{ $product->is_active ? __('Active') : __('Inactive') }}
                                </span>
                            </td>
                            <td class="py-3 px-2">
                                <div class="flex flex-wrap items-center gap-3">
                                    @if ($canGenerateStorefrontLink && $product->is_active && $product->stock_qty > 0)
                                        @php
                                            $quickUrl = $storefrontBaseUrl . '?items=' . $product->id . ':1';
                                        @endphp
                                        <button
                                            type="button"
                                            data-copy-url="{{ $quickUrl }}"
                                            x-data="{ copied: false }"
                                            @click="navigator.clipboard?.writeText($el.dataset.copyUrl); copied = true; setTimeout(() => copied = false, 2000)"
                                            class="btn-tertiary"
                                        >
                                            <span x-show="!copied">{{ __('Copy link') }}</span>
                                            <span x-show="copied" x-cloak>{{ __('Copied') }}</span>
                                        </button>
                                    @endif

                                    @can('update', $product)
                                        <a href="{{ route('products.edit', $product) }}" class="btn-tertiary">{{ __('Edit') }}</a>
                                        <form method="POST" action="{{ route('products.toggle', $product) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn-tertiary">
                                                {{ $product->is_active ? __('Deactivate') : __('Activate') }}
                                            </button>
                                        </form>
                                    @elseif (! ($canGenerateStorefrontLink && $product->is_active && $product->stock_qty > 0))
                                        <span class="text-xs text-muted">{{ __('View only') }}</span>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </x-table>
            </div>

            <!-- Mobile stacked blocks -->
            <div class="sm:hidden divide-y divide-line border-t border-b border-line">
                @foreach ($products as $product)
                    <div class="py-4 space-y-2">
                        <div class="flex items-start justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-10 h-10 rounded-md border border-line bg-surface overflow-hidden flex items-center justify-center shrink-0">
                                    @if ($product->photoUrl())
                                        <img src="{{ $product->photoUrl() }}" alt="{{ $product->name }}" class="w-full h-full object-cover">
                                    @else
                                        <span class="text-xs font-medium text-muted">{{ \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($product->name, 0, 2)) }}</span>
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <p class="font-medium text-ink truncate">{{ $product->name }}</p>
                                    <p class="text-xs text-muted">{{ $product->sku }}</p>
                                </div>
                            </div>
                            <x-money :amount="$product->price" class="font-medium shrink-0" />
                        </div>
                        <div class="flex items-center justify-between text-sm">
                            <span class="tabular-nums">
                                {{ __('Stock: :qty', ['qty' => $product->stock_qty]) }}
                                @if ($product->stock_qty <= 0)
                                    <x-badge status="danger" :label="__('Out of stock')" class="ml-1" />
                                @elseif ($product->isLowStock())
                                    <x-badge status="risk" :label="__('Low stock')" class="ml-1" />
                                @endif
                            </span>
                            <span class="text-muted">{{ $product->is_active ? __('Active') : __('Inactive') }}</span>
                        </div>
                        @if (auth()->user()->can('update', $product) || ($canGenerateStorefrontLink && $product->is_active && $product->stock_qty > 0))
                            <div class="flex flex-wrap items-center gap-4 pt-1">
                                @if ($canGenerateStorefrontLink && $product->is_active && $product->stock_qty > 0)
                                    @php
                                        $quickUrl = $storefrontBaseUrl . '?items=' . $product->id . ':1';
                                    @endphp
                                    <button
                                        type="button"
                                        data-copy-url="{{ $quickUrl }}"
                                        x-data="{ copied: false }"
                                        @click="navigator.clipboard?.writeText($el.dataset.copyUrl); copied = true; setTimeout(() => copied = false, 2000)"
                                        class="btn-tertiary"
                                    >
                                        <span x-show="!copied">{{ __('Copy link') }}</span>
                                        <span x-show="copied" x-cloak>{{ __('Copied') }}</span>
                                    </button>
                                @endif
                                @can('update', $product)
                                    <a href="{{ route('products.edit', $product) }}" class="btn-tertiary">{{ __('Edit') }}</a>
                                    <form method="POST" action="{{ route('products.toggle', $product) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="btn-tertiary">
                                            {{ $product->is_active ? __('Deactivate') : __('Activate') }}
                                        </button>
                                    </form>
                                @endcan
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>

            <div>
                {{ $products->links() }}
            </div>
            </div>
        @endif
    </div>

    <x-product-tour
        :storage-key="'orderbhai_tour_products_' . (auth()->id() ?? 0)"
        :steps="[
            ['target' => 'products-search', 'title' => __('tour.products.search_title'), 'body' => __('tour.products.search_body')],
            ['target' => 'products-list', 'title' => __('tour.products.list_title'), 'body' => __('tour.products.list_body')],
            ['target' => 'products-order-link', 'title' => __('tour.products.link_title'), 'body' => __('tour.products.link_body')],
        ]"
    />

    @if ($canGenerateStorefrontLink && $shareableProducts->isNotEmpty())
        <x-modal
            name="order-link-builder"
            :title="__('Create direct order link')"
            :description="__('Select products and quantities. Customers opening this link on mobile jump straight to checkout with items pre-filled.')"
        >
            <div
                x-data="productOrderLinkBuilder({
                    products: @js($shareableProducts),
                    baseUrl: @js($storefrontBaseUrl),
                    currencySymbol: @js(config('orderbhai.currency_symbol', '৳')),
                })"
                class="mt-4 space-y-4"
            >
                <div>
                    <label for="link-builder-search" class="sr-only">{{ __('Search products') }}</label>
                    <input
                        id="link-builder-search"
                        type="search"
                        x-model="query"
                        placeholder="{{ __('Search by product name or SKU...') }}"
                        class="field-control"
                    >
                </div>

                <div class="max-h-60 overflow-y-auto divide-y divide-line border border-line rounded-md">
                    <template x-for="item in filtered()" :key="item.id">
                        <div class="p-3 flex items-center justify-between gap-3">
                            <label class="flex items-center gap-3 min-w-0 flex-1 cursor-pointer">
                                <input
                                    type="checkbox"
                                    class="ob-checkbox shrink-0"
                                    :checked="qty(item.id) > 0"
                                    @change="toggle(item)"
                                >
                                <span class="w-9 h-9 rounded-md border border-line bg-surface overflow-hidden flex items-center justify-center shrink-0">
                                    <img x-show="item.photo_url" :src="item.photo_url" :alt="item.name" class="w-full h-full object-cover">
                                    <span x-show="!item.photo_url" class="text-[11px] font-medium text-muted" x-text="(item.name || '').slice(0, 2).toUpperCase()"></span>
                                </span>
                                <span class="min-w-0">
                                    <span class="block text-sm font-medium text-ink truncate" x-text="item.name"></span>
                                    <span class="block text-xs text-muted tabular-nums" x-text="formatMoney(item.price) + ' · {{ __('Stock') }}: ' + item.stock_qty"></span>
                                </span>
                            </label>

                            <div x-show="qty(item.id) > 0" class="flex items-center border border-ink rounded-md h-8 px-1 shrink-0">
                                <button type="button" @click="dec(item.id)" class="w-6 h-6 flex items-center justify-center text-sm font-semibold hover:bg-surface rounded cursor-pointer">&minus;</button>
                                <span class="w-7 text-center text-xs font-semibold tabular-nums" x-text="qty(item.id)"></span>
                                <button type="button" @click="inc(item)" :disabled="qty(item.id) >= item.stock_qty" class="w-6 h-6 flex items-center justify-center text-sm font-semibold hover:bg-surface rounded cursor-pointer disabled:text-disabled">+</button>
                            </div>
                        </div>
                    </template>

                    <p x-show="filtered().length === 0" class="p-4 text-sm text-muted text-center">
                        {{ __('No matching in-stock products found.') }}
                    </p>
                </div>

                <div class="border border-line rounded-md bg-surface p-3 space-y-2">
                    <div class="flex items-center justify-between text-xs text-muted">
                        <span>{{ __('Generated link') }}</span>
                        <span x-show="selectedCount() > 0" class="tabular-nums font-medium text-ink" x-text="selectedCount() + ' {{ __('selected') }}'"></span>
                    </div>
                    <code class="block w-full text-xs text-ink bg-paper border border-line rounded-md px-3 py-2 break-all" x-text="generatedUrl()"></code>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                    <button type="button" @click="resetSelection()" x-show="selectedCount() > 0" class="btn-tertiary">
                        {{ __('Clear selection') }}
                    </button>
                    <div class="flex items-center gap-2 ml-auto">
                        <a
                            :href="generatedUrl()"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="btn-secondary min-h-[38px] px-3 text-sm"
                        >
                            {{ __('Open') }}
                        </a>
                        <x-button
                            type="button"
                            @click="copyLink()"
                            class="min-h-[38px] px-4 text-sm"
                            x-bind:disabled="selectedCount() === 0"
                        >
                            <span x-show="!copied">{{ __('Copy link') }}</span>
                            <span x-show="copied" x-cloak>{{ __('Copied') }}</span>
                        </x-button>
                    </div>
                </div>
            </div>
        </x-modal>

        <script>
            function productOrderLinkBuilder(config) {
                return {
                    products: config.products || [],
                    baseUrl: config.baseUrl || '',
                    currencySymbol: config.currencySymbol || '৳',
                    query: '',
                    selected: {},
                    copied: false,

                    filtered() {
                        const needle = String(this.query || '').trim().toLowerCase();
                        if (!needle) return this.products;
                        return this.products.filter((p) =>
                            String(p.name || '').toLowerCase().includes(needle)
                            || String(p.sku || '').toLowerCase().includes(needle)
                        );
                    },

                    qty(id) {
                        return Number(this.selected[String(id)] || 0);
                    },

                    toggle(item) {
                        const id = String(item.id);
                        if (this.qty(id) > 0) {
                            delete this.selected[id];
                        } else {
                            this.selected[id] = 1;
                        }
                    },

                    inc(item) {
                        const id = String(item.id);
                        const current = this.qty(id);
                        if (current < Number(item.stock_qty)) {
                            this.selected[id] = current + 1;
                        }
                    },

                    dec(id) {
                        const key = String(id);
                        const current = this.qty(key);
                        if (current <= 1) {
                            delete this.selected[key];
                        } else {
                            this.selected[key] = current - 1;
                        }
                    },

                    selectedCount() {
                        return Object.keys(this.selected).length;
                    },

                    resetSelection() {
                        this.selected = {};
                        this.copied = false;
                    },

                    generatedUrl() {
                        const pairs = Object.entries(this.selected)
                            .filter(([, q]) => Number(q) > 0)
                            .map(([id, q]) => `${id}:${q}`);
                        return pairs.length > 0 ? `${this.baseUrl}?items=${pairs.join(',')}` : this.baseUrl;
                    },

                    copyLink() {
                        if (this.selectedCount() === 0) return;
                        navigator.clipboard?.writeText(this.generatedUrl());
                        this.copied = true;
                        setTimeout(() => { this.copied = false; }, 2000);
                    },

                    formatMoney(amount) {
                        return this.currencySymbol + ' ' + Math.round(Number(amount || 0)).toLocaleString('en-US');
                    },
                };
            }
        </script>
    @endif
</x-app-layout>
