@php
    $initialTab = session('active_tab', request()->query('tab', 'sync'));
    if (! in_array($initialTab, ['sync', 'queue'], true)) {
        $initialTab = 'sync';
    }
@endphp

<x-app-layout :title="__('System & sync')">
    <x-page-header :title="__('System & sync monitor')" :subtitle="__('Courier sync health, scheduled jobs, and database queues')" />

    <div class="mt-6 space-y-6" x-data="{ tab: @js($initialTab) }">
        <div data-tour="admin-system-kpis" class="grid grid-cols-2 xl:grid-cols-4 border border-line rounded-md overflow-hidden divide-y xl:divide-y-0 xl:divide-x divide-line">
            <div class="p-5">
                <x-stat :label="__('Total shipments')" :value="$totalShipments" />
            </div>
            <div class="p-5 border-l border-line xl:border-l-0">
                <x-stat :label="__('In transit')" :value="$inTransitShipments" />
            </div>
            <div class="p-5">
                <x-stat :label="__('Pending queue jobs')" :value="$pendingJobsCount" />
            </div>
            <div class="p-5 border-l border-line xl:border-l-0">
                <x-stat :label="__('Failed jobs')" :value="$failedJobsCount" />
            </div>
        </div>

        <div data-tour="admin-system-tabs" class="flex flex-wrap items-center gap-6 border-b border-line" role="tablist" aria-label="{{ __('System sections') }}">
            <button
                type="button"
                role="tab"
                :aria-selected="(tab === 'sync').toString()"
                @click="tab = 'sync'"
                class="pb-3 -mb-px text-sm transition-colors duration-120 min-h-[44px] sm:min-h-0"
                :class="tab === 'sync' ? 'border-b-2 border-ink font-semibold text-ink' : 'text-muted hover:text-ink'"
            >
                {{ __('Sync & couriers') }}
            </button>
            <button
                type="button"
                role="tab"
                :aria-selected="(tab === 'queue').toString()"
                @click="tab = 'queue'"
                class="pb-3 -mb-px text-sm transition-colors duration-120 min-h-[44px] sm:min-h-0"
                :class="tab === 'queue' ? 'border-b-2 border-ink font-semibold text-ink' : 'text-muted hover:text-ink'"
            >
                {{ __('Queue & failed jobs') }} ({{ $failedJobsCount }})
            </button>
        </div>

        <!-- Sync & couriers tab -->
        <div data-tour="admin-system-sync" x-show="tab === 'sync'" class="grid grid-cols-1 xl:grid-cols-12 gap-6">
            <section class="xl:col-span-7 border border-line rounded-md p-6 space-y-4">
                <div class="flex items-center justify-between gap-4">
                    <h2 class="text-lg font-semibold text-ink">{{ __('Shipments by courier & status') }}</h2>
                    <form method="POST" action="{{ route('admin.system.sync-shipments') }}">
                        @csrf
                        <x-button type="submit" variant="secondary">{{ __('Run shipment sync') }}</x-button>
                    </form>
                </div>

                @if ($shipmentsByCourier->isEmpty())
                    <x-empty-state :message="__('No shipments created yet.')" />
                @else
                    <x-table :headers="[__('Courier'), __('Delivery status'), ['label' => __('Shipments'), 'align' => 'right']]">
                        @foreach ($shipmentsByCourier as $row)
                            <tr class="h-[52px]">
                                <td class="py-3 px-2 font-medium capitalize">{{ $row->courier_name }}</td>
                                <td class="py-3 px-2"><x-badge :status="$row->delivery_status" /></td>
                                <td class="py-3 px-2 text-right tabular-nums">{{ $row->total }}</td>
                            </tr>
                        @endforeach
                    </x-table>
                @endif
            </section>

            <section class="xl:col-span-5 border border-line rounded-md p-6 space-y-4">
                <h2 class="text-lg font-semibold text-ink">{{ __('Scheduled tasks') }}</h2>
                <dl class="divide-y divide-line border-t border-b border-line text-sm">
                    <div class="py-3 flex justify-between gap-4">
                        <dt class="font-medium text-ink">shipments:sync</dt>
                        <dd class="text-muted">{{ __('Every 10 minutes') }}</dd>
                    </div>
                    <div class="py-3 flex justify-between gap-4">
                        <dt class="font-medium text-ink">subscriptions:expire</dt>
                        <dd class="text-muted">{{ __('Daily at 00:05 Asia/Dhaka') }}</dd>
                    </div>
                    <div class="py-3 flex justify-between gap-4">
                        <dt class="font-medium text-ink">{{ __('Queue driver') }}</dt>
                        <dd class="text-muted">{{ config('queue.default') }}</dd>
                    </div>
                </dl>
            </section>
        </div>

        <!-- Queue & failed jobs tab -->
        <section x-show="tab === 'queue'" x-cloak class="border border-line rounded-md p-6 space-y-4">
            <div class="flex items-center justify-between gap-4">
                <h2 class="text-lg font-semibold text-ink">{{ __('Failed jobs') }}</h2>
                @if ($failedJobsCount > 0)
                    <form method="POST" action="{{ route('admin.system.retry-failed') }}">
                        @csrf
                        <x-button type="submit" variant="secondary">{{ __('Retry all failed jobs') }}</x-button>
                    </form>
                @endif
            </div>

            @if ($failedJobs->isEmpty())
                <x-empty-state :message="__('No failed queue jobs.')" />
            @else
                <x-table :headers="[__('UUID'), __('Queue'), __('Failed at'), __('Exception')]">
                    @foreach ($failedJobs as $job)
                        <tr class="h-[52px]">
                            <td class="py-3 px-2 text-xs text-muted">{{ \Illuminate\Support\Str::limit($job->uuid, 12) }}</td>
                            <td class="py-3 px-2 text-sm">{{ $job->queue }}</td>
                            <td class="py-3 px-2 text-xs text-muted whitespace-nowrap">{{ $job->failed_at }}</td>
                            <td class="py-3 px-2 text-xs text-ink max-w-md truncate">{{ \Illuminate\Support\Str::limit(strtok($job->exception, "\n"), 100) }}</td>
                        </tr>
                    @endforeach
                </x-table>
            @endif
        </section>
    </div>

    <x-product-tour
        :storage-key="'orderbhai_tour_admin_system_' . (auth()->id() ?? 0)"
        :steps="[
            ['target' => 'admin-system-kpis', 'title' => __('tour.admin_system.kpis_title'), 'body' => __('tour.admin_system.kpis_body')],
            ['target' => 'admin-system-tabs', 'title' => __('tour.admin_system.tabs_title'), 'body' => __('tour.admin_system.tabs_body')],
            ['target' => 'admin-system-sync', 'title' => __('tour.admin_system.sync_title'), 'body' => __('tour.admin_system.sync_body')],
        ]"
    />
</x-app-layout>
