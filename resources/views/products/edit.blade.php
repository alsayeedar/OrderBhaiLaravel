@php
    $initialTab = request()->query('tab', 'details');
    if (! in_array($initialTab, ['details', 'delete'], true)) {
        $initialTab = 'details';
    }
@endphp

<x-app-layout :title="__('Edit :name', ['name' => $product->name])">
    <x-page-header :title="__('Edit product')">
        <x-slot:actions>
            <x-button variant="secondary" :href="route('products.index')">{{ __('Back to products') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mt-6" x-data="{ tab: @js($initialTab) }">
        <div class="flex flex-wrap items-center gap-6 border-b border-line" role="tablist" aria-label="{{ __('Product actions') }}">
            <button
                type="button"
                role="tab"
                :aria-selected="(tab === 'details').toString()"
                @click="tab = 'details'"
                class="pb-3 -mb-px text-sm transition-colors duration-120 min-h-[44px] sm:min-h-0"
                :class="tab === 'details' ? 'border-b-2 border-ink font-semibold text-ink' : 'text-muted hover:text-ink'"
            >
                {{ __('Product details') }}
            </button>
            <button
                type="button"
                role="tab"
                :aria-selected="(tab === 'delete').toString()"
                @click="tab = 'delete'"
                class="pb-3 -mb-px text-sm transition-colors duration-120 min-h-[44px] sm:min-h-0"
                :class="tab === 'delete' ? 'border-b-2 border-ink font-semibold text-ink' : 'text-muted hover:text-ink'"
            >
                {{ __('Delete product') }}
            </button>
        </div>

        <div x-show="tab === 'details'" class="mt-6 max-w-xl border border-line rounded-md p-6">
            <form method="POST" action="{{ route('products.update', $product) }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <x-label for="name" :value="__('Product name')" />
                    <x-input id="name" name="name" type="text" :value="old('name', $product->name)" :error="$errors->has('name')" required />
                    <x-field-error :messages="$errors->get('name')" />
                </div>

                <div>
                    <x-label for="sku" :value="__('SKU')" />
                    <x-input id="sku" name="sku" type="text" :value="old('sku', $product->sku)" :error="$errors->has('sku')" required />
                    <x-field-error :messages="$errors->get('sku')" />
                </div>

                @include('products.partials.photo-field', ['product' => $product])

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <x-label for="price" :value="__('Selling price (BDT)')" />
                        <x-input id="price" name="price" type="number" step="0.01" min="0" :value="old('price', $product->price)" :error="$errors->has('price')" required />
                        <x-field-error :messages="$errors->get('price')" />
                    </div>

                    <div>
                        <x-label for="stock_qty" :value="__('Stock quantity')" />
                        <x-input id="stock_qty" name="stock_qty" type="number" min="0" :value="old('stock_qty', $product->stock_qty)" :error="$errors->has('stock_qty')" required />
                        <x-field-error :messages="$errors->get('stock_qty')" />
                    </div>
                </div>

                <div>
                    <x-label for="low_stock_threshold" :value="__('Low stock threshold')" />
                    <x-input id="low_stock_threshold" name="low_stock_threshold" type="number" min="0" :value="old('low_stock_threshold', $product->low_stock_threshold)" :error="$errors->has('low_stock_threshold')" required />
                    <x-field-error :messages="$errors->get('low_stock_threshold')" />
                </div>

                <div>
                    <label for="is_active" class="inline-flex items-center gap-2 cursor-pointer min-h-[44px] sm:min-h-0">
                        <input id="is_active" name="is_active" type="checkbox" value="1" class="ob-checkbox" @checked(old('is_active', $product->is_active))>
                        <span class="text-sm text-ink">{{ __('Active and available for orders') }}</span>
                    </label>
                </div>

                <div class="pt-2">
                    <x-button type="submit" :full-mobile="true">{{ __('Save changes') }}</x-button>
                </div>
            </form>
        </div>

        <section x-show="tab === 'delete'" x-cloak class="mt-6 max-w-xl border border-ink rounded-md p-6 space-y-4">
            <h2 class="text-lg font-semibold text-ink">{{ __('Delete product') }}</h2>
            <p class="text-sm text-muted">{{ __('Existing orders keep their product snapshot, while new orders can no longer select this product.') }}</p>

            <x-button type="button" variant="destructive" @click="$dispatch('open-modal', 'delete-product')">
                {{ __('Delete product') }}
            </x-button>

            <x-modal
                name="delete-product"
                :title="__('Delete :name?', ['name' => $product->name])"
                :description="__('This removes the product from your active catalog.')"
            >
                <form method="POST" action="{{ route('products.destroy', $product) }}">
                    @csrf
                    @method('DELETE')
                    <div class="mt-4 flex items-center justify-end gap-3">
                        <x-button type="button" variant="secondary" @click="$dispatch('close')">{{ __('Cancel') }}</x-button>
                        <x-button type="submit" variant="destructive">{{ __('Delete product') }}</x-button>
                    </div>
                </form>
            </x-modal>
        </section>
    </div>
</x-app-layout>
