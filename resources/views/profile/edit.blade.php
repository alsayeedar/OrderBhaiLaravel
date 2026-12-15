@php
    $initialTab = request()->query('tab', 'profile');
    if ($errors->updatePassword->isNotEmpty() || session('status') === 'password-updated') {
        $initialTab = 'password';
    } elseif ($errors->userDeletion->isNotEmpty()) {
        $initialTab = 'delete';
    }
    if (! in_array($initialTab, ['profile', 'password', 'delete'], true)) {
        $initialTab = 'profile';
    }
@endphp

<x-app-layout :title="__('Profile')">
    <x-page-header :title="__('Profile')" :subtitle="__('Manage your personal details, password, and account access.')" />

    <div class="mt-6" x-data="{ tab: @js($initialTab) }">
        <div class="app-tab-bar" role="tablist" aria-label="{{ __('Profile sections') }}">
            <button
                type="button"
                role="tab"
                :aria-selected="(tab === 'profile').toString()"
                @click="tab = 'profile'"
                class="app-tab"
                :class="tab === 'profile' ? 'app-tab-on' : 'app-tab-off'"
            >
                {{ __('Profile Information') }}
            </button>
            <button
                type="button"
                role="tab"
                :aria-selected="(tab === 'password').toString()"
                @click="tab = 'password'"
                class="app-tab"
                :class="tab === 'password' ? 'app-tab-on' : 'app-tab-off'"
            >
                {{ __('Update Password') }}
            </button>
            <button
                type="button"
                role="tab"
                :aria-selected="(tab === 'delete').toString()"
                @click="tab = 'delete'"
                class="app-tab"
                :class="tab === 'delete' ? 'app-tab-on' : 'app-tab-off'"
            >
                {{ __('Delete Account') }}
            </button>
        </div>

        <div x-show="tab === 'profile'" class="mt-6 max-w-xl app-card">
            @include('profile.partials.update-profile-information-form')
        </div>

        <div x-show="tab === 'password'" x-cloak class="mt-6 max-w-xl app-card">
            @include('profile.partials.update-password-form')
        </div>

        <div x-show="tab === 'delete'" x-cloak class="mt-6 max-w-xl app-card">
            @include('profile.partials.delete-user-form')
        </div>
    </div>
</x-app-layout>
