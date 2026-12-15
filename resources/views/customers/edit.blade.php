<x-app-layout :title="__('Edit :name', ['name' => $customer->name])">
    <x-page-header :title="__('Edit customer')">
        <x-slot:actions>
            <x-button variant="secondary" :href="route('customers.index')">{{ __('Back to customers') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mt-6 max-w-xl space-y-6">
        @if ($customer->isHighRisk())
            <x-notice variant="important" :title="__('This customer has returned :count orders.', ['count' => $customer->returned_count])">
                {{ __('Confirm payment before shipping.') }}
            </x-notice>
        @endif

        <form method="POST" action="{{ route('customers.update', $customer) }}" class="app-card space-y-4">
            @csrf
            @method('PUT')

            <div>
                <x-label for="name" :value="__('Customer name')" />
                <x-input id="name" name="name" type="text" :value="old('name', $customer->name)" :error="$errors->has('name')" required />
                <x-field-error :messages="$errors->get('name')" />
            </div>

            <div>
                <x-label for="phone" :value="__('Phone number')" />
                <x-input id="phone" name="phone" type="tel" :value="old('phone', $customer->phone)" :error="$errors->has('phone')" required />
                <x-field-error :messages="$errors->get('phone')" />
            </div>

            <div>
                <x-label for="address" :value="__('Delivery address')" />
                <x-textarea id="address" name="address" rows="3" :error="$errors->has('address')" required>{{ old('address', $customer->address) }}</x-textarea>
                <x-field-error :messages="$errors->get('address')" />
            </div>

            <div class="pt-2">
                <x-button type="submit" :full-mobile="true">{{ __('Save changes') }}</x-button>
            </div>
        </form>
    </div>
</x-app-layout>
