<x-app-layout :title="__('Products')">
    <x-page-header :title="__('Products')">
        @can('create', \App\Models\Product::class)
            <x-slot:actions>
                <x-button :href="route('products.create')" :full-mobile="true">{{ __('New product') }}</x-button>
            </x-slot:actions>
        @endcan
    </x-page-header>

    <div class="mt-6 space-y-6">
        <form method="GET" action="{{ route('products.index') }}" class="flex flex-col sm:flex-row gap-3 max-w-md">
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
                                {{ $product->name }}
                                @if ($product->isLowStock())
                                    <span class="ml-2 text-xs font-semibold text-ink">{{ __('Low stock') }}</span>
                                @endif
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
                                @can('update', $product)
                                    <div class="flex items-center gap-3">
                                        <a href="{{ route('products.edit', $product) }}" class="btn-tertiary">{{ __('Edit') }}</a>
                                        <form method="POST" action="{{ route('products.toggle', $product) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn-tertiary">
                                                {{ $product->is_active ? __('Deactivate') : __('Activate') }}
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-xs text-muted">{{ __('View only') }}</span>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                </x-table>
            </div>

            <!-- Mobile stacked blocks -->
            <div class="sm:hidden divide-y divide-line border-t border-b border-line">
                @foreach ($products as $product)
                    <div class="py-4 space-y-2">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <p class="font-medium text-ink">{{ $product->name }}</p>
                                <p class="text-xs text-muted">{{ $product->sku }}</p>
                            </div>
                            <x-money :amount="$product->price" class="font-medium" />
                        </div>
                        <div class="flex items-center justify-between text-sm">
                            <span class="tabular-nums">
                                {{ __('Stock: :qty', ['qty' => $product->stock_qty]) }}
                                @if ($product->isLowStock())
                                    <strong class="ml-1 font-semibold text-ink">{{ __('Low stock') }}</strong>
                                @endif
                            </span>
                            <span class="text-muted">{{ $product->is_active ? __('Active') : __('Inactive') }}</span>
                        </div>
                        @can('update', $product)
                            <div class="flex items-center gap-4 pt-1">
                                <a href="{{ route('products.edit', $product) }}" class="btn-tertiary">{{ __('Edit') }}</a>
                                <form method="POST" action="{{ route('products.toggle', $product) }}">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit" class="btn-tertiary">
                                        {{ $product->is_active ? __('Deactivate') : __('Activate') }}
                                    </button>
                                </form>
                            </div>
                        @endcan
                    </div>
                @endforeach
            </div>

            <div>
                {{ $products->links() }}
            </div>
        @endif
    </div>
</x-app-layout>
