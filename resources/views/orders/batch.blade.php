<x-app-layout :title="__('Bulk dispatch')">
    <x-page-header :title="__('Bulk dispatch')" :subtitle="__('Select confirmed orders and review each parcel before booking.')" />
    @if (!isset($availableDrivers[$defaultCourier]))
        <p class="mt-6">The selected courier is disabled. Check courier settings before dispatching.</p>
    @else
        <div class="mt-6 space-y-5" @booking="busy = true" x-data="{ busy: false, count: 0, courier: @js($defaultCourier) }">
            <p class="font-semibold">{{ $availableDrivers[$defaultCourier] }}</p>
            @foreach ($orders as $order)
                <form class="border border-line p-4 rounded-md space-y-3" method="POST" action="{{ route('orders.dispatch', $order) }}"
                    x-data="{ selected: false, result: '', done: false }" @submit.prevent
                    @book="result = $event.detail.message; done = $event.detail.ok; if (done) { selected = false; count-- }">
                    @csrf
                    <input type="hidden" name="courier" value="{{ $defaultCourier }}">
                    <label class="flex gap-3 items-center">
                        <input type="checkbox" x-model="selected" :disabled="busy || done" @change="count += $event.target.checked ? 1 : -1">
                        <span>{{ $order->order_number }} · {{ $order->customer?->name }} · <x-money :amount="$order->cod_amount" /></span>
                    </label>
                    <p class="text-sm text-muted">{{ $order->customer?->address }}</p>
                    @if (in_array($defaultCourier, ['pathao','redx']))
                        <div x-show="selected" x-cloak>
                            @include('orders.parcel', ['batch' => true])
                        </div>
                    @endif
                    <p role="status" x-text="result" class="font-medium text-sm"></p>
                </form>
            @endforeach
            @if ($orders->isEmpty())
                <p>No confirmed orders waiting for dispatch.</p>
            @else
                <button type="button" class="btn-primary" :disabled="busy || !count"
                    @click="if (await submitBatch($el.parentElement, courier, count)) busy = false"
                    x-text="busy ? 'Booking…' : 'Dispatch selected (' + count + ')'"></button>
            @endif
            {{ $orders->links() }}
        </div>
        <script>
            async function submitBatch(root, courier, count) {
                const forms = [...root.querySelectorAll('form')].filter(form => form.querySelector('input[type=checkbox]:checked'));
                if (!forms.length || !forms.every(form => form.reportValidity())) return;
                if (!confirm('Book ' + count + ' parcels with ' + courier + '?')) return;
                const requests = forms.map(form => [form, new FormData(form)]);
                root.dispatchEvent(new CustomEvent('booking'));
                for (const [form, body] of requests) {
                    let message = 'Booking uncertain. Check the courier portal before retrying.';
                    let ok = false;
                    try {
                        const response = await fetch(form.action, {method: 'POST', body, headers: {Accept: 'application/json'}});
                        const data = await response.json();
                        ok = response.ok && !!data.tracking;
                        if (ok) message = 'Booked · ' + data.tracking;
                        else if (response.status === 422) message = data.message;
                    } catch {}
                    form.dispatchEvent(new CustomEvent('book', {detail: {message, ok}}));
                }
                return true;
            }
        </script>
    @endif
</x-app-layout>
