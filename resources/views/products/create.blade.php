<x-app-layout :title="__('New product')">
    <x-page-header :title="__('New product')">
        <x-slot:actions>
            <x-button variant="secondary" :href="route('products.index')">{{ __('Back to products') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mt-6 max-w-xl space-y-6">
        @if (! $canAddProduct || $errors->has('plan_limit'))
            <x-notice variant="critical" :title="__('Product limit reached.')">
                {{ $errors->first('plan_limit') ?: __('You have used :used of :limit products on your :plan plan.', [
                    'used' => $productCount,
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

        <form method="POST" action="{{ route('products.store') }}" enctype="multipart/form-data" class="app-card space-y-4">
            @csrf

            <div>
                <x-label for="name" :value="__('Product name')" />
                <x-input id="name" name="name" type="text" :value="old('name')" :error="$errors->has('name')" required autofocus />
                <x-field-error :messages="$errors->get('name')" />
            </div>

            <div>
                <x-label for="sku" :value="__('SKU')" />
                <x-input id="sku" name="sku" type="text" :value="old('sku')" :error="$errors->has('sku')" required />
                <x-field-error :messages="$errors->get('sku')" />
            </div>

            @include('products.partials.photo-field')

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-label for="price" :value="__('Selling price (BDT)')" />
                    <x-input id="price" name="price" type="number" step="0.01" min="0" :value="old('price')" :error="$errors->has('price')" required />
                    <x-field-error :messages="$errors->get('price')" />
                </div>

                <div>
                    <x-label for="stock_qty" :value="__('Stock quantity')" />
                    <x-input id="stock_qty" name="stock_qty" type="number" min="0" :value="old('stock_qty', 0)" :error="$errors->has('stock_qty')" required />
                    <x-field-error :messages="$errors->get('stock_qty')" />
                </div>
            </div>

            <div>
                <x-label for="low_stock_threshold" :value="__('Low stock threshold')" />
                <x-input id="low_stock_threshold" name="low_stock_threshold" type="number" min="0" :value="old('low_stock_threshold', 5)" :error="$errors->has('low_stock_threshold')" required />
                <x-field-error :messages="$errors->get('low_stock_threshold')" />
            </div>

            <div>
                <label for="is_active" class="inline-flex items-center gap-2 cursor-pointer min-h-[44px] sm:min-h-0">
                    <input id="is_active" name="is_active" type="checkbox" value="1" class="ob-checkbox" @checked(old('is_active', true))>
                    <span class="text-sm text-ink">{{ __('Active and available for orders') }}</span>
                </label>
            </div>

            <div class="pt-2">
                <x-button type="submit" :disabled="! $canAddProduct" :full-mobile="true">{{ __('Save product') }}</x-button>
            </div>
        </form>
    </div>
</x-app-layout>
