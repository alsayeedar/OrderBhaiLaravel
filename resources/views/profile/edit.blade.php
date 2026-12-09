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
        <div class="flex flex-wrap items-center gap-6 border-b border-line" role="tablist" aria-label="{{ __('Profile sections') }}">
            <button
                type="button"
                role="tab"
                :aria-selected="(tab === 'profile').toString()"
                @click="tab = 'profile'"
                class="pb-3 -mb-px text-sm transition-colors duration-120 min-h-[44px] sm:min-h-0"
                :class="tab === 'profile' ? 'border-b-2 border-ink font-semibold text-ink' : 'text-muted hover:text-ink'"
            >
                {{ __('Profile Information') }}
            </button>
            <button
                type="button"
                role="tab"
                :aria-selected="(tab === 'password').toString()"
                @click="tab = 'password'"
                class="pb-3 -mb-px text-sm transition-colors duration-120 min-h-[44px] sm:min-h-0"
                :class="tab === 'password' ? 'border-b-2 border-ink font-semibold text-ink' : 'text-muted hover:text-ink'"
            >
                {{ __('Update Password') }}
            </button>
            <button
                type="button"
                role="tab"
                :aria-selected="(tab === 'delete').toString()"
                @click="tab = 'delete'"
                class="pb-3 -mb-px text-sm transition-colors duration-120 min-h-[44px] sm:min-h-0"
                :class="tab === 'delete' ? 'border-b-2 border-ink font-semibold text-ink' : 'text-muted hover:text-ink'"
            >
                {{ __('Delete Account') }}
            </button>
        </div>

        <div x-show="tab === 'profile'" class="mt-6 max-w-xl p-6 border border-line rounded-md bg-paper">
            @include('profile.partials.update-profile-information-form')
        </div>

        <div x-show="tab === 'password'" x-cloak class="mt-6 max-w-xl p-6 border border-line rounded-md bg-paper">
            @include('profile.partials.update-password-form')
        </div>

        <div x-show="tab === 'delete'" x-cloak class="mt-6 max-w-xl p-6 border border-line rounded-md bg-paper">
            @include('profile.partials.delete-user-form')
        </div>
    </div>
</x-app-layout>
