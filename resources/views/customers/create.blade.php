<x-app-layout :title="__('New customer')">
    <x-page-header :title="__('New customer')">
        <x-slot:actions>
            <x-button variant="secondary" :href="route('customers.index')">{{ __('Back to customers') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mt-6 max-w-xl app-card">
        <form method="POST" action="{{ route('customers.store') }}" class="space-y-4">
            @csrf

            <div>
                <x-label for="name" :value="__('Customer name')" />
                <x-input id="name" name="name" type="text" :value="old('name')" :error="$errors->has('name')" required autofocus />
                <x-field-error :messages="$errors->get('name')" />
            </div>

            <div>
                <x-label for="phone" :value="__('Phone number')" />
                <x-input id="phone" name="phone" type="tel" :value="old('phone')" :error="$errors->has('phone')" placeholder="01712345678" required />
                <p class="mt-1 text-xs text-muted">{{ __('Format: 01XXXXXXXXX') }}</p>
                <x-field-error :messages="$errors->get('phone')" />
            </div>

            <div>
                <x-label for="address" :value="__('Delivery address')" />
                <x-textarea id="address" name="address" rows="3" :error="$errors->has('address')" required>{{ old('address') }}</x-textarea>
                <x-field-error :messages="$errors->get('address')" />
            </div>

            <div class="pt-2">
                <x-button type="submit" :full-mobile="true">{{ __('Save customer') }}</x-button>
            </div>
        </form>
    </div>
</x-app-layout>
