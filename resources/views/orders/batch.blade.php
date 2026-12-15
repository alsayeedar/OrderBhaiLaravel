<x-app-layout :title="__('Bulk dispatch')">
    <x-page-header :title="__('Bulk dispatch')" :subtitle="__('Select confirmed orders and review each parcel before booking.')">
        <x-slot:actions>
            <x-button variant="secondary" :href="route('orders.index')">{{ __('Back to orders') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mt-6 space-y-5">
        @if (($configuredCourier ?? $defaultCourier) !== $defaultCourier)
            <x-notice variant="important" :title="__('Live booking is disabled for your selected courier.')">
                {{ __('Dispatching on this page falls back to Mock Courier (Demo).') }}
                <a href="{{ route('settings.edit', ['tab' => 'couriers']) }}" class="underline underline-offset-[3px] font-medium ml-1">
                    {{ __('Courier settings') }}
                </a>
            </x-notice>
        @endif

        <div class="space-y-5" @booking="busy = true" x-data="{ busy: false, count: 0, courier: @js($defaultCourier) }">
            <p class="font-semibold text-ink">{{ $availableDrivers[$defaultCourier] ?? __('Mock Courier (Demo)') }}</p>

            @foreach ($orders as $order)
                <form class="border border-line p-4 rounded-md space-y-3" method="POST" action="{{ route('orders.dispatch', $order) }}"
                    x-data="{ selected: false, result: '', done: false }" @submit.prevent
                    @book="result = $event.detail.message; done = $event.detail.ok; if (done) { selected = false; count-- }">
                    @csrf
                    <input type="hidden" name="courier" value="{{ $defaultCourier }}">
                    <label class="flex gap-3 items-center cursor-pointer">
                        <input type="checkbox" class="ob-checkbox" x-model="selected" :disabled="busy || done" @change="count += $event.target.checked ? 1 : -1">
                        <span class="font-medium text-ink">
                            {{ $order->order_number }} · {{ $order->customer?->name }} · <x-money :amount="$order->cod_amount" />
                        </span>
                    </label>
                    <p class="text-sm text-muted">{{ $order->customer?->address }}</p>
                    @if (in_array($defaultCourier, ['pathao', 'redx'], true))
                        <div x-show="selected" x-cloak>
                            @include('orders.parcel', ['batch' => true])
                        </div>
                    @endif
                    <p role="status" x-show="result" x-cloak x-text="result" class="font-medium text-sm" :class="done ? 'text-ink' : 'text-danger'"></p>
                </form>
            @endforeach

            @if ($orders->isEmpty())
                <x-empty-state :message="__('No confirmed orders waiting for dispatch.')" />
            @else
                <x-button type="button" :full-mobile="true" x-bind:disabled="busy || !count"
                    @click="if (await submitBatch($el.parentElement, courier, count)) busy = false"
                    x-text="busy ? @js(__('Booking…')) : @js(__('Dispatch selected')) + ' (' + count + ')'">
                    {{ __('Dispatch selected') }} (0)
                </x-button>
            @endif

            {{ $orders->links() }}
        </div>
    </div>

    <script>
        async function submitBatch(root, courier, count) {
            const forms = [...root.querySelectorAll('form')].filter(form => form.querySelector('input[type=checkbox]:checked'));
            if (!forms.length || !forms.every(form => form.reportValidity())) return;
            if (!confirm(@js(__('Book')) + ' ' + count + ' ' + @js(__('parcels with')) + ' ' + courier + '?')) return;
            const requests = forms.map(form => [form, new FormData(form)]);
            root.dispatchEvent(new CustomEvent('booking'));
            for (const [form, body] of requests) {
                let message = @js(__('Booking uncertain. Check the courier portal before retrying.'));
                let ok = false;
                try {
                    const response = await fetch(form.action, { method: 'POST', body, headers: { Accept: 'application/json' } });
                    const data = await response.json().catch(() => ({}));
                    ok = response.ok && !!data.tracking;
                    if (ok) {
                        message = @js(__('Booked')) + ' · ' + data.tracking;
                    } else if (response.status === 422 && data.message) {
                        message = data.message;
                    } else if (response.status === 403) {
                        message = @js(__('Not authorized to dispatch this order.'));
                    } else if (response.status === 419) {
                        message = @js(__('Session expired. Refresh the page and try again.'));
                    }
                } catch {}
                form.dispatchEvent(new CustomEvent('book', { detail: { message, ok } }));
            }
            return true;
        }
    </script>
</x-app-layout>
