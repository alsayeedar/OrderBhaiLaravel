<x-app-layout :title="__('Edit :number', ['number' => $order->order_number])">
    <x-page-header :title="__('Edit :number', ['number' => $order->order_number])">
        <x-slot:actions>
            <x-button variant="secondary" :href="route('orders.show', $order)">{{ __('Back to order') }}</x-button>
        </x-slot:actions>
    </x-page-header>

    <div class="mt-6">
        <form method="POST" action="{{ route('orders.update', $order) }}">
            @csrf
            @method('PUT')
            @include('orders.partials.form')
        </form>
    </div>
</x-app-layout>
