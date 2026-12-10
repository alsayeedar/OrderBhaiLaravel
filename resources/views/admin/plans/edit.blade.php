<x-app-layout :title="__('Edit :name', ['name' => $plan->name])">
    <x-page-header :title="__('Edit plan: :name', ['name' => $plan->name])" :subtitle="__(':count active shop(s) currently on this plan', ['count' => $activeShopsCount])">
        <x-slot:actions>
            <x-button variant="secondary" :href="route('admin.plans.index')">{{ __('Back to plans') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mt-6 max-w-xl border border-line rounded-md p-6">
        <form method="POST" action="{{ route('admin.plans.update', $plan) }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <x-label for="plan-name" :value="__('Plan name')" />
                <x-input id="plan-name" name="name" type="text" :value="old('name', $plan->name)" :error="$errors->has('name')" required />
                <x-field-error :messages="$errors->get('name')" />
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <x-label for="plan-price" :value="__('Monthly price (BDT)')" />
                    <x-input id="plan-price" name="price_bdt" type="number" step="0.01" min="0" :value="old('price_bdt', $plan->price_bdt)" :error="$errors->has('price_bdt')" required />
                    <x-field-error :messages="$errors->get('price_bdt')" />
                </div>
                <div>
                    <x-label for="plan-users" :value="__('User limit')" />
                    <x-input id="plan-users" name="user_limit" type="number" min="1" :value="old('user_limit', $plan->user_limit)" :error="$errors->has('user_limit')" required />
                    <x-field-error :messages="$errors->get('user_limit')" />
                </div>
                <div>
                    <x-label for="plan-orders" :value="__('Order limit')" />
                    <x-input id="plan-orders" name="order_limit" type="number" min="1" :value="old('order_limit', $plan->order_limit)" :error="$errors->has('order_limit')" placeholder="{{ __('Blank = unlimited') }}" />
                    <x-field-error :messages="$errors->get('order_limit')" />
                </div>
                <div>
                    <x-label for="plan-products" :value="__('Product limit')" />
                    <x-input id="plan-products" name="product_limit" type="number" min="1" :value="old('product_limit', $plan->product_limit)" :error="$errors->has('product_limit')" placeholder="{{ __('Blank = unlimited') }}" />
                    <x-field-error :messages="$errors->get('product_limit')" />
                </div>
            </div>

            <div class="space-y-2 pt-2">
                <label for="plan-courier" class="flex items-center gap-2 cursor-pointer">
                    <input id="plan-courier" name="feature_courier" type="checkbox" value="1" class="ob-checkbox" @checked(old('feature_courier', $plan->hasFeature('courier')))>
                    <span class="text-sm text-ink">{{ __('Include courier dispatch') }}</span>
                </label>
                <label for="plan-reports" class="flex items-center gap-2 cursor-pointer">
                    <input id="plan-reports" name="feature_reports" type="checkbox" value="1" class="ob-checkbox" @checked(old('feature_reports', $plan->hasFeature('reports')))>
                    <span class="text-sm text-ink">{{ __('Include dashboard chart & top products') }}</span>
                </label>
                <label for="plan-storefront" class="flex items-center gap-2 cursor-pointer">
                    <input id="plan-storefront" name="feature_storefront" type="checkbox" value="1" class="ob-checkbox" @checked(old('feature_storefront', $plan->hasFeature('storefront')))>
                    <span class="text-sm text-ink">{{ __('Include public storefront & COD checkout') }}</span>
                </label>
                @if ($plan->slug !== 'free')
                    <label for="plan-active" class="flex items-center gap-2 cursor-pointer">
                        <input id="plan-active" name="is_active" type="checkbox" value="1" class="ob-checkbox" @checked(old('is_active', $plan->is_active))>
                        <span class="text-sm text-ink">{{ __('Active on signup and billing pages') }}</span>
                    </label>
                @endif
            </div>

            <div class="pt-2">
                <x-button type="submit" :full-mobile="true">{{ __('Save plan') }}</x-button>
            </div>
        </form>
    </div>
</x-app-layout>
