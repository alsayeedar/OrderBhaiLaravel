@php
    $initialTab = session('active_tab', request()->query('tab', 'profile'));
    if ($errors->has('slug')) {
        $initialTab = 'slug';
    } elseif ($errors->hasAny(['default_courier', 'steadfast_api_key', 'steadfast_secret_key', 'pathao.*', 'redx.*'])) {
        $initialTab = 'couriers';
    } elseif ($errors->hasAny(['storefront_enabled', 'storefront_tagline', 'storefront_delivery_inside_dhaka', 'storefront_delivery_outside_dhaka'])) {
        $initialTab = 'storefront';
    } elseif ($errors->has('locale')) {
        $initialTab = 'language';
    }
    if (! in_array($initialTab, ['profile', 'slug', 'storefront', 'couriers', 'language'], true)) {
        $initialTab = 'profile';
    }
    $storefrontUrl = route('storefront.show', $tenant);
@endphp

<x-app-layout :title="__('Settings')">
    <x-page-header :title="__('Settings')" :subtitle="__('Shop profile, public storefront, courier credentials, and interface language.')" />

    <div class="mt-6" x-data="{ tab: @js($initialTab), copied: false }">
        <div data-tour="settings-tabs" class="flex flex-wrap items-center gap-6 border-b border-line" role="tablist" aria-label="{{ __('Settings sections') }}">
            <button
                type="button"
                role="tab"
                :aria-selected="(tab === 'profile').toString()"
                @click="tab = 'profile'"
                class="pb-3 -mb-px text-sm transition-colors duration-120 min-h-[44px] sm:min-h-0"
                :class="tab === 'profile' ? 'border-b-2 border-ink font-semibold text-ink' : 'text-muted hover:text-ink'"
            >
                {{ __('Shop profile') }}
            </button>
            <button
                type="button"
                role="tab"
                :aria-selected="(tab === 'slug').toString()"
                @click="tab = 'slug'"
                class="pb-3 -mb-px text-sm transition-colors duration-120 min-h-[44px] sm:min-h-0"
                :class="tab === 'slug' ? 'border-b-2 border-ink font-semibold text-ink' : 'text-muted hover:text-ink'"
            >
                {{ __('Store URL slug') }}
            </button>
            <button
                type="button"
                role="tab"
                :aria-selected="(tab === 'storefront').toString()"
                @click="tab = 'storefront'"
                class="pb-3 -mb-px text-sm transition-colors duration-120 min-h-[44px] sm:min-h-0"
                :class="tab === 'storefront' ? 'border-b-2 border-ink font-semibold text-ink' : 'text-muted hover:text-ink'"
            >
                {{ __('Storefront') }}
            </button>
            <button
                type="button"
                role="tab"
                :aria-selected="(tab === 'couriers').toString()"
                @click="tab = 'couriers'"
                class="pb-3 -mb-px text-sm transition-colors duration-120 min-h-[44px] sm:min-h-0"
                :class="tab === 'couriers' ? 'border-b-2 border-ink font-semibold text-ink' : 'text-muted hover:text-ink'"
            >
                {{ __('Couriers') }}
            </button>
            <button
                type="button"
                role="tab"
                :aria-selected="(tab === 'language').toString()"
                @click="tab = 'language'"
                class="pb-3 -mb-px text-sm transition-colors duration-120 min-h-[44px] sm:min-h-0"
                :class="tab === 'language' ? 'border-b-2 border-ink font-semibold text-ink' : 'text-muted hover:text-ink'"
            >
                {{ __('Language') }}
            </button>
        </div>

        <!-- Shop profile tab -->
        <section data-tour="settings-panel" x-show="tab === 'profile'" class="mt-6 max-w-xl border border-line rounded-md p-6">
            <h2 class="text-lg font-semibold text-ink mb-4">{{ __('Shop profile') }}</h2>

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

        <!-- Store URL slug tab -->
        <section
            x-show="tab === 'slug'"
            x-cloak
            x-data="{
                slug: @js(old('slug', $tenant->slug)),
                currentSlug: @js($tenant->slug),
                canChange: @js($canChangeSlug),
                checking: false,
                statusMessage: '',
                available: null,
                checkUrl: @js(route('settings.slug.check')),
                async checkAvailability() {
                    const value = String(this.slug || '').trim().toLowerCase();
                    this.slug = value;
                    if (!value || value === this.currentSlug) {
                        this.available = null;
                        this.statusMessage = '';
                        return;
                    }
                    this.checking = true;
                    try {
                        const res = await fetch(`${this.checkUrl}?slug=${encodeURIComponent(value)}`, {
                            headers: { 'Accept': 'application/json' },
                        });
                        if (res.ok) {
                            const data = await res.json();
                            this.available = Boolean(data.available);
                            this.statusMessage = data.message || '';
                        }
                    } finally {
                        this.checking = false;
                    }
                }
            }"
            class="mt-6 max-w-xl border border-line rounded-md p-6 space-y-4"
        >
                <div>
                    <h2 class="text-lg font-semibold text-ink">{{ __('Store URL slug') }}</h2>
                    <p class="text-xs text-muted mt-0.5">{{ __('Customize your public /shop/ link. Can be changed once a month.') }}</p>
                </div>

                @if (! $canChangeSlug && $nextSlugChangeDate)
                    <x-notice variant="default" :title="__('Monthly change limit reached')">
                        {{ __('Last changed on :last. Next change available on :next.', [
                            'last' => $tenant->slug_changed_at->timezone('Asia/Dhaka')->format('d M Y'),
                            'next' => $nextSlugChangeDate,
                        ]) }}
                    </x-notice>
                @endif

                <form method="POST" action="{{ route('settings.slug.update') }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <x-label for="store_slug" :value="__('Store slug')" />
                        <div class="flex items-stretch">
                            <span class="inline-flex items-center px-3 border border-r-0 border-line-strong rounded-l-md bg-surface text-xs text-muted select-none">
                                /shop/
                            </span>
                            <input
                                id="store_slug"
                                name="slug"
                                type="text"
                                x-model="slug"
                                @input.debounce.350ms="checkAvailability()"
                                :disabled="!canChange"
                                minlength="3"
                                maxlength="60"
                                class="field-control rounded-l-none flex-1 {{ $errors->has('slug') ? 'field-control-error' : '' }} disabled:bg-surface disabled:text-disabled disabled:cursor-not-allowed"
                                required
                            >
                        </div>

                        <p x-show="checking" x-cloak class="mt-1.5 text-xs text-muted">{{ __('Checking availability...') }}</p>
                        <p
                            x-show="!checking && statusMessage !== ''"
                            x-cloak
                            class="mt-1.5 text-xs font-medium"
                            :class="available ? 'text-ink' : 'text-danger'"
                            x-text="available ? ('Available: /shop/' + slug) : statusMessage"
                        ></p>
                        <x-field-error :messages="$errors->get('slug')" />
                    </div>

                    <p class="text-xs text-muted">
                        {{ __('Old /shop/:slug links stop working immediately after you switch.', ['slug' => $tenant->slug]) }}
                    </p>

                    <div class="flex flex-wrap items-center gap-3 pt-1">
                        @if ($canChangeSlug)
                            <x-button type="button" variant="secondary" @click="checkAvailability()">
                                {{ __('Check availability') }}
                            </x-button>
                            <x-button
                                type="submit"
                                :full-mobile="true"
                                x-bind:disabled="slug.trim() === '' || slug.trim() === currentSlug || available === false"
                            >
                                {{ __('Update store link') }}
                            </x-button>
                        @else
                            <x-button type="submit" :disabled="true" :full-mobile="true">
                                {{ __('Update store link') }}
                            </x-button>
                        @endif
                    </div>
                </form>
            </section>

        <!-- Storefront tab -->
        <section x-show="tab === 'storefront'" x-cloak class="mt-6 max-w-xl border border-line rounded-md p-6 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-lg font-semibold text-ink">{{ __('Public storefront') }}</h2>
                    <p class="text-xs text-muted">{{ __('Let customers browse active products with photos and place direct COD orders.') }}</p>
                </div>
                <x-badge
                    :status="$canUseStorefront && $tenant->storefront_enabled ? 'delivered' : 'cancelled'"
                    :label="$canUseStorefront && $tenant->storefront_enabled ? __('Live') : __('Off')"
                />
            </div>

            @if (! $canUseStorefront)
                <x-notice variant="default" :title="__('Available on Basic and Pro plans')">
                    {{ __('Upgrade your plan to unlock your public storefront link and receive customer orders directly.') }}
                    <a href="{{ route('billing.index') }}" class="underline underline-offset-[3px] font-medium ml-1 text-ink">
                        {{ __('View plans') }}
                    </a>
                </x-notice>
            @else
                <div class="border border-line bg-surface p-3 rounded-md space-y-2">
                    <div class="flex items-center justify-between gap-2">
                        <p class="text-xs font-medium text-muted">{{ __('Your public shop link') }}</p>
                        <button type="button" @click="tab = 'slug'" class="text-xs underline underline-offset-[3px] text-ink hover:font-medium cursor-pointer">
                            {{ __('Customize link') }}
                        </button>
                    </div>
                    <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                        <code class="flex-1 text-xs text-ink bg-paper border border-line rounded-md px-3 py-2 truncate">{{ $storefrontUrl }}</code>
                        <div class="flex items-center gap-2 shrink-0">
                            <x-button
                                type="button"
                                variant="secondary"
                                class="min-h-[36px] px-3 text-xs"
                                :data-copy-url="$storefrontUrl"
                                @click="navigator.clipboard?.writeText($el.dataset.copyUrl); copied = true; setTimeout(() => copied = false, 2000)"
                            >
                                <span x-show="!copied">{{ __('Copy link') }}</span>
                                <span x-show="copied" x-cloak>{{ __('Copied') }}</span>
                            </x-button>
                            @if ($tenant->storefront_enabled)
                                <x-button
                                    :href="$storefrontUrl"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    variant="secondary"
                                    class="min-h-[36px] px-3 text-xs"
                                >
                                    {{ __('Open shop') }}
                                </x-button>
                            @endif
                        </div>
                    </div>
                </div>

                <form method="POST" action="{{ route('settings.storefront.update') }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="storefront_enabled" class="inline-flex items-center gap-2 cursor-pointer min-h-[44px] sm:min-h-0">
                            <input
                                id="storefront_enabled"
                                name="storefront_enabled"
                                type="checkbox"
                                value="1"
                                class="ob-checkbox"
                                @checked(old('storefront_enabled', $tenant->storefront_enabled))
                            >
                            <span class="text-sm font-medium text-ink">{{ __('Enable public storefront for customers') }}</span>
                        </label>
                    </div>

                    <div>
                        <x-label for="storefront_tagline" :value="__('Storefront bio / tagline (optional)')" />
                        <x-input
                            id="storefront_tagline"
                            name="storefront_tagline"
                            type="text"
                            maxlength="160"
                            :value="old('storefront_tagline', $tenant->storefront_tagline)"
                            placeholder="{{ __('Authentic handcrafted boutique items delivered across Bangladesh.') }}"
                            :error="$errors->has('storefront_tagline')"
                        />
                        <x-field-error :messages="$errors->get('storefront_tagline')" />
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <x-label for="storefront_delivery_inside_dhaka" :value="__('Inside Dhaka delivery (BDT)')" />
                            <x-input
                                id="storefront_delivery_inside_dhaka"
                                name="storefront_delivery_inside_dhaka"
                                type="number"
                                step="0.01"
                                min="0"
                                :value="old('storefront_delivery_inside_dhaka', (float) $tenant->storefront_delivery_inside_dhaka)"
                                :error="$errors->has('storefront_delivery_inside_dhaka')"
                                required
                            />
                            <x-field-error :messages="$errors->get('storefront_delivery_inside_dhaka')" />
                        </div>

                        <div>
                            <x-label for="storefront_delivery_outside_dhaka" :value="__('Outside Dhaka delivery (BDT)')" />
                            <x-input
                                id="storefront_delivery_outside_dhaka"
                                name="storefront_delivery_outside_dhaka"
                                type="number"
                                step="0.01"
                                min="0"
                                :value="old('storefront_delivery_outside_dhaka', (float) $tenant->storefront_delivery_outside_dhaka)"
                                :error="$errors->has('storefront_delivery_outside_dhaka')"
                                required
                            />
                            <x-field-error :messages="$errors->get('storefront_delivery_outside_dhaka')" />
                        </div>
                    </div>

                    <div class="pt-2">
                        <x-button type="submit" :full-mobile="true">{{ __('Save storefront settings') }}</x-button>
                    </div>
                </form>
            @endif
        </section>

        <!-- Couriers tab -->
        <section x-show="tab === 'couriers'" x-cloak class="mt-6 max-w-xl border border-line rounded-md p-6">
            <h2 class="text-lg font-semibold text-ink mb-4">{{ __('Couriers') }}</h2>

            <form method="POST" action="{{ route('settings.couriers.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <x-label for="default_courier" :value="__('Default courier')" />
                    <x-select id="default_courier" name="default_courier" :error="$errors->has('default_courier')">
                        <option value="mock" @selected(old('default_courier', $defaultCourier) === 'mock')>
                            {{ __('Mock Courier (Demo)') }}
                        </option>
                        @foreach (['pathao' => 'Pathao', 'redx' => 'RedX'] as $code => $label)
                            <option value="{{ $code }}" @selected(old('default_courier', $defaultCourier) === $code) @disabled(! config("orderbhai.{$code}_enabled"))>
                                {{ $label }} {{ config("orderbhai.{$code}_enabled") ? '(Live)' : '(Disabled)' }}
                            </option>
                        @endforeach
                        <option value="steadfast" @selected(old('default_courier', $defaultCourier) === 'steadfast')>
                            {{ config('orderbhai.steadfast_enabled') ? __('Steadfast (Live)') : __('Steadfast (Credentials only)') }}
                        </option>
                    </x-select>
                    <p class="mt-1 text-xs text-muted">{{ __('Use Mock Courier for local testing and demos.') }}</p>
                    <x-field-error :messages="$errors->get('default_courier')" />
                </div>

                <div class="pt-4 border-t border-line space-y-4">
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
                    @foreach (['pathao' => ['client_id' => __('Client ID'), 'client_secret' => __('Client secret'), 'username' => __('Merchant email'), 'password' => __('Merchant password'), 'store_id' => __('Store ID')], 'redx' => ['token' => __('Access token (without Bearer)'), 'store_id' => __('Pickup store ID (optional)')]] as $code => $fields)
                        <fieldset class="border-t border-line py-4 space-y-4">
                            <legend class="font-medium">{{ $code === 'pathao' ? 'Pathao' : 'RedX' }}</legend>
                            <p class="text-xs text-muted">{{ __('Leave fields blank to keep saved values. Selecting this courier enables real bookings.') }}</p>
                            @foreach ($fields as $field => $label)
                                <div>
                                    <x-label for="{{ $code }}-{{ $field }}" :value="$label" />
                                    <x-input id="{{ $code }}-{{ $field }}" name="{{ $code }}[{{ $field }}]" type="password" autocomplete="new-password"
                                        :placeholder="in_array($field, $savedCourierFields[$code] ?? [], true) ? __('Saved') : ''" />
                                    <x-field-error :messages="$errors->get($code.'.'.$field)" />
                                </div>
                            @endforeach
                        </fieldset>
                    @endforeach
                    <x-button type="submit" :full-mobile="true">{{ __('Save courier settings') }}</x-button>
                </div>
            </form>
        </section>

        <section x-show="tab === 'couriers'" x-cloak class="mt-4 max-w-xl border border-line rounded-md p-6 space-y-3">
            <h3 class="text-sm font-medium text-ink">{{ __('Test saved credentials') }}</h3>
            <div class="flex gap-3 flex-wrap">
                @foreach (['steadfast' => 'Steadfast', 'pathao' => 'Pathao', 'redx' => 'RedX'] as $key => $label)
                    <form method="POST" action="{{ route('settings.couriers.test', $key) }}">
                        @csrf
                        <x-button variant="secondary" type="submit">{{ __('Test :provider', ['provider' => $label]) }}</x-button>
                    </form>
                @endforeach
            </div>
        </section>

        <!-- Language tab -->
        <section x-show="tab === 'language'" x-cloak class="mt-6 max-w-xl border border-line rounded-md p-6">
            <h2 class="text-lg font-semibold text-ink mb-4">{{ __('Language') }}</h2>

            <form method="POST" action="{{ route('locale.update') }}" class="flex flex-col sm:flex-row sm:items-end gap-3">
                @csrf
                <div class="flex-1">
                    <x-label for="locale" :value="__('Interface language')" />
                    <x-select id="locale" name="locale">
                        <option value="en" @selected(app()->getLocale() === 'en')>{{ __('English') }}</option>
                        <option value="bn" @selected(app()->getLocale() === 'bn')>{{ __('Bangla') }}</option>
                    </x-select>
                </div>
                <x-button type="submit" :full-mobile="true">{{ __('Save language') }}</x-button>
            </form>
        </section>
    </div>

    <x-product-tour
        :storage-key="'orderbhai_tour_settings_' . (auth()->id() ?? 0)"
        :steps="[
            ['target' => 'settings-tabs', 'title' => __('tour.settings.tabs_title'), 'body' => __('tour.settings.tabs_body')],
            ['target' => 'settings-panel', 'title' => __('tour.settings.panel_title'), 'body' => __('tour.settings.panel_body')],
        ]"
    />
</x-app-layout>
