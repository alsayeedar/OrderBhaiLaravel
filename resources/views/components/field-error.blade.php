@props(['messages' => null])

@php
    $list = is_array($messages) ? $messages : ($messages ? [$messages] : []);
@endphp

@if ($list)
    <ul {{ $attributes->merge(['class' => 'mt-1.5 space-y-1 text-sm font-medium text-danger']) }}>
        @foreach ($list as $message)
            <li>{{ (string) $message }}</li>
        @endforeach
    </ul>
@endif
