<x-app-layout :title="__('Settings')">
    <x-page-header :title="__('Settings')" :subtitle="__('Shop details and courier configuration.')" />

    <div class="mt-6 max-w-lg space-y-10">
        <section>
            <h2 class="text-xl font-semibold text-ink border-b border-line pb-2 mb-4">{{ __('Shop profile') }}</h2>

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
        </section>

        <section>
            <h2 class="text-xl font-semibold text-ink border-b border-line pb-2 mb-4">{{ __('Couriers') }}</h2>

            <form method="POST" action="{{ route('settings.couriers.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <x-label for="default_courier" :value="__('Default courier')" />
                    <x-select id="default_courier" name="default_courier" :error="$errors->has('default_courier')">
                        <option value="mock" @selected(old('default_courier', $defaultCourier) === 'mock')>
                            {{ __('Mock Courier (Demo)') }}
                        </option>
                        <option value="steadfast" @selected(old('default_courier', $defaultCourier) === 'steadfast')>
                            {{ __('Steadfast (Credentials only)') }}
                        </option>
                    </x-select>
                    <p class="mt-1 text-xs text-muted">{{ __('Use Mock Courier for local testing and demos.') }}</p>
                    <x-field-error :messages="$errors->get('default_courier')" />
                </div>

                <div class="pt-2 border-t border-line space-y-4">
                    <p class="text-sm font-medium text-ink">{{ __('Steadfast API credentials') }}</p>
                    <p class="text-xs text-muted">{{ __('Keys are encrypted at rest and never shown in full. Leave blank to keep existing keys.') }}</p>

                    <div>
                        <x-label for="steadfast_api_key" :value="__('API key')" />
                        <x-input
                            id="steadfast_api_key"
                            name="steadfast_api_key"
                            type="password"
                            value=""
                            autocomplete="off"
                            :placeholder="$maskedApiKey ? __('Saved: :mask', ['mask' => $maskedApiKey]) : __('Enter Steadfast API key')"
                            :error="$errors->has('steadfast_api_key')"
                        />
                        <x-field-error :messages="$errors->get('steadfast_api_key')" />
                    </div>

                    <div>
                        <x-label for="steadfast_secret_key" :value="__('Secret key')" />
                        <x-input
                            id="steadfast_secret_key"
                            name="steadfast_secret_key"
                            type="password"
                            value=""
                            autocomplete="off"
                            :placeholder="$maskedSecretKey ? __('Saved: :mask', ['mask' => $maskedSecretKey]) : __('Enter Steadfast secret key')"
                            :error="$errors->has('steadfast_secret_key')"
                        />
                        <x-field-error :messages="$errors->get('steadfast_secret_key')" />
                    </div>
                </div>

                <div class="pt-2">
                    <x-button type="submit" :full-mobile="true">{{ __('Save courier settings') }}</x-button>
                </div>
            </form>
        </section>

        <section>
            <h2 class="text-xl font-semibold text-ink border-b border-line pb-2 mb-4">{{ __('Language') }}</h2>

            <form method="POST" action="{{ route('locale.update') }}" class="flex flex-col sm:flex-row sm:items-end gap-3">
                @csrf
                <div class="flex-1">
                    <x-label for="locale" :value="__('Interface language')" />
                    <x-select id="locale" name="locale">
                        <option value="en" @selected(app()->getLocale() === 'en')>{{ __('English') }}</option>
                        <option value="bn" @selected(app()->getLocale() === 'bn')>{{ __('Bangla') }}</option>
                    </x-select>
                </div>
                <x-button type="submit" variant="secondary" :full-mobile="true">{{ __('Save language') }}</x-button>
            </form>
        </section>
    </div>
</x-app-layout>
