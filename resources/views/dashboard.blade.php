<x-app-layout>
    <x-page-header :title="__('Dashboard')" />

    <div class="mt-6">
        <x-notice>
            {{ __("You're logged in!") }}
        </x-notice>
    </div>
</x-app-layout>
