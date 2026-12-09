<x-app-layout :title="__('Profile')">
    <x-page-header :title="__('Profile')" />

    <div class="mt-6 space-y-8">
        <div class="p-6 border border-line bg-paper">
            <div class="max-w-xl">
                @include('profile.partials.update-profile-information-form')
            </div>
        </div>

        <div class="p-6 border border-line bg-paper">
            <div class="max-w-xl">
                @include('profile.partials.update-password-form')
            </div>
        </div>

        <div class="p-6 border border-line bg-paper">
            <div class="max-w-xl">
                @include('profile.partials.delete-user-form')
            </div>
        </div>
    </div>
</x-app-layout>
