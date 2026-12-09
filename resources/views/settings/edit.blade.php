<x-app-layout>
    <x-page-header :title="__('Settings')" :subtitle="__('Shop details printed on invoices and slips.')" />

    <div class="mt-6 max-w-lg">
        <form method="POST" action="{{ route('settings.update') }}" class="space-y-4">
            @csrf
            @method('PUT')

            <div>
                <x-label for="shop_name" :value="__('Shop name')" />
                <x-input id="shop_name" name="shop_name" type="text" :value="old('shop_name', $tenant->shop_name)" :error="$errors->has('shop_name')" required />
                <x-field-error :messages="$errors->get('shop_name')" />
            </div>

            <div>
                <x-label for="owner_phone" :value="__('Phone number')" />
                <x-input id="owner_phone" name="owner_phone" type="tel" :value="old('owner_phone', $tenant->owner_phone)" :error="$errors->has('owner_phone')" placeholder="01712345678" />
                <p class="mt-1 text-xs text-muted">{{ __('Format: 01XXXXXXXXX') }}</p>
                <x-field-error :messages="$errors->get('owner_phone')" />
            </div>

            <div>
                <x-label for="address" :value="__('Shop address')" />
                <x-textarea id="address" name="address" rows="3" :error="$errors->has('address')">{{ old('address', $tenant->address) }}</x-textarea>
                <x-field-error :messages="$errors->get('address')" />
            </div>

            <div class="pt-2">
                <x-button type="submit" :full-mobile="true">{{ __('Save settings') }}</x-button>
            </div>
        </form>
    </div>
</x-app-layout>
