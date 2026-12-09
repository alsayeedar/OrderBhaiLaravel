@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'border border-ink bg-paper text-ink p-3 text-sm font-medium']) }} role="status">
        {{ $status }}
    </div>
@endif
