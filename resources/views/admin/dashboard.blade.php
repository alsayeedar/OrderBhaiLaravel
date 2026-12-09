<x-app-layout>
    <x-page-header :title="__('Platform Admin')" :subtitle="__('Super admin overview (placeholder)')" />

    <div class="mt-6 space-y-6">
        <div class="grid grid-cols-1 sm:grid-cols-3 border-b border-line divide-y sm:divide-y-0 sm:divide-x divide-line">
            <div class="sm:pr-4 py-2">
                <x-stat :label="__('Total shops')" :value="$totalTenants" />
            </div>
            <div class="sm:px-4 py-2">
                <x-stat :label="__('Active shops')" :value="$activeTenants" />
            </div>
            <div class="sm:pl-4 py-2">
                <x-stat :label="__('Active subscriptions')" :value="$activeSubscriptions" />
            </div>
        </div>

        <x-notice>
            {{ __('Full tenant management, plan overrides, and suspension controls will be added in Phase 4.') }}
        </x-notice>
    </div>
</x-app-layout>
